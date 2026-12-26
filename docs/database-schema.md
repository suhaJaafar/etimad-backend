# Database schema

The schema as defined by the migrations in `database/migrations`, in two layers: who signs in and what they may do, and the applications with their documents.

Framework tables (`cache`, `jobs`, `sessions`, `password_reset_tokens`, `admin_password_reset_tokens`) are left out.

## Accounts and access

```mermaid
erDiagram
    ROLES ||--o{ MODEL_HAS_ROLES : "assigned via"
    ROLES ||--o{ ROLE_HAS_PERMISSIONS : "grants"
    PERMISSIONS ||--o{ ROLE_HAS_PERMISSIONS : ""
    ADMINS ||--o{ MODEL_HAS_ROLES : "model_type = admin"
    USERS ||--o{ NOTIFICATIONS : "notifiable_type = user"

    ADMINS {
        bigint id PK
        string name
        string email UK
        string password
        boolean is_active
        timestamp tokens_invalidated_at "older sign-ins are refused"
    }
    USERS {
        bigint id PK
        string name
        string email UK
        string phone UK "+9647..."
        string password
        boolean is_active
        timestamp tokens_invalidated_at "older sign-ins are refused"
    }
    ROLES {
        bigint id PK
        string name
        string guard_name "admin | user"
        boolean is_locked "Super Admin"
    }
    PERMISSIONS {
        bigint id PK
        string name "module.action"
        string guard_name
    }
    NOTIFICATIONS {
        uuid id PK
        string type "document_rejected, document_expired, document_required, application_completed"
        string notifiable_type_id "morph"
        text data "title, body, data"
        timestamp read_at "nullable"
    }
```

## Applications, documents and inspections

```mermaid
erDiagram
    USERS |o--o| APPLICATIONS : "user_id (unique, null on delete)"
    ADMINS |o--o{ APPLICATIONS : "created_by_admin_id (null on delete)"
    GOVERNORATES ||--o{ APPLICATIONS : "governorate_id"
    APPLICATIONS ||--o{ APPLICATION_DOCUMENTS : "cascade delete"
    DOCUMENT_TYPES ||--o{ APPLICATION_DOCUMENTS : "document_type_id (restrict)"
    ADMINS |o--o{ APPLICATION_DOCUMENTS : "reviewed_by_admin_id (null on delete)"
    APPLICATION_DOCUMENTS ||--o{ APPLICATION_DOCUMENT_FILES : "cascade delete"
    ADMINS |o--o{ APPLICATIONS : "decided_by_admin_id (null on delete)"
    APPLICATIONS ||--o| INSPECTIONS : "application_id (unique, cascade delete)"
    ADMINS |o--o{ INSPECTIONS : "inspector_admin_id, scheduled_by_admin_id (null on delete)"
    INSPECTIONS ||--o{ INSPECTION_PHOTOS : "cascade delete"

    GOVERNORATES {
        bigint id PK
        bigint geonames_id UK
        string iso_code UK "IQ-BG"
        string name_ar
        string name_en
        json aliases "every other spelling"
        decimal latitude
        decimal longitude
        smallint sort_order "biggest first"
    }
    DOCUMENT_TYPES {
        bigint id PK
        string name UK
        text description "nullable, the instruction to the applicant"
        tinyint applies_to "nullable: 1 Company, 2 Office, null both"
        boolean is_required
        boolean has_expiry
        smallint sort_order
        boolean is_active
    }
    APPLICATIONS {
        bigint id PK
        bigint user_id FK "nullable, unique"
        tinyint type "1 Company, 2 Office"
        tinyint source "1 Portal, 2 WalkIn, 3 PaperFile"
        tinyint status "1 Draft, 2 UnderReview, 3 Incomplete, 4 Complete, 5 AwaitingInspection, 6 Inspected, 7 AwaitingDecision, 8 Approved, 9 Rejected"
        timestamp status_changed_at "nullable, indexed with status"
        string name
        string owner_name
        string phone "+9647..."
        bigint governorate_id FK
        string address
        string landmark "nullable"
        decimal latitude "nullable"
        decimal longitude "nullable"
        text notes "nullable"
        text search_key "name and owner, spelling-proof"
        bigint created_by_admin_id FK "nullable"
        timestamp submitted_at "nullable"
        bigint decided_by_admin_id FK "nullable"
        timestamp decided_at "nullable"
        text decision_note "nullable, the applicant reads it"
    }
    APPLICATION_DOCUMENTS {
        bigint id PK
        bigint application_id FK "unique with document_type_id"
        bigint document_type_id FK
        tinyint status "1 Pending, 2 Verified, 3 Rejected, 4 Expired"
        date expires_on "nullable"
        tinyint rejection_reason "nullable: 1 Unclear, 2 Expired, 3 WrongDocument, 4 Incomplete, 5 NameMismatch, 6 Other"
        string rejection_note "nullable"
        bigint reviewed_by_admin_id FK "nullable"
        timestamp reviewed_at "nullable"
        tinyint analysis_status "nullable: 1 Pending, 2 Done, 3 Failed"
        tinyint analysis_verdict "nullable: 1 Ok, 2 Unreadable, 3 WrongDocument, 4 Expired"
        json analysis "nullable: what the model read"
        timestamp analyzed_at "nullable"
    }
    APPLICATION_DOCUMENT_FILES {
        bigint id PK
        bigint application_document_id FK
        string path "private disk"
        string original_name
        string mime_type
        int size "bytes"
        tinyint sort_order
    }
    INSPECTIONS {
        bigint id PK
        bigint application_id FK "unique"
        bigint inspector_admin_id FK "nullable"
        bigint scheduled_by_admin_id FK "nullable"
        timestamp scheduled_at "UTC, indexed"
        boolean recommended "nullable until reported"
        text notes "nullable, staff only"
        timestamp reported_at "nullable"
    }
    INSPECTION_PHOTOS {
        bigint id PK
        bigint inspection_id FK
        string path "private disk"
        string original_name
        string mime_type
        int size "bytes"
        tinyint sort_order
    }
```

`activity_log` (Spatie Activitylog) records every change and sign-in, with `subject` and `causer` as morphs and the client `ip_address`; it is left out of the diagrams.

## Rules behind the schema

| Rule | Where |
| --- | --- |
| Up to complete, the status follows the documents: incomplete while a required document is missing, rejected or expired; under review while one is pending; complete once every one is verified. It is stored, so lists filter and count by it, and worked out again whenever a document, the application's type or the catalogue changes | `Checklist`, `RefreshApplicationStatusAction` |
| From complete, the staff move the status: an inspection is scheduled (5), its report filed (6), the file sent for the decision (7), approved (8) or rejected (9). A document that changes then doesn't move the status; it shows as a problem, and sending or approving waits until every required document is verified again | `ApplicationStatusEnum::followsDocuments()`, `ScheduleInspectionAction`, `FileInspectionReportAction`, `SendForDecisionAction`, `DecideApplicationAction` |
| Every status change stamps `status_changed_at`, which the late flags measure from | `Application::status()` |
| One inspection per application, by one inspector; the report needs at least one photo and `recommended`, holds up to `ETIMAD_INSPECTION_MAX_PHOTOS` photos, and nothing about the visit changes once it is filed | unique index, `EnsureCanReportAction`, `UploadInspectionPhotosAction` |
| A rejected application is closed: its documents can't change and don't expire | `ApplicationStatusEnum::isClosed()`, `UploadDocumentFilesAction`, `ExpireDocumentsAction` |
| The automatic check only advises: it never changes a document's or an application's status. Every upload or file removal starts it again on the queue, and a result for files that changed meanwhile is dropped | `QueueDocumentAnalysisAction`, `AnalyzeDocumentAction`, `AnalyzeDocumentFiles` |
| Late and problem are worked out, not stored: each rule is a query for the counts and filters and a check for one application's badges, kept side by side so they agree | `LateReasonEnum`, `ProblemEnum` |
| A draft keeps its status until the applicant submits it; an application the staff record is submitted at once | `CreateApplicationAction`, `SubmitApplicationAction` |
| One document per type per application; its files are its pages and sides, up to 10 | unique index, `ApplicationDocument::MAX_FILES` |
| A verified document is locked; a rejected or expired one is replaced by the next upload, which waits for review again | `UploadDocumentFilesAction`, `DocumentStatusEnum::canTransitionTo()` |
| A document is valid through its `expires_on`; `documents:expire` (daily) expires the ones past it | `ExpireDocumentsAction` |
| The catalogue decides what each application is asked for: `applies_to`, `is_required` and `is_active`. A type with uploads can't be deleted, only deactivated | `DocumentType`, `DeleteDocumentTypeAction` |
| An account follows at most one application; deleting the account keeps the application, without the account | `applications.user_id` (unique, null on delete) |
| Files live on the private `local` disk under `applications/{application}/{document}/`, inspection photos under `applications/{application}/inspection/`; they are reached only through signed URLs valid for 30 minutes | `DocumentFileService` |
| Deleting an application deletes its documents, its inspection, their files on the disk, and their rows | `DeleteApplicationAction`, cascades |
| `search_key` holds the name and owner normalized by `ArabicText` (hamza forms, ta marbuta, the article), so a search finds any spelling | `Application::name()`, `Application::search()` |
| Status, type, source and reason columns are `unsignedTinyInteger` backed by the int enums in `app/` | `ApplicationStatusEnum`, `ApplicantTypeEnum`, `ApplicationSourceEnum`, `DocumentStatusEnum`, `RejectionReasonEnum`, `AnalysisStatusEnum`, `AnalysisVerdictEnum` |

## Inspect the live database

```bash
php artisan model:show Application   # columns and relations of a model
php artisan db:table applications    # columns, indexes and foreign keys of a table
```

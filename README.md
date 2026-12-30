# etimad-backend

The Etimad (اعتماد) API: the accreditation system for the companies and offices that apply to join the delivery network. It replaces the paper process (documents, site inspection, the manager's decision) with a tracked workflow; [docs/strategy.md](docs/strategy.md) has the plan.

Built on Laravel 13, PHP 8.4 and PostgreSQL. It serves two kinds of accounts through JWT bearer tokens ([tymon/jwt-auth](https://github.com/tymondesigns/jwt-auth)):

| Guard   | Table    | Routes prefix | Who                                                                                      |
|---------|----------|---------------|------------------------------------------------------------------------------------------|
| `admin` | `admins` | `/api/admin`  | Staff (registration officers, field inspectors, the approver), created by the Super Admin |
| `user`  | `users`  | `/api/user`   | Applicants, who sign up themselves to put a company or an office forward                  |

Both sign in with email and password. Authorization uses [spatie/laravel-permission](https://spatie.be/docs/laravel-permission): each guard has its own roles and permission catalog (`module.action`, such as `roles.edit`), and a locked role (`Super Admin`) passes every check. Auth events and model changes are written to the activity log.

## Setup

```sh
composer install
cp .env.example .env            # then set DB_* and FRONTEND_URL
php artisan key:generate
php artisan jwt:secret          # signs the sign-in tokens
php artisan migrate
php artisan db:seed             # reference data everywhere, plus the demo data outside production (see Demo data)
php artisan admin:create-owner "Your Name" you@example.com --password=secret123
```

The reference data is the permission catalog, the `Super Admin`, `Registration Officer`, `Field Inspector` and `Approver` roles, Iraq's 19 governorates and the catalogue of documents (see Documents). `admin:create-owner` creates the first staff account with the Super Admin role, the only account that can then add the rest of the staff from the API. Running it again for the same email only gives that account the role back and reactivates it.

Documents and inspection photos are uploaded up to 10 MB a file and 5 files at a time, so PHP must allow it: `upload_max_filesize = 10M` and `post_max_size = 60M` in `php.ini` (`php --ini` shows which file). The Docker image already does.

`FRONTEND_URL` is where password reset links point (`/reset-password` for applicants, `/admin/reset-password` for staff).

`config/etimad.php` holds the workflow's settings: `ETIMAD_TIMEZONE` (`Asia/Baghdad`; an inspection time sent without an offset is read in it, and the notifications show times in it), `ETIMAD_LATE_AFTER_DAYS` (7; see Statistics) and `ETIMAD_INSPECTION_MAX_PHOTOS` (25).

## Endpoints

A single read answers with the resource itself, a list with `{data}` (plus `links` and `meta` when paginated), and a write with `{message}` and, when there is one, the entity in `data`. Errors are Laravel's own: `{message}`, plus `errors` per field for a 422, always as JSON. The API's messages are translated in `lang/ar.json`; set `APP_LOCALE=ar` to answer in Arabic.

Public, per guard (`/api/admin/auth/...` and `/api/user/auth/...`):

- `POST login` — `email`, `password` → `data.token`, valid for `JWT_TTL` minutes (60)
- `POST forgot-password` — `email`
- `POST reset-password` — `token`, `email`, `password`, `password_confirmation`
- `POST register` — applicants only: `name`, `email`, `phone` (Iraqi mobile, any format; stored as `+9647…`), `password`, `password_confirmation`

Signed in (`Authorization: Bearer <token>`):

- `POST auth/logout`, `GET auth/me`, `PUT auth/password` (`current_password`, `password`, `password_confirmation`)
- Applicants: `PUT auth/profile` — `name`, `phone`
- Staff: `GET me/permissions`, `GET permissions`, and `roles` CRUD (`GET|POST /roles`, `GET|PUT|DELETE /roles/{id}`; `name`, `permissions` as a list of names). Granting create, edit or delete on a module also grants its view.
- Staff — the team and the applicant accounts, under `/api/admin/admins` and `/api/admin/users` (permissions `admins.*` / `users.*`):
  - `GET /` (`?search=`; admins also `?role_id=`), `POST /` (`name`, `email`, `password`, `password_confirmation`; admins also `role_id`, users also `phone`), `GET|PUT|DELETE /{id}`
  - `POST /{id}/activate`, `POST /{id}/deactivate` (ends sessions), `POST /{id}/end-sessions`, `PUT /{id}/password` (`password`, `password_confirmation`; ends sessions)
  - Each staff member holds one role; the Super Admin keeps their role and can't be deactivated or deleted, and nobody deactivates or deletes themselves. Applicants have no roles.

Passwords need at least 8 characters with letters and numbers. Sign-in and sign-up allow 10 attempts a minute, the password reset routes 5.

## Applications

A company or an office applies to join, uploads its documents (المستمسكات), and the staff verify or reject each one. Up to complete, the status follows the documents, so a file can never be marked complete while something is missing; from there the staff move it through the site inspection to the decision:

| `status` | | When |
|---|---|---|
| 1 Draft | مسودة | the applicant hasn't submitted it yet |
| 2 UnderReview | قيد المراجعة | nothing required is missing, and a document waits for the staff |
| 3 Incomplete | ناقص | a required document is not uploaded, rejected or expired |
| 4 Complete | مكتمل | every required document is verified |
| 5 AwaitingInspection | بانتظار الكشف | the staff scheduled the site inspection |
| 6 Inspected | تم الكشف | the inspector filed the report |
| 7 AwaitingDecision | بانتظار القرار | the officer sent it to the approver |
| 8 Approved | مقبول | the approver approved it; it keeps renewing its documents |
| 9 Rejected | مرفوض | the approver rejected it, with the reason; it is closed and its documents can't change |

`type` is 1 for a company and 2 for an office; `source` is 1 when the applicant applied online, 2 when the staff recorded it in person and 3 from an old paper file. A document's `status` is 1 Pending, 2 Verified, 3 Rejected or 4 Expired, and a rejection's `reason` is 1 unclear, 2 expired, 3 not the requested document, 4 a page or side missing, 5 name mismatch, or 6 other (with a `note`).

Every application in a response carries its checklist: `documents` has a line per document its type is asked for (plus any other it holds) with `is_required` and what was uploaded (`document`, with its `files` and their signed `url`s, valid 30 minutes), and `missing_documents` lists the required ones still missing.

Applicants, under `/api/user` (an account follows one application, so it has no id):

- `GET governorates` (`?q=` in any spelling), `GET document-types?type=1|2` — what to prepare
- `GET|POST|PUT /my/application` — `type`, `name`, `owner_name`, `phone`, `governorate_id`, `address`, optional `landmark`, `latitude` + `longitude` (inside Iraq) and `notes`. Editable until the application is complete
- `DELETE /my/application` — a draft only; `POST /my/application/submit` — it may go with documents missing and then shows as incomplete
- `POST /my/application/documents` (multipart: `document_type_id`, `files[]` 1–5 files of PDF, JPG, PNG, WebP or HEIC, ≤ 10 MB each, at most 10 per document). A pending document gets the files after the ones it has (the back of a card after its front); a rejected or expired one is replaced; a verified one is locked
- `DELETE /my/application/documents/{documentId}/files/{fileId}` — while the document is pending
- `GET /my/notifications` (`meta.unread_count`), `GET unread-count`, `POST {id}/read`, `POST read-all` — an upload looks wrong (see Automatic document check); a document was rejected (with the reason), expired, or became required; the application is complete; the inspection was scheduled or moved; the application was approved or rejected (with the reason)
- `GET /my/application` also shows `inspection` (`scheduled_at`, `is_reported`) and `decision` (`approved`, `note`, `decided_at`). The inspector, the photos, the inspector's notes and recommendation, and the late and problem flags stay with the staff

Staff, under `/api/admin` (permissions `applications.*`, `document_types.*`):

- `GET /applications` — paginated; `?status=`, `?type=`, `?source=`, `?governorate_id=`, `?needs_review=1` (a document waits for the staff), `?late=any|<reason>`, `?problem=any|<problem>`, `?missing_document_type_id=` (see Statistics), `?from=` / `?to=` (submission date), `?search=` (name or owner in any spelling, phone as typed, or number), `?sort=id|submitted_at|created_at|name`, `?direction=`, `?per_page=`. `counts` gives the number in each status under the other filters
- `POST /applications` — an application recorded in person (`source` 2) or from a paper file (`source` 3), optionally for an applicant account (`user_id`); `GET|PUT|DELETE /applications/{id}` (`PUT` can link an account later)
- `POST /applications/{id}/documents`, `DELETE /applications/{id}/documents/{documentId}/files/{fileId}` — as the applicant does (`applications.edit`)
- `POST /applications/{id}/documents/{documentId}/verify` (`expires_on` when the document expires; it is valid through that day) and `.../reject` (`reason`, `note`) — `applications.review`, once the application is submitted
- `GET governorates`; `document-types` CRUD (`GET|POST /document-types`, `GET|PUT|DELETE /document-types/{id}`; `name`, `description`, `applies_to` 1|2|null for both, `is_required`, `has_expiry`, `sort_order`, `is_active`). The submitted applications follow every change, and their applicants are told about a newly required document; a document with uploads can only be deactivated

`php artisan documents:expire` runs daily and expires the verified documents past their date (except those of a rejected application). Every application the staff see carries `late` and `problems` (see Statistics), `inspection` with its photos, and `decision` with who decided.

## Automatic document check

Every upload is checked in the background by a vision model, which suggests and never decides (see [docs/strategy.md](docs/strategy.md), section 5): is it the requested kind of document, can it be read, when does it expire, and what does it say. The document keeps waiting for the staff whatever the result.

- Uploading (or removing a file from) a document queues `App\Jobs\AnalyzeDocumentFiles`; until it runs the document's `analysis.status` is 1 Pending, then 2 Done or 3 Failed (the files couldn't be read, or the model stayed unreachable after 3 tries). A result for files that changed meanwhile is dropped.
- `analysis.verdict` tells the applicant what to do, with a translated `message`: 1 Ok, 3 not the requested document, 2 not clear enough to read, 4 expired (checked in that order). When it isn't Ok and the document still waits for review, the applicant gets a `document_flagged` notification at once, so they can remove the file and upload a better one before the staff get to it.
- The staff also see what the model read: `is_readable`, `is_requested_document`, `document_kind`, `suggested_expires_on` (to fill in the verify form), `person_names`, `organization_names`, `fields` (document number, dates...), `confidence`, `note` (in Arabic) and `model`, plus `name_matches`: whether a name on it is the owner's or the company's, however it is spelled (null when no name was read). The applicant never sees these.
- `POST /api/admin/applications/{id}/documents/{documentId}/analyze` checks a document again (`applications.review`); `php artisan documents:analyze` queues the documents waiting for review that were never checked or whose check failed (`--all`: every one, such as after changing the model).

`DOCUMENT_ANALYZER` chooses the model. `fake` (the default; local work, tests and the demo data) answers from the file names: a file named `blurred` or `unclear` can't be read, `wrong` is another paper, `expired` expired yesterday. `ollama` runs a vision model with [Ollama](https://ollama.com) on our own machine, so the papers (IDs included) never leave it:

```sh
brew install ollama && ollama serve        # or the Linux installer on the server
ollama pull qwen2.5vl:7b                   # ~6 GB; reads Arabic and Latin text
# .env: DOCUMENT_ANALYZER=ollama (OLLAMA_URL, OLLAMA_MODEL, OLLAMA_TIMEOUT if not the defaults)
php artisan queue:work                     # the checks run on the queue (Docker runs a worker)
```

On an Apple Silicon Mac a document takes 10–25 seconds; on a server without a GPU expect minutes, which the queue absorbs. PDFs and HEIC photos are turned into images with Imagick (Ghostscript for PDFs, libheif for HEIC; the Docker image has both); a file that can't be turned into an image fails the check rather than the upload. Another provider (Gemini, OpenAI) is one more `DocumentAnalyzer` implementation using the same `AnalysisPrompt`, bound in `AppServiceProvider`.

## Inspection and decision

A complete application goes on to the site inspection (الكشف الموقعي): the staff set the day and the inspector, the inspector visits, uploads the photos and says whether they recommend approving, the officer sends the file to the approver, and the approver decides. Staff, under `/api/admin`:

- `POST /applications/{id}/inspection` — `inspector_id` (an active staff member with `inspections.report`), `scheduled_at` (in the future; read in `ETIMAD_TIMEZONE` unless it has an offset). The application must be complete; the applicant is told the day and time (`inspections.schedule`)
- `PUT /applications/{id}/inspection` — a new `scheduled_at`, another `inspector_id`, or both, until the report is filed; the applicant is told when the time changes (`inspections.schedule`)
- `POST /applications/{id}/inspection/photos` (multipart `photos[]`, 1–5 JPG, PNG, WebP or HEIC, ≤ 10 MB each, up to 25 a visit) and `DELETE .../photos/{photoId}` — the assigned inspector (or the Super Admin), until the report is filed (`inspections.report`)
- `POST /applications/{id}/inspection/report` — `recommended` (true/false), optional `notes`; needs at least one photo, then nothing about the visit changes (`inspections.report`)
- `GET /inspectors` — who a visit can be given to, as `id` and `name`: the active staff with `inspections.report`, and the Super Admin (`inspections.schedule`)
- `GET /inspections` — the visits in date order; `?mine=1` (the asking inspector's), `?inspector_id=`, `?reported=0|1`, `?from=` / `?to=` (days in `ETIMAD_TIMEZONE`), `?per_page=`. Each has the application's address and location, and `photos_count` (`inspections.view`)
- `POST /applications/{id}/send-for-decision` — an inspected application, whose required documents are all still verified (`applications.review`)
- `POST /applications/{id}/decision` — `decision` `approved` or `rejected`, `note` (required to reject; the applicant reads it). Approving needs every required document still verified (`applications.decide`)

The roles seeded: `Registration Officer` takes in and reviews applications, schedules the inspections and sends files for the decision; `Field Inspector` sees the inspections and files the reports; `Approver` decides. None can delete applications or manage the staff; the Super Admin changes them like any other role.

## Statistics

`GET /api/admin/dashboard` (`dashboard.view`; `?type=`, `?governorate_id=`) gives the management's numbers. Each number opens in `GET /applications` with the matching filter:

- `total`, `by_status` (every status, zeros included), `by_type`
- `late` — the applications waiting longer than `late_after_days` (`ETIMAD_LATE_AFTER_DAYS`), by reason: `incomplete_too_long` (incomplete that long), `review_too_long` (a document waiting for the staff that long), `complete_not_scheduled` (complete without an inspection that long), `inspection_overdue` (the inspection day passed without a report), `decision_too_long` (waiting for the approver that long). Filter with `?late=<reason>` or `?late=any`
- `problems` — the open applications with `rejected_document`, `expired_document` or `inspection_not_recommended`. Filter with `?problem=<problem>` or `?problem=any`
- `missing_documents` — per required document, how many open applications don't hold a current one (not uploaded, rejected or expired). Filter with `?missing_document_type_id=`

Drafts and rejected applications are never late, missing a document, or with a problem.

## Documents

The catalogue the department works from (`DocumentTypeSeeder`), all required; the staff change it from the API:

| | Company | Office | Expires |
|---|:-:|:-:|:-:|
| مستمسكات المدير المفوض | ✓ | ✓ | |
| عقد الإيجار | ✓ | ✓ | |
| وصل البريد العراقي | | ✓ | |
| إجازة ممارسة المهنة من غرفة التجارة | | ✓ | ✓ |
| إجازة ممارسة مهنة نقل وتوصيل البريد (or the temporary post receipt) | ✓ | | ✓ |
| نسخة عقد تقديم خدمات التوصيل | ✓ | ✓ | ✓ |
| عرض سعر | ✓ | ✓ | |
| شهادة تأسيس الشركة، عقد التأسيس، بيان التأسيس، محضر اجتماع الهيئة العامة التأسيسي، كتاب تأسيس الشركة | ✓ | | |

A company that doesn't have its license yet uploads the temporary post receipt in its place: the staff verify it with its three-month expiry, and when it expires the applicant is told to upload the license.

## Demo data

Outside production, `php artisan db:seed` also adds a demo dataset (`DemoSeeder`), so the frontend can build its pages: twenty-seven companies and offices across Iraq at every stage, from drafts to approved and rejected, with rejected, expired and uploaded-again documents, an office whose blurred lease contract the automatic check flagged, a company whose temporary receipt expired and was replaced by its license, inspections to come, overdue, recommended and not, files waiting for the approver, late applications, and applications recorded in person and from paper files. It runs through the same actions as the API with the clock wound back (every upload checked at once by the fake model, whatever `DOCUMENT_ANALYZER` says), so the statuses, reviews and the applicants' notifications are what production would have written; the scans and site photos are generated stand-ins. It adds nothing when applications already exist (`php artisan migrate:fresh --seed` rebuilds it).

Every demo account signs in with `password`:

| Account | Email |
|---|---|
| Super Admin | `admin@etimad.example` |
| Registration Officer | `officer@etimad.example`, `officer2@etimad.example` |
| Field Inspector | `inspector@etimad.example`, `inspector2@etimad.example` |
| Approver | `approver@etimad.example` |
| Applicant: a company with a rejected lease contract (incomplete) | `company@etimad.example` |
| Applicant: an office whose application is complete | `office@etimad.example` |
| Applicant without an application yet | `new@etimad.example` |

## Docker

One `Dockerfile` and one `docker-compose.yml` for local, UAT and production, like the wedding backend: the `app` container runs Nginx, PHP-FPM, a queue worker and cron (`schedule:run`, so `documents:expire` runs daily) under supervisord; `pgsql` runs PostgreSQL 17. The settings live in the `environment:` block, each read as `${VAR:-default}`, so they can come from a `.env` next to `docker-compose.yml` (Docker Compose reads it). Answers are in Arabic by default (`APP_LOCALE=ar`).

```bash
SEED=true docker compose up -d --build     # http://localhost:8000, health check at /up
docker compose exec app php artisan admin:create-owner "Your Name" you@example.com --password=secret123
```

On start the container generates `APP_KEY` and `JWT_SECRET` if they are empty (kept in the storage volume), caches the config outside `local`, runs the migrations, and runs the seeders when `SEED=true`. The `app-storage` volume holds the uploaded documents: back it up with the database. `docker compose down -v` deletes all data. To check documents with Ollama, run it on the host (or a GPU server) and set `DOCUMENT_ANALYZER=ollama`; the container reaches the host's at `http://host.docker.internal:11434` (`OLLAMA_URL`). The image has Imagick, Ghostscript and libheif for the conversion.

## API docs

[g4t/swagger](https://github.com/hussein4alaa/swagger) builds the OpenAPI document from the routes, FormRequests and Resources; nothing is annotated. Open `/swagger/documentation` (`?ui=swagger` or `?ui=scalar` for the other interfaces). The version switcher filters to `admin` or `user` routes, and the **Log in** button signs in as a staff member or an applicant and sends the token with every protected request.

The docs are on outside production (`SWAGGER_ENABLED`); title and description come from `SWAGGER_*` in `.env`. `php artisan swagger:cache` writes the document to `storage/app/swagger/doc.json` for production; `--clear` removes it.

## Code layout

- `app/Http/Modules/{Auth,Accounts,Admins,Users,Roles,Permissions,Applications,Documents,DocumentTypes,Governorates,Inspections,Dashboard,Notifications}/{Actions,Queries,DTOs}` — one `...Action` or `...Query` class per use case, with an `execute` method, and the `...Data` objects the controllers build from the validated input
- `app/Http/Modules/Applications/Shared/Checklist.php` — what an application must hold and the status that follows; every document-driven status change goes through `RefreshApplicationStatusAction`
- `app/LateReasonEnum.php`, `app/ProblemEnum.php` — each rule of the statistics as a query and as a check on one application, side by side
- `app/Services/DocumentFileService.php` — the private disk and the signed links, for the documents and the inspection photos
- `app/Services/DocumentAnalysis` — the automatic document check: the `DocumentAnalyzer` interface, its fake and Ollama implementations, the prompt every model is asked, and the conversion of the files to images
- `app/Http/Controllers/{Admin,User}` — thin controllers; permission middleware is declared in their constructors
- `routes/admin.php`, `routes/user.php` — mounted under `/api/admin` and `/api/user` in `bootstrap/app.php`
- `app/*Enum.php` — the enums; the models have no casts, so their columns hold the plain values
- `app/GuardEnum.php` — the two guards and what belongs to each
- `app/Http/Middleware/EnsureAccountCanUseToken.php` — refuses the tokens of a deactivated account, or from before it was signed out of every device
- `database/seeders/PermissionSeeder.php` — the permission catalog per guard; a new module adds its actions there

## Tests

```sh
php artisan test --compact
```

They run on an in-memory SQLite database (see `phpunit.xml`). The tables, their relations and the rules behind them are drawn in [docs/database-schema.md](docs/database-schema.md).

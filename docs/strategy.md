# Etimad — project strategy

The CEO, Mohammed Falah, asked to "use AI to run the registration process of the companies and offices that apply to join us". This document turns that request into a plan: what the result must be, how the system works, where AI fits, and the order of delivery. Each phase becomes tasks in the team's tracker.

## 1. The goal

The request is phrased as "use AI", but the result the CEO wants is:

- **No incomplete file reaches him again.** Today a file can be marked complete and still miss a document.
- **The state of any company or office is one click away.**
- **Finding a file takes seconds**, not hours in a pile of paper.
- **Fewer human mistakes**, so nobody is blamed for a missed paper.

So Etimad is first a workflow system that enforces the rules, and AI is added where it removes manual work. One principle holds everywhere: **AI suggests, a staff member confirms.** AI never accepts or rejects an application.

## 2. The process today

1. A company or office asks to join and must hand in a set of documents (المستمسكات).
2. Newer applicants use the registration website built by Hussein Alaa: they upload their documents and pick an appointment. Older applicants (two years and more) exist only as paper files in the office.
3. The department reviews the submissions on the website's dashboard, sorts them, and passes the documents to whoever does the site inspection.
4. The inspector visits the premises (الكشف الموقعي), takes photos and comes back.
5. Two files, the documents and the inspection report, go to the CEO, who decides.

What goes wrong:

| Problem                                       | Effect                                                     |
|-----------------------------------------------|------------------------------------------------------------|
| Files are on paper and spread over two places | Finding one can take hours                                 |
| Completeness is checked from memory           | Incomplete files reach the CEO; the employee is penalised  |
| No status per application                     | Nobody can say where a file is or what it is waiting for   |
| Old paper files are not digitised             | Two years of history can't be searched                     |

## 3. The target workflow

Every application moves through fixed statuses, and the API allows only these moves:

| Status              | العربية             | Reached when                                                       |
|---------------------|---------------------|--------------------------------------------------------------------|
| New                 | جديد                | the applicant submits                                              |
| Incomplete          | ناقص                | a required document is missing, rejected by the officer or expired |
| Complete            | مكتمل               | every required document is uploaded and verified                   |
| Awaiting inspection | بانتظار الكشف       | an inspection is scheduled with an inspector                       |
| Inspected           | تم الكشف            | the inspector files the report with photos                         |
| Awaiting decision   | بانتظار قرار المدير | the officer sends the file to the approver                         |
| Approved / Rejected | مقبول / مرفوض       | the approver decides, with notes                                   |

Rules the system enforces instead of people's memory:

- Each applicant type (company, office) has a fixed checklist of required documents. The API works out what is missing ("missing: national ID, lease contract") at any time.
- A file can't be scheduled for inspection while a required document is missing, unverified or expired.
- A file can't reach the approver without the inspection report.
- Every change records who made it, when, and from which IP (the activity log, already in place).
- Staff search by name, governorate, status, type and date.

## 4. Who uses it

Staff sign in through the `admin` guard. Their roles are data, created from the roles API with the permissions they need; only the Super Admin role is seeded.

| Role                 | Does                                                                                         |
|----------------------|----------------------------------------------------------------------------------------------|
| Super Admin          | Manages the staff accounts and the roles                                                     |
| Registration officer | Reviews documents, marks what is missing, schedules inspections, sends files to the approver |
| Field inspector      | Sees the inspections assigned to them and files the report from the phone, with photos       |
| Approver (the CEO)   | Reads the one-page summary and approves or rejects                                           |

Applicants sign up through the `user` guard: they put a company or an office forward, upload its documents, see what is missing, replace a rejected document and follow the status.

## 5. Where AI helps

| Use                      | What it does                                                                                                  | Who confirms                              |
|--------------------------|---------------------------------------------------------------------------------------------------------------|-------------------------------------------|
| Document check on upload | Is it the requested document (an ID, not a random photo)? Is it readable? Is it expired? Does the name match? | The registration officer sees the flags   |
| Data extraction          | Reads names, registration numbers and dates, so nobody types them                                             | The officer confirms the prefilled fields |
| Archive digitisation     | Classifies each page of the scanned paper files and links it to its company                                   | The officer confirms the link             |
| Summary for the approver | One page: the company, the documents' state, the inspection notes and photos, the flags                       | The approver decides                      |

How it is built: the way the wedding backend plugs in an outside service (its `OtpSender`). A `DocumentAnalyzer` interface has a fake implementation for local work and tests, and the real provider is bound in `AppServiceProvider` from config, so the provider can change without touching the workflow. The analysis runs in queued jobs, stores its result and confidence next to the document, and never changes a status by itself. Documents hold personal data (IDs), so they live on a private disk, are served only to authorised staff, and the AI provider is chosen with management with data privacy in mind.

## 6. Data model (draft)

| Table                              | Holds                                                                                                                                          | When    |
|------------------------------------|------------------------------------------------------------------------------------------------------------------------------------------------|---------|
| `admins`, `roles`, `permissions`   | Staff accounts and what they may do                                                                                                            | Done    |
| `users`                            | Applicant accounts: name, email, phone                                                                                                         | Done    |
| `activity_log`                     | Every change and sign-in, with the IP                                                                                                          | Done    |
| `document_types`                   | The checklist: name, for a company, an office or both, required or optional, expires or not                                                    | Phase 1 |
| `applications`                     | Applicant, type (company or office), name, governorate, address, location point, status, source (portal, registration website, paper archive) | Phase 1 |
| `application_documents`            | The file (private disk), its type, status (pending, verified, rejected), expiry date, extracted data, AI flags, verified by and at              | Phase 1 |
| `inspections`                      | Application, inspector, scheduled and visited at, checklist answers, notes, recommendation                                                     | Phase 2 |
| `inspection_photos`                | The photos taken on site                                                                                                                       | Phase 2 |
| Decision columns on `applications` | Decision, notes, decided by and at                                                                                                             | Phase 2 |

## 7. Roadmap

Every phase ends with a working screen shown to the CEO, and each step is a task in the tracker.

| Phase                         | Delivers                                                                                                                                                                                                     | Solves                                      |
|-------------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|---------------------------------------------|
| 0. Foundation (done)          | Project setup, staff and applicant sign-in, roles and permissions, activity log, Arabic messages, API docs                                                                                                  | —                                           |
| 1. Applications and checklist | Document types, applications, uploads, the missing-documents check, statuses and their rules, search and lists for the staff                                                                                | Incomplete files and time lost searching    |
| 2. Inspection and decision    | Scheduling (the applicant proposes a time, the officer confirms it and assigns an inspector), the inspector's form with photos from the phone, the approver's one-page summary as a PDF, approve or reject | The two paper files sent to the CEO         |
| 3. AI assist                  | Document check and data extraction on upload, flags on the review screen                                                                                                                                    | Wrong or expired documents slipping through |
| 4. Old data                   | Import from the registration website; scan and classify the paper archive                                                                                                                                   | Two years of paper that can't be searched   |

Phases 3 and 4 swap if the CEO puts the archive first (see the questions below).

## 8. Questions for the CEO before Phase 1

1. Which comes first: new applications, or the old paper archive?
2. Who will use the system: the department's employee, the inspector, only you?
3. What do you want to see when a file reaches you?
4. The exact list of required documents for a company and for an office, and which of them expire.
5. What the inspector checks on site (the inspection checklist).

## 9. The existing registration website

Hussein Alaa's registration website already collects new applications, their documents and appointments. Etimad builds on it rather than duplicating it: agree with him on the approach first (import its data, read its database, or later move its backend onto this API), get access to its repository and a walkthrough of its database, and have him review the integration before it is merged.

## 10. Conventions for the next features

Sign-in and authorization follow the fazaa backend (done). Everything else follows the wedding backend:

- `app/Domain/{Module}/{Actions,Queries}`: one class per use case with a `handle` method; `Find*` queries throw a translated 404.
- Thin controllers with the permission middleware in the constructor, one FormRequest per action, and an API Resource for every response.
- Statuses as int-backed enums; list queries paginated with `per_page`.
- New permission modules in `PermissionSeeder::MODULES`.
- Every message through `__()`, with its Arabic line in `lang/ar.json`.
- A factory per model and a feature test per endpoint.
- `docs/database-schema.md` with the ER diagrams once the domain tables exist, and the wedding backend's single Docker image (Nginx, PHP-FPM, queue worker, cron) for UAT and production.

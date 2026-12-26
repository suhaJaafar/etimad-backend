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

Every application moves through fixed statuses, and the API allows only these moves. The first four (Phase 1) follow the documents by themselves; from complete, the staff move the application (Phase 2):

| Status              | العربية             | Reached when                                                                          |
|---------------------|---------------------|---------------------------------------------------------------------------------------|
| Draft               | مسودة               | the applicant started online and hasn't submitted yet                                |
| Under review        | قيد المراجعة        | nothing required is missing, and a document waits for the officer                    |
| Incomplete          | ناقص                | a required document is missing, rejected by the officer or expired                   |
| Complete            | مكتمل               | every required document is uploaded and verified                                     |
| Awaiting inspection | بانتظار الكشف       | an inspection is scheduled with an inspector                                         |
| Inspected           | تم الكشف            | the inspector files the report with its photos                                       |
| Awaiting decision   | بانتظار قرار المدير | the officer sends the file to the approver                                           |
| Approved / Rejected | مقبول / مرفوض       | the approver decides; a rejection carries the reason, which the applicant reads      |

"Under review" was first called "New". It is the same status, renamed because an application comes back to it whenever the applicant uploads a document the officer rejected, so it isn't always new.

Rules the system enforces instead of people's memory:

- Each applicant type (company, office) has a fixed checklist of required documents, taken from the department's own checklists: 10 for a company, 6 for an office (see the README). The API works out what is missing ("missing: national ID, lease contract") at any time. A document is often several files (both sides of a card, every page of a contract), so each one takes up to 10.
- Documents that expire (the license, the delivery services contract, a company's temporary post receipt) carry their expiry date from the officer's review; when it passes, the application goes back to incomplete and the applicant is told.
- A file can't be scheduled for inspection while a required document is missing, unverified or expired.
- A file can't reach the approver without the inspection report, nor be sent or approved once a required document stopped being verified.
- A file that waits too long at a stage is flagged late, and one with a rejected or expired document or a visit not recommended is flagged with a problem, so the CEO's numbers show them (see the README, Statistics).
- Every change records who made it, when, and from which IP (the activity log, already in place).
- Staff search by name, governorate, status, type and date.

## 4. Who uses it

Staff sign in through the `admin` guard. Their roles are data, changed from the roles API; the four below are seeded, and only the Super Admin is locked.

| Role                 | Does                                                                                         |
|----------------------|----------------------------------------------------------------------------------------------|
| Super Admin          | Manages the staff accounts and the roles                                                     |
| Registration officer | Reviews documents, marks what is missing, schedules inspections, sends files to the approver |
| Field inspector      | Sees the inspections assigned to them and files the report from the phone, with photos       |
| Approver (the CEO)   | Follows the statistics, reads the file and the inspection, and approves or rejects           |

Applicants sign up through the `user` guard: they put a company or an office forward, upload its documents, see what is missing, replace a rejected document and follow the status.

## 5. Where AI helps

| Use                      | What it does                                                                                                  | Who confirms                              |
|--------------------------|---------------------------------------------------------------------------------------------------------------|-------------------------------------------|
| Document check on upload | Is it the requested document (an ID, not a random photo)? Is it readable? Is it expired? Does the name match? | The registration officer sees the flags   |
| Data extraction          | Reads names, registration numbers and dates, so nobody types them                                             | The officer confirms the prefilled fields |
| Archive digitisation     | Classifies each page of the scanned paper files and links it to its company                                   | The officer confirms the link             |
| Summary for the approver | One page: the company, the documents' state, the inspection notes and photos, the flags                       | The approver decides                      |

How it is built: the way the wedding backend plugs in an outside service (its `OtpSender`). A `DocumentAnalyzer` interface has a fake implementation for local work and tests, and the real provider is bound in `AppServiceProvider` from config, so the provider can change without touching the workflow. The analysis runs in queued jobs, stores its result and confidence next to the document, and never changes a status by itself. Documents hold personal data (IDs), so they live on a private disk, are served only to authorised staff, and the AI provider is chosen with management with data privacy in mind.

Built in Phase 3, the document check and the data extraction: every upload is checked in the background by a vision model on Ollama (`qwen2.5vl:7b`), on our own machine, so no paper leaves it. The applicant sees within seconds whether the upload is unclear, another paper, or expired, and is told to upload again; the staff see everything the model read, the expiry date it suggests, and whether the names are the applicant's. A cloud provider remains a configuration choice. The archive digitisation and the approver's summary are still to come.

## 6. Data model (draft)

| Table                              | Holds                                                                                                                                          | When    |
|------------------------------------|------------------------------------------------------------------------------------------------------------------------------------------------|---------|
| `admins`, `roles`, `permissions`   | Staff accounts and what they may do                                                                                                            | Done    |
| `users`                            | Applicant accounts: name, email, phone                                                                                                         | Done    |
| `activity_log`                     | Every change and sign-in, with the IP                                                                                                          | Done    |
| `governorates`                     | Iraq's 19 governorates, matched in any spelling                                                                                                | Done    |
| `document_types`                   | The checklist: name, instruction, for a company, an office or both, required or optional, expires or not                                       | Done    |
| `applications`                     | Applicant, type (company or office), name, owner, phone, governorate, address, landmark, optional location point, status, source (portal, in person, paper file) | Done    |
| `application_documents`            | One per type: status (pending, verified, rejected, expired), expiry date, rejection reason and note, reviewed by and at                        | Done    |
| `application_document_files`       | The files of a document, on the private disk                                                                                                   | Done    |
| `notifications`                    | The applicants' in-app notifications                                                                                                           | Done    |
| `inspections`                      | One per application: inspector, scheduled by and at, the recommendation, notes, reported at                                                    | Done    |
| `inspection_photos`                | The photos taken on site, up to 25 per inspection, like a document's files                                                                    | Done    |
| Stage columns on `applications`    | When the status last changed (for the late flags), the decision's note, decided by and at                                                     | Done    |
| Extracted data and AI flags        | On `application_documents`: the check's status and verdict, what the model read, when                                                         | Done    |

## 7. Roadmap

Every phase ends with a working screen shown to the CEO, and each step is a task in the tracker.

| Phase                         | Delivers                                                                                                                                                                                                     | Solves                                      |
|-------------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|---------------------------------------------|
| 0. Foundation (done)          | Project setup, staff and applicant sign-in, roles and permissions, activity log, Arabic messages, API docs                                                                                                  | —                                           |
| 1. Applications and checklist (done) | Document types, applications, uploads, the missing-documents check, statuses and their rules, expiry, the applicants' notifications, search and lists for the staff, demo data, Docker | Incomplete files and time lost searching    |
| 2. Inspection and decision (done) | The staff schedule the visit and assign an inspector, the inspector uploads the photos and recommends or not, the officer sends the file to the approver, who approves or rejects; the CEO's statistics (by status, late, with a problem, missing documents) | The two paper files sent to the CEO         |
| 3. AI assist (done)           | Document check and data extraction on upload, flags on the review screen, and the applicant told at once to upload again                                                                                   | Wrong or expired documents slipping through |
| 4. Old data                   | Import from the registration website; scan and classify the paper archive                                                                                                                                   | Two years of paper that can't be searched   |

Phases 3 and 4 swap if the CEO puts the archive first (see the questions below).

## 8. Questions for the CEO

Answered before Phase 1: new applications come first (the archive follows); applicants apply online or the staff record them in person or from a paper file; the documents and their expiry are the department's checklists (section 3).

Answered before Phase 2:

1. What do you want to see when a file reaches you? Statistics for now: the complete companies and offices, those missing a document, the late ones and those with a problem. More may come later, such as a one-page summary of a file.
2. What the inspector checks on site, and how many photos? No checklist: the inspector uploads photos, up to 25, says whether they recommend approving, and may add a note.
3. Who schedules the visit? Al-Wasl's staff set the day and the inspector; the applicant is told.

Late means waiting at one stage for more than 7 days (a setting), or an inspection day passed without a report. A problem is a rejected or expired document, or a visit the inspector didn't recommend. The decision belongs to an Approver role.

Answered before Phase 3: every upload is checked automatically (the requested kind of document, readable, the expiry date, the names, and the other data on it); the applicant is told at once when it is unclear, another paper or expired, while the name check stays with the staff. The model runs locally with Ollama for now; the provider may change later.

## 9. The existing registration website

Agreed with Hussein Alaa: Etimad is built on its own and doesn't depend on his registration website. Once Etimad is complete, his website's data can be imported (Phase 4); `applications.source` is where imported files will say so.

## 10. Conventions for the next features

Sign-in and authorization follow the fazaa backend (done). The code structure follows the go3an backend, the rest the wedding backend:

- `app/Http/Modules/{Module}/{Actions,Queries,DTOs}`: one class per use case with an `execute` method, taking a DTO built from the validated input; `Find*` queries throw a translated 404.
- Thin controllers with the permission middleware in the constructor, one FormRequest per action, and an API Resource for every response.
- Statuses as int-backed enums in `app/`, compared by value since the models have no casts; small filter scopes on the models; list queries paginated with `per_page`.
- New permission modules in `PermissionSeeder::MODULES`.
- Every message through `__()`, with its Arabic line in `lang/ar.json`.
- A factory per model and a feature test per endpoint.
- New tables drawn in `docs/database-schema.md`, and the demo data in `DemoSeeder` extended to show every new state.
- The wedding backend's single Docker image (Nginx, PHP-FPM, queue worker, cron) for local, UAT and production.

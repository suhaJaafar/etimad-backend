# etimad-backend

The Etimad (اعتماد) API: the accreditation system for the companies and offices that apply to join the delivery network. It replaces the paper process (documents, site inspection, the manager's decision) with a tracked workflow; [docs/strategy.md](docs/strategy.md) has the plan.

Built on Laravel 13, PHP 8.4 and PostgreSQL. It serves two kinds of accounts through [Laravel Sanctum](https://laravel.com/docs/sanctum) bearer tokens:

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
php artisan migrate
php artisan db:seed             # reference data everywhere, plus the demo data outside production (see Demo data)
php artisan admin:create-owner "Your Name" you@example.com --password=secret123
```

The reference data is the permission catalog, the `Super Admin` and `Registration Officer` roles, Iraq's 19 governorates and the catalogue of documents (see Documents). `admin:create-owner` creates the first staff account with the Super Admin role, the only account that can then add the rest of the staff from the API. Running it again for the same email only gives that account the role back and reactivates it.

Documents are uploaded up to 10 MB a file and 5 files at a time, so PHP must allow it: `upload_max_filesize = 10M` and `post_max_size = 60M` in `php.ini` (`php --ini` shows which file). The Docker image already does.

`FRONTEND_URL` is where password reset links point (`/reset-password` for applicants, `/admin/reset-password` for staff).

## Endpoints

Every JSON response has the shape `{success, message, data}`; errors have `{success: false, message, errors}`. The API's messages are translated in `lang/ar.json`; set `APP_LOCALE=ar` to answer in Arabic.

Public, per guard (`/api/admin/auth/...` and `/api/user/auth/...`):

- `POST login` — `email`, `password`, `device_name` → `data.token`
- `POST forgot-password` — `email`
- `POST reset-password` — `token`, `email`, `password`, `password_confirmation`
- `POST register` — applicants only: `name`, `email`, `phone` (Iraqi mobile, any format; stored as `+9647…`), `password`, `password_confirmation`, `device_name`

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

A company or an office applies to join, uploads its documents (المستمسكات), and the staff verify or reject each one. The status follows the documents, so a file can never be marked complete while something is missing:

| `status` | | When |
|---|---|---|
| 1 Draft | مسودة | the applicant hasn't submitted it yet |
| 2 UnderReview | قيد المراجعة | nothing required is missing, and a document waits for the staff |
| 3 Incomplete | ناقص | a required document is not uploaded, rejected or expired |
| 4 Complete | مكتمل | every required document is verified |

`type` is 1 for a company and 2 for an office; `source` is 1 when the applicant applied online, 2 when the staff recorded it in person and 3 from an old paper file. A document's `status` is 1 Pending, 2 Verified, 3 Rejected or 4 Expired, and a rejection's `reason` is 1 unclear, 2 expired, 3 not the requested document, 4 a page or side missing, 5 name mismatch, or 6 other (with a `note`).

Every application in a response carries its checklist: `documents` has a line per document its type is asked for (plus any other it holds) with `is_required` and what was uploaded (`document`, with its `files` and their signed `url`s, valid 30 minutes), and `missing_documents` lists the required ones still missing.

Applicants, under `/api/user` (an account follows one application, so it has no id):

- `GET governorates` (`?q=` in any spelling), `GET document-types?type=1|2` — what to prepare
- `GET|POST|PUT /my/application` — `type`, `name`, `owner_name`, `phone`, `governorate_id`, `address`, optional `landmark`, `latitude` + `longitude` (inside Iraq) and `notes`. Editable until the application is complete
- `DELETE /my/application` — a draft only; `POST /my/application/submit` — it may go with documents missing and then shows as incomplete
- `POST /my/application/documents` (multipart: `document_type_id`, `files[]` 1–5 files of PDF, JPG, PNG, WebP or HEIC, ≤ 10 MB each, at most 10 per document). A pending document gets the files after the ones it has (the back of a card after its front); a rejected or expired one is replaced; a verified one is locked
- `DELETE /my/application/documents/{documentId}/files/{fileId}` — while the document is pending
- `GET /my/notifications` (`meta.unread_count`), `GET unread-count`, `POST {id}/read`, `POST read-all` — a document was rejected (with the reason), expired, or became required, or the application is complete

Staff, under `/api/admin` (permissions `applications.*`, `document_types.*`):

- `GET /applications` — paginated; `?status=`, `?type=`, `?source=`, `?governorate_id=`, `?needs_review=1` (a document waits for the staff), `?from=` / `?to=` (submission date), `?search=` (name or owner in any spelling, phone as typed, or number), `?sort=id|submitted_at|created_at|name`, `?direction=`, `?per_page=`. `counts` gives the number in each status under the other filters
- `POST /applications` — an application recorded in person (`source` 2) or from a paper file (`source` 3), optionally for an applicant account (`user_id`); `GET|PUT|DELETE /applications/{id}` (`PUT` can link an account later)
- `POST /applications/{id}/documents`, `DELETE /applications/{id}/documents/{documentId}/files/{fileId}` — as the applicant does (`applications.edit`)
- `POST /applications/{id}/documents/{documentId}/verify` (`expires_on` when the document expires; it is valid through that day) and `.../reject` (`reason`, `note`) — `applications.review`, once the application is submitted
- `GET governorates`; `document-types` CRUD (`GET|POST /document-types`, `GET|PUT|DELETE /document-types/{id}`; `name`, `description`, `applies_to` 1|2|null for both, `is_required`, `has_expiry`, `sort_order`, `is_active`). The submitted applications follow every change, and their applicants are told about a newly required document; a document with uploads can only be deactivated

`php artisan documents:expire` runs daily and expires the verified documents past their date. The `Registration Officer` role can take in and review applications but not delete them or manage the staff.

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

Outside production, `php artisan db:seed` also adds a demo dataset (`DemoSeeder`), so the frontend can build its pages: twenty companies and offices across Iraq at every stage, from drafts to complete, with rejected, expired and uploaded-again documents, a company whose temporary receipt expired and was replaced by its license, and applications recorded in person and from paper files. It runs through the same actions as the API with the clock wound back, so the statuses, reviews and the applicants' notifications are what production would have written; the scans are generated stand-ins. It adds nothing when applications already exist (`php artisan migrate:fresh --seed` rebuilds it).

Every demo account signs in with `password`:

| Account | Email |
|---|---|
| Super Admin | `admin@etimad.example` |
| Registration Officer | `officer@etimad.example`, `officer2@etimad.example` |
| Applicant: a company with a rejected lease contract (incomplete) | `company@etimad.example` |
| Applicant: an office whose application is complete | `office@etimad.example` |
| Applicant without an application yet | `new@etimad.example` |

## Docker

One `Dockerfile` and one `docker-compose.yml` for local, UAT and production, like the wedding backend: the `app` container runs Nginx, PHP-FPM, a queue worker and cron (`schedule:run`, so `documents:expire` runs daily) under supervisord; `pgsql` runs PostgreSQL 17. The settings live in the `environment:` block, each read as `${VAR:-default}`, so they can come from a `.env` next to `docker-compose.yml` (Docker Compose reads it). Answers are in Arabic by default (`APP_LOCALE=ar`).

```bash
SEED=true docker compose up -d --build     # http://localhost:8000, health check at /up
docker compose exec app php artisan admin:create-owner "Your Name" you@example.com --password=secret123
```

On start the container generates `APP_KEY` if it is empty (kept in the storage volume), caches the config outside `local`, runs the migrations, and runs the seeders when `SEED=true`. The `app-storage` volume holds the uploaded documents: back it up with the database. `docker compose down -v` deletes all data.

## API docs

[g4t/swagger](https://github.com/hussein4alaa/swagger) builds the OpenAPI document from the routes, FormRequests and Resources; nothing is annotated. Open `/swagger/documentation` (`?ui=swagger` or `?ui=scalar` for the other interfaces). The version switcher filters to `admin` or `user` routes, and the **Log in** button signs in as a staff member or an applicant and sends the token with every protected request.

The docs are on outside production (`SWAGGER_ENABLED`); title and description come from `SWAGGER_*` in `.env`. `php artisan swagger:cache` writes the document to `storage/app/swagger/doc.json` for production; `--clear` removes it.

## Code layout

- `app/Domain/{Auth,Accounts,Admins,Users,Roles,Permissions,Applications,Documents,DocumentTypes,Governorates,Notifications}/{Actions,Queries}` — one class per use case, with a `handle` method
- `app/Domain/Applications/Checklist.php` — what an application must hold and the status that follows; every status change goes through `RefreshApplicationStatus`
- `app/Services/DocumentFileService.php` — the private disk and the signed links
- `app/Http/Controllers/{Admin,User}` — thin controllers; permission middleware is declared in their constructors
- `routes/admin.php`, `routes/user.php` — mounted under `/api/admin` and `/api/user` in `bootstrap/app.php`
- `app/Enums/Guard.php` — the two guards and what belongs to each
- `database/seeders/PermissionSeeder.php` — the permission catalog per guard; a new module adds its actions there

## Tests

```sh
php artisan test --compact
```

They run on an in-memory SQLite database (see `phpunit.xml`). The tables, their relations and the rules behind them are drawn in [docs/database-schema.md](docs/database-schema.md).

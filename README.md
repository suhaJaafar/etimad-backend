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
php artisan db:seed             # permission catalog and the Super Admin role
php artisan admin:create-owner "Your Name" you@example.com --password=secret123
```

`admin:create-owner` creates the first staff account with the Super Admin role, the only account that can then add the rest of the staff from the API. Running it again for the same email only gives that account the role back and reactivates it.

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

## API docs

[g4t/swagger](https://github.com/hussein4alaa/swagger) builds the OpenAPI document from the routes, FormRequests and Resources; nothing is annotated. Open `/swagger/documentation` (`?ui=swagger` or `?ui=scalar` for the other interfaces). The version switcher filters to `admin` or `user` routes, and the **Log in** button signs in as a staff member or an applicant and sends the token with every protected request.

The docs are on outside production (`SWAGGER_ENABLED`); title and description come from `SWAGGER_*` in `.env`. `php artisan swagger:cache` writes the document to `storage/app/swagger/doc.json` for production; `--clear` removes it.

## Code layout

- `app/Domain/{Auth,Accounts,Admins,Users,Roles,Permissions}/{Actions,Queries}` — one class per use case, with a `handle` method
- `app/Http/Controllers/{Admin,User}` — thin controllers; permission middleware is declared in their constructors
- `routes/admin.php`, `routes/user.php` — mounted under `/api/admin` and `/api/user` in `bootstrap/app.php`
- `app/Enums/Guard.php` — the two guards and what belongs to each
- `database/seeders/PermissionSeeder.php` — the permission catalog per guard; a new module adds its actions there

## Tests

```sh
php artisan test --compact
```

They run on an in-memory SQLite database (see `phpunit.xml`).

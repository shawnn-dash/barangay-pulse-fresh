# Barangay Pulse: Setup, Authentication and Multi-Barangay Foundation

Laravel session authentication with four roles, enforced on the server:

| Role | Who | Area |
|---|---|---|
| `super_admin` | Platform owner | `/superadmin/*` |
| `admin` | Barangay Admin (one barangay each) | `/admin/*` |
| `resident` | Resident | `/resident/*` |
| `youth` | Youth / SK member | `/resident/*` |

## Run it (PHP 8.3+, Composer, Node, MySQL via XAMPP or SQLite)

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
# create the database (e.g. barangay_pulse) and set DB_* in .env, then:
New-Item -ItemType Directory -Force storage\framework\views, storage\framework\cache\data, storage\framework\sessions, storage\framework\testing, storage\logs, bootstrap\cache
php artisan migrate             # non-destructive; never use migrate:fresh on real data
npm install
npm run build                   # rebuild after every update: new pages use new Tailwind classes
php artisan serve               # http://127.0.0.1:8000
```

Tests need the SQLite PHP extension (`extension=pdo_sqlite` and `extension=sqlite3` in php.ini):

```powershell
php artisan test
```

## First-time setup after upgrading from the single-barangay version

1. **Make yourself Super Admin** (your existing admin account keeps its password):
   `php artisan superadmin:create your@email.com --promote`
   or, for a brand-new account: `php artisan superadmin:create you@email.com --name="Your Name"` (password is prompted, 12+ characters).
2. Sign in at `/admin/login`. You land on `/superadmin/dashboard`.
3. **Barangays > Add Barangay** for each barangay (name, unique code, municipality, province).
4. **Barangay Admins > Add Barangay Admin**: pick the barangay and set an initial password. Share it privately.
5. Residents choose their barangay on `/register`.
6. Accounts that existed **before** this update have no barangay and cannot sign in until you assign one:
   **Residents > filter "Not assigned" > pick a barangay > Save**. Old pending/extra admin rows can be removed or re-created as Barangay Admins.

## Console commands

| Command | Purpose |
|---|---|
| `php artisan superadmin:create <email> [--name=] [--promote]` | Create / promote the Super Admin (the only way; no web page) |
| `php artisan admin:create <email> --barangay=<CODE> [--name=] [--promote]` | Create / promote a Barangay Admin (never touches a Super Admin) |

## Security model

* `role`, `barangay_id`, `is_approved`, `is_active` are not mass-assignable; only trusted server code sets them.
* Route middleware `auth` + `role:<roles>` returns 403 for the wrong role, an inactive account, or a missing / inactive barangay, even for an existing session.
* The role comes from the route, never from request input. Super Admin accounts cannot be edited, demoted or deactivated through the Barangay Admin or Resident pages (they respond 404).
* Barangays are deactivated, never deleted. Deactivating one blocks all of its users immediately.
* Login: one generic error for every failure, throttled per email+IP and per IP, session ID regenerated, session invalidated on logout.
* Important admin actions are written to `activity_logs` (viewable at `/superadmin/activity-logs`). No secrets are logged.
* Production: HTTPS, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`.

## Resident records, verification and profiles (Phase 3)

* **Verification statuses:** `Pending Verification` -> `Verified` or `Needs Correction`. New registrations start as *pending*.
  Pending residents can sign in and see a notice; the transaction services (Phase 4) will require *verified*.
* **Barangay Admin > Residents** (`/admin/residents`): list, search, filter (purok / status / type), add (walk-in), view, edit,
  verify, request correction (with a note the resident sees), deactivate / activate. No delete: deactivating archives the account.
  An admin only ever sees residents of their own barangay; another barangay's records answer **404**.
* **Walk-in residents:** the admin enters the details; a temporary password is shown **once**; the resident must choose a new one at first login.
  Admins created by the Super Admin are treated the same way.
* **My Profile** works for every role (`/resident/profile`, `/admin/profile`, `/superadmin/profile`): edit details, change password.
  Changing your login email requires your current password. A verified resident who changes their **name or birth date** goes back to *pending*.
  Passwords: 8+ characters for residents, 12+ for administrators.
* **Forgot password** (`/forgot-password`): emailed single-use link that expires after 60 minutes. The page answers the same way whether or not the
  email has an account. In development `MAIL_MAILER=log` writes the email to `storage/logs/laravel.log`; see `.env.example` for Gmail SMTP.

## What is NOT built yet

Service requests, blotter, health appointments, community reports, announcements, events, projects, Freedom Wall, volunteer, analytics. Those pages are still static mockups. See `PROJECT_PLAN.md`.

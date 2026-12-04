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

## Transactions (Phase 4)

Residents (verified only) and Barangay Admins now work with four real modules. Every item gets an unguessable reference
number (e.g. `IND-26-7KQ3ZX`) and a status history.

| Module | Resident | Barangay Admin |
|---|---|---|
| **Service requests** (Certificate of Indigency, Barangay Clearance, Business Permit, Scholarship, Senior Citizen ID) | `/resident/services` | `/admin/services` |
| **Blotter reports** | `/resident/blotter/create` | `/admin/blotter` |
| **Health appointments** | `/resident/health/create` | `/admin/appointments` |
| **Community reports** (optional photo) | `/resident/reports/create` | `/admin/reports` |
| **My Transactions** (everything the resident submitted) | `/resident/transactions` | |

* **Resident CRUD:** submit, view, **edit while still pending**, **cancel** (the record is kept, nothing is deleted).
* **Admin:** list, search, filter by status/type, open, and process. Status changes follow fixed transitions, some need remarks,
  health appointments need a date and time, blotter hearings need a future date. Admins see only their own barangay.
* **Privacy:** blotter "private notes" are never shown to the resident; residents see "Barangay staff", not admin names.
* **Photos:** stored on the private disk with a random name, served only to the owner and the same-barangay admin; JPG/PNG/WebP up to 2 MB.
* Pending / needs-correction residents can browse but are redirected with a message when they try to submit.

## Community content (Phase 5)

Every barangay-owned record carries its `barangay_id`; admins only ever reach their own barangay (other barangays answer 404);
residents see only **published** records of their own barangay. Nothing is hard-deleted: content is **archived**, Freedom Wall posts
and replies are soft-deleted.

| Module | Resident | Barangay Admin |
|---|---|---|
| **Announcements** (draft / publish / archive, category, urgent flag, audience = everyone or one purok, optional banner) | `/resident/announcements` | `/admin/announcements` |
| **Activities & Events** (youth-only option, capacity, registration, attendance, cancel with reason) | `/resident/activities` | `/admin/activities` (+ participants & attendance) |
| **Infrastructure Projects** (phase + progress, progress-update history, budget, photo) | `/resident/infrastructure` | `/admin/infrastructure` |
| **Freedom Wall** (post, anonymous, rating, like, reply, report, edit/delete own) | `/resident/feedback` | `/admin/feedback` (official replies, status tracking, hide/restore, reports) |
| **Content overview** (browse all barangays, archive content, hide a post; every action audited) | | Super Admin: `/superadmin/content` |

* Event registrations also appear in **My Transactions** (reference `EVT-yy-XXXXXX`).
* Registering / posting / replying / liking / reporting need a **verified** resident; reading does not.
* Banner photos are stored on the private disk and served only through an authorised route (`/media/...`): drafts, archived items and other barangays' images stay private.
* Project phase and progress change **only** through progress updates, so every change leaves a history. A completed or cancelled project is final.

## Dashboards and demo data (Phases 7 and 8)

* **Barangay Admin** (`/admin/dashboard`): live counters, a "Waiting for Action" queue across service requests, blotter, health appointments and community reports, "Needs Attention" (pending longer than 3 days), a 6-month trend, status breakdown, average response time and recent admin activity. The barangay always comes from the signed-in admin, never from the request.
* **Resident** (`/resident/dashboard`): own request counts plus real announcements and upcoming events of their barangay (same visibility rules as the Announcements and Activities pages).
* **Super Admin** (`/superadmin/dashboard`): the same analytics for the whole platform or one barangay (filter).
* The numbers come from `App\Support\BarangayAnalytics`. Charts are plain HTML/CSS (no chart library).
* **Demo data:** `php artisan db:seed --class=DemoSeeder` (local only). See `DEMO_GUIDE.md`.

## Inter-Barangay and Barangay Network

* **Barangay Network** (`/admin/network`): directory of the other *active* barangays with public counts, search, and a public profile per barangay (`/admin/network/{id}`). Only already-published, resident-facing content is shown (announcements for everyone, open upcoming events, published projects, contact details). Residents, transactions, drafts, purok-/youth-targeted posts and the Freedom Wall are never exposed.
* **Inter-Barangay** (`/admin/inter-barangay`): Incoming / Outgoing requests. Types: information, resource sharing, joint activity, assistance (normal or urgent). The receiving admin accepts or declines; either side marks an accepted request completed; the sender can cancel; both talk in a conversation. A badge in the sidebar and a row on the dashboard show how many conversations wait for your reply.
* **Rules (enforced on the server):** a barangay can only see and act on requests it sent or received (anyone else gets 404); the sender is always the signed-in admin's own barangay; only the receiver can accept/decline, only the sender can cancel; finished requests are closed for good; nothing is deleted; every action is written to the activity log. New tables: `coordination_requests`, `coordination_messages` (migration `2026_12_01_000001`, additive).

## What is NOT built yet

Volunteer & Rewards (hours, certificates, points),
project progress photos, email notifications, printable certificates, Terms & Privacy pages. See `PROJECT_PLAN.md`.

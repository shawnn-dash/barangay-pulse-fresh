# Barangay Pulse: Demo and Defense Guide (Phase 8)

## 1. Load the demo data (local machine only)

```powershell
php artisan migrate                      # non-destructive
php artisan db:seed --class=DemoSeeder   # adds sample data; refuses to run in production
```

* It **only adds** rows and does nothing if `@demo.test` accounts already exist. Your real data is never changed.
* Two barangays are created (Mabini = busy, San Roque = small) so you can show that data is isolated per barangay.
* Every account uses an `@demo.test` address. The shared password is `DEMO_PASSWORD` from `.env`, or a random one
  **printed once** at the end of the run. Write it down; it is not stored anywhere else.
* To start over, delete the `@demo.test` users and the two `DEMO-*` barangays (or use a fresh database), then seed again.

| Role | Email | Sign in at |
|---|---|---|
| Super Admin | `superadmin@demo.test` | `/admin/login` |
| Barangay Admin (Mabini) | `admin.mabini@demo.test` | `/admin/login` |
| Barangay Admin (San Roque) | `admin.sanroque@demo.test` | `/admin/login` |
| Verified resident | `maria.santos.mabini@demo.test` | `/` |
| Youth member | `miguel.ramos.mabini@demo.test` | `/` |
| Resident awaiting verification | `noel.castillo.mabini@demo.test` | `/` |

## 2. Suggested 10-minute walkthrough

1. **Resident** (`maria.santos.mabini@demo.test`): dashboard numbers, Community Updates, file a *Certificate of Indigency*, then open **My Transactions** and copy its reference number.
2. **Barangay Admin** (`admin.mabini@demo.test`): dashboard shows the new request in **Waiting for Action**. Open it, move it to *Approved*. Show *Needs Attention*, the monthly chart and **Recent Admin Activity**.
3. Back as the resident: the request now shows *Approved* with the status history.
4. **Data isolation:** sign in as `admin.sanroque@demo.test`. It sees only San Roque's numbers. Try `/admin/residents/<id of a Mabini resident>`: it answers 404.
5. **Role protection:** while signed in as a resident, open `/admin/dashboard`. It answers 403.
6. **Super Admin:** platform totals, filter by barangay, Activity Logs, Content overview.
7. **Inter-barangay:** as `admin.mabini@demo.test` open **Barangay Network**, view San Roque's public profile and **Send a request** (e.g. borrow chairs). Sign in as `admin.sanroque@demo.test` in a second browser: the sidebar badge shows the new request. Accept it, chat, then mark it completed. Open `/admin/inter-barangay/<id of a request between other barangays>` to show the 404.
8. **Pending resident** (`noel.castillo.mabini@demo.test`): can browse, but submitting is blocked until an admin verifies them.

## 3. Pre-demo checklist

- [ ] `php artisan test` is all green (364 tests at the time of writing).
- [ ] `npm run build` was run after the last change (the pages need the compiled CSS).
- [ ] `.env` has `APP_DEBUG=false` for the demo and `APP_ENV=local`.
- [ ] Demo data loaded and the password written down.
- [ ] `php artisan serve` is running; both a resident and an admin browser profile are signed in.
- [ ] Internet is available (the Inter font loads from Google Fonts) or you accept the fallback font.
- [ ] `.env` and `database/database.sqlite` are **not** committed (they are in `.gitignore`).

## 4. Known limits (say these before the panel asks)

Volunteer and Rewards (phase 6), email verification (the barangay verifies residents instead), no live push notifications for inter-barangay messages (the page and badge update on reload),
Terms and Privacy pages, profile photos, custom 403/404/429 pages, and the notification bell (decorative).

## 5. What the tests cover

`php artisan test` runs 364 tests: authentication and roles, multi-barangay isolation, resident records, every transaction
module and its status rules, announcements, activities, projects, the Freedom Wall, password reset, the three dashboards
(correct numbers, correct scoping), the Barangay Network and Inter-Barangay privacy and workflow rules, a **route smoke test** (every page, for every kind of visitor, must never crash and
never open another role's area) and the demo seeder.

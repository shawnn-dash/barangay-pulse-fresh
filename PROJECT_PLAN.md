# Barangay Pulse: Implementation Plan and Progress

## Status

| Phase | Scope | Status |
|---|---|---|
| 1 | Inspect project, plan | Done |
| 2 | Multi-barangay structure, Super Admin, barangay assignment, authorization | **Built; run `php artisan test` to verify** |
| 3 | Resident records, verification, profiles, password change, forgot password | **Built; run `php artisan test` to verify** |
| 4 | Transactions: service requests (5 types), blotter, health appointments, community reports, My Transactions | **Built; run `php artisan test` to verify** |
| 5 | Announcements, activities (+ registration, attendance), infrastructure projects, Freedom Wall, Super Admin content overview | **Built; run `php artisan test` to verify** |
| 6 | Volunteer and rewards | Planned |
| 7 | Real dashboards and analytics | **Built; run `php artisan test` to verify** |
| 8 | Full testing and demo preparation | **Built; see `DEMO_GUIDE.md`** |

## Current state of the pages

Working with real data: login, registration (with barangay), logout, role access, the whole Super Admin area
(dashboard stats, barangays, barangay admins, residents, activity logs).

Also working with real data (Phase 3): Barangay Admin > Residents (CRUD + verification), My Profile for all roles, change password, forgot / reset password.

Also working with real data (Phase 4): service requests, blotter, health appointments, community reports, My Transactions.

Also working with real data (Phase 5): announcements, activities and event registration, infrastructure projects, Freedom Wall, Super Admin content overview and dashboard counts.

Also working with real data (Phase 7): the Barangay Admin, Resident and Super Admin dashboards (live counters, action queue, monthly trend, status breakdown, average response time, recent activity), all scoped to the signed-in user's barangay.

Phase 8: dashboard, route-smoke and demo-seeder tests; `php artisan db:seed --class=DemoSeeder` for demo data; `DEMO_GUIDE.md` (walkthrough and checklist).

Inter-barangay (built after Phase 8): **Barangay Network** is a real directory plus public profile of every other active barangay (published announcements, open events, projects, contacts; never residents or transactions). **Inter-Barangay** is a real coordination desk: requests (information, resource sharing, joint activity, assistance) with accept / decline / complete / cancel and a two-way conversation. A barangay only ever sees requests it sent or received.

Nothing in the admin area is a static mockup any more. Phase 6 (Volunteer and Rewards) was skipped on purpose.

## Design decisions

* One shared database; every barangay-owned table gets `barangay_id` (FK, indexed).
* Super Admin has `barangay_id = NULL` and is platform-level; everyone else needs an active barangay.
* Barangay data isolation will be enforced with a reusable query scope plus Laravel Policies in Phase 3+, not only by hiding menus.
* Statuses and reference numbers (Phase 4): unguessable reference codes, a `transaction_status_history` table for every status change.
* Public Barangay Admin registration does not exist: the Super Admin creates admins.

## Known gaps to schedule

Done (Dec 2026):
- Custom 403/404/419/429/500/503 pages (`resources/views/errors`, inline CSS so they work even if assets are missing).
- Terms of Service and Privacy Policy pages (`/terms`, `/privacy`) with a required, server-validated consent checkbox on registration. The text is a school-project template; have the barangay review it before real use.
- Profile photo upload/remove for every role (private disk, re-encoded to a 320px square JPEG, served only to signed-in people of the same barangay, to admins of other barangays (Inter-Barangay) and to the Super Admin; initial letter when none). Photos now show everywhere a person appears: Freedom Wall posts and replies (never on anonymous posts), admin resident records, request pages, activity participants, Inter-Barangay conversations and the Super Admin lists.
- File-upload hardening: report attachments and banners are now re-encoded (EXIF/GPS stripped, max 1600px), with a pixel-dimension cap against decompression bombs (`App\Support\ImageStore`).
- Forced password change: already enforced for admins created by the Super Admin or a barangay admin; `php artisan admin:create --require-change` now does the same for console-created admins.

Still open: **email verification** (needs a mail provider; would also block demo accounts, and residents are already verified by their barangay).

### Live notifications (Dec 2026)
- Red numbers on the sidebar items for residents, barangay admins and the Super Admin, plus a small pop-up when something new arrives while a page is open. The page asks `/notifications/summary` every ~20 seconds (paused while the tab is hidden), so it needs no paid service or websocket server.
- Residents are told when: an admin changes the status of their request, blotter, appointment or report; an announcement, activity or infrastructure project is published (or a project gets a progress update, or an event is cancelled); someone replies to their Freedom Wall post, or the barangay answers, changes the status of or hides it; their account is verified or a correction is requested.
- Barangay admins are told when: a resident submits a request/report/blotter/appointment, registers or updates their details, posts on the Freedom Wall or reports a post, or another barangay sends a request, message or status change (Inter-Barangay).
- The Super Admin is told when a resident registers or a Freedom Wall post is reported.
- Opening the section (or the exact record) clears its number. Everything is scoped on the server to the recipient's own account and barangay (`App\Support\Notifier`, table `user_notifications`).

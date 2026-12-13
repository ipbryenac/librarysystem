# Keats' Library Collection

An academic **Library Management System** built with **Laravel 12**, **PHP 8.2+**, **MySQL / SQLite**, **Tailwind CSS**, and **Bootstrap + ApexCharts** for managing book inventory, categories, student borrowers, and book circulation.

## Key Features

- **Role-Based Portals & Security**
  - Separate **Administrator** (`/admin/dashboard`) and **Student** (`/student/dashboard`) interfaces protected by `auth`, `admin`, and `student` middleware.
  - Self-registration creates a `student` user along with a linked `Student` library profile inside a database transaction.
  - Registration requires a school ID photo or PDF: the browser can scan it with the camera or upload a file, the document is stored on the **private** disk, and the account stays `pending` until a librarian approves it. Pending or rejected accounts can browse but cannot borrow.
  - Registration POSTs are rate limited, documents are MIME/size checked, and private files are streamed only to authenticated administrators (PDFs download instead of rendering inline). Changing verified identity details reopens review, and deleting an account removes its private document.
  - Explicit role management for admin-created users and protection against deleting administrator accounts.
- **Admin Dashboard & Analytics**
  - Live KPI cards for total books, available copies, registered students, active loans, overdue loans, completed returns, and categories.
  - Interactive **ApexCharts** visualizations for collection breakdown by category and 6-month borrowing vs. return circulation.
  - Real-time **New Arrivals**, **Overdue Alerts** with one-click return actions, and **Recent Loans** feed.
- **Inventory, Borrower & Circulation Management**
  - **Books**: Search and filter by one or several categories (ticks apply immediately), record how many physical **copies** the library owns, auto-generate unique `ISBN-...` identifiers when omitted, and soft-archive books while preserving historical transactions (blocked while any copy is on loan).
  - **Categories**: Full CRUD with relational integrity checks preventing deletion when books are assigned.
  - **Students**: Full CRUD syncing profile updates with linked `User` accounts, an ID-document queue with approve/reject review, and deletion blocked if transaction records exist.
  - **Transactions**: Issue 14-day (or custom due-date) loans with automatic `TXN-...` references, track availability per copy so several readers can hold the same title, filter by `Borrowed` / `Overdue` / `Returned`, and mark returns in one click.
- **Student Self-Service Portal**
  - Summary metrics for active loans, overdue items, and returned books.
  - Personal borrow history table and searchable **Library Catalog**, newest arrivals first, with live "x of y available" badges and instant multi-category filtering.
  - Borrow directly from a catalog card or the 3D shelves, choosing a **7 / 14 / 21-day** loan or a custom stay in a parchment dialog.
- **Reservation &amp; Desk Checkout (4-step circulation)**
  1. **Online request** — a verified student submits a *Request to Borrow* with a loan length (7/14/21/custom days) and a pickup date. The copy is held immediately (max 3 open requests per student; no duplicate request for the same title).
  2. **Claim slip** — the student gets a printable slip (`RSV-...`) with a QR code. The due-date timer has **not** started yet.
  3. **Verification at the desk** — the librarian scans the QR code (or opens the admin reservation), confirms the due date, and the loan is created (`TXN-...`) with the clock starting at that moment. Double-scan is blocked.
  4. **Checkout receipt** — a printable receipt with the transaction number, book, due date, and return instructions is available to both the librarian and the student.
  - Holds expire 48 hours after the requested pickup date; `php artisan reservations:expire` sweeps them (listings also expire stale holds lazily, which suits always-on-sleeping hosts like Render Free).
  - Students are emailed on request, checkout, and librarian cancellation (set real `MAIL_*` SMTP values on the host — locally they go to the log). Overdue loans accrue a fine of ₱10.00/day, shown on the student history, the admin register, and the return confirmation.
- **3D Catalog & Appearance**
  - Shared three.js shelf view (`/catalog-3d`) for admins and students, with search that carries across the card and 3D views, one-finger shelf swiping on phones, and a flip control between both ways of browsing.
  - Admins can add a book or category straight from the 3D catalog; saving returns to the shelves so the new volume appears immediately.
  - Per-browser appearance settings (parchment/night theme, paper grain, cursive flourishes, text size, reduced motion) available from both the reader and admin panels.

## Tech Stack

- **Backend**: PHP 8.2+, Laravel 12, Laravel Breeze, Eloquent ORM
- **Frontend**: Blade, Tailwind CSS, Alpine.js, Bootstrap 5 (admin theme), ApexCharts, Vite
- **Database**: SQLite (default, including automated testing) with optional MySQL for production / Docker
- **Testing**: Pest PHP (`pestphp/pest` + `pestphp/pest-plugin-laravel`)
- **Deployment**: Docker (`php:8.3-fpm-alpine` + Nginx + Supervisor)

## Local Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

`database/schema/sqlite-schema.sql` stores the current SQLite schema so fresh installs and test runs can load it directly. After adding migrations, refresh it with:

```bash
php artisan schema:dump --database=sqlite
```

Local snapshots in `database/backups/` are git-ignored because they can contain reader records. Create a SQLite snapshot with `sqlite3 database/database.sqlite .dump > database/backups/oopsystem_backup.sqlite.sql` and restore it with `sqlite3 database/database.sqlite < database/backups/oopsystem_backup.sqlite.sql`.

### Demo Accounts (Created by `DatabaseSeeder`)

| Role | Student ID | Email | Password |
| --- | --- | --- | --- |
| Admin | — | `admin@keatslibrary.test` | `password` (local fallback) |
| Student | `24-57197` | `esparterofretchelyn@gmail.com` | preserved local hash |
| Student | `24-94677` | `dandinprince@gmail.com` | preserved local hash |

The seeder never replaces the password of an account that already exists. On a fresh database it falls back to `SEED_DEFAULT_PASSWORD` (default `password`) unless a bcrypt hash is supplied for that account.

## Deploying to Render (Free demo)

`render.yaml` describes a free Docker web service. Connect the repository to Render and create a Blueprint; Render builds the Dockerfile and runs `docker/entrypoint.sh` on every boot.

Set these secrets in the Render dashboard (they are marked `sync: false` in the blueprint):

| Variable | Value |
| --- | --- |
| `SEED_ADMIN_PASSWORD_HASH` | the local bcrypt hash for the admin account |
| `SEED_STUDENT_1_PASSWORD_HASH` | the local bcrypt hash for Fretchelyn |
| `SEED_STUDENT_2_PASSWORD_HASH` | the local bcrypt hash for Prince Bryan |

Also set a fixed, valid `APP_KEY` (`base64:` with exactly 32 decoded bytes) and `SESSION_DRIVER=cookie`. Cookie sessions are encrypted with `APP_KEY`, so a stable key keeps the admin/student login and CSRF token valid when the free instance sleeps and restarts. If `APP_KEY` is left blank, the entrypoint generates a fresh key on each boot and everyone is logged out after a restart.

At startup the entrypoint creates the SQLite file, runs `migrate --force`, seeds the demo dataset, caches config/routes/views, and starts Nginx + PHP-FPM on Render's `PORT`.

**Important:** Render Free services have an ephemeral filesystem. The SQLite database and uploaded registration documents are recreated from the seeder on every restart or redeploy, and books/loans added afterwards are lost. Cookie sessions survive restarts as long as `APP_KEY` stays fixed. That is fine for a demo; attach a paid persistent disk (or use an external database and object storage) before treating the deployment as real storage.


## Running Tests

```bash
php artisan test
```

The test suite runs against an in-memory SQLite database configured in `phpunit.xml` and covers authentication, role-based access control, category/book/student/user CRUD, borrow/return lifecycle rules, and dashboard rendering.

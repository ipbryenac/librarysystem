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

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@keatslibrary.test` | `password` |
| Student | `student@usm.edu.ph` | `password` |

## Running Tests

```bash
php artisan test
```

The test suite runs against an in-memory SQLite database configured in `phpunit.xml` and covers authentication, role-based access control, category/book/student/user CRUD, borrow/return lifecycle rules, and dashboard rendering.

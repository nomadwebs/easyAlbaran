# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Setup

1. Initialize the database:
   ```bash
   mysql -u root -p < sql/schema.sql
   ```
2. Review `config.php` — adjust DB credentials, SMTP settings, and company info.
3. Start the dev server:
   ```bash
   php -S localhost:8000 -t public
   ```
4. Open `http://localhost:8000`. Default credentials: `admin` / `frutas123` (set in `config.php`).

There is no build system, package manager (Composer/npm), test framework, or linter configured.

## Architecture

**Stack**: PHP (no framework) + Vanilla JS + Tailwind CSS (CDN) + MySQL via PDO.

The app is a delivery-note (albarán) manager for a fruit company. It follows a simple two-layer architecture:

- **`public/`** — SPA frontend. `index.html` + `app.js` handle all UI, form logic, real-time totals calculation, and `fetch()` calls to the API.
- **`api/`** — PHP endpoints returning JSON (except `previewAlbaran.php` which returns HTML). Each file is a standalone request handler.
- **`lib/bootstrap.php`** — Shared utilities: `getPdo()`, `requireAuth()`, `jsonResponse()`, `requireMethod()`. Every API file includes this.
- **`config.php`** — Single source of truth for DB, SMTP, company info, and auth credentials.
- **`sql/schema.sql`** — Creates `easy_albaran` DB with two tables: `albaran_headers` and `albaran_lines` (one-to-many).

**Auth**: Session-based. `requireAuth()` in bootstrap checks `$_SESSION['authenticated']`. Credentials live in `config.php['auth']`.

**PDF**: No PDF library. `previewAlbaran.php` renders print-ready HTML from `lib/albaran_pdf_template.php`. Users print-to-PDF from the browser.

**Email**: Custom socket-based SMTP in `lib/smtp_mailer.php` (no external library). Configured via `config.php['smtp']`.

**Transactions**: `postAlbaran.php` uses a PDO transaction to atomically insert the header and all line items. Auto-generates IDs like `ALB-YYYYMMDD-HHmmss`.

## Key conventions

- All API responses use the shape `{ success, message, data?, error? }`.
- Prepared statements are used everywhere — no raw string interpolation in SQL.
- `ob_start` / `ob_get_clean` is used in template files to capture HTML output.
- No ORM, no migrations system — schema changes require manual SQL.

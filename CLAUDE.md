# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Setup

1. Initialize the database (fresh install):
   ```bash
   mysql -u root -p < sql/schema.sql
   ```
   Existing databases are upgraded by running the scripts in `sql/migrations/` in order (e.g. from phpMyAdmin).
2. Copy `config_example.php` to `config.php` (gitignored) and adjust DB, SMTP and company info. `config.php` picks the local DB when the host is `localhost`/`127.0.0.1` (or CLI) and the production DB otherwise.
3. Run locally either via XAMPP at `http://localhost/easyAlbaran/public/` or:
   ```bash
   php -S localhost:8000 -t public
   ```
4. Login credentials are set in `config.php` (`auth`); never commit real ones — the repo is public.

There is no build system, test framework, or linter. The only third-party code is dompdf, vendored (release bundle, no Composer) in `vendor/dompdf/`.

## Architecture

**Stack**: PHP 8.1+ (no framework) + Vanilla JS + Tailwind CSS (CDN) + MySQL/MariaDB via PDO.

Delivery-note (albarán) manager for a fruit company:

- **`public/`** — web root. `index.html` + `app.js` are a small SPA with three tabs: Albaranes, Clientes, Productos. All API calls use paths relative to `index.html` (`api/...`) so it works both as web root and under a subfolder.
- **`public/api/`** — one PHP file per action, returning JSON (except `previewAlbaran.php` → HTML and `pdfAlbaran.php` → PDF).
- **`public/lib/bootstrap.php`** — `getPdo()`, `requireAuth()`, `requirePostMethod()`, `jsonResponse()`, `readJsonBody()`, `serverError()`. Every API file includes this.
- **`public/lib/albaran_repository.php`** — shared albarán logic: input validation/normalization (net weight is recomputed server-side), numbering, line inserts, `fetchAlbaran()`, logo embedding.
- **`public/lib/albaran_pdf_template.php`** — `renderAlbaranHtml()` (table-based layout so dompdf renders it) and `renderAlbaranPdf()`.
- **`public/lib/smtp_mailer.php`** — socket SMTP (SSL 465 or STARTTLS 587) with attachments and optional `Reply-To` (`smtp.reply_to`). Email is disabled while `smtp.password` is empty. The send dialog (`#emailDialog` in `index.html`) lets the user add an optional extra paragraph; its live preview in `renderEmailPreview()` must stay in sync with the body built in `sendAlbaran.php`.
- **`config.php`** (project root, outside web root) — DB, SMTP, company info, auth.

**Data model** (`sql/schema.sql`): `clients`, `products` (name, tarifa €/kg, description — internal note, not printed), `albaran_headers` (client data is copied as a snapshot; `client_id` is an optional link, `ON DELETE SET NULL`; `status` is `activo`/`anulado`), `albaran_lines` (`ON DELETE CASCADE`).

**Albaranes are never deleted**: they are cancelled (`status = 'anulado'`) and can be reactivated; cancelled ones cannot be edited. Numbers look like `0001-26`, sequential per year of the albarán date (optional per-year starting number in `config.php` → `albaran.first_numbers`), and are kept when editing.

**Preview before saving**: the form is POSTed (field `payload`, JSON) to `previewAlbaran.php` in a new tab.

## Key conventions

- All JSON responses use the shape `{ success, message, data? }`. Technical error details go to the PHP error log via `serverError()`, not to the client (exception: SMTP errors are shown so the mail setup can be fixed).
- Prepared statements everywhere — no string interpolation in SQL.
- Escape everything inserted with `innerHTML` in `app.js` using `esc()`.
- User feedback goes through `notify(type, message, { title, items, key, timeout })` in `app.js` (toasts: `error`/`warning` persist, `success`/`info` auto-dismiss; same `key` replaces). The albarán form is validated client-side (`validateAlbaranForm()`, mirroring `normalizeAlbaranInput()`) before preview/save, so errors never open a new tab.
- Bump the `?v=` on `<script src="app.js?v=N">` in `index.html` whenever `app.js` changes (stale cached JS leaves the page blank).
- No ORM, no migration runner — schema changes go in a new `sql/migrations/NNN_*.sql` file and in `sql/schema.sql`.

# PG Browser

A lightweight PostgreSQL administration UI built with **PHP 8.3** and **PDO**, designed to run in production with zero Node.js runtime. Browse schemas and tables, inspect indexes and constraints, run SQL in Ace Editor, import/export datasets, and inspect `pg_settings`.

## Architecture Decisions

- **No Node.js Runtime in Production:** Tailwind CSS 3 (`tailwind.config.js`) is precompiled locally into `assets/css/`. Production hosts only need PHP 8.1+ (`pdo_pgsql`) and Composer libraries (`PhpSpreadsheet`, `Dompdf`).
- **Per-Database Connection Pooling (`db.php`):** `DB::pdo($dbname)` caches lazy PDO connections per selected database with strict exception error handling and associative fetch defaults, paired with identifier quoting via `DB::qi()`.
- **Clean URL Routing (`config.php` + `.htaccess`):** Database-scoped views (`tables`, `query`, `import`, `export`, `data`, `structure`) map cleanly to `/<page>/<db>/<schema>/<table>` paths via rewrite rules while preserving REST-style query fallbacks.
- **Progressive UX Over Full SPA Overhead:** HTMX and Alpine.js handle paginated data tables (`ROWS_PER_PAGE = 25`), sorting, inline search, and modal actions without hydrating a heavy frontend bundle.

## Modules & Features

| Area | Page | Capabilities |
|---|---|---|
| Overview | `pages/dashboard.php` | Server metrics and per-database storage breakdown (`Chart.js`) |
| Databases | `pages/databases.php` | List, create, and bulk drop databases |
| Tables & Views | `pages/tables.php` | Browse, create (drag-to-reorder columns via `Sortable.js`), truncate, drop |
| Structure | `pages/structure.php` | Inspect and alter columns, indexes, and constraints |
| Data Browser | `pages/data.php` | Paginated rows (`25`/page), sort, filter, inline CRUD, Tippy tooltips for long cells |
| SQL Console | `pages/query.php` | Ace Editor with SQL syntax highlighting and `Ctrl+Enter` execution |
| Import / Export | `pages/import.php`, `pages/export.php` | Import `SQL`, `CSV`, `XLSX`, `JSON`; export `CSV`, `XLSX`, `PDF`, `SQL`, `JSON`, or multi-DB `ZIP` |
| Admin & Config | `pages/serverconfig.php`, `pages/users.php` | Browse/update `pg_settings` (`ALTER SYSTEM SET`) and inspect PostgreSQL roles |

## Stack

| Layer | Technology |
|---|---|
| Backend | PHP `8.1+` (`8.3` target), `pdo_pgsql` |
| Styling | Tailwind CSS 3 (precompiled static CSS) |
| Frontend | HTMX, Alpine.js, Ace Editor |
| UI Extras | Tippy.js, Tom Select, Flatpickr, Sortable.js, Chart.js, Prism.js |
| Exports | `phpoffice/phpspreadsheet` (`XLSX`), `dompdf/dompdf` (`PDF`) |

## Setup

```bash
# 1. Configure PostgreSQL & auth settings
cp .env.example .env
nano .env

# 2. Install PHP dependencies
composer install

# 3. Build CSS bundle (development / styling changes only)
npm install
npm run build:css
```

Serve via Apache (`.htaccess` included with `mod_rewrite`) or Nginx:

```nginx
location /pgbrowser {
    try_files $uri $uri/ /pgbrowser/index.php?$query_string;
}
```

## Environment Variables

| Variable | Description | Default |
|---|---|---|
| `PG_HOST` | PostgreSQL host | `127.0.0.1` |
| `PG_PORT` | PostgreSQL port | `5432` |
| `PG_USER` | PostgreSQL user | `postgres` |
| `PG_PASSWORD` | PostgreSQL password | _(empty)_ |
| `APP_USERNAME` | Web UI login username | `admin` |
| `APP_PASSWORD` | Web UI login password | — |
| `APP_SECRET` | Session signing secret | — |

## Security Notes

- Always change `APP_PASSWORD` and `APP_SECRET` before exposing an instance outside `localhost`.
- The SQL console (`DB::queryRaw`) executes user-supplied SQL intentionally — treat PG Browser as an internal/VPN-restricted admin surface, never public-facing.
- `.env` is excluded via `.gitignore`.

## License

Licensed under the [MIT License](LICENSE).

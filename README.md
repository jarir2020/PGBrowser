# PG Browser

A lightweight PostgreSQL admin tool built with PHP 8.3. Browse tables, run queries, import/export data, and manage server config — no Node.js runtime required in production.

## Features

- **Databases** — list, create, drop with bulk selection
- **Tables & Views** — browse, create (with drag-to-reorder columns), truncate, drop
- **Data** — paginated rows, sort, search, insert, edit, delete, Tippy tooltips on long values
- **Query Editor** — Ace Editor with SQL syntax highlighting, Ctrl+Enter to run, history
- **Structure** — view and modify columns, indexes, constraints
- **Import** — SQL, CSV, XLSX, JSON
- **Export** — CSV, XLSX, PDF, SQL, JSON per table; ZIP bundle for multiple databases
- **Server Config** — browse and edit `pg_settings` via `ALTER SYSTEM SET`
- **Users & Roles** — view PostgreSQL roles
- **Dashboard** — server stats + database size chart (Chart.js)

## Stack

| Layer | Technology |
|-------|-----------|
| Backend | PHP 8.3, PDO |
| Styling | Tailwind CSS 3 (local build) |
| Frontend | Alpine.js, HTMX, Ace Editor |
| UI extras | Tippy.js, Tom Select, Flatpickr, Sortable.js, Chart.js, Prism.js |
| Export | PhpSpreadsheet (XLSX), Dompdf (PDF) |

## Requirements

- PHP 8.1+
- PostgreSQL (any recent version)
- Composer
- Node.js + npm (build step only)

## Setup

```bash
# 1. Clone / copy to your web root
cp .env.example .env

# 2. Edit .env with your PostgreSQL credentials
nano .env

# 3. Install PHP dependencies
composer install

# 4. Install and build CSS
npm install
npm run build:css

# 5. Point a web server at the project root
#    Apache: .htaccess included (mod_rewrite required)
#    Nginx: see note below
```

### Nginx rewrite rule

```nginx
location /pgbrowser {
    try_files $uri $uri/ /pgbrowser/index.php?$query_string;
}
```

## Environment Variables

| Variable | Description | Default |
|----------|-------------|---------|
| `PG_HOST` | PostgreSQL host | `127.0.0.1` |
| `PG_PORT` | PostgreSQL port | `5432` |
| `PG_USER` | PostgreSQL user | `postgres` |
| `PG_PASSWORD` | PostgreSQL password | _(empty)_ |
| `APP_USERNAME` | Web UI login username | `admin` |
| `APP_PASSWORD` | Web UI login password | — |
| `APP_SECRET` | Session secret | — |

## Development

```bash
# Watch and rebuild CSS on file changes
npm run watch:css
```

After adding new Tailwind classes to any PHP template, run `npm run build:css` to regenerate `assets/css/tailwind.css`.

## Security Notes

- Change `APP_PASSWORD` and `APP_SECRET` before exposing to any network.
- The app executes raw SQL from the query editor — restrict access accordingly.
- `.env` is excluded from git; never commit credentials.

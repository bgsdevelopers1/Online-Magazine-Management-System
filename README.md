# Online Magazine Management System

A PHP 8.2 web application backed by **Cloudflare D1 (SQLite)** over REST API, containerized with **Docker** for seamless deployment on **Render**.

## Features

- **Public Portal**
  - Browse published magazines sorted by newest first
  - Full-text search across title, description, category, and author
  - Filter magazines by active category
  - View magazine details, rich-formatted descriptions, embedded PDF reader, and verified comments
  - Guest comment submission (held for administrator moderation)
- **Author & Administrator Panel (`/admin`)**
  - Secure bcrypt authentication (`password_hash` / `password_verify`) with CSRF protection
  - Author self-registration (requires admin verification before login)
  - Role-based access control (Administrator vs. Author)
  - Full CRUD for magazines (cover image + PDF upload with MIME/magic-byte validation)
  - Comment moderation (verify / delete)
  - Admin-only category management, user verification/management, and system settings
- **Operations & Security**
  - `/health.php` JSON endpoint pinging Cloudflare D1 (`{"status":"ok","database":"connected"}`)
  - Parameterized `?` SQLite queries (no `mysqli`) via `includes/D1Client.php`
  - Atomic `batch()` query support with cURL + TLS stream fallback
  - Strict `?page=` allowlist (no LFI), `htmlspecialchars` output escaping, sanitized HTML descriptions
  - Proxy-aware session cookies (`HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS)
  - `.htaccess` denies HTTP access to `.env`, `schema.sql`, `includes/`, `database/`, and config files

## Project Structure

```text
├── admin/                  # Admin & Author dashboard, CRUD modules, login/register
├── classes/                # DBConnection, Login, Master, SystemSettings, Users
├── dist/                   # AdminLTE CSS/JS, custom styles, fallback images
├── includes/
│   ├── D1Client.php        # Cloudflare D1 REST API client
│   ├── env.php             # .env loader (supports CF_* and CLOUDFLARE_* names)
│   └── security.php        # Sessions, CSRF, escaping, RBAC, upload validation
├── inc/                    # Public layout header, navbar, footer
├── plugins/                # Bundled frontend libraries (jQuery, Bootstrap, DataTables, Select2, Summernote)
├── uploads/                # Uploaded covers, logos, avatars, banners, PDFs
├── config.php              # App bootstrap
├── health.php              # Health check endpoint for Render
├── index.php               # Public front controller with strict page allowlist
├── initialize.php          # Environment + base URL detection
├── schema.sql              # SQLite / D1 schema & seed data (no BEGIN/COMMIT)
├── Dockerfile              # php:8.2-apache with dynamic $PORT binding
├── .dockerignore
├── .env.example
├── .htaccess
└── render.yaml             # Render Docker blueprint
```

## Default Seed Accounts

> Change all default passwords immediately after your first login in production.

| Role | Username | Password |
| :--- | :--- | :--- |
| Administrator | `admin` | `Admin@123` |
| Author | `jsmith` | `Author@123` |
| Author | `cblake` | `Author@123` |

## Environment Variables

Copy `.env.example` to `.env` for local development (never commit `.env`). Both `CF_*` and `CLOUDFLARE_*` variable names are supported:

```env
CF_ACCOUNT_ID=your_cloudflare_account_id
API_TOKEN=your_cloudflare_api_token
CF_D1_DATABASE_ID=your_cloudflare_d1_database_id
APP_TIMEZONE=Asia/Kolkata
```

## Database Setup (Cloudflare D1)

Run `schema.sql` against your Cloudflare D1 database (via Wrangler, Cloudflare Dashboard Console, or the D1 REST API). The schema uses `CREATE TABLE IF NOT EXISTS` and `INSERT OR IGNORE`, and intentionally omits `BEGIN TRANSACTION` / `COMMIT` since Cloudflare D1 manages transactions automatically.

## Local Development

```bash
cp .env.example .env
# Fill in your Cloudflare D1 credentials in .env

php -S localhost:8080
```

Visit:
- Public site: `http://localhost:8080/`
- Admin panel: `http://localhost:8080/admin/login.php`
- Health check: `http://localhost:8080/health.php`

## Deploy on Render (Docker)

1. Push this repository to GitHub (`main` branch).
2. In Render, click **New -> Web Service** (or **New -> Blueprint** using `render.yaml`).
3. Connect the GitHub repository and confirm Runtime is **Docker**.
4. Set **Health Check Path** to `/health.php`.
5. Under **Environment**, add your Cloudflare credentials (`CF_ACCOUNT_ID`, `API_TOKEN`, `CF_D1_DATABASE_ID`, `APP_TIMEZONE`).
6. Deploy and verify `/health.php` returns `{"status":"ok","database":"connected"}`.

# Social Project OS
### Integrated Social Project, Volunteer & Impact Management System

> *"Make the work visible, make the responsibility clear, and make the impact measurable."*

**Social Project OS** is a Human-Centered, ISO-aligned Modular Monolith built with **Laravel**, **React + TypeScript + Inertia.js**, **Tailwind CSS v4**, and **MySQL 8** (with PWA & Capacitor Android readiness).

---

## Architecture & Engineering Documentation

All 8 foundational design documents live under [`docs/`](./docs/README.md):
- [01-srs.md](./docs/01-srs.md) — Software Requirements Specification (`FR-01`–`FR-20`)
- [02-system-architecture.md](./docs/02-system-architecture.md) — 20-Domain Modular Monolith & PWA/Android Architecture
- [03-erd.md](./docs/03-erd.md) — Complete Entity Relationship Diagrams
- [04-rbac-permission-matrix.md](./docs/04-rbac-permission-matrix.md) — 7-Role RBAC & Policy Scoping Invariants
- [05-user-flows.md](./docs/05-user-flows.md) — Role Journeys & Cross-Role State/Sequence Diagrams
- [06-database-schema-migration-plan.md](./docs/06-database-schema-migration-plan.md) — Phased MySQL 8 Schema Plan
- [07-ui-ux-sitemap.md](./docs/07-ui-ux-sitemap.md) — HCD Design System (`#144D29` Forest Green) & Sitemap
- [08-implementation-roadmap.md](./docs/08-implementation-roadmap.md) — 7-Phase Delivery Roadmap

---

## Local Development Setup

### Prerequisites
- PHP 8.3+ (tested on PHP 8.4)
- Composer 2.x
- Node.js 20+ & npm
- MySQL 8 (or SQLite for rapid local testing)

### Quick Start
```powershell
# 1. Install dependencies
composer install
npm install

# 2. Configure environment
copy .env.example .env
php artisan key:generate

# 3. Migrate & seed core data (7 roles, 57 permissions, organization, agreement v1.0, GHG factors)
php artisan migrate:fresh --seed

# 4. (Optional) Seed realistic demo data for local exploration
php artisan db:seed --class=DemoDataSeeder

# 5. Build frontend assets & run servers
npm run build
php artisan serve
```

### Demo Accounts (Local Development Only)
Password for all local seeded accounts is `password`:
| Role | Email |
|---|---|
| Super Administrator | `admin@socialproject.local` |
| Board / Advisory Board | `board@socialproject.local` |
| Project Officer (PO) | `po@socialproject.local` |
| Program Leader | `leader@socialproject.local` |
| Volunteer / Member | `volunteer@socialproject.local` |

> **Production Security:** Password sign-in is automatically disabled outside `local`/`testing` environments. Production enforces **Google OAuth + Invitation-Only Registration**.

---

## Required Environment Variables

| Variable | Description |
|---|---|
| `DB_CONNECTION` | `mysql` in production (`sqlite` supported for local/CI) |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL 8 connection details |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Google OAuth 2.0 credentials for invitation-only login |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM_ADDRESS` | Transactional email for invitations & notifications |
| `QUEUE_CONNECTION` | `database` or `redis` (run `php artisan queue:work`) |

---

## Production Operations (Nginx + PHP-FPM + Queue + Scheduler)

1. **Queue Worker:** run via Supervisor:
   ```bash
   php artisan queue:work --sleep=3 --tries=3 --max-time=3600
   ```
2. **Laravel Scheduler (Cron):**
   ```cron
   * * * * * cd /var/www/social-project-os && php artisan schedule:run >> /dev/null 2>&1
   ```
   Automatically executes `attendance:prune-expired-evidence` daily at 02:00 to enforce selfie data retention policies.
3. **Android Packaging (Capacitor):**
   - Point Capacitor `server.url` to your HTTPS deployment origin (or bundle `public/build`) — all web, PWA, and Android clients share the exact same Laravel backend, Sanctum `/api/v1` endpoints, and Policies with zero duplicated business logic.

---

## Verification & Testing

```powershell
# TypeScript strict check
npx tsc --noEmit

# Production Vite build
npm run build

# Automated Unit & Feature Test Suite (34 tests, 177 assertions)
php artisan test
```

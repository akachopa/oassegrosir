# SimpleFun Restaurant OS

Restaurant Profit & Operations Management System berbasis SaaS: multi-company, multi-brand, multi-outlet. Blueprint lengkap ada di [PLAN.md](PLAN.md).

> Backend = ERP lengkap. Frontend = aplikasi kerja yang sangat sederhana.

## Stack

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 13.x (PHP 8.5) |
| Database | PostgreSQL |
| Cache/Queue/Session | Redis |
| Frontend | Inertia.js + Vue 3 + TypeScript |
| CSS | Tailwind CSS 4 |
| Auth | Session + Laravel Sanctum |

## Setup Development

Prasyarat: PHP 8.5 (ekstensi pgsql, redis, mbstring, intl, bcmath), Composer, Node.js 22+, PostgreSQL, Redis.

```bash
# 1. Dependensi
composer install
npm install

# 2. Environment
cp .env.example .env
php artisan key:generate
# sesuaikan kredensial DB_* dan REDIS_* di .env

# 3. Database + demo data
php artisan migrate --seed

# 4. Jalankan
composer run dev   # server + queue + vite sekaligus
# atau: php artisan serve & npm run dev
```

## Akun Demo

Seeder membuat tenant `SimpleFun Demo Food` dengan brand `Resto Nusantara` (2 outlet). Semua kata sandi: `password`.

| Email | Peran | Scope |
|---|---|---|
| owner@demo.simplefun.test | Owner | Seluruh perusahaan |
| manager@demo.simplefun.test | Outlet Manager | Outlet Sudirman |
| cashier@demo.simplefun.test | Cashier | Outlet Sudirman |
| kitchen@demo.simplefun.test | Kitchen | Outlet Sudirman |
| warehouse@demo.simplefun.test | Warehouse | Outlet Pantai Panjang |

## Testing

Test berjalan di PostgreSQL (database `simplefun_test`, lihat `phpunit.xml`).

```bash
php artisan test        # seluruh suite
./vendor/bin/pint       # code style (PSR-12)
npx vue-tsc --noEmit    # typecheck frontend
```

## Arsitektur Singkat

- **Modular monolith** dengan domain layer di `app/Domain/{Tenant,Identity,Audit,...}` — lihat PLAN.md bagian 48.
- **Multi-tenant** single database: semua model tenant-scoped memakai trait `BelongsToTenant` (global scope + auto-fill `tenant_id` dari `TenantContext`).
- **Akses** = role (permission) + scope organisasi (company/brand/region/outlet) — keputusan akhir selalu di backend via `AccessService`, middleware `permission:*`, dan Gate.
- **Audit trail** untuk aktivitas wajib audit via `AuditLogger`.
- **ID** memakai UUIDv7; nilai uang/qty memakai `numeric` (lihat PLAN.md bagian 33).

## Status Implementasi

Mengikuti urutan sprint PLAN.md bagian 47:

- [x] Sprint Foundation — setup, tenant, auth, role/permission/scope, audit, UI shell, context company/outlet
- [ ] Sprint Master — units, items, supplier, menu, recipe, modifier
- [ ] Sprint Inventory — ledger engine, batch, balance, adjustment, stock take, transfer
- [ ] Sprint Procurement, Production, Sales, Finance, Command Center

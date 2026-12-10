# D'RESTO — Phase 4.5 Group Bookings & Expanded Catalog

Web-Based Restaurant Reservation and Table Management System (CCP401, Asia e University).
Scope: one outlet, no customer accounts, admin/manual payments only.

> Academic scope note: this phase extends the original CCP400 reservation
> workflow with large-group and custom-seating support while keeping the
> single-outlet scope. Group/area/quotation behaviour below is the extension
> design, not a claim about the original proposal text.

## Phase 1 delivered (kept intact)
- Laravel 11.57.1 + Blade + Tailwind + Alpine.js + Vite
- PostgreSQL `dresto_dev` (host 127.0.0.1:5432, user macbookair)
- Breeze Blade admin auth: `/admin/login` → `/admin/dashboard`, throttle 5/min, role admin/staff + is_active check, `admin` middleware, public register disabled
- 12 tables, models + relations, NUMERIC(10,2) for money, price snapshots
- Idempotent seeders, Black & Gold design system, services skeleton
- Tests: auth, schema, seed, availability, code generator

## Phase 2 delivered (this)
- Full homepage: hero (local `restaurant/hero.jpg` + overlay), About (hours/areas/facilities/payments), Featured Menu (6 cards from DB), Special Packages (3), Why D'RESTO, How It Works (7-step preview), approved Reviews, rich footer — no fake claims
- `/menu`: all 13 DB items, matching local photos, server-side category tabs + search (`?category=`, `?q=`), MYR prices, availability badges, responsive 1/2/3-col grid, empty state
- `/packages`: Romantic Dinner / Birthday Celebration / Family Gathering with covers, price, guest capacity, inclusions, add-ons; honest disabled CTA (“Reservation flow arrives in Phase 3”) — zero fake `/reservation` links site-wide
- `/reviews`: read-only approved reviews, paginated (submission ships Phase 3–4)
- Media: 13 menu + 3 package + 1 hero photos, Pexels License, verified slug-match, stored locally (`storage/app/public/{menus,packages,restaurant}/`, ~1.3 MB, 800px/1600px), attribution in `docs/IMAGE_ATTRIBUTION.md`, `menu-photo` fallback retained for missing files
- Tests added: `PublicWebsiteTest` (9 tests: sections, filter, search, empty state, honest CTA, approved-only, local-file existence)

## Requirements
PHP ^8.2, Composer, Node 24 + npm, PostgreSQL 14+ (tested 18.4 via Postgres.app).

## Setup
```bash
cd "Reservasi_Apps"
cp .env.example .env   # fill DB_* + ADMIN_EMAIL/ADMIN_PASSWORD
createdb dresto_dev
composer install
npm install --cache /tmp/npm-cache-dresto
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```
Note: `~/.npm/_cacache` on this machine contains root-owned files; use `--cache /tmp/npm-cache-dresto` for npm. Fix permanently with `sudo chown -R $(id -u):$(id -g) ~/.npm`.

Admin: `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env` (never hardcoded). Login at `/admin/login`.

## Useful commands
- `php artisan migrate --seed`
- `php artisan test`
- `npm run build` / `npm run dev`
- `php artisan storage:link`

## Media (Phase 2)
`photo_path`/`cover_path` populated for all 13 menus + 3 packages (see `docs/IMAGE_ATTRIBUTION.md` for Pexels source pages + photographers). Files live under `storage/app/public/{menus,packages,restaurant}/`, served via `php artisan storage:link`. `x-menu-photo` falls back to a labelled placeholder if a file is missing. Admin replace/remove UI ships in Phase 4.

## Security audit (Phase 2, `composer audit`)
4 advisories, all in `laravel/framework` 11.57.1 — **no compatible patched release exists on the 11.x branch** (fixes landed only in 12.x/13.x), so they cannot be fixed without violating the academic Laravel-11 requirement:
- PKSA-d5tc-s1qs-h781 (low, CVE-2026-102279): XSS in debug-page info — not exploitable here (`APP_DEBUG=false` in prod; debug pages never deployed).
- PKSA-m5cs-t1y6-qpcs (medium): signed-URL path confusion — Phase 2 uses no signed URLs.
- PKSA-3r5d-mb8f-1qw9 / PKSA-mdq4-51ck-6kdq (high, CRLF in default email rule) — mitigation: login uses `email` validation + throttle; revisit in Phase 5.
`policy.advisories.block=false` in `composer.json` is an install allowance only, NOT a security fix. `composer outdated`: framework 13.42.0 / tinker 3 / phpunit 13 are major upgrades (out of scope); `laravel/pail` 1.3.0 minor unrelated to advisories — dependencies intentionally untouched to keep the build stable.

## Availability rule (for Phase 3)
`existing_start < requested_end AND existing_end > requested_start`, validated in transaction with row locking. Maintenance tables excluded; capacity enforced server-side.

## Known limitations (Phase 2 — superseded by Phase 3 where noted)
- ~~Reservation wizard, SVG floor plan, status tracking not built (Phase 3)~~ — BUILT in Phase 3 (see above).
- Admin CRUD + floor-plan editor + review moderation not built (Phase 4).
- Review submission not built (Phase 3–4); `/reviews` is read-only.
- Pagination uses default Laravel styling (dark-theme polish pending).
- No screenshots captured (no headless browser in this environment); verification via `php artisan test` + curl status/content checks.
- PHP 8.5 deprecation warnings for `PDO::MYSQL_ATTR_SSL_CA` (MySQL-only constants) — harmless on pgsql.
- ERD diagram pending Phase 5 docs.

## Phases
- Phase 1: foundation ✅
- Phase 2: public website ✅
- Phase 3: 7-step wizard + SVG + concurrency ✅
- Phase 4: admin modules ✅
- Phase 4.5: group bookings + expanded catalog ✅ (this)
- Phase 5: polish, full tests, ERD

## Phase 4 delivered (this)
- Admin shell: 8-item sidebar (Dashboard, Reservations, Menu Categories, Menus, Packages, Tables, Areas & Floor Plan, Reviews) with active states, collapsible mobile nav, topbar with staff identity, logout confirm, flash success/error, per-form delete confirms, pagination, empty states.
- Dashboard: live cards (today/pending/confirmed/completed, KL date) + recent reservations + upcoming bookings + status summary + quick actions. No invented revenue figures.
- Reservations: paginated list (search code/name/phone, date/status/payment filters), detail with frozen snapshots, explicit state machine (pending→confirmed/cancelled, confirmed→completed/cancelled; terminal states locked), slot/table/party/contact edits reusing `ReservationService::updateBooking` (transaction + table-row locks in ID order + self excluded from overlap + hours/capacity/maintenance/package revalidated, totals frozen), manual payment recording (`unpaid/pending_verification/paid`, server-stamped `paid_at`, optional reference; method selection never implies paid; cancelled frozen).
- Categories/menus/packages (+addons)/tables/areas CRUD with server validation, photo/cover upload (JPG/PNG/WebP ≤2 MB, preview, replace/remove, orphan-only file deletion so history photos are safe), safe-delete guards (category with menus, menu/package/table with booking history, area with tables, area-deactivation with active tables, table maintenance/deactivation/capacity-cut with upcoming bookings).
- Floor plan editor (`/admin/floor-plan`): DB-driven SVG canvas (1200×800), click-select, pointer drag (mouse/touch, clamped, snap-to-grid toggle), keyboard nudge + coordinate inputs + shape select, Save (validated JSON POST) / Reset, persisted to `x_pos/y_pos/shape` — the public wizard renders the same fields.
- Reviews: admin approve/hide/delete + approval filter; public submission on `/reviews` (completed reservation + code/phone match, one per reservation, rating 1–5, throttle 5/min, pending moderation; approved-only public list unchanged).
- Migration (additive): `2026_03_01_000001` adds `payment_reference` + `paid_at`. No fresh/truncate; demo data preserved.
- Integration gap (declared, not silent): package add-ons are managed in admin but not yet selectable in the Phase 3 wizard — left for an authorised later change.

## Phase 3 delivered (this)
- Wizard routes: `GET /reservation` → step flow, `GET/POST /reservation/step/{1..5}`, `POST /reservation` (confirm, throttle 10/min), `GET /reservation/availability` (JSON, throttle 60/min), `GET /reservation/success/{code}`, `GET/POST /reservation/check` (throttle 10/min). All validation via Form Requests; CSRF everywhere.
- 7 steps: 1 date/time/guests (KL timezone, 11:00–23:00 incl. duration, past-date rejection) → 2 package (active only, guest-eligibility, skippable) → 3 menu (local photos, qty steppers, live estimate, server re-check) → 4 SVG floor plan (DB positions, zones, entrance, legend, green/red/grey + gold selection, capacity/maintenance/overlap disabled, a11y roles, responsive) → 5 customer (name/phone required, no account) → 6 summary + payment (`pay_at_restaurant`→`unpaid`, `bank_transfer_manual`→`pending_verification`; method ≠ paid) → 7 confirmation (8-char code, copy button).
- `AvailabilityService`: overlap rule `existing_start < requested_end AND existing_end > requested_start`; **blocking = pending + confirmed**; completed/cancelled free the table.
- `ReservationService::create()`: server-side totals from DB (NUMERIC), package/menu snapshots (history immutable), code generation, idempotency key (unique DB column, additive migration `2026_02_01_000001`), and **concurrency protection: `DB::transaction` + `lockForUpdate()` on the restaurant-table row before overlap re-check** — concurrent same-table bookings serialize; the loser is rejected gracefully. No exclusion-constraint change (keeps schema compatible for Phase 4).
- Tracking: code + phone verification, generic not-found message, masked phone display, minimal fields.
- Phase 2 CTAs (nav, hero, packages) now link to `/reservation`; zero dead booking links.
- Tests: `ReservationWizardTest` (10) + `ReservationConcurrencyTest` (overlap matrix, cancelled release, real pcntl-fork simultaneous booking → exactly one wins).

## Manual local testing
```bash
php artisan migrate            # additive only; never migrate:fresh (demo data preserved)
php artisan serve
# 1. Open /reservation → walk 1→6 → confirm → success code
# 2. Try overlapping booking same table/time → rejected at step 4 / confirm
# 3. POST /reservation/check with code + phone → status page
# 4. Wrong phone or unknown code → generic error, no details leaked
```

## Phase 4.5 delivered (this)
- Two modes, one wizard: standard table booking unchanged (SVG, row-locking); group mode triggers when guests exceed the largest bookable table, exceed the package range, or the customer ticks group arrangement. Over-max packages are no longer rejected — e.g. Birthday (4–10) + 50 guests → “additional 40 seats” notice, flow continues.
- `GroupBookingService`: detection math, per-area seat estimates (indicative only, never a availability promise), server-side quotes. Package policies: `included` / `per_guest` (extra × n) / `flat_setup` (once) / `quotation` (estimate + admin quote). No silent charges; unconfigured extras show “confirmed by the restaurant”.
- Step 4 group view: area cards with photos + free-seat estimates + verdicts, seating notes, occasion. Steps 6–7, tracking and admin show honest pending states (“confirmed only after our team approves”).
- Package add-ons now selectable in the wizard (step 2), priced server-side, frozen in `package_snapshot`.
- Schema (additive, batch 4): `reservations` + booking_type/preferred_area/occasion/seating_notes/arrangement_status/admin_notes/quoted_total/is_estimate (+ nullable table); `packages` + pricing_policy/extra_guest_price/setup_fee; `areas.photo_path`; new `reservation_table_allocations` (unique pair). arrangement workflow pending_review→quotation_pending→arrangement_proposed→confirmed/rejected; direct reservation confirm of unarranged groups blocked.
- Availability honors confirmed allocations (pending requests hold nothing); admin propose/confirm locks tables in ID order, validates seats ≥ guests, rejects stale/maintenance/insufficient tables; rejection cancels and releases.
- Catalog: 40 dishes (new Appetizers category), 12 packages, 21 add-ons; 37 new local Pexels photos + 3 area photos; only documented gap is Nasi Kerabu (no verified photo → labelled placeholder). Seeders are insert-only (`firstOrCreate`) so admin edits survive re-seeding.
- Tests: 82 total (19 new: wizard group flow, pricing ×4 policies, arrangement workflow, fork-tested group-vs-group confirm race, catalog counts/photos/idempotency).

## Manual demo (group)
1. `/reservation` → 50 guests → notice → Birthday + Extra Cake → dishes → VIP area + notes → details → summary shows “Additional guests: 40” + surcharge → submit → “Request submitted, pending arrangement” + code.
2. `/admin/reservations?booking_type=group` → open → propose T5+T6 → confirm → tables blocked (verify in wizard availability).
3. Try 100 guests → propose all tables → confirm rejected with seat math.
4. `/reviews` submission still works; admin moderation unchanged.

## Known limitations (Phase 4.5)
- No browser (Chromium) in this environment: verified via HTTP feature tests + curl, not visual click-testing; manual check of area cards, drag-and-drop and mobile layout recommended.
- `git diff --check` N/A (not a git repo).
- Pagination uses default Laravel styling (dark-theme polish pending Phase 5).
- Nasi Kerabu has no verified licensed photo (labelled placeholder; explicitly reported in `docs/IMAGE_ATTRIBUTION.md`).
- Real venue holds 48 bookable seats: 100-guest requests can be submitted but can never confirm — by design, with honest messaging.
- Composer advisories unchanged (Laravel 11 branch, fixes only in 12.x/13.x); `block=false` remains install allowance, not a fix.
- PHP 8.5 `PDO::MYSQL_*` deprecations: app `config/database.php` now resolves `Pdo\Mysql::ATTR_SSL_CA` version-safely, and `bootstrap/app.php` excludes `E_DEPRECATED` (Laravel 11 vendor defaults still reference the old constants on every boot; v11.57.1 is the final 11.x so vendor cannot be patched — see code comment). Runtime output and JSON responses are clean; PHPUnit still lists the vendor triggers as test markers (suite stays green).

## Readiness for Phase 5
- Polish targets: dark-themed pagination, gallery/ERD docs, photo attribution already in `docs/IMAGE_ATTRIBUTION.md`.
- All Phase 1–4 suites green; floor-plan coordinates shared between admin editor and public wizard (single source of truth).

## Deploy with Docker (home server / CasaOS, port 8080)

Image produksi: multi-stage `Dockerfile` — stage `node:20` (`npm ci && npm run build`)
menghasilkan `public/build`, stage `serversideup/php:8.3-fpm-nginx` menjalankan
`composer install --no-dev --optimize-autoloader`, `pdo_pgsql` dijamin tersedia,
permission `storage` + `bootstrap/cache` milik `www-data`. Compose menjalankan
`postgres:16-alpine` (tanpa port keluar, hanya `healthcheck` + volume `pgdata`)
dan service `app` di `8080:8080` (port 80 dipakai CasaOS). Migrasi +
`storage:link` otomatis tiap container start via
`AUTORUN_ENABLED` / `AUTORUN_LARAVEL_MIGRATION` / `AUTORUN_LARAVEL_STORAGE_LINK`
milik serversideup; upload di `storage/app` persisten lewat named volume
`app-storage` (Docker menyalin foto bawaan image ke volume saat pertama dibuat).

Langkah di server (di dalam folder `Reservasi_Apps/` yang berisi `docker-compose.yml`):

```bash
# 1. Siapkan env produksi (sekali saja)
cp .env.production.example .env
nano .env   # isi DB_PASSWORD + POSTGRES_PASSWORD (harus SAMA),
            # ADMIN_EMAIL / ADMIN_PASSWORD; biarkan APP_KEY kosong dulu.
            # Pastikan: DB_HOST=db, APP_URL=https://dresto.dapa.site

# 2. Build + jalankan (migrasi + storage:link jalan otomatis)
docker compose up -d --build
docker compose logs -f app   # tunggu "Running migrations" -> "optimize" selesai

# 3. Generate APP_KEY di dalam container (sekali saja, lalu restart)
docker compose exec app php artisan key:generate --force
docker compose restart app

# 4. Seeding AWAL saja (sekali saja — seeder idempoten via firstOrCreate,
#    tapi AUTORUN sengaja tidak --seed agar restart tidak menumpuk data)
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force

# 5. Verifikasi
curl -I http://localhost:8080/          # 200 OK
docker compose exec app php -m | grep pdo_pgsql   # harus muncul pdo_pgsql
```

Update berikutnya (tanpa hapus data — volume `pgdata` + `app-storage` aman):

```bash
git pull
docker compose up -d --build
```

Catatan reverse-proxy: di CasaOS / Nginx Proxy Manager arahkan host
`dresto.dapa.site` ke `http://<ip-server>:8080`, paksa HTTPS. `APP_URL` di `.env`
harus URL publik (https), bukan `localhost`, agar link/asset Vite benar.

# Moza Candles: Laravel app

Laravel (MVC) + MySQL version of the Moza Candles store. It keeps the original HTML, CSS and JS frontend (same markup, classes and design) and replaces the Express API with Laravel controllers, Eloquent models and MySQL. See [`../docs/AUDIT.md`](../docs/AUDIT.md) for the audit and the feature to route mapping.

The original `../frontend` and `../backend` folders are kept until this version is live and confirmed.

## Features

- **Storefront:** home grid and product pages rendered by Blade from MySQL. Product URLs are `/products/{slug}`; old `product.html?id=N` and `*.html` links redirect.
- **Cart:** stored in the database, per session for guests and per account after login (merged on login). Subtotal, shipping and total are computed on the server.
- **Checkout:** address, city, phone and notes; cash on delivery. One transaction with locked product rows: stock is re-checked and decremented, and each order item keeps a snapshot of the product name and price.
- **Accounts:** register, login and logout with Laravel session auth and CSRF. `/account` shows details and order history; customers can only open their own orders.
- **Admin (`/admin`):** role-based access (`users.role = admin`). Product create, edit and delete with image upload; order list with delivery details and status changes (cancelling returns stock and is final); revenue, active orders, low stock and top sellers.

Contact, newsletter and reviews are not built because the original site has none.

## Local setup

Requirements: PHP 8.2+, Composer, MySQL 8.

```
composer install
cp .env.example .env
php artisan key:generate
# create a MySQL database called moza_candles and set DB_* in .env, then:
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Open http://localhost:8000.

### Demo logins (local only)

| Role | Email | Password |
|---|---|---|
| Admin | admin@mozacandles.com | password |
| Customer | customer@mozacandles.com | password |

Outside `APP_ENV=local` the admin seeder refuses to run unless `MOZA_ADMIN_PASSWORD` is set, and the demo customer is not created.

`database/moza_candles.sql` is a dump of the seeded demo database, for importing without running migrations. Do not import it into production: it contains the demo passwords.

## Configuration

| Variable | Purpose |
|---|---|
| `MOZA_SHIPPING_FLAT_RATE`, `MOZA_FREE_SHIPPING_THRESHOLD` | Shipping rule, default $5.99 under $50, free from $50 |
| `MOZA_DISPLAY_TIMEZONE` | Time zone for dates shown to people, default `Asia/Beirut` |
| `MOZA_ADMIN_NAME`, `MOZA_ADMIN_EMAIL`, `MOZA_ADMIN_PASSWORD` | Admin account created by `AdminUserSeeder` |
| `CLOUDINARY_URL` | `cloudinary://<key>:<secret>@<cloud>`. When set, product images upload to Cloudinary; otherwise to `storage/app/public` |
| `MYSQL_ATTR_SSL_CA` | CA bundle path for databases that require TLS (TiDB Cloud) |

## Tests

```
php artisan test        # SQLite in memory by default
vendor/bin/pint --test  # code style
```

GitHub Actions (`.github/workflows/laravel-tests.yml`) runs the style check, `migrate:fresh --seed` and the full test suite against MySQL 8 on every push that touches `laravel/`.

## Deploying to Render

The repo root has a `render.yaml` Blueprint that builds `laravel/Dockerfile` (PHP 8.3 + Apache). On start the container caches config, routes and views and runs `php artisan migrate --force` (set `RUN_MIGRATIONS=false` to skip).

1. In Render, create a new Blueprint from this repo, or a Docker web service with root directory `laravel`.
2. Fill in the variables marked `sync: false`: `APP_KEY` (from `php artisan key:generate --show`), `APP_URL`, the `DB_*` values for TiDB, `CLOUDINARY_URL`, `MOZA_ADMIN_EMAIL` and `MOZA_ADMIN_PASSWORD`.
3. After the first deploy, create the admin account once from the Render shell: `php artisan db:seed --class=AdminUserSeeder --force`.
4. Load the three original candles if the database is new: `php artisan db:seed --class=ProductSeeder --force`.

Existing data in the old Express database (users, orders) is not migrated automatically: the schemas differ. Start with a fresh database, or ask for a one-off import script.

## Structure

| Path | Contents |
|---|---|
| `app/Http/Controllers` | Storefront, auth, cart, checkout, account, and `Admin/` controllers |
| `app/Http/Requests` | Form Request validation, one per form |
| `app/Services` | `CartService`, `CheckoutService`, `OrderStatusService`, `ProductImageStorage` |
| `app/Models` | `User`, `Product`, `Cart`, `CartItem`, `Order`, `OrderItem` |
| `resources/views` | Blade layout, pages and partials converted from the original HTML |
| `public/assets` | Original CSS, JS and images |
| `routes/web.php` | Pages plus the JSON endpoints the frontend JS calls under `/api` |

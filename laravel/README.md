# Moza Candles: Laravel app

Laravel (MVC) + MySQL rebuild of the Moza Candles store. The original static frontend (`../frontend`) and Express API (`../backend`) stay in the repo until feature parity is confirmed. See `../docs/AUDIT.md` for the audit and the feature to route mapping.

## Status

- **Phase 1 (done):** Laravel install, original CSS/JS/images copied to `public/assets/`, every page converted to Blade with a shared layout. Rendered HTML matches the original page for page (verified by diff and screenshot comparison). Old `*.html` URLs redirect to the named routes.
- **Phase 2 (done):** migrations for `users` (with `role`, `phone`), `products`, `carts`, `cart_items`, `orders`, `order_items`; models with relationships, casts and scopes; `ProductSeeder` (the 3 original candles) and `AdminUserSeeder`. `php artisan migrate:fresh --seed` runs clean on MySQL 8.
- Pages still load data with the original JS, which calls the Express API. Phases 2 to 5 move that data to Laravel and MySQL.

## Local setup

```
composer install
cp .env.example .env
php artisan key:generate
# create the MySQL database moza_candles, then:
php artisan migrate:fresh --seed
php artisan serve
```

## Demo logins (local only)

| Role | Email | Password |
|---|---|---|
| Admin | admin@mozacandles.com | password |
| Customer | customer@mozacandles.com | password |

Outside `APP_ENV=local` the seeder refuses to run unless `MOZA_ADMIN_PASSWORD` is set, and the demo customer is not created. Admin access is decided by `users.role`, not by a list of emails.

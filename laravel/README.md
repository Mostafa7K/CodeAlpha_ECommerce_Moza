# Moza Candles: Laravel app

Laravel (MVC) + MySQL rebuild of the Moza Candles store. The original static frontend (`../frontend`) and Express API (`../backend`) stay in the repo until feature parity is confirmed. See `../docs/AUDIT.md` for the audit and the feature to route mapping.

## Status

- **Phase 1 (done):** Laravel install, original CSS/JS/images copied to `public/assets/`, every page converted to Blade with a shared layout. Rendered HTML matches the original page for page (verified by diff and screenshot comparison). Old `*.html` URLs redirect to the named routes.
- **Phase 2 (done):** migrations for `users` (with `role`, `phone`), `products`, `carts`, `cart_items`, `orders`, `order_items`; models with relationships, casts and scopes; `ProductSeeder` (the 3 original candles) and `AdminUserSeeder`. `php artisan migrate:fresh --seed` runs clean on MySQL 8.
- **Phase 3 (done):** home grid, hero stats and product pages are rendered by Blade from MySQL. Product URLs are `/products/{slug}`; old `product.html?id=N` links redirect there. The JS re-renders the same markup from data embedded by the server, only to reflect the cart, and no longer calls an API for products. JS links now use absolute paths so they work from nested URLs.
- **Phase 4 (done):** the cart lives in MySQL (per session for guests, per account after login, merged on login). Subtotal, shipping ($5.99 under $50, free above, see `config/moza.php`) and total are computed on the server. Checkout collects address, city, phone and notes, uses cash on delivery, and creates the order in one transaction with product rows locked, stock re-checked and decremented, and a name/price snapshot per item. Login, register, logout and `me` run on Laravel session auth with CSRF. The nav shows the Admin link from `users.role`.
- The JS now talks only to Laravel (`/api` on the same origin). Carts saved in localStorage by the old site are moved to the server on first visit.
- **Phase 5 (done):** `/account` shows the customer's details and order history (status badges, items, totals); `/account/orders/{order_number}` shows one order with its address, shipping and payment method. Customers can only open their own orders (others return 404). Guests are sent to login and brought back afterwards. The header greeting and footer link to the account page, and the checkout confirmation links to the new order. Dates show in the shop's time zone (`MOZA_DISPLAY_TIMEZONE`).
- **Phase 6 (done):** `/admin` and `/api/admin/*` are protected by `auth` + an `admin` middleware that checks `users.role`. The existing dashboard now runs on Laravel: product create/edit/delete with image upload (Cloudinary when `CLOUDINARY_URL` is set, otherwise `storage/app/public`), the order list with address and phone, a status dropdown (pending, processing, shipped, delivered, cancelled; cancelling returns items to stock and is final), and stats that ignore cancelled orders. Deleting a product keeps past orders intact.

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

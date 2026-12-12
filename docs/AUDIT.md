# Moza Candles: Phase 0 Audit

Audit of commit `9e2912b` before the Laravel rebuild. Goal: list everything the current site does so the Laravel version reaches feature parity without redesigning the frontend.

## 1. Architecture today

| Layer | Current | After rebuild |
|---|---|---|
| Frontend | 9 static HTML pages + 15 ES-module JS files, hosted on Vercel | Blade views served by Laravel, same markup, CSS and JS |
| Backend | Express (Node, ESM) JSON API on Render | Laravel controllers (Blade pages + JSON endpoints for JS) |
| Database | MySQL-compatible TiDB Cloud via `mysql2`, raw SQL | MySQL via Eloquent, migrations and seeders |
| Auth | JWT in an HttpOnly cookie, cross-origin | Laravel session auth, same origin |
| Images | Seed images in `frontend/assets`; admin uploads go to Cloudinary | `storage/app/public/products` (per brief) |
| Cart | `localStorage` only | Session cart for guests, DB cart for logged-in users (per brief) |

Because Blade pages and the API will share one origin, the CORS allowlist, `config.js` API base URL switching and cross-site cookie settings all go away.

## 2. Pages

All pages share the same `<head>`: favicon `assets/moza.pfp3.png`, Google Fonts (Inter, Poppins), `css/styles.css`, and `js/layout.js`. The header (`#site-header`) and footer (`#site-footer`) are empty in HTML and rendered by `layout.js`.

| Page | Purpose | Page script | Data source |
|---|---|---|---|
| `index.html` | Hero with live stats, product grid (`#shop`), about section | `home.js` | `GET /api/products`, `GET /api/orders/stats`, cart in localStorage |
| `product.html?id=N` | Product details, quantity, add to cart | `product.js` | `GET /api/products/:id`, cart in localStorage |
| `cart.html` | Cart lines, quantity controls, subtotal, shipping, total | `cart-page.js` | localStorage only; shipping $5.99 under $50 computed in JS |
| `checkout.html` | Order review and place order (requires login) | `checkout.js` | localStorage cart, `GET /api/auth/me`, `POST /api/orders` |
| `login.html` | Log in, supports `?redirect=` | `login.js` | `POST /api/auth/login` |
| `register.html` | Create account | `register.js` | `POST /api/auth/register` |
| `admin.html` | Admin dashboard: stats, product CRUD, orders list | `admin.js` + `admin-guard.js` | `/api/admin/*`, `GET /api/products` |
| `404.html` | Not found page (Vercel rewrite target) | none beyond layout | none |

## 3. CSS and JS files

| File | Used by | Role | Change needed |
|---|---|---|---|
| `css/styles.css` | all pages | Whole design system incl. dark theme | None, copy to `public/assets/css` |
| `js/layout.js` | all pages | Header, footer, nav, cart badge, auth state, admin link, error banner | Admin link must use `role`, not the hardcoded email list (line 8) |
| `js/theme.js` | via layout | Light/dark toggle in localStorage | None (UI preference, stays client-side) |
| `js/config.js` | via api | Picks localhost or Render API URL | Replace with same-origin `/api` base |
| `js/api.js` | via auth, home, product, checkout, admin | `fetch` wrapper with `credentials`, JSON and multipart helpers | Add `X-CSRF-TOKEN` header from the meta tag; Laravel needs `_method=PUT` for multipart PUT |
| `js/auth.js` | layout, login, register, checkout, guard | `me`, `register`, `login`, `logout` | Keep function names, point at Laravel routes |
| `js/format.js` | many | Currency, HTML escape, email check | None |
| `js/cart.js` | layout, home, product, cart-page, checkout | localStorage cart with change events | Rewrite internals to call `/cart` endpoints; keep exported function names |
| `js/cart-page.js` | cart | Renders cart and summary | Read shipping and totals from server response |
| `js/home.js` | index | Product grid, hero stats, add to cart | Product data from DB (Blade loop or same JSON) |
| `js/product.js` | product | Product details by `?id=` | Same |
| `js/checkout.js` | checkout | Order summary, place order | Add address/phone fields; server computes totals |
| `js/login.js`, `js/register.js` | login, register | Form handling and validation | Point at Laravel auth routes |
| `js/admin.js` | admin | Stats, product form, orders table | Add order status control; product edit via `_method=PUT` |
| `js/admin-guard.js` | admin | Client-side redirect for non-admins | Replace email list with `role === 'admin'`; real enforcement moves to `admin` middleware |

## 4. Where data comes from today

| Data | Source | Hardcoded anywhere? |
|---|---|---|
| Products | `products` table, seeded by `backend/db/seed.sql` (3 products: Lavender Calm, Vanilla Sunset, Cinnamon Spice) | No product data in HTML/JS. Seed images are SVGs in `frontend/assets` |
| Hero stats | `GET /api/orders/stats` (order count, candles sold) | No |
| Cart | `localStorage` key in `cart.js` | Prices copied into localStorage at add time |
| Shipping rule | `cart-page.js:9-10`, `checkout.js:12-13` ($5.99, free from $50) | Yes, client-only. Never charged or stored |
| Users / admins | `users` table; admin seed in `backend/db/seed-admins.js` | Admin emails hardcoded in `admin.js` middleware env, `admin-guard.js` and `layout.js` |
| Orders | `orders`, `order_items` tables | No |
| Theme | `localStorage` | n/a |

## 5. Forms

| Form | Page | Fields | Validation today |
|---|---|---|---|
| Login | `login.html` | email, password | Client email format; server checks credentials |
| Register | `register.html` | name, email, password, confirm-password | Client match check; server checks required and unique email |
| Product (create/edit) | `admin.html` | name, burn_time, description, price, stock_quantity, image (file) | Server required fields; multer + Cloudinary for image |
| Checkout | `checkout.html` | none (only a "Place order" button) | Server validates items and stock |

There are **no** contact, newsletter, search or filter forms.

## 6. Dynamic features

| Feature | Exists? | Notes |
|---|---|---|
| Product grid and detail | Yes | |
| Cart (add, update qty, remove, clear) | Yes | localStorage |
| Checkout and order creation | Yes | Transaction with `SELECT ... FOR UPDATE`, server prices, stock decrement. Keep this logic |
| Hero stats | Yes | Public endpoint |
| Auth (register, login, logout, me) | Yes | |
| Admin product CRUD with image upload | Yes | |
| Admin orders list and stats | Yes | Read only |
| Light/dark theme | Yes | |
| Categories, search, filters, sorting, wishlist, quick view, reviews | No | |
| Contact, newsletter | No | |
| Customer order history | No | Required by the brief |
| Admin order status update | No | Required by the brief |
| Shipping address, payment method | No | Required by the brief (`orders` columns); payment is cash on delivery |

## 7. Known issues to fix during the rebuild

1. **Plaintext admin passwords** in `backend/db/seed-admins.js` (public repo). Rotate now; the Laravel `AdminUserSeeder` must read credentials from `.env` for any non-local environment.
2. **Shipping shown but not charged.** Compute subtotal, shipping and total on the server and store all three.
3. **Admin access by email list** in three places. Use `users.role` and an `admin` middleware.
4. **No address or phone on orders.** Add to checkout and `orders`.
5. **`order_items` has no name snapshot** and `ON DELETE RESTRICT` blocks deleting a product that was ever ordered. Use `product_name` snapshot and `ON DELETE SET NULL` per the brief.
6. **Order statuses are free text** (`'Ordered'` default in code, `'Pending'` in schema). Use the brief's fixed set: `pending`, `processing`, `shipped`, `delivered`, `cancelled`.

## 8. Mapping: current feature to Laravel

| Current feature | Current endpoint | Laravel route (name) | Controller@method | Model(s) | Table(s) |
|---|---|---|---|---|---|
| Home page + product grid | `index.html`, `GET /api/products` | `GET /` (`home`) | `HomeController@index` | Product | products |
| Hero stats | `GET /api/orders/stats` | `GET /api/stats` (`stats`) | `HomeController@stats` | Order, OrderItem | orders, order_items |
| Product JSON list | `GET /api/products` | `GET /api/products` (`api.products.index`) | `ProductController@apiIndex` | Product | products |
| Product page | `product.html?id=N`, `GET /api/products/:id` | `GET /products/{product:slug}` (`products.show`) | `ProductController@show` | Product | products |
| Cart page | `cart.html` | `GET /cart` (`cart.index`) | `CartController@index` | Cart, CartItem, Product | carts, cart_items |
| Add to cart | localStorage | `POST /cart/items` (`cart.add`) | `CartController@add` | Cart, CartItem | carts, cart_items |
| Update quantity | localStorage | `PATCH /cart/items/{product}` (`cart.update`) | `CartController@update` | CartItem | cart_items |
| Remove line | localStorage | `DELETE /cart/items/{product}` (`cart.remove`) | `CartController@remove` | CartItem | cart_items |
| Clear cart | localStorage | `DELETE /cart` (`cart.clear`) | `CartController@clear` | Cart | carts, cart_items |
| Checkout page | `checkout.html` | `GET /checkout` (`checkout.show`), auth | `CheckoutController@show` | Cart | carts, cart_items |
| Place order | `POST /api/orders` | `POST /checkout` (`checkout.store`), auth | `CheckoutController@store` | Order, OrderItem, Product, Cart | orders, order_items, products, carts |
| Login | `login.html`, `POST /api/auth/login` | `GET/POST /login` (`login`) | `AuthController@showLogin`, `@login` | User | users, sessions |
| Register | `register.html`, `POST /api/auth/register` | `GET/POST /register` (`register`) | `AuthController@showRegister`, `@register` | User | users |
| Logout | `POST /api/auth/logout` | `POST /logout` (`logout`) | `AuthController@logout` | | sessions |
| Current user | `GET /api/auth/me` | `GET /api/me` (`api.me`) | `AuthController@me` | User | users |
| Order history (new) | none | `GET /account/orders` (`account.orders`) | `AccountController@orders` | Order | orders |
| Order details (new) | none | `GET /account/orders/{order}` (`account.orders.show`) | `AccountController@showOrder` (own orders only) | Order, OrderItem | orders, order_items |
| Admin dashboard + stats | `admin.html`, `GET /api/admin/stats` | `GET /admin` (`admin.dashboard`) | `Admin\DashboardController@index` | Product, Order | products, orders |
| Admin product CRUD | `POST/PUT/DELETE /api/admin/products` | `resource /admin/products` (`admin.products.*`) | `Admin\ProductController` | Product | products |
| Admin orders list | `GET /api/admin/orders` | `GET /admin/orders` (`admin.orders.index`) | `Admin\OrderController@index` | Order | orders |
| Admin order view (new) | none | `GET /admin/orders/{order}` (`admin.orders.show`) | `Admin\OrderController@show` | Order, OrderItem | orders, order_items |
| Admin order status (new) | none | `PATCH /admin/orders/{order}` (`admin.orders.update`) | `Admin\OrderController@update` | Order | orders |
| 404 page | `404.html` | Laravel `errors/404.blade.php` | framework | | |

Not built (no current equivalent, brief says only build what exists): `CategoryController`, `ContactController`, `NewsletterController`, `Admin\CategoryController`, `Admin\MessageController`, reviews.

## 9. Proposed schema (trimmed to what the site needs)

| Table | Columns |
|---|---|
| `users` | id, name, email (unique), password, phone nullable, role (`customer`/`admin`), timestamps |
| `products` | id, name, slug (unique), description, price `decimal(10,2)`, stock `unsigned int`, burn_time, image, is_active, timestamps |
| `carts` | id, user_id nullable (FK), session_id nullable, timestamps |
| `cart_items` | id, cart_id (FK cascade), product_id (FK cascade), quantity |
| `orders` | id, user_id nullable (FK set null), order_number (unique), customer_name, email, phone, address, city, notes, subtotal, shipping, total, status (indexed), payment_method (`cod`), timestamps |
| `order_items` | id, order_id (FK cascade), product_id nullable (FK set null), product_name, unit_price, quantity, line_total |
| `sessions`, `password_reset_tokens`, `cache`, `jobs` | Laravel defaults |

`categories` and `product_images` are left out because the site has one image per product and no categories. Easy to add later if wanted.

## 10. Open questions for Mostafa

1. **Hosting.** Laravel cannot run on Vercel. Proposal: one Docker service on Render for the whole site, database stays on TiDB (MySQL-compatible) or moves to a MySQL host. OK?
2. **Image storage.** The brief says local `storage/`. Render's disk is wiped on each deploy, so uploaded images would disappear. Keep Cloudinary for production uploads and use local storage only in development?
3. **Guest checkout.** Checkout requires login today. Keep that, or allow guests (the brief's `orders.user_id` is nullable)?
4. **Product URLs.** Switch from `product.html?id=N` to `/products/{slug}`? The brief prefers slugs; the visible page stays the same.
5. **Branch.** The brief names `laravel-backend`. This audit is on `claude/project-thread-il270z`; I can rename when Phase 1 starts.

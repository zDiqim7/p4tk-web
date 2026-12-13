# Kopisthetics Project Context

Last verified: 2026-12-13

## Project purpose

Kopisthetics is a configurable digital catalog, online-ordering, and staff-management system. Customers browse menu items and packaged products, place simulated checkout orders, and discover coffee profiles. Staff manage catalog records and order statuses.

The public experience uses Indonesian copy and a responsive Neobrutalism visual direction. Product descriptions and tasting metadata include simulated values; verify records before presenting prices, ratings, origins, or reviews as factual.

## Product direction and scope

Kopisthetics serves as a **coffee-shop reference implementation (demo)** of a reusable **digital catalog, online-ordering, and staff-management system**. The coffee branding, menu items, and Neobrutalism theme showcase one concrete deployment; the underlying core flow is intended to be adapted for other small-to-medium businesses (e.g., bakeries, apparel, retail, or simple service catalogs) by updating business settings, categories, option schemas, and theme styling.

### Explicit scope boundaries (by design)

- **Customer side uses guest checkout:** No mandatory customer login/registration is required in the core version, keeping ordering friction low. Customer identity and order details are captured per checkout as guest records linked to orders.
- **Orders and payment are lightweight/simulated:** Checkout records order intent, fulfillment method, and a payment-method label without live payment-gateway processing or third-party courier APIs. For real client deployments, payment confirmation typically uses manual transfer/QRIS + WhatsApp or pay-on-pickup unless automated payment/shipping gateways are explicitly requested as an add-on.
- **Anti-abuse without forced accounts:** Protection relies on CSRF, server-side validation/price calculation, rate limiting, and order idempotency tokens rather than user authentication. CAPTCHA/Turnstile is deferred until live public abuse warrants it.
- **Not a multi-tenant marketplace:** This repository is a single-business storefront and operations panel, not a Shopee/Tokopedia-style marketplace or a full ERP/booking platform. Avoid introducing customer auth, live payment SDKs, multi-tenant isolation, or industry-specific booking/matrix-inventory modules unless explicitly scoped.

## Expect User flows

### Customer

1. Browse the home page, `/menu`, or `/products`.
2. Filter, sort, and paginate catalog results. Catalog pages request up to 12 items per API page.
3. Open a menu or product detail page.
4. Choose item-specific options and add the item to the session cart.
5. Submit checkout. The app creates an order and guest customer record; payment is simulated, not processed online.
6. Use `/jelajah` and Coffee Matcher to filter and compare items by available profile attributes.

Item customization options (such as temperature, sugar level, grind size, pack size, add-ons, and serving notes) and detail badges (`badge_label`) are driven by each category's `option_schema` JSON configuration rather than hardcoded per `catalog_type`. A cart currently permits one fulfillment type at a time.

### Staff

Staff sign in through `/admin/login` (with rate limiting, show/hide password, and "Remember Me" support). Authenticated admin users can manage categories (including `option_schema`), products, customers, business settings, review orders (with pending-count badge), and advance order status through `pending`, `processing`, `ready`, and `completed`.

## Architecture

This is a server-rendered Laravel application, not a separate frontend SPA.

- **Web layer:** `routes/web.php` maps public pages, cart, checkout, and admin routes.
- **API layer:** `routes/api.php` exposes versioned catalog endpoints under `/api/v1`.
- **Page controller:** `PageController` returns Blade catalog, detail, explore, and about pages.
- **Catalog API:** API controllers query Eloquent models, validate filters, paginate results, and serialize products through API resources.
- **Views:** Blade templates compose the shared public layout, navigation, footer, cart drawer, catalog listings, and admin pages.
- **Browser behavior:** Vanilla JavaScript handles catalog fetching/filtering, cart interactions, theme controls, scroll effects, and Coffee Matcher.
- **Styling:** Project CSS lives mainly in `public/assets/css`. The repository also has a Tailwind/Vite source setup.

The current app layout loads Tailwind and other frontend libraries from CDNs while most page styles and scripts load from `public/assets`. `vite.config.js` also defines a Vite build for `resources/css/app.css` and `resources/js/app.js`. Treat these as two existing asset paths; check which one a page uses before changing frontend build behavior.

## Data model

- `Category` groups catalog records and defines `badge_label` and `option_schema` (JSON) for category-driven item customization.
- `Product` represents both menus and products. `catalog_type` separates `menu` from `product`; `catalog_attributes` stores profile/facet metadata as JSON.
- `Order` stores customer, fulfillment, payment-method label, status, totals, and `idempotency_key`.
- `OrderItem` stores product, quantity, unit price, and JSON customization.
- `User` supports regular and guest checkout records and an `is_admin` flag.
- `Contact` stores contact-page submissions (`POST /contact`).
- `BusinessSetting` stores configurable storefront/business settings managed via `/admin/settings`.

The shopping cart is stored in the Laravel session. Checkout writes an order and its items inside a database transaction, then clears the session cart. There is no separate persistent cart model.

## Important routes

| Purpose | Route |
| --- | --- |
| Home | `/` |
| Menu list and detail | `/menu`, `/menu/{slug}` |
| Product list and detail | `/products`, `/products/{slug}` |
| Coffee Matcher and discovery | `/jelajah` |
| About | `/tentang-kami` |
| Cart and checkout | `/cart`, `/checkout` |
| Admin | `/admin` |
| Catalog API | `/api/v1/menu`, `/api/v1/products`, category and filter endpoints |

`/produk` and `/jelajahi` are legacy routes that redirect or map to current destinations. Use named routes when generating links.

## Tech stack

| Layer | Current stack |
| --- | --- |
| Backend | PHP 8.5 runtime; Laravel Framework 13.38.0 installed |
| Dependency constraints | `composer.json` requires PHP `^8.3` and Laravel `^13.17` |
| Database | MySQL for local application development; PHPUnit config uses SQLite `:memory:` |
| Frontend | Blade, vanilla JavaScript, CSS, Tailwind CSS 4 and Vite configuration |
| Build tools | Node.js 24.11.0, npm 11.6.1, Vite 8 |
| Tests | PHPUnit 12.5.40 with Laravel feature and unit tests |
| Catalog image storage | Supabase Storage public bucket, configured through S3-compatible filesystem settings |

Installed package versions were read from Composer and local runtime commands on the verification date. Confirm versions again before relying on version-specific behavior.

## Images and Supabase Storage

Catalog `image_path` values should be relative object keys, not full URLs. For example:

```text
menu/food/pancake.jpg
products/coffee-beans/alpine-signal.jpg
```

The public storage base URL should end at the bucket, for example:

```text
https://<project-ref>.supabase.co/storage/v1/object/public/catalog-images
```

The expected image URL is the base URL plus the object key. The bucket must be public for direct browser access, and each object key must exactly match an existing file. Local page art and the fallback image can remain under `public/assets/img`.

Relevant implementation:

- `config/filesystems.php` defines the S3-compatible disk and reads `AWS_URL`.
- `Product::image_url` resolves a public URL and returns a local placeholder for empty paths.
- `ProductResource` exposes both `image_path` and `image_url`.
- Catalog JavaScript and Blade templates render product images.
- `ProductSeeder` defines 36 menu and product records with object-key-style paths.

### Storage status and known risks

- Data migrations (`2026_12_11_170516_backfill_missing_coffee_product_images.php` and `2026_12_12_000000_map_unique_coffee_product_images.php`) populate unique `products/coffee-beans/*.jpg` object keys for all 17 coffee bean products that previously had `image_path = NULL` (alongside the 16 `menu` keys and 3 original `product` keys, covering all 36 seeded items).
- `Product::getImageUrlAttribute()` checks `storage/` and `assets/` local prefixes before prepending `AWS_URL`, and returns `assets/img/logo/coffee-cup.png` when `image_path` is empty without calling `Storage::disk('s3')->exists()`.
- Ensure these migrations/updates are also applied to the production database and that each mapped `products/coffee-beans/*.jpg` object exists in the public `catalog-images` Supabase bucket (public bucket HTTP 200 responses remain unverified from this offline/sandboxed workspace).
- Keep `AWS_URL` as a bucket-level base URL. Do not put an individual filename in it.
- After changing environment values, clear Laravel's cached configuration before testing.
- Do not copy secrets, access keys, database passwords, or private environment values into documentation or chat.

## Current implementation state

### Present in the codebase

- Public home, catalog, product/menu detail, discovery, and about pages, plus `POST /contact` (`throttle:5,1`) and reusable SVG decoration components.
- Catalog API with categories, facets, filtering, sorting, and pagination.
- Category-driven `option_schema` and `badge_label` on `Category`, dynamically rendered in `resources/views/catalog/detail.blade.php` and validated in `CartController` / `CartItemOptions`.
- Session cart and simulated checkout with `throttle:6,1` and `idempotency_key` protection on `orders`.
- Admin login (`/admin/login` with `throttle:5,1`, show/hide password, remember-me, and error banner), category/product CRUD, `/admin/customers`, `/admin/settings` (`BusinessSetting`), pending-order badge, and one-click order-status progression.
- Footer `"Portal Petugas"` link and floating admin shortcut on public pages when logged in as admin.
- Coffee Matcher driven by catalog API data and product attributes.
- Product image URL accessor, API image URL field, and image fallbacks.
- PDP similar-product section and an empty review state.
- Test suite baseline: `php artisan test --compact` passes (`85 passed`, `681 assertions` verified on `2026-12-13`).

### Incomplete or requiring verification

- Supabase object availability and HTTP 200 responses for all 36 mapped keys still need live verification against the `catalog-images` bucket, and production database records must be synced with the latest migrations.
- Both menu and product showcase cards use database-backed collections and render each model's `image_url` in `resources/views/components/menu.blade.php`.
- Product reviews have no dedicated model, table, or persisted review workflow in the current schema. The PDP reads optional review-shaped data; treat displayed ratings as simulation, not customer evidence.
- Admin product forms accept an image upload or `image_path` string. Confirm S3 credentials in `.env` before using admin image uploads to Supabase.
- Run `php artisan test --compact` after changes to keep the 85-test baseline green.

## Source of truth and working rules

Read these before changing project behavior:

- [AGENTS.md](../AGENTS.md) for project constraints, coding conventions, and verification rules.
- `routes/web.php`, `routes/api.php`, models, requests, and tests for actual behavior.

The database and application code are the sources of truth for current behavior. Treat plans and sample content as proposals until the code, data, and relevant tests confirm them.

## Question that may be asked

### 1. Why isn't there a customer login system?

The system intentionally uses a **guest checkout** approach, meaning customers are not required to create an account before placing an order. This reduces friction during checkout and prevents potential customers from abandoning their orders simply because they have to register and verify their email addresses.

This approach is particularly suitable for small and local businesses (SMEs).

If a client requires customer accounts and personal purchase histories, these can be introduced as an additional module in **Phase 2**, rather than being mandatory features of the core system.

### 2. How do you know who placed an order and what they ordered?

When a customer submits the checkout form, the system still creates a guest customer record and stores the complete order in the database.

Each order contains a unique order code, items, variants or options, fulfillment method, customer notes, and total price. Staff can immediately monitor these orders through the admin dashboard.

This ensures that customer identities and order details are properly recorded even without a login system.

### 3. What about payments and delivery features?

To be transparent about the current implementation: in the demo version, payments are still simulated. The system only records the selected payment method; it does not process real financial transactions.

Options such as pickup, instant delivery, and regular shipping serve as fulfillment method records within an order. They are not integrated with automatic courier APIs.

For small businesses operating in the real world, the most practical initial payment methods are usually manual QRIS payments, bank transfers with WhatsApp confirmation, or payment upon pickup (COD).

Payment gateway integrations such as Midtrans or Xendit, along with shipping cost APIs, can be added when the client requires automated transactions.

### 4. How do you prevent bots and verify that orders are legitimate?

There are two layers to consider.

The first is application-level protection, which includes server-side validation, CSRF protection, request throttling, and anti-duplicate order tokens. However, make sure that throttling and token protection have actually been implemented in the code before claiming that they are available.

The second layer consists of additional anti-bot mechanisms, such as Cloudflare Turnstile, reCAPTCHA, and honeypot fields.

These can be introduced when the website starts handling real public transactions, providing additional protection without forcing customers to log in.

### 5. What makes this website different from sharing a PDF menu, using Google Forms, or selling through GoFood and GrabFood?

A PDF menu is static. Whenever prices or products change, the document needs to be redesigned and redistributed.

Google Forms provides a basic way to collect orders, but it offers limited opportunities to establish a professional brand experience.

Meanwhile, food delivery platforms such as GoFood and GrabFood charge commissions on transactions.

With this system, customers get a dedicated, mobile-friendly catalog through an official business link. Staff can manage products, prices, and incoming orders through a centralized admin dashboard, without paying a per-transaction platform commission.

### 6. My business isn't a coffee shop. Can the design be made more subtle or elegant? Neobrutalism feels too overwhelming for my brand.

Emphasize from the beginning that the coffee shop theme and Neobrutalism design are only examples used in the demo.

The visual appearance, including the color palette, typography, and card styles, can be customized to match the client's brand identity.

The underlying system remains the same: a categorized product catalog with dynamic options such as sizes, variants, and notes, supported by an ordering workflow and an admin dashboard.

### 7. How can customers check whether their orders have been processed without logging in?

To be transparent, the current core version provides customers with a unique order code (for example, `ORD-...`) after checkout.

Staff can then update the order status through the admin dashboard:

`pending` → `processing` → `ready` → `completed`

A public **"Check Order Status"** page, where customers can enter their order code and phone number without logging in, has not yet been implemented in the demo. However, it can be added if the client requires it.

### 8. How do cashiers or staff know when a new order arrives? Are there WhatsApp notifications or sound alerts?

In the demo version, staff monitor incoming orders and indicators showing the number of orders awaiting processing directly through the admin dashboard.

These indicators are updated when the dashboard page is opened or refreshed.

Automatic notifications through WhatsApp, Telegram, email, or browser sound alerts are considered additional integrations that can be introduced based on the client's operational requirements.

### 9. What happens if someone deliberately places a fake order using a fake phone number?

Apart from technical anti-spam protection, the safest operational procedure for businesses without a payment gateway is to **verify orders before processing them**.

New orders initially receive a `pending` status. Staff can contact customers through WhatsApp or phone calls, or wait for payment confirmation through bank transfer or QRIS, before changing the order status to `processing`.

### 10. I don't understand coding. Will it be difficult to change product images, prices, or store information? Will the website address still use `.diskon.cloud`?

All product, category, pricing, and store information can be managed through standard forms in the admin panel, accessible from either a smartphone or a laptop. No coding knowledge is required.

Regarding the `.diskon.cloud` address and current hosting environment, these are specifically used for the demo and portfolio deployment.

If the client proceeds with production deployment, the system can be migrated to an official domain owned by the client (such as `.com` or `.id`) and a paid hosting environment appropriate for their expected traffic.

### 11. Why is the shopping cart stored in a Laravel Session instead of a database table? What happens if users close their browser tab or switch devices?

Since the system uses **guest checkout** without requiring customer accounts, storing shopping cart data in Laravel Sessions is a lightweight and practical approach.

It avoids accumulating unnecessary cart records in the database, including abandoned carts, and keeps the database schema simpler.

Cross-device cart synchronization becomes relevant if the client eventually requests a customer login system.

### 12. Why didn't you use React or Next.js SPA? Why are you still using Laravel Blade and Vanilla JavaScript?

For a small-business product catalog and ordering system, a server-rendered architecture using Laravel Blade and Vanilla JavaScript is easier to maintain and more cost-effective.

It also provides better SEO compatibility than a purely client-rendered SPA when implemented with appropriate metadata and page structure.

Additionally, it does not require a separate, resource-intensive frontend build environment or a dedicated Node.js server at runtime.

This makes it suitable for standard hosting environments, such as CWP-based hosting, while keeping deployment and maintenance costs relatively low.

### 13. Can product prices and order totals be manipulated during checkout through Inspect Element or API requests?

Do not claim that the system is secure against price manipulation until the Stage 3 security improvements have actually been deployed to the live server.

Once the `CheckoutController` has been updated to retrieve product prices and category options directly from the database on the server, rather than trusting values submitted through the browser or stored in the session, you can explain the security mechanism clearly.

Client-side prices are used only for display and preview purposes. The server independently recalculates the final order total using trusted database values.

### 14. Are the review/rating features and the `Coffee Matcher` (`/jelajah`) actually functional, or are they just for demonstration?

These features should be explained separately.

The product filtering and matching functionality on `/jelajah` actually retrieves category attribute data from the database through the `/api/v1` API.

However, the rating/review data and flavor descriptions in the current demo are still simulated. There are no dedicated database tables or customer review submission workflows implemented for these features yet.

### 15. Can the current free hosting and storage environments handle high traffic?

The current infrastructure was not designed to handle high traffic.

The free CWP hosting package and free storage tier are used strictly as a demo environment.

For large-scale production usage, the application can be migrated to a paid VPS or hosting environment. The infrastructure can also be upgraded with Laravel caching or Redis and increased object storage capacity.

These improvements can be implemented without rewriting the application's core business logic.

---
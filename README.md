# AASTU: Streetwear Store

A minimalist streetwear e-commerce website built with Laravel, MySQL, Alpine.js and custom CSS. It is inspired by the look of aastu.vn and uses original code.

## Features

**Built and working**
- Sticky navbar: hamburger menu on the left, centred brand (text or logo picture), search, account and cart on the right
- Slide-out drawer with an accordion menu (Catalogue, Tops, Bottoms, Outerwear, Accessories)
- Homepage with a full-photo hero, scrolling strip, category tiles, new arrivals, banners and best sellers
- Collection pages with category filter, price and newest sorting, and pagination
- Product cards with a left/right picture slider and a SOLD OUT label
- Product page with a picture gallery, zoom, size and quantity selectors, size chart and recommended products
- Search by product name, description or category
- Session shopping cart (an item is identified by product and size) with stock checks
- Shipping fee: 30.000₫ for 1 or 2 items, free from 3 items (editable in `.env`)
- Checkout for guests and customers, with server-side prices, stock re-check and a database transaction
- Payment methods: Cash on Delivery, and Bank Transfer with a QR code
- ABA PayWay KHQR: a live QR per order, a countdown, and automatic payment confirmation
- Order confirmation page with the items, shipping and total
- Register, login and logout with hashed passwords
- About, Contact, Policy and Payment Method pages
- Footer with three contact buttons, a picture on the right and an editable copyright line

**Not built yet**
- Admin dashboard (products, categories, orders, picture uploads)
- Customer order history and profile pages
- ABA PayWay callback (the website checks payment status by polling instead)
- Automatic cancelling of unpaid orders

## Requirements

- PHP 8.3 or newer
- Composer
- MySQL or MariaDB (WampServer works)
- Internet access in the browser (fonts, icons and Alpine.js load from CDNs)

## Installation (Windows, WampServer)

1. Start WampServer and wait for the green icon.
2. In phpMyAdmin (`http://localhost/phpmyadmin`), create a database named `streetwear_store` with the collation `utf8mb4_unicode_ci`.
3. Copy `.env.example` to `.env` and set:
   ```
   APP_NAME="AASTU"
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=streetwear_store
   DB_USERNAME=root
   DB_PASSWORD=
   SESSION_DRIVER=file
   CACHE_STORE=file
   ```
4. Install and prepare the project:
   ```
   composer install
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```
5. Start the site:
   ```
   php artisan serve
   ```
   Then open `http://127.0.0.1:8000`.

`migrate:fresh` deletes all existing data. Use `php artisan migrate` to add new tables or columns without losing data.

## Sample logins

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@streetwear.test | Admin@12345 |
| Customer | customer@streetwear.test | Customer@123 |

Change or delete these accounts before putting the site online.

## Settings (`.env`)

After any change, run `php artisan config:clear`, restart `php artisan serve`, and reload the page.

| Setting | What it does |
|---------|--------------|
| `APP_NAME` | Brand name, shown in the navbar, footer and page titles |
| `LOGO_IMAGE` | Picture for the navbar centre: a web link, or a file name in `public/images` |
| `HERO_IMAGE` | Big homepage picture: a web link, or a file name in `public/images` (default: `public/images/hero.jpg`) |
| `SOCIAL_1_URL` / `SOCIAL_1_ICON` | First footer contact button (also `_2_` and `_3_`) |
| `FOOTER_LOGO` | Picture on the right side of the footer |
| `COPYRIGHT_TEXT` | Footer line; `{year}` becomes the current year |
| `SHIPPING_FEE` | Shipping fee in ₫ (default 30000) |
| `FREE_SHIPPING_MIN_ITEMS` | Number of items from which shipping is free (default 3) |
| `BANK_QR_IMAGE` | Your own QR picture, used when ABA PayWay is not set up |
| `BANK_NAME`, `BANK_ACCOUNT`, `BANK_HOLDER` | Bank details shown beside your own QR picture |
| `PAYWAY_MERCHANT_ID`, `PAYWAY_API_KEY` | ABA PayWay credentials |
| `PAYWAY_ENV` | `sandbox` or `production` (only these two words) |
| `PAYWAY_VND_PER_USD` | Exchange rate used to turn the ₫ total into USD for the QR |

Icons for `SOCIAL_#_ICON`: `facebook`, `instagram`, `telegram`, `x`, `whatsapp`, `tiktok`, `discord`, `email`, `phone`.

Never share `.env` or `PAYWAY_API_KEY`, and never upload `.env` to GitHub or any public place.

## Product pictures

Each product has four picture columns in the `products` table: `image`, `image2`, `image3` and `image4`. In phpMyAdmin, put either:

- a direct picture link (right-click a picture, then **Copy image address**), or
- a file name for a file saved in `public/images/products`.

If these are empty, the site tries `public/images/products/product-01.jpg` to `product-04.jpg`, or `{product id}-{1..4}.jpg`, and finally shows a grey placeholder. Cards with two or more pictures show left and right arrows.

## Payments

**Cash on Delivery** creates the order with status `pending` and goes straight to the confirmation page.

**Bank Transfer** creates the order and opens a payment page:

- With ABA PayWay keys set, the page shows a live ABA KHQR code, the amount in USD and a 10-minute countdown. The server asks PayWay whether the payment was approved every few seconds. When it is, the order gets `paid_at`, its status changes to `processing`, and the customer moves to the confirmation page. The browser is never trusted for payment status.
- Without PayWay keys, the page shows your own QR picture (`BANK_QR_IMAGE`) and your bank details. You then check payments by hand.

### Setting up ABA PayWay

1. Register a PayWay sandbox account at `https://sandbox.payway.com.kh/register-sandbox/`. ABA emails you a sandbox Merchant ID and API key. Real payments need ABA to approve your business and give production keys.
2. Add the keys to `.env`:
   ```
   PAYWAY_MERCHANT_ID=your_merchant_id
   PAYWAY_API_KEY=your_api_key
   PAYWAY_ENV=sandbox
   PAYWAY_VND_PER_USD=25000
   ```
3. PayWay only accepts USD or KHR, not ₫. The order total is converted to USD with `PAYWAY_VND_PER_USD`, rounded up to the cent. Keep this rate up to date.
4. Ask ABA to enable the QR API and ABA KHQR for your Merchant ID, and to whitelist your server's IP address if needed.
5. Run `php artisan migrate`, then `php artisan config:clear`.

### Common PayWay problems

| Message | Fix |
|---------|-----|
| `cURL error 60: SSL certificate problem` | Download `https://curl.se/ca/cacert.pem` to `C:\wamp64\cacert.pem`. In the `php.ini` shown by `php --ini`, set `curl.cainfo = "C:\wamp64\cacert.pem"` and `openssl.cafile = "C:\wamp64\cacert.pem"`. Stop all PHP servers (`taskkill /F /IM php.exe`) and run `php artisan serve` again |
| `error 96: Invalid merchant data` | Check `PAYWAY_MERCHANT_ID` and `PAYWAY_API_KEY` for typos or spaces, and that `PAYWAY_ENV` is `sandbox` with sandbox keys. Then ask ABA to enable the QR API |
| `error 1: Wrong Hash` | The API key does not match the Merchant ID, or a value contains a hidden space |
| `error 6` or `102` | ABA has not whitelisted your IP address or domain |
| `error 23` | ABA KHQR is not enabled on your merchant profile |
| `Unknown column 'payment_ref'` | Run `php artisan migrate` |

## Troubleshooting

- **Cannot connect to MySQL, or wrong database:** WampServer can run two database servers, on ports 3306 and 3307, each with its own databases. Use the port where `streetwear_store` exists. Check with `php artisan tinker --execute="echo DB::connection()->getDatabaseName();"`.
- **`Specified key was too long`:** in `config/database.php`, set `'engine' => 'InnoDB'` in the `mysql` block.
- **Pictures not showing:** open the picture address directly in the browser. A link must open as a picture by itself. A file must be in `public/images/products`.
- **A page changed but looks the same:** press `Ctrl+Shift+R`, and run `php artisan config:clear` after any `.env` change.

## Project structure

```
app/Http/Controllers/   Home, Collection, Product, Search, Cart, Checkout, Auth, Page
app/Models/             User, Category, Product, ProductImage, ProductSize, Order, OrderItem
app/Services/PayWay.php ABA PayWay: create a KHQR, check payment status
app/Support/Cart.php    Session cart, totals and shipping
config/payway.php       PayWay settings (read from .env)
database/migrations/    Tables, indexes, shipping and payment columns
database/seeders/       Categories, 24 sample products, sample users
resources/views/        layouts, partials (navbar, sidebar, footer, product card), pages, checkout
public/css/             app.css, responsive.css
public/images/          hero, logos, QR and product pictures
routes/web.php          All website routes
```

## Roadmap

1. Admin dashboard: products, categories, orders, picture uploads, and paid or unpaid order status
2. Customer account: order history and profile
3. PayWay callback with signature verification, and automatic cancelling of unpaid orders
4. Going live: production PayWay keys, HTTPS, `APP_DEBUG=false`, and new passwords for the sample accounts

## License

Built on the [Laravel](https://laravel.com) framework, which is open-source software licensed under the [MIT license](https://opensource.org/licenses/MIT).
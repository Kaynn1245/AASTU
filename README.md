# AASTU: Streetwear Store

A minimalist streetwear e-commerce website built with Laravel, MySQL, Alpine.js and custom CSS. It is inspired by the look of aastu.vn and uses original code.

## Features

**Built and working**
- Sticky navbar: hamburger menu on the left, centred brand (text or logo picture), search and cart on the right
- Slide-out drawer with an accordion menu (Catalogue, Tops, Bottoms, Outerwear, Accessories)
- Homepage with a full-photo hero, category tiles, new arrivals and best sellers
- Collection pages with category filter, price and newest sorting, and pagination
- Product cards with a left/right picture slider and a SOLD OUT label
- Product page with a picture gallery, zoom, size and quantity selectors, size chart and recommended products
- Search by product name, description or category
- Session shopping cart (an item is identified by product and size) with stock checks
- Register, login and logout with hashed passwords
- About, Contact, Policy and Payment Method pages
- Footer with three contact buttons (Facebook, Instagram, Telegram) and a picture on the right

**Not built yet**
- Checkout and order confirmation (the tables `orders` and `order_items` already exist)
- Admin dashboard (product, category and order management)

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
   If WampServer runs MySQL on another port (for example 3307), use that port in `DB_PORT`.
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

## Customizing the site (`.env`)

After any change, run `php artisan config:clear` and reload the page.

| Setting | What it does |
|---------|--------------|
| `APP_NAME` | Brand name, shown in the navbar, footer and page titles |
| `LOGO_IMAGE` | Picture for the navbar centre: a web link, or a file name in `public/images` |
| `HERO_IMAGE` | Big homepage picture: a web link, or a file name in `public/images` (default: `public/images/hero.jpg`) |
| `SOCIAL_1_URL` / `SOCIAL_1_ICON` | First footer contact button (also `_2_` and `_3_`) |
| `FOOTER_LOGO` | Picture on the right side of the footer |
| `COPYRIGHT_TEXT` | Footer line; `{year}` becomes the current year |

Icons for `SOCIAL_#_ICON`: `facebook`, `instagram`, `telegram`, `x`, `whatsapp`, `tiktok`, `discord`, `email`, `phone`.

## Product pictures

Each product has four picture columns in the `products` table: `image`, `image2`, `image3` and `image4`. In phpMyAdmin, put either:

- a direct picture link (right-click a picture, then **Copy image address**), or
- a file name for a file saved in `public/images/products`.

If these are empty, the site tries `public/images/products/product-01.jpg` to `product-04.jpg`, or `{product id}-{1..4}.jpg`, and finally shows a grey placeholder. Cards with two or more pictures show left and right arrows.

## Project structure

```
app/Http/Controllers/   Home, Collection, Product, Search, Cart, Auth, Page
app/Models/             User, Category, Product, ProductImage, ProductSize, Order, OrderItem
app/Support/Cart.php    Session cart helper
database/migrations/    Tables and indexes
database/seeders/       Categories, 24 sample products, sample users
resources/views/        layouts, partials (navbar, sidebar, footer, product card), pages
public/css/             app.css, responsive.css
public/images/          hero, logos and product pictures
routes/web.php          All website routes
```

## Roadmap

1. Checkout with Cash on Delivery and Bank Transfer, plus order confirmation
2. Customer order history
3. Admin dashboard with product, category and order management and picture uploads

## License

Built on the [Laravel](https://laravel.com) framework, which is open-source software licensed under the [MIT license](https://opensource.org/licenses/MIT).
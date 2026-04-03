# IceCream Hub

Full-stack multi-vendor ice-cream e-commerce platform built with PHP, MySQL, JavaScript, HTML, and CSS.

## Highlights

- Multi-role authentication for users, sellers, and admin
- Seller dashboard for product listings, pricing, stock, and orders
- Product catalog with search, filters, favorites, cart, and checkout
- UPI payment page with QR-based payment flow
- Order tracking, receipt generation, and email notification workflow
- Reviews, coupons, admin controls, and large seeded catalog support
- Responsive UI with polished interactions and performance-focused frontend tuning

## Tech Stack

- PHP
- MySQL / MariaDB
- JavaScript
- HTML5
- CSS3
- XAMPP
- AJAX

## Local Setup

1. Install XAMPP and start Apache + MySQL.
2. Create these local config files from the examples:
   - `config/app.example.php` -> `config/app.php`
   - `config/db.example.php` -> `config/db.php`
3. Import `database/schema.sql` into MySQL.
4. Run advanced migration:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\icecream\database\migrate_advanced.php
```

5. Optional: seed a larger catalog:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\icecream\database\seed_large_catalog.php
```

6. Open:
   - `http://localhost/icecream/index.php`

## Important Config

Update these values in your local `config/app.php`:

- `UPI_ID`
- `UPI_NAME`
- `SMTP_HOST`
- `SMTP_USER`
- `SMTP_PASS`
- `SMTP_FROM`

Update these values in your local `config/db.php`:

- `DB_HOST`
- `DB_PORT`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`

## Project Modules

- `index.php` - storefront and product discovery
- `cart.php` - cart management
- `checkout.php` - checkout flow
- `pay_order.php` - UPI payment page
- `orders.php` - order history and tracking
- `seller/` - seller dashboard
- `admin/` - admin management tools
- `actions/` - form actions and AJAX endpoints
- `includes/` - shared helpers, layout, and business logic
- `database/` - schema, migrations, and seeding scripts

## Resume Summary

Built a multi-vendor e-commerce website for an ice-cream marketplace with seller and customer workflows, product management, inventory tracking, search and filter experience, favorites, cart, checkout, UPI payment flow, order tracking, and transactional email support.

## Notes

- Private machine-specific config files are intentionally excluded from Git.
- `uploads/` and `storage/` stay in the repo with placeholder files so the folder structure remains intact.

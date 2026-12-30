# TechNest

A fictional e-commerce store made for the CubeTech Web Development Internship Assessment.
It has a customer website and an admin dashboard that share one MySQL database.

## Features

### Customer
- **Home:** real product photos in the banner, the 4 newest in-stock products, category links.
- **Products:** search by name, filter by category, sort by name or price.
- **Product details:** stock level, quantity buttons, up to 3 related products.
- **Cart:** stays after a page refresh.
- **Guest checkout:** Cash on Delivery, E-Wallet or Bank Transfer (demo only, no real payment).
- **Confirmation:** order number, status, customer details, items and total.

### Admin
- Demo login and dashboard with recent orders and low-stock products.
- Add, edit, deactivate and delete products, with photo upload. Products already in an order cannot be deleted.
- Manage categories.
- View orders and update their status. Cancelling an order returns its stock once.
- Delete cancelled orders to keep the list clean.
- Customer summary. Only **Completed** orders count as sales.

## Technologies
PHP (no framework), MySQL/MariaDB (XAMPP), HTML, CSS, JavaScript.
Runs on XAMPP with PHP 8.2 and MariaDB 10.11.

## How an order works
1. The cart is saved in the browser and sent with the checkout form (`checkout.php`).
2. PHP validates the customer details and cart quantities (`includes/checkout-rules.php`).
3. In one database transaction, PHP checks stock, takes prices from the database, saves the order and
   its items, and reduces stock.
4. `confirmation.php` shows the order and clears the cart.

A one-time form token stops the same order from being sent twice.

## Project structure
| Path | Contents |
|---|---|
| `index.php`, `products.php`, `product.php` | Customer pages for browsing |
| `cart.php`, `checkout.php`, `confirmation.php` | Cart and ordering |
| `admin/` | Admin dashboard pages |
| `includes/` | Database connection, shared functions, order rules, photo upload |
| `assets/` | CSS, JavaScript, fonts, images |
| `database/` | SQL files and the demo data script |
| `uploads/products/` | Uploaded product photos |

## Storage approach and limitations
- Products, categories, orders and order items are stored in MySQL. PHP validates input and
  calculates totals from database prices.
- Money is stored as whole centavos (85.50 = 8550).
- Only the cart is stored in the browser (LocalStorage). It is per browser and can be edited by
  the user, so checkout rechecks everything on the server.

## Install and run (XAMPP on Windows)
1. Copy this folder to `C:\xampp\htdocs\cubetech-store`.
2. Start **Apache** and **MySQL** in XAMPP.
3. In phpMyAdmin (http://localhost/phpmyadmin), import `database/schema.sql`, then `database/seed.sql`.
4. Open http://localhost/cubetech-store/

### Database settings
In `includes/db.php` (defaults for a local XAMPP install):
`host=localhost`, `dbName=technest`, `username=root`, `password=` (empty).

### Seed and reset
Import `schema.sql` and then `seed.sql` again. **This deletes all orders and product changes.**

## Product photos
- Admins upload JPG, PNG or WEBP photos (up to 5 MB) in **Products > Add / Edit**.
- Files are stored in `uploads/products/`; MySQL stores only the path.
- Products without a photograph show "Photo coming soon".
- After uploading, run `C:\xampp\php\php.exe database\make-demo-seed.php`. To install with those photos,
  import `database/schema.sql`, then `database/demo-seed.sql` (instead of `seed.sql`).
- To delete practice orders but keep products and photos, import `database/clear-orders.sql`.

## Routes
| Customer | Admin |
|---|---|
| `index.php`, `products.php`, `product.php?id=1` | `admin/login.php`, `admin/index.php` |
| `cart.php`, `checkout.php`, `confirmation.php` | `admin/products.php`, `admin/categories.php` |
| | `admin/orders.php`, `admin/customers.php` |

## Demo admin login
Username `admin`, password `demo1234`. This is a simulated login and is **not suitable for production**.

## Screenshots

### Customer
| Home | Product listing |
|---|---|
| ![Home](docs/screenshots/desktop-home.png) | ![Product listing](docs/screenshots/desktop-products.png) |

| Product details | Cart |
|---|---|
| ![Product details](docs/screenshots/desktop-details.png) | ![Cart](docs/screenshots/desktop-cart.png) |

| Checkout | Order confirmation |
|---|---|
| ![Checkout](docs/screenshots/desktop-checkout.png) | ![Order confirmation](docs/screenshots/desktop-confirmation.png) |

### Admin
| Dashboard | Product management |
|---|---|
| ![Dashboard](docs/screenshots/admin-dashboard.png) | ![Product management](docs/screenshots/admin-products.png) |

| Add product | Order management |
|---|---|
| ![Add product](docs/screenshots/admin-add-product.png) | ![Order management](docs/screenshots/admin-orders.png) |

| Customers |
|---|
| ![Customers](docs/screenshots/admin-customers.png) |

### Mobile
| Home | Admin dashboard |
|---|---|
| ![Home](docs/screenshots/mobile-home.png) | ![Admin dashboard](docs/screenshots/mobile-admin-dashboard.png) |

## Demo video
[Watch the demo](https://drive.google.com/file/d/1pqhYVvz_yjcfZIpmkC1zCjk5nRDQm3Qu/view?usp=sharing)

## System flow and data model
Customer → Products → Cart → Checkout → MySQL database → Order confirmation → Admin dashboard

| Table | Stores | Relationship |
|---|---|---|
| `categories` | Category names | One category has many products |
| `products` | Name, description, photo path, price, stock, active status | Belongs to one category |
| `orders` | Order number, customer details, payment, total, status, date | One order has many items |
| `order_items` | Product name, unit price and quantity at the time of purchase | Belongs to one order and points to one product |

## Test log
| # | Test | Expected result | Result | Tested in |
|---|---|---|---|---|
| 1 | Add product to cart | Product appears in cart | Passed | XAMPP |
| 2 | Update quantity | Cart total updates | Passed | XAMPP |
| 3 | Submit checkout | Order is created | Passed | XAMPP |
| 4 | Upload product photo | Photo appears in the store | Passed | XAMPP |
| 5 | Deactivate product | Customer cannot buy it | Passed | XAMPP |
| 6 | Cancel an eligible order | Stock is restored | Passed | XAMPP |
| 7 | Refresh the cart page | Items and total are kept | Passed | AI test environment |
| 8 | Submit checkout with a blank required field | Order is not created | Passed | AI test environment |
| 9 | Send a changed price from the browser | Order is rejected | Passed | AI test environment |
| 10 | Search, category filter and price sort | Correct products in the correct order | Passed | AI test environment |

## Known issues
- Payment methods are demonstrations only; no real payment gateway is connected.
- The cart is stored per browser using LocalStorage.
- The admin login is for assessment demonstration and is not production-ready.

## AI assistance and tools
| Tool | Purpose |
|---|---|
| Claude | Wrote and debugged much of the code, design, documentation and automated tests; blurred the address in the demo video |
| Visual Studio Code | Writing and editing project code |
| XAMPP | Running PHP and MySQL locally |
| phpMyAdmin | Managing and importing the database |

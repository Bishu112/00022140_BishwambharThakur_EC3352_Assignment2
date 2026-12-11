# EC3352 Assessment 2 — Database Interaction
**Redline Royale (B2C Fashion Store) — PHP + MySQL**

**Course:** EC3352 Dynamic Web Programming

## Group Members (Team)
| S.N. | Student Name | Student ID |
|---|---|---|
| 1 | Bishwambhar Thakur | 00022140 |
| 2 | Bipan Ghimire | 00022123 |
| 3 | Shanta Thapa | 00022134 |
| 4 | Manjushree Nepal | 00022128 |
| 5 | Suresh Bista | 00022150 |

## Project Overview
Redline Royale is a dynamic B2C fashion e-commerce website built with PHP and MySQL. It demonstrates database connection, CRUD operations (INSERT/SELECT/UPDATE/DELETE), PHP SESSION handling, role-based dashboards (Admin/Customer/Vendor), and linked functional pages.

## Folder Structure
- `Redline_Royale/` — complete website source code (PHP, CSS, JS, images, SQL)
  - `admin/` — admin dashboard and management pages
  - `customer/` — customer login/register/dashboard/orders/profile pages
  - `vendor/` — vendor portal pages
  - `includes/` — DB connection/config/bootstrap/functions
  - `database/` — SQL dump and migration
  - `assets/` — CSS/JS/images
- `screenshots/` — working website screenshots (all main pages)

## How to Run (XAMPP)
1. Start **Apache** and **MySQL** in XAMPP.
2. Copy `Redline_Royale` to your web root (e.g. `C:\xampp\htdocs\Redline_Royale`).
3. Open: `http://localhost/Redline_Royale/index.php`
4. The app auto-connects to MySQL (`127.0.0.1`, tries port 3306/3307, user `root`, empty password) and imports `database/redline_royale.sql` automatically if the database is missing.

**Database name:** `redline_royale_assignment2`

### Manual DB import (optional)
- Open phpMyAdmin, create database `redline_royale_assignment2` (`utf8mb4_unicode_ci`).
- Import `Redline_Royale/database/redline_royale.sql`.

## Demo Login Credentials
Password for all demo accounts: `Demo123!`

| Role | Email | Login Page |
|---|---|---|
| Admin | `admin@redlineroyale.test` | `customer/login.php` (shared sign-in, redirects by role) |
| Vendor | `vendor@redlineroyale.test` | `vendor/login.php` |
| Customer | `customer@redlineroyale.test` | `customer/login.php` |

## Main Assessment 2 Features Demonstrated
- **DB connection:** `includes/config.php` + `includes/database.php` (PDO MySQL).
- **INSERT:** registration, cart/checkout/order flow, contact/review actions, admin/category/product management.
- **SELECT:** product listing/detail, dashboards, reports, orders/customers/vendors tables (looped in HTML tables).
- **UPDATE:** profile edit, product edit, order status updates.
- **DELETE:** product delete actions (admin/vendor product management).
- **SESSION:** login authentication, role-based access, flash/status messages.
- **Role dashboards:** Admin, Customer, Vendor.
- **Linked pages:** all main pages connected through navigation/header/dashboard links.

## Working Website Screenshots
Screenshots are in the `screenshots/` folder:

| Page | Screenshot |
|---|---|
| Home | `screenshots/01-home.jpg` |
| Shop (product listing) | `screenshots/02-shop.jpg` |
| Product detail | `screenshots/03-product.jpg` |
| Cart | `screenshots/04-cart.jpg` |
| Checkout | `screenshots/04b-checkout.jpg` |
| About | `screenshots/05-about.jpg` |
| Delivery & Returns | `screenshots/06-delivery-returns.jpg` |
| Contact | `screenshots/07-contact.jpg` |
| Customer Login | `screenshots/08-customer-login.jpg` |
| Customer Register | `screenshots/09-customer-register.jpg` |
| Forgot Password | `screenshots/10-forgot-password.jpg` |
| Customer Dashboard | `screenshots/11-customer-dashboard.jpg` |
| Customer Order Tracking | `screenshots/12-customer-order-tracking.jpg` |
| Customer Profile | `screenshots/13-customer-profile.jpg` |
| Customer Reports | `screenshots/14-customer-reports.jpg` |
| Admin Dashboard | `screenshots/15-admin-dashboard.jpg` |
| Admin Products (CRUD) | `screenshots/16-admin-products.jpg` |
| Admin Product Edit | `screenshots/17-admin-product-edit.jpg` |
| Admin Orders | `screenshots/18-admin-orders.jpg` |
| Admin Customers | `screenshots/19-admin-customers.jpg` |
| Admin Reports | `screenshots/20-admin-reports.jpg` |
| Vendor Dashboard | `screenshots/21-vendor-dashboard.jpg` |
| Vendor Products | `screenshots/22-vendor-products.jpg` |
| Vendor Orders | `screenshots/23-vendor-orders.jpg` |
| Vendor Profile | `screenshots/24-vendor-profile.jpg` |
| Vendor Reports | `screenshots/25-vendor-reports.jpg` |
| Admin Categories | `screenshots/26-admin-categories.jpg` |
| Admin Vendors | `screenshots/27-admin-vendors.jpg` |
| Admin Settings | `screenshots/28-admin-settings.jpg` |
| Admin Messages | `screenshots/29-admin-messages.jpg` |
| Vendor Login | `screenshots/30-vendor-login.jpg` |
| Vendor Register | `screenshots/31-vendor-register.jpg` |

## Notes
- GitHub Pages cannot run PHP/MySQL; run locally with XAMPP for full functionality.
- The SQL dump includes seeded demo users, products, orders, and reviews.




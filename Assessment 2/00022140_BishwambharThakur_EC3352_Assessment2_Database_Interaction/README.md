# Redline Royale

**Heritage menswear & apparel from independent Nepali makers**

Redline Royale is a full-stack e-commerce web application built with **PHP** and **MySQL/MariaDB**. It delivers a complete online retail experience - from browsing a curated catalogue and cash-on-delivery checkout, to customer order tracking, vendor storefronts, and a full admin back office.

![Redline Royale homepage](screenshots/01-home.jpg)

---

## Team Members

| S.N. | Student Name | Student ID |
|---|---|---|
| 1 | Bishwambhar Thakur | 00022140 |
| 2 | Bipan Ghimire | 00022123 |
| 3 | Shanta Thapa | 00022134 |
| 4 | Manjushree Nepal | 00022128 |
| 5 | Suresh Bista | 00022150 |

**Course:** EC3352 Dynamic Web Programming  
**Assessment:** Assessment 2 — Database Interaction

---

## Table of contents

- [About the project](#about-the-project)
- [Screenshots](#screenshots)
- [Features](#features)
- [Tech stack](#tech-stack)
- [Project structure](#project-structure)
- [Getting started](#getting-started)
- [Database](#database)
- [User roles](#user-roles)
- [Security](#security)
- [Notes](#notes)

---

## About the project

Redline Royale was built as a group assignment to demonstrate a realistic, production-style online store using only core web technologies - no PHP framework and no front-end build step.

The application has three role-based portals (customer, vendor and admin) backed by a shared relational database. Shoppers can discover products, manage a cart, check out with cash on delivery or in-store collection, track orders and leave verified reviews. Vendors manage their own catalogue and orders, while administrators oversee the whole marketplace - products, orders, customers, vendors, categories, messages, settings and reports.

The interface is fully responsive, keyboard-friendly and uses semantic HTML, ARIA labels and a skip link for accessibility.

---

## Screenshots

### Storefront

| Home | Shop |
| --- | --- |
| ![Homepage](screenshots/01-home.jpg) | ![Shop catalogue](screenshots/02-shop.jpg) |

| Product detail | Cart |
| --- | --- |
| ![Product detail](screenshots/03-product.jpg) | ![Cart](screenshots/04-cart.jpg) |

| Checkout | About |
| --- | --- |
| ![Checkout](screenshots/04b-checkout.jpg) | ![About page](screenshots/05-about.jpg) |

| Delivery & Returns | Contact |
| --- | --- |
| ![Delivery & Returns](screenshots/06-delivery-returns.jpg) | ![Contact](screenshots/07-contact.jpg) |

### Accounts & dashboards

| Customer Login | Customer Dashboard |
| --- | --- |
| ![Customer login](screenshots/08-customer-login.jpg) | ![Customer dashboard](screenshots/11-customer-dashboard.jpg) |

| Order Tracking | Customer Reports |
| --- | --- |
| ![Order tracking](screenshots/12-customer-order-tracking.jpg) | ![Customer reports](screenshots/14-customer-reports.jpg) |

| Admin Dashboard | Admin Product Management |
| --- | --- |
| ![Admin dashboard](screenshots/15-admin-dashboard.jpg) | ![Admin products](screenshots/16-admin-products.jpg) |

| Admin Orders | Admin Categories |
| --- | --- |
| ![Admin orders](screenshots/18-admin-orders.jpg) | ![Admin categories](screenshots/26-admin-categories.jpg) |

| Vendor Dashboard | Vendor Products |
| --- | --- |
| ![Vendor dashboard](screenshots/21-vendor-dashboard.jpg) | ![Vendor products](screenshots/22-vendor-products.jpg) |

---

## Features

### Storefront

- Editorial homepage with hero banner, featured categories, new arrivals, best sellers and customer reviews
- Product catalogue with **search**, category filters, price bands, availability filters and multiple sort orders (newest, price, most viewed, best selling, recommended)
- Product detail pages with image, sizes, colours, live stock, ratings and related products
- Product view tracking used for popularity and recommendation sorting
- Persistent shopping cart with quantity and stock validation
- Multi-step checkout - **delivery details -> payment -> review & place order**
- Delivery or free in-store collection (delivery fee applied to home delivery)
- Cash on delivery / cash at collection - no card details requested or stored
- Newsletter sign-up, contact form, about and delivery & returns pages

### Customer account

- Registration, sign-in, sign-out and token-based password reset
- Personal dashboard with order count, in-progress/delivered orders and total spend
- Order history, order details, live status tracking and self-service cancellation (within the allowed status)
- Profile management - contact details, address and shopping preferences
- Verified product reviews, restricted to customers who actually purchased the item
- "My reviews" management and a personal activity/spend report

### Vendor workspace

- Vendor registration with admin approval workflow
- Dashboard with catalogue size, sales, revenue, earnings, pending orders, product views and a monthly sales trend
- Create, edit and view products; manage stock and active/inactive status
- Order queue with fulfilment status updates
- Vendor profile and sales reports

### Admin back office

- Dashboard KPIs - revenue, orders, vendors, customers, products, low-stock alerts and pending approvals
- Manage categories, products (create/edit/view) and the full order lifecycle
- Order status workflow: `placed -> vendor accepted -> ready for delivery -> shipped -> delivered` (or `discarded`)
- Customer and vendor management, including vendor approval/suspension
- Contact messages, store settings and account password resets
- Reports with **CSV** and **XML** export

---

## Tech stack

| Layer | Technology |
| --- | --- |
| Server | Apache 2.4 (XAMPP) |
| Language | PHP 8.5 (procedural, PDO) |
| Database | MySQL 8+ / MariaDB 10.4+ |
| Front end | HTML5, CSS3, vanilla JavaScript (ES6) |
| Data | Relational SQL schema + JSON files for runtime data |

No Composer packages, no frameworks and no build tooling are required - clone it into a web root and run it.

---

## Project structure

```text
00022140_BishwambharThakur_EC3352_Assessment2_Database_Interaction/
├── README.md
├── screenshots/           Desktop full-page website screenshots
└── Redline_Royale/
    ├── admin/             Admin back office (dashboard, products, orders, customers, vendors, reports, settings)
    ├── customer/          Customer account, checkout, payment, tracking and reviews
    ├── vendor/            Vendor workspace (dashboard, products, orders, reports)
    ├── includes/          Bootstrap, database, auth, helpers, header/footer, CSV/XML export
    │   └── config.php     Local database credentials
    ├── assets/
    │   ├── css/           Stylesheets
    │   ├── js/            Application JavaScript
    │   └── images/        Product images and uploads
    ├── data/              Protected runtime JSON data
    ├── database/          SQL schema, seed data and migrations
    ├── index.php          Homepage
    ├── shop.php           Catalogue with search & filters
    ├── product.php        Product detail
    ├── cart.php           Shopping cart
    ├── checkout.php       Delivery details
    ├── about.php          About page
    └── delivery-returns.php  Delivery & returns policy
```

---

## Getting started

### Prerequisites

- [XAMPP](https://www.apachefriends.org/) (or any Apache + PHP 8.1+ + MySQL/MariaDB stack)
- PHP extensions: `pdo_mysql`, `mbstring`, `openssl`
- A modern web browser

### Installation

1. **Copy the project into your web root**

   Place the `Redline_Royale` folder inside your server's document root, for example:

   ```text
   C:\xampp\htdocs\Redline_Royale
   ```

2. **Start Apache and MySQL**

   Start both services from the XAMPP control panel.

3. **Create the database**

   Import `Redline_Royale/database/redline_royale.sql` using phpMyAdmin or the MySQL CLI:

   ```bash
   mysql -u root -p < Redline_Royale/database/redline_royale.sql
   ```

   The app can also create the database automatically on the first request if it does not exist.

4. **Configure the database connection**

   Edit `Redline_Royale/includes/config.php` to match your local settings:

   ```php
   <?php
   return [
       'host'     => '127.0.0.1',
       'port'     => null,          // null = try 3306, then 3307
       'database' => 'redline_royale_assignment2',
       'username' => 'root',
       'password' => '',
       'charset'  => 'utf8mb4',
   ];
   ```

   > If your MySQL runs on a non-standard port (XAMPP Lite commonly uses **3307**), leave `port` as `null` and the app will auto-detect it.

5. **Open the site**

   ```text
   http://localhost/Redline_Royale/index.php
   ```

### Demo data

The SQL dump seeds demo vendor, customer and admin accounts (`vendor@redlineroyale.test`, `customer@redlineroyale.test`, `admin@redlineroyale.test`) plus sample products, orders and reviews.

**Password for all demo accounts:** `Demo123!`

| Role | Email | Login page |
|---|---|---|
| Admin | `admin@redlineroyale.test` | `customer/login.php` (shared sign-in, redirects by role) |
| Vendor | `vendor@redlineroyale.test` | `vendor/login.php` |
| Customer | `customer@redlineroyale.test` | `customer/login.php` |

---

## Database

The schema is relational and normalised, with foreign keys and indexes across **13 tables**:

| Table | Purpose |
| --- | --- |
| `users` | Customers, vendors and admins |
| `vendor_profiles` | Vendor store details and approval status |
| `categories` | Product categories |
| `products` | Catalogue, pricing, stock and status |
| `product_images` | Additional product images |
| `orders` | Order header, totals, fulfilment and status |
| `order_items` | Line items with quantity and unit price |
| `transactions` | Payment records and status |
| `order_status_history` | Audit trail of status changes |
| `reviews` | Verified product ratings and comments |
| `product_views` | View tracking for popularity and recommendations |
| `contact_messages` | Customer enquiries from the contact form |
| `password_resets` | Secure, expiring password reset tokens |

---

## User roles

| Role | Entry point | Can do |
| --- | --- | --- |
| **Customer** | `customer/login.php` | Shop, check out, track/cancel orders, manage profile, leave verified reviews |
| **Vendor** | `vendor/login.php` | Manage own products and stock, fulfil orders, view sales and reports |
| **Admin** | `customer/login.php` -> admin dashboard | Manage the entire marketplace, approve vendors, run reports |

Role checks are enforced server-side on every protected page.

---

## Security

- **PDO prepared statements** for all database access (SQL-injection protection)
- **bcrypt password hashing** via `password_hash()` / `password_verify()`
- **CSRF tokens** on state-changing forms
- **Role-based access control** with server-side session checks
- **Output escaping** through a central `e()` helper
- **`.htaccess` deny rules** block direct access to `includes/` and `data/`
- **CSV formula-injection protection** in report exports
- No card data is ever requested or stored - payment is cash on delivery/collection

---

## Notes

- This project was developed as an academic group assignment (Assessment 2 - Database Interaction, EC3352) and is intended for educational use.
- Screenshots were captured as desktop full-page images from a running local XAMPP server.
- Product imagery is used for demonstration purposes.

---

<p align="center"><strong>Redline Royale</strong> - pieces to wear on repeat.</p>

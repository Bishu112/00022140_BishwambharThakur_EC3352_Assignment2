# Redline Royale

**Heritage menswear & apparel from independent Nepali makers**

Redline Royale is a static e-commerce website built with **HTML5, CSS3 and vanilla JavaScript**. This Assessment 3 export contains the complete front-end of the store — storefront, customer account, vendor workspace and admin back office — as **135 linked static pages**, with no build step and no server-side code required to view or walk through it.

![Redline Royale homepage](screenshots/home.png)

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
**Assessment:** Assessment 3 — Static Website (HTML, CSS & JavaScript)

---

## Table of contents

- [About the project](#about-the-project)
- [Screenshots](#screenshots)
- [Features](#features)
- [Tech stack](#tech-stack)
- [Project structure](#project-structure)
- [Getting started](#getting-started)
- [Pages & user roles](#pages--user-roles)
- [Static preview behaviour](#static-preview-behaviour)
- [Security & privacy notes](#security--privacy-notes)
- [Notes](#notes)

---

## About the project

Redline Royale was built as a group assignment to demonstrate a realistic, production-style online store using only core web technologies — no framework and no front-end build step. Assessment 2 delivered the dynamic PHP/MySQL application; this Assessment 3 archive is the complete static HTML/CSS/JavaScript version of the same storefront and back-office interface.

Shoppers can browse the catalogue, view products, use the cart and walk through the full checkout journey (delivery details -> payment -> review -> confirmation). Customer, vendor and admin areas are included as separate page sets, all linked through the shared header navigation, so the whole site can be navigated sequential page by page exactly as designed.

The interface is fully responsive, keyboard-friendly and uses semantic HTML, ARIA labels and a skip link for accessibility. Every JavaScript enhancement degrades gracefully: with JavaScript disabled each page still renders and navigates correctly.

---

## Screenshots

### Storefront

| Home | Shop |
| --- | --- |
| ![Homepage](screenshots/home.png) | ![Shop catalogue](screenshots/shop.png) |

| Product detail | About |
| --- | --- |
| ![Product detail](screenshots/product.png) | ![About page](screenshots/about.png) |

### Accounts & dashboards

| Sign in | Customer dashboard |
| --- | --- |
| ![Sign in](screenshots/login.png) | ![Customer dashboard](screenshots/customer-dashboard.png) |

| Admin dashboard | Admin product management |
| --- | --- |
| ![Admin dashboard](screenshots/admin-dashboard.png) | ![Admin products](screenshots/admin-products.png) |

> Screenshots show the running Redline Royale interface. The same existing working screenshots used in the Assessment 2 README are reused here — no new screenshots were created for Assessment 3.

---

## Features

### Storefront — 23 pages

- Editorial homepage with hero banner, featured categories, new arrivals, best sellers and customer reviews
- Product catalogue (`shop.html`) with header search and catalogue filters, plus dedicated category pages (`shop-category-1.html` … `shop-category-6.html`) and a new-arrivals page (`shop-new.html`)
- Ten product detail pages (`product-1.html` … `product-10.html`) with image, sizes, colours, live stock, ratings and related products
- Shopping cart (`cart.html`) with quantity controls and remove actions
- Multi-step checkout that can be walked through end to end: `checkout.html` -> `customer/payment.html` -> `customer/review.html` -> `customer/thank-you-1.html` … `thank-you-4.html`
- Delivery or free in-store collection, with the delivery fee and order total updating live as the fulfilment option changes
- About and delivery & returns pages

### Customer account — 29 pages

- Sign-in, registration, forgot-password and reset-password pages
- Personal dashboard with order states (`dashboard.html`, `dashboard-in-progress.html`, `dashboard-delivered.html`, `dashboard-cancelled.html`)
- Order details, order tracking and a full checkout completion set (payment, review and thank-you pages)
- Profile management and a contact page
- Verified product reviews and "My reviews" management
- Personal activity/spend reports (daily and weekly)

### Vendor workspace — 36 pages

- Vendor sign-in and registration with a demo access gate (see [Static preview behaviour](#static-preview-behaviour))
- Dashboard with catalogue size, sales, revenue, pending orders and product views
- Product management: list, active/inactive/low-stock views, and view/edit pages for all ten products
- Order queue by fulfilment status (new, in-progress, delivered, cancelled)
- Vendor profile and sales reports (daily and weekly)

### Admin back office — 47 pages

- Dashboard with revenue, orders, vendors, customers, products and low-stock KPIs
- Product management (view/edit pages for all ten products), category management with per-category edit pages
- Full order lifecycle pages by status (placed, vendor-accepted, ready-for-delivery, shipped, delivered, discarded)
- Customer and vendor management pages
- Contact messages, store settings and password reset
- Reports with daily and weekly views

### Shared front-end behaviour (JavaScript)

- Mobile navigation (hamburger menu) with `aria-expanded` state, Escape-to-close and desktop-width reset
- Catalogue filter forms that submit as soon as a filter changes (`data-auto-submit`)
- Add-to-bag forms keep their plain HTML contract and are enhanced without a page reload where a server responds
- Password visibility toggles (Show/Hide)
- Checkout delivery/collection field switching with live order-summary totals
- Vendor catalogue search that filters product rows as the user types
- Confirmation dialogs before destructive actions (for example cancelling an order)
- Image upload previews on profile and product forms

---

## Tech stack

| Layer | Technology |
| --- | --- |
| Markup | HTML5 (semantic elements, ARIA labels, skip link) |
| Presentation | CSS3 — layered stylesheets (see below) |
| Behaviour | Vanilla JavaScript (ES6), no framework |
| Images | PNG product photography + SVG favicon |
| Server | None required — any static file server |

Stylesheets (load order is identical on every page and must not be reordered):

| File | Purpose |
| --- | --- |
| `assets/css/style.css` | Design tokens, base styles and all shared components |
| `assets/css/enhance.css` | Polish/override layer loaded after `style.css` |
| `assets/css/home.css` | Home-page sections (only loaded on `index.html`) |
| `assets/css/admin.css` | Admin dashboard styles (only loaded on `admin/dashboard.html`) |
| `assets/css/static-demo.css` | Rules needed only by this static preview |

Scripts:

| File | Purpose |
| --- | --- |
| `assets/js/static-demo.js` | Static-preview form handling (loaded first) |
| `assets/js/app.js` | Shared behaviour: navigation, filters, password toggles, checkout fulfilment, confirmations, image previews |
| `assets/js/admin.js` | Admin dashboard order-status confirmation |
| `assets/js/vendor-auth.js` | Vendor demo sign-in gate for the static preview |

No packages, frameworks or build tooling are required — serve the folder and open it in a browser.

---

## Project structure

```text
00022140_BishwambharThakur_EC3352_Assessment3_Static_Website/
├── README.md
├── screenshots/                Working-site screenshots (reused, see Screenshots)
└── Redline_Royale_Static/
    ├── admin/                  Admin back office — 47 pages (dashboard, products, orders, customers, vendors, categories, messages, reports, settings)
    ├── customer/               Customer account, checkout, payment, tracking and reviews — 29 pages
    ├── vendor/                 Vendor workspace — 36 pages (dashboard, products, orders, reports, profile)
    ├── assets/
    │   ├── css/                style.css, enhance.css, home.css, admin.css, static-demo.css
    │   ├── js/                 app.js, admin.js, static-demo.js, vendor-auth.js
    │   └── images/             Favicon and 10 product photographs
    ├── index.html              Homepage
    ├── shop.html               Catalogue with search & filters
    ├── shop-category-1…6.html  Dedicated category catalogue pages
    ├── shop-new.html           New arrivals
    ├── product-1…10.html       Product detail pages
    ├── cart.html               Shopping cart
    ├── checkout.html           Checkout — delivery details
    ├── about.html              About page
    └── delivery-returns.html   Delivery & returns policy
```

The static site's own technical README (structure, script behaviour and maintenance notes) is included inside the project at `Redline_Royale_Static/README.md`.

---

## Getting started

### Prerequisites

- A modern web browser
- Any static file server, for example Python 3 or the VS Code Live Server extension

No PHP, database or build step is needed for this Assessment 3 archive.

### Installation

1. **Open the project folder**

   ```text
   Redline_Royale_Static/
   ```

2. **Serve it locally**

   ```bash
   cd Redline_Royale_Static
   python -m http.server 8000
   # then open http://localhost:8000/
   ```

   Serving over HTTP (rather than opening files directly) is recommended so that the demo vendor sign-in session and page navigation behave exactly as designed.

3. **Open the site**

   ```text
   http://localhost:8000/index.html
   ```

### Demo sign-in (vendor area only)

Vendor pages are protected by a demonstration gate: opening a vendor page while signed out redirects to `vendor/login.html`. Any valid email address with a password of 8 or more characters signs in for the demo and returns to the requested page. Customer and admin pages are static previews and can be opened directly; forms that require a back end explain this on the page (see below).

---

## Pages & user roles

| Role | Entry point | Pages in this archive |
| --- | --- | --- |
| Storefront (guest) | `index.html` | 23 pages — home, shop, categories, 10 products, cart, checkout, about, delivery & returns |
| Customer | `customer/login.html`, `customer/dashboard.html` | 29 pages — account, orders, tracking, reviews, profile, reports, payment/review/thank-you |
| Vendor | `vendor/login.html` -> `vendor/dashboard.html` | 36 pages — products, orders, reports, profile (demo sign-in gate) |
| Admin | `admin/dashboard.html` | 47 pages — back office dashboard, products, orders, customers, vendors, categories, messages, reports, settings |

**Total: 135 HTML pages, all linked from the shared header navigation.**

---

## Static preview behaviour

There is no PHP/database back end in this export, so POST forms cannot be submitted to a server. `assets/js/static-demo.js` handles them:

- **Shopping-journey forms** navigate to the next step, so the whole flow can be walked through: add to bag -> `cart.html` -> `checkout.html` -> `customer/payment.html` -> `customer/review.html` -> `customer/thank-you-1.html` ("buy now" jumps straight from a product page to `checkout.html`).
- **All other POST forms** stay on the page and show a note explaining that submission requires the PHP back end.
- **Vendor pages are gated by demo authentication** (`assets/js/vendor-auth.js`, loaded in the `<head>` of every vendor page): opening a vendor page while signed out redirects to `vendor/login.html?next=<page>`. Registration goes to sign-in, and the sign-out links end the demo session.
- GET forms (header search, catalogue filters) work normally and submit to `shop.html` with the chosen values.

The dynamic behaviour, real authentication and database features are implemented in the Assessment 2 PHP/MySQL application in this repository (`Assessment 2/00022140_BishwambharThakur_EC3352_Assessment2_Database_Interaction/Redline_Royale/`).

---

## Security & privacy notes

- This is a **static front-end archive**: no personal data is collected, stored or sent to a server by these pages.
- The vendor sign-in gate is a `sessionStorage` demonstration of the access-control flow only — it is **not real authentication** and must not be relied on for security. The dynamic application enforces authentication server-side with PHP sessions, password hashing and role checks (see Assessment 2).
- Hidden `csrf` fields in the exported forms are inert placeholders carried over from the source application. When pages are wired back to PHP, tokens must be issued per session by the server.
- No card details are requested or stored anywhere in the design — payment is cash on delivery / cash at collection.
- Product imagery is used for demonstration purposes.

---

## Notes

- This project was developed as an academic group assignment (Assessment 3 — Static Website, EC3352) and is intended for educational use.
- Screenshots in this README are the existing working-site screenshots reused from Assessment 2 (same references); no new screenshots were created for Assessment 3.
- Numbered page variants (for example `shop-category-3.html`, `product-edit-4.html`, `thank-you-2.html`) are separate exported pages for categories/records/orders and are kept as individual files.
- Known issue carried over from the source export: `assets/images/products/waistcoat.png` currently duplicates the blazer photograph, so the Embroidered Waistcoat product photo shows the blazer image. Product photos are also large PNGs; converting them to WebP in the PHP pipeline would reduce page weight substantially (below-the-fold images already use `loading="lazy"`).
- Full technical details, CSS load order and maintenance notes are in `Redline_Royale_Static/README.md`.

---

<p align="center"><strong>Redline Royale</strong> - pieces to wear on repeat.</p>

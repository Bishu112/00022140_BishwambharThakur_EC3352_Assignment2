# Assessment 4 — Final System (Redline Royale Marketplace)

**Course:** EC3352 Dynamic Web Programming  
**Assignment:** Assessment 4 — Final System (Group Report, 60%)  
**Lecturer:** Mr. Yubaraj Rai  
**Institution:** Padmashree International College / Nilai University  

Redline Royale is a fictitious royal-heritage menswear marketplace implemented as a complete PHP/MySQL web application with customer, vendor and administrator portals.

## Access the working website

This is a server-side PHP/MySQL assignment, so it needs a PHP+MySQL host; no public hosting is configured for this coursework. Use either of these working local server links after setup:

- **XAMPP / Apache:** `http://localhost/Redline_Royale/` (extract the ZIP into your web root first)
- **PHP built-in server (no Apache needed):** open `http://127.0.0.1:8011/Redline_Royale/` after starting:
  ```bash
  php -S 127.0.0.1:8011 -t <path-to-web-root>
  ```
  Make sure `includes/config.php` matches your MySQL port (`3306` by default; change to `3307` if that is where your server runs).
- **Source code:** https://github.com/Bishu112/00022140_BishwambharThakur_EC3352_Assignment2/tree/main/Assessment%204

The demo accounts below work on this local server.

## Submission files

| File | Description |
|---|---|
| `00022140_BishwambharThakur_EC3352_Assessment4_Report.pdf` | Final System report (185 pages) — cover, acknowledgement, table of contents, Chapters 1–17, marking rubric, Harvard references |
| `00022140_BishwambharThakur_EC3352_Assessment4_ProjectArchive.zip` | Complete website source inside `Redline_Royale/` (80 files: 53 PHP, 5 CSS, 3 JS, images/JSON/SQL) |
| `00022140_BishwambharThakur_EC3352_Assessment4_Database.sql` | MySQL export: 13 tables with seed data (33 users, 10 products, 30 reviews) |

Only one member submits on behalf of the group; the file name follows `StudentID_StudentFullname_SubjectCode_AssignmentType`.

## Group members

| Student ID | Name |
|---|---|
| 00022140 | Bishwambhar Thakur (submitting member) |
| 00022123 | Bipan Ghimire |
| 00022134 | Shanta Thapa |
| 00022128 | Manjushree Nepal |
| 00022150 | Suresh Bista |

## What the final system includes

- **Public storefront:** home with sortable featured products, shop with search/filter/sort/pagination, product detail with reviews, about, delivery & returns, PHP-session basket and a four-step cash-on-delivery checkout.
- **Customer portal:** registration/login, dashboard, order details, order tracking, payment selection, review & place order, order confirmation, profile, reviews and reports.
- **Vendor portal:** registration, dashboard, product management (add/edit/view), orders (accept/discard), business profile and sales reports.
- **Admin portal:** dashboard, user/customer/vendor management, catalogue and categories, orders, messages, reports with CSV/XML/spreadsheet export and store settings.
- **Security:** bcrypt password hashes, server-side sessions with role guards (`includes/auth.php`), CSRF tokens on forms, prepared statements and escaped output; password-reset tokens are hashed, expiring and single-use.
- **Database:** normalised relational design (13 tables) with foreign keys, transactions and order-status history. Reports compute aggregates in SQL over selectable date ranges.

## Database tables

`users`, `vendor_profiles`, `categories`, `products`, `product_images`, `product_views`, `orders`, `order_items`, `transactions`, `order_status_history`, `reviews`, `contact_messages`, `password_resets`.

The basket is deliberately kept in the PHP session (not a persistent cart table) and becomes permanent as `order_items` only when an order is placed.

## Running the website locally

1. Start MySQL and import `00022140_BishwambharThakur_EC3352_Assessment4_Database.sql` (creates database `redline_royale_assignment2`).
2. Extract `00022140_BishwambharThakur_EC3352_Assessment4_ProjectArchive.zip` into your web root so that `Redline_Royale/` sits at the site URL.
3. Adjust `includes/config.php` if your MySQL host/port/credentials differ.
4. Open `http://localhost/Redline_Royale/`.

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@redlineroyale.test` | `Demo123!` |
| Vendor | `vendor@redlineroyale.test` | `Demo123!` |
| Customer | `sita.gurung@redlineroyale.test` | `Demo123!` |

Administrators and vendors sign in through the shared customer login page and are redirected to their own dashboard by role.

## Report structure (chapters)

1. Background — 2. Introduction and Implementation — 3. Functionality of Contributed Section — 4. Simplified User Interface Design — 5. Quality of Database Design and Implementation — 6. Overall Branding, Aesthetic Design and Integration — 7. Database Design Description and Justification — 8. Front-End Technologies — 9. Navigation/Sitemap — 10. UI Design Justification — 11. Security, Privacy and Ethical Issues — 12. PHP Implementation Discussion and Justification — 13. Critical Evaluation and Interface Discussion — 14. Dynamic Implementation (42 pages with page name, MVC source code and screenshot) — 15. References (Harvard Style) — 16. Conclusion — 17. Appendix: Marking Rubric.

The store is a fictitious business created for coursework; checkout is cash on delivery / cash at collection only, and all product photographs are user-provided academic demonstration images.

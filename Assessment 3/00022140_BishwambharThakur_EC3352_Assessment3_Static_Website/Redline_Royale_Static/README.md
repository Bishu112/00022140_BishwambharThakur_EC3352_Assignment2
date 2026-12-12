# Redline Royale — Static Website

Static HTML export of the Redline Royale heritage-menswear storefront
(storefront, customer account, vendor and admin areas). There is no build
step: every `.html` file works as-is when served by any static file server,
for example:

```bash
python -m http.server 8000
# then open http://localhost:8000/
```

## Project structure

```
index.html, shop.html, product-*.html, cart.html, checkout.html, ...  Storefront pages (site root)
customer/   Customer account pages (login, dashboard, orders, reviews, reports)
vendor/     Vendor pages (login, products, orders, reports, profile)
admin/      Admin pages (dashboard, products, orders, customers, vendors, reports, settings)
assets/
  css/
    style.css         Design tokens, base styles and all shared components
    enhance.css       Polish/override layer loaded after style.css
    home.css          Home-page sections (only loaded on index.html)
    admin.css         Admin dashboard styles (only loaded on admin/dashboard.html)
    static-demo.css   Rules needed only by this static preview
  js/
    static-demo.js    Static-preview form handling (loaded first, see below)
    app.js            Shared behaviour: navigation, bag requests, password
                      toggles, checkout fulfilment, filters, confirmations
    admin.js          Admin dashboard order-status confirmation
  images/
    favicon.svg
    products/         Product photography (10 products)
```

CSS load order matters and is identical on every page:
`style.css` → `enhance.css` → (`home.css` / `admin.css` where applicable) →
`static-demo.css`. `enhance.css` intentionally overrides parts of
`style.css`; do not reorder.

## Behaviour in this static preview

There is no PHP/database back end in this export, so POST forms cannot be
submitted to a server. `assets/js/static-demo.js` handles them:

- **Shopping-journey forms** navigate to the next step, so the whole flow
  can be walked through: add-to-bag → `cart.html` → `checkout.html` →
  `customer/payment.html` → `customer/review.html` → `customer/thank-you-1.html`
  ("buy now" jumps straight from a product page to `checkout.html`).
- **All other POST forms** stay on the page and show a note explaining that
  submission requires the PHP back end.
- **Vendor pages are gated by demo authentication** (`assets/js/vendor-auth.js`,
  loaded in the `<head>` of every vendor page): opening a vendor page while
  signed out redirects to `vendor/login.html?next=<page>`. Any valid email
  with a password of 8+ characters signs in and returns to the requested
  page; registration goes to sign-in, and the sign-out links end the demo
  session. This is a `sessionStorage` demonstration of the access-control
  flow only — the dynamic application must enforce authentication
  server-side with PHP sessions.
- GET forms (header search, catalogue filters) work normally.

`app.js` provides the interactive enhancements on top of this (mobile menu,
password visibility toggles, checkout delivery/collection field switching
with live order-summary totals, vendor product search filtering, and
confirmation dialogs for destructive actions). Every enhancement degrades
gracefully: with JavaScript disabled each page still renders and navigates
correctly, and tables carry their `scope`, ARIA and scroll-region attributes
directly in the markup.

Hidden `csrf` fields in the exported forms are inert placeholders from the
source application — each exported page carries the token value from export
time. When these pages are wired back to the PHP application, tokens must be
issued per session by the server.

## Known issues carried over from the source export

- `assets/images/products/waistcoat.png` is a pixel-identical copy of
  `silk-blazer.png`, so the Embroidered Waistcoat product photo shows the
  blazer image. A correct waistcoat photo needs to be supplied and dropped
  in under the same filename.
- Product photos are large PNGs (roughly 0.3–2.6 MB each). Below-the-fold
  images already use `loading="lazy"`; converting the photos to WebP in the
  PHP pipeline would cut the page weight substantially.
- `customer/order-tracking.html` duplicates `order-tracking-3.html`
  ("Track order #3"). Both are kept because existing links point to each.
- Numbered page variants (for example `shop-category-3.html`,
  `product-edit-4.html`, `thank-you-2.html`) are separate exported pages
  for categories/records/orders and are kept as individual files. The
  home page has a single version (`index.html`, Popular order); its
  former sort variants were removed as duplicates.

## Maintenance notes

- Orphaned assets from earlier iterations were removed during refactoring
  (an old landing-page stylesheet/script pair, an unused vendor login-gate
  script, a gallery script whose thumbnails no longer exist in the markup,
  and unreferenced product/upload images).
- `style.css` and the other stylesheets were pruned of selectors whose
  classes appear nowhere in the markup or scripts. When adding new pages,
  add their styles to the appropriate layer above rather than appending
  ad-hoc overrides.
- Inline `style` attributes that remain set per-item CSS custom properties
  (`--tint`, `--r`) or data-driven bar widths; these are intentional.

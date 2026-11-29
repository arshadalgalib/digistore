# DigiStore — Native WordPress Theme

**DigiStore** is a performance-first, ultra-fast, modern WordPress theme designed specifically for digital marketplaces, software creators, script authors, template shops, and digital agency services.

Developed directly from the provided four-page design architecture (`index.html`, `product.html`, `Checkout.html`, and `My_Account.html`), DigiStore converts the complete design into a **100% native, dynamic, and customizable WordPress theme**.

---

## 📦 Theme Package & Download

- **Theme Zip Deliverable:** `digistore-1.8.4.zip` (Ready for 1-click upload in WordPress Admin)
- **Extracted Theme Source:** the theme directory
- **Theme Version:** `1.8.4`
- **Requires at least:** WordPress `6.0` (Tested up to `7.1`)
- **PHP Requirement:** PHP `7.4` to `8.4+`
- **License:** GNU General Public License v2 or later

---

## 🚀 Key Highlights & Architecture

### 1. Minimal Dependencies & Extreme Performance
- **Zero jQuery:** 100% vanilla JavaScript (modern ES6+) utilizing `IntersectionObserver`, native `fetch`/REST API, `FormData`, and accessible DOM APIs.
- **Granular Modular Asset Loading:** Page-specific stylesheets (`home.css`, `product.css`, `checkout.css`, `account.css`) only load where needed for maximum PageSpeed score (95+) and instant Core Web Vitals (LCP, FID, CLS).
- **Preconnect Resource Hints:** Automated preconnects for Google Fonts (`Inter` + `Plus Jakarta Sans`) and Font Awesome 6.

### 2. Comprehensive WordPress Customizer Support
Every single section, color, and heading is editable through **Appearance > Customize > DigiStore Theme Options**:
- **Announcement Bar:** Enable/disable, promo badge text, discount message, dismissible toggle.
- **Brand Colors:** Live color pickers for Primary Brand (`#6C63F1`), Success Mint (`#10B981`), and Accent Pink (`#EC4899`) with instant CSS token injection in `<head>`.
- **Homepage Sections:**
  - Hero Section (Headline, lead paragraph, category search dropdown, popular keyword chips, trust metrics)
  - Categories Bento Grid (Custom titles, item counts, icons, and tech stacks)
  - Curated Products Showcase (Product count, category filter tabs)
  - Services Bento Grid (6 bespoke digital services with pricing and feature lists)
  - Process / How It Works (4-step visual workflow)
  - Why Choose Us (Trust points, guarantee badges, and animated count-up numbers)
  - Pricing Plans (Monthly vs. Annual billing switch with live discount tags)
  - Testimonials Carousel (Horizontal scrollable customer feedback cards)
  - FAQ Accordion (Accessible expand/collapse accordion)
  - Contact & Newsletter CTA (Email capture with GDPR trust guarantee)
- **Footer & Socials:** Custom bio, copyright year, and social media URLs (Facebook, X/Twitter, Instagram, LinkedIn, YouTube).

### 3. Complete Template Hierarchy & Pages
- `front-page.php`: Marketplace landing page with interactive filters, animated counters, pricing switchers, and FAQ accordions.
- `single-product.php`: Complete product showcase featuring:
  - Interactive multi-image gallery with zoom/lightbox modal
  - Sticky purchase box with dynamic license pricing (Regular vs. Extended License)
  - 12-month support add-on with live total price calculation
  - Sticky subnav tabbar with smooth scrollspy highlighting
  - Technical specifications table, version changelog timeline, rating breakdown bars, and review form
  - Similar / Related products grid
  - Sticky mobile buy bar with title, price, and instant add-to-cart trigger
- `page-checkout.php`: High-converting multi-step checkout wizard (Contact & Billing -> Payment -> Review -> Instant Download & License Key) with real-time credit card formatting, brand detection, and promo code support (`DIGI45`).
- `page-my-account.php`: Customer account dashboard with dynamic tab navigation for:
  - Welcome banner & metric cards (Active Downloads, Licenses, Investment, Open Tickets)
  - My Downloads with version tags and download buttons
  - Order History with status badges and PDF invoice download actions
  - License Keys management with one-click copy-to-clipboard functionality
  - Saved Wishlist items
  - Support Tickets with ticket creation form
  - Account Profile and password change settings
- `archive-product.php`: Dedicated product catalog and taxonomy archive with filter pills and pagination.
- `single.php`, `page.php`, `index.php`, `archive.php`, `search.php`, `404.php`: Standard WordPress templates with widgets, sidebars, and accessible comments.

### 4. Hybrid Standalone & WooCommerce Readiness
- **Out-of-the-Box Operation (Zero Plugins Required):** Includes native `product` Custom Post Type, `product_cat` taxonomy, and custom meta boxes (price, old price, rating, sales, version, changelog, specs, demo URL).
- **WooCommerce Ready:** If WooCommerce is active, DigiStore hooks into WooCommerce wrappers, synchronizes the cart drawer via WooCommerce AJAX cart fragments, and applies DigiStore styles to all WooCommerce elements.

### 5. SEO & Structured Data (Schema.org)
- Automated JSON-LD output in `<head>` for:
  - `WebSite` schema with `SearchAction`
  - `Organization` schema with brand logo and social links
  - `Product` schema on single product pages with `AggregateRating`, `Offer`, `Brand`, and `SKU`
  - `BreadcrumbList` schema on all pages and single posts

---

## 🛠️ Installation Instructions

1. Download `/home/user/digistore.zip`.
2. In your WordPress Admin panel, go to **Appearance > Themes > Add New > Upload Theme**.
3. Select `digistore.zip` and click **Install Now**.
4. Click **Activate**.
5. Customize your site under **Appearance > Customize > DigiStore Theme Options**.

---

## 📂 Directory Structure

```
digistore/
├── assets/
│   ├── css/
│   │   ├── core.css            (Tokens, reset, buttons, forms, header, footer, drawers, toasts)
│   │   ├── home.css            (Hero, marquee, categories, products, services, pricing, FAQ)
│   │   ├── product.css         (Gallery, buy box, tabbar, specs, changelog, reviews, mobile bar)
│   │   ├── checkout.css        (Multi-step flow, payment cards, order summary, success screen)
│   │   ├── account.css         (Dashboard sidebar, downloads, orders, licenses, tickets, settings)
│   │   └── woocommerce.css     (WooCommerce layout and styling bridge)
│   └── js/
│       ├── main.js             (Cart drawer, mobile drawer, toasts, quick-view, search, lightbox)
│       ├── home.js             (Category filters, pricing switcher, accordion, counters, wishlist)
│       ├── product.js          (Gallery thumbnails, license toggle, scrollspy, sticky buy bar)
│       ├── checkout.js         (Step validation, card formatting, coupon logic, order submission)
│       └── account.js          (Tab switching, license key copy, invoice PDF simulation)
├── inc/
│   ├── setup.php               (Theme supports, image sizes, nav menus)
│   ├── assets.php              (Script & stylesheet enqueues, resource hints, localized data)
│   ├── custom-post-types.php   (Product CPT, product_cat taxonomy, custom meta boxes)
│   ├── customizer.php          (Theme options panel, color controls, section settings)
│   ├── widgets.php             (Sidebar and 5 footer widget areas)
│   ├── template-tags.php       (Posted on, author, rating stars, price badges, breadcrumbs)
│   ├── template-functions.php  (Body classes, pingback, Schema.org JSON-LD generator)
│   ├── ajax-handlers.php       (Quick-view AJAX, newsletter subscription AJAX)
│   ├── woocommerce-bridge.php  (Cart fragments, template wrappers, WooCommerce support)
│   └── sample-data.php         (Turnkey default data for products, services, FAQs, reviews)
├── template-parts/
│   ├── header/                 (Announcement bar, navigation, mobile drawer, cart drawer)
│   ├── product/                (Card, hero, tabbar, overview, specs, changelog, reviews, FAQ, rail)
│   ├── account/                (Sidebar, tab panels)
│   ├── checkout/               (Multi-step form, order summary)
│   ├── content/                (Standard post, single post, page, no-results)
│   └── [sections].php          (Hero, marquee, categories, services, process, why-us, pricing, etc.)
├── front-page.php              (Homepage template)
├── single-product.php          (Single digital product template)
├── page-checkout.php           (Checkout template)
├── page-my-account.php         (Account dashboard template)
├── archive-product.php         (Product catalog archive template)
├── index.php, single.php, single-product.php, archive-product.php, page.php, archive.php, search.php, 404.php, comments.php
├── style.css                   (Theme metadata and header)
├── screenshot.png              (1200x900 theme preview)
└── readme.txt                  (WordPress repository standard documentation)
```

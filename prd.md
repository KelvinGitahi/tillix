# Viva Trends Salon POS — Product Requirements Document

> **Version:** 1.0 — Draft  
> **Date:** 12 March 2026  
> **Client:** Viva Trends Salon & Spa, Nairobi  
> **Author:** [Developer]

---

## 1. Executive Summary

Viva Trends Salon & Spa needs a bespoke, lightweight Point-of-Sale system to replace their current solution (ILO Value), which suffers from **complexity and poor intuitiveness**. The new POS will handle daily sales transactions, client records, staff attribution, inventory tracking, expense logging, and reporting — all through a clean, fast interface that stylists can operate with minimal training.

The system will run **locally on a desktop** at the salon as a Progressive Web App (PWA) launched via Chrome, backed by a bundled PHP server and SQLite database. It will periodically sync data to a remote VPS so the owner can access reports and oversee operations remotely.

---

## 2. Business Context

| Detail              | Value                                                             |
| ------------------- | ----------------------------------------------------------------- |
| **Business**        | Viva Trends Salon & Spa                                           |
| **Location**        | 3rd Floor, Standard Building, Kenyatta Avenue, Nairobi CBD        |
| **Phone**           | +254 704 761 390                                                  |
| **Email**           | vivatrendskenya@gmail.com                                         |
| **Staff count**     | ~10 stylists (growing)                                            |
| **Branches**        | 1 (single location)                                               |
| **Affiliated with** | Viva Trends College School of Cosmetology Hair and Beauty Therapy |
| **Current POS**     | ILO Value (pain point: complexity, poor UX)                       |

### Services Offered

- Hair services (braids, cornrows, stitchlines, weaving, plaiting, etc.)
- Makeup application
- Nail services (manicure, pedicure)
- Spa treatments
- Ear piercing
- Retail product sales (shampoos, conditioners, etc.)
- Drinks/refreshments (sold at the salon)

---

## 3. Goals & Design Principles

### 3.1 Primary Goals

1. **Speed** — Complete a sale in ≤ 3 taps/clicks from service selection to payment confirmation.
2. **Simplicity** — Any stylist should be able to use the POS within 5 minutes of introduction, zero training manual needed.
3. **Reliability** — Works offline-first; no transaction lost due to connectivity issues.
4. **Visibility** — The owner gets a clear daily pulse (sales, top services, staff performance) without digging through menus.

### 3.2 Design Principles

| Principle             | What it means in practice                                                                                                 |
| --------------------- | ------------------------------------------------------------------------------------------------------------------------- |
| **Dead simple**       | Flat navigation, minimal screens, large touch-friendly targets                                                            |
| **Bespoke & branded** | Viva Trends' identity (black, white, gold, with accents of purple/pink/warm tones) baked into the UI — not a generic skin |
| **Modular**           | Features are self-contained; future modules (loyalty, online booking, college) plug in without rewriting core             |
| **Local-first**       | Data lives on the salon machine; syncs to VPS periodically for remote access & backup                                     |
| **Lightweight**       | Vanilla PHP + JS + Bootstrap; no heavy frameworks, fast cold-start                                                        |

---

## 4. Architecture Overview

### 4.1 Stack

| Layer             | Technology                                                          | Rationale                                                        |
| ----------------- | ------------------------------------------------------------------- | ---------------------------------------------------------------- |
| **Frontend**      | HTML, vanilla JS, Bootstrap 5                                       | Lightweight, fast, developer-proficient                          |
| **Backend / API** | Vanilla PHP (8.x)                                                   | Simple routing, no framework overhead                            |
| **Database**      | SQLite                                                              | Zero-config, file-based, ideal for single-machine deployment     |
| **Deployment**    | Bundled PHP portable + the app folder                               | Single-folder install on the salon desktop                       |
| **Launch**        | Chrome PWA (manifest + service worker)                              | Native-app feel, taskbar icon, full-screen, fast load from cache |
| **Remote sync**   | Scheduled PHP cron/task → pushes DB snapshots or change-logs to VPS | Owner can view reports from any device                           |
| **VPS**           | PHP + MySQL/MariaDB (mirror)                                        | Hosts the remote dashboard & receives synced data                |

### 4.2 How It Runs Locally

```
[Desktop Shortcut / Chrome PWA]
        ↓
[Chrome → localhost:8080]
        ↓
[PHP Built-in Server (or bundled Caddy/Nginx)]
        ↓
[SQLite DB file — salon_pos.db]
```

- A `.bat` launcher starts the PHP server and opens Chrome in app mode (`--app=http://localhost:8080`).
- Service worker caches static assets (CSS, JS, icons) for instant UI load.
- SQLite DB lives in a `/data` folder alongside the app.

### 4.3 Remote Sync Architecture

```
[Local SQLite] → (periodic sync via HTTP POST) → [VPS API] → [Remote MySQL]
                                                       ↓
                                              [Owner Dashboard]
```

- Sync runs every N minutes (configurable, e.g., 15 min) when online.
- Change-log based: only new/updated records are pushed, not the full DB.
- VPS exposes a read-only dashboard for the owner (reports, client list, sales history).
- Conflict resolution: local is the source of truth; VPS is a read replica.

> [!IMPORTANT]
> The VPS dashboard is a **Phase 2** deliverable. Phase 1 focuses entirely on the local POS app running at the salon.

---

## 5. User Roles & Access

| Role                       | Access                                                                          | Login          |
| -------------------------- | ------------------------------------------------------------------------------- | -------------- |
| **Owner / Admin**          | Full access: settings, reports, staff management, all transactions, sync config | PIN + password |
| **Cashier / Receptionist** | POS (create orders, take payments), view own transactions, basic client lookup  | PIN            |
| **Stylist**                | View assigned orders, mark services as complete (if needed)                     | PIN            |

- Each user gets a **short numeric PIN** (4–6 digits) for fast login — no usernames/passwords for daily use.
- Owner has a secondary password-protected admin panel for settings, staff CRUD, and reports.
- Session lock after inactivity (configurable timeout) — returns to PIN screen.

---

## 6. Feature Specification

### 6.1 Point of Sale (Core)

This is the **primary screen** — what opens after login.

#### Service/Product Grid

- Grid of service/product cards organized by **category tabs** (e.g., Hair, Beauty/Makeup, Nails, Spa, Drinks, Products).
- Each card shows: **service name**, **price (KSh)**, and optionally a small icon/emoji (no photos required — keeps it clean and fast).
- Search bar at the top for quick filtering.
- Tap a card → item added to the **active order** (left panel or bottom drawer).

#### Active Order Panel

- Shows line items: service name, assigned stylist, quantity, unit price, line total.
- Each line item has: quantity adjuster (+/–), remove button, stylist selector (dropdown of active staff).
- **Stylist assignment is per line item** — because one client may get hair from stylist A and nails from stylist B.
- Subtotal, optional discount (% or fixed KSh), and **Grand Total** displayed clearly.
- "Add Note" option per line item or per order (e.g., "client wants highlights on front only").

#### Checkout Flow

1. Tap **Checkout** → Payment modal opens.
2. Select payment method: **M-Pesa**, **Cash**, **Card**.
3. For **split payments** (e.g., part M-Pesa, part Cash): allow entering amounts per method.
4. Optional: attach/select a **client** from the client list (or quick-add a new one — just name + phone).
5. Optional: add a **tip** (flat amount, attributed to a stylist).
6. Tap **Complete Sale** → receipt generated (printable or share via WhatsApp if desired later).
7. Order saved with timestamp, payment method(s), stylist(s), client (if any), and all line items.

#### Quick Actions

- **Park Order** — save an in-progress order to resume later (e.g., client steps out, or stylist swap).
- **Void / Cancel** — cancel an unpaid order with a reason (requires admin PIN for completed/paid orders).
- **Reprint Receipt** — from order history.

### 6.2 Order History

- Searchable, filterable list of past orders.
- Filters: date range, stylist, client, payment method, status (completed, voided, parked).
- Each order expandable to show full details (line items, payment breakdown, notes).
- Ability to **refund** a completed order (full or partial) — requires admin PIN.

### 6.3 Client Management (CRM)

#### Client List

- Searchable list: name, phone, email, total visits, last visit date, total spend.
- Tap a client → **Client Profile** view.

#### Client Profile

- **Info:** Name, phone number, email address, date added.
- **Service History:** Chronological list of all orders linked to this client, with services rendered, stylist, date, and amount.
- **Notes:** Free-text notes field (e.g., "prefers warm tones", "allergic to X product", "Birthday: 15 June").
- **Quick Stats:** Total visits, total spend, average spend per visit, favorite service.

#### Adding a Client

- Can be done from the CRM section or **inline during checkout** (quick-add: name + phone, auto-saved).
- Duplicate detection on phone number.

### 6.4 Staff Management

- CRUD for staff: name, phone, role (admin/cashier/stylist), PIN, active/inactive status.
- View **per-stylist performance** (see Reporting).
- Only accessible to Admin role.

### 6.5 Services & Products Management

#### Services

- CRUD: name, category, price, active/inactive toggle.
- Categories are customizable (admin can add/rename/reorder categories).
- Bulk price update option (e.g., increase all Hair services by 10%).

#### Products (Retail Inventory)

- CRUD: name, category, purchase price (cost), selling price, current stock quantity.
- Stock adjustment: manual add/subtract with reason (purchase, breakage, used in-salon, sold).
- Low-stock alert threshold (configurable per product).
- Product sales are captured through the POS (same flow as services — they appear in the product grid/tab).

### 6.6 Expense Tracking

- Log expenses: date, category (rent, utilities, supplies, salaries, consumables, other), description, amount, payment method.
- Expense categories are customizable.
- Monthly expense summary view.
- Feeding into the Profit & Loss report.

### 6.7 Reporting & Analytics Dashboard

> [!NOTE]
> Reports are accessible to Admin only. The dashboard is the **landing page after admin login**.

#### Dashboard (At-a-Glance)

- **Today's Sales** — total revenue, number of orders.
- **This Week / This Month** toggle.
- **Top Services** — ranked list of services by revenue or count.
- **Revenue Trend** — simple line/bar chart (daily for the past 7–30 days).
- **Quick Actions** — shortcuts to New Order, Add Expense, View Reports.

#### Available Reports

| Report                  | Description                                                    |
| ----------------------- | -------------------------------------------------------------- |
| **Sales Summary**       | Total revenue by day/week/month, broken down by payment method |
| **Service Popularity**  | Ranking of services by frequency and revenue                   |
| **Stylist Performance** | Revenue and order count per stylist over a period              |
| **Client Report**       | New vs. returning clients, top spenders, visit frequency       |
| **Expense Summary**     | Categorized expenses over a period                             |
| **Profit & Loss**       | Revenue minus expenses for a period                            |
| **Inventory Report**    | Current stock levels, stock movement log, low-stock alerts     |

- All reports support **date range selection** and **export to CSV / print**.

### 6.8 Settings

- **Business Info:** Salon name, address, phone, logo (for receipts).
- **Receipt Template:** Customizable header/footer text.
- **Tax:** Enable/disable, rate (VAT in Kenya is 16% — configurable).
- **Sync Settings:** VPS URL, sync frequency, last sync status (Phase 2).
- **Backup:** Manual SQLite DB download/export.
- **PIN Policy:** Minimum length, lock timeout.

---

## 7. UI/UX Guidelines

### 7.1 Brand Identity

| Element                | Specification                                                                                                              |
| ---------------------- | -------------------------------------------------------------------------------------------------------------------------- |
| **Primary background** | Rich black (#0D0D0D or #1A1A1A)                                                                                            |
| **Card / surface**     | Dark charcoal (#2A2A2A) with subtle elevation                                                                              |
| **Primary accent**     | Gold (#D4A843 or #C9A84C) — used for CTAs, highlights, active states                                                       |
| **Secondary accents**  | Warm pink (#E74C8B), deep purple (#7B2D8E), burnt orange (#D4652A) — used sparingly for category badges, status indicators |
| **Text**               | White (#FFFFFF) primary, light grey (#B0B0B0) secondary                                                                    |
| **Success**            | Emerald green (#2ECC71)                                                                                                    |
| **Danger/Void**        | Warm red (#E74C3C)                                                                                                         |
| **Typography**         | Google Fonts — **Outfit** (headings), **Inter** (body)                                                                     |

### 7.2 Layout Philosophy

- **Single-page feel** — the POS screen, order history, client list, reports are all one click/tap away via a persistent **bottom navigation bar** (mobile-style) or **slim sidebar** (desktop).
- No deep nesting — maximum **2 levels** of navigation depth.
- Large, legible text — minimum 16px for body, 20px+ for prices and totals.
- High contrast — passes WCAG AA on dark backgrounds.
- Smooth micro-animations on interactions (card press, modal slide-in, number count-up on dashboard).

### 7.3 Key Screens (Wireframe Descriptions)

1. **PIN Login Screen** — centered PIN pad on a black background with Viva Trends logo + gold accent.
2. **POS Screen** — split layout: left 40% = active order panel, right 60% = service grid with category tabs on top. Checkout CTA fixed at bottom of order panel.
3. **Checkout Modal** — overlay with payment method buttons (M-Pesa / Cash / Card), amount input, client selector, tip input, and a large "Complete Sale" button.
4. **Order History** — clean table/list with filters at top, expandable rows.
5. **Client List** — card-based list with search, tap-to-expand profile.
6. **Dashboard** — metric cards at top (gold numbers on dark cards), chart below, quick actions panel.
7. **Settings** — grouped form sections, clean toggles and inputs.

---

## 8. Data Model (Simplified)

```
users (id, name, phone, pin_hash, role, is_active, created_at)
clients (id, name, phone, email, notes, created_at)
categories (id, name, type[service|product], sort_order, is_active)
services (id, category_id, name, price, is_active)
products (id, category_id, name, cost_price, sell_price, stock_qty, low_stock_threshold, is_active)
orders (id, client_id, user_id, subtotal, discount_type, discount_value, total, tip_amount, tip_stylist_id, status[completed|parked|voided], notes, created_at)
order_items (id, order_id, item_type[service|product], item_id, stylist_id, qty, unit_price, line_total, notes)
payments (id, order_id, method[mpesa|cash|card], amount, reference, created_at)
expenses (id, category, description, amount, payment_method, date, created_at)
stock_movements (id, product_id, type[purchase|sale|adjustment|used], qty, reason, created_at)
settings (key, value)
sync_log (id, direction, status, records_synced, synced_at)
```

---

## 9. Phasing & Roadmap

### Phase 1 — Core POS (MVP)

> **Target:** Fully functional local POS replacing ILO Value.

| Module                  | Scope                                                                        |
| ----------------------- | ---------------------------------------------------------------------------- |
| POS & Checkout          | Service/product grid, order creation, payment (M-Pesa/Cash/Card), receipts   |
| Order History           | View, search, filter past orders                                             |
| Client Management       | Add/edit/view clients, link to orders, service history, notes                |
| Staff Management        | CRUD staff, PIN-based login                                                  |
| Service & Product Setup | CRUD services/categories, basic product catalog                              |
| Expense Tracking        | Log and categorize expenses                                                  |
| Reports                 | Sales summary, stylist performance, service popularity, expense summary, P&L |
| Settings                | Business info, receipt config, backup                                        |
| PWA Launcher            | `.bat` startup, Chrome app mode, service worker caching                      |

### Phase 2 — Remote Sync & Owner Dashboard

- Change-log sync to VPS.
- Read-only remote dashboard for owner (reports, client data).
- Automated daily DB backup to VPS.

### Phase 3 — Enhancements

- ✅ Appointment/booking management.
- ✅ Inventory reorder alerts and supplier tracking.
- SMS/WhatsApp receipt delivery.
- Loyalty/rewards program.
- Multi-branch support.

### Phase 4 — College Module

- Student enrollment and records.
- Course/class scheduling.
- Fee collection and tracking.
- Certification issuance.

---

## 10. Non-Functional Requirements

| Requirement            | Target                                                                                                                                                  |
| ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Cold start**         | App loads in < 2 seconds after PHP server starts                                                                                                        |
| **Transaction speed**  | PIN login → sale complete in < 30 seconds (for a single-service order)                                                                                  |
| **Offline resilience** | All POS functions work with zero internet; sync is opportunistic                                                                                        |
| **Data safety**        | SQLite DB backed up daily (local + VPS in Phase 2); manual export available anytime                                                                     |
| **Concurrent users**   | Single active POS terminal (V1); multi-terminal support can be added                                                                                    |
| **Browser support**    | Chrome 90+ (primary); Edge Chromium (secondary)                                                                                                         |
| **Security**           | Hashed PINs (bcrypt), admin-only access to sensitive operations, session timeout, and duplicate-PIN login is refused to prevent mistaken authentication |

---

## 11. Constraints & Assumptions

- **Single terminal for V1:** One POS station. Multi-terminal (where SQLite becomes a bottleneck) would require migration to MySQL/MariaDB locally — deferred.
- **No online payment integration:** M-Pesa STK push (Daraja API) is out of scope for Phase 1. The system simply records that payment was made via M-Pesa.
- **No tax auto-filing:** Tax/VAT can be tracked but filing integration (e.g., KRA iTax) is not in scope.
- **No hardware integration:** Barcode scanners, receipt printers, or card terminals are not integrated in V1. Receipts are screen-displayed and browser-printed.
- **Internet dependency:** Only for sync (Phase 2). The POS is fully functional offline.

---

## 12. Success Metrics

| Metric                          | Target                                                                |
| ------------------------------- | --------------------------------------------------------------------- |
| **Adoption**                    | Staff consistently using the POS within 1 week of deployment          |
| **Transaction completion rate** | 95%+ of sales captured through the POS (vs. manual tracking)          |
| **Time-to-sale**                | Reduced from ~60s (ILO Value, estimated) to < 30s                     |
| **Owner satisfaction**          | Owner can check daily sales remotely within 2 taps (Phase 2)          |
| **Data completeness**           | 80%+ of transactions linked to a client record within the first month |

---

## 13. Open Questions

| #   | Question                                                                                                    | Status                  |
| --- | ----------------------------------------------------------------------------------------------------------- | ----------------------- |
| 1   | Does the salon currently have a receipt printer, or are receipts purely digital?                            | **Open**                |
| 2   | Should the product catalog include specific hair products they stock, or will they enter these themselves?  | **Open**                |
| 3   | How are stylist commissions handled — flat salary, commission per service, or hybrid? (Affects reporting.)  | **Open**                |
| 4   | Is there a need to track which products/consumables were used per service (e.g., "used 50ml of X relaxer")? | **Open**                |
| 5   | What is the desired sync frequency to VPS — real-time, every 15 min, hourly, daily?                         | **Deferred to Phase 2** |

---

_This PRD is a living document. It will be iterated upon based on client feedback before development begins._

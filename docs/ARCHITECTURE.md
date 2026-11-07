# SmartBite — System Architecture

This document reflects the **actual current state** of the codebase (verified by reading the real files, routes, and packages — not a design spec).

## 3 Tiers + 1 Microservice

| Tier | Component | Technology |
|---|---|---|
| Presentation | Manager web dashboard (Blade views) | Laravel Blade + Chart.js |
| Presentation | Waiter & Kitchen Staff mobile app | Flutter (Android only) |
| Application (Logic) | `smartbite_backend` — controllers, models, one service, middleware, REST API | Laravel 12 (PHP 8.2) |
| Data | Shared relational database | Supabase (PostgreSQL, `pgsql` driver) |
| Prediction Microservice | `smartbite_prediction` — demand forecasting | Python, FastAPI, XGBoost |

## High-Level Flow

```
[Flutter App: Waiter/Kitchen]  --HTTP REST (JSON, Sanctum token)-->  [Laravel Backend]
[Manager Browser]              --HTTPS (Blade pages, session auth)-->  [Laravel Backend]
[Laravel Backend]              --SQL (Eloquent ORM, pgsql driver)--->  [Supabase PostgreSQL]
[Laravel Backend]              --HTTP POST /predict (JSON)---------->  [FastAPI + XGBoost]
[Kitchen Staff's Flutter App]  --ESC/POS over Bluetooth------------->  [Kitchen Thermal Printer]
[Laravel Backend]              --SMTP-------------------------------->  [Customer Email (HTML receipt)]
```

**Key point:** Flutter never talks to Supabase or FastAPI directly. All data goes through the Laravel backend, which is the single application tier — this keeps business rules (stock formula, order totals, payment validation, role checks) in one place.

**Two things worth flagging honestly, since they differ from what a design spec might assume:**
- The kitchen printer path is **Bluetooth only** — no Wi-Fi/network printer option exists in code. Only the Kitchen Staff's device pairs with the physical printer; the Waiter's device never touches it directly (it queues a print job through the backend instead).
- The customer email receipt is **not a PDF attachment** — it's a styled HTML email body (redesigned this session to look like a real receipt, e.g. a Stripe-style layout). `barryvdh/laravel-dompdf` is still installed and still powers the separate `GET /orders/{id}/receipt/pdf` download route, but the Flutter app never calls that route.

---

## smartbite_backend (Laravel)

Laravel serves two roles at once:
1. Full MVC web app for the **Manager** (Controllers → Blade views, session auth).
2. REST API for the **Flutter app** (Controllers → JSON responses, Sanctum token auth).

### Routes

- **`routes/web.php`** — Manager web routes (login, dashboard, menu/category/modifier/ingredient/staff management, analytics, prediction). Protected by `auth` (session) + `no-cache` middleware.
- **`routes/api.php`** — REST API for Flutter (login, menu, orders, payments, stock, waste, print jobs). Protected by `auth:sanctum` + `user-status` + `role` middleware.

Some controllers are genuinely **shared** between both files (e.g. `MenuItemController` has both Blade methods and one `apiIndex()`/`toggleAvailability()` pair). Most, however, are **not** shared — several resources have a web-only controller and a completely separate API-only controller for the same underlying table, because the Manager's and the mobile app's needs on that table turned out to be different operations, not just different response formats:

| Resource | Manager (web) | Waiter/Kitchen (API) |
|---|---|---|
| Ingredients | `IngredientController` — CRUD master data (name, unit, minimum threshold) | `StockController` — daily transactional logging (Opening/Restock/Closing) into `StockHistoryLog` |
| Waste | *(view only, embedded in `SalesAnalyticsController`)* | `WasteController` — Kitchen submits a waste entry |
| Orders | *(view only, embedded in `SalesAnalyticsController`)* | `OrderController` — Waiter creates/edits/lists orders |
| Modifiers | `ModifierController` — full CRUD | *(none — modifiers ride along inside `MenuItemController::apiIndex()`'s JSON, not a separate endpoint)* |

Auth is the other deliberate split: session auth (web guard, cookies) and Sanctum token auth are different security mechanisms, not just different response formats, so they're two separate controller classes rather than one branched by response type — matching how Laravel's own official starter kits (Breeze, Fortify) scaffold auth.

### Middleware — role-based access control on every request

| Middleware | Purpose |
|---|---|
| `auth` (Laravel built-in) | Blocks unauthenticated access to Manager web pages (session-based). |
| `auth:sanctum` (Laravel Sanctum) | Validates the API token the Flutter app sends in the `Authorization: Bearer` header. |
| `role:Manager` / `role:Waiter` / `role:KitchenStaff` (custom — `RoleMiddleware`) | Reads `User_Role` from the authenticated user and rejects the request if it doesn't match the route (a Waiter token can never call Kitchen Staff endpoints and vice versa). |
| `user-status` (custom — `CheckUserStatus`) | Rejects any authenticated API request from a `Resigned` staff member — applied to the whole `auth:sanctum` group in one place, so every route is covered without repeating it per-route. Paired with `StaffAccountController::update()`, which revokes all of that user's tokens the moment their status is set to Resigned. |
| `no-cache` (custom — `NoCacheHeaders`) | Marks Manager web pages non-cacheable, so the browser's back button can't show a stale authenticated page after logout. |

### Controllers — `app/Http/Controllers/` (18, flat, one per resource)

| Controller | Used by | Responsibility |
|---|---|---|
| `AuthController` | Manager (web) | `login()`/`logout()` — session-based, redirects to/from the Manager homepage |
| `ApiAuthController` | Waiter/Kitchen (API) | `login()`/`logout()` — issues/revokes a Sanctum token, returns JSON with `token` + `role` |
| `DashboardController` | Manager | Homepage stats: today's sales/transaction count, low-stock ingredient count, active staff count, open order count |
| `StaffAccountController` | Manager | CRUD staff accounts; sets `User_Status`, revokes tokens on resignation |
| `CategoryController` | Manager | CRUD categories, branched by a `type=menu\|inventory` query param onto `Category.CategoryType` |
| `MenuItemController` | Manager · Waiter · Kitchen | Manager: full CRUD (web); Waiter: `apiIndex()` returns the whole menu with category + modifiers embedded per item; Kitchen: `toggleAvailability()` |
| `ModifierController` | Manager only | Full CRUD (web) — **no API route at all**; the mobile app gets modifiers embedded inside `MenuItemController::apiIndex()`'s response instead of a separate call |
| `IngredientController` | Manager only | CRUD ingredients (name, unit, minimum threshold) — web only, no API route |
| `StockController` | Kitchen (API) | `index()` (ingredient list + today's opening/restock/waste), `saveOpening()`, `logRestock()`, `saveClosing()` — computes and returns per-ingredient consumption, clamped at 0 |
| `WasteController` | Kitchen (API) | `store()` — logs a wasted-ingredient entry. That's its only method; the Manager's waste view isn't here, it's computed directly inside `SalesAnalyticsController` |
| `QrPaymentController` | Manager · Waiter | Manager: `show()`/`store()` upload the QR image (web); Waiter: `apiShow()` returns the current QR image URL — **routed but currently unused**, the Flutter QR Pay screen shows a static icon placeholder, not this fetched image |
| `OrderController` | Waiter (API) | `index()` (current business-day orders, 2am cutoff), `show()`, `store()`, `addItem()`, `updateItem()`, `removeItem()` — auto-closes an order if the last item is removed; blocks all mutation once any payment exists, not just once fully paid |
| `PaymentController` | Waiter (API) | `show()`, `index()`, `store()` — full/split payment, cash validation + change. `store()` runs inside a `DB::transaction()` with the order row locked (`lockForUpdate()`), so two concurrent payment requests for the same order can't both succeed |
| `ReceiptController` | Waiter (API) | `show()` (JSON), `pdf()` (DomPDF download, unused by the app), `email()` (sends the HTML receipt via SMTP, wrapped in try/catch so an SMTP failure returns a clean error instead of a 500) |
| `PrintJobController` | Waiter · Kitchen (API) | Waiter: `store()` queues a print job; Kitchen: `pending()`/`markPrinted()` — the polling-queue backing the Bluetooth printer feature |
| `DemandPredictionController` | Manager | `index()`/`generate()` — calls `PredictionService`, multiplies the returned daily rate by 1 or 7 days, computes recommended purchase amount |
| `SalesAnalyticsController` | Manager | One `index()` method computes everything for the Analytics dashboard in a single page load: sales summary chart data, top-selling items, sales-by-payment-method breakdown, daily, weekly or monthly waste logs with per-ingredient totals for weeks and months, dine-in/takeaway order trend counts, and the full order history (with embedded payment + item detail for drill-down) — **not** separate tabs/AJAX calls to different controllers |

Plus:
- `Controller.php` — Laravel's default empty base class.
- `Concerns/OwnsOrder.php` — a trait shared by `OrderController`, `PaymentController`, `ReceiptController`, and `PrintJobController::store()`. Its one method scopes every order lookup to `Order_ID` **and** `Waiter_User_ID = Auth::id()`, so a Waiter can never view or act on another Waiter's order by guessing an ID.

### Models — `app/Models/` (18, one per data-dictionary table)

`Category`, `DemandPrediction`, `Ingredient`, `KitchenStaff`, `Manager`, `MenuItem`, `MenuItemModifier` (pivot), `Modifier`, `Order`, `OrderItem`, `OrderItemModifier`, `Payment`, `PrintJob`, `QrPayment`, `StockHistoryLog`, `User`, `Waiter`, `WasteLog`.

Every table uses a short string primary key (not auto-incrementing integers) — `$incrementing = false`, `$keyType = 'string'`, `$timestamps = false` — and IDs are generated by `SequentialId` (below), not UUIDs.

### Services — `app/Services/` (1, not several)

There's exactly one service class: `PredictionService`. It gathers historical consumption (`StockHistoryLog` + `WasteLog`), checks whether there's enough history (≥7 distinct days with a Closing entry) to trust the ML model over a simple 7-day rolling average, calls the FastAPI `/predict` endpoint over HTTP when there is, and returns a daily consumption rate either way.

Payment logic, receipt building, and stock-consumption math are **not** extracted into their own service classes — they live directly inside `PaymentController`, `ReceiptController`, and `StockController` respectively. That's a real design choice worth naming rather than assuming a `PaymentService`/`ReceiptService`/`StockCalculationService` exists.

### Support — `app/Support/SequentialId.php`

The ID-generation helper used by every controller (`SequentialId::next('order_id_seq', 'ORD', 5)` → `"ORD00042"`). Wraps a parameterized `SELECT nextval(?)` against a real Postgres sequence, so ID generation is atomic under concurrency — this replaced an earlier "SELECT MAX+1" pattern that had a proven race condition under real concurrent requests.

### Mail — `app/Mail/ReceiptMail.php`

A `Mailable` that renders `resources/views/emails/receipt.blade.php` — a styled HTML receipt (logo-free header, big "Total Paid" figure that reflects the specific transaction's amount for split payments, itemized breakdown, payment method + date). No PDF attachment.

### Views — `resources/views/` (Blade, Manager only, 22 files)

No shared layout file — each Blade file contains its full HTML independently. That's a deliberate choice for this project; the tradeoff is that anything common (like a navbar) has to be edited in every file if it changes.

```
resources/views/
├── Auth/ManagerLogin.blade.php
├── Homepage/ManagerHomepage.blade.php
├── Inventory/{AddIngredient,EditIngredient,ListIngredient}.blade.php
├── Menu/{AddMenuItem,EditMenuItem,ListMenuItem,ViewMenuItem,AddModifier,EditModifier,ListModifier}.blade.php
├── Category/{AddCategory,EditCategory,ListCategory}.blade.php
├── Prediction/DemandPrediction.blade.php
├── Staff/{AddStaffAccount,EditStaffAccount,ListStaffAccount}.blade.php
├── QrCode/QrCode.blade.php
├── Analytics/AnalyticsDashboard.blade.php
├── emails/receipt.blade.php          (the HTML customer receipt email)
└── receipts/order.blade.php          (the separate, unused-by-the-app PDF download view)
```

### Backend packages (`composer.json`)

| Package | Purpose |
|---|---|
| `laravel/framework` ^12 | Core framework (MVC, Eloquent, routing) |
| `laravel/sanctum` ^4.3 | API token authentication for the Flutter app |
| `barryvdh/laravel-dompdf` ^3.1 | Powers the standalone PDF-download receipt route (not the email) |
| `laravel/tinker` | REPL, used throughout this project for live DB verification during development |
| Postgres driver (`pdo_pgsql`) | Connects Eloquent to Supabase (`DB_CONNECTION=pgsql`) |
| Chart.js (via CDN in `AnalyticsDashboard.blade.php`) | Analytics charts on the Manager dashboard |

---

## smartbite_frontend (Flutter)

One Flutter app, two role experiences. After login, the API returns `User_Role`, and the app routes to either the Waiter or Kitchen Staff home. **State management is plain `StatefulWidget` + `setState`** — there's no `provider` package or equivalent in this app. There's also **no `lib/models/` directory** — API responses are passed around as `Map<String, dynamic>` directly rather than typed model classes (a set of dead model classes that mirrored the backend were found unused and deleted during an earlier refactor).

### Where the API connection lives

`lib/config/api.dart` is the single place the app talks to Laravel. It holds `ApiConfig` (base URL — `http://127.0.0.1:8123/api` for the dev server, matching `routes/api.php`'s prefix) and `ApiClient` (wraps the `http` package: attaches the Sanctum bearer token to every request, sends/receives JSON). Every service class below goes through `ApiClient` — no screen ever makes a raw HTTP call.

> Development note: `localhost`/`127.0.0.1` in `ApiConfig` will not reach the Laravel dev server from a physical Android device — it needs the dev machine's actual local network IP, with the phone on the same Wi-Fi.

### Structure and class list (29 Dart files)

```
lib/
├── main.dart                          MaterialApp + theme, home: LoginScreen
│
├── config/
│   └── api.dart                       ApiConfig, ApiClient
│
├── theme/
│   └── app_colors.dart                AppColors
│
├── utils/
│   ├── order_status.dart              orderStatusColor()
│   └── ticket_format.dart             formatPrintedAt()
│
├── services/                          each calls ApiClient → routes/api.php
│   ├── auth_service.dart              AuthService       (login, logout, token/role storage)
│   ├── order_service.dart             OrderService       (orders, items, payments, receipts, print jobs)
│   ├── kitchen_service.dart           KitchenService     (menu availability, stock, waste, print-job polling reads)
│   └── printer_service.dart           PrinterService     (Bluetooth pairing + ESC/POS formatting/send)
│
├── screens/
│   ├── Auth/
│   │   └── login.dart                 LoginScreen        (shared — redirects by role after login)
│   │
│   ├── Homepage/
│   │   ├── w_homepage.dart            HomeScreen         (Waiter home)
│   │   ├── ks_homepage.dart           KitchenHomeScreen  (Kitchen home + the print-job polling timer)
│   │   └── ks_printer_setup.dart      PrinterSetupScreen (pair/connect the Bluetooth printer)
│   │
│   ├── Menu/
│   │   └── ks_menu.dart               MenuAvailabilityScreen (Kitchen: view + toggle availability)
│   │
│   ├── Ingredient/
│   │   ├── ks_ingredient_stock_main.dart  IngredientStockHubScreen
│   │   ├── ks_opening_stock.dart          OpeningStockScreen
│   │   ├── ks_log_restock.dart            LogRestockScreen
│   │   ├── ks_closing_stock.dart          ClosingStockScreen
│   │   └── ks_log_waste.dart              LogWasteScreen
│   │
│   ├── Order/
│   │   ├── w_order_setup.dart         (order type + table number)
│   │   ├── w_menu.dart                MenuScreen         (browse menu, add to cart)
│   │   ├── w_cart.dart                CartScreen         (review + submit → prints New Order ticket)
│   │   ├── w_order_list.dart          OrderListScreen    (Open/Paid tabs, current business day only)
│   │   └── w_order_details.dart       OrderDetailScreen  (add/edit/remove items, reprint, SAVE CHANGES)
│   │
│   └── Payment/
│       ├── w_payment.dart                    PaymentScreen (total due, split toggle, cash/QR selection)
│       ├── w_payment_confirmation.dart       PaymentConfirmationScreen (cash change / QR)
│       └── w_receipt.dart                    ReceiptScreen (view + email the receipt)
│
└── widgets/
    ├── item_edit_sheet.dart           showItemEditSheet(), calculateUnitPrice()  (shared qty/modifier sheet)
    └── kitchen_ticket_dialog.dart     showKitchenTicket(), buildTicketInfo()     (in-app ticket preview)
```

### Frontend packages (`pubspec.yaml`)

| Package | Purpose |
|---|---|
| `http` | REST calls to the Laravel API |
| `print_bluetooth_thermal` | Bluetooth connection to the kitchen thermal printer |
| `esc_pos_utils_plus` | ESC/POS byte formatting for the printed ticket |
| `shared_preferences` | Persists the Sanctum token and the paired printer's MAC address |
| `permission_handler` | Requests Android 12+ runtime Bluetooth permissions |
| `cupertino_icons` | Icon set (default Flutter template dependency) |

Not present, despite being reasonable things to expect in an app like this: `provider` (no state-management package), `intl` (dates/currency are formatted with small hand-written helpers instead), `cached_network_image` (no image-loading feature is actually wired up — see the QR Pay note above).

---

## smartbite_prediction (Python — FastAPI + XGBoost)

A small, independent, stateless microservice — a sibling folder to `smartbite_backend` and `smartbite_frontend`, not nested inside either:

```
C:\Users\mohdd\SmartBite\
├── smartbite_backend\
├── smartbite_frontend\
└── smartbite_prediction\
```

It never touches Supabase directly. Laravel gathers the data, sends it over via HTTP, and stores whatever comes back.

### Structure and class list

```
smartbite_prediction/
├── main.py                    ConsumptionRecord, PredictionRequest, PredictionResponse  (Pydantic)
│                               FastAPI app instance; GET /health; POST /predict
│
├── model/
│   ├── __init__.py             (empty — makes `model` an importable package)
│   ├── export_from_db.py       Pulls historical consumption straight from Postgres into
│   │                           model/data/consumption_history.csv (for training)
│   ├── features.py             engineer_features() — day-of-week, Kelantan weekend flag (Fri/Sat),
│   │                           payday-window flag, lag-1/lag-7/rolling-7-day-average, and
│   │                           is_public_holiday/is_commercial_observance fetched LIVE from the
│   │                           Calendarific API (cached in memory per calendar year — not a CSV file)
│   ├── train_model.py          Offline script: loads/generates data, engineers features,
│   │                           trains an XGBRegressor, evaluates MAE/RMSE/MAPE, saves the model
│   ├── data/
│   │   └── consumption_history.csv   (exported training data, gitignored)
│   └── xgboost_model.pkl        Trained model artifact, loaded once at startup by main.py
│
└── requirements.txt
```

Notably **not present**: any file that hits Calendarific once and caches the result to a `.csv` on disk (that was an earlier design, removed this session in favor of a live API call with a lightweight in-process cache).

### The one prediction endpoint

`POST /predict` takes an ingredient's recent daily-consumption history and returns a predicted quantity for the day right after that history. It appends one placeholder row for that target day (so `engineer_features()` computes *that* day's own weekend/holiday/payday flags, not the last day of actual history — this was a real bug fixed this session: the model was previously being told about today's calendar context while being asked to forecast tomorrow), then runs the trained XGBoost model on it. Falls back to a plain average of the supplied history if there's not enough of it for lag features, or if the model file hasn't been trained yet.

### Prediction service dependencies (`requirements.txt`)

`fastapi`, `uvicorn`, `xgboost`, `pandas`, `numpy`, `scikit-learn`, `joblib`, `pydantic`, `psycopg2-binary` (to read from Postgres in `export_from_db.py`), `python-dotenv` (loads `CALENDARIFIC_API_KEY` from `.env`).

# SmartBite — How It Works (Plain-Language Guide)

This is the same system as `ARCHITECTURE.md`, but explained in plain words instead of technical shorthand. If a term needs unpacking, it's explained right where it's used.

## What SmartBite actually is

SmartBite is software for running a small restaurant. Three kinds of people use it:

- **The Manager** — uses a website on a computer/browser to manage the menu, staff, inventory, and see sales reports.
- **The Waiter** — uses a phone app to take orders and handle payments at the table.
- **Kitchen Staff** — uses the same phone app (a different screen) to track ingredient stock and print kitchen tickets.

On the manager website, open **Sales & Waste Analytics → Sales and Revenue**. Choose **Today**, **This week**, **This month** or a custom date range. Sales and order history default to **All Waiters**. Select a waiter and click **Choose** to review their sales or orders for the selected dates. Under **Waste Analysis**, select **Daily**, **Weekly** or **Monthly**, pick a date and click **Choose**. Weekly reports cover Monday through Sunday. Monthly reports cover the full calendar month. Both show a total per ingredient and the dated kitchen entries with each quantity and reason.

Under **Inventory**, select a date in **Daily ingredient consumption** to review the opening count, restocks, closing count, waste and resulting usage. The **Prediction** page shows forecast ingredient needs, current stock and the recommended quantity to buy.

Under the hood, there are **three separate pieces of software** that work together. Think of them like three different departments in a company — each does its own job, and they talk to each other to get things done.

## The three pieces

### 1. The "brain" — `smartbite_backend`

This is the piece that actually stores data and makes decisions. It's written in a language called **PHP**, using a toolkit (a **framework**) called **Laravel** — a framework is just a big pile of ready-made code that handles the boring, repetitive stuff (like "read data from the database," "check if someone is logged in") so you don't write it from scratch every time.

This "brain" does two jobs at once:
- It builds the actual **web pages** the Manager sees in their browser (the menu list, the staff list, the sales charts).
- It answers questions sent from the phone app — not as web pages, but as small packets of raw data (usually in a format called **JSON**, which is just text organized as `{"name": "value"}` pairs — easy for a computer program to read).

**Where everything lives:**
- Every screen the Manager sees is a **view** — an HTML file with some PHP mixed in, called a **Blade file** (`.blade.php`). Laravel's templating language is called Blade; it lets you write things like `@if (...)` and `{{ $variable }}` directly inside HTML.
- The code that decides *what data goes on each page* — fetching it, checking permissions, saving new entries — lives in files called **controllers**. One controller usually handles one "thing" in the app (an `OrderController` for orders, a `PaymentController` for payments, and so on).
- The actual shape of the data (what an "Order" looks like, what fields it has) is defined in **models** — one PHP class per database table.
- All the restaurant's actual data — every order, every ingredient, every staff account — lives in a separate database (see piece #3 below). The backend never shows raw database rows to anyone; it always goes through a controller first, so business rules (like "you can't pay more than what's owed") are enforced in one place, not scattered everywhere.

### 2. The phone app — `smartbite_frontend`

This is the Waiter/Kitchen Staff app, built with **Flutter** — a toolkit from Google for building one app that runs on both Android and iOS from a single codebase (though this project only targets Android, mainly because of the Bluetooth printer feature, which doesn't work well on iOS without extra certification).

The phone app **never talks to the database directly**. Every single thing it does — loading the menu, submitting an order, recording a payment — it does by sending a request to the "brain" (`smartbite_backend`) and waiting for an answer. This is on purpose: it means all the important business logic only has to be written once, in the backend, instead of being duplicated in two different apps that could drift out of sync.

**How a screen works:**
- Each screen (the order screen, the payment screen, the stock screen) is its own Flutter file.
- When a screen needs data, it calls a small helper class (a **service**, e.g. `OrderService`, `KitchenService`) which sends the actual network request and hands back the result.
- Every request carries a **token** — a long random string proving "this really is a logged-in Waiter/Kitchen Staff member," generated when they log in. Without a valid token, the backend refuses the request. (This mechanism is called **Sanctum**, a piece of Laravel that manages these tokens.)

### 3. The database — Supabase (PostgreSQL)

This is just where all the actual data sits — every order ever placed, every ingredient's stock history, every staff account. It's not code you write logic in; it's a structured filing system of tables (Orders, MenuItems, Payments, etc.), and the backend reads/writes to it using a Laravel feature called **Eloquent** — a translator that lets PHP code say `Order::find('ORD001')` instead of writing raw database query language by hand.

**Supabase** is just the company hosting this database for us in the cloud (using **PostgreSQL**, a well-known, free, and reliable type of database), so nobody has to run and maintain a database server themselves.

### The extra piece — `smartbite_prediction`

This is a separate, small program that does exactly one job: given an ingredient's recent daily usage, predict how much of it will be needed tomorrow. It's written in **Python** (a different language from the rest of the system, chosen because Python has the best tools for this kind of number-crunching/machine-learning work) using a small web framework called **FastAPI**, and a prediction technique called **XGBoost** — a well-established method that looks at patterns in past data (like "this ingredient always gets used more on weekends") to guess future numbers.

The backend is the only thing that ever talks to this prediction service — it gathers the ingredient's history, sends it over, gets a number back, and shows it to the Manager. The phone app and the prediction service never talk to each other directly.

## How the pieces actually talk to each other

Every arrow below means "sends a request over the network and waits for an answer":

```
Waiter/Kitchen phone app  →  Backend (brain)  →  Database (Supabase)
Manager's web browser     →  Backend (brain)  →  Database (Supabase)
Backend (brain)           →  Prediction service (when asking "how much garlic tomorrow?")
Backend (brain)           →  Kitchen's email inbox (when sending a receipt)
Kitchen Staff's phone     →  Bluetooth  →  the physical receipt printer
```

The one thing worth remembering: **the phone app and the prediction service never talk to anyone except the backend.** The backend is the single point where every rule about how the restaurant runs (how totals are calculated, who's allowed to do what, how much change to give) is enforced — so there's only ever one place to check or fix that logic, instead of it being copy-pasted in three different places and slowly drifting apart.

## A concrete example: what happens when a Waiter submits an order

1. The Waiter taps items on their phone, taps "Submit."
2. The Flutter app packages up what was ordered (as JSON — that plain-text data format from earlier) and sends it to the backend, along with the Waiter's login token.
3. The backend checks the token is valid, checks the Waiter is really allowed to do this, then works out the total price (including any modifiers, like "extra egg").
4. The backend saves the new order into the Supabase database, gives it an ID, and sends a confirmation back to the phone.
5. The phone app also tells the backend "please print this ticket" — the backend stores that as a small "print job" waiting to be picked up.
6. Meanwhile, on the Kitchen Staff's phone (the one physically connected to the printer over Bluetooth), the app checks every few seconds: "any tickets waiting to print?" When it finds one, it prints it and tells the backend "done."

That back-and-forth checking (step 6) instead of the backend directly "pushing" the ticket to the printer is a deliberate choice — the printer only understands Bluetooth from one specific phone, so the Kitchen Staff's phone has to be the one doing the actual printing; the backend just leaves a note for it to find.

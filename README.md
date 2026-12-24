# SmartBite

An integrated **restaurant POS system with demand prediction and waste analytics**. Waiters and kitchen staff use a mobile app, the manager uses a web dashboard, and a separate Python service predicts how much of each ingredient will be needed.

> Final Year Project, Bachelor of Computer Science (Software Engineering) with Honours, Universiti Malaysia Pahang Al-Sultan Abdullah (UMPSA).

## The problem

- **Manual orders:** handwritten orders cause delays, unclear or missing slips, and miscommunication between waiters and the kitchen.
- **Guesswork in the kitchen:** ingredient quantities are estimated from memory, which leads to over-preparation and food waste.
- **No sales insight:** without data, it is hard to see top-selling items or demand trends and plan the day.

## The solution

SmartBite brings ordering, payment, stock, waste and reporting into one system. Orders go straight from the waiter's phone to the kitchen printer, daily ingredient use is calculated automatically, and the manager gets recommended purchase quantities based on past usage.

## Features

**Waiter (mobile app)**
- Create dine-in or takeaway orders with quantities, modifiers and remarks, and edit them later
- Take payment by cash or QR, in full or split by item, with change calculated automatically
- View receipts and email them to customers

**Kitchen staff (mobile app)**
- Print order tickets, add-ons and corrections automatically on a Bluetooth thermal printer
- Record opening stock, restocks and closing stock, and log wasted ingredients
- Mark menu items as available or unavailable

**Manager (web dashboard)**
- Manage menu items, categories, modifiers, ingredients, staff accounts and the payment QR code
- **Sales and waste analytics:** gross sales, top-selling items, sales by payment type, dine-in and takeaway trends, order history, and daily, weekly or monthly waste
- **Demand prediction:** predicted ingredient use with recommended purchase quantities

## Demand prediction

The manager can predict ingredient use for the next operating day, or the total for the next seven.

- **Data:** daily usage is calculated as opening stock + restock − closing stock − waste.
- **Inputs:** day of the week, weekend, public holidays and recent usage.
- **Model:** XGBoost, combined with each ingredient's normal usage, 7-day average and usual usage for that weekday.
- **New ingredients:** those with less than three months of history use their 7-day average instead.
- **Result:** the prediction is compared with current stock and the minimum stock level to recommend how much to buy.

## System architecture

```
Flutter app     ──►  Laravel REST API  ──┐
                                         ├──►  Supabase (PostgreSQL)
Web dashboard   ──►  Laravel           ──┘
                        │
                        └──►  FastAPI prediction service (XGBoost)
```

## Tech stack

| Area | Technology |
|---|---|
| Mobile app | Flutter (Dart), Bluetooth thermal printing |
| Backend and web dashboard | Laravel 12 (PHP 8.2) |
| Database | Supabase (PostgreSQL) |
| Prediction service | Python, FastAPI, XGBoost |

## Repository structure

```
├── smartbite_backend/      Laravel web dashboard and REST API
├── smartbite_frontend/     Flutter app for waiters and kitchen staff
└── smartbite_prediction/   FastAPI service and XGBoost model training
```

## Author

Mohamad Fahmi bin Mohd Razali

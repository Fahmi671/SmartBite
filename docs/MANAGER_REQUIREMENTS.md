# SmartBite manager requirements

## Accounts and payment settings

- The system shall allow the manager to log in with a registered user ID and password, access the manager dashboard and log out.
- The manager shall be able to create, list and edit staff accounts, change their status and delete accounts that are no longer needed.
- The manager shall be able to upload or replace the QR Pay image shown to waiters during payment.

## Menu management

- The manager shall be able to view, add, edit and delete menu items, including their names, categories and prices, and set their availability.
- The manager shall be able to create, list and rename menu categories, and delete a category when no menu items are assigned to it.
- The manager shall be able to create, list, edit and delete modifiers, set each modifier's price adjustment and assign one or more modifiers to a menu item.

## Sales and waste analytics

- The system shall allow the manager to review sales for a selected day, week, month or custom date range. Sales reports shall include gross sales, a bar chart of top-selling items and a table of sales by payment type.
- The system shall default to all waiters for sales and order history and allow the manager to select an individual waiter.
- The system shall display a Waste Analysis module containing a Daily Waste Log table detailing the specific ingredients wasted, the amount, and the reason.
- The manager shall be able to select a date and review kitchen waste for that day, its Monday–Sunday week or its calendar month. Weekly and monthly reports shall show total waste per ingredient in its unit of measure and the dated entries with their quantities and reasons.
- The system shall show dine-in and takeaway order volumes for a selected date range. The manager shall be able to review order history for a specific date and open the digital receipt for a historical payment.

## Inventory monitoring

- The manager shall be able to manage ingredients, including their names, categories, units of measure and minimum stock thresholds.
- The manager shall be able to create, list and rename ingredient categories, and delete a category when no ingredients are assigned to it.
- The system shall display current ingredient stock and alert the manager when it falls below the ingredient's minimum threshold.
- The manager shall be able to track daily ingredient consumption calculated as opening stock + restocks − closing stock − logged waste. The system shall retain the daily consumption history for forecasting.

## Ingredient demand prediction and purchase recommendations

- The manager shall be able to request a forecast of upcoming ingredient needs. The system shall use historical ingredient consumption and the FastAPI service running the XGBoost model. When there is insufficient history for the model, the system shall use average consumption.
- The forecast shall display the predicted quantity needed and the recommended purchase quantity for each ingredient. The purchase quantity shall equal the predicted need minus current stock, with a minimum of zero.

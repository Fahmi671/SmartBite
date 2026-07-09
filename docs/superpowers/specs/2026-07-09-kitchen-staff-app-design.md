# Kitchen Staff Interface — Design

## Context

`smartbite_frontend` (Flutter, package `smartbite_waiter`) currently implements only the Waiter role, just redesigned to the SmartBite green theme with a corrected Open/Paid order-status model. This is the second of the two sub-projects flagged when that redesign was scoped: build the Kitchen Staff interface from the use case description, in the same app.

Two use cases define Kitchen Staff's scope:

- **Manage Menu Item (Kitchen Staff flow)**: view the menu list read-only (Name, Category, Availability) and toggle an item's Available/Unavailable status.
- **Manage Inventory and Waste Log (Kitchen Staff flow)**: enter each ingredient's Opening Quantity (pre-filled from yesterday's Closing), log mid-day Restock and Waste against individual ingredients at any time, and enter Closing Quantity at end of day — the system computes that day's consumption as `Opening + Restock − Closing − Waste`.

Login/role redirect comes from **Manage User Authentication**: "The system identifies the user's assigned role and redirects the user to their respective dashboard."

## Scope

**In scope:**
- Role toggle on the existing Login screen (Waiter / Kitchen Staff), routing to the correct Home.
- Kitchen Home landing screen (2 tiles: Menu Availability, Ingredient Stock).
- Menu Availability screen (view-only list + toggle, per-item confirmation).
- Ingredient Stock Hub (4 tiles: Opening Stock, Closing Stock, Log Restock, Log Waste).
- Opening Stock screen: full ingredient list, editable Opening Qty per row, bulk `SAVE OPENING STOCK`.
- Closing Stock screen: full ingredient list, editable Closing Qty per row, bulk `SAVE CLOSING STOCK` with validation (Exception E5) and computed daily consumption.
- Log Restock screen: full ingredient list, per-row quick entry, running "Restock Today" total per ingredient.
- Log Waste screen: full ingredient list, per-row quick entry (qty + reason), validation (Exception E4), running "Waste Today" total per ingredient.
- Reuses the existing `AppColors` theme — no new palette.

**Explicitly out of scope:**
- No backend/persistence — the four Ingredient Stock screens share in-memory state for the running session only (see Architecture), matching how the Waiter app already works with local dummy state (e.g., `CartScreen`, `OrderDetailScreen`). Nothing survives an app restart, and Menu Availability's dummy list is independent of it.
- No live sync to the Waiter app's Menu screen when availability is toggled — the use case's "reflects the change on the Waiter's mobile application" requires a shared backend, which doesn't exist in this prototype. The toggle updates local state and shows a confirmation SnackBar only.
- No real credential check on Login — the role toggle is a stand-in for "the system identifies the user's assigned role," same dummy-login pattern the Waiter side already uses.

## Architecture

New folder `lib/screens/kitchen/`, one file per screen (matches the existing `lib/screens/` flat-per-screen convention):

- `kitchen_home_screen.dart`
- `menu_availability_screen.dart`
- `ingredient_stock_hub_screen.dart`
- `opening_stock_screen.dart`
- `closing_stock_screen.dart`
- `log_restock_screen.dart`
- `log_waste_screen.dart`

`login_screen.dart` gains a role toggle (`SegmentedButton<String>` with `'Waiter'` / `'Kitchen Staff'`, defaulting to `'Waiter'`) above the User ID field; `_handleLogin()` branches `Navigator.pushReplacement` to `HomeScreen` or `KitchenHomeScreen` based on the selected value.

**Shared day's-activity state:** Closing Stock's validation (Exception E5: `closing` can't exceed `opening + restockToday`) and its consumption calculation both need that ingredient's Opening value and Restock total — but those are entered on the Opening Stock and Log Restock screens respectively. Four screens with fully independent local state can't satisfy this, so `IngredientStockHubScreen` owns the shared mutable data for the day: a `List<Map<String, dynamic>>` with one entry per ingredient (`name`, `unit`, `openingQty`, `closingQty`, `restockToday`, `wasteToday`), initialized once when the Hub is built (opening pre-filled from a dummy "yesterday's closing" value, the rest zeroed/blank). The Hub passes this same list — not a copy — to whichever sub-screen it navigates to, and each sub-screen mutates the shared entries directly (via `setState` on the Hub's list, using a callback passed down, or by passing the list itself since `Map`s are mutable by reference). This is still in-memory only and resets on a fresh app launch — it does not add real persistence, it just makes the four screens agree within one running session, which the Closing Stock flow requires to be correct at all.

## Screens

**Kitchen Home** — same visual pattern as the Waiter Home (green gradient hero, greeting, two large tiles), but copy and icons for "Menu Availability" (restaurant icon) and "Ingredient Stock" (inventory icon). Logout button in the hero, same as Waiter Home.

**Menu Availability** — list of `Card`s, each showing Name, Category (small grey subtitle), and a `Switch` reflecting Available/Unavailable. Toggling flips local state and shows a SnackBar: `"<Item> marked Available"` / `"<Item> marked Unavailable"`. Dummy data: Nasi Goreng Kampung, Nasi Goreng Cina, Bihun Goreng, Bihun Tomyam, Teh O Ais (matching the Waiter Menu screen's items, so the two look like the same catalog).

**Ingredient Stock Hub** — 4 tiles in a 2×2 grid (reusing the Home tile visual style at smaller scale), one per sub-screen.

**Opening Stock** — `ListView` of ingredient cards: Name + Unit, one editable `TextField` labeled "Opening Quantity" pre-filled with the dummy "yesterday's closing" value. Bottom bar: `SAVE OPENING STOCK` button — validates every field is a non-negative number (inline red border + helper text on the offending row if not), then shows a success SnackBar.

**Closing Stock** — same list shape, one editable "Closing Quantity" field per row (blank by default). Bottom bar: `SAVE CLOSING STOCK` — validates each row against Exception E5 (`closing < 0` or `closing > openingQty + restockToday`, read from the shared ingredient entry) and blocks save with a per-row error if violated. On success, shows a bottom sheet or SnackBar summary of each ingredient's computed consumption (`openingQty + restockToday − closingQty − wasteToday`).

**Log Restock** — list of ingredient cards, each with a "Restock Today: X unit" running-total chip and a `+ Log` button. Tapping opens a small `AlertDialog` with a single numeric field ("Quantity Received") and Cancel/Save — Save adds the entered amount to that ingredient's running Restock total and closes the dialog with a SnackBar confirmation.

**Log Waste** — same shape as Log Restock, but the dialog has two fields: numeric "Quantity Wasted" and a `DropdownButtonFormField` for Reason (`Spoiled`, `Dropped`, `Expired`, `Other`). Submit validates Exception E4 (qty must be `> 0`) — shows inline dialog error and keeps the dialog open if invalid — then adds to that ingredient's running Waste total.

## Testing

1. `flutter analyze` — must stay at the current 16-issue baseline (no new issues).
2. `flutter test` — new widget tests:
   - Login: selecting "Kitchen Staff" and logging in navigates to `KitchenHomeScreen` (not `HomeScreen`).
   - Menu Availability: tapping a toggle flips its `Switch` value and shows the confirmation SnackBar.
   - Opening Stock: `SAVE OPENING STOCK` with a negative value shows a validation error and does not proceed.
   - Closing Stock: a Closing value exceeding Opening + Restock is rejected (Exception E5).
   - Log Waste: submitting a zero/blank quantity is rejected (Exception E4); a valid submission updates the running Waste total shown on the list.
3. Manual click-through in the browser preview: Login (Kitchen Staff) → Kitchen Home → Menu Availability (toggle an item) → back → Ingredient Stock Hub → each of the 4 sub-screens, confirming the green theme is consistent with the Waiter side and no leftover placeholder text.

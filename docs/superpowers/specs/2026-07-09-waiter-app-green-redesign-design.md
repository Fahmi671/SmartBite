# Waiter App Green Redesign — Design

## Context

`smartbite_frontend` (Flutter project `smartbite_waiter`) is the Waiter mobile app, covering login through order-taking, cart, payment, and receipt (10 screens, ~3,285 lines). It still uses the original yellow (`#FFD500`) + olive-green (`#556B2F`) palette and a logo image on Login/Receipt — the same identity the Laravel Manager web app had before it was redesigned to a deep-green "Control Centre" look. This is the first of two planned sub-projects for `smartbite_frontend`: redesign the existing Waiter app first, then build a new Kitchen Staff app from the use case description as a separate follow-up spec.

Goal: bring the Waiter app's visual identity in line with the redesigned Manager web app (same green brand), and along the way fix a genuine data-model bug discovered during review — the order status field uses a three-state model (Pending/Preparing/Completed) that doesn't match the use case description's two-state model (Open/Paid).

## Scope

**In scope:**
- New `lib/theme/app_colors.dart` with the green palette as `static const Color` constants.
- Update `main.dart` `ThemeData` to reference the new palette (ColorScheme, AppBar, ElevatedButton, Card themes).
- Mechanical color swap across all 10 screens (old hex → new hex, see mapping table).
- Login + Receipt: replace the logo image (`Image.asset('assets/smartbite_logo.png')`) with a styled "SmartBite" text wordmark.
- Login + Home: gradient hero header treatment (approved via mockup) instead of flat yellow/green fill.
- Order status model fix: Pending/Preparing/Completed → Open/Paid, applied to Order List and Order Detail screens, plus the item-level "already paid" check.

**Explicitly out of scope (per user decisions during brainstorming):**
- No shared widget library (`StatusBadge`, `EmptyState`, etc.) — theme constants only, each screen keeps its own inline widget code.
- Menu screen item cards keep their current layout and icons exactly as-is — color swap only, no card redesign (richer card mockup was rejected).
- No other screen gets a layout redesign — every screen besides Login/Home gets a straight color-only pass.
- Kitchen Staff app — separate spec, not part of this one.

## Color mapping

Confirmed via grep across all 10 screens — the existing palette is small and consistent, so the mapping is a mechanical 1:1 swap:

| Current | Role | New |
|---|---|---|
| `0xFFFFD500` | primary brand (AppBar, Home header, cart badge) | `0xFF166534` (green-800) |
| `0xFF556B2F` | buttons / accents / prices (used everywhere) | `0xFF166534` (green-800); gradient end-stop uses `0xFF15803D` (green-700) |
| `0xFF0D6EFD` | Login button (pre-existing inconsistency — only place blue was used) | `0xFF166534` (green-800) |
| `0xFFF4F6F8` | background | `0xFFF5F7F0` (cream) |
| `0xFF2D3748` | primary text | `0xFF1A2E22` (ink) |
| `0xFFE2E8F0` | borders | `0xFFE4E8DF` |
| `0xFFF7FEE7` | success tint background | `0xFFEEF5E6` |
| `0xFFFFFBEB` / `0xFFD97706` / `0xFF92400E` | warning callout (remarks box) | unchanged — semantic, not brand |

`app_colors.dart` will expose these as named constants (`AppColors.primary`, `AppColors.primaryDark`, `AppColors.background`, `AppColors.textPrimary`, `AppColors.border`, `AppColors.successTint`, plus the existing warning trio), and every screen's hardcoded `Color(0xFF...)` literal gets replaced with the matching constant.

## Order status fix

Current model (wrong, found in `orderlistscreen.dart` and `orderdetailscreen.dart`): order/item status is one of `Pending`, `Preparing`, `Completed`, with two Order List tabs "Active Orders" / "Completed", and an inconsistent check `status != 'Paid' && status != 'Completed'` for item editability.

Per the use case ("Manage Order" / "Manage Payment and Billing"), the actual order lifecycle is two states only: **Open** (unpaid or partially paid, still editable) and **Paid** (fully settled, removed from the Open list). Separately, individual **items** within an Open order can be paid or unpaid (relevant for split payment) — that's a per-item boolean, not a third order-level status.

Changes:
- `orderlistscreen.dart`: two tabs, **Open** / **Paid**. Status badge: Open = amber, Paid = green (using the new palette's success/warning tones). Dummy data statuses updated to `'Open'` / `'Paid'`.
- `orderdetailscreen.dart`: same 2-state badge and color function. Editability check simplifies to `widget.order['status'] != 'Paid'`. Per-item "can this line still be edited" check becomes a clear `item['isPaid']` boolean instead of overloading the same `status` string used for kitchen-prep stages.
- No other screen references order status, so this is contained to these two files.

## Approved visual direction (from mockup)

**Login**: cream background, "SmartBite" text wordmark (26px, weight 800, `AppColors.primary`) replacing the logo image, green-bordered input fields, solid green LOGIN button.

**Home**: green gradient hero header (`#14532D → #166534 → #15803D`, subtle lime radial glow in the corner) with rounded bottom corners, holding the "Happy Working, {name}" greeting and Full-Time badge (translucent white pill). "New Order" tile becomes a green gradient card with a soft shadow; "List of Orders" tile stays a white bordered card, both keep their current icon/text content and tap targets.

## Testing

1. `flutter analyze` — must be clean (no new errors from theme/constant swaps).
2. Run the app (Chrome or emulator) and click through: Login → Home → New Order → Order Setup → Menu → Cart → Order List (both Open and Paid tabs) → Order Detail → Payment → Payment Confirmation → Receipt.
3. Visually confirm: no leftover yellow/olive/blue anywhere, no logo image on Login/Receipt, Order List/Detail show only Open/Paid badges, gradient hero renders correctly on Login and Home.

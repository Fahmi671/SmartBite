# Waiter App Green Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Reskin the `smartbite_frontend` Waiter app (Flutter, package `smartbite_waiter`) from its yellow/olive palette to the deep-green brand used by the redesigned Manager web app, and fix a pre-existing order-status bug (three-state Pending/Preparing/Completed → the use case's actual two-state Open/Paid model).

**Architecture:** One new theme constants file (`lib/theme/app_colors.dart`) referenced from `main.dart`'s `ThemeData` and from every screen's inline `Color(0xFF...)` literals — mechanical swap, no shared widget layer (per explicit scope decision). One new logic helper (`lib/utils/order_status.dart`) shared by Order List and Order Detail so the status→color mapping and "is this order still editable" logic exist in exactly one place, preventing the kind of drift that caused the original bug.

**Tech Stack:** Flutter (Dart, `flutter test` / `flutter analyze`), Material 3.

Spec: `docs/superpowers/specs/2026-07-09-waiter-app-green-redesign-design.md`

## Global Constraints

- No shared UI widget library — every screen keeps its own inline widget code; only color/text-style **constants** are centralized.
- Menu screen (`menuscreen.dart`) keeps its exact current layout and icons — color-literal swap only, no structural changes.
- No screen besides Login and Home gets a layout change — every other screen is a straight color-only pass.
- Order status is exactly two values: `'Open'` and `'Paid'`. No `'Pending'`, `'Preparing'`, or `'Completed'` may remain anywhere in `lib/`.
- Baseline `flutter analyze` has 18 pre-existing info-level issues (all `deprecated_member_use` / `prefer_final_fields`, zero errors) — do not introduce new issues, but fixing pre-existing ones is not required.
- Color mapping (exact hex swaps, applies to every task below):

  | Old | New constant | New hex |
  |---|---|---|
  | `0xFFFFD500` | `AppColors.primary` | `0xFF166534` |
  | `0xFF556B2F` | `AppColors.primary` (or `AppColors.primaryLight` for gradient end-stops) | `0xFF166534` / `0xFF15803D` |
  | `0xFF0D6EFD` | `AppColors.primary` | `0xFF166534` |
  | `0xFFF4F6F8` | `AppColors.background` | `0xFFF5F7F0` |
  | `0xFF2D3748` | `AppColors.textPrimary` | `0xFF1A2E22` |
  | `0xFFE2E8F0` | `AppColors.border` | `0xFFE4E8DF` |
  | `0xFFF7FEE7` | `AppColors.surfaceTint` | `0xFFEEF5E6` |
  | `0xFFFFFBEB` / `0xFFD97706` / `0xFF92400E` | `AppColors.warningBg` / `AppColors.warningIcon` / `AppColors.warningText` | unchanged values, just named |

---

### Task 1: Create `AppColors` theme constants and fix the pre-existing broken smoke test

**Files:**
- Create: `smartbite_frontend/lib/theme/app_colors.dart`
- Modify: `smartbite_frontend/test/widget_test.dart`

**Interfaces:**
- Produces: `class AppColors` with static const `Color` fields: `primary`, `primaryDark`, `primaryLight`, `accent`, `background`, `surfaceTint`, `textPrimary`, `textMuted`, `border`, `statusOpen`, `statusPaid`, `warningBg`, `warningIcon`, `warningText`. Every later task imports this via `import 'package:smartbite_waiter/theme/app_colors.dart';`.

- [ ] **Step 1: Create the theme constants file**

```dart
// smartbite_frontend/lib/theme/app_colors.dart
import 'package:flutter/material.dart';

/// SmartBite green brand palette, mirroring the redesigned Manager web app.
class AppColors {
  AppColors._();

  static const primary = Color(0xFF166534); // green-800
  static const primaryDark = Color(0xFF14532D); // green-900
  static const primaryLight = Color(0xFF15803D); // green-700
  static const accent = Color(0xFFA3E635); // lime-400 (gradient glow)

  static const background = Color(0xFFF5F7F0); // cream
  static const surfaceTint = Color(0xFFEEF5E6); // light green tint

  static const textPrimary = Color(0xFF1A2E22); // ink
  static const textMuted = Color(0xFF5F6B62); // muted
  static const border = Color(0xFFE4E8DF);

  static const statusOpen = Color(0xFFD97706); // amber - order still open
  static const statusPaid = Color(0xFF16A34A); // green - order fully paid

  static const warningBg = Color(0xFFFFFBEB);
  static const warningIcon = Color(0xFFD97706);
  static const warningText = Color(0xFF92400E);
}
```

- [ ] **Step 2: Verify it compiles**

Run: `cd smartbite_frontend && flutter analyze lib/theme/app_colors.dart`
Expected: `No issues found!`

- [ ] **Step 3: Fix the pre-existing broken smoke test**

The current test asserts text that is never rendered (`MaterialApp.title` isn't a visible `Text` widget), so `flutter test` fails before any of this plan's changes. Replace it with an assertion against what's actually on screen — the Login screen's User ID field.

```dart
// smartbite_frontend/test/widget_test.dart
import 'package:flutter_test/flutter_test.dart';

import 'package:smartbite_waiter/main.dart';

void main() {
  testWidgets('App boots to the Login screen', (WidgetTester tester) async {
    await tester.pumpWidget(const SmartBiteWaiterApp());

    expect(find.text('User ID'), findsOneWidget);
    expect(find.text('Password'), findsOneWidget);
  });
}
```

- [ ] **Step 4: Run the test to verify it passes**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +1: All tests passed!`

- [ ] **Step 5: Commit**

```bash
git add smartbite_frontend/lib/theme/app_colors.dart smartbite_frontend/test/widget_test.dart
git commit -m "$(cat <<'EOF'
Add AppColors theme constants; fix broken smoke test

The old smoke test asserted text that MaterialApp.title never
renders as a widget, so it failed on a clean checkout. Assert
against the Login screen's actual fields instead.
EOF
)"
```

---

### Task 2: Wire `AppColors` into `main.dart`'s `ThemeData`

**Files:**
- Modify: `smartbite_frontend/lib/main.dart`
- Modify: `smartbite_frontend/test/widget_test.dart`

**Interfaces:**
- Consumes: `AppColors` from Task 1.
- Produces: App-wide `ThemeData` (ColorScheme, AppBarTheme, ElevatedButtonTheme, CardTheme) now green; `Theme.of(context).colorScheme.primary == AppColors.primary` for every screen from here on.

- [ ] **Step 1: Add the import and replace the ThemeData block**

```dart
// smartbite_frontend/lib/main.dart
import 'package:flutter/material.dart';
import 'screens/login_screen.dart';
import 'theme/app_colors.dart';

void main() {
  runApp(const SmartBiteWaiterApp());
}

class SmartBiteWaiterApp extends StatelessWidget {
  const SmartBiteWaiterApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'SmartBite Waiter',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(
          seedColor: AppColors.primary,
          primary: AppColors.primary,
          secondary: AppColors.primaryLight,
          surface: AppColors.background,
          onPrimary: Colors.white,
          onSecondary: Colors.white,
          onSurface: AppColors.textPrimary,
        ),
        scaffoldBackgroundColor: AppColors.background,
        fontFamily: 'Inter',
        appBarTheme: const AppBarTheme(
          backgroundColor: Colors.white,
          foregroundColor: AppColors.textPrimary,
          elevation: 1,
          centerTitle: true,
          titleTextStyle: TextStyle(
            color: AppColors.textPrimary,
            fontSize: 20,
            fontWeight: FontWeight.w600,
            fontFamily: 'Inter',
          ),
        ),
        elevatedButtonTheme: ElevatedButtonThemeData(
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.primary,
            foregroundColor: Colors.white,
            elevation: 0,
            padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 24),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(12),
            ),
            textStyle: const TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w600,
              fontFamily: 'Inter',
            ),
          ),
        ),
        cardTheme: CardThemeData(
          color: Colors.white,
          elevation: 2,
          shadowColor: const Color(0x1A000000),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(16),
            side: const BorderSide(color: AppColors.border, width: 1),
          ),
        ),
        useMaterial3: true,
      ),
      home: const LoginScreen(),
    );
  }
}
```

Note: `background`/`onBackground` were dropped from `ColorScheme.fromSeed` (they were already flagged `deprecated_member_use` in the baseline `flutter analyze`) — `surface`/`onSurface` are the direct replacements and were already present in this app's usage.

- [ ] **Step 2: Add a widget test asserting the theme is green**

Append to `smartbite_frontend/test/widget_test.dart`:

```dart
import 'package:smartbite_waiter/theme/app_colors.dart';

// ... inside the existing main() function, add a second testWidgets call:
  testWidgets('Theme uses the green brand palette', (WidgetTester tester) async {
    await tester.pumpWidget(const SmartBiteWaiterApp());
    final BuildContext context = tester.element(find.byType(Scaffold).first);

    expect(Theme.of(context).colorScheme.primary, AppColors.primary);
    expect(Theme.of(context).scaffoldBackgroundColor, AppColors.background);
  });
```

(Full resulting file combines this with Task 1's `testWidgets` block — both calls live inside the same `void main() { ... }`.)

- [ ] **Step 3: Run tests**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +2: All tests passed!`

- [ ] **Step 4: Run analyze**

Run: `cd smartbite_frontend && flutter analyze`
Expected: no new issues beyond the 18-issue baseline (the two `background`/`onBackground` deprecation infos on the old `main.dart:21`/`:25` should now be gone, so issue count should drop to 16).

- [ ] **Step 5: Commit**

```bash
git add smartbite_frontend/lib/main.dart smartbite_frontend/test/widget_test.dart
git commit -m "Apply green theme to app-wide ThemeData"
```

---

### Task 3: Recolor Login screen and swap logo image for text wordmark

**Files:**
- Modify: `smartbite_frontend/lib/screens/login_screen.dart`
- Modify: `smartbite_frontend/test/widget_test.dart`

**Interfaces:**
- Consumes: `AppColors` from Task 1.

- [ ] **Step 1: Replace the logo `Image.asset` with a text wordmark and recolor**

Replace the `Image.asset(...)` block (current lines 43–47) plus the two `SizedBox`s after it, and the LOGIN button color:

```dart
// Replace:
                      Image.asset(
                        'assets/smartbite_logo.png',
                        height: 150,
                        errorBuilder: (context, error, stackTrace) => const Icon(Icons.broken_image, size: 150),
                      ),
                      const SizedBox(height: 16),
                      const SizedBox(height: 32),
// With:
                      const Text(
                        'SmartBite',
                        style: TextStyle(
                          fontSize: 32,
                          fontWeight: FontWeight.w800,
                          color: AppColors.primary,
                          letterSpacing: -0.5,
                        ),
                      ),
                      const SizedBox(height: 32),
```

```dart
// Replace:
                            backgroundColor: const Color(0xFF0D6EFD), // Blue matching logo
// With:
                            backgroundColor: AppColors.primary,
```

Add the import at the top of the file:

```dart
import 'package:smartbite_waiter/theme/app_colors.dart';
```

Also replace the scaffold background literal:

```dart
// Replace:
      backgroundColor: const Color(0xFFF4F6F8),
// With:
      backgroundColor: AppColors.background,
```

- [ ] **Step 2: Add a widget test**

Append to `smartbite_frontend/test/widget_test.dart`:

```dart
  testWidgets('Login screen shows the SmartBite wordmark, not a logo image', (WidgetTester tester) async {
    await tester.pumpWidget(const SmartBiteWaiterApp());

    expect(find.text('SmartBite'), findsOneWidget);
    expect(find.byType(Image), findsNothing);
  });
```

- [ ] **Step 3: Run tests**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +3: All tests passed!`

- [ ] **Step 4: Commit**

```bash
git add smartbite_frontend/lib/screens/login_screen.dart smartbite_frontend/test/widget_test.dart
git commit -m "Recolor Login screen; replace logo image with text wordmark"
```

---

### Task 4: Recolor Home screen with gradient hero header

**Files:**
- Modify: `smartbite_frontend/lib/screens/homescreen.dart`
- Modify: `smartbite_frontend/test/widget_test.dart`

**Interfaces:**
- Consumes: `AppColors` from Task 1.

- [ ] **Step 1: Add the import and recolor the scaffold background**

```dart
import 'package:smartbite_waiter/theme/app_colors.dart';
```

```dart
// Replace:
      backgroundColor: const Color(0xFFF4F6F8),
// With:
      backgroundColor: AppColors.background,
```

- [ ] **Step 2: Replace the flat-yellow header with the gradient hero**

Replace the header `Container`'s `decoration` (currently `color: Color(0xFFFFD500)`, rounded bottom corners):

```dart
// Replace:
              decoration: const BoxDecoration(
                color: Color(0xFFFFD500),
                borderRadius: BorderRadius.only(
                  bottomLeft: Radius.circular(32),
                  bottomRight: Radius.circular(32),
                ),
              ),
// With:
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [
                    AppColors.primaryDark,
                    AppColors.primary,
                    AppColors.primaryLight,
                  ],
                ),
                borderRadius: BorderRadius.only(
                  bottomLeft: Radius.circular(32),
                  bottomRight: Radius.circular(32),
                ),
              ),
```

Inside that same header, the greeting/name/badge text was dark (`Color(0xFF2D3748)`) on a light-yellow background; the gradient is now dark, so those need to become light:

```dart
// Replace (the "Happy Working," Text):
                        style: TextStyle(
                          fontSize: 16,
                          color: Color(0xFF2D3748),
                          fontWeight: FontWeight.w500,
                        ),
// With:
                        style: TextStyle(
                          fontSize: 16,
                          color: Colors.white70,
                          fontWeight: FontWeight.w500,
                        ),
```

```dart
// Replace (the name Text, e.g. "Nur Izawati"):
                        style: TextStyle(
                          fontSize: 28,
                          fontWeight: FontWeight.bold,
                          color: Color(0xFF2D3748),
                        ),
// With:
                        style: TextStyle(
                          fontSize: 28,
                          fontWeight: FontWeight.bold,
                          color: Colors.white,
                        ),
```

```dart
// Replace (the "Full-Time" badge Container):
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.5),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: const Text(
                          'Full-Time',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF2D3748),
                          ),
                        ),
// With:
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.18),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: const Text(
                          'Full-Time',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.bold,
                            color: Colors.white,
                          ),
                        ),
```

```dart
// Replace (the logout icon-button circle):
                    decoration: BoxDecoration(
                      color: Colors.white.withOpacity(0.5),
                      shape: BoxShape.circle,
                    ),
                    child: IconButton(
                      icon: const Icon(Icons.logout, color: Color(0xFF2D3748)),
// With:
                    decoration: BoxDecoration(
                      color: Colors.white.withOpacity(0.18),
                      shape: BoxShape.circle,
                    ),
                    child: IconButton(
                      icon: const Icon(Icons.logout, color: Colors.white),
```

- [ ] **Step 3: Recolor the "New Order" tile to a green gradient and the "List of Orders" tile's border/icon/text**

```dart
// Replace (New Order Container decoration):
                        decoration: BoxDecoration(
                          color: const Color(0xFF556B2F),
                          borderRadius: BorderRadius.circular(24),
                          boxShadow: [
                            BoxShadow(
                              color: const Color(0xFF556B2F).withOpacity(0.3),
                              blurRadius: 15,
                              offset: const Offset(0, 8),
                            ),
                          ],
                        ),
// With:
                        decoration: BoxDecoration(
                          gradient: const LinearGradient(
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                            colors: [AppColors.primary, AppColors.primaryLight],
                          ),
                          borderRadius: BorderRadius.circular(24),
                          boxShadow: [
                            BoxShadow(
                              color: AppColors.primary.withOpacity(0.3),
                              blurRadius: 15,
                              offset: const Offset(0, 8),
                            ),
                          ],
                        ),
```

```dart
// Replace (List of Orders Container decoration + inner icon circle + text colors):
                          border: Border.all(color: const Color(0xFFE2E8F0)),
// With:
                          border: Border.all(color: AppColors.border),
```

```dart
// Replace (List of Orders icon circle background):
                                decoration: BoxDecoration(
                                  color: const Color(0xFFF4F6F8),
                                  shape: BoxShape.circle,
                                ),
                                child: const Icon(
                                  Icons.receipt_long,
                                  size: 48,
                                  color: Color(0xFF2D3748),
                                ),
// With:
                                decoration: const BoxDecoration(
                                  color: AppColors.surfaceTint,
                                  shape: BoxShape.circle,
                                ),
                                child: const Icon(
                                  Icons.receipt_long,
                                  size: 48,
                                  color: AppColors.primary,
                                ),
```

```dart
// Replace (List of Orders title text color):
                              const Text(
                                'List of Orders',
                                style: TextStyle(
                                  fontSize: 24,
                                  fontWeight: FontWeight.bold,
                                  color: Color(0xFF2D3748),
                                ),
                              ),
// With:
                              const Text(
                                'List of Orders',
                                style: TextStyle(
                                  fontSize: 24,
                                  fontWeight: FontWeight.bold,
                                  color: AppColors.textPrimary,
                                ),
                              ),
```

- [ ] **Step 2: Add a widget test**

Append to `smartbite_frontend/test/widget_test.dart`:

```dart
  testWidgets('Home screen header uses a gradient decoration', (WidgetTester tester) async {
    await tester.pumpWidget(const SmartBiteWaiterApp());
    await tester.tap(find.byType(ElevatedButton));
    await tester.pumpAndSettle();

    final containers = tester.widgetList<Container>(find.byType(Container));
    final hasGradientHeader = containers.any((c) {
      final decoration = c.decoration;
      return decoration is BoxDecoration && decoration.gradient != null;
    });
    expect(hasGradientHeader, isTrue);
  });
```

- [ ] **Step 3: Run tests**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +4: All tests passed!`

- [ ] **Step 4: Commit**

```bash
git add smartbite_frontend/lib/screens/homescreen.dart smartbite_frontend/test/widget_test.dart
git commit -m "Recolor Home screen; add gradient hero header"
```

---

### Task 5: Recolor Order Setup screen

**Files:**
- Modify: `smartbite_frontend/lib/screens/ordersetupscreen.dart`
- Modify: `smartbite_frontend/test/widget_test.dart`

**Interfaces:**
- Consumes: `AppColors` from Task 1.

- [ ] **Step 1: Add the import and apply the mapping**

```dart
import 'package:smartbite_waiter/theme/app_colors.dart';
```

Apply these exact replacements (all in `ordersetupscreen.dart`):

```dart
// Scaffold background
backgroundColor: const Color(0xFFF4F6F8),
// ->
backgroundColor: AppColors.background,
```

```dart
// AppBar foregroundColor
foregroundColor: const Color(0xFF2D3748),
// ->
foregroundColor: AppColors.textPrimary,
```

```dart
// "Select Order Type" and "Table Number" label text colors (two occurrences, identical)
color: Color(0xFF2D3748),
// ->
color: AppColors.textPrimary,
```

```dart
// Table number TextField input text color
color: Color(0xFF556B2F),
// ->
color: AppColors.primary,
```

```dart
// Table number TextField fill color
fillColor: const Color(0xFFF4F6F8),
// ->
fillColor: AppColors.background,
```

```dart
// PROCEED TO MENU button
backgroundColor: const Color(0xFF556B2F),
// ->
backgroundColor: AppColors.primary,
```

```dart
// _buildTypeOption: selected/unselected background + border
color: isSelected ? const Color(0xFF556B2F) : const Color(0xFFF4F6F8),
borderRadius: BorderRadius.circular(16),
border: Border.all(
  color: isSelected ? const Color(0xFF556B2F) : Colors.transparent,
  width: 2,
),
// ->
color: isSelected ? AppColors.primary : AppColors.background,
borderRadius: BorderRadius.circular(16),
border: Border.all(
  color: isSelected ? AppColors.primary : Colors.transparent,
  width: 2,
),
```

- [ ] **Step 2: Add a widget test**

Append to `smartbite_frontend/test/widget_test.dart`:

```dart
  testWidgets('Order Setup: Dine-in option is selected with the primary color', (WidgetTester tester) async {
    await tester.pumpWidget(const MaterialApp(home: OrderSetupScreen()));

    final dineInFinder = find.ancestor(
      of: find.text('Dine-in'),
      matching: find.byType(AnimatedContainer),
    );
    final container = tester.widget<AnimatedContainer>(dineInFinder);
    final decoration = container.decoration as BoxDecoration;
    expect(decoration.color, AppColors.primary);
  });
```

Add the required import at the top of `test/widget_test.dart`:

```dart
import 'package:smartbite_waiter/screens/ordersetupscreen.dart';
```

- [ ] **Step 3: Run tests**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +5: All tests passed!`

- [ ] **Step 4: Commit**

```bash
git add smartbite_frontend/lib/screens/ordersetupscreen.dart smartbite_frontend/test/widget_test.dart
git commit -m "Recolor Order Setup screen"
```

---

### Task 6: Recolor Menu screen (colors only, layout untouched)

**Files:**
- Modify: `smartbite_frontend/lib/screens/menuscreen.dart`
- Modify: `smartbite_frontend/test/widget_test.dart`

**Interfaces:**
- Consumes: `AppColors` from Task 1.

- [ ] **Step 1: Add the import and apply the mapping**

```dart
import 'package:smartbite_waiter/theme/app_colors.dart';
```

Apply these exact replacements (all in `menuscreen.dart`; layout/structure/icons stay exactly as-is per scope):

```dart
// Item detail modal header background (line ~97)
color: const Color(0xFFF4F6F8),
// -> (every occurrence of this exact background literal in this file)
color: AppColors.background,
```

```dart
// Item detail modal price text (line ~122)
color: Color(0xFF556B2F),
// -> (every occurrence)
color: AppColors.primary,
```

```dart
// Category ChoiceChip selectedColor (line ~361)
selectedColor: const Color(0xFFFFD500),
// ->
selectedColor: AppColors.primary,
```

```dart
// Category ChoiceChip selected label color (line ~363)
color: isSelected ? const Color(0xFF2D3748) : Colors.grey[700],
// ->
color: isSelected ? Colors.white : Colors.grey[700],
```

(The chip's background is now dark green when selected, so the label needs to flip to white for contrast — same rule the Home/Order Setup screens already apply.)

```dart
// Menu item card price text (line ~436)
color: Color(0xFF556B2F),
// ->
color: AppColors.primary,
```

```dart
// Menu item card "+" circle background + icon color (line ~447, ~450)
decoration: const BoxDecoration(
  color: Color(0xFFFFD500),
  shape: BoxShape.circle,
),
child: const Icon(Icons.add, color: Color(0xFF2D3748)),
// ->
decoration: const BoxDecoration(
  color: AppColors.primary,
  shape: BoxShape.circle,
),
child: const Icon(Icons.add, color: Colors.white),
```

- [ ] **Step 2: Add a widget test**

Append to `smartbite_frontend/test/widget_test.dart`:

```dart
  testWidgets('Menu screen: selected category chip uses the primary color', (WidgetTester tester) async {
    await tester.pumpWidget(const MaterialApp(
      home: MenuScreen(orderType: 'DineIn', tableNumber: '5'),
    ));

    final chip = tester.widget<ChoiceChip>(find.widgetWithText(ChoiceChip, 'All'));
    expect(chip.selectedColor, AppColors.primary);
  });
```

Add the required import at the top of `test/widget_test.dart`:

```dart
import 'package:smartbite_waiter/screens/menuscreen.dart';
```

- [ ] **Step 3: Run tests**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +6: All tests passed!`

- [ ] **Step 4: Commit**

```bash
git add smartbite_frontend/lib/screens/menuscreen.dart smartbite_frontend/test/widget_test.dart
git commit -m "Recolor Menu screen (colors only, layout unchanged)"
```

---

### Task 7: Recolor Cart screen

**Files:**
- Modify: `smartbite_frontend/lib/screens/cartscreen.dart`
- Modify: `smartbite_frontend/test/widget_test.dart`

**Interfaces:**
- Consumes: `AppColors` from Task 1.

- [ ] **Step 1: Add the import and apply the mapping**

```dart
import 'package:smartbite_waiter/theme/app_colors.dart';
```

Apply these exact replacements (all in `cartscreen.dart`):

```dart
// Edit-modal header price text, edit-modal quantity-stepper bg, edit-modal remark field fill,
// cart card quantity-badge bg, and bottom-sheet-total "Total Amount" section — all identical
// literals reused across the file:
const Color(0xFFF4F6F8)
// -> (every occurrence)
AppColors.background
```

```dart
// Edit-modal price text, modifier "+RM" price, cart card price text,
// submit-order SAVE/SUBMIT buttons, dialog check icon and BACK TO HOME button —
// all identical literal reused across the file:
const Color(0xFF556B2F)
// -> (every occurrence)
AppColors.primary
```

```dart
// Remark callout box (yellow "note" styling) — keep as the warning family, not primary:
color: const Color(0xFFFFFBEB), // Light yellow
borderRadius: BorderRadius.circular(8),
border: Border.all(color: const Color(0x4DFFD500)), // 30% opacity yellow
// ->
color: AppColors.warningBg,
borderRadius: BorderRadius.circular(8),
border: Border.all(color: AppColors.warningIcon.withOpacity(0.3)),
```

```dart
// Remark callout icon + text
const Icon(Icons.info_outline, size: 16, color: Color(0xFFD97706)),
// ->
const Icon(Icons.info_outline, size: 16, color: AppColors.warningIcon),
```

```dart
style: const TextStyle(
  fontSize: 13,
  color: Color(0xFF92400E),
  fontStyle: FontStyle.italic,
),
// ->
style: const TextStyle(
  fontSize: 13,
  color: AppColors.warningText,
  fontStyle: FontStyle.italic,
),
```

- [ ] **Step 2: Add a widget test**

Append to `smartbite_frontend/test/widget_test.dart`:

```dart
  testWidgets('Cart screen: grand total price uses the primary color', (WidgetTester tester) async {
    final cartItems = [
      {
        'item': {'name': 'Nasi Goreng Kampung', 'price': 7.0},
        'quantity': 1,
        'modifiers': <String>[],
        'remark': '',
        'total': 7.0,
      },
    ];

    await tester.pumpWidget(MaterialApp(home: CartScreen(cartItems: cartItems)));

    final priceText = tester.widget<Text>(find.text('RM 7.00').first);
    expect((priceText.style)?.color, AppColors.primary);
  });
```

Add the required imports at the top of `test/widget_test.dart`:

```dart
import 'package:smartbite_waiter/screens/cartscreen.dart';
```

- [ ] **Step 3: Run tests**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +7: All tests passed!`

- [ ] **Step 4: Commit**

```bash
git add smartbite_frontend/lib/screens/cartscreen.dart smartbite_frontend/test/widget_test.dart
git commit -m "Recolor Cart screen"
```

---

### Task 8: Order status fix (part 1) — shared helper + Order List screen

**Files:**
- Create: `smartbite_frontend/lib/utils/order_status.dart`
- Create: `smartbite_frontend/test/order_status_test.dart`
- Modify: `smartbite_frontend/lib/screens/orderlistscreen.dart`

**Interfaces:**
- Consumes: `AppColors.statusOpen`, `AppColors.statusPaid` from Task 1.
- Produces: `Color orderStatusColor(String status)` — used by this task's Order List screen AND by Task 9's Order Detail screen. This is the single source of truth for status→color mapping; the old bug was two screens each with their own divergent 3-way switch.

- [ ] **Step 1: Write the failing unit test for the status helper**

```dart
// smartbite_frontend/test/order_status_test.dart
import 'package:flutter_test/flutter_test.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/utils/order_status.dart';

void main() {
  group('orderStatusColor', () {
    test('returns statusOpen amber for Open', () {
      expect(orderStatusColor('Open'), AppColors.statusOpen);
    });

    test('returns statusPaid green for Paid', () {
      expect(orderStatusColor('Paid'), AppColors.statusPaid);
    });

    test('falls back to statusOpen for any unrecognized value', () {
      expect(orderStatusColor('Preparing'), AppColors.statusOpen);
    });
  });
}
```

- [ ] **Step 2: Run it to verify it fails**

Run: `cd smartbite_frontend && flutter test test/order_status_test.dart`
Expected: FAIL — `Error: Couldn't resolve the package 'smartbite_waiter/utils/order_status.dart'` (file doesn't exist yet)

- [ ] **Step 3: Create the helper**

```dart
// smartbite_frontend/lib/utils/order_status.dart
import 'package:flutter/material.dart';
import '../theme/app_colors.dart';

/// The order lifecycle has exactly two states: an order is 'Open' (unpaid
/// or partially paid, still editable) until it's fully settled and becomes
/// 'Paid'. Any other value is treated as 'Open' defensively.
Color orderStatusColor(String status) {
  switch (status) {
    case 'Paid':
      return AppColors.statusPaid;
    case 'Open':
    default:
      return AppColors.statusOpen;
  }
}
```

- [ ] **Step 4: Run the test to verify it passes**

Run: `cd smartbite_frontend && flutter test test/order_status_test.dart`
Expected: `00:0X +3: All tests passed!`

- [ ] **Step 5: Fix Order List's status model and recolor**

Replace the two dummy data lists (currently `_activeOrders` with statuses `'Preparing'`/`'Pending'` and `_completedOrders` with status `'Completed'`) and the tab labels:

```dart
// Replace:
  final List<Map<String, dynamic>> _activeOrders = const [
    {
      'id': '#ORD-1042',
      'table': '12',
      'type': 'Dine-in',
      'items': 4,
      'status': 'Preparing',
      'time': '12:30 PM',
      'total': 24.50,
    },
    {
      'id': '#ORD-1043',
      'table': 'N/A',
      'type': 'Takeaway',
      'items': 2,
      'status': 'Pending',
      'time': '12:35 PM',
      'total': 14.00,
    },
  ];

  final List<Map<String, dynamic>> _completedOrders = const [
    {
      'id': '#ORD-1040',
      'table': '04',
      'type': 'Dine-in',
      'items': 3,
      'status': 'Completed',
      'time': '12:10 PM',
      'total': 18.00,
    },
  ];
// With:
  final List<Map<String, dynamic>> _openOrders = const [
    {
      'id': '#ORD-1042',
      'table': '12',
      'type': 'Dine-in',
      'items': 4,
      'status': 'Open',
      'time': '12:30 PM',
      'total': 24.50,
    },
    {
      'id': '#ORD-1043',
      'table': 'N/A',
      'type': 'Takeaway',
      'items': 2,
      'status': 'Open',
      'time': '12:35 PM',
      'total': 14.00,
    },
  ];

  final List<Map<String, dynamic>> _paidOrders = const [
    {
      'id': '#ORD-1040',
      'table': '04',
      'type': 'Dine-in',
      'items': 3,
      'status': 'Paid',
      'time': '12:10 PM',
      'total': 18.00,
    },
  ];
```

Update every reference to the old field names and tab labels:

```dart
// Replace:
          bottom: const TabBar(
            indicatorColor: Color(0xFF556B2F),
            labelColor: Color(0xFF2D3748),
            unselectedLabelColor: Colors.grey,
            tabs: [
              Tab(text: 'Active Orders'),
              Tab(text: 'Completed'),
            ],
          ),
// With:
          bottom: const TabBar(
            indicatorColor: AppColors.primary,
            labelColor: AppColors.textPrimary,
            unselectedLabelColor: Colors.grey,
            tabs: [
              Tab(text: 'Open'),
              Tab(text: 'Paid'),
            ],
          ),
```

```dart
// Replace:
            ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: _activeOrders.length,
              itemBuilder: (context, index) {
                return _buildOrderCard(context, _activeOrders[index], isActive: true);
              },
            ),
            // Completed Tab
            ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: _completedOrders.length,
              itemBuilder: (context, index) {
                return _buildOrderCard(context, _completedOrders[index], isActive: false);
              },
            ),
// With:
            ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: _openOrders.length,
              itemBuilder: (context, index) {
                return _buildOrderCard(context, _openOrders[index]);
              },
            ),
            // Paid Tab
            ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: _paidOrders.length,
              itemBuilder: (context, index) {
                return _buildOrderCard(context, _paidOrders[index]);
              },
            ),
```

Replace the whole `_buildOrderCard` status-color switch and its `isActive` parameter with the shared helper:

```dart
// Replace:
  Widget _buildOrderCard(BuildContext context, Map<String, dynamic> order, {required bool isActive}) {
    Color statusColor;
    switch (order['status']) {
      case 'Pending':
        statusColor = Colors.grey; // Changed to silver/grey as requested
        break;
      case 'Preparing':
        statusColor = Colors.orange;
        break;
      case 'Completed':
        statusColor = const Color(0xFF556B2F);
        break;
      default:
        statusColor = Colors.grey;
    }
// With:
  Widget _buildOrderCard(BuildContext context, Map<String, dynamic> order) {
    final Color statusColor = orderStatusColor(order['status']);
```

Recolor the remaining literals in this file:

```dart
// Replace:
                    'RM ${order['total'].toStringAsFixed(2)}',
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                      color: Color(0xFF556B2F),
                    ),
// With:
                    'RM ${order['total'].toStringAsFixed(2)}',
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                      color: AppColors.primary,
                    ),
```

Add the imports at the top of the file:

```dart
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/utils/order_status.dart';
```

- [ ] **Step 6: Run tests**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +10: All tests passed!` (3 new from `order_status_test.dart` + 7 from earlier tasks)

- [ ] **Step 7: Commit**

```bash
git add smartbite_frontend/lib/utils/order_status.dart smartbite_frontend/test/order_status_test.dart smartbite_frontend/lib/screens/orderlistscreen.dart
git commit -m "$(cat <<'EOF'
Fix order status model: Pending/Preparing/Completed -> Open/Paid

The use case description defines exactly two order statuses. Add a
single shared orderStatusColor() helper (used by both Order List and
Order Detail) so the mapping can't drift out of sync between screens
again, and rename the Order List tabs/data to match.
EOF
)"
```

---

### Task 9: Order status fix (part 2) — Order Detail screen

**Files:**
- Modify: `smartbite_frontend/lib/screens/orderdetailscreen.dart`
- Modify: `smartbite_frontend/test/widget_test.dart`

**Interfaces:**
- Consumes: `orderStatusColor()` from Task 8, `AppColors` from Task 1.

- [ ] **Step 1: Add imports and replace the dummy items' status field with `isPaid`**

```dart
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/utils/order_status.dart';
```

```dart
// Replace:
    _items = [
      {
        'name': 'Nasi Goreng Kampung',
        'quantity': 2,
        'modifiers': ['Add Fried Egg'],
        'price': 17.00,
        'status': widget.order['status'], 
      },
      {
        'name': 'Teh O Ais',
        'quantity': 2,
        'modifiers': [],
        'price': 4.00,
        'status': widget.order['status'],
      },
      if (widget.order['items'] > 2)
        {
          'name': 'Bihun Tomyam',
          'quantity': 1,
          'modifiers': ['Extra Spicy'],
          'price': 7.50,
          'status': widget.order['status'],
        }
    ];
// With:
    _items = [
      {
        'name': 'Nasi Goreng Kampung',
        'quantity': 2,
        'modifiers': ['Add Fried Egg'],
        'price': 17.00,
        'isPaid': false,
      },
      {
        'name': 'Teh O Ais',
        'quantity': 2,
        'modifiers': [],
        'price': 4.00,
        'isPaid': false,
      },
      if (widget.order['items'] > 2)
        {
          'name': 'Bihun Tomyam',
          'quantity': 1,
          'modifiers': ['Extra Spicy'],
          'price': 7.50,
          'isPaid': false,
        }
    ];
```

- [ ] **Step 2: Remove the now-redundant local `_getStatusColor` in favor of the shared helper**

```dart
// Remove entirely:
  Color _getStatusColor(String status) {
    switch (status) {
      case 'Pending':
        return Colors.grey;
      case 'Preparing':
        return Colors.orange;
      case 'Completed':
        return const Color(0xFF556B2F);
      default:
        return Colors.grey;
    }
  }
```

Every call site `_getStatusColor(...)` becomes `orderStatusColor(...)` (two call sites — the order-level status text color, and the per-item status color, the latter of which is removed entirely in Step 4 below).

- [ ] **Step 3: Simplify editability and remove the "Estimated Preparation Time" banner**

The banner claimed live kitchen-prep visibility the system doesn't have (the use case's Rules explicitly state "The system has no digital visibility into kitchen preparation progress because the printed ticket happens physically between Waiter and Kitchen Staff") and it was keyed off statuses that no longer exist.

```dart
// Replace:
    bool isUnpaid = widget.order['status'] != 'Paid' && widget.order['status'] != 'Completed';
    double currentTotal = _items.fold(0, (sum, item) => sum + item['price']);

    return Scaffold(
      appBar: AppBar(
        title: Text('Order ${widget.order['id']}'),
        actions: [
          if (isUnpaid)
// With:
    bool isOrderOpen = widget.order['status'] == 'Open';
    double currentTotal = _items.fold(0, (sum, item) => sum + item['price']);

    return Scaffold(
      appBar: AppBar(
        title: Text('Order ${widget.order['id']}'),
        actions: [
          if (isOrderOpen)
```

```dart
// Remove entirely (the whole "Estimated Preparation Time" banner block):
          if (widget.order['status'] == 'Preparing' || widget.order['status'] == 'Pending')
            Container(
              margin: const EdgeInsets.only(bottom: 16),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: const Color(0xFFFFFBEB),
                borderRadius: BorderRadius.circular(8),
                border: Border.all(color: const Color(0x4DFFD500)),
              ),
              child: const Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  Icon(Icons.timer, color: Color(0xFFD97706), size: 20),
                  SizedBox(width: 8),
                  Text(
                    'Estimated Preparation Time: 15 mins',
                    style: TextStyle(
                      color: Color(0xFF92400E),
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
            ),
```

- [ ] **Step 4: Update the order-level status text color and remove the per-item status badge**

```dart
// Replace:
                        Text(
                          widget.order['status'],
                          style: TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 16,
                            color: _getStatusColor(widget.order['status']),
                          ),
                        ),
// With:
                        Text(
                          widget.order['status'],
                          style: TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 16,
                            color: orderStatusColor(widget.order['status']),
                          ),
                        ),
```

```dart
// Replace:
            Color itemStatusColor = _getStatusColor(item['status']);
            bool isItemPending = item['status'] == 'Pending';

            return InkWell(
              onTap: isItemPending ? () => _editItem(idx) : null,
// With:
            bool canEditItem = isOrderOpen && item['isPaid'] != true;

            return InkWell(
              onTap: canEditItem ? () => _editItem(idx) : null,
```

```dart
// Remove entirely (the per-item status badge — it was a copy of the order status
// with no independent meaning; item editability is now shown purely by whether
// the delete/edit affordance is present):
                        const SizedBox(height: 4),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                          decoration: BoxDecoration(
                            color: itemStatusColor.withOpacity(0.1),
                            borderRadius: BorderRadius.circular(4),
                          ),
                          child: Text(
                            item['status'],
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.bold,
                              color: itemStatusColor,
                            ),
                          ),
                        ),
```

```dart
// Replace the remaining "isItemPending" usage further down:
                      if (isItemPending)
// With:
                      if (canEditItem)
```

- [ ] **Step 5: Recolor the remaining literals in this file**

```dart
// Info card border
border: Border.all(color: const Color(0xFFE2E8F0)),
// -> (both occurrences: the order info card, and the edit-modal header)
border: Border.all(color: AppColors.border),
```

```dart
// Edit-modal header background, quantity-stepper bg, remark field fill,
// item-row quantity badge bg — identical literal reused:
color: const Color(0xFFF4F6F8),
// -> (every occurrence)
color: AppColors.background,
```

```dart
// Edit-modal price text, SAVE CHANGES button, "Total Amount" price text —
// identical literal reused:
const Color(0xFF556B2F)
// -> (every occurrence)
AppColors.primary
```

- [ ] **Step 6: Add a widget test**

Append to `smartbite_frontend/test/widget_test.dart`:

```dart
  testWidgets('Order Detail: items are not editable once the order is Paid', (WidgetTester tester) async {
    final paidOrder = {
      'id': '#ORD-9001',
      'table': '02',
      'type': 'Dine-in',
      'items': 2,
      'status': 'Paid',
      'time': '1:00 PM',
      'total': 21.00,
    };

    await tester.pumpWidget(MaterialApp(home: OrderDetailScreen(order: paidOrder)));

    expect(find.byIcon(Icons.delete), findsNothing);
    expect(find.byIcon(Icons.add_circle_outline), findsNothing);
  });
```

Add the required import at the top of `test/widget_test.dart`:

```dart
import 'package:smartbite_waiter/screens/orderdetailscreen.dart';
```

- [ ] **Step 7: Run tests**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +11: All tests passed!`

- [ ] **Step 8: Commit**

```bash
git add smartbite_frontend/lib/screens/orderdetailscreen.dart smartbite_frontend/test/widget_test.dart
git commit -m "$(cat <<'EOF'
Order Detail: adopt Open/Paid status, drop fabricated prep-time banner

Items now carry an isPaid flag instead of copying the order's status
string. The "Estimated Preparation Time" banner is removed - it was
keyed off statuses that no longer exist, and the use case's Rules
section is explicit that the system has no digital visibility into
kitchen preparation progress.
EOF
)"
```

---

### Task 10: Recolor Payment screen

**Files:**
- Modify: `smartbite_frontend/lib/screens/paymentscreen.dart`
- Modify: `smartbite_frontend/test/widget_test.dart`

**Interfaces:**
- Consumes: `AppColors` from Task 1.

- [ ] **Step 1: Add the import and apply the mapping**

```dart
import 'package:smartbite_waiter/theme/app_colors.dart';
```

```dart
// Bill-summary border, split-payment card border, method-option unselected border —
// identical literal reused across the file:
const Color(0xFFE2E8F0)
// -> (every occurrence)
AppColors.border
```

```dart
// Bill-summary total text, "Total Due" style
color: Color(0xFF2D3748),
// -> (every occurrence)
color: AppColors.textPrimary,
```

```dart
// "Order #... Items" pill background
color: const Color(0xFFF4F6F8),
// -> (every occurrence)
color: AppColors.background,
```

```dart
// Split Payment switch activeColor, quantity stepper +/- icon colors, NEXT button —
// identical literal reused across the file:
const Color(0xFF556B2F)
// -> (every occurrence)
AppColors.primary
```

```dart
// "Total for selected items" callout box
color: const Color(0xFFF7FEE7),
// -> (both occurrences: the callout box, and the selected QR/Cash method background)
color: AppColors.surfaceTint,
```

```dart
// "Total for selected items" price text
color: Color(0xFF556B2F),
// -> (already covered by the AppColors.primary rule above via the same literal)
```

```dart
// Method-option selected border
color: isSelected ? const Color(0xFF556B2F) : const Color(0xFFE2E8F0),
// ->
color: isSelected ? AppColors.primary : AppColors.border,
```

```dart
// Method-option icon/text selected color
color: isSelected ? const Color(0xFF556B2F) : Colors.grey[400],
// ... and ...
color: isSelected ? const Color(0xFF556B2F) : Colors.grey[600],
// -> (both)
color: isSelected ? AppColors.primary : Colors.grey[400], // icon
color: isSelected ? AppColors.primary : Colors.grey[600], // text
```

- [ ] **Step 2: Add a widget test**

Append to `smartbite_frontend/test/widget_test.dart`:

```dart
  testWidgets('Payment screen: selecting QR Pay highlights it with the primary color', (WidgetTester tester) async {
    final order = {
      'id': '#ORD-9002',
      'total': 21.00,
      'items': 2,
      'itemsList': <Map<String, dynamic>>[],
    };

    await tester.pumpWidget(MaterialApp(home: PaymentScreen(order: order)));
    await tester.tap(find.text('QR Pay'));
    await tester.pumpAndSettle();

    final qrOption = find.ancestor(
      of: find.text('QR Pay'),
      matching: find.byType(AnimatedContainer),
    );
    final container = tester.widget<AnimatedContainer>(qrOption);
    final decoration = container.decoration as BoxDecoration;
    expect(decoration.border?.top.color, AppColors.primary);
  });
```

Add the required import at the top of `test/widget_test.dart`:

```dart
import 'package:smartbite_waiter/screens/paymentscreen.dart';
```

- [ ] **Step 3: Run tests**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +12: All tests passed!`

- [ ] **Step 4: Commit**

```bash
git add smartbite_frontend/lib/screens/paymentscreen.dart smartbite_frontend/test/widget_test.dart
git commit -m "Recolor Payment screen"
```

---

### Task 11: Recolor Payment Confirmation screen

**Files:**
- Modify: `smartbite_frontend/lib/screens/payment_confirmation_screen.dart`
- Modify: `smartbite_frontend/test/widget_test.dart`

**Interfaces:**
- Consumes: `AppColors` from Task 1.

- [ ] **Step 1: Add the import and apply the mapping**

```dart
import 'package:smartbite_waiter/theme/app_colors.dart';
```

```dart
// Summary card border, cash-field default border — identical literal reused:
const Color(0xFFE2E8F0)
// -> (every occurrence)
AppColors.border
```

```dart
// "Total Due" amount text color
color: Color(0xFF2D3748),
// ->
color: AppColors.textPrimary,
```

```dart
// Cash field focused border, "Change Due" positive-amount color, COMPLETE PAYMENT button —
// identical literal reused:
const Color(0xFF556B2F)
// -> (every occurrence, including the one inline in the ternary:
//     color: _change < 0 ? Colors.red : const Color(0xFF556B2F),)
AppColors.primary
```

- [ ] **Step 2: Add a widget test**

Append to `smartbite_frontend/test/widget_test.dart`:

```dart
  testWidgets('Payment Confirmation: sufficient cash shows change in the primary color', (WidgetTester tester) async {
    final order = {'id': '#ORD-9003', 'total': 10.00};

    await tester.pumpWidget(MaterialApp(
      home: PaymentConfirmationScreen(order: order, paymentMethod: 'Cash'),
    ));
    await tester.enterText(find.byType(TextField), '20');
    await tester.pump();

    final changeText = tester.widget<Text>(find.text('RM 10.00'));
    expect((changeText.style)?.color, AppColors.primary);
  });
```

Add the required import at the top of `test/widget_test.dart`:

```dart
import 'package:smartbite_waiter/screens/payment_confirmation_screen.dart';
```

- [ ] **Step 3: Run tests**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +13: All tests passed!`

- [ ] **Step 4: Commit**

```bash
git add smartbite_frontend/lib/screens/payment_confirmation_screen.dart smartbite_frontend/test/widget_test.dart
git commit -m "Recolor Payment Confirmation screen"
```

---

### Task 12: Recolor Receipt screen and style the wordmark

**Files:**
- Modify: `smartbite_frontend/lib/screens/receipt_screen.dart`
- Modify: `smartbite_frontend/test/widget_test.dart`

**Interfaces:**
- Consumes: `AppColors` from Task 1.

- [ ] **Step 1: Add the import and apply the mapping**

```dart
import 'package:smartbite_waiter/theme/app_colors.dart';
```

```dart
// SnackBar background on finish
backgroundColor: const Color(0xFF556B2F),
// -> (this and the two literal-value color pairs below, all identical AppColors.primary uses)
backgroundColor: AppColors.primary,
```

```dart
// Scaffold background
backgroundColor: const Color(0xFFF4F6F8),
// ->
backgroundColor: AppColors.background,
```

```dart
// The "SmartBite" wordmark text — already plain text, just style it to match
// the Login screen's wordmark treatment:
const Text(
  'SmartBite',
  textAlign: TextAlign.center,
  style: TextStyle(
    fontSize: 24,
    fontWeight: FontWeight.bold,
  ),
),
// ->
const Text(
  'SmartBite',
  textAlign: TextAlign.center,
  style: TextStyle(
    fontSize: 24,
    fontWeight: FontWeight.w800,
    color: AppColors.primary,
  ),
),
```

Find and apply the remaining two `Color(0xFFF7FEE7)` / `Color(0xFF556B2F)` pairs (the "requires receipt" toggle and the payment-method summary chip further down in the file) using the same `AppColors.surfaceTint` / `AppColors.primary` mapping as prior tasks.

- [ ] **Step 2: Add a widget test**

Append to `smartbite_frontend/test/widget_test.dart`:

```dart
  testWidgets('Receipt screen: wordmark is styled with the primary color', (WidgetTester tester) async {
    final order = {'id': '#ORD-9004', 'tableNumber': '5', 'itemsList': <Map<String, dynamic>>[]};

    await tester.pumpWidget(MaterialApp(
      home: ReceiptScreen(
        order: order,
        paymentMethod: 'Cash',
        amountPaid: 10.00,
        changeDue: 0.00,
      ),
    ));

    final wordmark = tester.widget<Text>(find.text('SmartBite'));
    expect((wordmark.style)?.color, AppColors.primary);
  });
```

Add the required import at the top of `test/widget_test.dart`:

```dart
import 'package:smartbite_waiter/screens/receipt_screen.dart';
```

- [ ] **Step 3: Run tests**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +14: All tests passed!`

- [ ] **Step 4: Commit**

```bash
git add smartbite_frontend/lib/screens/receipt_screen.dart smartbite_frontend/test/widget_test.dart
git commit -m "Recolor Receipt screen; style wordmark to match Login"
```

---

### Task 13: Final verification sweep

**Files:** none (verification only)

**Interfaces:** none — this task consumes the finished state of all prior tasks.

- [ ] **Step 1: Full analyze pass**

Run: `cd smartbite_frontend && flutter analyze`
Expected: no more than 18 issues total, all `info`-level (baseline), zero `error`-level. Confirm no new warnings were introduced by this plan's changes.

- [ ] **Step 2: Grep for any leftover old-palette hex codes**

Run: `cd smartbite_frontend && grep -rn "0xFFFFD500\|0xFF556B2F\|0xFF0D6EFD\|0xFFF4F6F8\|0xFF2D3748\|0xFFE2E8F0\|0xFFF7FEE7" lib/`
Expected: no output (empty). If anything matches, it's a missed occurrence from an earlier task — fix it and re-run.

- [ ] **Step 3: Grep for any leftover old status strings**

Run: `cd smartbite_frontend && grep -rn "'Pending'\|'Preparing'\|'Completed'" lib/`
Expected: no output (empty).

- [ ] **Step 4: Full test suite**

Run: `cd smartbite_frontend && flutter test`
Expected: `00:0X +14: All tests passed!` (1 from Task 1's fixed smoke test + 1 theme test + 10 per-screen tests + 3 order-status unit tests, minus any consolidation — exact count isn't the point, zero failures is)

- [ ] **Step 5: Manual click-through**

Run: `cd smartbite_frontend && flutter run -d chrome` (or an emulator)

Click through: Login → Home → New Order → Order Setup (select Dine-in, enter table 5) → Menu → tap an item, add to cart → Cart → PROCEED TO PAYMENT (from Order Detail via Order List, or directly) → Payment → toggle Split Payment on/off → Payment Method → NEXT → Payment Confirmation (Cash: enter an amount, verify Change Due) → COMPLETE PAYMENT → Receipt → toggle "requires receipt" → back to Home.

Confirm: no yellow/olive/blue visible anywhere, no logo image on Login, gradient header renders on Login and Home, Order List shows "Open"/"Paid" tabs only, Order Detail shows no "Estimated Preparation Time" banner and no edit/delete icons when opened with a `'Paid'` order.

This step has no pass/fail command output — record what you saw and flag anything that looks wrong before considering the plan complete.

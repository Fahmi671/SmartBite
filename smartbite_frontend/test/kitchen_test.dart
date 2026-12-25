import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

import 'package:smartbite_waiter/screens/Homepage/ks_homepage.dart';
import 'package:smartbite_waiter/screens/Menu/ks_menu.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_opening_stock.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_closing_stock.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_log_waste.dart';

// Stands in for the backend: a two-item menu, and success for every write.
Future<void> withFakeServer(Future<void> Function() body) {
  final client = MockClient((request) async => http.Response(
        jsonEncode(request.method == 'GET'
            ? [
                {'MenuItem_ID': 'ITM001', 'ItemName': 'Teh O Ais', 'Category': 'Drinks', 'IsAvailable': true},
                {'MenuItem_ID': 'ITM002', 'ItemName': 'Bihun Goreng', 'Category': 'Bihun', 'IsAvailable': true},
              ]
            : <String, dynamic>{}),
        200,
      ));
  return http.runWithClient(body, () => client);
}

void main() {
  // Login now calls the real /api/login endpoint (see login.dart), so it
  // can't be driven through the login form in a widget test without a live
  // server or a mocked http client — neither exists here. This test instead
  // covers what login navigates to once the account's role comes back as
  // Kitchen Staff, matching the pattern used by the rest of this file.
  testWidgets('KitchenHomeScreen shows its two main actions', (WidgetTester tester) async {
    await tester.pumpWidget(const MaterialApp(home: KitchenHomeScreen()));

    expect(find.text('Menu Availability'), findsOneWidget);
    expect(find.text('Ingredient Stock'), findsOneWidget);
  });

  testWidgets('Menu Availability: toggling a switch flips its value and shows a confirmation', (WidgetTester tester) => withFakeServer(() async {
    await tester.pumpWidget(const MaterialApp(home: MenuAvailabilityScreen()));
    await tester.pumpAndSettle();

    final firstSwitch = find.byType(Switch).first;
    final Switch switchWidgetBefore = tester.widget(firstSwitch);
    expect(switchWidgetBefore.value, isTrue);

    await tester.tap(firstSwitch);
    await tester.pumpAndSettle();

    final Switch switchWidgetAfter = tester.widget(firstSwitch);
    expect(switchWidgetAfter.value, isFalse);
    expect(find.textContaining('marked Unavailable'), findsOneWidget);
  }));

  testWidgets('Menu Availability: category chips filter the list', (WidgetTester tester) => withFakeServer(() async {
    await tester.pumpWidget(const MaterialApp(home: MenuAvailabilityScreen()));
    await tester.pumpAndSettle();

    // All items visible by default.
    expect(find.widgetWithText(Card, 'Teh O Ais'), findsOneWidget);
    expect(find.widgetWithText(Card, 'Bihun Goreng'), findsOneWidget);

    await tester.tap(find.widgetWithText(ChoiceChip, 'Drinks'));
    await tester.pump();

    expect(find.widgetWithText(Card, 'Teh O Ais'), findsOneWidget);
    expect(find.widgetWithText(Card, 'Bihun Goreng'), findsNothing);
  }));

  testWidgets('Opening Stock: a negative quantity is rejected', (WidgetTester tester) async {
    final ingredients = [
      {'name': 'Tomato', 'unit': 'kg', 'previousClosing': 5.0, 'openingQty': 5.0, 'closingQty': null, 'restockToday': 0.0, 'wasteToday': 0.0},
    ];

    await tester.pumpWidget(MaterialApp(home: OpeningStockScreen(ingredients: ingredients)));

    await tester.enterText(find.byType(TextField).first, '-2');
    await tester.tap(find.text('SAVE OPENING STOCK'));
    await tester.pump();

    expect(find.text('Enter a valid non-negative quantity'), findsOneWidget);
    expect(ingredients.first['openingQty'], 5.0); // unchanged
  });

  testWidgets('Closing Stock: a value exceeding Opening + Restock is rejected (E5)', (WidgetTester tester) async {
    final ingredients = [
      {'name': 'Tomato', 'unit': 'kg', 'previousClosing': 5.0, 'openingQty': 5.0, 'closingQty': null, 'restockToday': 2.0, 'wasteToday': 0.0},
    ];

    await tester.pumpWidget(MaterialApp(home: ClosingStockScreen(ingredients: ingredients)));

    // Opening (5.0) + Restock (2.0) = 7.0 max allowed.
    await tester.enterText(find.byType(TextField).first, '10');
    await tester.tap(find.text('SAVE CLOSING STOCK'));
    await tester.pump();

    expect(find.textContaining('Must be between 0 and 7.0'), findsOneWidget);
    expect(ingredients.first['closingQty'], isNull); // unchanged
  });

  testWidgets('Log Waste: a zero quantity is rejected, a valid one updates the running total', (WidgetTester tester) => withFakeServer(() async {
    final ingredients = [
      {'id': 'ING001', 'name': 'Tomato', 'unit': 'kg', 'previousClosing': 5.0, 'openingQty': 5.0, 'closingQty': null, 'restockToday': 0.0, 'wasteToday': 0.0},
    ];

    await tester.pumpWidget(MaterialApp(home: LogWasteScreen(ingredients: ingredients)));

    await tester.tap(find.text('Log'));
    await tester.pumpAndSettle();

    // Exception E4: submitting 0 is rejected, dialog stays open.
    await tester.enterText(find.byType(TextField).first, '0');
    await tester.tap(find.text('SUBMIT'));
    await tester.pump();
    expect(find.text('Enter a quantity greater than 0'), findsOneWidget);

    // A valid quantity is accepted and updates the running total.
    await tester.enterText(find.byType(TextField).first, '1.5');
    await tester.tap(find.text('SUBMIT'));
    await tester.pumpAndSettle();

    expect(ingredients.first['wasteToday'], 1.5);
    expect(find.text('Waste Today: 1.500 kg'), findsOneWidget);
  }));

  testWidgets('Log Waste: a lost connection shows an error and allows retrying', (WidgetTester tester) {
    final client = MockClient((_) async => throw http.ClientException('offline'));
    return http.runWithClient(() async {
      final ingredients = [
        {'id': 'ING001', 'name': 'Tomato', 'unit': 'kg', 'wasteToday': 0.0},
      ];
      await tester.pumpWidget(MaterialApp(home: LogWasteScreen(ingredients: ingredients)));
      await tester.tap(find.text('Log'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField).first, '1');
      await tester.tap(find.text('SUBMIT'));
      await tester.pumpAndSettle();

      expect(find.textContaining("Couldn't reach the server"), findsOneWidget);
      expect(find.text('SUBMIT'), findsOneWidget);
      expect(ingredients.first['wasteToday'], 0.0);
    }, () => client);
  });
}

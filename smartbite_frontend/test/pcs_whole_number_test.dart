import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_closing_stock.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_log_restock.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_log_waste.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_opening_stock.dart';

void main() {
  List<Map<String, dynamic>> ingredients() => [
        for (final (name, unit) in [('Telur', 'pcs'), ('Ayam', 'kg')])
          {'id': name, 'name': name, 'unit': unit, 'previousClosing': 57.0, 'previousClosingDate': '2026-10-25', 'openingQty': 57.0, 'closingQty': null, 'restockToday': 30.0, 'wasteToday': 2.0},
      ];
  String box(WidgetTester tester, int i) => tester.widget<TextField>(find.byType(TextField).at(i)).controller!.text;

  testWidgets('Opening: pcs are whole numbers, kg has 3 decimals', (tester) async {
    await tester.pumpWidget(MaterialApp(home: OpeningStockScreen(ingredients: ingredients())));
    expect([box(tester, 0), box(tester, 1)], ['57', '57.000']);
    expect(find.text('Last closing: 57 (25 Oct)'), findsOneWidget);
    await tester.enterText(find.byType(TextField).first, '56.5');
    await tester.enterText(find.byType(TextField).last, '56.5');
    await tester.tap(find.text('SAVE OPENING STOCK'));
    await tester.pump();
    expect(find.text('Enter a whole number'), findsOneWidget); // only for pcs
  });

  testWidgets('Closing: pcs are whole numbers, kg has 3 decimals', (tester) async {
    await tester.pumpWidget(MaterialApp(home: ClosingStockScreen(ingredients: ingredients())));
    expect(find.text('Opening 57 + Restock 30 − Waste 2 pcs'), findsOneWidget);
    expect(find.text('Opening 57.000 + Restock 30.000 − Waste 2.000 kg'), findsOneWidget);
    await tester.enterText(find.byType(TextField).first, '20.5');
    await tester.enterText(find.byType(TextField).last, '20.5');
    await tester.tap(find.text('SAVE CLOSING STOCK'));
    await tester.pump();
    expect(find.text('Enter a whole number'), findsOneWidget);
  });

  testWidgets('Restock and waste refuse half pieces', (tester) async {
    for (final (screen, total, button) in [
      (LogRestockScreen(ingredients: ingredients()), 'Restock Today: 30 pcs', 'SAVE'),
      (LogWasteScreen(ingredients: ingredients()), 'Waste Today: 2 pcs', 'SUBMIT'),
    ]) {
      await tester.pumpWidget(MaterialApp(key: ValueKey(button), home: screen));
      expect(find.text(total), findsOneWidget);
      await tester.tap(find.byWidgetPredicate((w) => w is ElevatedButton).first);
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField).first, '1.5');
      await tester.tap(find.text(button));
      await tester.pump();
      expect(find.text('Enter a whole number'), findsOneWidget);
    }
  });
}

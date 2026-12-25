import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_opening_stock.dart';

void main() {
  testWidgets('Opening starts from the last closing, and is empty when never counted', (tester) async {
    Map<String, dynamic> item(String name, double? closing, String? date) => {
          'id': name,
          'name': name,
          'unit': 'kg',
          'openingQty': null,
          'previousClosing': closing,
          'previousClosingDate': date,
        };
    await tester.pumpWidget(MaterialApp(
      home: OpeningStockScreen(ingredients: [item('Ayam', 4, '2026-10-25'), item('New', null, null)]),
    ));
    String box(int i) => tester.widget<TextField>(find.byType(TextField).at(i)).controller!.text;
    expect(box(0), '4.000');
    expect(find.text('Last closing: 4.000 (25 Oct)'), findsOneWidget);
    expect(box(1), '');
    expect(find.text('Never counted at closing'), findsOneWidget);

    await tester.tap(find.text('SAVE OPENING STOCK'));
    await tester.pump();
    expect(find.text('Fix the highlighted quantities before saving'), findsOneWidget);
  });
}

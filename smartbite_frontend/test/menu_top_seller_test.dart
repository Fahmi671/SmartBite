import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:smartbite_waiter/screens/Order/w_menu.dart';

Map<String, dynamic> item(String name, String category, int sold, {bool available = true}) => {
      'MenuItem_ID': name,
      'ItemName': name,
      'Category': category,
      'Price': '5.00',
      'IsAvailable': available,
      'TotalSold': sold,
      'Modifiers': <dynamic>[],
    };

void main() {
  testWidgets('Top sellers are pinned: 4 under All, 2 in a category', (tester) async {
    tester.view.physicalSize = const Size(800, 3000);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);

    final menu = [
      item('Air', 'Minuman', 0),
      item('Kopi', 'Minuman', 5),
      item('Mee A', 'Mee', 10),
      item('Mee B', 'Mee', 30),
      item('Mee C', 'Mee', 10),
      item('Mee D', 'Mee', 99, available: false),
      item('Teh', 'Minuman', 50),
    ];
    final client = MockClient((_) async => http.Response(jsonEncode(menu), 200));

    List<String> shown() => tester
        .widgetList<Text>(find.descendant(of: find.byType(Card), matching: find.byType(Text)))
        .map((t) => t.data!)
        .where((t) => t.startsWith('🔥') || menu.any((m) => m['ItemName'] == t))
        .toList();
    const badge = '🔥 Top Seller';

    await http.runWithClient(() async {
      await tester.pumpWidget(const MaterialApp(home: MenuScreen(orderType: 'Dine-in', tableNumber: '1')));
      await tester.pumpAndSettle();
      // Unavailable Mee D gets no badge and stays in its place, the 10-10 tie stays A-Z, and nothing is listed twice.
      expect(shown(), [badge, 'Teh', badge, 'Mee B', badge, 'Mee A', badge, 'Mee C', 'Air', 'Kopi', 'Mee D']);

      await tester.tap(find.widgetWithText(ChoiceChip, 'Mee'));
      await tester.pumpAndSettle();
      expect(shown(), [badge, 'Mee B', badge, 'Mee A', 'Mee C', 'Mee D']);

      // An item that was never sold gets no badge.
      await tester.tap(find.widgetWithText(ChoiceChip, 'Minuman'));
      await tester.pumpAndSettle();
      expect(shown(), [badge, 'Teh', badge, 'Kopi', 'Air']);
    }, () => client);
  });
}

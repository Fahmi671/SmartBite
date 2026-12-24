import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/screens/Homepage/w_homepage.dart';
import 'package:smartbite_waiter/screens/Order/w_menu.dart';
import 'package:smartbite_waiter/screens/Order/w_order_setup.dart';

void main() {
  final client = MockClient((_) async => http.Response(
        jsonEncode([
          {'MenuItem_ID': 'ITM1', 'ItemName': 'Mee Goreng', 'Category': 'Mee', 'Price': '5.00', 'IsAvailable': true, 'TotalSold': 0, 'Modifiers': <dynamic>[]},
        ]),
        200,
      ));

  void bigScreen(WidgetTester tester) {
    tester.view.physicalSize = const Size(900, 2600);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
  }

  testWidgets('Home shows the real employment type', (tester) async {
    bigScreen(tester);
    ApiClient.employmentType = 'Part-Time';
    addTearDown(() => ApiClient.employmentType = null);
    await tester.pumpWidget(const MaterialApp(home: HomeScreen()));
    expect(find.text('Part-Time'), findsOneWidget);
    expect(find.text('Full-Time'), findsNothing);
  });

  testWidgets('Table number takes digits only and cannot be 0', (tester) async {
    bigScreen(tester);
    await http.runWithClient(() async {
      await tester.pumpWidget(const MaterialApp(home: OrderSetupScreen()));
      for (final (typed, message) in [
        ('A', 'Please enter a Table Number for Dine-in'),
        ('0', 'Table Number must be 1 or more'),
      ]) {
        await tester.enterText(find.byType(TextField), typed);
        await tester.tap(find.text('PROCEED TO MENU'));
        await tester.pump();
        expect(find.text(message), findsOneWidget);
        ScaffoldMessenger.of(tester.element(find.byType(TextField))).clearSnackBars();
        await tester.pumpAndSettle();
      }
      await tester.enterText(find.byType(TextField), '-1.2');
      expect(tester.widget<TextField>(find.byType(TextField)).controller!.text, '12');
      await tester.tap(find.text('PROCEED TO MENU'));
      await tester.pumpAndSettle();
      expect(tester.widget<MenuScreen>(find.byType(MenuScreen)).tableNumber, '12');
    }, () => client);
  });

  testWidgets('Menu bar follows the cart after an item is removed', (tester) async {
    bigScreen(tester);
    Future<void> tap(Finder finder) async {
      await tester.tap(finder);
      await tester.pumpAndSettle();
    }

    await http.runWithClient(() async {
      await tester.pumpWidget(const MaterialApp(home: MenuScreen(orderType: 'DineIn', tableNumber: '1')));
      await tester.pumpAndSettle();
      for (var i = 0; i < 2; i++) {
        await tap(find.text('Mee Goreng'));
        await tap(find.textContaining('ADD TO CART'));
      }
      expect(find.text('2 items'), findsOneWidget);
      for (final left in ['1 items', null]) {
        await tap(find.text('VIEW CART'));
        await tap(find.text('Mee Goreng').last);
        await tap(find.text('REMOVE ITEM'));
        await tap(find.byType(BackButton));
        expect(find.text('VIEW CART'), left == null ? findsNothing : findsOneWidget);
        if (left != null) expect(find.text(left), findsOneWidget);
      }
    }, () => client);
  });
}

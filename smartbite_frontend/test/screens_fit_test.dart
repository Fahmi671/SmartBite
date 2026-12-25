import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/screens/Homepage/ks_homepage.dart';
import 'package:smartbite_waiter/screens/Homepage/w_homepage.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_ingredient_stock_main.dart';
import 'package:smartbite_waiter/screens/Order/w_cart.dart';
import 'package:smartbite_waiter/screens/Order/w_menu.dart';
import 'package:smartbite_waiter/screens/Order/w_order_list.dart';
import 'package:smartbite_waiter/screens/Payment/w_payment.dart';
import 'package:smartbite_waiter/screens/Payment/w_payment_confirmation.dart';
import 'package:smartbite_waiter/screens/Payment/w_receipt.dart';

// A widget that does not fit makes the test fail by itself.

final _order = {
  'Order_ID': 'ORD00001', 'OrderType': 'Takeaway', 'TableNumber': null, 'OrderStatus': 'Open',
  'SpecialRemark': 'Bungkus asing', 'TotalAmount': '1234.50', 'OrderDate': '2026-12-24', 'OrderTime': '20:30:00', 'ItemCount': 12,
};

http.Response _answer(http.Request request) {
  final path = request.url.path;
  final Object body = path.endsWith('/receipt')
      ? {
          'order': _order,
          'items': [{'ItemName': 'Nasi Goreng Kampung', 'Quantity': 2, 'Subtotal': '1234.50'}],
          'payment': {'PaymentMethod': 'Cash', 'AmountPaid': '1234.50', 'ChangeGiven': '0.50'},
          'itemizedPayment': true,
        }
      : path.endsWith('/orders')
          ? [_order]
          : path.endsWith('/menu-items')
              ? [{'MenuItem_ID': 'ITM001', 'ItemName': 'Nasi Goreng Kampung', 'Price': '1234.50', 'IsAvailable': true, 'Category': 'Nasi Goreng', 'Modifiers': []}, {'MenuItem_ID': 'ITM002', 'ItemName': 'Nasi Goreng Special', 'Price': '1234.50', 'IsAvailable': false, 'Category': 'Nasi Goreng', 'Modifiers': []}]
              : [];
  return http.Response(jsonEncode(body), 200);
}

void main() {
  // The normal test font is much wider than the font on a phone.
  setUpAll(() async {
    final fonts = '${Platform.environment['FLUTTER_ROOT']}/bin/cache/artifacts/material_fonts';
    final roboto = File('$fonts/roboto-regular.ttf').readAsBytesSync();
    await (FontLoader('Roboto')..addFont(Future.value(ByteData.sublistView(roboto)))).load();
  });

  final checkout = {
    'id': 'ORD00001', 'items': 1, 'total': 1234.5,
    'itemsList': [{'orderItemId': 'OIT00001', 'name': 'Nasi Goreng Kampung', 'quantity': 2, 'price': 1234.5}],
  };
  final screens = <String, Widget>{
    'waiter home': const HomeScreen(),
    'kitchen home': const KitchenHomeScreen(),
    'stock': const IngredientStockHubScreen(),
    'menu': const MenuScreen(orderType: 'DineIn', tableNumber: '12'),
    'cart': CartScreen(orderType: 'Takeaway', tableNumber: '', remarkController: TextEditingController(text: 'Bungkus asing'), cartItems: [
      {'item': {'ItemName': 'Nasi Goreng Kampung', 'Price': '7.00', 'Modifiers': []}, 'quantity': 2, 'modifiers': <String>[], 'remark': '', 'total': 1234.5},
    ]),
    'order list': const OrderListScreen(),
    'payment': PaymentScreen(order: checkout),
    'cash': PaymentConfirmationScreen(order: checkout, paymentMethod: 'Cash'),
    'receipt': const ReceiptScreen(orderId: 'ORD00001'),
  };

  for (final (size, textSize) in [(const Size(320, 568), 1.0), (const Size(360, 800), 1.3), (const Size(360, 800), 2.0)]) {
    testWidgets('Every screen fits on $size with text x$textSize', (tester) async {
      SharedPreferences.setMockInitialValues({});
      ApiClient.userName = 'Muhammad Hafizuddin Abdul Rahman';
      tester.view.physicalSize = size;
      tester.view.devicePixelRatio = 1;
      tester.platformDispatcher.textScaleFactorTestValue = textSize;
      addTearDown(tester.view.reset);
      addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);

      await http.runWithClient(() async {
        for (final MapEntry(key: name, value: screen) in screens.entries) {
          await tester.pumpWidget(const SizedBox());
          await tester.pumpWidget(MaterialApp(home: screen));
          await tester.pump(const Duration(seconds: 1));
          if (name == 'payment') {
            await tester.ensureVisible(find.byType(Switch));
            await tester.tap(find.byType(Switch));
            await tester.pump(const Duration(seconds: 1));
          }
          if (name == 'menu') {
            await tester.tap(find.text('Nasi Goreng Kampung').last);
            await tester.pumpAndSettle();
            await tester.tap(find.textContaining('ADD TO CART'));
            await tester.pumpAndSettle();
            expect(find.text('VIEW CART'), findsOneWidget);
          }
          expect(tester.takeException(), isNull, reason: name);
        }
        // Takeaway has no table, so the receipt does not mention one.
        expect(find.text('Order #ORD00001'), findsOneWidget);
        await tester.pumpWidget(const SizedBox());
      }, () => MockClient((request) async => _answer(request)));
    });
  }
}

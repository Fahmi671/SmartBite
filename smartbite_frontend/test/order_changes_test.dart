import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:smartbite_waiter/screens/Order/w_menu.dart';
import 'package:smartbite_waiter/screens/Order/w_order_details.dart';
import 'package:smartbite_waiter/services/kitchen_printing.dart';

Map<String, dynamic> menuItem(int n, {bool available = true}) => {
      'MenuItem_ID': 'ITM$n',
      'ItemName': 'Item $n',
      'Category': 'Mee',
      'Price': '5.00',
      'IsAvailable': available,
      'TotalSold': 0,
      'Modifiers': <dynamic>[],
    };

class FakeServer {
  List<int> items = [1, 2];
  bool item2Available = true;
  String? refuseWith;
  final saved = <Map<String, dynamic>>[];
  final otherWrites = <String>[];

  late final client = MockClient((request) async {
    final path = request.url.path;
    Object body;
    if (path.endsWith('/changes')) {
      if (refuseWith != null) return http.Response(jsonEncode({'message': refuseWith}), 422);
      final changes = jsonDecode(request.body) as Map<String, dynamic>;
      saved.add(changes);
      items.removeWhere((n) => (changes['remove'] as List).contains('OIT$n'));
      body = {
        'OrderStatus': 'Open',
        'Ticket': {'Title': 'KITCHEN TICKET', 'Subtitle': 'Order', 'Items': <dynamic>[]},
      };
    } else if (request.method != 'GET') {
      otherWrites.add('${request.method} $path');
      body = <String, dynamic>{};
    } else if (path.endsWith('/menu-items')) {
      body = [menuItem(1), menuItem(2, available: item2Available)];
    } else if (path.endsWith('/payment')) {
      body = {'AlreadyPaid': 0, 'HasUnallocatedPayments': false, 'Items': <dynamic>[]};
    } else {
      body = {
        'Order_ID': 'ORD1',
        'OrderStatus': items.isEmpty ? 'Cancelled' : 'Open',
        'OrderType': 'Dine-in',
        'OrderTime': '18:00:00',
        'TableNumber': 1,
        'TotalAmount': '${items.length * 5}',
        'Items': [
          for (final n in items)
            {
              'OrderItem_ID': 'OIT$n',
              'MenuItem_ID': 'ITM1',
              'ItemName': 'Ordered $n',
              'Category': 'Mee',
              'Quantity': 1,
              'Subtotal': '5.00',
              'Remark': null,
              'Modifiers': <dynamic>[],
            },
        ],
      };
    }
    return http.Response(jsonEncode(body), 200);
  });
}

void main() {
  Future<void> run(WidgetTester tester, FakeServer server, Widget screen, Future<void> Function() steps) async {
    tester.view.physicalSize = const Size(900, 2600);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    await http.runWithClient(() async {
      await tester.pumpWidget(MaterialApp(
        home: Builder(
          builder: (context) => TextButton(
            onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => screen)),
            child: const Text('HOME'),
          ),
        ),
      ));
      await tester.tap(find.text('HOME'));
      await tester.pumpAndSettle();
      await steps();
    }, () => server.client);
  }

  Future<void> tap(WidgetTester tester, Finder finder) async {
    await tester.tap(finder);
    await tester.pumpAndSettle();
  }

  const order = OrderDetailScreen(orderId: 'ORD1');
  final delete = find.byIcon(Icons.delete);

  testWidgets('Changes stay on the phone until saved, and leaving asks first', (tester) async {
    final server = FakeServer();
    await run(tester, server, order, () async {
      await tap(tester, delete.first);
      expect(find.text('RM 5.00'), findsNWidgets(2)); // the item left and the new total

      await tester.binding.handlePopRoute();
      await tester.pumpAndSettle();
      await tap(tester, find.text('GO BACK'));
      expect(find.text('SAVE CHANGES'), findsOneWidget);

      await tap(tester, find.byType(BackButton));
      await tap(tester, find.text('DISCARD'));
      expect(find.text('HOME'), findsOneWidget);
      expect(server.saved, isEmpty);
      expect(server.otherWrites, isEmpty);

      await tap(tester, find.text('HOME'));
      expect(find.text('Ordered 1'), findsOneWidget);
      expect(find.text('PROCEED TO PAYMENT'), findsOneWidget);
    });
  });

  testWidgets('Add, edit and remove are sent in one request', (tester) async {
    final server = FakeServer();
    await run(tester, server, order, () async {
      await tap(tester, delete.first);
      await tap(tester, find.text('Ordered 2'));
      await tap(tester, find.byIcon(Icons.add).last);
      await tap(tester, find.textContaining('SAVE CHANGES - RM'));
      await tap(tester, find.byIcon(Icons.add_circle_outline));
      await tap(tester, find.text('Item 2'));
      await tap(tester, find.textContaining('ADD TO CART'));
      await tap(tester, find.text('VIEW CART'));
      await tap(tester, find.text('ADD TO ORDER'));
      expect(server.saved, isEmpty);

      server.refuseWith = 'Item 2 is no longer available. Remove it to continue.';
      await tap(tester, find.text('SAVE CHANGES'));
      expect(find.text(server.refuseWith!), findsOneWidget);
      expect(find.text('Item 2'), findsOneWidget); // kept, so the waiter can remove it

      server.refuseWith = null;
      await tap(tester, find.text('SAVE CHANGES'));
      expect(find.text('Sent to kitchen printer'), findsOneWidget);
      expect(server.saved, [
        {
          'add': [
            {'menu_item_id': 'ITM2', 'quantity': 1, 'modifier_ids': <dynamic>[], 'remark': ''},
          ],
          'update': [
            {'order_item_id': 'OIT2', 'quantity': 2, 'modifier_ids': <dynamic>[], 'remark': ''},
          ],
          'remove': ['OIT1'],
        },
      ]);
      expect(server.otherWrites, isEmpty);
      await tap(tester, find.byTooltip('Close'));
      expect(find.text('PROCEED TO PAYMENT'), findsOneWidget);
    });
  });

  testWidgets('Removing every item asks to cancel, then shows Cancelled', (tester) async {
    final server = FakeServer();
    await run(tester, server, order, () async {
      await tap(tester, delete.first);
      await tap(tester, delete.first);
      await tap(tester, find.text('SAVE CHANGES'));
      await tap(tester, find.text('GO BACK'));
      expect(server.saved, isEmpty);

      await tap(tester, find.text('SAVE CHANGES'));
      await tap(tester, find.text('CANCEL ORDER'));
      await tap(tester, find.byTooltip('Close'));
      expect(server.saved.single['remove'], ['OIT1', 'OIT2']);
      expect(find.text('This order was cancelled.'), findsOneWidget);
      expect(find.text('VIEW RECEIPT'), findsNothing);
    });
  });

  testWidgets('An open menu greys out and blocks items the kitchen turns off', (tester) async {
    final server = FakeServer();
    await run(tester, server, const MenuScreen(orderType: 'Dine-in', tableNumber: '1'), () async {
      expect(find.text('Item 2'), findsOneWidget);
      server.item2Available = false;
      await tester.pump(const Duration(seconds: 10));
      await tester.pumpAndSettle();
      expect(find.text('Item 2'), findsOneWidget);
      expect(find.text('Unavailable'), findsOneWidget);
      await tap(tester, find.text('Item 2'));
      expect(find.textContaining('ADD TO CART'), findsNothing);
      await tap(tester, find.text('Item 1'));
      expect(find.textContaining('ADD TO CART'), findsOneWidget);
    });
  });

  test('Characters the printer cannot print become ?', () {
    expect(printableText('tak pedas 🌶 — “x”… é ’'), 'tak pedas ? ? ?x?? é ’');
  });
}

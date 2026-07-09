import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'package:smartbite_waiter/main.dart';
import 'package:smartbite_waiter/screens/orderdetailscreen.dart';
import 'package:smartbite_waiter/screens/receipt_screen.dart';
import 'package:smartbite_waiter/screens/cartscreen.dart';

void main() {
  testWidgets('App boots to the Login screen', (WidgetTester tester) async {
    await tester.pumpWidget(const SmartBiteWaiterApp());

    expect(find.text('User ID'), findsOneWidget);
    expect(find.text('Password'), findsOneWidget);
  });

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
    expect(find.text('PROCEED TO PAYMENT'), findsNothing);
    expect(find.text('This order has been paid in full.'), findsOneWidget);

    // Positive assertions: the body content must still be visible.
    expect(find.text('Order ${paidOrder['id']}'), findsOneWidget); // AppBar title
    expect(find.text('Order Type'), findsOneWidget); // Info card
    expect(find.text('Ordered Items'), findsOneWidget);
    expect(find.text('Nasi Goreng Kampung'), findsOneWidget); // dummy item
    expect(find.text('Total Amount'), findsOneWidget);
  });

  testWidgets('Order Detail: a Paid order can still open its Receipt', (WidgetTester tester) async {
    final paidOrder = {
      'id': '#ORD-9004',
      'table': '05',
      'type': 'Dine-in',
      'items': 2,
      'status': 'Paid',
      'time': '1:15 PM',
      'total': 21.00,
    };

    await tester.pumpWidget(MaterialApp(home: OrderDetailScreen(order: paidOrder)));

    expect(find.text('VIEW RECEIPT'), findsOneWidget);
    await tester.tap(find.text('VIEW RECEIPT'));
    await tester.pumpAndSettle();

    expect(find.byType(ReceiptScreen), findsOneWidget);
    expect(find.text('Nasi Goreng Kampung'), findsOneWidget);
    expect(find.text('Does the customer require a digital receipt?'), findsOneWidget);

    // Selecting "Yes" reveals the email field even though payment is already done.
    await tester.tap(find.text('Yes'));
    await tester.pump();
    expect(find.widgetWithText(TextField, 'Customer Email Address'), findsOneWidget);

    await tester.enterText(find.byType(TextField), 'customer@example.com');
    await tester.tap(find.text('SEND EMAIL'));
    await tester.pumpAndSettle();

    // Returns to Order Detail, not all the way back to Home.
    expect(find.byType(ReceiptScreen), findsNothing);
    expect(find.byType(OrderDetailScreen), findsOneWidget);
  });

  testWidgets('Order Detail: a split-paid order shows Payment History instead of one receipt', (WidgetTester tester) async {
    final splitPaidOrder = {
      'id': '#ORD-1040',
      'table': '04',
      'type': 'Dine-in',
      'items': 3,
      'status': 'Paid',
      'time': '12:10 PM',
      'total': 28.50,
      'payments': [
        {
          'method': 'Cash',
          'time': '12:08 PM',
          'items': [
            {'name': 'Nasi Goreng Kampung', 'quantity': 2, 'modifiers': <String>['Add Fried Egg'], 'price': 17.00},
            {'name': 'Teh O Ais', 'quantity': 2, 'modifiers': <String>[], 'price': 4.00},
          ],
        },
        {
          'method': 'QR Pay',
          'time': '12:10 PM',
          'items': [
            {'name': 'Bihun Tomyam', 'quantity': 1, 'modifiers': <String>['Extra Spicy'], 'price': 7.50},
          ],
        },
      ],
    };

    await tester.pumpWidget(MaterialApp(home: OrderDetailScreen(order: splitPaidOrder)));
    await tester.tap(find.text('VIEW RECEIPT'));
    await tester.pumpAndSettle();

    // The picker shows both transactions, not a single combined receipt.
    expect(find.byType(ReceiptScreen), findsNothing);
    expect(find.textContaining('Payment History'), findsOneWidget);
    expect(find.text('Payment 1 · Cash'), findsOneWidget);
    expect(find.text('Payment 2 · QR Pay'), findsOneWidget);
    expect(find.text('RM 21.00'), findsOneWidget); // Nasi Goreng Kampung (17.00) + Teh O Ais (4.00)
    // RM 7.50 also happens to be Bihun Tomyam's own line price in the order
    // body sitting behind this modal, so at least one match (not exactly
    // one) is the correct assertion here.
    expect(find.text('RM 7.50'), findsAtLeastNWidgets(1));

    // Viewing one payment shows only that transaction's items and method.
    await tester.tap(find.text('View').first);
    await tester.pumpAndSettle();

    expect(find.byType(ReceiptScreen), findsOneWidget);
    expect(find.text('Nasi Goreng Kampung'), findsOneWidget);
    expect(find.text('Teh O Ais'), findsOneWidget);
    expect(find.text('Bihun Tomyam'), findsNothing); // covered by the other payment
    expect(find.text('Paid by Cash'), findsOneWidget);
  });

  testWidgets('Order Detail: an Open order can proceed to payment', (WidgetTester tester) async {
    final openOrder = {
      'id': '#ORD-9002',
      'table': '03',
      'type': 'Dine-in',
      'items': 2,
      'status': 'Open',
      'time': '1:05 PM',
      'total': 21.00,
    };

    await tester.pumpWidget(MaterialApp(home: OrderDetailScreen(order: openOrder)));

    expect(find.text('PROCEED TO PAYMENT'), findsOneWidget);
  });

  testWidgets('Order Detail: deleting an item swaps PROCEED TO PAYMENT for SAVE CHANGES', (WidgetTester tester) async {
    final openOrder = {
      'id': '#ORD-9003',
      'table': '04',
      'type': 'Dine-in',
      'items': 2,
      'status': 'Open',
      'time': '1:10 PM',
      'total': 21.00,
    };

    await tester.pumpWidget(MaterialApp(home: OrderDetailScreen(order: openOrder)));
    await tester.tap(find.byIcon(Icons.delete).first);
    await tester.pump();

    expect(find.text('PROCEED TO PAYMENT'), findsNothing);
    expect(find.text('SAVE CHANGES'), findsOneWidget);
  });

  testWidgets('Order Detail: SAVE CHANGES after deleting an item prints a Correction Slip labelled CANCEL', (WidgetTester tester) async {
    final openOrder = {
      'id': '#ORD-9005',
      'table': '06',
      'type': 'Dine-in',
      'items': 2,
      'status': 'Open',
      'time': '1:20 PM',
      'total': 21.00,
    };

    await tester.pumpWidget(MaterialApp(home: OrderDetailScreen(order: openOrder)));

    // Delete the first item (Nasi Goreng Kampung).
    await tester.tap(find.byIcon(Icons.delete).first);
    await tester.pump();

    await tester.tap(find.text('SAVE CHANGES'));
    await tester.pumpAndSettle();

    expect(find.text('CORRECTION SLIP'), findsOneWidget);
    expect(find.text('CANCEL'), findsOneWidget);
    expect(find.text('Nasi Goreng Kampung'), findsOneWidget); // only on the ticket now, removed from the order body

    // The X in the corner dismisses the ticket.
    await tester.tap(find.byIcon(Icons.close));
    await tester.pumpAndSettle();
    expect(find.text('CORRECTION SLIP'), findsNothing);
  });

  testWidgets('Order Detail: SAVE CHANGES after editing an item prints a Correction Slip labelled UPDATE', (WidgetTester tester) async {
    final openOrder = {
      'id': '#ORD-9006',
      'table': '07',
      'type': 'Dine-in',
      'items': 2,
      'status': 'Open',
      'time': '1:25 PM',
      'total': 21.00,
    };

    await tester.pumpWidget(MaterialApp(home: OrderDetailScreen(order: openOrder)));

    await tester.tap(find.text('Nasi Goreng Kampung'));
    await tester.pumpAndSettle();
    await tester.tap(find.textContaining('SAVE CHANGES - RM'));
    await tester.pumpAndSettle();

    await tester.tap(find.text('SAVE CHANGES'));
    await tester.pumpAndSettle();

    expect(find.text('CORRECTION SLIP'), findsOneWidget);
    expect(find.text('UPDATE'), findsOneWidget);
  });

  testWidgets('Cart: SUBMIT ORDER prints a New Order kitchen ticket with a close button', (WidgetTester tester) async {
    final cartItems = [
      {
        'item': {'name': 'Nasi Goreng Kampung', 'price': 8.00},
        'quantity': 2,
        'modifiers': <String>['Add Fried Egg'],
        'remark': '',
        'total': 17.00,
      },
    ];

    await tester.pumpWidget(MaterialApp(
      home: CartScreen(cartItems: cartItems, orderType: 'Dine-in', tableNumber: '07'),
    ));

    await tester.tap(find.text('SUBMIT ORDER'));
    await tester.pumpAndSettle();

    expect(find.text('NEW ORDER TICKET'), findsOneWidget);
    expect(find.textContaining('Table 07'), findsOneWidget);

    await tester.tap(find.byIcon(Icons.close));
    await tester.pumpAndSettle();
    expect(find.text('NEW ORDER TICKET'), findsNothing);
  });
}

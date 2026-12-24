import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:smartbite_waiter/screens/Order/w_order_details.dart';
import 'package:smartbite_waiter/screens/Payment/w_payment.dart';
import 'package:smartbite_waiter/screens/Payment/w_payment_confirmation.dart';
import 'package:smartbite_waiter/screens/Payment/w_receipt.dart';

void main() {
  for (final action in ['complete', 'email', 'back', 'fully paid']) {
    testWidgets('After payment, $action returns to the correct screen', (tester) async {
      final fullyPaid = action == 'fully paid';
      final status = fullyPaid ? 'Paid' : 'Open';
      final order = {
        'Order_ID': 'ORD00001',
        'OrderStatus': status,
        'OrderType': 'Dine-in',
        'OrderDate': '2026-11-03',
        'OrderTime': '12:00:00',
        'TableNumber': 1,
        'TotalAmount': '20.00',
        'Items': [
          {
            'OrderItem_ID': 'OIT00001',
            'MenuItem_ID': 'ITM001',
            'ItemName': 'Rice',
            'Quantity': 2,
            'Subtotal': '20.00',
            'Modifiers': <dynamic>[],
          },
        ],
      };
      final payment = {
        'Payment_ID': 'PAY00001',
        'PaymentMethod': 'QR Pay',
        'AmountPaid': fullyPaid ? '20.00' : '10.00',
      };
      var paymentCount = 0;
      var emailCount = 0;
      final client = MockClient((request) async {
        final path = request.url.path;
        Object body;
        if (request.method == 'POST' && path.endsWith('/payments')) {
          paymentCount++;
          body = {
            'Payment': payment,
            'OrderStatus': status,
            'RemainingBalance': fullyPaid ? 0 : 10,
          };
        } else if (path.endsWith('/receipt/email')) {
          emailCount++;
          expect(jsonDecode(request.body)['email'], 'customer@example.com');
          expect(request.url.queryParameters['payment_id'], 'PAY00001');
          body = {'message': 'Receipt Sent'};
        } else if (path.endsWith('/receipt')) {
          body = {'order': order, 'items': order['Items'], 'payment': payment};
        } else if (path.endsWith('/qr-payment')) {
          body = {'QRImage': null};
        } else if (path.endsWith('/payment')) {
          body = {
            'AlreadyPaid': fullyPaid ? 20 : 10,
            'HasUnallocatedPayments': false,
            'Items': [
              {'OrderItem_ID': 'OIT00001', 'PaidQuantity': fullyPaid ? 2 : 1},
            ],
          };
        } else if (path.endsWith('/menu-items')) {
          body = <dynamic>[];
        } else if (path.endsWith('/payments')) {
          body = [payment];
        } else if (path.endsWith('/orders/ORD00001')) {
          body = order;
        } else {
          throw StateError('Unexpected request ${request.method} $path');
        }
        return http.Response(jsonEncode(body), 200, headers: {'content-type': 'application/json'});
      });

      await http.runWithClient(() async {
        await tester.pumpWidget(MaterialApp(
          home: Scaffold(
            body: Builder(builder: (context) => TextButton(
              onPressed: () => Navigator.of(context).push(MaterialPageRoute(
                builder: (checkoutContext) => Scaffold(
                  body: TextButton(
                    onPressed: () => Navigator.of(checkoutContext).push(MaterialPageRoute(
                      builder: (_) => PaymentConfirmationScreen(
                        order: const {'id': 'ORD00001', 'total': 20.0},
                        paymentMethod: 'QR Pay',
                        amountToPay: fullyPaid ? 20 : 10,
                      ),
                    )),
                    child: const Text('Submit split payment'),
                  ),
                ),
              )),
              child: const Text('Homepage'),
            )),
          ),
        ));
        await tester.tap(find.text('Homepage'));
        await tester.pumpAndSettle();
        await tester.tap(find.text('Submit split payment'));
        await tester.pumpAndSettle();
        await tester.tap(find.text('COMPLETE PAYMENT'));
        await tester.pumpAndSettle();
        expect(find.byType(ReceiptScreen), findsOneWidget);
        expect(paymentCount, 1);

        if (action == 'back') {
          await tester.binding.handlePopRoute();
        } else {
          await tester.ensureVisible(find.text(action == 'email' ? 'Yes' : 'No'));
          await tester.tap(find.text(action == 'email' ? 'Yes' : 'No'));
          await tester.pumpAndSettle();
          if (action == 'email') {
            await tester.enterText(find.byType(TextField), 'customer@example.com');
          }
          await tester.tap(find.text(action == 'email' ? 'SEND & COMPLETED' : 'COMPLETED'));
        }
        await tester.pumpAndSettle();

        if (fullyPaid) {
          expect(find.text('Homepage'), findsOneWidget);
          expect(find.byType(OrderDetailScreen), findsNothing);
        } else {
          expect(find.byType(OrderDetailScreen), findsOneWidget);
          await tester.scrollUntilVisible(
            find.text('Remaining balance'), 250,
            scrollable: find.byType(Scrollable).first,
          );
          expect(find.text('Already paid'), findsOneWidget);
          expect(find.text('RM 10.00'), findsNWidgets(2));
          await tester.tap(find.text('PROCEED TO PAYMENT'));
          await tester.pumpAndSettle();
          expect(tester.widget<PaymentScreen>(find.byType(PaymentScreen)).order['total'], 10.0);
          // Back cannot return to the completed payment form.
          await tester.binding.handlePopRoute();
          await tester.pumpAndSettle();
          await tester.binding.handlePopRoute();
          await tester.pumpAndSettle();
          expect(find.text('Homepage'), findsOneWidget);
          expect(find.byType(PaymentConfirmationScreen), findsNothing);
        }
        expect(emailCount, action == 'email' ? 1 : 0);
        expect(paymentCount, 1);
      }, () => client);
    });
  }
}

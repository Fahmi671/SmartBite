import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/screens/Auth/login.dart';
import 'package:smartbite_waiter/screens/Homepage/ks_homepage.dart';
import 'package:smartbite_waiter/screens/Homepage/w_homepage.dart';
import 'package:smartbite_waiter/screens/Order/w_menu.dart';
import 'package:smartbite_waiter/services/kitchen_printing.dart';

void main() {
  setUp(() => SharedPreferences.setMockInitialValues({}));
  tearDown(() => ApiClient.setToken(null));

  Future<void> tap(WidgetTester tester, Finder finder) async {
    await tester.tap(finder);
    await tester.pumpAndSettle();
  }

  for (final (name, home) in [('Waiter', const HomeScreen()), ('Kitchen', const KitchenHomeScreen())]) {
    testWidgets('$name is asked before logging out', (tester) async {
      var logouts = 0;
      final client = MockClient((request) async {
        if (request.url.path.endsWith('/logout')) logouts++;
        return http.Response(request.url.path.endsWith('/pending') ? '[]' : '{}', 200);
      });
      await http.runWithClient(() async {
        ApiClient.setToken('token');
        await tester.pumpWidget(MaterialApp(home: home));
        await tester.pump();
        await tap(tester, find.byTooltip('Log Out'));
        expect(find.text('Log Out?'), findsOneWidget);
        await tap(tester, find.text('GO BACK'));
        expect((logouts, ApiClient.token), (0, 'token'));
        expect(find.byType(LoginScreen), findsNothing);

        await tap(tester, find.byTooltip('Log Out'));
        await tap(tester, find.text('LOG OUT'));
        expect((logouts, ApiClient.token), (1, null));
        expect(find.byType(LoginScreen), findsOneWidget);
      }, () => client);
    });
  }

  testWidgets('The order remark is kept, sent and shown on the ticket', (tester) async {
    tester.view.physicalSize = const Size(800, 2000);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    Map<String, dynamic>? sent;
    final client = MockClient((request) async {
      final path = request.url.path;
      Object body = [
        {'MenuItem_ID': 'ITM1', 'ItemName': 'Mee Goreng', 'Category': 'Mee', 'Price': '5.00', 'IsAvailable': true, 'TotalSold': 0, 'Modifiers': <dynamic>[]},
      ];
      if (path.endsWith('/orders')) {
        sent = jsonDecode(request.body) as Map<String, dynamic>;
        body = {'Order_ID': 'ORD00001'};
      } else if (path.endsWith('/print-jobs')) {
        body = {'Items': (jsonDecode(request.body) as Map)['items']};
      }
      return http.Response(jsonEncode(body), 200);
    });
    final box = find.byType(TextField);

    Future<void> open(bool adding) async {
      await tester.pumpWidget(MaterialApp(key: ValueKey(adding), home: MenuScreen(orderType: 'DineIn', tableNumber: '1', isAddingToExisting: adding)));
      await tester.pumpAndSettle();
      await tap(tester, find.text('Mee Goreng'));
      await tap(tester, find.textContaining('ADD TO CART'));
      await tap(tester, find.text('VIEW CART'));
    }

    await http.runWithClient(() async {
      await open(true);
      expect(box, findsNothing); // the order was already sent

      await open(false);
      await tester.enterText(box, ' Bungkus asing ');
      await tap(tester, find.byType(BackButton)); // back for more items
      await tap(tester, find.text('VIEW CART'));
      expect(find.text(' Bungkus asing '), findsOneWidget);
      await tester.tap(find.text('SUBMIT ORDER'));
      for (var i = 0; i < 5; i++) {
        await tester.pump(const Duration(milliseconds: 300)); // the button keeps loading behind the ticket
      }
      expect(sent!['special_remark'], 'Bungkus asing');
      expect(find.text('ORDER NOTE: Bungkus asing'), findsOneWidget);
    }, () => client);
  });

  testWidgets('Both halves of the printed ticket carry the order remark', (tester) async {
    Future<String> paper(String? remark) async => latin1.decode(await ticketBytes({
          'Title': 'NEW ORDER TICKET',
          'Subtitle': 'Order ORD00001',
          'Remark': remark,
          'Items': [
            {'name': 'Mee Goreng', 'category': 'Mee', 'quantity': 1},
            {'name': 'Teh Ais', 'category': 'Minuman', 'quantity': 1},
          ],
        }));
    await tester.runAsync(() async {
      expect('ORDER NOTE: Bungkus asing'.allMatches(await paper('Bungkus asing')).length, 2);
      expect(await paper(null), isNot(contains('ORDER NOTE')));
    });
  });
}

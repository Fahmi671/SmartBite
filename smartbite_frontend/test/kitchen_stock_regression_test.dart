import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:smartbite_waiter/screens/Homepage/ks_homepage.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_closing_stock.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_ingredient_stock_main.dart';

void main() {
  testWidgets('Printer queue polling continues while another kitchen screen is open', (tester) async {
    var polls = 0;
    final client = MockClient((request) async {
      if (request.url.path.endsWith('/print-jobs/pending')) {
        polls++;
        if (polls == 1) throw http.ClientException('Temporary connection failure');
      }
      return http.Response('[]', 200);
    });
    await http.runWithClient(() async {
      await tester.pumpWidget(const MaterialApp(home: KitchenHomeScreen()));
      await tester.tap(find.text('Menu Availability'));
      await tester.pumpAndSettle();
      await tester.pump(const Duration(seconds: 5));
      await tester.pump();
      expect(polls, 1);
      await tester.pump(const Duration(seconds: 5));
      await tester.pump();
      expect(polls, 2);
      await tester.binding.handlePopRoute();
      await tester.pumpAndSettle();
      await tester.tap(find.text('Ingredient Stock'));
      await tester.pumpAndSettle();
      await tester.pump(const Duration(seconds: 5));
      await tester.pump();
      expect(polls, 3);
      // Leaving the kitchen disposes its polling timer.
      await tester.pumpWidget(const MaterialApp(home: SizedBox()));
      await tester.pump(const Duration(seconds: 5));
      expect(polls, 3);
    }, () => client);
  });

  testWidgets('Opening prefill must be saved and closing accounts for waste', (tester) async {
    var openingSaved = false;
    var closingRequests = 0;
    final client = MockClient((request) async {
      Object response;
      if (request.url.path.endsWith('/ingredients')) {
        response = [{
          'Ingredient_ID': 'ING001', 'IngredientName': 'Rice', 'UnitOfMeasure': 'kg',
          'previousClosing': 10, 'openingQty': openingSaved ? 10 : null,
          'closingQty': null, 'restockToday': 0, 'wasteToday': 5,
        }];
      } else if (request.url.path.endsWith('/stock/opening')) {
        expect(jsonDecode(request.body)['entries'][0]['quantity'], 10);
        openingSaved = true;
        response = {'message': 'Saved'};
      } else if (request.url.path.endsWith('/stock/closing')) {
        closingRequests++;
        expect(jsonDecode(request.body)['entries'][0]['quantity'], 5);
        response = {'consumption': {'ING001': 0}};
      } else {
        throw StateError('Unexpected request ${request.url.path}');
      }
      return http.Response(jsonEncode(response), 200);
    });
    await http.runWithClient(() async {
      await tester.pumpWidget(const MaterialApp(home: IngredientStockHubScreen()));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Closing Stock'));
      await tester.pumpAndSettle();
      expect(find.byType(ClosingStockScreen), findsNothing);
      expect(find.text("Save today's opening stock before entering closing stock."), findsOneWidget);
      await tester.tap(find.text('Opening Stock'));
      await tester.pumpAndSettle();
      expect(tester.widget<TextField>(find.byType(TextField)).controller!.text, '10.000');
      await tester.tap(find.text('SAVE OPENING STOCK'));
      await tester.pumpAndSettle();
      await tester.binding.handlePopRoute();
      await tester.pumpAndSettle();
      await tester.tap(find.text('Closing Stock'));
      await tester.pumpAndSettle();
      expect(tester.widget<TextField>(find.byType(TextField)).controller!.text, '5.000');
      await tester.enterText(find.byType(TextField), '8');
      await tester.tap(find.text('SAVE CLOSING STOCK'));
      await tester.pumpAndSettle();
      expect(find.text('Must be between 0 and 5.000 after waste'), findsOneWidget);
      expect(closingRequests, 0);
      await tester.enterText(find.byType(TextField), '5');
      await tester.tap(find.text('SAVE CLOSING STOCK'));
      await tester.pumpAndSettle();
      expect(find.text('Closing Stock Saved'), findsOneWidget);
      expect(closingRequests, 1);
    }, () => client);
  });

  testWidgets('Closing screen rejects an unsaved opening when opened directly', (tester) async {
    await tester.pumpWidget(MaterialApp(home: ClosingStockScreen(ingredients: [{
      'id': 'ING001', 'name': 'Rice', 'unit': 'kg', 'openingQty': null,
      'closingQty': null, 'restockToday': 0, 'wasteToday': 0,
    }])));
    await tester.enterText(find.byType(TextField), '0');
    await tester.tap(find.text('SAVE CLOSING STOCK'));
    await tester.pumpAndSettle();
    expect(find.text('Save opening stock first'), findsOneWidget);
  });
}

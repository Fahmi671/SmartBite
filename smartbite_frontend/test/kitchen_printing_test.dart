import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/main.dart';
import 'package:smartbite_waiter/screens/Auth/login.dart';
import 'package:smartbite_waiter/screens/Homepage/ks_homepage.dart';
import 'package:smartbite_waiter/services/kitchen_printing.dart';

class FakeServer {
  final waiting = ['A', 'B', 'C'];
  int status = 200;
  bool canMark = true;

  late final client = MockClient((request) async {
    if (status != 200) return http.Response('{"message": "no"}', status);
    if (request.url.path.endsWith('/mark-printed')) {
      if (!canMark) throw http.ClientException('offline');
      waiting.remove(request.url.pathSegments[2]);
      return http.Response('{}', 200);
    }
    return http.Response(
      jsonEncode([for (final id in waiting) {'Print_ID': id, 'Title': 'Ticket $id', 'Items': <dynamic>[]}]),
      200,
    );
  });
}

void main() {
  setUp(() => SharedPreferences.setMockInitialValues({}));
  tearDown(() => ApiClient.setToken(null));

  test('Prints in order, and tickets wait while the printer is off', () async {
    final server = FakeServer();
    final paper = <String>[];
    var printerOn = true;
    final poller = PrintPoller(printTicket: (job) async {
      if (!printerOn) return false;
      paper.add(job['Print_ID'] as String);
      if (paper.length == 1) printerOn = false; // stops after the first ticket
      return true;
    });

    await http.runWithClient(() async {
      final first = await poller.poll();
      expect(first!.toMap(), {'waiting': 2, 'printed': ['Ticket A'], 'signedOut': false});
      expect((await poller.poll())!.waiting, 2);
      printerOn = true;
      final last = await poller.poll();
      expect(last!.toMap(), {'waiting': 0, 'printed': ['Ticket B', 'Ticket C'], 'signedOut': false});
      expect(paper, ['A', 'B', 'C']);
      expect(PrintStatus.fromMap(last.toMap()).printed, last.printed);
    }, () => server.client);
  });

  test('A ticket is not printed twice when the server was not told', () async {
    final server = FakeServer()..canMark = false;
    final paper = <String>[];
    final poller = PrintPoller(printTicket: (job) async {
      paper.add(job['Print_ID'] as String);
      return true;
    });
    await http.runWithClient(() async {
      expect((await poller.poll())!.waiting, 0);
      await poller.poll();
      server.canMark = true;
      await poller.poll();
      expect(paper, ['A', 'B', 'C']);
      expect(server.waiting, isEmpty);
    }, () => server.client);
  });

  test('Only an ended login signs out', () async {
    final server = FakeServer();
    final poller = PrintPoller(printTicket: (_) async => true);
    await http.runWithClient(() async {
      server.status = 500;
      expect(await poller.poll(), isNull);
      server.status = 401;
      expect((await poller.poll())!.signedOut, isTrue);
    }, () => server.client);
  });

  test('Kitchen login is remembered until it is cleared', () async {
    expect(await KitchenSession.restore(), isFalse);
    ApiClient.setToken('secret');
    ApiClient.userName = 'Cook';
    await KitchenSession.save();
    ApiClient.setToken(null);
    ApiClient.userName = null;
    expect(await KitchenSession.restore(), isTrue);
    expect((ApiClient.token, ApiClient.userName, ApiClient.role), ('secret', 'Cook', 'KitchenStaff'));
    await KitchenSession.clear();
    expect(await KitchenSession.restore(), isFalse);
  });

  testWidgets('Reopening the app goes to the kitchen, warns about waiting tickets, and an ended login goes to login', (tester) async {
    tester.view.physicalSize = const Size(900, 2000);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);
    final server = FakeServer();
    await http.runWithClient(() async {
      await tester.pumpWidget(const SmartBiteWaiterApp(kitchenSignedIn: true));
      expect(find.byType(KitchenHomeScreen), findsOneWidget);
      expect(find.textContaining('waiting to print'), findsNothing);

      // No printer is available in a test, so the tickets wait.
      await tester.runAsync(() async {
        await tester.pump(pollEvery);
        await Future<void>.delayed(const Duration(milliseconds: 200));
      });
      await tester.pump();
      expect(find.text('3 ticket(s) waiting to print'), findsOneWidget);

      server.status = 401;
      await tester.runAsync(() async {
        await tester.pump(pollEvery);
        await Future<void>.delayed(const Duration(milliseconds: 200));
      });
      await tester.pumpAndSettle();
      expect(find.byType(LoginScreen), findsOneWidget);
      expect(find.text('Your login has ended. Log in again to keep printing.'), findsOneWidget);
    }, () => server.client);
  });
}

import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/screens/Auth/login.dart';

void main() {
  testWidgets('The app uses the live server, and staff cannot change it', (tester) async {
    expect(ApiConfig.baseUrl, 'https://smartbite.my/api');
    await tester.pumpWidget(const MaterialApp(home: LoginScreen()));
    expect(find.text('LOGIN'), findsOneWidget);
    expect(find.text('Server address'), findsNothing);
  });

  test('Sending again after no answer uses the same id, so it is not saved twice', () async {
    final ids = <String>[];
    var answer = 0; // 0 = no answer
    final client = MockClient((request) async {
      ids.add(request.headers['X-Request-Id']!);
      if (answer == 0) throw http.ClientException('no answer');
      return http.Response(jsonEncode({}), answer);
    });

    await http.runWithClient(() async {
      Future<void> restock(int quantity) async {
        try {
          await ApiClient.post('/stock/restock', {'quantity': quantity});
        } on OrderServiceException {
          // The staff member sees "try again".
        }
      }

      await restock(5);
      answer = 500;
      await restock(5);
      answer = 200;
      await restock(5); // now it is saved
      expect(ids.toSet(), hasLength(1));

      await restock(5); // a real second restock of the same amount
      await restock(6);
      expect(ids.toSet(), hasLength(3));
    }, () => client);
  });
}

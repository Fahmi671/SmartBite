import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/screens/Auth/login.dart';

void main() {
  setUp(() async {
    SharedPreferences.setMockInitialValues({});
    await ApiConfig.load();
  });

  test('The server address can be typed in short, is remembered, and can be reset', () async {
    final builtIn = ApiConfig.host;
    await ApiConfig.save(' 192.168.1.20 ');
    expect(ApiConfig.host, 'http://192.168.1.20:8000');
    await ApiConfig.save('192.168.1.20:9000');
    expect(ApiConfig.host, 'http://192.168.1.20:9000');
    await ApiConfig.save('https://smartbite.example/');
    expect(ApiConfig.baseUrl, 'https://smartbite.example/api');

    ApiConfig.host = 'forgotten';
    await ApiConfig.load(); // the app was opened again
    expect(ApiConfig.host, 'https://smartbite.example');

    await ApiConfig.save('');
    expect(ApiConfig.host, builtIn);
    await ApiConfig.load();
    expect(ApiConfig.host, builtIn);
  });

  testWidgets('Staff can change the server address on the login screen', (tester) async {
    await tester.pumpWidget(const MaterialApp(home: LoginScreen()));
    await tester.ensureVisible(find.text('Server address'));
    await tester.tap(find.text('Server address'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextFormField), '10.0.0.5');
    await tester.tap(find.text('SAVE'));
    await tester.pumpAndSettle();
    expect(ApiConfig.host, 'http://10.0.0.5:8000');
    expect(find.text('Server address: http://10.0.0.5:8000'), findsOneWidget);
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

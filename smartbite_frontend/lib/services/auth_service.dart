import 'dart:convert';
import 'package:smartbite_waiter/config/api.dart';

// Handles login and logout for Waiter and Kitchen Staff accounts.
class AuthService {
  AuthService._();

  static String? token;
  static String? role;

  static Future<String?> login(String userId, String password) async {
    final response = await ApiClient.post('/login', {'user_id': userId, 'password': password});
    final body = jsonDecode(response.body) as Map<String, dynamic>;

    if (response.statusCode != 200) {
      return body['message'] as String? ?? 'Login failed.';
    }

    token = body['token'] as String;
    role = body['role'] as String;
    ApiClient.setToken(token);
    return null; // no error
  }

  static Future<void> logout() async {
    if (token == null) return;

    await ApiClient.post('/logout');

    token = null;
    role = null;
    ApiClient.setToken(null);
  }
}

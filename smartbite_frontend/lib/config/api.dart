import 'dart:async';
import 'dart:convert';
import 'dart:math';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

/// The address of the backend.
class ApiConfig {
  ApiConfig._();

  // Used until staff save another address with "Server address" on the login screen.
  static const _builtIn = String.fromEnvironment('API_HOST', defaultValue: 'http://10.220.48.199:8000');
  static const _prefsKey = 'server_address';

  static String host = _builtIn;
  static String get baseUrl => '$host/api';

  /// Reads the saved address. The kitchen printing service needs this too, because it runs on its own.
  static Future<void> load() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.reload();
    host = prefs.getString(_prefsKey) ?? _builtIn;
  }

  /// Saves the address typed by staff. Blank goes back to the built-in one.
  static Future<void> save(String typed) async {
    final address = typed.trim().replaceFirst(RegExp(r'/+$'), '');
    final prefs = await SharedPreferences.getInstance();
    if (address.isEmpty) {
      await prefs.remove(_prefsKey);
      host = _builtIn;
      return;
    }
    // A PC address such as 10.220.48.199 is enough: the rest is added here.
    host = address.contains('://') ? address : 'http://$address${address.contains(':') ? '' : ':8000'}';
    await prefs.setString(_prefsKey, host);
  }
}

// Thrown by ApiClient.decode/decodeList on a non-2xx backend response.
class OrderServiceException implements Exception {
  final String message;
  final int statusCode;
  OrderServiceException(this.message, this.statusCode);
  @override
  String toString() => message;
}

// Wraps http.* with the base URL, JSON headers, and bearer token.
class ApiClient {
  ApiClient._();

  static String? _token;
  static String? role;
  static String? userName;
  static String? employmentType; // Full-Time or Part-Time, waiters only

  /// The staff member's own name, without the "bin" or "binti" part.
  static String get greetingName {
    final name = userName?.trim() ?? '';
    if (name.isEmpty) return 'Staff';
    return name.replaceFirst(RegExp(r'\s+(?:bin|binti)\b.*$', caseSensitive: false), '').trim();
  }

  static String? get token => _token;

  static void setToken(String? token) {
    _token = token;
  }

  /// Logs out on the server and forgets the login on this phone.
  static Future<void> logout() async {
    if (_token != null) {
      try {
        await post('/logout');
      } on OrderServiceException {
        // Still clear the local session if the server can't be reached.
      }
    }
    role = null;
    userName = null;
    employmentType = null;
    setToken(null);
  }

  /// Decodes a JSON response, throwing OrderServiceException on failure.
  static Map<String, dynamic> decode(http.Response response) {
    final body = response.body.isEmpty ? <String, dynamic>{} : jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw OrderServiceException(body['message'] as String? ?? 'Something went wrong.', response.statusCode);
    }
    return body;
  }

  /// The same as decode, for a response that is a list.
  static List<dynamic> decodeList(http.Response response) {
    if (response.statusCode < 200 || response.statusCode >= 300) {
      final body = response.body.isEmpty ? {} : jsonDecode(response.body) as Map<String, dynamic>;
      throw OrderServiceException(body['message'] as String? ?? 'Something went wrong.', response.statusCode);
    }
    return jsonDecode(response.body) as List<dynamic>;
  }

  static const Duration _timeout = Duration(seconds: 30);

  static Map<String, String> get _headers => {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        if (_token != null) 'Authorization': 'Bearer $_token',
      };

  // Fails with a normal OrderServiceException instead of hanging the screen
  // forever when the backend is slow or unreachable.
  static Future<http.Response> _send(Future<http.Response> request) async {
    try {
      return await request.timeout(_timeout);
    } on TimeoutException {
      throw OrderServiceException('The server took too long to respond. Please try again.', 408);
    } on http.ClientException {
      throw OrderServiceException("Couldn't reach the server. Check your connection and try again.", 503);
    }
  }

  static Future<http.Response> get(String path) {
    return _send(http.get(Uri.parse('${ApiConfig.baseUrl}$path'), headers: _headers));
  }

  static Future<http.Response> post(String path, [Map<String, dynamic>? body]) => _save(http.post, path, body);

  static Future<http.Response> patch(String path, [Map<String, dynamic>? body]) => _save(http.patch, path, body);

  // The ids of saves that got no answer. Sending the same thing again uses the same id,
  // so the server knows it is a repeat and does not save it twice (SaveOnce.php).
  static final Map<String, String> _unanswered = {};

  static Future<http.Response> _save(
    Future<http.Response> Function(Uri url, {Map<String, String>? headers, Object? body}) send,
    String path,
    Map<String, dynamic>? body,
  ) async {
    final json = body == null ? null : jsonEncode(body);
    final key = '$path $json';
    final id = _unanswered[key] ??= '${DateTime.now().microsecondsSinceEpoch}-${Random().nextInt(1000000)}';
    final response = await _send(send(
      Uri.parse('${ApiConfig.baseUrl}$path'),
      headers: {..._headers, 'X-Request-Id': id},
      body: json,
    ));
    if (response.statusCode < 500) _unanswered.remove(key);
    return response;
  }
}

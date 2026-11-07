import 'dart:async';
import 'dart:convert';
import 'package:http/http.dart' as http;

class ApiConfig {
  ApiConfig._();

  // Base URL for the backend API.
  static const String baseUrl = 'http://10.84.193.199:8000/api';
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

  static String get greetingName {
    final name = userName?.trim() ?? '';
    if (name.isEmpty) return 'Staff';
    return name.replaceFirst(RegExp(r'\s+(?:bin|binti)\b.*$', caseSensitive: false), '').trim();
  }

  static void setToken(String? token) {
    _token = token;
  }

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
    }
  }

  static Future<http.Response> get(String path) {
    return _send(http.get(Uri.parse('${ApiConfig.baseUrl}$path'), headers: _headers));
  }

  static Future<http.Response> post(String path, [Map<String, dynamic>? body]) {
    return _send(http.post(
      Uri.parse('${ApiConfig.baseUrl}$path'),
      headers: _headers,
      body: body == null ? null : jsonEncode(body),
    ));
  }

  static Future<http.Response> put(String path, [Map<String, dynamic>? body]) {
    return _send(http.put(
      Uri.parse('${ApiConfig.baseUrl}$path'),
      headers: _headers,
      body: body == null ? null : jsonEncode(body),
    ));
  }

  static Future<http.Response> patch(String path, [Map<String, dynamic>? body]) {
    return _send(http.patch(
      Uri.parse('${ApiConfig.baseUrl}$path'),
      headers: _headers,
      body: body == null ? null : jsonEncode(body),
    ));
  }

  static Future<http.Response> delete(String path) {
    return _send(http.delete(Uri.parse('${ApiConfig.baseUrl}$path'), headers: _headers));
  }
}

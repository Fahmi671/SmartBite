import 'dart:convert';
import 'package:http/http.dart' as http;

class ApiConfig {
  ApiConfig._();

  // Base URL for the backend API.
  static const String baseUrl = 'http://192.168.1.176:8000/api';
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

  static void setToken(String? token) {
    _token = token;
  }

  static Future<void> logout() async {
    if (_token == null) return;
    await post('/logout');
    role = null;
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

  static Map<String, String> get _headers => {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        if (_token != null) 'Authorization': 'Bearer $_token',
      };

  static Future<http.Response> get(String path) {
    return http.get(Uri.parse('${ApiConfig.baseUrl}$path'), headers: _headers);
  }

  static Future<http.Response> post(String path, [Map<String, dynamic>? body]) {
    return http.post(
      Uri.parse('${ApiConfig.baseUrl}$path'),
      headers: _headers,
      body: body == null ? null : jsonEncode(body),
    );
  }

  static Future<http.Response> put(String path, [Map<String, dynamic>? body]) {
    return http.put(
      Uri.parse('${ApiConfig.baseUrl}$path'),
      headers: _headers,
      body: body == null ? null : jsonEncode(body),
    );
  }

  static Future<http.Response> patch(String path, [Map<String, dynamic>? body]) {
    return http.patch(
      Uri.parse('${ApiConfig.baseUrl}$path'),
      headers: _headers,
      body: body == null ? null : jsonEncode(body),
    );
  }

  static Future<http.Response> delete(String path) {
    return http.delete(Uri.parse('${ApiConfig.baseUrl}$path'), headers: _headers);
  }
}

import 'dart:convert';
import 'package:http/http.dart' as http;

class ApiConfig {
  ApiConfig._();

  // Base URL for the backend API.
  static const String baseUrl = 'http://192.168.1.176:8000/api';
}

// Wraps http.* with the base URL, JSON headers, and bearer token.
class ApiClient {
  ApiClient._();

  static String? _token;

  static void setToken(String? token) {
    _token = token;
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

import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:smartbite_waiter/config/api.dart';

// Thrown by OrderService on a non-2xx backend response.
class OrderServiceException implements Exception {
  final String message;
  final int statusCode;
  OrderServiceException(this.message, this.statusCode);
  @override
  String toString() => message;
}

class OrderService {
  OrderService._();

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

  static Future<List<Map<String, dynamic>>> fetchMenuItems() async {
    final response = await ApiClient.get('/menu-items');
    return decodeList(response).cast<Map<String, dynamic>>();
  }

  static Future<List<Map<String, dynamic>>> fetchOrders() async {
    final response = await ApiClient.get('/orders');
    return decodeList(response).cast<Map<String, dynamic>>();
  }

  static Future<Map<String, dynamic>> fetchOrderDetail(String orderId) async {
    final response = await ApiClient.get('/orders/$orderId');
    return decode(response);
  }

  static Future<Map<String, dynamic>> createOrder({
    required String orderType,
    int? tableNumber,
    String? specialRemark,
    required List<Map<String, dynamic>> items,
  }) async {
    final response = await ApiClient.post('/orders', {
      'order_type': orderType,
      'table_number': tableNumber,
      'special_remark': specialRemark,
      'items': items,
    });
    return decode(response);
  }

  static Future<Map<String, dynamic>> addItem(
    String orderId, {
    required String menuItemId,
    required int quantity,
    List<String> modifierIds = const [],
  }) async {
    final response = await ApiClient.post('/orders/$orderId/items', {
      'menu_item_id': menuItemId,
      'quantity': quantity,
      'modifier_ids': modifierIds,
    });
    return decode(response);
  }

  static Future<Map<String, dynamic>> updateItem(
    String orderId,
    String itemId, {
    required int quantity,
    List<String> modifierIds = const [],
  }) async {
    final response = await ApiClient.patch('/orders/$orderId/items/$itemId', {
      'quantity': quantity,
      'modifier_ids': modifierIds,
    });
    return decode(response);
  }

  static Future<void> removeItem(String orderId, String itemId) async {
    final response = await ApiClient.delete('/orders/$orderId/items/$itemId');
    decode(response);
  }

  static Future<List<Map<String, dynamic>>> fetchPayments(String orderId) async {
    final response = await ApiClient.get('/orders/$orderId/payments');
    return decodeList(response).cast<Map<String, dynamic>>();
  }

  static Future<Map<String, dynamic>> recordPayment(
    String orderId, {
    required String paymentMethod,
    List<Map<String, dynamic>>? items,
    double? cashReceived,
  }) async {
    final response = await ApiClient.post('/orders/$orderId/payments', {
      'payment_method': paymentMethod,
      'items': ?items,
      'cash_received': ?cashReceived,
    });
    return decode(response);
  }

  static Future<Map<String, dynamic>> fetchReceipt(String orderId, {String? paymentId}) async {
    final path = paymentId == null ? '/orders/$orderId/receipt' : '/orders/$orderId/receipt?payment_id=$paymentId';
    final response = await ApiClient.get(path);
    return decode(response);
  }

  static Future<void> sendReceiptEmail(String orderId, String email, {String? paymentId}) async {
    final path = paymentId == null
        ? '/orders/$orderId/receipt/email'
        : '/orders/$orderId/receipt/email?payment_id=$paymentId';
    final response = await ApiClient.post(path, {'email': email});
    decode(response);
  }

  /// Queues a kitchen-printer job.
  static Future<void> queuePrintJob(
    String orderId, {
    required String jobType,
    required String title,
    String? subtitle,
    required List<Map<String, dynamic>> items,
  }) async {
    final response = await ApiClient.post('/print-jobs', {
      'order_id': orderId,
      'job_type': jobType,
      'title': title,
      'subtitle': subtitle,
      'items': items,
    });
    decode(response);
  }
}

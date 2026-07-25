import 'package:smartbite_waiter/services/order_service.dart';
import 'package:smartbite_waiter/config/api.dart';

// Talks to the backend's menu, inventory, and waste-log endpoints.
class KitchenService {
  KitchenService._();

  static Future<List<Map<String, dynamic>>> fetchIngredients() async {
    final response = await ApiClient.get('/ingredients');
    return OrderService.decodeList(response).cast<Map<String, dynamic>>();
  }

  static Future<void> saveOpening(List<Map<String, dynamic>> entries) async {
    final response = await ApiClient.post('/stock/opening', {'entries': entries});
    OrderService.decode(response);
  }

  static Future<void> logRestock(String ingredientId, double quantity) async {
    final response = await ApiClient.post('/stock/restock', {
      'ingredient_id': ingredientId,
      'quantity': quantity,
    });
    OrderService.decode(response);
  }

  /// Returns Ingredient_ID => consumption for the day, computed server-side.
  static Future<Map<String, double>> saveClosing(List<Map<String, dynamic>> entries) async {
    final response = await ApiClient.post('/stock/closing', {'entries': entries});
    final body = OrderService.decode(response);
    final consumption = body['consumption'] as Map<String, dynamic>? ?? {};

    return consumption.map((key, value) => MapEntry(key, double.parse(value.toString())));
  }

  static Future<void> logWaste(String ingredientId, double quantity, String reason) async {
    final response = await ApiClient.post('/waste', {
      'ingredient_id': ingredientId,
      'quantity': quantity,
      'reason': reason,
    });
    OrderService.decode(response);
  }

  static Future<void> toggleMenuItemAvailability(String menuItemId) async {
    final response = await ApiClient.patch('/menu-items/$menuItemId/toggle-availability');
    OrderService.decode(response);
  }

  /// Polled by KitchenHomeScreen's background timer to find tickets waiting to be printed.
  static Future<List<Map<String, dynamic>>> fetchPendingPrintJobs() async {
    final response = await ApiClient.get('/print-jobs/pending');
    return OrderService.decodeList(response).cast<Map<String, dynamic>>();
  }

  static Future<void> markPrintJobPrinted(String printId) async {
    final response = await ApiClient.post('/print-jobs/$printId/mark-printed');
    OrderService.decode(response);
  }
}

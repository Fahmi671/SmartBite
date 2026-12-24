import 'package:flutter/material.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_opening_stock.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_closing_stock.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_log_restock.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_log_waste.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';

/// Main stock screen. It opens the Opening, Closing, Restock and Waste screens.
class IngredientStockHubScreen extends StatefulWidget {
  const IngredientStockHubScreen({super.key});

  @override
  State<IngredientStockHubScreen> createState() => _IngredientStockHubScreenState();
}

class _IngredientStockHubScreenState extends State<IngredientStockHubScreen> {
  late Future<List<Map<String, dynamic>>> _ingredientsFuture;

  // Ingredient list shared with the Opening/Closing/Restock/Waste screens.
  List<Map<String, dynamic>> _ingredients = [];

  @override
  void initState() {
    super.initState();
    _ingredientsFuture = _load();
  }

  Future<List<Map<String, dynamic>>> _fetchIngredients() async {
    final response = await ApiClient.get('/ingredients');
    return ApiClient.decodeList(response).cast<Map<String, dynamic>>();
  }

  /// Loads today's stock of every ingredient and turns the quantities into numbers.
  Future<List<Map<String, dynamic>>> _load() async {
    final raw = await _fetchIngredients();
    _ingredients = raw.map((ing) {
      final previousClosing = double.tryParse(ing['previousClosing']?.toString() ?? '');
      final loggedOpening = ing['openingQty'] != null ? double.tryParse(ing['openingQty'].toString()) : null;

      return {
        'id': ing['Ingredient_ID'],
        'name': ing['IngredientName'],
        'unit': ing['UnitOfMeasure'],
        'previousClosing': previousClosing,
        'previousClosingDate': ing['previousClosingDate'],
        'openingQty': loggedOpening,
        'closingQty': ing['closingQty'] != null ? double.tryParse(ing['closingQty'].toString()) : null,
        'restockToday': double.tryParse(ing['restockToday']?.toString() ?? '') ?? 0.0,
        'wasteToday': double.tryParse(ing['wasteToday']?.toString() ?? '') ?? 0.0,
      };
    }).toList();
    return _ingredients;
  }

  /// Loads the stock again.
  Future<void> _refresh() async {
    final future = _load();
    setState(() {
      _ingredientsFuture = future;
    });
    await future;
  }

  /// One of the buttons on this screen.
  Widget _buildTile({
    required String title,
    required String subtitle,
    required IconData icon,
    required VoidCallback onTap,
    required bool filled,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        decoration: BoxDecoration(
          color: filled ? null : Colors.white,
          gradient: filled
              ? const LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [AppColors.primary, AppColors.primaryLight],
                )
              : null,
          borderRadius: BorderRadius.circular(20),
          border: filled ? null : Border.all(color: AppColors.border),
          boxShadow: [
            BoxShadow(
              color: filled ? AppColors.primary.withValues(alpha: 0.25) : Colors.black.withValues(alpha: 0.02),
              blurRadius: 12,
              offset: const Offset(0, 6),
            ),
          ],
        ),
        padding: const EdgeInsets.all(16),
        child: FittedBox(
          fit: BoxFit.scaleDown,
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                icon,
                size: 36,
                color: filled ? Colors.white : AppColors.primary,
              ),
              const SizedBox(height: 12),
              Text(
                title,
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 16,
                  fontWeight: FontWeight.bold,
                  color: filled ? Colors.white : AppColors.textPrimary,
                ),
              ),
              const SizedBox(height: 4),
              Text(
                subtitle,
                textAlign: TextAlign.center,
                style: TextStyle(
                  fontSize: 12,
                  color: filled ? Colors.white70 : Colors.grey,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Ingredient Stock'),
      ),
      body: FutureBuilder<List<Map<String, dynamic>>>(
        future: _ingredientsFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text('Failed to load ingredients: ${snapshot.error}', textAlign: TextAlign.center),
                    const SizedBox(height: 16),
                    ElevatedButton(onPressed: _refresh, child: const Text('Retry')),
                  ],
                ),
              ),
            );
          }

          return Padding(
            padding: const EdgeInsets.all(16),
            child: GridView.count(
              crossAxisCount: 2,
              crossAxisSpacing: 16,
              mainAxisSpacing: 16,
              children: [
                _buildTile(
                  title: 'Opening Stock',
                  subtitle: 'Start of day',
                  icon: Icons.wb_sunny_outlined,
                  filled: true,
                  onTap: () async {
                    await Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => OpeningStockScreen(ingredients: _ingredients),
                      ),
                    );
                    _refresh();
                  },
                ),
                _buildTile(
                  title: 'Closing Stock',
                  subtitle: 'End of day',
                  icon: Icons.nightlight_outlined,
                  filled: false,
                  onTap: () async {
                    if (_ingredients.any((ingredient) => ingredient['openingQty'] == null)) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(content: Text("Save today's opening stock before entering closing stock.")),
                      );
                      return;
                    }
                    await Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => ClosingStockScreen(ingredients: _ingredients),
                      ),
                    );
                    _refresh();
                  },
                ),
                _buildTile(
                  title: 'Log Restock',
                  subtitle: 'Stock received today',
                  icon: Icons.add_box_outlined,
                  filled: false,
                  onTap: () async {
                    await Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => LogRestockScreen(ingredients: _ingredients),
                      ),
                    );
                    _refresh();
                  },
                ),
                _buildTile(
                  title: 'Log Waste',
                  subtitle: 'Wasted ingredients today',
                  icon: Icons.delete_outline,
                  filled: false,
                  onTap: () async {
                    await Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => LogWasteScreen(ingredients: _ingredients),
                      ),
                    );
                    _refresh();
                  },
                ),
              ],
            ),
          );
        },
      ),
    );
  }
}

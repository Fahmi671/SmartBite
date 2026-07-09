import 'package:flutter/material.dart';
import 'opening_stock_screen.dart';
import 'closing_stock_screen.dart';
import 'log_restock_screen.dart';
import 'log_waste_screen.dart';
import '../../theme/app_colors.dart';

class IngredientStockHubScreen extends StatefulWidget {
  const IngredientStockHubScreen({super.key});

  @override
  State<IngredientStockHubScreen> createState() => _IngredientStockHubScreenState();
}

class _IngredientStockHubScreenState extends State<IngredientStockHubScreen> {
  // Shared for the running session: Opening Stock, Closing Stock, Log Restock
  // and Log Waste all read and write the SAME entries (Maps are mutable by
  // reference), so Closing Stock's validation and consumption calculation
  // can see today's Opening and Restock values entered on the other screens.
  late final List<Map<String, dynamic>> _ingredients;

  @override
  void initState() {
    super.initState();
    _ingredients = [
      {'name': 'Tomato', 'unit': 'kg', 'previousClosing': 5.0, 'openingQty': 5.0, 'closingQty': null, 'restockToday': 0.0, 'wasteToday': 0.0},
      {'name': 'Beras', 'unit': 'kg', 'previousClosing': 45.0, 'openingQty': 45.0, 'closingQty': null, 'restockToday': 0.0, 'wasteToday': 0.0},
      {'name': 'Dada Ayam', 'unit': 'kg', 'previousClosing': 8.0, 'openingQty': 8.0, 'closingQty': null, 'restockToday': 0.0, 'wasteToday': 0.0},
      {'name': 'Minyak Masak', 'unit': 'L', 'previousClosing': 12.0, 'openingQty': 12.0, 'closingQty': null, 'restockToday': 0.0, 'wasteToday': 0.0},
    ];
  }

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
              color: filled ? AppColors.primary.withOpacity(0.25) : Colors.black.withOpacity(0.02),
              blurRadius: 12,
              offset: const Offset(0, 6),
            ),
          ],
        ),
        padding: const EdgeInsets.all(16),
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
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Ingredient Stock'),
      ),
      body: Padding(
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
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => OpeningStockScreen(ingredients: _ingredients),
                  ),
                );
              },
            ),
            _buildTile(
              title: 'Closing Stock',
              subtitle: 'End of day',
              icon: Icons.nightlight_outlined,
              filled: false,
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => ClosingStockScreen(ingredients: _ingredients),
                  ),
                );
              },
            ),
            _buildTile(
              title: 'Log Restock',
              subtitle: 'Stock received today',
              icon: Icons.add_box_outlined,
              filled: false,
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => LogRestockScreen(ingredients: _ingredients),
                  ),
                );
              },
            ),
            _buildTile(
              title: 'Log Waste',
              subtitle: 'Wasted ingredients today',
              icon: Icons.delete_outline,
              filled: false,
              onTap: () {
                Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => LogWasteScreen(ingredients: _ingredients),
                  ),
                );
              },
            ),
          ],
        ),
      ),
    );
  }
}

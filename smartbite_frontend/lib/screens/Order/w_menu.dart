import 'dart:async';

import 'package:flutter/material.dart';
import 'package:smartbite_waiter/screens/Order/w_cart.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/widgets/item_edit_sheet.dart';

/// The [count] best sellers in [items] by all-time quantity sold. Ties keep menu (A-Z) order; unsold items never qualify.
List<Map<String, dynamic>> topSellers(List<Map<String, dynamic>> items, int count) {
  int sold(int i) => items[i]['TotalSold'] as int? ?? 0;
  final ranked = [for (var i = 0; i < items.length; i++) if (sold(i) > 0) i]
    ..sort((a, b) => sold(a) != sold(b) ? sold(b) - sold(a) : a - b);
  return [for (final i in ranked.take(count)) items[i]];
}

/// The waiter chooses menu items here and adds them to the cart.
class MenuScreen extends StatefulWidget {
  final String orderType;
  final String tableNumber;
  final bool isAddingToExisting;

  const MenuScreen({
    super.key,
    required this.orderType,
    required this.tableNumber,
    this.isAddingToExisting = false,
  });

  @override
  State<MenuScreen> createState() => _MenuScreenState();
}

class _MenuScreenState extends State<MenuScreen> {
  String _selectedCategory = 'All';

  late Future<List<Map<String, dynamic>>> _menuFuture;
  List<Map<String, dynamic>> _menuItems = [];
  List<String> _categories = ['All'];

  final List<Map<String, dynamic>> _cartItems = [];
  final _orderRemark = TextEditingController(); // kept here, so it stays when the waiter goes back for more items
  Timer? _refreshTimer;
  bool _refreshing = false;

  @override
  void initState() {
    super.initState();
    _menuFuture = _loadMenu();
    _refreshTimer = Timer.periodic(const Duration(seconds: 10), (_) => _refreshMenu());
  }

  @override
  void dispose() {
    _refreshTimer?.cancel();
    _orderRemark.dispose();
    super.dispose();
  }

  // Keeps the menu in step with what the kitchen marks unavailable.
  Future<void> _refreshMenu() async {
    if (_refreshing) return;
    _refreshing = true;
    try {
      await _loadMenu();
      if (!mounted) return;
      setState(() {
        if (!_categories.contains(_selectedCategory)) _selectedCategory = 'All';
      });
    } on Exception {
      // Keep showing the last menu and try again at the next refresh.
    } finally {
      _refreshing = false;
    }
  }

  Future<List<Map<String, dynamic>>> _fetchMenuItems() async {
    final response = await ApiClient.get('/menu-items');
    return ApiClient.decodeList(response).cast<Map<String, dynamic>>();
  }

  /// Loads the whole menu. Unavailable items stay in the list, shown in grey.
  Future<List<Map<String, dynamic>>> _loadMenu() async {
    final items = await _fetchMenuItems();
    _menuItems = items;
    _categories = [
      'All',
      ...{for (final item in items) item['Category'] as String? ?? 'Other'},
    ];
    return items;
  }

  /// Asks for the quantity, modifiers and remark, then adds the item to the cart.
  void _showItemModal(Map<String, dynamic> item) {
    final modifiers = (item['Modifiers'] as List).cast<Map<String, dynamic>>();
    final basePrice = double.parse(item['Price'].toString());

    showItemEditSheet(
      context,
      title: item['ItemName'] as String,
      basePrice: basePrice,
      availableModifiers: modifiers,
      showRemarks: true,
      saveButtonLabel: 'ADD TO CART',
      onSave: (quantity, modifierIds, remark) {
        setState(() {
          final selectedModifiers = modifiers.where((m) => modifierIds.contains(m['Modifier_ID']));
          _cartItems.add({
            'item': item,
            'quantity': quantity,
            'selectedModifierIds': modifierIds,
            'modifiers': selectedModifiers.map((m) => m['ModifierName'] as String).toList(),
            'remark': remark,
            'total': calculateUnitPrice(basePrice, modifiers, modifierIds.toSet()) * quantity,
          });
        });
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('${item['ItemName']} added to cart!')),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Column(
          children: [
            const Text('Menu'),
            Text(
              '${widget.orderType} • Table ${widget.tableNumber}',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.normal),
            ),
          ],
        ),
      ),
      body: FutureBuilder<List<Map<String, dynamic>>>(
        future: _menuFuture,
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
                    Text('Failed to load menu: ${snapshot.error}', textAlign: TextAlign.center),
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: () => setState(() => _menuFuture = _loadMenu()),
                      child: const Text('Retry'),
                    ),
                  ],
                ),
              ),
            );
          }

          final showAll = _selectedCategory == 'All';
          final categoryItems = showAll
              ? _menuItems
              : _menuItems.where((item) => item['Category'] == _selectedCategory).toList();
          final top = topSellers(
            categoryItems.where((item) => item['IsAvailable'] == true).toList(),
            showAll ? 4 : 2,
          );
          final filteredItems = [...top, ...categoryItems.where((item) => !top.contains(item))];

          return Column(
            children: [
              // Categories
              Container(
                height: 60,
                color: Colors.white,
                child: ListView.builder(
                  scrollDirection: Axis.horizontal,
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                  itemCount: _categories.length,
                  itemBuilder: (context, index) {
                    final category = _categories[index];
                    final isSelected = category == _selectedCategory;
                    return Padding(
                      padding: const EdgeInsets.only(right: 8),
                      child: ChoiceChip(
                        label: Text(category),
                        selected: isSelected,
                        onSelected: (selected) {
                          setState(() {
                            _selectedCategory = category;
                          });
                        },
                        selectedColor: AppColors.primary,
                        labelStyle: TextStyle(
                          color: isSelected ? Colors.white : Colors.grey[700],
                          fontWeight: isSelected ? FontWeight.bold : FontWeight.normal,
                        ),
                      ),
                    );
                  },
                ),
              ),

              // Menu Items
              Expanded(
                child: filteredItems.isEmpty
                    ? const Center(child: Text('No menu items in this category.'))
                    : ListView.builder(
                        // A new list per category, so it opens at the top sellers.
                        key: ValueKey(_selectedCategory),
                        padding: const EdgeInsets.all(16),
                        itemCount: filteredItems.length,
                        itemBuilder: (context, index) {
                          final item = filteredItems[index];
                          final available = item['IsAvailable'] == true;
                          return Card(
                            color: available ? null : Colors.grey[200],
                            margin: const EdgeInsets.only(bottom: 12),
                            child: InkWell(
                              onTap: available ? () => _showItemModal(item) : null,
                              borderRadius: BorderRadius.circular(16),
                              child: Padding(
                                padding: const EdgeInsets.all(16.0),
                                child: Row(
                                  children: [
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          if (index < top.length) ...[
                                            Container(
                                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                              decoration: BoxDecoration(
                                                color: AppColors.warningBg,
                                                borderRadius: BorderRadius.circular(8),
                                              ),
                                              child: const Text(
                                                '🔥 Top Seller',
                                                style: TextStyle(
                                                  fontSize: 12,
                                                  color: AppColors.warningText,
                                                  fontWeight: FontWeight.bold,
                                                ),
                                              ),
                                            ),
                                            const SizedBox(height: 6),
                                          ],
                                          Text(
                                            item['ItemName'] as String,
                                            style: TextStyle(
                                              fontSize: 18,
                                              fontWeight: FontWeight.bold,
                                              color: available ? null : Colors.grey[700],
                                            ),
                                          ),
                                          const SizedBox(height: 4),
                                          Text(
                                            item['Category'] as String? ?? '',
                                            style: TextStyle(
                                              fontSize: 14,
                                              color: available ? Colors.grey[600] : Colors.grey[700],
                                            ),
                                          ),
                                          const SizedBox(height: 8),
                                          Text(
                                            'RM ${double.parse(item['Price'].toString()).toStringAsFixed(2)}',
                                            style: TextStyle(
                                              fontSize: 16,
                                              color: available ? AppColors.primary : Colors.grey[700],
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                    if (available)
                                      Container(
                                        width: 36,
                                        height: 36,
                                        decoration: const BoxDecoration(
                                          color: AppColors.primary,
                                          shape: BoxShape.circle,
                                        ),
                                        child: const Icon(Icons.add, color: Colors.white),
                                      )
                                    else
                                      Text(
                                        'Unavailable',
                                        style: TextStyle(
                                          fontSize: 14,
                                          color: Colors.grey[700],
                                          fontWeight: FontWeight.bold,
                                        ),
                                      ),
                                  ],
                                ),
                              ),
                            ),
                          );
                        },
                      ),
              ),
            ],
          );
        },
      ),
      bottomNavigationBar: _cartItems.isNotEmpty
          ? SafeArea(
              child: Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  boxShadow: [
                    BoxShadow(
                      color: Colors.black.withValues(alpha: 0.05),
                      blurRadius: 10,
                      offset: const Offset(0, -5),
                    ),
                  ],
                ),
                child: ElevatedButton(
                  onPressed: () async {
                    final result = await Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => CartScreen(
                          cartItems: _cartItems,
                          remarkController: widget.isAddingToExisting ? null : _orderRemark,
                          isAddingToExisting: widget.isAddingToExisting,
                          orderType: widget.orderType,
                          tableNumber: widget.tableNumber,
                        ),
                      ),
                    );
                    if (!context.mounted) return;
                    if (widget.isAddingToExisting && result != null) {
                      Navigator.pop(context, result);
                    } else {
                      setState(() {}); // the cart may have changed
                    }
                  },
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Text('${_cartItems.length} items'),
                      ),
                      const Flexible(
                        child: FittedBox(fit: BoxFit.scaleDown, child: Text('VIEW CART')),
                      ),
                      Text(
                        'RM ${_cartItems.fold<double>(0, (sum, item) => sum + item['total']).toStringAsFixed(2)}',
                      ),
                    ],
                  ),
                ),
              ),
            )
          : null,
    );
  }
}

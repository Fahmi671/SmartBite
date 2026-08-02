import 'package:flutter/material.dart';
import 'package:smartbite_waiter/screens/Order/w_cart.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/widgets/item_edit_sheet.dart';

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

  @override
  void initState() {
    super.initState();
    _menuFuture = _loadMenu();
  }

  Future<List<Map<String, dynamic>>> _fetchMenuItems() async {
    final response = await ApiClient.get('/menu-items');
    return ApiClient.decodeList(response).cast<Map<String, dynamic>>();
  }

  Future<List<Map<String, dynamic>>> _loadMenu() async {
    final items = await _fetchMenuItems();
    final available = items.where((item) => item['IsAvailable'] == true).toList();
    _menuItems = available;
    _categories = [
      'All',
      ...{for (final item in available) item['Category'] as String? ?? 'Other'},
    ];
    return available;
  }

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

          final filteredItems = _selectedCategory == 'All'
              ? _menuItems
              : _menuItems.where((item) => item['Category'] == _selectedCategory).toList();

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
                        padding: const EdgeInsets.all(16),
                        itemCount: filteredItems.length,
                        itemBuilder: (context, index) {
                          final item = filteredItems[index];
                          return Card(
                            margin: const EdgeInsets.only(bottom: 12),
                            child: InkWell(
                              onTap: () => _showItemModal(item),
                              borderRadius: BorderRadius.circular(16),
                              child: Padding(
                                padding: const EdgeInsets.all(16.0),
                                child: Row(
                                  children: [
                                    Expanded(
                                      child: Column(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          Text(
                                            item['ItemName'] as String,
                                            style: const TextStyle(
                                              fontSize: 18,
                                              fontWeight: FontWeight.bold,
                                            ),
                                          ),
                                          const SizedBox(height: 4),
                                          Text(
                                            item['Category'] as String? ?? '',
                                            style: TextStyle(
                                              fontSize: 14,
                                              color: Colors.grey[600],
                                            ),
                                          ),
                                          const SizedBox(height: 8),
                                          Text(
                                            'RM ${double.parse(item['Price'].toString()).toStringAsFixed(2)}',
                                            style: const TextStyle(
                                              fontSize: 16,
                                              color: AppColors.primary,
                                              fontWeight: FontWeight.w600,
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                    Container(
                                      width: 36,
                                      height: 36,
                                      decoration: const BoxDecoration(
                                        color: AppColors.primary,
                                        shape: BoxShape.circle,
                                      ),
                                      child: const Icon(Icons.add, color: Colors.white),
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
                      color: Colors.black.withOpacity(0.05),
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
                          isAddingToExisting: widget.isAddingToExisting,
                          orderType: widget.orderType,
                          tableNumber: widget.tableNumber,
                        ),
                      ),
                    );
                    if (widget.isAddingToExisting && result != null && context.mounted) {
                      Navigator.pop(context, result);
                    }
                  },
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.2),
                          borderRadius: BorderRadius.circular(20),
                        ),
                        child: Text('${_cartItems.length} items'),
                      ),
                      const Text('VIEW CART'),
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

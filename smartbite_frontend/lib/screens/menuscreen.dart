import 'package:flutter/material.dart';
import 'cartscreen.dart';
import '../theme/app_colors.dart';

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
  
  final List<String> _categories = ['All', 'Top Seller', 'Nasi Goreng', 'Bihun', 'Drinks', 'Add-ons'];
  
  final List<Map<String, dynamic>> _menuItems = [
    {
      'id': 'm1',
      'name': 'Nasi Goreng Kampung',
      'category': 'Nasi Goreng',
      'price': 7.00,
      'image': Icons.rice_bowl,
      'isTopSeller': true,
    },
    {
      'id': 'm2',
      'name': 'Nasi Goreng Cina',
      'category': 'Nasi Goreng',
      'price': 6.50,
      'image': Icons.rice_bowl,
    },
    {
      'id': 'm3',
      'name': 'Bihun Goreng',
      'category': 'Bihun',
      'price': 5.50,
      'image': Icons.ramen_dining,
    },
    {
      'id': 'm4',
      'name': 'Bihun Tomyam',
      'category': 'Bihun',
      'price': 7.50,
      'image': Icons.soup_kitchen,
    },
    {
      'id': 'm5',
      'name': 'Teh O Ais',
      'category': 'Drinks',
      'price': 2.00,
      'image': Icons.local_drink,
      'isTopSeller': true,
    },
  ];

  final List<Map<String, dynamic>> _cartItems = [];

  void _showItemModal(Map<String, dynamic> item) {
    int quantity = 1;
    bool addEgg = false;
    bool noVeg = false;
    bool extraSpicy = false;
    final TextEditingController remarkController = TextEditingController();

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return StatefulBuilder(
          builder: (BuildContext context, StateSetter setModalState) {
            double itemTotal = (item['price'] + (addEgg ? 1.50 : 0.0)) * quantity;

            return Container(
              height: MediaQuery.of(context).size.height * 0.85,
              decoration: const BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.only(
                  topLeft: Radius.circular(24),
                  topRight: Radius.circular(24),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  // Header
                  Container(
                    padding: const EdgeInsets.all(24),
                    decoration: BoxDecoration(
                      color: AppColors.background,
                      borderRadius: const BorderRadius.only(
                        topLeft: Radius.circular(24),
                        topRight: Radius.circular(24),
                      ),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                item['name'],
                                style: const TextStyle(
                                  fontSize: 22,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                'RM ${item['price'].toStringAsFixed(2)}',
                                style: const TextStyle(
                                  fontSize: 16,
                                  color: AppColors.primary,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          icon: const Icon(Icons.close),
                          onPressed: () => Navigator.pop(context),
                        ),
                      ],
                    ),
                  ),

                  // Content
                  Expanded(
                    child: ListView(
                      padding: const EdgeInsets.all(24),
                      children: [
                        // Quantity
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text(
                              'Quantity',
                              style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            Container(
                              decoration: BoxDecoration(
                                color: AppColors.background,
                                borderRadius: BorderRadius.circular(30),
                              ),
                              child: Row(
                                children: [
                                  IconButton(
                                    icon: const Icon(Icons.remove),
                                    onPressed: () {
                                      if (quantity > 1) {
                                        setModalState(() => quantity--);
                                      }
                                    },
                                  ),
                                  Text(
                                    quantity.toString(),
                                    style: const TextStyle(
                                      fontSize: 18,
                                      fontWeight: FontWeight.bold,
                                    ),
                                  ),
                                  IconButton(
                                    icon: const Icon(Icons.add),
                                    onPressed: () {
                                      setModalState(() => quantity++);
                                    },
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                        
                        const Divider(height: 48),

                        // Modifiers
                        const Text(
                          'Modifiers',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 16),
                        
                        _buildModifierCheckbox(
                          title: 'Add Fried Egg',
                          price: '+RM 1.50',
                          value: addEgg,
                          onChanged: (val) => setModalState(() => addEgg = val!),
                        ),
                        _buildModifierCheckbox(
                          title: 'No Vegetables',
                          price: 'Free',
                          value: noVeg,
                          onChanged: (val) => setModalState(() => noVeg = val!),
                        ),
                        _buildModifierCheckbox(
                          title: 'Extra Spicy',
                          price: 'Free',
                          value: extraSpicy,
                          onChanged: (val) => setModalState(() => extraSpicy = val!),
                        ),

                        const Divider(height: 48),

                        // Remarks
                        const Text(
                          'Special Remarks',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 16),
                        TextField(
                          controller: remarkController,
                          maxLines: 3,
                          decoration: InputDecoration(
                            hintText: '',
                            filled: true,
                            fillColor: AppColors.background,
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                              borderSide: BorderSide.none,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),

                  // Bottom Button
                  Container(
                    padding: const EdgeInsets.all(24),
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
                      onPressed: () {
                        setState(() {
                          List<String> modifiers = [];
                          if (addEgg) modifiers.add('Add Fried Egg');
                          if (noVeg) modifiers.add('No Veg');
                          if (extraSpicy) modifiers.add('Extra Spicy');

                          _cartItems.add({
                            'item': item,
                            'quantity': quantity,
                            'modifiers': modifiers,
                            'remark': remarkController.text,
                            'total': itemTotal,
                          });
                        });
                        Navigator.pop(context);
                        ScaffoldMessenger.of(context).showSnackBar(
                          SnackBar(content: Text('${item['name']} added to cart!')),
                        );
                      },
                      child: Text('ADD TO CART - RM ${itemTotal.toStringAsFixed(2)}'),
                    ),
                  ),
                ],
              ),
            );
          },
        );
      },
    );
  }

  Widget _buildModifierCheckbox({
    required String title,
    required String price,
    required bool value,
    required ValueChanged<bool?> onChanged,
  }) {
    return CheckboxListTile(
      contentPadding: EdgeInsets.zero,
      controlAffinity: ListTileControlAffinity.leading,
      activeColor: AppColors.primary,
      title: Text(
        title,
        style: const TextStyle(fontWeight: FontWeight.w500),
      ),
      subtitle: Text(
        price,
        style: TextStyle(
          color: price.contains('+') ? AppColors.primary : Colors.grey,
          fontWeight: FontWeight.w500,
        ),
      ),
      value: value,
      onChanged: onChanged,
    );
  }

  @override
  Widget build(BuildContext context) {
    final filteredItems = _selectedCategory == 'All' 
        ? _menuItems 
        : _selectedCategory == 'Top Seller'
            ? _menuItems.where((item) => item['isTopSeller'] == true).toList()
            : _menuItems.where((item) => item['category'] == _selectedCategory).toList();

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
      body: Column(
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
            child: ListView.builder(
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
                                  item['name'],
                                  style: const TextStyle(
                                    fontSize: 18,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                                if (item['isTopSeller'] == true)
                                  Container(
                                    margin: const EdgeInsets.only(top: 4),
                                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                    decoration: BoxDecoration(
                                      color: Colors.red.withOpacity(0.1),
                                      borderRadius: BorderRadius.circular(4),
                                    ),
                                    child: const Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        Icon(Icons.local_fire_department, size: 12, color: Colors.red),
                                        SizedBox(width: 4),
                                        Text(
                                          'Top Seller',
                                          style: TextStyle(
                                            fontSize: 10,
                                            fontWeight: FontWeight.bold,
                                            color: Colors.red,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ),
                                const SizedBox(height: 4),
                                Text(
                                  item['category'],
                                  style: TextStyle(
                                    fontSize: 14,
                                    color: Colors.grey[600],
                                  ),
                                ),
                                const SizedBox(height: 8),
                                Text(
                                  'RM ${item['price'].toStringAsFixed(2)}',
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

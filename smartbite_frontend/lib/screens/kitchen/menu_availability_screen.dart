import 'package:flutter/material.dart';
import '../../theme/app_colors.dart';

class MenuAvailabilityScreen extends StatefulWidget {
  const MenuAvailabilityScreen({super.key});

  @override
  State<MenuAvailabilityScreen> createState() => _MenuAvailabilityScreenState();
}

class _MenuAvailabilityScreenState extends State<MenuAvailabilityScreen> {
  final List<Map<String, dynamic>> _menuItems = [
    {'name': 'Nasi Goreng Kampung', 'category': 'Nasi Goreng', 'available': true},
    {'name': 'Nasi Goreng Cina', 'category': 'Nasi Goreng', 'available': true},
    {'name': 'Bihun Goreng', 'category': 'Bihun', 'available': true},
    {'name': 'Bihun Tomyam', 'category': 'Bihun', 'available': false},
    {'name': 'Teh O Ais', 'category': 'Drinks', 'available': true},
  ];

  String _selectedCategory = 'All';

  List<String> get _categories => [
        'All',
        ..._menuItems.map((item) => item['category'] as String).toSet(),
      ];

  void _toggleAvailability(Map<String, dynamic> item) {
    setState(() {
      item['available'] = !item['available'];
    });
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          '${item['name']} marked ${item['available'] ? 'Available' : 'Unavailable'}',
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final filteredItems = _selectedCategory == 'All'
        ? _menuItems
        : _menuItems.where((item) => item['category'] == _selectedCategory).toList();

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Menu Availability'),
      ),
      body: Column(
        children: [
          // Category filter
          Container(
            height: 56,
            color: Colors.white,
            child: ListView.builder(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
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
                      setState(() => _selectedCategory = category);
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

          // Menu items
          Expanded(
            child: filteredItems.isEmpty
                ? const Center(
                    child: Text('No items in this category', style: TextStyle(color: Colors.grey)),
                  )
                : ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: filteredItems.length,
                    itemBuilder: (context, index) {
                      final item = filteredItems[index];
                      final bool available = item['available'];
                      return Card(
                        margin: const EdgeInsets.only(bottom: 12),
                        child: ListTile(
                          contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                          title: Text(
                            item['name'],
                            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                          ),
                          subtitle: Text(
                            item['category'],
                            style: const TextStyle(color: Colors.grey),
                          ),
                          trailing: Switch(
                            value: available,
                            activeColor: AppColors.primary,
                            onChanged: (_) => _toggleAvailability(item),
                          ),
                        ),
                      );
                    },
                  ),
          ),
        ],
      ),
    );
  }
}

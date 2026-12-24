import 'package:flutter/material.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';

/// Kitchen staff mark menu items as available or unavailable.
class MenuAvailabilityScreen extends StatefulWidget {
  const MenuAvailabilityScreen({super.key});

  @override
  State<MenuAvailabilityScreen> createState() => _MenuAvailabilityScreenState();
}

class _MenuAvailabilityScreenState extends State<MenuAvailabilityScreen> {
  late Future<List<Map<String, dynamic>>> _menuFuture;
  List<Map<String, dynamic>> _menuItems = [];
  String _selectedCategory = 'All';
  final Set<String> _togglingIds = {};

  @override
  void initState() {
    super.initState();
    _menuFuture = _load();
  }

  Future<List<Map<String, dynamic>>> _fetchMenuItems() async {
    final response = await ApiClient.get('/menu-items');
    return ApiClient.decodeList(response).cast<Map<String, dynamic>>();
  }

  /// Changes the availability of one item on the server.
  Future<void> _toggleMenuItemAvailability(String menuItemId) async {
    final response = await ApiClient.patch('/menu-items/$menuItemId/toggle-availability');
    ApiClient.decode(response);
  }

  /// Loads the menu items for the list.
  Future<List<Map<String, dynamic>>> _load() async {
    final raw = await _fetchMenuItems();
    _menuItems = raw.map((item) => {
          'id': item['MenuItem_ID'],
          'name': item['ItemName'],
          'category': item['Category'] ?? 'Other',
          'available': item['IsAvailable'] == true,
        }).toList();
    return _menuItems;
  }

  /// The categories used in the menu, with "All" first.
  List<String> get _categories => [
        'All',
        ..._menuItems.map((item) => item['category'] as String).toSet(),
      ];

  /// Changes the switch at once, and changes it back if the server refuses.
  Future<void> _toggleAvailability(Map<String, dynamic> item) async {
    // Guard against double-tapping the same item.
    final id = item['id'] as String;
    if (_togglingIds.contains(id)) return;
    _togglingIds.add(id);

    final previous = item['available'] as bool;
    setState(() => item['available'] = !previous);

    try {
      await _toggleMenuItemAvailability(id);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text(
              '${item['name']} marked ${item['available'] ? 'Available' : 'Unavailable'}',
            ),
          ),
        );
      }
    } on OrderServiceException catch (e) {
      // Roll back the optimistic toggle since the server rejected it.
      setState(() => item['available'] = previous);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      }
    } finally {
      _togglingIds.remove(id);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Menu Availability'),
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
                      onPressed: () => setState(() => _menuFuture = _load()),
                      child: const Text('Retry'),
                    ),
                  ],
                ),
              ),
            );
          }

          final filteredItems = _selectedCategory == 'All'
              ? _menuItems
              : _menuItems.where((item) => item['category'] == _selectedCategory).toList();

          return Column(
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
                          final bool available = item['available'] as bool;
                          return Card(
                            margin: const EdgeInsets.only(bottom: 12),
                            child: ListTile(
                              contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                              title: Text(
                                item['name'] as String,
                                style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                              ),
                              subtitle: Text(
                                item['category'] as String,
                                style: const TextStyle(color: Colors.grey),
                              ),
                              trailing: Switch(
                                value: available,
                                activeThumbColor: AppColors.primary,
                                onChanged: (_) => _toggleAvailability(item),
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
    );
  }
}

import 'package:flutter/material.dart';

class StockUpdateScreen extends StatefulWidget {
  const StockUpdateScreen({super.key});

  @override
  State<StockUpdateScreen> createState() => _StockUpdateScreenState();
}

class _StockUpdateScreenState extends State<StockUpdateScreen> {
  // Mock data
  final List<Map<String, dynamic>> _inventory = [
    {'name': 'Chicken (Whole)', 'system_stock': 15.0, 'unit': 'birds'},
    {'name': 'Rice', 'system_stock': 25.5, 'unit': 'kg'},
    {'name': 'Cooking Oil', 'system_stock': 10.0, 'unit': 'L'},
    {'name': 'Eggs', 'system_stock': 8.0, 'unit': 'trays'},
  ];

  // Store user inputs for physical stock
  final Map<int, TextEditingController> _controllers = {};

  @override
  void initState() {
    super.initState();
    for (int i = 0; i < _inventory.length; i++) {
      _controllers[i] = TextEditingController();
    }
  }

  void _saveStock(int index) {
    String physicalText = _controllers[index]!.text;
    if (physicalText.isEmpty) return;

    double physical = double.tryParse(physicalText) ?? 0;
    double system = _inventory[index]['system_stock'];
    double difference = physical - system;

    setState(() {
      _inventory[index]['system_stock'] = physical;
      _controllers[index]!.clear();
    });

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('Stock Updated Successfully! Difference: ${difference > 0 ? '+' : ''}${difference.toStringAsFixed(1)} ${_inventory[index]['unit']}'),
        backgroundColor: const Color(0xFF556B2F),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Physical Stock Update'),
        backgroundColor: Colors.white,
      ),
      body: Padding(
        padding: const EdgeInsets.all(24.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Audit Physical Inventory',
              style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 8),
            const Text(
              'Compare system-calculated stock against actual physical items in the kitchen.',
              style: TextStyle(color: Colors.grey),
            ),
            const SizedBox(height: 24),
            Expanded(
              child: Card(
                color: Colors.white,
                child: ListView.separated(
                  itemCount: _inventory.length,
                  separatorBuilder: (context, index) => const Divider(height: 1),
                  itemBuilder: (context, index) {
                    final item = _inventory[index];
                    return Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 16.0),
                      child: Row(
                        children: [
                          Expanded(
                            flex: 2,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(item['name'], style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
                                Text('System Stock: ${item['system_stock']} ${item['unit']}', style: const TextStyle(color: Colors.grey)),
                              ],
                            ),
                          ),
                          Expanded(
                            flex: 1,
                            child: TextField(
                              controller: _controllers[index],
                              keyboardType: const TextInputType.numberWithOptions(decimal: true),
                              decoration: InputDecoration(
                                labelText: 'Physical Stock',
                                border: const OutlineInputBorder(),
                                suffixText: item['unit'],
                                isDense: true,
                              ),
                            ),
                          ),
                          const SizedBox(width: 16),
                          ElevatedButton(
                            style: ElevatedButton.styleFrom(
                              backgroundColor: const Color(0xFF556B2F),
                              foregroundColor: Colors.white,
                              padding: const EdgeInsets.symmetric(vertical: 16, horizontal: 24),
                            ),
                            onPressed: () => _saveStock(index),
                            child: const Text('SAVE'),
                          ),
                        ],
                      ),
                    );
                  },
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

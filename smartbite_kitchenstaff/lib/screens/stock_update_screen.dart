import 'package:flutter/material.dart';

class StockUpdateScreen extends StatefulWidget {
  const StockUpdateScreen({super.key});

  @override
  State<StockUpdateScreen> createState() => _StockUpdateScreenState();
}

class _StockUpdateScreenState extends State<StockUpdateScreen> {
  // Mock data
  final List<Map<String, dynamic>> _inventory = [
    {'name': 'Tomato', 'system_stock': 12.0, 'unit': 'kg'},
    {'name': 'Beras', 'system_stock': 25.5, 'unit': 'kg'},
    {'name': 'Dada Ayam', 'system_stock': 15.0, 'unit': 'kg'},
    {'name': 'Minyak Masak', 'system_stock': 10.0, 'unit': 'L'},
    {'name': 'Telur', 'system_stock': 8.0, 'unit': 'tray'},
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
      backgroundColor: const Color(0xFFF4F6F8),
      appBar: AppBar(
        title: const Text('Stock Update'),
        backgroundColor: Colors.white,
        elevation: 0,
      ),
      body: Padding(
        padding: const EdgeInsets.all(24.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: Container(
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: Colors.grey.shade300),
                ),
                child: ListView.separated(
                  itemCount: _inventory.length,
                  separatorBuilder: (context, index) => const Divider(height: 1),
                  itemBuilder: (context, index) {
                    final item = _inventory[index];
                    return Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 20.0),
                      child: Row(
                        children: [
                          Expanded(
                            flex: 2,
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(item['name'], style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 18)),
                                const SizedBox(height: 4),
                                Text('System Stock: ${item['system_stock']} ${item['unit']}', style: const TextStyle(color: Colors.grey, fontSize: 14)),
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
                            child: const Text('SAVE', style: TextStyle(fontWeight: FontWeight.bold)),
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

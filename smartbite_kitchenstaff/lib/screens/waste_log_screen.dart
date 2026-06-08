import 'package:flutter/material.dart';

class WasteLogScreen extends StatefulWidget {
  const WasteLogScreen({super.key});

  @override
  State<WasteLogScreen> createState() => _WasteLogScreenState();
}

class _WasteLogScreenState extends State<WasteLogScreen> {
  final List<Map<String, String>> _ingredientItems = [
    {'name': 'Tomato', 'unit': 'kg'},
    {'name': 'Beras', 'unit': 'kg'},
    {'name': 'Dada Ayam', 'unit': 'kg'},
    {'name': 'Minyak Masak', 'unit': 'L'},
    {'name': 'Telur', 'unit': 'tray'},
  ];
  
  final List<String> _reasons = ['Expired', 'Spoiled', 'Dropped'];
  
  // Mock logged waste data
  final List<Map<String, dynamic>> _wasteData = [
    {'ingredient': 'Tomato', 'amount': 2.5, 'unit': 'kg', 'reason': 'Spoiled'},
    {'ingredient': 'Beras', 'amount': 1.0, 'unit': 'kg', 'reason': 'Dropped'},
    {'ingredient': 'Dada Ayam', 'amount': 0.5, 'unit': 'kg', 'reason': 'Expired'},
  ];

  String? _selectedIngredient;
  String? _selectedReason;
  final TextEditingController _qtyController = TextEditingController();

  @override
  void dispose() {
    _qtyController.dispose();
    super.dispose();
  }

  void _showAddWasteDialog() {
    _selectedIngredient = null;
    _selectedReason = null;
    _qtyController.clear();

    showDialog(
      context: context,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            String unitLabel = '';
            if (_selectedIngredient != null) {
              final match = _ingredientItems.firstWhere((e) => e['name'] == _selectedIngredient);
              unitLabel = match['unit'] != null ? ' (${match['unit']})' : '';
            }

            return AlertDialog(
              title: const Text('Log Ingredient Waste'),
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              content: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    DropdownButtonFormField<String>(
                      decoration: const InputDecoration(
                        labelText: 'Select Ingredient',
                        border: OutlineInputBorder(),
                      ),
                      value: _selectedIngredient,
                      items: _ingredientItems.map<DropdownMenuItem<String>>((ing) {
                        return DropdownMenuItem<String>(value: ing['name']!, child: Text(ing['name']!));
                      }).toList(),
                      onChanged: (val) => setDialogState(() => _selectedIngredient = val),
                    ),
                    const SizedBox(height: 16),
                    TextField(
                      controller: _qtyController,
                      keyboardType: TextInputType.number,
                      decoration: InputDecoration(
                        labelText: 'Waste Quantity$unitLabel',
                        border: const OutlineInputBorder(),
                      ),
                    ),
                    const SizedBox(height: 16),
                    DropdownButtonFormField<String>(
                      decoration: const InputDecoration(
                        labelText: 'Reason',
                        border: OutlineInputBorder(),
                      ),
                      value: _selectedReason,
                      items: _reasons.map<DropdownMenuItem<String>>((r) {
                        return DropdownMenuItem<String>(value: r, child: Text(r));
                      }).toList(),
                      onChanged: (val) => setDialogState(() => _selectedReason = val),
                    ),
                  ],
                ),
              ),
              actions: [
                TextButton(
                  onPressed: () => Navigator.pop(context),
                  child: const Text('CANCEL'),
                ),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: Colors.red,
                    foregroundColor: Colors.white,
                  ),
                  onPressed: () {
                    if (_selectedIngredient == null || _qtyController.text.isEmpty || _selectedReason == null) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(content: Text('Please fill required fields')),
                      );
                      return;
                    }
                    
                    double? qty = double.tryParse(_qtyController.text);
                    if (qty != null) {
                      setState(() {
                        // Extract unit string without the parentheses for the list view
                        String rawUnit = unitLabel.replaceAll(RegExp(r'[()]'), '').trim();
                        if (rawUnit.isEmpty) rawUnit = 'kg'; // Fallback

                        _wasteData.add({
                          'ingredient': _selectedIngredient, 
                          'amount': qty,
                          'unit': rawUnit,
                          'reason': _selectedReason,
                        });
                      });
                      
                      Navigator.pop(context);
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(
                          content: Text('Waste Logged Successfully!'),
                          backgroundColor: Color(0xFF556B2F),
                        ),
                      );
                    }
                  },
                  child: const Text('SUBMIT'),
                ),
              ],
            );
          }
        );
      }
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF4F6F8),
      appBar: AppBar(
        title: const Text('Daily Waste Log'),
        backgroundColor: Colors.white,
        elevation: 0,
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 16.0),
            child: ElevatedButton.icon(
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.red,
                foregroundColor: Colors.white,
              ),
              icon: const Icon(Icons.add),
              label: const Text('LOG WASTE'),
              onPressed: _showAddWasteDialog,
            ),
          ),
        ],
      ),
      body: Padding(
        padding: const EdgeInsets.all(24.0),
        child: Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(12),
            border: Border.all(color: Colors.grey.shade300),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 16),
                decoration: BoxDecoration(
                  color: Colors.grey.shade50,
                  borderRadius: const BorderRadius.vertical(top: Radius.circular(12)),
                  border: Border(bottom: BorderSide(color: Colors.grey.shade300)),
                ),
                child: Row(
                  children: const [
                    Expanded(
                      flex: 2,
                      child: Text('Ingredient', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                    ),
                    Expanded(
                      flex: 1,
                      child: Text('Amount Wasted', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                    ),
                    Expanded(
                      flex: 2,
                      child: Text('Reason', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                    ),
                    SizedBox(width: 48), // Space for delete button
                  ],
                ),
              ),
              Expanded(
                child: ListView.separated(
                  itemCount: _wasteData.length,
                  separatorBuilder: (context, index) => const Divider(height: 1),
                  itemBuilder: (context, index) {
                    final item = _wasteData[index];
                    String unit = item['unit'] ?? 'kg';
                    return Padding(
                      padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 8),
                      child: Row(
                        children: [
                          Expanded(
                            flex: 2,
                            child: Text(item['ingredient'], style: const TextStyle(fontSize: 16)),
                          ),
                          Expanded(
                            flex: 1,
                            child: Text('${item['amount'].toStringAsFixed(1)} $unit', style: const TextStyle(fontSize: 16)),
                          ),
                          Expanded(
                            flex: 2,
                            child: Text(item['reason'] ?? '', style: const TextStyle(fontSize: 16)),
                          ),
                          IconButton(
                            icon: const Icon(Icons.delete_outline, color: Colors.red),
                            onPressed: () {
                              setState(() {
                                _wasteData.removeAt(index);
                              });
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(content: Text('Waste log deleted')),
                              );
                            },
                          ),
                        ],
                      ),
                    );
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

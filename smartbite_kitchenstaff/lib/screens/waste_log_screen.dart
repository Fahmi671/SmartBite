import 'package:flutter/material.dart';

class WasteLogScreen extends StatefulWidget {
  const WasteLogScreen({super.key});

  @override
  State<WasteLogScreen> createState() => _WasteLogScreenState();
}

class _WasteLogScreenState extends State<WasteLogScreen> {
  final List<String> _ingredients = ['Chicken (Whole)', 'Rice (kg)', 'Cooking Oil (L)', 'Tomatoes (kg)', 'Eggs (tray)'];
  String? _selectedIngredient;
  final TextEditingController _qtyController = TextEditingController();
  final TextEditingController _reasonController = TextEditingController();

  void _submitLog() {
    if (_selectedIngredient == null || _qtyController.text.isEmpty || _reasonController.text.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Please fill all fields')));
      return;
    }

    // Simulate backend submission
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text('Waste Logged Successfully! Stock deducted.'),
        backgroundColor: Color(0xFF556B2F),
      ),
    );

    // Clear form
    setState(() {
      _selectedIngredient = null;
      _qtyController.clear();
      _reasonController.clear();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Waste Log'),
        backgroundColor: Colors.white,
      ),
      body: SingleChildScrollView(
        child: Center(
          child: Container(
            constraints: const BoxConstraints(maxWidth: 600),
            padding: const EdgeInsets.all(32),
            child: Card(
              color: Colors.white,
              elevation: 2,
              child: Padding(
                padding: const EdgeInsets.all(32.0),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text(
                      'Log Ingredient Waste',
                      style: TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 32),
                    DropdownButtonFormField<String>(
                      decoration: const InputDecoration(
                        labelText: 'Select Ingredient',
                        border: OutlineInputBorder(),
                      ),
                      value: _selectedIngredient,
                      items: _ingredients.map((ing) {
                        return DropdownMenuItem(value: ing, child: Text(ing));
                      }).toList(),
                      onChanged: (val) => setState(() => _selectedIngredient = val),
                    ),
                    const SizedBox(height: 24),
                    TextField(
                      controller: _qtyController,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(
                        labelText: 'Waste Quantity',
                        border: OutlineInputBorder(),
                        suffixText: 'units',
                      ),
                    ),
                    const SizedBox(height: 24),
                    TextField(
                      controller: _reasonController,
                      maxLines: 3,
                      decoration: const InputDecoration(
                        labelText: 'Reason for Waste (e.g. Expired, Dropped, Burnt)',
                        border: OutlineInputBorder(),
                      ),
                    ),
                    const SizedBox(height: 32),
                    ElevatedButton(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.red,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 16),
                      ),
                      onPressed: _submitLog,
                      child: const Text('SUBMIT LOG', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/widgets/quantity.dart';

/// Kitchen staff check how much of each ingredient is left after closing.
/// Every box starts from opening + restock - waste, so they only change what was used today.
class ClosingStockScreen extends StatefulWidget {
  final List<Map<String, dynamic>> ingredients;

  const ClosingStockScreen({super.key, required this.ingredients});

  @override
  State<ClosingStockScreen> createState() => _ClosingStockScreenState();
}

class _ClosingStockScreenState extends State<ClosingStockScreen> {
  late final List<TextEditingController> _controllers;
  late final List<String?> _errors;
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _controllers = widget.ingredients
        .map((ingredient) {
          final quantity = (ingredient['closingQty'] ?? _available(ingredient)) as num?;
          return TextEditingController(text: quantity == null ? '' : quantityText(quantity, ingredient['unit']));
        })
        .toList();
    _errors = List<String?>.filled(widget.ingredients.length, null);
  }

  @override
  void dispose() {
    for (final controller in _controllers) {
      controller.dispose();
    }
    super.dispose();
  }

  /// Opening + restock - waste: what is left when nothing was used. Null when opening is not saved.
  double? _available(Map<String, dynamic> ingredient) {
    final opening = ingredient['openingQty'] as num?;
    if (opening == null) return null;
    final left = opening + (ingredient['restockToday'] as num) - (ingredient['wasteToday'] as num);
    return double.parse(left.toStringAsFixed(3)) + 0.0; // + 0.0 turns -0.000 into 0.000
  }

  /// Checks every quantity, saves them all together, then shows how much was used today.
  Future<void> _saveClosingStock() async {
    bool hasError = false;
    final List<double> parsedValues = [];

    for (int i = 0; i < widget.ingredients.length; i++) {
      final ingredient = widget.ingredients[i];
      final maxClosing = _available(ingredient);
      if (maxClosing == null) {
        _errors[i] = 'Save opening stock first';
        hasError = true;
        parsedValues.add(0);
        continue;
      }
      final value = double.tryParse(_controllers[i].text);

      if (value == null || !value.isFinite || value < 0 || value > maxClosing) {
        _errors[i] = maxClosing < 0
            ? 'Waste exceeds stock. Check opening and restocks.'
            : 'Must be between 0 and ${quantityText(maxClosing, ingredient['unit'])} after waste';
        hasError = true;
        parsedValues.add(0);
      } else if (isHalfPiece(value, ingredient['unit'])) {
        _errors[i] = 'Enter a whole number';
        hasError = true;
        parsedValues.add(0);
      } else {
        _errors[i] = null;
        parsedValues.add(value);
      }
    }

    setState(() {});

    if (hasError) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Fix the highlighted quantities before saving')),
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      // Server recomputes consumption from its own stored values.
      final consumption = await _saveClosing([
        for (int i = 0; i < widget.ingredients.length; i++)
          {'ingredient_id': widget.ingredients[i]['id'], 'quantity': parsedValues[i]},
      ]);

      final buffer = StringBuffer();
      for (int i = 0; i < widget.ingredients.length; i++) {
        final ingredient = widget.ingredients[i];
        ingredient['closingQty'] = parsedValues[i];

        final consumed = consumption[ingredient['id']] ?? 0.0;
        buffer.writeln('${ingredient['name']}: ${quantityText(consumed, ingredient['unit'])} ${ingredient['unit']} consumed');
      }

      if (!mounted) return;
      showDialog(
        context: context,
        builder: (context) => AlertDialog(
          title: const Text('Closing Stock Saved'),
          content: SingleChildScrollView(child: Text(buffer.toString().trim())),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context),
              child: const Text('OK'),
            ),
          ],
        ),
      );
    } on OrderServiceException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  /// Returns Ingredient_ID => consumption for the day, computed server-side.
  Future<Map<String, double>> _saveClosing(List<Map<String, dynamic>> entries) async {
    final response = await ApiClient.post('/stock/closing', {'entries': entries});
    final body = ApiClient.decode(response);
    final consumption = body['consumption'] as Map<String, dynamic>? ?? {};
    return consumption.map((key, value) => MapEntry(key, double.parse(value.toString())));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Closing Stock'),
      ),
      body: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: widget.ingredients.length,
        itemBuilder: (context, index) {
          final ingredient = widget.ingredients[index];
          return Card(
            margin: const EdgeInsets.only(bottom: 12),
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.center,
                children: [
                  Expanded(
                    flex: 2,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          ingredient['name'],
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                        ),
                        Text(
                          'Opening ${ingredient['openingQty'] == null ? 'not saved' : quantityText(ingredient['openingQty'] as num, ingredient['unit'])} + Restock ${quantityText(ingredient['restockToday'] as num, ingredient['unit'])} − Waste ${quantityText(ingredient['wasteToday'] as num, ingredient['unit'])} ${ingredient['unit']}',
                          style: const TextStyle(color: Colors.grey, fontSize: 12),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    flex: 1,
                    child: TextField(
                      controller: _controllers[index],
                      keyboardType: TextInputType.numberWithOptions(decimal: ingredient['unit'] != 'pcs'),
                      textAlign: TextAlign.center,
                      decoration: InputDecoration(
                        labelText: 'Closing Qty',
                        errorText: _errors[index],
                        border: const OutlineInputBorder(),
                      ),
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
      bottomNavigationBar: Container(
        padding: const EdgeInsets.all(20),
        decoration: const BoxDecoration(
          color: Colors.white,
          boxShadow: [
            BoxShadow(color: Color(0x0A000000), blurRadius: 10, offset: Offset(0, -5)),
          ],
        ),
        child: SizedBox(
          width: double.infinity,
          height: 52,
          child: ElevatedButton(
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColors.primary,
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
            ),
            onPressed: _submitting ? null : _saveClosingStock,
            child: _submitting
                ? const SizedBox(
                    width: 24,
                    height: 24,
                    child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                  )
                : const Text('SAVE CLOSING STOCK', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
        ),
      ),
    );
  }
}

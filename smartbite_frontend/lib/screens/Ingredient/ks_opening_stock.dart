import 'package:flutter/material.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/widgets/quantity.dart';

/// Kitchen staff enter how much of each ingredient there is before opening.
class OpeningStockScreen extends StatefulWidget {
  final List<Map<String, dynamic>> ingredients;

  const OpeningStockScreen({super.key, required this.ingredients});

  @override
  State<OpeningStockScreen> createState() => _OpeningStockScreenState();
}

class _OpeningStockScreenState extends State<OpeningStockScreen> {
  late final List<TextEditingController> _controllers;
  late final List<String?> _errors;
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _controllers = widget.ingredients
        .map((ingredient) {
          final quantity = (ingredient['openingQty'] ?? ingredient['previousClosing']) as num?;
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

  // e.g. "Last closing: 4.000 (25 Oct)", so staff can see how old the filled-in number is.
  String _lastClosingLabel(Map<String, dynamic> ingredient) {
    final quantity = ingredient['previousClosing'] as num?;
    final date = DateTime.tryParse(ingredient['previousClosingDate']?.toString() ?? '');
    if (quantity == null) return 'Never counted at closing';
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    final day = date == null ? '' : ' (${date.day} ${months[date.month - 1]})';
    return 'Last closing: ${quantityText(quantity, ingredient['unit'])}$day';
  }

  /// Checks every quantity, then saves them all together.
  Future<void> _saveOpeningStock() async {
    bool hasError = false;
    final List<double> parsedValues = [];

    for (int i = 0; i < widget.ingredients.length; i++) {
      final value = double.tryParse(_controllers[i].text);
      if (value == null || value < 0) {
        _errors[i] = 'Enter a valid non-negative quantity';
        hasError = true;
        parsedValues.add(0);
      } else if (isHalfPiece(value, widget.ingredients[i]['unit'])) {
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
      await _saveOpening([
        for (int i = 0; i < widget.ingredients.length; i++)
          {'ingredient_id': widget.ingredients[i]['id'], 'quantity': parsedValues[i]},
      ]);

      for (int i = 0; i < widget.ingredients.length; i++) {
        widget.ingredients[i]['openingQty'] = parsedValues[i];
      }

      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Opening stock saved')),
        );
      }
    } on OrderServiceException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  /// Sends the opening counts to the server.
  Future<void> _saveOpening(List<Map<String, dynamic>> entries) async {
    final response = await ApiClient.post('/stock/opening', {'entries': entries});
    ApiClient.decode(response);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Opening Stock'),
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
                          'Unit: ${ingredient['unit']}',
                          style: const TextStyle(color: Colors.grey, fontSize: 12),
                        ),
                        Text(
                          _lastClosingLabel(ingredient),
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
                        labelText: 'Opening Qty',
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
            onPressed: _submitting ? null : _saveOpeningStock,
            child: _submitting
                ? const SizedBox(
                    width: 24,
                    height: 24,
                    child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                  )
                : const Text('SAVE OPENING STOCK', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
        ),
      ),
    );
  }
}

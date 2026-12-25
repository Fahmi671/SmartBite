import 'package:flutter/material.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/widgets/quantity.dart';

/// Kitchen staff record ingredients that were thrown away, and why.
class LogWasteScreen extends StatefulWidget {
  final List<Map<String, dynamic>> ingredients;

  const LogWasteScreen({super.key, required this.ingredients});

  @override
  State<LogWasteScreen> createState() => _LogWasteScreenState();
}

class _LogWasteScreenState extends State<LogWasteScreen> {
  static const List<String> _reasons = ['Spoiled', 'Dropped', 'Expired', 'Other'];

  /// Sends one waste record to the server.
  Future<void> _logWaste(String ingredientId, double quantity, String reason) async {
    final response = await ApiClient.post('/waste', {
      'ingredient_id': ingredientId,
      'quantity': quantity,
      'reason': reason,
    });
    ApiClient.decode(response);
  }

  /// Asks for the quantity and reason, then saves it.
  void _openLogDialog(int index) {
    final ingredient = widget.ingredients[index];
    final controller = TextEditingController();
    final scaffoldMessenger = ScaffoldMessenger.of(context);
    String? error;
    String selectedReason = _reasons.first;
    bool saving = false;

    showDialog(
      context: context,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return AlertDialog(
              title: Text('Log Waste — ${ingredient['name']}'),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  TextField(
                    controller: controller,
                    autofocus: true,
                    keyboardType: TextInputType.numberWithOptions(decimal: ingredient['unit'] != 'pcs'),
                    decoration: InputDecoration(
                      labelText: 'Quantity Wasted (${ingredient['unit']})',
                      errorText: error,
                      border: const OutlineInputBorder(),
                    ),
                  ),
                  const SizedBox(height: 16),
                  DropdownButtonFormField<String>(
                    initialValue: selectedReason,
                    decoration: const InputDecoration(
                      labelText: 'Reason',
                      border: OutlineInputBorder(),
                    ),
                    items: _reasons
                        .map((reason) => DropdownMenuItem(value: reason, child: Text(reason)))
                        .toList(),
                    onChanged: (value) {
                      setDialogState(() => selectedReason = value!);
                    },
                  ),
                ],
              ),
              actions: [
                TextButton(
                  onPressed: saving ? null : () => Navigator.pop(context),
                  child: const Text('CANCEL'),
                ),
                ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    foregroundColor: Colors.white,
                  ),
                  onPressed: saving
                      ? null
                      : () async {
                          final value = double.tryParse(controller.text);
                          // The quantity must be a number above 0.
                          if (value == null || value <= 0) {
                            setDialogState(() => error = 'Enter a quantity greater than 0');
                            return;
                          }
                          if (isHalfPiece(value, ingredient['unit'])) {
                            setDialogState(() => error = 'Enter a whole number');
                            return;
                          }

                          setDialogState(() => saving = true);
                          try {
                            await _logWaste(ingredient['id'] as String, value, selectedReason);
                            setState(() {
                              ingredient['wasteToday'] = (ingredient['wasteToday'] as num).toDouble() + value;
                            });
                            if (context.mounted) Navigator.pop(context);
                            scaffoldMessenger.showSnackBar(
                              SnackBar(
                                content: Text(
                                  'Logged ${quantityText(value, ingredient['unit'])} ${ingredient['unit']} waste for ${ingredient['name']} ($selectedReason)',
                                ),
                              ),
                            );
                          } on OrderServiceException catch (e) {
                            setDialogState(() {
                              saving = false;
                              error = e.message;
                            });
                          }
                        },
                  child: saving
                      ? const SizedBox(
                          width: 18,
                          height: 18,
                          child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                        )
                      : const Text('SUBMIT'),
                ),
              ],
            );
          },
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Log Waste'),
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
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          ingredient['name'],
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          'Waste Today: ${quantityText(ingredient['wasteToday'] as num, ingredient['unit'])} ${ingredient['unit']}',
                          style: const TextStyle(color: Colors.red, fontWeight: FontWeight.w600, fontSize: 13),
                        ),
                      ],
                    ),
                  ),
                  ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: Colors.red[700],
                      foregroundColor: Colors.white,
                    ),
                    onPressed: () => _openLogDialog(index),
                    icon: const Icon(Icons.add, size: 18),
                    label: const Text('Log'),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}

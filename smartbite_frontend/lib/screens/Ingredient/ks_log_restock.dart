import 'package:flutter/material.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/widgets/quantity.dart';

/// Kitchen staff record ingredients that were bought during the day.
class LogRestockScreen extends StatefulWidget {
  final List<Map<String, dynamic>> ingredients;

  const LogRestockScreen({super.key, required this.ingredients});

  @override
  State<LogRestockScreen> createState() => _LogRestockScreenState();
}

class _LogRestockScreenState extends State<LogRestockScreen> {
  /// Sends one restock to the server.
  Future<void> _logRestock(String ingredientId, double quantity) async {
    final response = await ApiClient.post('/stock/restock', {
      'ingredient_id': ingredientId,
      'quantity': quantity,
    });
    ApiClient.decode(response);
  }

  /// Asks for the quantity of the chosen ingredient, then saves it.
  void _openLogDialog(int index) {
    final ingredient = widget.ingredients[index];
    final controller = TextEditingController();
    final scaffoldMessenger = ScaffoldMessenger.of(context);
    String? error;
    bool saving = false;

    showDialog(
      context: context,
      builder: (context) {
        return StatefulBuilder(
          builder: (context, setDialogState) {
            return AlertDialog(
              title: Text('Log Restock — ${ingredient['name']}'),
              content: TextField(
                controller: controller,
                autofocus: true,
                keyboardType: TextInputType.numberWithOptions(decimal: ingredient['unit'] != 'pcs'),
                decoration: InputDecoration(
                  labelText: 'Quantity Received (${ingredient['unit']})',
                  errorText: error,
                  border: const OutlineInputBorder(),
                ),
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
                            await _logRestock(ingredient['id'] as String, value);
                            setState(() {
                              ingredient['restockToday'] = (ingredient['restockToday'] as num).toDouble() + value;
                            });
                            if (context.mounted) Navigator.pop(context);
                            scaffoldMessenger.showSnackBar(
                              SnackBar(content: Text('Logged +${quantityText(value, ingredient['unit'])} ${ingredient['unit']} restock for ${ingredient['name']}')),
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
                      : const Text('SAVE'),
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
        title: const Text('Log Restock'),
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
                          'Restock Today: ${quantityText(ingredient['restockToday'] as num, ingredient['unit'])} ${ingredient['unit']}',
                          style: const TextStyle(color: AppColors.primary, fontWeight: FontWeight.w600, fontSize: 13),
                        ),
                      ],
                    ),
                  ),
                  ElevatedButton.icon(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.primary,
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

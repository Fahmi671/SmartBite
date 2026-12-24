import 'package:flutter/material.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';

/// Computes unit price from base price plus selected modifiers.
double calculateUnitPrice(
  double basePrice,
  List<Map<String, dynamic>> availableModifiers,
  Set<String> selectedModifierIds,
) {
  double price = basePrice;
  for (final m in availableModifiers) {
    if (selectedModifierIds.contains(m['Modifier_ID'])) {
      price += double.parse(m['PriceChange'].toString());
    }
  }
  return price;
}

/// Shows the bottom sheet for editing an order item's quantity, modifiers, and remarks.
Future<void> showItemEditSheet(
  BuildContext context, {
  required String title,
  required double basePrice,
  required List<Map<String, dynamic>> availableModifiers,
  int initialQuantity = 1,
  Set<String>? initialSelectedModifierIds,
  bool showRemarks = false,
  String initialRemark = '',
  bool showRemoveButton = false,
  VoidCallback? onRemove,
  required String saveButtonLabel,
  required void Function(int quantity, List<String> modifierIds, String remark)
  onSave,
}) {
  int quantity = initialQuantity;
  final selected = Set<String>.from(
    initialSelectedModifierIds ?? const <String>{},
  );
  final remarkController = TextEditingController(text: initialRemark);

  return showModalBottomSheet(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    builder: (context) {
      return StatefulBuilder(
        builder: (BuildContext context, StateSetter setModalState) {
          final itemTotal =
              calculateUnitPrice(basePrice, availableModifiers, selected) *
              quantity;

          return Container(
            height: MediaQuery.of(context).size.height * 0.85,
            decoration: const BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.only(
                topLeft: Radius.circular(24),
                topRight: Radius.circular(24),
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                // Header
                Container(
                  padding: const EdgeInsets.all(24),
                  decoration: const BoxDecoration(
                    color: AppColors.background,
                    borderRadius: BorderRadius.only(
                      topLeft: Radius.circular(24),
                      topRight: Radius.circular(24),
                    ),
                  ),
                  child: Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              title,
                              style: const TextStyle(
                                fontSize: 22,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              'RM ${basePrice.toStringAsFixed(2)}',
                              style: const TextStyle(
                                fontSize: 16,
                                color: AppColors.primary,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                      ),
                      IconButton(
                        icon: const Icon(Icons.close),
                        onPressed: () => Navigator.pop(context),
                      ),
                    ],
                  ),
                ),

                // Content
                Expanded(
                  child: ListView(
                    padding: const EdgeInsets.all(24),
                    children: [
                      // Quantity
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          const Text(
                            'Quantity',
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                          Container(
                            decoration: BoxDecoration(
                              color: AppColors.background,
                              borderRadius: BorderRadius.circular(30),
                            ),
                            child: Row(
                              children: [
                                IconButton(
                                  icon: const Icon(Icons.remove),
                                  onPressed: () {
                                    if (quantity > 1) {
                                      setModalState(() => quantity--);
                                    }
                                  },
                                ),
                                Text(
                                  quantity.toString(),
                                  style: const TextStyle(
                                    fontSize: 18,
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                                IconButton(
                                  icon: const Icon(Icons.add),
                                  onPressed: () =>
                                      setModalState(() => quantity++),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),

                      const Divider(height: 48),

                      // Modifiers
                      if (availableModifiers.isNotEmpty) ...[
                        const Text(
                          'Modifiers',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 16),
                        ...availableModifiers.map((m) {
                          final priceChange = double.parse(
                            m['PriceChange'].toString(),
                          );
                          final priceLabel = priceChange == 0
                              ? 'Free'
                              : '${priceChange > 0 ? '+' : ''}RM ${priceChange.toStringAsFixed(2)}';
                          return _ModifierCheckbox(
                            title: m['ModifierName'] as String,
                            price: priceLabel,
                            value: selected.contains(m['Modifier_ID']),
                            onChanged: (val) => setModalState(() {
                              if (val == true) {
                                selected.add(m['Modifier_ID'] as String);
                              } else {
                                selected.remove(m['Modifier_ID']);
                              }
                            }),
                          );
                        }),
                        const Divider(height: 48),
                      ],

                      // Remarks
                      if (showRemarks) ...[
                        const Text(
                          'Special Remarks',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 16),
                        TextField(
                          controller: remarkController,
                          maxLines: 3,
                          decoration: InputDecoration(
                            hintText: '',
                            filled: true,
                            fillColor: AppColors.background,
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(12),
                              borderSide: BorderSide.none,
                            ),
                          ),
                        ),
                      ],

                      // Remove
                      if (showRemoveButton) ...[
                        const SizedBox(height: 32),
                        Center(
                          child: TextButton.icon(
                            onPressed: () {
                              Navigator.pop(context);
                              onRemove?.call();
                            },
                            icon: const Icon(Icons.delete, color: Colors.red),
                            label: const Text(
                              'REMOVE ITEM',
                              style: TextStyle(color: Colors.red),
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),

                // Bottom Button
                Container(
                  padding: const EdgeInsets.all(24),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.05),
                        blurRadius: 10,
                        offset: const Offset(0, -5),
                      ),
                    ],
                  ),
                  child: ElevatedButton(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.primary,
                      foregroundColor: Colors.white,
                    ),
                    onPressed: () {
                      Navigator.pop(context);
                      onSave(
                        quantity,
                        selected.toList(),
                        remarkController.text,
                      );
                    },
                    child: Text(
                      '$saveButtonLabel - RM ${itemTotal.toStringAsFixed(2)}',
                      style: const TextStyle(fontWeight: FontWeight.bold),
                    ),
                  ),
                ),
              ],
            ),
          );
        },
      );
    },
  );
}

/// One modifier with its price and a tick box.
class _ModifierCheckbox extends StatelessWidget {
  final String title;
  final String price;
  final bool value;
  final ValueChanged<bool?> onChanged;

  const _ModifierCheckbox({
    required this.title,
    required this.price,
    required this.value,
    required this.onChanged,
  });

  @override
  Widget build(BuildContext context) {
    return CheckboxListTile(
      contentPadding: EdgeInsets.zero,
      controlAffinity: ListTileControlAffinity.leading,
      activeColor: AppColors.primary,
      title: Text(title, style: const TextStyle(fontWeight: FontWeight.w500)),
      subtitle: Text(
        price,
        style: TextStyle(
          color: price.contains('+') ? AppColors.primary : Colors.grey,
          fontWeight: FontWeight.w500,
        ),
      ),
      value: value,
      onChanged: onChanged,
    );
  }
}

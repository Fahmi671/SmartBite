import 'package:flutter/material.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/widgets/item_edit_sheet.dart';
import 'package:smartbite_waiter/widgets/kitchen_ticket_dialog.dart';

/// The waiter checks the cart here, then sends the order to the kitchen.
class CartScreen extends StatefulWidget {
  final List<Map<String, dynamic>> cartItems;
  final bool isAddingToExisting;
  final String orderType;
  final String tableNumber;

  /// The remark for the whole order. Null when adding items to an order that was already sent.
  final TextEditingController? remarkController;

  const CartScreen({
    super.key,
    required this.cartItems,
    required this.orderType,
    required this.tableNumber,
    this.isAddingToExisting = false,
    this.remarkController,
  });

  @override
  State<CartScreen> createState() => _CartScreenState();
}

class _CartScreenState extends State<CartScreen> {
  bool _submitting = false;

  String get _orderRemark => widget.remarkController?.text.trim() ?? '';

  /// Saves the new order on the server.
  Future<Map<String, dynamic>> _createOrder({
    required String orderType,
    int? tableNumber,
    required List<Map<String, dynamic>> items,
  }) async {
    final response = await ApiClient.post('/orders', {
      'order_type': orderType,
      'table_number': tableNumber,
      'special_remark': _orderRemark.isEmpty ? null : _orderRemark,
      'items': items,
    });
    return ApiClient.decode(response);
  }

  /// Sends the kitchen ticket to the print queue.
  Future<List<Map<String, dynamic>>> _queuePrintJob(
    String orderId, {
    required String jobType,
    required String title,
    String? subtitle,
    required List<Map<String, dynamic>> items,
  }) async {
    final response = await ApiClient.post('/print-jobs', {
      'order_id': orderId,
      'job_type': jobType,
      'title': title,
      'subtitle': subtitle,
      'items': items,
    });
    final job = ApiClient.decode(response);
    return (job['Items'] as List).cast<Map<String, dynamic>>();
  }

  /// Changes or removes an item in the cart.
  void _editItem(int index) {
    final itemData = widget.cartItems[index];
    final menuItem = itemData['item'] as Map<String, dynamic>;
    final modifiers = (menuItem['Modifiers'] as List)
        .cast<Map<String, dynamic>>();
    final basePrice = double.parse(menuItem['Price'].toString());

    showItemEditSheet(
      context,
      title: 'Edit: ${menuItem['ItemName']}',
      basePrice: basePrice,
      availableModifiers: modifiers,
      initialQuantity: itemData['quantity'] as int,
      initialSelectedModifierIds: Set<String>.from(
        itemData['selectedModifierIds'] as List? ?? [],
      ),
      showRemarks: true,
      initialRemark: itemData['remark'] as String? ?? '',
      showRemoveButton: true,
      onRemove: () {
        setState(() => widget.cartItems.removeAt(index));
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Item removed from order')),
        );
      },
      saveButtonLabel: 'SAVE CHANGES',
      onSave: (quantity, modifierIds, remark) {
        setState(() {
          final selectedModifiers = modifiers.where(
            (m) => modifierIds.contains(m['Modifier_ID']),
          );
          widget.cartItems[index] = {
            'item': menuItem,
            'quantity': quantity,
            'selectedModifierIds': modifierIds,
            'modifiers': selectedModifiers
                .map((m) => m['ModifierName'] as String)
                .toList(),
            'remark': remark,
            'total':
                calculateUnitPrice(basePrice, modifiers, modifierIds.toSet()) *
                quantity,
          };
        });
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Item updated successfully')),
        );
      },
    );
  }

  /// Saves the order, sends the kitchen ticket, then returns to the home screen.
  Future<void> _submitOrder() async {
    // Guards against double-submit.
    if (_submitting) return;
    setState(() => _submitting = true);
    final orderTypeLabel = widget.orderType == 'DineIn'
        ? 'Dine-in'
        : widget.orderType;
    try {
      final order = await _createOrder(
        orderType: orderTypeLabel,
        tableNumber: int.tryParse(widget.tableNumber),
        items: widget.cartItems.map((cartItem) {
          final menuItem = cartItem['item'] as Map<String, dynamic>;
          return {
            'menu_item_id': menuItem['MenuItem_ID'],
            'quantity': cartItem['quantity'],
            'modifier_ids': cartItem['selectedModifierIds'],
            'remark': cartItem['remark'],
          };
        }).toList(),
      );

      if (!mounted) return;

      final ticketItems = widget.cartItems.map((cartItem) {
        final menuItem = cartItem['item'] as Map<String, dynamic>;
        return {
          'name': menuItem['ItemName'],
          'category': menuItem['Category'],
          'quantity': cartItem['quantity'],
          'modifiers': cartItem['modifiers'],
          'remark': cartItem['remark'],
        };
      }).toList();
      final subtitle = buildTicketInfo(
        orderId: order['Order_ID'] as String,
        orderType: orderTypeLabel,
        tableNumber: widget.tableNumber,
      );

      // The order is already saved, so report a print failure without resubmitting it.
      late final List<Map<String, dynamic>> queuedTicketItems;
      try {
        queuedTicketItems = await _queuePrintJob(
          order['Order_ID'] as String,
          jobType: 'New Order',
          title: 'NEW ORDER TICKET',
          subtitle: subtitle,
          items: ticketItems,
        );
      } catch (_) {
        if (!mounted) return;
        final messenger = ScaffoldMessenger.of(context);
        Navigator.of(context).popUntil((route) => route.isFirst);
        messenger.showSnackBar(
          const SnackBar(
            content: Text(
              'Order saved, but the kitchen ticket could not be queued. Open the order and reprint it.',
            ),
          ),
        );
        return;
      }

      if (!mounted) return;

      await showKitchenTicket(
        context,
        title: 'NEW ORDER TICKET',
        subtitle: subtitle,
        items: queuedTicketItems,
        remark: _orderRemark,
      );

      if (mounted) {
        Navigator.of(context).popUntil((route) => route.isFirst);
      }
    } on OrderServiceException catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    double grandTotal = widget.cartItems.fold(
      0,
      (sum, item) => sum + item['total'],
    );

    return Scaffold(
      appBar: AppBar(title: const Text('Review Order')),
      body: widget.cartItems.isEmpty
          ? const Center(child: Text('Cart is empty'))
          : ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: widget.cartItems.length + (widget.remarkController == null ? 0 : 1),
              itemBuilder: (context, index) {
                if (index == widget.cartItems.length) {
                  return Card(
                    margin: EdgeInsets.zero,
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text('Remark', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
                          const SizedBox(height: 12),
                          TextField(
                            controller: widget.remarkController,
                            maxLines: 3,
                            maxLength: 255,
                            decoration: InputDecoration(
                              counterText: '',
                              filled: true,
                              fillColor: AppColors.background,
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(12),
                                borderSide: BorderSide.none,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  );
                }
                final item = widget.cartItems[index];
                final menuItem = item['item'] as Map<String, dynamic>;
                final List<String> modifiers = (item['modifiers'] as List)
                    .cast<String>();
                final String remark = item['remark'] as String? ?? '';

                return Card(
                  margin: const EdgeInsets.only(bottom: 16),
                  clipBehavior: Clip.antiAlias,
                  child: InkWell(
                    onTap: () => _editItem(index),
                    child: Padding(
                      padding: const EdgeInsets.all(16.0),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 10,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: AppColors.background,
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Text(
                                  '${item['quantity']}x',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.bold,
                                    fontSize: 16,
                                  ),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      menuItem['ItemName'] as String,
                                      style: const TextStyle(
                                        fontSize: 18,
                                        fontWeight: FontWeight.bold,
                                      ),
                                    ),
                                    const SizedBox(height: 8),
                                    if (modifiers.isNotEmpty) ...[
                                      const Text(
                                        'Modifiers:',
                                        style: TextStyle(
                                          fontSize: 12,
                                          fontWeight: FontWeight.bold,
                                          color: Colors.grey,
                                        ),
                                      ),
                                      ...modifiers.map(
                                        (m) => Text(
                                          '• $m',
                                          style: const TextStyle(fontSize: 14),
                                        ),
                                      ),
                                      const SizedBox(height: 8),
                                    ],
                                    if (remark.isNotEmpty) ...[
                                      Container(
                                        padding: const EdgeInsets.all(8),
                                        decoration: BoxDecoration(
                                          color: AppColors
                                              .warningBg, // Light yellow
                                          borderRadius: BorderRadius.circular(
                                            8,
                                          ),
                                          border: Border.all(
                                            color: AppColors.warningIcon
                                                .withValues(alpha: 0.3),
                                          ), // 30% opacity yellow
                                        ),
                                        child: Row(
                                          children: [
                                            const Icon(
                                              Icons.info_outline,
                                              size: 16,
                                              color: AppColors.warningIcon,
                                            ),
                                            const SizedBox(width: 8),
                                            Expanded(
                                              child: Text(
                                                remark,
                                                style: const TextStyle(
                                                  fontSize: 13,
                                                  color: AppColors.warningText,
                                                  fontStyle: FontStyle.italic,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                              Text(
                                'RM ${item['total'].toStringAsFixed(2)}',
                                style: const TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                  color: AppColors.primary,
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  ),
                );
              },
            ),
      bottomNavigationBar: widget.cartItems.isEmpty
          ? null
          : Container(
              padding: const EdgeInsets.all(24),
              decoration: const BoxDecoration(
                color: Colors.white,
                boxShadow: [
                  BoxShadow(
                    color: Color(0x0A000000), // 5% opacity black
                    blurRadius: 10,
                    offset: Offset(0, -5),
                  ),
                ],
              ),
              child: SafeArea(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        const Expanded(
                          child: Text(
                            'Total Amount',
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w600,
                              color: Colors.grey,
                            ),
                          ),
                        ),
                        Text(
                          'RM ${grandTotal.toStringAsFixed(2)}',
                          style: const TextStyle(
                            fontSize: 24,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 20),
                    SizedBox(
                      width: double.infinity,
                      height: 56,
                      child: ElevatedButton(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: AppColors.primary,
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(16),
                          ),
                        ),
                        onPressed: _submitting
                            ? null
                            : () {
                                if (widget.isAddingToExisting) {
                                  Navigator.pop(context, widget.cartItems);
                                  return;
                                }
                                _submitOrder();
                              },
                        child: _submitting
                            ? const SizedBox(
                                width: 24,
                                height: 24,
                                child: CircularProgressIndicator(
                                  color: Colors.white,
                                  strokeWidth: 2,
                                ),
                              )
                            : Text(
                                widget.isAddingToExisting
                                    ? 'ADD TO ORDER'
                                    : 'SUBMIT ORDER',
                                style: const TextStyle(
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
    );
  }
}

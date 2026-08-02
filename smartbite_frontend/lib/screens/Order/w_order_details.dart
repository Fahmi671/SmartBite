import 'package:flutter/material.dart';
import 'package:smartbite_waiter/screens/Payment/w_payment.dart';
import 'package:smartbite_waiter/screens/Order/w_menu.dart';
import 'package:smartbite_waiter/screens/Payment/w_receipt.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/widgets/item_edit_sheet.dart';
import 'package:smartbite_waiter/widgets/kitchen_ticket_dialog.dart';

class OrderDetailScreen extends StatefulWidget {
  final String orderId;

  const OrderDetailScreen({super.key, required this.orderId});

  @override
  State<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends State<OrderDetailScreen> {
  bool _loading = true;
  String? _loadError;
  Map<String, dynamic>? _order;
  List<Map<String, dynamic>> _items = [];
  List<Map<String, dynamic>> _menuItems = [];
  bool _mutating = false;

  bool _hasUnsavedChanges = false;
  final List<Map<String, dynamic>> _pendingAddedItems = [];
  final List<Map<String, dynamic>> _pendingUpdatedItems = [];
  final List<Map<String, dynamic>> _pendingCancelledItems = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    if (!mounted) return;
    setState(() {
      _loading = true;
      _loadError = null;
    });
    try {
      final results = await Future.wait([
        _fetchOrderDetail(widget.orderId),
        _fetchMenuItems(),
      ]);
      final order = results[0] as Map<String, dynamic>;
      final menuItems = results[1] as List<Map<String, dynamic>>;

      if (!mounted) return;
      setState(() {
        _order = order;
        _menuItems = menuItems;
        _items = (order['Items'] as List).map((raw) {
          final item = raw as Map<String, dynamic>;
          final modifiers = (item['Modifiers'] as List).cast<Map<String, dynamic>>();
          return {
            'orderItemId': item['OrderItem_ID'],
            'menuItemId': item['MenuItem_ID'],
            'name': item['ItemName'],
            'quantity': item['Quantity'],
            'subtotal': double.parse(item['Subtotal'].toString()),
            'modifierIds': modifiers.map((m) => m['Modifier_ID'] as String).toList(),
            'modifiers': modifiers.map((m) => m['ModifierName'] as String).toList(),
          };
        }).toList();
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _loadError = e.toString();
        _loading = false;
      });
    }
  }

  Color _orderStatusColor(String status) {
    switch (status) {
      case 'Paid':
        return AppColors.statusPaid;
      case 'Open':
      default:
        return AppColors.statusOpen;
    }
  }

  Future<Map<String, dynamic>> _fetchOrderDetail(String orderId) async {
    final response = await ApiClient.get('/orders/$orderId');
    return ApiClient.decode(response);
  }

  Future<List<Map<String, dynamic>>> _fetchMenuItems() async {
    final response = await ApiClient.get('/menu-items');
    return ApiClient.decodeList(response).cast<Map<String, dynamic>>();
  }

  Map<String, dynamic>? _menuItemFor(String menuItemId) {
    for (final m in _menuItems) {
      if (m['MenuItem_ID'] == menuItemId) return m;
    }
    return null;
  }

  void _editItem(int index) {
    final orderItem = _items[index];
    final menuItem = _menuItemFor(orderItem['menuItemId'] as String);
    final availableModifiers = (menuItem?['Modifiers'] as List? ?? []).cast<Map<String, dynamic>>();
    final basePrice = menuItem != null
        ? double.parse(menuItem['Price'].toString())
        : (orderItem['subtotal'] as double) / (orderItem['quantity'] as int);

    showItemEditSheet(
      context,
      title: 'Edit: ${orderItem['name']}',
      basePrice: basePrice,
      availableModifiers: availableModifiers,
      initialQuantity: orderItem['quantity'] as int,
      initialSelectedModifierIds: Set<String>.from(orderItem['modifierIds'] as List),
      showRemoveButton: true,
      onRemove: () => _removeItem(index),
      saveButtonLabel: 'SAVE CHANGES',
      onSave: (quantity, modifierIds, remark) => _saveItemEdit(index, quantity, modifierIds),
    );
  }

  Future<void> _saveItemEdit(int index, int quantity, List<String> modifierIds) async {
    final orderItem = _items[index];
    setState(() => _mutating = true);
    try {
      await _updateItem(
        widget.orderId,
        orderItem['orderItemId'] as String,
        quantity: quantity,
        modifierIds: modifierIds,
      );
      await _load();
      setState(() {
        _pendingUpdatedItems.removeWhere((e) => e['orderItemId'] == orderItem['orderItemId']);
        _pendingUpdatedItems.add({
          'orderItemId': orderItem['orderItemId'],
          'name': orderItem['name'],
          'quantity': quantity,
          'modifiers': orderItem['modifiers'],
          'label': 'UPDATE',
        });
        _hasUnsavedChanges = true;
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Item updated — tap SAVE CHANGES to send the correction to the kitchen')),
        );
      }
    } on OrderServiceException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _mutating = false);
    }
  }

  Future<void> _updateItem(
    String orderId,
    String itemId, {
    required int quantity,
    List<String> modifierIds = const [],
  }) async {
    final response = await ApiClient.patch('/orders/$orderId/items/$itemId', {
      'quantity': quantity,
      'modifier_ids': modifierIds,
    });
    ApiClient.decode(response);
  }

  Future<void> _deleteItem(String orderId, String itemId) async {
    final response = await ApiClient.delete('/orders/$orderId/items/$itemId');
    ApiClient.decode(response);
  }

  Future<void> _removeItem(int index) async {
    final orderItem = _items[index];
    setState(() => _mutating = true);
    try {
      await _deleteItem(widget.orderId, orderItem['orderItemId'] as String);
      await _load();
      setState(() {
        _pendingUpdatedItems.removeWhere((e) => e['orderItemId'] == orderItem['orderItemId']);
        _pendingCancelledItems.add({
          'name': orderItem['name'],
          'quantity': orderItem['quantity'],
          'modifiers': orderItem['modifiers'],
          'label': 'CANCEL',
        });
        _hasUnsavedChanges = true;
      });
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Item removed — tap SAVE CHANGES to send the correction to the kitchen')),
        );
      }
    } on OrderServiceException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _mutating = false);
    }
  }

  Future<void> _addItems(List<Map<String, dynamic>> cartItems) async {
    setState(() => _mutating = true);
    try {
      for (final cartItem in cartItems) {
        final menuItem = cartItem['item'] as Map<String, dynamic>;
        await _addItem(
          widget.orderId,
          menuItemId: menuItem['MenuItem_ID'] as String,
          quantity: cartItem['quantity'] as int,
          modifierIds: (cartItem['selectedModifierIds'] as List).cast<String>(),
        );
        _pendingAddedItems.add({
          'name': menuItem['ItemName'],
          'quantity': cartItem['quantity'],
          'modifiers': cartItem['modifiers'],
          'label': 'ADD-ON',
        });
      }
      await _load();
      setState(() => _hasUnsavedChanges = true);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Item(s) added — tap SAVE CHANGES to print the add-on ticket')),
        );
      }
    } on OrderServiceException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
    } finally {
      if (mounted) setState(() => _mutating = false);
    }
  }

  Future<void> _addItem(
    String orderId, {
    required String menuItemId,
    required int quantity,
    List<String> modifierIds = const [],
  }) async {
    final response = await ApiClient.post('/orders/$orderId/items', {
      'menu_item_id': menuItemId,
      'quantity': quantity,
      'modifier_ids': modifierIds,
    });
    ApiClient.decode(response);
  }

  // Queues a kitchen print job, ignoring failures.
  Future<void> _queuePrintJob(String jobType, String title, String subtitle, List<Map<String, dynamic>> items) async {
    try {
      final response = await ApiClient.post('/print-jobs', {
        'order_id': widget.orderId,
        'job_type': jobType,
        'title': title,
        'subtitle': subtitle,
        'items': items,
      });
      ApiClient.decode(response);
    } on OrderServiceException {
      // Ignored.
    }
  }

  Future<void> _reprintTicket() async {
    final subtitle = buildTicketInfo(
      orderId: widget.orderId,
      orderType: _order?['OrderType'] as String? ?? '',
      tableNumber: _order?['TableNumber']?.toString() ?? 'N/A',
    );
    final items = _items.map((item) => {
          'name': item['name'],
          'quantity': item['quantity'],
          'modifiers': item['modifiers'],
        }).toList();

    await _queuePrintJob('Reprint', 'REPRINT TICKET', subtitle, items);
    if (!mounted) return;

    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(content: Text('Ticket sent to kitchen printer')),
    );
  }

  // Opens the receipt for a paid order, or a payment picker if split across multiple payments.
  Future<void> _openReceipt() async {
    List<Map<String, dynamic>> payments;
    try {
      payments = await _fetchPayments(widget.orderId);
    } on OrderServiceException catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      return;
    }

    if (!mounted) return;

    if (payments.length > 1) {
      _showPaymentHistory(payments);
      return;
    }

    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => ReceiptScreen(orderId: widget.orderId),
      ),
    );
  }

  Future<List<Map<String, dynamic>>> _fetchPayments(String orderId) async {
    final response = await ApiClient.get('/orders/$orderId/payments');
    return ApiClient.decodeList(response).cast<Map<String, dynamic>>();
  }

  void _showPaymentHistory(List<Map<String, dynamic>> payments) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.only(topLeft: Radius.circular(24), topRight: Radius.circular(24)),
      ),
      builder: (context) {
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: SingleChildScrollView(
              child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  'Payment History — Order ${widget.orderId}',
                  style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 4),
                const Text(
                  'This order was paid across multiple transactions.',
                  style: TextStyle(color: Colors.grey, fontSize: 13),
                ),
                const SizedBox(height: 16),
                ...payments.asMap().entries.map((entry) {
                  final index = entry.key;
                  final payment = entry.value;
                  final amount = double.parse(payment['AmountPaid'].toString());
                  return Container(
                    margin: const EdgeInsets.only(bottom: 12),
                    padding: const EdgeInsets.all(16),
                    decoration: BoxDecoration(
                      color: AppColors.background,
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                'Payment ${index + 1} · ${payment['PaymentMethod']}',
                                style: const TextStyle(fontWeight: FontWeight.bold),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                '${payment['PaymentDate']} ${payment['PaymentTime']}',
                                style: const TextStyle(color: Colors.grey, fontSize: 12),
                              ),
                            ],
                          ),
                        ),
                        Text(
                          'RM ${amount.toStringAsFixed(2)}',
                          style: const TextStyle(fontWeight: FontWeight.bold, color: AppColors.primary),
                        ),
                        const SizedBox(width: 12),
                        ElevatedButton(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppColors.primary,
                            foregroundColor: Colors.white,
                          ),
                          onPressed: () {
                            Navigator.pop(context); // close the picker
                            Navigator.push(
                              context,
                              MaterialPageRoute(
                                builder: (context) => ReceiptScreen(
                                  orderId: widget.orderId,
                                  paymentId: payment['Payment_ID'] as String,
                                ),
                              ),
                            );
                          },
                          child: const Text('View'),
                        ),
                      ],
                    ),
                  );
                }),
              ],
              ),
            ),
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final isOrderOpen = _order?['OrderStatus'] == 'Open';
    final currentTotal = _order != null ? double.parse(_order!['TotalAmount'].toString()) : 0.0;

    return Scaffold(
      appBar: AppBar(
        title: Text('Order ${widget.orderId}'),
        actions: [
          if (isOrderOpen) ...[
            IconButton(
              icon: const Icon(Icons.print_outlined),
              tooltip: 'Reprint Ticket',
              onPressed: _mutating ? null : _reprintTicket,
            ),
            IconButton(
              icon: const Icon(Icons.add_circle_outline),
              tooltip: 'Add Item',
              onPressed: _mutating
                  ? null
                  : () async {
                      final result = await Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => MenuScreen(
                            orderType: _order!['OrderType'] as String,
                            tableNumber: _order!['TableNumber']?.toString() ?? 'N/A',
                            isAddingToExisting: true,
                          ),
                        ),
                      );
                      if (result != null && result is List<Map<String, dynamic>> && context.mounted) {
                        await _addItems(result);
                      }
                    },
            ),
          ],
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _loadError != null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text('Failed to load order: $_loadError', textAlign: TextAlign.center),
                        const SizedBox(height: 16),
                        ElevatedButton(onPressed: _load, child: const Text('Retry')),
                      ],
                    ),
                  ),
                )
              : ListView(
        padding: const EdgeInsets.all(24),
        children: [
          // Info Card
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: AppColors.border),
              boxShadow: const [
                BoxShadow(
                  color: Color(0x05000000),
                  blurRadius: 4,
                  offset: Offset(0, 2),
                ),
              ],
            ),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Order Type',
                          style: TextStyle(color: Colors.grey, fontSize: 12),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          _order!['OrderType'] as String,
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                        ),
                      ],
                    ),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        const Text(
                          'Table',
                          style: TextStyle(color: Colors.grey, fontSize: 12),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          _order!['TableNumber']?.toString() ?? 'N/A',
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                        ),
                      ],
                    ),
                  ],
                ),
                const Padding(
                  padding: EdgeInsets.symmetric(vertical: 16),
                  child: Divider(),
                ),
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Time',
                          style: TextStyle(color: Colors.grey, fontSize: 12),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          _order!['OrderTime'] as String,
                          style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                        ),
                      ],
                    ),
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.end,
                      children: [
                        const Text(
                          'Status',
                          style: TextStyle(color: Colors.grey, fontSize: 12),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          _order!['OrderStatus'] as String,
                          style: TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 16,
                            color: _orderStatusColor(_order!['OrderStatus']),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ],
            ),
          ),

          const SizedBox(height: 32),
          const Text(
            'Ordered Items',
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.bold,
            ),
          ),
          const SizedBox(height: 16),

          ..._items.asMap().entries.map((entry) {
            int idx = entry.key;
            Map<String, dynamic> item = entry.value;
            bool canEditItem = isOrderOpen && !_mutating;

            return InkWell(
              onTap: canEditItem ? () => _editItem(idx) : null,
              child: Padding(
                padding: const EdgeInsets.only(bottom: 16),
                child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: AppColors.background,
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Text(
                      '${item['quantity']}x',
                      style: const TextStyle(fontWeight: FontWeight.bold),
                    ),
                  ),
                  const SizedBox(width: 12),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          item['name'] as String,
                          style: const TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        if ((item['modifiers'] as List).isNotEmpty)
                          Padding(
                            padding: const EdgeInsets.only(top: 4),
                            child: Text(
                              (item['modifiers'] as List).join(', '),
                              style: const TextStyle(
                                fontSize: 12,
                                color: Colors.grey,
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Text(
                        'RM ${(item['subtotal'] as double).toStringAsFixed(2)}',
                        style: const TextStyle(
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      if (canEditItem)
                        Row(
                          children: [
                            IconButton(
                              icon: const Icon(Icons.delete, size: 18, color: Colors.red),
                              padding: EdgeInsets.zero,
                              constraints: const BoxConstraints(),
                              onPressed: () => _removeItem(idx),
                            ),
                          ],
                        ),
                    ],
                  ),
                ],
              ),
            ),
          );
        }),

          if (_items.isEmpty)
            const Padding(
              padding: EdgeInsets.all(32.0),
              child: Center(
                child: Text('No items in this order.', style: TextStyle(color: Colors.grey)),
              ),
            ),

          const Divider(),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              const Text(
                'Total Amount',
                style: TextStyle(
                  fontSize: 18,
                  fontWeight: FontWeight.bold,
                ),
              ),
              Text(
                'RM ${currentTotal.toStringAsFixed(2)}',
                style: const TextStyle(
                  fontSize: 20,
                  fontWeight: FontWeight.bold,
                  color: AppColors.primary,
                ),
              ),
            ],
          ),
        ],
      ),
      bottomNavigationBar: _loading || _loadError != null
          ? null
          : !isOrderOpen
          ? Container(
              width: double.infinity,
              padding: const EdgeInsets.all(20),
              decoration: const BoxDecoration(
                color: Colors.white,
                boxShadow: [
                  BoxShadow(
                    color: Color(0x0A000000),
                    blurRadius: 10,
                    offset: Offset(0, -5),
                  ),
                ],
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Text(
                    'This order has been paid in full.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: Colors.grey, fontWeight: FontWeight.w500),
                  ),
                  const SizedBox(height: 12),
                  SizedBox(
                    width: double.infinity,
                    height: 48,
                    child: OutlinedButton.icon(
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppColors.primary,
                        side: const BorderSide(color: AppColors.primary),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      onPressed: _openReceipt,
                      icon: const Icon(Icons.receipt_long),
                      label: const Text('VIEW RECEIPT'),
                    ),
                  ),
                ],
              ),
            )
          : Container(
              padding: const EdgeInsets.all(24),
              decoration: const BoxDecoration(
                color: Colors.white,
                boxShadow: [
                  BoxShadow(
                    color: Color(0x0A000000),
                    blurRadius: 10,
                    offset: Offset(0, -5),
                  ),
                ],
              ),
              child: SizedBox(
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
                  onPressed: _mutating
                      ? null
                      : (_hasUnsavedChanges
                      ? () async {
                          final addOns = List<Map<String, dynamic>>.from(_pendingAddedItems);
                          final corrections = [
                            ..._pendingUpdatedItems,
                            ..._pendingCancelledItems,
                          ];
                          final subtitle = buildTicketInfo(
                            orderId: widget.orderId,
                            orderType: _order!['OrderType'] as String,
                            tableNumber: _order!['TableNumber']?.toString() ?? 'N/A',
                          );

                          setState(() {
                            _hasUnsavedChanges = false;
                            _pendingAddedItems.clear();
                            _pendingUpdatedItems.clear();
                            _pendingCancelledItems.clear();
                          });

                          // Combine add-ons and corrections into one slip if both exist.
                          if (addOns.isNotEmpty && corrections.isNotEmpty) {
                            final combined = [...addOns, ...corrections];
                            await _queuePrintJob('Update', 'ORDER UPDATE', subtitle, combined);
                            if (!context.mounted) return;
                            await showKitchenTicket(
                              context,
                              title: 'ORDER UPDATE',
                              subtitle: subtitle,
                              items: combined,
                            );
                          } else if (addOns.isNotEmpty) {
                            await _queuePrintJob('Add-On', 'ADD-ON TICKET', subtitle, addOns);
                            if (!context.mounted) return;
                            await showKitchenTicket(
                              context,
                              title: 'ADD-ON TICKET',
                              subtitle: subtitle,
                              items: addOns,
                            );
                          } else if (corrections.isNotEmpty) {
                            await _queuePrintJob('Correction', 'CORRECTION SLIP', subtitle, corrections);
                            if (!context.mounted) return;
                            await showKitchenTicket(
                              context,
                              title: 'CORRECTION SLIP',
                              subtitle: subtitle,
                              items: corrections,
                            );
                          }
                        }
                      : (_items.isEmpty
                          ? null
                          : () {
                              Map<String, dynamic> checkoutOrder = {
                                'id': widget.orderId,
                                'table': _order!['TableNumber']?.toString() ?? 'N/A',
                                'type': _order!['OrderType'],
                                'items': _items.length,
                                'total': currentTotal,
                                'itemsList': _items.map((item) => {
                                  'orderItemId': item['orderItemId'],
                                  'name': item['name'],
                                  'quantity': item['quantity'],
                                  'modifiers': item['modifiers'],
                                  'price': item['subtotal'],
                                }).toList(),
                              };
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (context) => PaymentScreen(order: checkoutOrder),
                                ),
                              );
                            })),
                  child: Text(
                    _hasUnsavedChanges ? 'SAVE CHANGES' : 'PROCEED TO PAYMENT',
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                ),
              ),
            ),
    );
  }
}

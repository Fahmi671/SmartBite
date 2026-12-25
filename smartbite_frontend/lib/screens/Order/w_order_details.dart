import 'package:flutter/material.dart';
import 'package:smartbite_waiter/screens/Payment/w_payment.dart';
import 'package:smartbite_waiter/screens/Order/w_menu.dart';
import 'package:smartbite_waiter/screens/Payment/w_receipt.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/widgets/confirm_dialog.dart';
import 'package:smartbite_waiter/widgets/item_edit_sheet.dart';
import 'package:smartbite_waiter/widgets/kitchen_ticket_dialog.dart';

/// One order: view it, change its items, reprint the ticket, or go to payment.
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
  double _amountPaid = 0;
  bool _hasUnallocatedPayments = false;

  // Changes stay on this phone until SAVE CHANGES. An item's 'change' is 'add', 'update' or null.
  final List<String> _removedItemIds = [];
  bool get _hasUnsavedChanges => _removedItemIds.isNotEmpty || _items.any((item) => item['change'] != null);

  @override
  void initState() {
    super.initState();
    _load();
  }

  /// Loads the order, the menu and what was already paid.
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
        _fetchPaymentSummary(widget.orderId),
      ]);
      final order = results[0] as Map<String, dynamic>;
      final menuItems = results[1] as List<Map<String, dynamic>>;
      final paymentSummary = results[2] as Map<String, dynamic>;
      final paidQuantities = {
        for (final item
            in (paymentSummary['Items'] as List).cast<Map<String, dynamic>>())
          item['OrderItem_ID']: item['PaidQuantity'],
      };

      if (!mounted) return;
      setState(() {
        _order = order;
        _removedItemIds.clear();
        _menuItems = menuItems;
        _amountPaid = double.parse(paymentSummary['AlreadyPaid'].toString());
        _hasUnallocatedPayments =
            paymentSummary['HasUnallocatedPayments'] == true;
        _items = (order['Items'] as List).map((raw) {
          final item = raw as Map<String, dynamic>;
          final modifiers = (item['Modifiers'] as List)
              .cast<Map<String, dynamic>>();
          return {
            'orderItemId': item['OrderItem_ID'],
            'menuItemId': item['MenuItem_ID'],
            'name': item['ItemName'],
            'category': item['Category'],
            'quantity': item['Quantity'],
            'subtotal': double.parse(item['Subtotal'].toString()),
            'paidQuantity': paidQuantities[item['OrderItem_ID']] ?? 0,
            'remark': item['Remark'] as String? ?? '',
            'modifierIds': modifiers
                .map((m) => m['Modifier_ID'] as String)
                .toList(),
            'modifiers': modifiers
                .map((m) => m['ModifierName'] as String)
                .toList(),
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

  /// The colour for each order status.
  Color _orderStatusColor(String status) {
    switch (status) {
      case 'Paid':
        return AppColors.statusPaid;
      case 'Cancelled':
        return Colors.red;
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

  /// Finds the menu item of an order item, or null if it is not on the menu.
  Map<String, dynamic>? _menuItemFor(String menuItemId) {
    for (final m in _menuItems) {
      if (m['MenuItem_ID'] == menuItemId) return m;
    }
    return null;
  }

  /// Opens the sheet to change the quantity, modifiers and remark of an item.
  void _editItem(int index) {
    final orderItem = _items[index];
    final menuItem = _menuItemFor(orderItem['menuItemId'] as String);
    final availableModifiers = (menuItem?['Modifiers'] as List? ?? [])
        .cast<Map<String, dynamic>>();
    final basePrice = menuItem != null
        ? double.parse(menuItem['Price'].toString())
        : (orderItem['subtotal'] as double) / (orderItem['quantity'] as int);

    showItemEditSheet(
      context,
      title: 'Edit: ${orderItem['name']}',
      basePrice: basePrice,
      availableModifiers: availableModifiers,
      initialQuantity: orderItem['quantity'] as int,
      initialSelectedModifierIds: Set<String>.from(
        orderItem['modifierIds'] as List,
      ),
      showRemarks: true,
      initialRemark: orderItem['remark'] as String? ?? '',
      showRemoveButton: (orderItem['paidQuantity'] as int) == 0,
      onRemove: () => _removeItem(index),
      saveButtonLabel: 'SAVE CHANGES',
      onSave: (quantity, modifierIds, remark) =>
          _saveItemEdit(index, quantity, modifierIds, remark),
    );
  }

  /// Puts the change on the screen. It is sent to the server only with SAVE CHANGES.
  void _saveItemEdit(int index, int quantity, List<String> modifierIds, String remark) {
    final item = _items[index];
    final menuItem = _menuItemFor(item['menuItemId'] as String);
    final modifiers = (menuItem?['Modifiers'] as List? ?? []).cast<Map<String, dynamic>>();
    final basePrice = menuItem != null
        ? double.parse(menuItem['Price'].toString())
        : (item['subtotal'] as double) / (item['quantity'] as int);
    final unitPrice = calculateUnitPrice(basePrice, modifiers, modifierIds.toSet());
    setState(() {
      _items[index] = {
        ...item,
        'quantity': quantity,
        'modifierIds': modifierIds,
        'modifiers': [
          for (final m in modifiers)
            if (modifierIds.contains(m['Modifier_ID'])) m['ModifierName'] as String,
        ],
        'remark': remark,
        'subtotal': (unitPrice < 0 ? 0.0 : unitPrice) * quantity,
        'change': item['change'] ?? 'update',
      };
    });
  }

  /// Takes an item off the screen. It is removed on the server only with SAVE CHANGES.
  void _removeItem(int index) {
    setState(() {
      final item = _items.removeAt(index);
      if (item['change'] != 'add') _removedItemIds.add(item['orderItemId'] as String);
    });
  }

  /// Adds the items chosen on the menu screen to this order.
  void _addItems(List<Map<String, dynamic>> cartItems) {
    setState(() {
      for (final cartItem in cartItems) {
        final menuItem = cartItem['item'] as Map<String, dynamic>;
        _items.add({
          'orderItemId': null,
          'menuItemId': menuItem['MenuItem_ID'],
          'name': menuItem['ItemName'],
          'category': menuItem['Category'],
          'quantity': cartItem['quantity'],
          'subtotal': (cartItem['total'] as num).toDouble(),
          'paidQuantity': 0,
          'remark': cartItem['remark'] as String? ?? '',
          'modifierIds': (cartItem['selectedModifierIds'] as List).cast<String>(),
          'modifiers': (cartItem['modifiers'] as List).cast<String>(),
          'change': 'add',
        });
      }
    });
  }

  // Sends every change and the kitchen ticket in one request, so either all of it is saved or none.
  Future<void> _saveChanges() async {
    if (_items.isEmpty &&
        !await confirmDialog(context, 'Cancel this order?', 'Every item was removed. The kitchen will be told to cancel it.', 'CANCEL ORDER')) {
      return;
    }
    if (!mounted) return;

    Map<String, dynamic> line(Map<String, dynamic> item) => {
      'quantity': item['quantity'],
      'modifier_ids': item['modifierIds'],
      'remark': item['remark'],
    };
    setState(() => _mutating = true);
    try {
      final response = ApiClient.decode(await ApiClient.post('/orders/${widget.orderId}/changes', {
        'add': [
          for (final item in _items)
            if (item['change'] == 'add') {'menu_item_id': item['menuItemId'], ...line(item)},
        ],
        'update': [
          for (final item in _items)
            if (item['change'] == 'update') {'order_item_id': item['orderItemId'], ...line(item)},
        ],
        'remove': _removedItemIds,
      }));
      final ticket = response['Ticket'] as Map<String, dynamic>;
      await _load();
      if (!mounted) return;
      await showKitchenTicket(
        context,
        title: ticket['Title'] as String,
        subtitle: ticket['Subtitle'] as String,
        items: (ticket['Items'] as List).cast<Map<String, dynamic>>(),
      );
    } on OrderServiceException catch (e) {
      // No answer in time: it may be saved already, so show what the server has instead of sending it twice.
      if (e.statusCode == 408) await _load();
      if (!mounted) return;
      ScaffoldMessenger.of(context)..clearSnackBars()..showSnackBar(
        SnackBar(
          content: Text(
            e.statusCode == 408 ? 'The server was slow. Check the order below before changing it again.' : e.message,
          ),
        ),
      );
    } finally {
      if (mounted) setState(() => _mutating = false);
    }
  }

  // Queue failures are handled by the action that requested the ticket.
  Future<List<Map<String, dynamic>>> _queuePrintJob(
    String jobType,
    String title,
    String subtitle,
    List<Map<String, dynamic>> items,
  ) async {
    final response = await ApiClient.post('/print-jobs', {
      'order_id': widget.orderId,
      'job_type': jobType,
      'title': title,
      'subtitle': subtitle,
      'items': items,
    });
    final job = ApiClient.decode(response);
    return (job['Items'] as List).cast<Map<String, dynamic>>();
  }

  /// Sends the whole order to the kitchen printer again.
  Future<void> _reprintTicket() async {
    final subtitle = buildTicketInfo(
      orderId: widget.orderId,
      orderType: _order?['OrderType'] as String? ?? '',
      tableNumber: _order?['TableNumber']?.toString() ?? 'N/A',
    );
    final items = _items
        .map(
          (item) => {
            'name': item['name'],
            'category': item['category'],
            'quantity': item['quantity'],
            'modifiers': item['modifiers'],
            'remark': item['remark'],
          },
        )
        .toList();

    try {
      await _queuePrintJob('Reprint', 'REPRINT TICKET', subtitle, items);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text('Could not queue ticket: $e')));
      return;
    }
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
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      }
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

  Future<Map<String, dynamic>> _fetchPaymentSummary(String orderId) async {
    final response = await ApiClient.get('/orders/$orderId/payment');
    return ApiClient.decode(response);
  }

  /// Lists every payment of a split bill, so the waiter can open the right receipt.
  void _showPaymentHistory(List<Map<String, dynamic>> payments) {
    showModalBottomSheet(
      context: context,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.only(
          topLeft: Radius.circular(24),
          topRight: Radius.circular(24),
        ),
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
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.bold,
                    ),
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
                    final amount = double.parse(
                      payment['AmountPaid'].toString(),
                    );
                    final allocationSummary = ((payment['Items'] as List?) ?? [])
                        .map(
                          (item) =>
                              '${item['QuantityPaid']}x ${item['ItemName']}',
                        )
                        .join(', ');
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
                                  style: const TextStyle(
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                                const SizedBox(height: 2),
                                Text(
                                  '${payment['PaymentDate']} ${payment['PaymentTime']}',
                                  style: const TextStyle(
                                    color: Colors.grey,
                                    fontSize: 12,
                                  ),
                                ),
                                if (allocationSummary.isNotEmpty)
                                  Text(
                                    allocationSummary,
                                    style: const TextStyle(
                                      color: Colors.grey,
                                      fontSize: 12,
                                    ),
                                  ),
                              ],
                            ),
                          ),
                          Text(
                            'RM ${amount.toStringAsFixed(2)}',
                            style: const TextStyle(
                              fontWeight: FontWeight.bold,
                              color: AppColors.primary,
                            ),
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
    final currentTotal = _items.fold<double>(0, (sum, item) => sum + (item['subtotal'] as double));
    final remainingBalance = (currentTotal - _amountPaid)
        .clamp(0.0, currentTotal)
        .toDouble();

    return PopScope(
      canPop: !_hasUnsavedChanges && !_mutating,
      onPopInvokedWithResult: (didPop, _) async {
        if (didPop || _mutating) return;
        final discard = await confirmDialog(context, 'Discard changes?', 'Your changes to this order are not saved yet.', 'DISCARD');
        if (discard && context.mounted) Navigator.pop(context);
      },
      child: Scaffold(
      appBar: AppBar(
        title: Text('Order ${widget.orderId}'),
        actions: [
          if (isOrderOpen) ...[
            IconButton(
              icon: const Icon(Icons.print_outlined),
              tooltip: 'Reprint Ticket',
              onPressed: _mutating || _hasUnsavedChanges ? null : _reprintTicket,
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
                            tableNumber:
                                _order!['TableNumber']?.toString() ?? 'N/A',
                            isAddingToExisting: true,
                          ),
                        ),
                      );
                      if (result != null &&
                          result is List<Map<String, dynamic>> &&
                          context.mounted) {
                        _addItems(result);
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
                    Text(
                      'Failed to load order: $_loadError',
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: _load,
                      child: const Text('Retry'),
                    ),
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
                                style: TextStyle(
                                  color: Colors.grey,
                                  fontSize: 12,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                _order!['OrderType'] as String,
                                style: const TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 16,
                                ),
                              ),
                            ],
                          ),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              const Text(
                                'Table',
                                style: TextStyle(
                                  color: Colors.grey,
                                  fontSize: 12,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                _order!['TableNumber']?.toString() ?? 'N/A',
                                style: const TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 16,
                                ),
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
                                style: TextStyle(
                                  color: Colors.grey,
                                  fontSize: 12,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                _order!['OrderTime'] as String,
                                style: const TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 16,
                                ),
                              ),
                            ],
                          ),
                          Column(
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              const Text(
                                'Status',
                                style: TextStyle(
                                  color: Colors.grey,
                                  fontSize: 12,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                _order!['OrderStatus'] as String,
                                style: TextStyle(
                                  fontWeight: FontWeight.bold,
                                  fontSize: 16,
                                  color: _orderStatusColor(
                                    _order!['OrderStatus'],
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ],
                      ),
                      if ((_order!['SpecialRemark'] as String? ?? '').isNotEmpty) ...[
                        const SizedBox(height: 16),
                        const Align(
                          alignment: Alignment.centerLeft,
                          child: Text('Order Remark', style: TextStyle(color: Colors.grey, fontSize: 12)),
                        ),
                        const SizedBox(height: 4),
                        Align(
                          alignment: Alignment.centerLeft,
                          child: Text(
                            _order!['SpecialRemark'] as String,
                            style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),

                const SizedBox(height: 32),
                const Text(
                  'Ordered Items',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 16),

                ..._items.asMap().entries.map((entry) {
                  int idx = entry.key;
                  Map<String, dynamic> item = entry.value;
                  bool canEditItem =
                      isOrderOpen &&
                      !_hasUnallocatedPayments &&
                      (item['paidQuantity'] as int) == 0 &&
                      !_mutating;

                  return InkWell(
                    onTap: canEditItem ? () => _editItem(idx) : null,
                    child: Padding(
                      padding: const EdgeInsets.only(bottom: 16),
                      child: Row(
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
                              ),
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
                                if ((item['remark'] as String).isNotEmpty)
                                  Padding(
                                    padding: const EdgeInsets.only(top: 4),
                                    child: Text(
                                      'Note: ${item['remark']}',
                                      style: const TextStyle(
                                        fontSize: 12,
                                        color: Colors.grey,
                                      ),
                                    ),
                                  ),
                                if ((item['paidQuantity'] as int) > 0)
                                  Padding(
                                    padding: const EdgeInsets.only(top: 4),
                                    child: Text(
                                      'Paid: ${item['paidQuantity']} of ${item['quantity']}',
                                      style: const TextStyle(
                                        fontSize: 12,
                                        color: Colors.green,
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
                              if (canEditItem &&
                                  (item['paidQuantity'] as int) == 0)
                                Row(
                                  children: [
                                    IconButton(
                                      icon: const Icon(
                                        Icons.delete,
                                        size: 18,
                                        color: Colors.red,
                                      ),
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
                      child: Text(
                        'No items in this order.',
                        style: TextStyle(color: Colors.grey),
                      ),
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
                if (isOrderOpen && _amountPaid > 0) ...[
                  const SizedBox(height: 12),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text('Already paid'),
                      Text('RM ${_amountPaid.toStringAsFixed(2)}'),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      const Text(
                        'Remaining balance',
                        style: TextStyle(fontWeight: FontWeight.bold),
                      ),
                      Text(
                        'RM ${remainingBalance.toStringAsFixed(2)}',
                        style: const TextStyle(
                          fontWeight: FontWeight.bold,
                          color: AppColors.primary,
                        ),
                      ),
                    ],
                  ),
                ],
                if (isOrderOpen && _hasUnallocatedPayments)
                  const Padding(
                    padding: EdgeInsets.only(top: 12),
                    child: Text(
                      'An earlier payment has no item breakdown. Pay the remaining balance in one payment; item edits and split payments are unavailable for this order.',
                      style: TextStyle(color: Colors.deepOrange, fontSize: 13),
                    ),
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
                  Text(
                    _order!['OrderStatus'] == 'Cancelled' ? 'This order was cancelled.' : 'This order has been paid in full.',
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      color: Colors.grey,
                      fontWeight: FontWeight.w500,
                    ),
                  ),
                  const SizedBox(height: 12),
                  if (_order!['OrderStatus'] != 'Cancelled') SizedBox(
                    width: double.infinity,
                    height: 48,
                    child: OutlinedButton.icon(
                      style: OutlinedButton.styleFrom(
                        foregroundColor: AppColors.primary,
                        side: const BorderSide(color: AppColors.primary),
                        shape: RoundedRectangleBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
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
                            ? _saveChanges
                            : (_items.isEmpty
                                  ? null
                                  : () {
                                      Map<String, dynamic> checkoutOrder = {
                                        'id': widget.orderId,
                                        'table':
                                            _order!['TableNumber']
                                                ?.toString() ??
                                            'N/A',
                                        'type': _order!['OrderType'],
                                        'items': _items.length,
                                        'total': remainingBalance,
                                        'splitPaymentAllowed':
                                            !_hasUnallocatedPayments,
                                        'itemsList': _items
                                            .map((item) {
                                              final quantity =
                                                  (item['quantity'] as int) -
                                                  (item['paidQuantity'] as int);
                                              return {
                                                'orderItemId':
                                                    item['orderItemId'],
                                                'name': item['name'],
                                                'quantity': quantity,
                                                'modifiers': item['modifiers'],
                                                'price':
                                                    item['subtotal'] /
                                                    (item['quantity'] as int) *
                                                    quantity,
                                              };
                                            })
                                            .where(
                                              (item) =>
                                                  (item['quantity'] as int) > 0,
                                            )
                                            .toList(),
                                      };
                                      Navigator.push(
                                        context,
                                        MaterialPageRoute(
                                          builder: (context) => PaymentScreen(
                                            order: checkoutOrder,
                                          ),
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
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'paymentscreen.dart';
import 'menuscreen.dart';
import 'receipt_screen.dart';
import '../theme/app_colors.dart';
import '../utils/order_status.dart';
import '../widgets/kitchen_ticket_dialog.dart';

class OrderDetailScreen extends StatefulWidget {
  final Map<String, dynamic> order;

  const OrderDetailScreen({super.key, required this.order});

  @override
  State<OrderDetailScreen> createState() => _OrderDetailScreenState();
}

class _OrderDetailScreenState extends State<OrderDetailScreen> {
  late List<Map<String, dynamic>> _items;
  bool _hasUnsavedChanges = false;

  // Snapshots kept only until the next SAVE CHANGES, so the printed
  // add-on ticket / correction slip can show exactly what changed.
  final List<Map<String, dynamic>> _pendingAddedItems = [];
  final List<Map<String, dynamic>> _pendingUpdatedItems = [];
  final List<Map<String, dynamic>> _pendingCancelledItems = [];

  // An item still sitting in _pendingAddedItems hasn't been printed to the
  // kitchen yet, so editing or removing it updates/cancels the pending
  // addition itself rather than creating a separate correction-slip entry.
  void _trackUpdate(Map<String, dynamic> item) {
    if (_pendingAddedItems.any((e) => identical(e, item))) return;
    _pendingUpdatedItems.removeWhere((e) => identical(e['_source'], item));
    _pendingUpdatedItems.add({
      '_source': item,
      'name': item['name'],
      'quantity': item['quantity'],
      'modifiers': item['modifiers'],
      'label': 'UPDATE',
    });
  }

  void _trackCancellation(Map<String, dynamic> item) {
    if (_pendingAddedItems.any((e) => identical(e, item))) {
      _pendingAddedItems.removeWhere((e) => identical(e, item));
      return;
    }
    _pendingUpdatedItems.removeWhere((e) => identical(e['_source'], item));
    _pendingCancelledItems.add({
      'name': item['name'],
      'quantity': item['quantity'],
      'modifiers': item['modifiers'],
      'label': 'CANCEL',
    });
  }

  @override
  void initState() {
    super.initState();
    // Initialize dummy items based on parent order status
    _items = [
      {
        'name': 'Nasi Goreng Kampung',
        'quantity': 2,
        'modifiers': ['Add Fried Egg'],
        'price': 17.00,
        'isPaid': false,
      },
      {
        'name': 'Teh O Ais',
        'quantity': 2,
        'modifiers': [],
        'price': 4.00,
        'isPaid': false,
      },
      if (widget.order['items'] > 2)
        {
          'name': 'Bihun Tomyam',
          'quantity': 1,
          'modifiers': ['Extra Spicy'],
          'price': 7.50,
          'isPaid': false,
        }
    ];
  }

  void _editItem(int index) {
    final item = _items[index];
    int quantity = item['quantity'];
    List<String> currentModifiers = List<String>.from(item['modifiers'] ?? []);
    
    bool addEgg = currentModifiers.contains('Add Fried Egg');
    bool noVeg = currentModifiers.contains('No Veg');
    bool extraSpicy = currentModifiers.contains('Extra Spicy');
    
    double modifierPrice = (addEgg ? 1.50 : 0.0) * quantity;
    double baseUnitPrice = (((item['price'] as num) - modifierPrice) / quantity).toDouble();

    final TextEditingController remarkController = TextEditingController(text: item['remark'] ?? '');

    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (context) {
        return StatefulBuilder(
          builder: (BuildContext context, StateSetter setModalState) {
            double itemTotal = (baseUnitPrice + (addEgg ? 1.50 : 0.0)) * quantity;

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
                                'Edit: ${item['name']}',
                                style: const TextStyle(
                                  fontSize: 22,
                                  fontWeight: FontWeight.bold,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                'RM ${baseUnitPrice.toStringAsFixed(2)}',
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
                                    onPressed: () {
                                      setModalState(() => quantity++);
                                    },
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                        
                        const Divider(height: 48),

                        // Modifiers
                        const Text(
                          'Modifiers',
                          style: TextStyle(
                            fontSize: 16,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 16),
                        
                        _buildModifierCheckbox(
                          title: 'Add Fried Egg',
                          price: '+RM 1.50',
                          value: addEgg,
                          onChanged: (val) => setModalState(() => addEgg = val!),
                        ),
                        _buildModifierCheckbox(
                          title: 'No Vegetables',
                          price: 'Free',
                          value: noVeg,
                          onChanged: (val) => setModalState(() => noVeg = val!),
                        ),
                        _buildModifierCheckbox(
                          title: 'Extra Spicy',
                          price: 'Free',
                          value: extraSpicy,
                          onChanged: (val) => setModalState(() => extraSpicy = val!),
                        ),

                        const Divider(height: 48),

                        // Remarks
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
                        
                        const SizedBox(height: 32),
                        Center(
                          child: TextButton.icon(
                            onPressed: () {
                              setState(() {
                                _trackCancellation(item);
                                _items.removeAt(index);
                                _hasUnsavedChanges = true;
                              });
                              Navigator.pop(context);
                              ScaffoldMessenger.of(context).showSnackBar(
                                const SnackBar(content: Text('Item removed — tap SAVE CHANGES to send the correction to the kitchen')),
                              );
                            },
                            icon: const Icon(Icons.delete, color: Colors.red),
                            label: const Text('REMOVE ITEM', style: TextStyle(color: Colors.red)),
                          ),
                        ),
                      ],
                    ),
                  ),

                  // Bottom Button
                  Container(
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
                    child: ElevatedButton(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppColors.primary,
                        foregroundColor: Colors.white,
                        padding: const EdgeInsets.symmetric(vertical: 16),
                        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                      ),
                      onPressed: () {
                        setState(() {
                          List<String> modifiers = [];
                          if (addEgg) modifiers.add('Add Fried Egg');
                          if (noVeg) modifiers.add('No Veg');
                          if (extraSpicy) modifiers.add('Extra Spicy');

                          item['quantity'] = quantity;
                          item['modifiers'] = modifiers;
                          item['remark'] = remarkController.text;
                          item['price'] = itemTotal;
                          _hasUnsavedChanges = true;
                          _trackUpdate(item);
                        });
                        Navigator.pop(context);
                        ScaffoldMessenger.of(context).showSnackBar(
                          const SnackBar(content: Text('Item updated — tap SAVE CHANGES to send the correction to the kitchen')),
                        );
                      },
                      child: Text('SAVE CHANGES - RM ${itemTotal.toStringAsFixed(2)}', style: const TextStyle(fontWeight: FontWeight.bold)),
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

  Widget _buildModifierCheckbox({
    required String title,
    required String price,
    required bool value,
    required ValueChanged<bool?> onChanged,
  }) {
    return CheckboxListTile(
      contentPadding: EdgeInsets.zero,
      controlAffinity: ListTileControlAffinity.leading,
      activeColor: AppColors.primary,
      title: Text(
        title,
        style: const TextStyle(fontWeight: FontWeight.w500),
      ),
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

  // Opens the receipt for a Paid order. Orders settled across more than one
  // transaction (split payment) don't have a single receipt — each payment
  // covered different items, possibly by a different method — so those show
  // a Payment History picker instead of one combined receipt.
  void _openReceipt(double currentTotal) {
    final payments = widget.order['payments'] as List?;

    if (payments != null && payments.length > 1) {
      _showPaymentHistory(payments.cast<Map<String, dynamic>>());
      return;
    }

    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => ReceiptScreen(
          order: {
            ...widget.order,
            'tableNumber': widget.order['table'],
            'itemsList': _items,
          },
          paymentMethod: (widget.order['paymentMethod'] as String?) ?? 'Cash',
          amountPaid: currentTotal,
          changeDue: 0,
          isReview: true,
          showPaymentMethod: false,
        ),
      ),
    );
  }

  double _paymentAmount(Map<String, dynamic> payment) {
    // item['price'] is already the line total for that item's quantity
    // throughout this app (see _items in initState, and how ReceiptScreen
    // sums selectedItems) — it is not a per-unit price, so it must not be
    // multiplied by quantity again here.
    final items = payment['items'] as List;
    return items.fold(0.0, (sum, item) => sum + (item['price'] as num));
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
                  'Payment History — Order ${widget.order['id']}',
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
                  final amount = _paymentAmount(payment);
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
                                'Payment ${index + 1} · ${payment['method']}',
                                style: const TextStyle(fontWeight: FontWeight.bold),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                payment['time'],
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
                                  order: {
                                    ...widget.order,
                                    'tableNumber': widget.order['table'],
                                  },
                                  paymentMethod: payment['method'],
                                  amountPaid: amount,
                                  changeDue: 0,
                                  selectedItems: (payment['items'] as List).cast<Map<String, dynamic>>(),
                                  isReview: true,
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
    bool isOrderOpen = widget.order['status'] == 'Open';
    double currentTotal = _items.fold(0, (sum, item) => sum + item['price']);

    return Scaffold(
      appBar: AppBar(
        title: Text('Order ${widget.order['id']}'),
        actions: [
          if (isOrderOpen) ...[
            IconButton(
              icon: const Icon(Icons.print_outlined),
              tooltip: 'Reprint Ticket',
              onPressed: () {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('Ticket reprinted to kitchen printer')),
                );
              },
            ),
            IconButton(
              icon: const Icon(Icons.add_circle_outline),
              tooltip: 'Add Item',
              onPressed: () async {
                final result = await Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (context) => MenuScreen(
                      orderType: widget.order['type'],
                      tableNumber: widget.order['table'],
                      isAddingToExisting: true,
                    ),
                  ),
                );
                if (result != null && result is List<Map<String, dynamic>> && context.mounted) {
                  setState(() {
                    for (var cartItem in result) {
                      final menuItem = cartItem['item'];
                      final newItem = {
                        'name': menuItem['name'],
                        'quantity': cartItem['quantity'],
                        'modifiers': cartItem['modifiers'],
                        'price': cartItem['total'],
                        'isPaid': false,
                      };
                      _items.add(newItem);
                      _pendingAddedItems.add(newItem);
                    }
                    _hasUnsavedChanges = true;
                  });
                  ScaffoldMessenger.of(context).showSnackBar(
                    const SnackBar(content: Text('Item(s) added — tap SAVE CHANGES to print the add-on ticket')),
                  );
                }
              },
            ),
          ],
        ],
      ),
      body: ListView(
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
                          widget.order['type'],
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
                          widget.order['table'],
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
                          widget.order['time'],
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
                          widget.order['status'],
                          style: TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 16,
                            color: orderStatusColor(widget.order['status']),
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
            bool canEditItem = isOrderOpen && item['isPaid'] != true;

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
                          item['name'],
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
                        'RM ${item['price'].toStringAsFixed(2)}',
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
                              onPressed: () {
                                setState(() {
                                  _trackCancellation(item);
                                  _items.removeAt(idx);
                                  _hasUnsavedChanges = true;
                                });
                                ScaffoldMessenger.of(context).showSnackBar(
                                  const SnackBar(content: Text('Item removed — tap SAVE CHANGES to send the correction to the kitchen')),
                                );
                              },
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
      bottomNavigationBar: !isOrderOpen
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
                      onPressed: () => _openReceipt(currentTotal),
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
                  onPressed: _hasUnsavedChanges
                      ? () async {
                          final addOns = List<Map<String, dynamic>>.from(_pendingAddedItems);
                          final corrections = [
                            ..._pendingUpdatedItems,
                            ..._pendingCancelledItems,
                          ];
                          final subtitle = 'Order ${widget.order['id']} • Table ${widget.order['table']}';

                          setState(() {
                            _hasUnsavedChanges = false;
                            _pendingAddedItems.clear();
                            _pendingUpdatedItems.clear();
                            _pendingCancelledItems.clear();
                          });

                          if (addOns.isNotEmpty) {
                            await showKitchenTicket(
                              context,
                              title: 'ADD-ON TICKET',
                              subtitle: subtitle,
                              items: addOns,
                            );
                          }
                          if (corrections.isNotEmpty && context.mounted) {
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
                              Map<String, dynamic> checkoutOrder = Map.from(widget.order);
                              checkoutOrder['itemsList'] = _items;
                              Navigator.push(
                                context,
                                MaterialPageRoute(
                                  builder: (context) => PaymentScreen(order: checkoutOrder),
                                ),
                              );
                            }),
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

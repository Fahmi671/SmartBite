import 'package:flutter/material.dart';
import 'package:smartbite_waiter/screens/Payment/w_payment_confirmation.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';

/// The waiter chooses cash or QR, and whether to split the bill.
class PaymentScreen extends StatefulWidget {
  final Map<String, dynamic> order;

  const PaymentScreen({super.key, required this.order});

  @override
  State<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends State<PaymentScreen> {
  String _paymentMethod = 'Cash'; // Cash or QR
  bool _isSplitPayment = false;
  final Map<String, int> _selectedQuantities = {};

  @override
  void initState() {
    super.initState();
    _initQuantities();
  }

  /// Starts with no items chosen for the split bill.
  void _initQuantities() {
    final items = widget.order['itemsList'] as List? ?? [];
    for (final item in items) {
      _selectedQuantities[item['orderItemId'] as String] = 0;
    }
  }

  /// Adds up the price of the items chosen for the split bill.
  double _calculateSplitAmount() {
    double total = 0.0;
    final items = widget.order['itemsList'] as List? ?? [];
    for (final item in items) {
      int qty = _selectedQuantities[item['orderItemId']] ?? 0;
      if (qty > 0) {
        // price is the line total for the item's original quantity — need unit price.
        double originalQty = (item['quantity'] as num).toDouble();
        double price = (item['price'] as num).toDouble();
        double unitPrice = price / originalQty;
        total += unitPrice * qty;
      }
    }
    return total;
  }

  /// The chosen items with the quantity and price to pay now.
  List<Map<String, dynamic>> _getSelectedItemsList() {
    List<Map<String, dynamic>> selectedList = [];
    final items = widget.order['itemsList'] as List? ?? [];
    for (final item in items) {
      int qty = _selectedQuantities[item['orderItemId']] ?? 0;
      if (qty > 0) {
        double originalQty = (item['quantity'] as num).toDouble();
        double price = (item['price'] as num).toDouble();
        double unitPrice = price / originalQty;

        var selectedItem = Map<String, dynamic>.from(item);
        selectedItem['quantity'] = qty;
        selectedItem['price'] = unitPrice * qty;
        selectedList.add(selectedItem);
      }
    }
    return selectedList;
  }

  /// Opens the confirmation screen with the amount to pay.
  void _goToConfirmation() {
    double amountToPay = _isSplitPayment
        ? _calculateSplitAmount()
        : widget.order['total'];

    // Block proceeding with a zero amount in split mode.
    if (_isSplitPayment && amountToPay <= 0) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Select at least one item to pay for.')),
      );
      return;
    }

    List<Map<String, dynamic>>? selectedItems = _isSplitPayment
        ? _getSelectedItemsList()
        : null;

    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => PaymentConfirmationScreen(
          order: widget.order,
          paymentMethod: _paymentMethod,
          amountToPay: amountToPay,
          selectedItems: selectedItems,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Payment')),
      body: ListView(
        padding: const EdgeInsets.all(24),
        children: [
          // Bill Summary
          Container(
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: AppColors.border),
            ),
            child: Column(
              children: [
                const Text(
                  'Total Amount Due',
                  style: TextStyle(color: Colors.grey, fontSize: 14),
                ),
                const SizedBox(height: 8),
                Text(
                  'RM ${widget.order['total'].toStringAsFixed(2)}',
                  style: const TextStyle(
                    fontSize: 36,
                    fontWeight: FontWeight.bold,
                    color: AppColors.textPrimary,
                  ),
                ),
                const SizedBox(height: 16),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 8,
                  ),
                  decoration: BoxDecoration(
                    color: AppColors.background,
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    'Order ${widget.order['id']} • ${widget.order['items']} Items',
                    style: const TextStyle(fontWeight: FontWeight.w500),
                  ),
                ),
              ],
            ),
          ),

          const SizedBox(height: 32),

          // Split Payment Section
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: AppColors.border),
            ),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'Split Payment',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                    Switch(
                      value: _isSplitPayment,
                      onChanged: widget.order['splitPaymentAllowed'] == false
                          ? null
                          : (value) {
                              setState(() {
                                _isSplitPayment = value;
                              });
                            },
                      activeThumbColor: AppColors.primary,
                    ),
                  ],
                ),
                if (widget.order['splitPaymentAllowed'] == false)
                  const Padding(
                    padding: EdgeInsets.only(top: 8),
                    child: Text(
                      'An earlier payment has no item breakdown. Pay the remaining balance in one payment.',
                      style: TextStyle(color: Colors.deepOrange, fontSize: 13),
                    ),
                  ),
                if (_isSplitPayment) ...[
                  const Divider(height: 32),
                  const Text(
                    'Select items to pay',
                    style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                  ),
                  const SizedBox(height: 16),
                  ...((widget.order['itemsList'] as List? ?? []).map((item) {
                    String orderItemId = item['orderItemId'] as String;
                    int originalQty = (item['quantity'] as num).toInt();
                    int selectedQty = _selectedQuantities[orderItemId] ?? 0;
                    double price = (item['price'] as num).toDouble();
                    double unitPrice = price / originalQty;

                    return Padding(
                      padding: const EdgeInsets.only(bottom: 12),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  item['name'],
                                  style: const TextStyle(
                                    fontWeight: FontWeight.w500,
                                  ),
                                ),
                                Text(
                                  'RM ${unitPrice.toStringAsFixed(2)} each',
                                  style: const TextStyle(
                                    color: Colors.grey,
                                    fontSize: 12,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          Container(
                            decoration: BoxDecoration(
                              color: AppColors.background,
                              borderRadius: BorderRadius.circular(20),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                IconButton(
                                  padding: EdgeInsets.zero,
                                  constraints: const BoxConstraints(),
                                  icon: const Icon(Icons.remove, size: 20),
                                  onPressed: selectedQty > 0
                                      ? () {
                                          setState(() {
                                            _selectedQuantities[orderItemId] =
                                                selectedQty - 1;
                                          });
                                        }
                                      : null,
                                  color: AppColors.primary,
                                ),
                                const SizedBox(width: 8),
                                Text(
                                  '$selectedQty / $originalQty',
                                  style: const TextStyle(
                                    fontWeight: FontWeight.bold,
                                  ),
                                ),
                                const SizedBox(width: 8),
                                IconButton(
                                  padding: EdgeInsets.zero,
                                  constraints: const BoxConstraints(),
                                  icon: const Icon(Icons.add, size: 20),
                                  onPressed: selectedQty < originalQty
                                      ? () {
                                          setState(() {
                                            _selectedQuantities[orderItemId] =
                                                selectedQty + 1;
                                          });
                                        }
                                      : null,
                                  color: AppColors.primary,
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    );
                  }).toList()),
                  const SizedBox(height: 16),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: AppColors.surfaceTint,
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(
                        color: AppColors.primary.withValues(alpha: 0.3),
                      ),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        const Expanded(child: Text('Total for selected items:')),
                        Text(
                          'RM ${_calculateSplitAmount().toStringAsFixed(2)}',
                          style: const TextStyle(
                            fontWeight: FontWeight.bold,
                            color: AppColors.primary,
                            fontSize: 18,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          ),

          const SizedBox(height: 32),
          const Text(
            'Payment Method',
            style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 16),

          Row(
            children: [
              Expanded(child: _buildMethodOption('Cash', Icons.payments)),
              const SizedBox(width: 16),
              Expanded(child: _buildMethodOption('QR Pay', Icons.qr_code_2)),
            ],
          ),
        ],
      ),
      bottomNavigationBar: Container(
        padding: const EdgeInsets.all(24),
        decoration: BoxDecoration(
          color: Colors.white,
          boxShadow: [
            BoxShadow(
              color: const Color(0x0A000000),
              blurRadius: 10,
              offset: const Offset(0, -5),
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
            onPressed: _goToConfirmation,
            child: const Text(
              'NEXT',
              style: TextStyle(fontWeight: FontWeight.bold),
            ),
          ),
        ),
      ),
    );
  }

  /// The Cash or QR button.
  Widget _buildMethodOption(String title, IconData icon) {
    final isSelected = _paymentMethod == title;

    return GestureDetector(
      onTap: () {
        setState(() {
          _paymentMethod = title;
        });
      },
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(vertical: 20),
        decoration: BoxDecoration(
          color: isSelected ? AppColors.surfaceTint : Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: isSelected ? AppColors.primary : AppColors.border,
            width: 2,
          ),
        ),
        child: Column(
          children: [
            Icon(
              icon,
              size: 32,
              color: isSelected ? AppColors.primary : Colors.grey[400],
            ),
            const SizedBox(height: 8),
            Text(
              title,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w600,
                color: isSelected ? AppColors.primary : Colors.grey[600],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

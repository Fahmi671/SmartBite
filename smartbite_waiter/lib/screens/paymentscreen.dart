import 'package:flutter/material.dart';
import 'payment_confirmation_screen.dart';

class PaymentScreen extends StatefulWidget {
  final Map<String, dynamic> order;

  const PaymentScreen({super.key, required this.order});

  @override
  State<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends State<PaymentScreen> {
  String _paymentMethod = 'Cash'; // Cash or QR
  bool _isSplitPayment = false;
  Map<int, int> _selectedQuantities = {};

  @override
  void initState() {
    super.initState();
    _initQuantities();
  }

  void _initQuantities() {
    final items = widget.order['itemsList'] as List? ?? [];
    for (int i = 0; i < items.length; i++) {
      _selectedQuantities[i] = 0;
    }
  }

  double _calculateSplitAmount() {
    double total = 0.0;
    final items = widget.order['itemsList'] as List? ?? [];
    for (int i = 0; i < items.length; i++) {
      int qty = _selectedQuantities[i] ?? 0;
      if (qty > 0) {
        // Assume price is total price for the item's original quantity.
        // We need unit price.
        double originalQty = (items[i]['quantity'] as num).toDouble();
        double price = (items[i]['price'] as num).toDouble();
        double unitPrice = price / originalQty;
        total += unitPrice * qty;
      }
    }
    return total;
  }

  List<Map<String, dynamic>> _getSelectedItemsList() {
    List<Map<String, dynamic>> selectedList = [];
    final items = widget.order['itemsList'] as List? ?? [];
    for (int i = 0; i < items.length; i++) {
      int qty = _selectedQuantities[i] ?? 0;
      if (qty > 0) {
        double originalQty = (items[i]['quantity'] as num).toDouble();
        double price = (items[i]['price'] as num).toDouble();
        double unitPrice = price / originalQty;
        
        var selectedItem = Map<String, dynamic>.from(items[i]);
        selectedItem['quantity'] = qty;
        selectedItem['price'] = unitPrice * qty;
        selectedList.add(selectedItem);
      }
    }
    return selectedList;
  }

  void _goToConfirmation() {
    double amountToPay = _isSplitPayment 
        ? _calculateSplitAmount() 
        : widget.order['total'];
        
    List<Map<String, dynamic>>? selectedItems = _isSplitPayment ? _getSelectedItemsList() : null;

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
      appBar: AppBar(
        title: const Text('Payment'),
      ),
      body: ListView(
        padding: const EdgeInsets.all(24),
        children: [
          // Bill Summary
          Container(
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: const Color(0xFFE2E8F0)),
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
                    color: Color(0xFF2D3748),
                  ),
                ),
                const SizedBox(height: 16),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF4F6F8),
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
              border: Border.all(color: const Color(0xFFE2E8F0)),
            ),
            child: Column(
              children: [
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text(
                      'Split Payment',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold),
                    ),
                    Switch(
                      value: _isSplitPayment,
                      onChanged: (value) {
                        setState(() {
                          _isSplitPayment = value;
                        });
                      },
                      activeColor: const Color(0xFF556B2F),
                    ),
                  ],
                ),
                if (_isSplitPayment) ...[
                  const Divider(height: 32),
                  const Text(
                    'Select items to pay',
                    style: TextStyle(fontWeight: FontWeight.bold, fontSize: 14),
                  ),
                  const SizedBox(height: 16),
                  ...((widget.order['itemsList'] as List? ?? []).asMap().entries.map((entry) {
                    int index = entry.key;
                    var item = entry.value;
                    int originalQty = (item['quantity'] as num).toInt();
                    int selectedQty = _selectedQuantities[index] ?? 0;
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
                                  style: const TextStyle(fontWeight: FontWeight.w500),
                                ),
                                Text(
                                  'RM ${unitPrice.toStringAsFixed(2)} each',
                                  style: const TextStyle(color: Colors.grey, fontSize: 12),
                                ),
                              ],
                            ),
                          ),
                          Container(
                            decoration: BoxDecoration(
                              color: const Color(0xFFF4F6F8),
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
                                            _selectedQuantities[index] = selectedQty - 1;
                                          });
                                        }
                                      : null,
                                  color: const Color(0xFF556B2F),
                                ),
                                const SizedBox(width: 8),
                                Text(
                                  '$selectedQty / $originalQty',
                                  style: const TextStyle(fontWeight: FontWeight.bold),
                                ),
                                const SizedBox(width: 8),
                                IconButton(
                                  padding: EdgeInsets.zero,
                                  constraints: const BoxConstraints(),
                                  icon: const Icon(Icons.add, size: 20),
                                  onPressed: selectedQty < originalQty
                                      ? () {
                                          setState(() {
                                            _selectedQuantities[index] = selectedQty + 1;
                                          });
                                        }
                                      : null,
                                  color: const Color(0xFF556B2F),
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
                      color: const Color(0xFFF7FEE7),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: const Color(0xFF556B2F).withOpacity(0.3)),
                    ),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        const Text('Total for selected items:'),
                        Text(
                          'RM ${_calculateSplitAmount().toStringAsFixed(2)}',
                          style: const TextStyle(
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF556B2F),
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
              Expanded(
                child: _buildMethodOption('Cash', Icons.payments),
              ),
              const SizedBox(width: 16),
              Expanded(
                child: _buildMethodOption('QR Pay', Icons.qr_code_2),
              ),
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
              backgroundColor: const Color(0xFF556B2F),
              foregroundColor: Colors.white,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(16),
              ),
            ),
            onPressed: _goToConfirmation,
            child: const Text('NEXT', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
        ),
      ),
    );
  }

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
          color: isSelected ? const Color(0xFFF7FEE7) : Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(
            color: isSelected ? const Color(0xFF556B2F) : const Color(0xFFE2E8F0),
            width: 2,
          ),
        ),
        child: Column(
          children: [
            Icon(
              icon,
              size: 32,
              color: isSelected ? const Color(0xFF556B2F) : Colors.grey[400],
            ),
            const SizedBox(height: 8),
            Text(
              title,
              style: TextStyle(
                fontSize: 16,
                fontWeight: FontWeight.w600,
                color: isSelected ? const Color(0xFF556B2F) : Colors.grey[600],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

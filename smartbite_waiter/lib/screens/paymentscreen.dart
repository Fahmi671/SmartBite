import 'package:flutter/material.dart';

class PaymentScreen extends StatefulWidget {
  final Map<String, dynamic> order;

  const PaymentScreen({super.key, required this.order});

  @override
  State<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends State<PaymentScreen> {
  String _paymentMethod = 'Cash'; // Cash or QR
  final TextEditingController _cashController = TextEditingController();
  double _change = 0.0;

  @override
  void dispose() {
    _cashController.dispose();
    super.dispose();
  }

  void _calculateChange(String value) {
    if (value.isEmpty) {
      setState(() => _change = 0.0);
      return;
    }
    double amountPaid = double.tryParse(value) ?? 0.0;
    setState(() {
      _change = amountPaid - widget.order['total'];
    });
  }

  void _completePayment() {
    if (_paymentMethod == 'Cash') {
      double amountPaid = double.tryParse(_cashController.text) ?? 0.0;
      if (amountPaid < widget.order['total']) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Insufficient cash amount')),
        );
        return;
      }
    }

    _showReceiptPrompt();
  }

  void _showReceiptPrompt() {
    showDialog(
      context: context,
      barrierDismissible: false,
      builder: (context) {
        bool requireReceipt = false;
        final TextEditingController emailController = TextEditingController();

        return StatefulBuilder(
          builder: (context, setDialogState) {
            return AlertDialog(
              shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
              title: const Text('Transaction Complete'),
              content: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text('Does the customer require a digital receipt?'),
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton(
                          style: OutlinedButton.styleFrom(
                            backgroundColor: requireReceipt ? Colors.white : const Color(0xFFF7FEE7),
                            side: BorderSide(color: requireReceipt ? Colors.grey : const Color(0xFF556B2F)),
                          ),
                          onPressed: () => setDialogState(() => requireReceipt = false),
                          child: const Text('No'),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: OutlinedButton(
                          style: OutlinedButton.styleFrom(
                            backgroundColor: requireReceipt ? const Color(0xFFF7FEE7) : Colors.white,
                            side: BorderSide(color: requireReceipt ? const Color(0xFF556B2F) : Colors.grey),
                          ),
                          onPressed: () => setDialogState(() => requireReceipt = true),
                          child: const Text('Yes'),
                        ),
                      ),
                    ],
                  ),
                  if (requireReceipt) ...[
                    const SizedBox(height: 16),
                    TextField(
                      controller: emailController,
                      keyboardType: TextInputType.emailAddress,
                      decoration: InputDecoration(
                        hintText: 'Customer Email Address',
                        filled: true,
                        fillColor: const Color(0xFFF4F6F8),
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                          borderSide: BorderSide.none,
                        ),
                      ),
                    ),
                  ],
                ],
              ),
              actions: [
                ElevatedButton(
                  onPressed: () {
                    if (requireReceipt && emailController.text.isEmpty) {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(content: Text('Please enter an email address')),
                      );
                      return;
                    }
                    
                    Navigator.pop(context); // Close dialog
                    
                    // Show final success
                    ScaffoldMessenger.of(context).showSnackBar(
                      SnackBar(
                        content: Text(requireReceipt 
                          ? 'Payment Completed and Receipt Sent' 
                          : 'Payment Completed'),
                        backgroundColor: const Color(0xFF556B2F),
                      ),
                    );

                    // Go to home
                    Navigator.of(context).popUntil((route) => route.isFirst);
                  },
                  child: const Text('FINISH'),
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
          
          const SizedBox(height: 32),
          
          if (_paymentMethod == 'Cash') ...[
            const Text(
              'Amount Received (RM)',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.bold, color: Colors.grey),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _cashController,
              keyboardType: TextInputType.number,
              onChanged: _calculateChange,
              style: const TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
              decoration: InputDecoration(
                hintText: '0.00',
                filled: true,
                fillColor: Colors.white,
                prefixIcon: const Padding(
                  padding: EdgeInsets.all(16.0),
                  child: Text('RM', style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold, color: Colors.grey)),
                ),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(16),
                  borderSide: const BorderSide(color: Color(0xFFE2E8F0)),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(16),
                  borderSide: const BorderSide(color: Color(0xFF556B2F), width: 2),
                ),
              ),
            ),
            const SizedBox(height: 24),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'Change Due',
                  style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                ),
                Text(
                  'RM ${_change < 0 ? '0.00' : _change.toStringAsFixed(2)}',
                  style: TextStyle(
                    fontSize: 24,
                    fontWeight: FontWeight.bold,
                    color: _change < 0 ? Colors.red : const Color(0xFF556B2F),
                  ),
                ),
              ],
            ),
          ] else ...[
            Container(
              padding: const EdgeInsets.all(32),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: const Color(0xFFE2E8F0)),
              ),
              child: Column(
                children: [
                  Icon(Icons.qr_code_2, size: 150, color: Colors.grey[800]),
                  const SizedBox(height: 16),
                  const Text(
                    'Scan to Pay',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
                  const SizedBox(height: 8),
                  const Text(
                    'Ask customer to scan the QR code using their banking app or e-wallet.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: Colors.grey),
                  ),
                ],
              ),
            ),
          ],
        ],
      ),
      bottomNavigationBar: Container(
        padding: const EdgeInsets.all(24),
        decoration: BoxDecoration(
          color: Colors.white,
          boxShadow: [
            BoxShadow(
              color: Colors.black.withOpacity(0.05),
              blurRadius: 10,
              offset: const Offset(0, -5),
            ),
          ],
        ),
        child: SizedBox(
          width: double.infinity,
          child: ElevatedButton(
            onPressed: _completePayment,
            child: const Text('COMPLETE PAYMENT'),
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

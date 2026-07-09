import 'package:flutter/material.dart';

import 'receipt_screen.dart';
import '../theme/app_colors.dart';

class PaymentConfirmationScreen extends StatefulWidget {
  final Map<String, dynamic> order;
  final String paymentMethod;
  final double? amountToPay;
  final List<Map<String, dynamic>>? selectedItems;

  const PaymentConfirmationScreen({
    super.key,
    required this.order,
    required this.paymentMethod,
    this.amountToPay,
    this.selectedItems,
  });

  @override
  State<PaymentConfirmationScreen> createState() => _PaymentConfirmationScreenState();
}

class _PaymentConfirmationScreenState extends State<PaymentConfirmationScreen> {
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
    double targetAmount = widget.amountToPay ?? widget.order['total'];
    setState(() {
      _change = amountPaid - targetAmount;
    });
  }

  void _completePayment() {
    double targetAmount = widget.amountToPay ?? widget.order['total'];
    double amountPaid = targetAmount;
    if (widget.paymentMethod == 'Cash') {
      amountPaid = double.tryParse(_cashController.text) ?? 0.0;
      if (amountPaid < targetAmount) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Insufficient cash amount')),
        );
        return;
      }
    }

    Navigator.pushReplacement(
      context,
      MaterialPageRoute(
        builder: (context) => ReceiptScreen(
          order: widget.order,
          paymentMethod: widget.paymentMethod,
          amountPaid: amountPaid,
          changeDue: _change < 0 ? 0 : _change,
          selectedItems: widget.selectedItems,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: Text('${widget.paymentMethod} Payment'),
      ),
      body: ListView(
        padding: const EdgeInsets.all(24),
        children: [
          // Brief Summary
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: AppColors.border),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                const Text(
                  'Total Due',
                  style: TextStyle(color: Colors.grey, fontSize: 16, fontWeight: FontWeight.bold),
                ),
                Text(
                  'RM ${(widget.amountToPay ?? widget.order['total']).toStringAsFixed(2)}',
                  style: const TextStyle(
                    fontSize: 24,
                    fontWeight: FontWeight.bold,
                    color: AppColors.textPrimary,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 32),

          if (widget.paymentMethod == 'Cash') ...[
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
                  borderSide: const BorderSide(color: AppColors.border),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(16),
                  borderSide: const BorderSide(color: AppColors.primary, width: 2),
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
                    color: _change < 0 ? Colors.red : AppColors.primary,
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
                border: Border.all(color: AppColors.border),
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
            onPressed: _completePayment,
            child: const Text('COMPLETE PAYMENT', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
        ),
      ),
    );
  }
}

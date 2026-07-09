import 'package:flutter/material.dart';
import '../theme/app_colors.dart';

class ReceiptScreen extends StatefulWidget {
  final Map<String, dynamic> order;
  final String paymentMethod;
  final double amountPaid;
  final double changeDue;
  final List<Map<String, dynamic>>? selectedItems;
  // True when reopened from an already-Paid order's detail screen, rather
  // than reached live at the end of the payment flow — payment is not being
  // completed again here, so the finish button's label and navigation
  // differ slightly.
  final bool isReview;
  // False when paymentMethod/amountPaid/changeDue are a reconstructed guess
  // rather than the transaction's real recorded values (there's no backend
  // to look them up from) — hides the "Paid by ..." row rather than show
  // possibly-wrong info. Real payment data (the live flow, or a specific
  // entry from Payment History) leaves this true.
  final bool showPaymentMethod;

  const ReceiptScreen({
    super.key,
    required this.order,
    required this.paymentMethod,
    required this.amountPaid,
    required this.changeDue,
    this.selectedItems,
    this.isReview = false,
    this.showPaymentMethod = true,
  });

  @override
  State<ReceiptScreen> createState() => _ReceiptScreenState();
}

class _ReceiptScreenState extends State<ReceiptScreen> {
  bool? _requireReceipt;
  final TextEditingController _emailController = TextEditingController();

  @override
  void dispose() {
    _emailController.dispose();
    super.dispose();
  }

  void _finish() {
    if (_requireReceipt == true && _emailController.text.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter an email address')),
      );
      return;
    }

    final String message = widget.isReview
        ? (_requireReceipt == true ? 'Receipt Sent' : 'Done')
        : (_requireReceipt == true ? 'Payment Completed and Receipt Sent' : 'Payment Completed');

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message), backgroundColor: AppColors.primary),
    );

    if (widget.isReview) {
      Navigator.of(context).pop();
    } else {
      Navigator.of(context).popUntil((route) => route.isFirst);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Receipt'),
      ),
      body: ListView(
        padding: const EdgeInsets.all(24),
        children: [
          // Receipt Paper UI
          Container(
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(8),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withOpacity(0.05),
                  blurRadius: 10,
                  offset: const Offset(0, 5),
                ),
              ],
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'SmartBite',
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 24,
                    fontWeight: FontWeight.w800,
                    color: AppColors.primary,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  'Order #${widget.order['id']} • Table ${widget.order['tableNumber'] ?? '-'}',
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: Colors.grey),
                ),
                const SizedBox(height: 24),
                const Divider(color: Colors.grey, thickness: 1),
                const SizedBox(height: 16),
                
                // Items List
                ...((widget.selectedItems ?? widget.order['itemsList'] as List? ?? [])).map((item) {
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 12),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('${item['quantity']}x', style: const TextStyle(fontWeight: FontWeight.bold)),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(item['name'], style: const TextStyle(fontWeight: FontWeight.w500)),
                              if (item['modifiers'] != null && (item['modifiers'] as List).isNotEmpty)
                                Text(
                                  (item['modifiers'] as List).join(', '),
                                  style: const TextStyle(fontSize: 12, color: Colors.grey),
                                ),
                            ],
                          ),
                        ),
                        Text('RM ${item['price'].toStringAsFixed(2)}'),
                      ],
                    ),
                  );
                }),
                
                const SizedBox(height: 16),
                const Divider(color: Colors.grey, thickness: 1),
                const SizedBox(height: 16),
                
                // Totals
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    const Text('Total', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)),
                    Text(
                      'RM ${(widget.selectedItems != null ? widget.selectedItems!.fold(0.0, (sum, item) => sum + (item['price'] as num).toDouble()) : widget.order['total']).toStringAsFixed(2)}',
                      style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                    ),
                  ],
                ),
                if (widget.showPaymentMethod) ...[
                  const SizedBox(height: 24),

                  // Payment Info
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text('Paid by ${widget.paymentMethod}', style: const TextStyle(color: Colors.grey)),
                      if (widget.paymentMethod == 'Cash')
                        Text('RM ${widget.amountPaid.toStringAsFixed(2)}', style: const TextStyle(color: Colors.grey)),
                    ],
                  ),
                  if (widget.paymentMethod == 'Cash') ...[
                    const SizedBox(height: 8),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        const Text('Change', style: TextStyle(color: Colors.grey)),
                        Text('RM ${widget.changeDue.toStringAsFixed(2)}', style: const TextStyle(color: Colors.grey)),
                      ],
                    ),
                  ],
                ],
              ],
            ),
          ),
          
          const SizedBox(height: 32),
          
          // Digital Receipt Prompt
          Container(
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(16),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'Does the customer require a digital receipt?',
                  style: TextStyle(fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        style: OutlinedButton.styleFrom(
                          backgroundColor: _requireReceipt == false ? AppColors.surfaceTint : Colors.white,
                          side: BorderSide(color: _requireReceipt == false ? AppColors.primary : Colors.grey),
                        ),
                        onPressed: () => setState(() => _requireReceipt = false),
                        child: const Text('No'),
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: OutlinedButton(
                        style: OutlinedButton.styleFrom(
                          backgroundColor: _requireReceipt == true ? AppColors.surfaceTint : Colors.white,
                          side: BorderSide(color: _requireReceipt == true ? AppColors.primary : Colors.grey),
                        ),
                        onPressed: () => setState(() => _requireReceipt = true),
                        child: const Text('Yes'),
                      ),
                    ),
                  ],
                ),
                if (_requireReceipt == true) ...[
                  const SizedBox(height: 16),
                  TextField(
                    controller: _emailController,
                    keyboardType: TextInputType.emailAddress,
                    decoration: InputDecoration(
                      hintText: 'Customer Email Address',
                      filled: true,
                      fillColor: AppColors.background,
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(12),
                        borderSide: BorderSide.none,
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
      bottomNavigationBar: _requireReceipt == null
          ? null
          : Container(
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
                height: 56,
                child: ElevatedButton(
                  style: ElevatedButton.styleFrom(
                    backgroundColor: AppColors.primary,
                    foregroundColor: Colors.white,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16),
                    ),
                  ),
                  onPressed: _finish,
                  child: Text(
                    widget.isReview
                        ? (_requireReceipt == true ? 'SEND EMAIL' : 'DONE')
                        : (_requireReceipt == true ? 'SEND & COMPLETED' : 'COMPLETED'),
                    style: const TextStyle(fontWeight: FontWeight.bold),
                  ),
                ),
              ),
            ),
    );
  }
}

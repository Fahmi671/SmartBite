import 'package:flutter/material.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/screens/Order/w_order_details.dart';

/// Shows the receipt and can email it to the customer.
class ReceiptScreen extends StatefulWidget {
  final String orderId;
  // Which payment's receipt to show; null shows the most recent payment.
  final String? paymentId;
  // True when arriving right after a live payment; changes where "finish" navigates to.
  final bool justPaid;
  final bool orderFullyPaid;

  const ReceiptScreen({
    super.key,
    required this.orderId,
    this.paymentId,
    this.justPaid = false,
    this.orderFullyPaid = true,
  });

  @override
  State<ReceiptScreen> createState() => _ReceiptScreenState();
}

class _ReceiptScreenState extends State<ReceiptScreen> {
  bool? _requireReceipt;
  bool _sending = false;
  final TextEditingController _emailController = TextEditingController();
  late Future<Map<String, dynamic>> _receiptFuture;

  @override
  void initState() {
    super.initState();
    _receiptFuture = _fetchReceipt(widget.orderId, paymentId: widget.paymentId);
  }

  @override
  void dispose() {
    _emailController.dispose();
    super.dispose();
  }

  /// Gets the receipt from the server.
  Future<Map<String, dynamic>> _fetchReceipt(
    String orderId, {
    String? paymentId,
  }) async {
    final path = paymentId == null
        ? '/orders/$orderId/receipt'
        : '/orders/$orderId/receipt?payment_id=$paymentId';
    final response = await ApiClient.get(path);
    return ApiClient.decode(response);
  }

  /// Asks the server to email the receipt.
  Future<void> _sendReceiptEmail(
    String orderId,
    String email, {
    String? paymentId,
  }) async {
    final path = paymentId == null
        ? '/orders/$orderId/receipt/email'
        : '/orders/$orderId/receipt/email?payment_id=$paymentId';
    final response = await ApiClient.post(path, {'email': email});
    ApiClient.decode(response);
  }

  /// Sends the email if the customer wants it, then leaves this screen.
  Future<void> _finish() async {
    if (_requireReceipt == true && _emailController.text.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Please enter an email address')),
      );
      return;
    }

    if (_requireReceipt == true) {
      setState(() => _sending = true);
      try {
        await _sendReceiptEmail(
          widget.orderId,
          _emailController.text,
          paymentId: widget.paymentId,
        );
      } on OrderServiceException catch (e) {
        if (mounted) {
          ScaffoldMessenger.of(
            context,
          ).showSnackBar(SnackBar(content: Text(e.message)));
          setState(() => _sending = false);
        }
        return;
      }
      if (mounted) setState(() => _sending = false);
    }

    if (!mounted) return;

    final String message = widget.justPaid
        ? (_requireReceipt == true
              ? 'Payment Completed and Receipt Sent'
              : 'Payment Completed')
        : (_requireReceipt == true ? 'Receipt Sent' : 'Done');

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message), backgroundColor: AppColors.primary),
    );

    if (widget.justPaid && !widget.orderFullyPaid) {
      _returnToOrder();
    } else if (widget.justPaid) {
      Navigator.of(context).popUntil((route) => route.isFirst);
    } else {
      Navigator.of(context).pop();
    }
  }

  /// Goes back to the order, because part of the bill is still unpaid.
  void _returnToOrder() {
    Navigator.of(context).pushReplacement(
      MaterialPageRoute(
        builder: (_) => OrderDetailScreen(orderId: widget.orderId),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final receipt = Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: const Text('Receipt')),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _receiptFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      'Failed to load receipt: ${snapshot.error}',
                      textAlign: TextAlign.center,
                    ),
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: () => setState(() {
                        _receiptFuture = _fetchReceipt(
                          widget.orderId,
                          paymentId: widget.paymentId,
                        );
                      }),
                      child: const Text('Retry'),
                    ),
                  ],
                ),
              ),
            );
          }

          final data = snapshot.data!;
          final order = data['order'] as Map<String, dynamic>;
          final items = (data['items'] as List).cast<Map<String, dynamic>>();
          final payment = data['payment'] as Map<String, dynamic>?;
          final itemizedPayment = data['itemizedPayment'] == true;
          final total = double.parse(
            (itemizedPayment && payment != null
                    ? payment['AmountPaid']
                    : order['TotalAmount'])
                .toString(),
          );

          return ListView(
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
                      color: Colors.black.withValues(alpha: 0.05),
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
                      // Takeaway orders have no table.
                      'Order #${order['Order_ID']}${order['TableNumber'] == null ? '' : ' • Table ${order['TableNumber']}'}',
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: Colors.grey),
                    ),
                    const SizedBox(height: 24),
                    const Divider(color: Colors.grey, thickness: 1),
                    const SizedBox(height: 16),

                    // Items List
                    ...items.map((item) {
                      return Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '${item['Quantity']}x',
                              style: const TextStyle(
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Text(
                                item['ItemName'] as String? ?? '',
                                style: const TextStyle(
                                  fontWeight: FontWeight.w500,
                                ),
                              ),
                            ),
                            Text(
                              'RM ${double.parse(item['Subtotal'].toString()).toStringAsFixed(2)}',
                            ),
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
                        Expanded(
                          child: Text(
                            itemizedPayment ? 'Paid this payment' : 'Order total',
                            style: const TextStyle(
                              fontSize: 18,
                              fontWeight: FontWeight.bold,
                            ),
                          ),
                        ),
                        Text(
                          'RM ${total.toStringAsFixed(2)}',
                          style: const TextStyle(
                            fontSize: 18,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ],
                    ),
                    if (payment != null) ...[
                      const SizedBox(height: 24),

                      // Payment Info
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(
                              'Paid by ${payment['PaymentMethod']}',
                              style: const TextStyle(color: Colors.grey),
                            ),
                          ),
                          if (payment['PaymentMethod'] == 'Cash')
                            Text(
                              'RM ${double.parse(payment['AmountPaid'].toString()).toStringAsFixed(2)}',
                              style: const TextStyle(color: Colors.grey),
                            ),
                        ],
                      ),
                      if (payment['PaymentMethod'] == 'Cash') ...[
                        const SizedBox(height: 8),
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            const Text(
                              'Change',
                              style: TextStyle(color: Colors.grey),
                            ),
                            Text(
                              'RM ${double.parse(payment['ChangeGiven'].toString()).toStringAsFixed(2)}',
                              style: const TextStyle(color: Colors.grey),
                            ),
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
                              backgroundColor: _requireReceipt == false
                                  ? AppColors.surfaceTint
                                  : Colors.white,
                              side: BorderSide(
                                color: _requireReceipt == false
                                    ? AppColors.primary
                                    : Colors.grey,
                              ),
                            ),
                            onPressed: () =>
                                setState(() => _requireReceipt = false),
                            child: const Text('No'),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: OutlinedButton(
                            style: OutlinedButton.styleFrom(
                              backgroundColor: _requireReceipt == true
                                  ? AppColors.surfaceTint
                                  : Colors.white,
                              side: BorderSide(
                                color: _requireReceipt == true
                                    ? AppColors.primary
                                    : Colors.grey,
                              ),
                            ),
                            onPressed: () =>
                                setState(() => _requireReceipt = true),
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
          );
        },
      ),
      bottomNavigationBar: _requireReceipt == null
          ? null
          : Container(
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
                  onPressed: _sending ? null : _finish,
                  child: _sending
                      ? const SizedBox(
                          width: 24,
                          height: 24,
                          child: CircularProgressIndicator(
                            color: Colors.white,
                            strokeWidth: 2,
                          ),
                        )
                      : Text(
                          widget.justPaid
                              ? (_requireReceipt == true
                                    ? 'SEND & COMPLETED'
                                    : 'COMPLETED')
                              : (_requireReceipt == true
                                    ? 'SEND EMAIL'
                                    : 'DONE'),
                          style: const TextStyle(fontWeight: FontWeight.bold),
                        ),
                ),
              ),
            ),
    );
    return PopScope(
      canPop: !widget.justPaid || widget.orderFullyPaid,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop) _returnToOrder();
      },
      child: receipt,
    );
  }
}

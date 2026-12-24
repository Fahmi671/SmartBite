import 'package:flutter/material.dart';

import 'package:smartbite_waiter/screens/Payment/w_receipt.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';

/// Last step of a payment: enter the cash received, or show the QR code.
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
  bool _submitting = false;
  Future<String?>? _qrImage;

  @override
  void initState() {
    super.initState();
    if (widget.paymentMethod != 'Cash') _qrImage = _fetchQrImage();
  }

  /// Gets the address of the QR image the manager uploaded.
  Future<String?> _fetchQrImage() async {
    final response = await ApiClient.get('/qr-payment');
    return ApiClient.decode(response)['QRImage'] as String?;
  }

  @override
  void dispose() {
    _cashController.dispose();
    super.dispose();
  }

  /// Works out the change while the waiter types the cash received.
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

  /// Checks the cash, saves the payment, then opens the receipt.
  Future<void> _completePayment() async {
    // Guards against double-tap firing this twice.
    if (_submitting) return;

    double targetAmount = widget.amountToPay ?? widget.order['total'];
    double? cashReceived;
    if (widget.paymentMethod == 'Cash') {
      cashReceived = double.tryParse(_cashController.text) ?? 0.0;
      if (cashReceived < targetAmount) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Insufficient cash amount')),
        );
        return;
      }
    }

    setState(() => _submitting = true);
    try {
      final response = await _recordPayment(
        widget.order['id'] as String,
        paymentMethod: widget.paymentMethod,
        items: widget.selectedItems?.map((item) => {
          'order_item_id': item['orderItemId'],
          'quantity': item['quantity'],
        }).toList(),
        cashReceived: cashReceived,
      );

      if (!mounted) return;

      final paymentId = (response['Payment'] as Map<String, dynamic>)['Payment_ID'] as String;

      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(
          builder: (context) => ReceiptScreen(
            orderId: widget.order['id'] as String,
            paymentId: paymentId,
            justPaid: true,
            orderFullyPaid: response['OrderStatus'] == 'Paid',
          ),
        ),
        (route) => route.isFirst,
      );
    } on OrderServiceException catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.message)));
      }
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  /// Sends the payment to the server.
  Future<Map<String, dynamic>> _recordPayment(
    String orderId, {
    required String paymentMethod,
    List<Map<String, dynamic>>? items,
    double? cashReceived,
  }) async {
    final response = await ApiClient.post('/orders/$orderId/payments', {
      'payment_method': paymentMethod,
      'items': ?items,
      'cash_received': ?cashReceived,
    });
    return ApiClient.decode(response);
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
                const Expanded(
                  child: Text(
                    'Total Due',
                    style: TextStyle(color: Colors.grey, fontSize: 16, fontWeight: FontWeight.bold),
                  ),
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
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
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
                const Expanded(
                  child: Text(
                    'Change Due',
                    style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
                  ),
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
                  FutureBuilder<String?>(
                    future: _qrImage,
                    builder: (context, snapshot) {
                      if (snapshot.connectionState != ConnectionState.done) {
                        return const CircularProgressIndicator();
                      }
                      final path = snapshot.data;
                      if (path == null) {
                        return Text(
                          snapshot.hasError
                              ? 'Could not load the QR code.'
                              : 'No QR code has been uploaded by the manager yet.',
                          textAlign: TextAlign.center,
                        );
                      }
                      return Image.network(
                        '${ApiConfig.host}$path',
                        height: 260,
                        semanticLabel: 'Payment QR code',
                        errorBuilder: (_, _, _) => const Text('Could not load the QR code.'),
                      );
                    },
                  ),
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
            onPressed: _submitting ? null : _completePayment,
            child: _submitting
                ? const SizedBox(
                    width: 24,
                    height: 24,
                    child: CircularProgressIndicator(color: Colors.white, strokeWidth: 2),
                  )
                : const Text('COMPLETE PAYMENT', style: TextStyle(fontWeight: FontWeight.bold)),
          ),
        ),
      ),
    );
  }
}

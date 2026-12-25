import 'package:flutter/material.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';

/// Formats a printed-ticket timestamp, e.g. "26 Jul 2026, 3:45 PM".
String _formatPrintedAt(DateTime dt) {
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  final hour12 = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
  final period = dt.hour >= 12 ? 'PM' : 'AM';
  final minute = dt.minute.toString().padLeft(2, '0');
  return '${dt.day} ${months[dt.month - 1]} ${dt.year}, $hour12:$minute $period';
}

/// Checks if an item belongs in the drinks part of the ticket.
bool _isDrink(Map<String, dynamic> item) =>
    (item['category'] as String? ?? '').trim().toLowerCase() == 'minuman';

// Shows a dialog previewing what was sent to the kitchen printer.
Future<void> showKitchenTicket(
  BuildContext context, {
  required String title,
  required String subtitle,
  required List<Map<String, dynamic>> items,
  String remark = '',
}) {
  return showDialog(
    context: context,
    builder: (context) => Dialog(
      backgroundColor: Colors.transparent,
      insetPadding: const EdgeInsets.symmetric(horizontal: 32, vertical: 24),
      child: _KitchenTicketCard(title: title, subtitle: subtitle, items: items, remark: remark),
    ),
  );
}

/// The ticket shown on the screen, drawn like the printed one.
class _KitchenTicketCard extends StatelessWidget {
  final String title;
  final String subtitle;
  final List<Map<String, dynamic>> items;
  final String remark;

  const _KitchenTicketCard({
    required this.title,
    required this.subtitle,
    required this.items,
    required this.remark,
  });

  @override
  Widget build(BuildContext context) {
    final foodItems = items.where((item) => !_isDrink(item)).toList();
    final drinkItems = items.where(_isDrink).toList();
    final printedAt = _formatPrintedAt(DateTime.now());

    Widget section(String heading, List<Map<String, dynamic>> sectionItems) => Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(title, textAlign: TextAlign.center, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.bold, letterSpacing: 1.0)),
            const SizedBox(height: 6),
            Text(subtitle, textAlign: TextAlign.center, style: const TextStyle(color: Colors.grey, fontSize: 13, height: 1.4)),
            const SizedBox(height: 2),
            Text(printedAt, textAlign: TextAlign.center, style: const TextStyle(color: Colors.grey, fontSize: 12)),
            if (remark.isNotEmpty) ...[
              const SizedBox(height: 6),
              Text('ORDER NOTE: $remark', textAlign: TextAlign.center, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.bold)),
            ],
            const SizedBox(height: 12),
            const _DashedDivider(),
            const SizedBox(height: 8),
            Text(heading, textAlign: TextAlign.center, style: const TextStyle(fontWeight: FontWeight.bold, letterSpacing: 1.0)),
            const SizedBox(height: 8),
            ...sectionItems.map((item) => _TicketLine(item: item)),
          ],
        );

    return ConstrainedBox(
      constraints: BoxConstraints(
        maxWidth: 360,
        maxHeight: MediaQuery.sizeOf(context).height * 0.85,
      ),
      child: Stack(
        clipBehavior: Clip.none,
        children: [
          Container(
            margin: const EdgeInsets.only(top: 16),
            padding: const EdgeInsets.fromLTRB(24, 28, 24, 24),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
              boxShadow: [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.15),
                  blurRadius: 20,
                  offset: const Offset(0, 8),
                ),
              ],
            ),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                const Icon(Icons.receipt_long, color: AppColors.primary, size: 28),
                const SizedBox(height: 8),
                  if (foodItems.isNotEmpty) section('MAKANAN', foodItems),
                  if (foodItems.isNotEmpty && drinkItems.isNotEmpty) ...[
                    const SizedBox(height: 8),
                    const _DashedDivider(),
                    const SizedBox(height: 4),
                    const Text('CUT HERE', textAlign: TextAlign.center, style: TextStyle(fontSize: 11, fontWeight: FontWeight.bold)),
                    const SizedBox(height: 4),
                    const _DashedDivider(),
                    const SizedBox(height: 12),
                  ],
                  if (drinkItems.isNotEmpty) section('MINUMAN', drinkItems),
                const SizedBox(height: 4),
                const _DashedDivider(),
                const SizedBox(height: 12),
                const Text(
                  'Sent to kitchen printer',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: Colors.grey, fontSize: 13, fontStyle: FontStyle.italic),
                ),
                ],
              ),
            ),
          ),
          Positioned(
            top: -8,
            right: -8,
            child: Material(
              color: Colors.white,
              shape: const CircleBorder(),
              elevation: 3,
              child: IconButton(
                icon: const Icon(Icons.close, size: 20),
                tooltip: 'Close',
                onPressed: () => Navigator.of(context).pop(),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// One item on the ticket, with its modifiers and remark.
class _TicketLine extends StatelessWidget {
  final Map<String, dynamic> item;

  const _TicketLine({required this.item});

  @override
  Widget build(BuildContext context) {
    final String? label = item['label'] as String?;
    final List modifiers = (item['modifiers'] as List?) ?? const [];
    final String remark = (item['remark'] as String?) ?? '';

    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('${item['quantity']}x', style: const TextStyle(fontSize: 15, fontWeight: FontWeight.bold)),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(item['name'], style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600)),
                ...modifiers.map((m) => Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Text('• $m', style: const TextStyle(fontSize: 13, color: Colors.grey)),
                    )),
                if (remark.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: Text('Note: $remark', style: const TextStyle(fontSize: 13, color: Colors.grey, fontStyle: FontStyle.italic)),
                  ),
              ],
            ),
          ),
          if (label != null)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
              decoration: BoxDecoration(
                color: _labelColor(label).withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(6),
              ),
              child: Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.bold,
                  color: _labelColor(label),
                ),
              ),
            ),
        ],
      ),
    );
  }

  /// The colour for each label, such as ADD-ON or CANCEL.
  Color _labelColor(String label) {
    switch (label) {
      case 'CANCEL':
        return Colors.red;
      case 'ADD-ON':
        return Colors.green[700]!;
      default:
        return Colors.orange[800]!;
    }
  }
}

// Builds the Order ID / Type / Table info block shown under a ticket's title.
String buildTicketInfo({
  required String orderId,
  required String orderType,
  required String tableNumber,
}) {
  final lines = ['Order $orderId', orderType];
  if (orderType == 'Dine-in') lines.add('Table $tableNumber');
  return lines.join('\n');
}

/// The dashed line between parts of the ticket.
class _DashedDivider extends StatelessWidget {
  const _DashedDivider();

  @override
  Widget build(BuildContext context) {
    return LayoutBuilder(
      builder: (context, constraints) {
        const dashWidth = 6.0;
        const dashSpace = 4.0;
        final count = (constraints.maxWidth / (dashWidth + dashSpace)).floor();
        return Row(
          children: List.generate(
            count,
            (_) => const Padding(
              padding: EdgeInsets.only(right: dashSpace),
              child: SizedBox(
                width: dashWidth,
                height: 1,
                child: DecoratedBox(decoration: BoxDecoration(color: Color(0xFFD0D0D0))),
              ),
            ),
          ),
        );
      },
    );
  }
}

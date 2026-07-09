import 'package:flutter/material.dart';
import '../theme/app_colors.dart';

// A visual stand-in for the kitchen thermal printer ticket. Shown after
// SUBMIT ORDER (new order), and after SAVE CHANGES on an Open order
// (add-on ticket for new items, correction slip labelled Update/Cancel for
// edited/removed items) so the waiter can see exactly what was sent to the
// kitchen before dismissing it with the close button.
Future<void> showKitchenTicket(
  BuildContext context, {
  required String title,
  required String subtitle,
  required List<Map<String, dynamic>> items,
}) {
  return showDialog(
    context: context,
    builder: (context) => Dialog(
      backgroundColor: Colors.transparent,
      insetPadding: const EdgeInsets.symmetric(horizontal: 32, vertical: 24),
      child: _KitchenTicketCard(title: title, subtitle: subtitle, items: items),
    ),
  );
}

class _KitchenTicketCard extends StatelessWidget {
  final String title;
  final String subtitle;
  final List<Map<String, dynamic>> items;

  const _KitchenTicketCard({
    required this.title,
    required this.subtitle,
    required this.items,
  });

  @override
  Widget build(BuildContext context) {
    return ConstrainedBox(
      constraints: const BoxConstraints(maxWidth: 360),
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
                  color: Colors.black.withOpacity(0.15),
                  blurRadius: 20,
                  offset: const Offset(0, 8),
                ),
              ],
            ),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Icon(Icons.receipt_long, color: AppColors.primary, size: 28),
                const SizedBox(height: 8),
                Text(
                  title,
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.bold, letterSpacing: 1.0),
                ),
                const SizedBox(height: 4),
                Text(
                  subtitle,
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: Colors.grey, fontSize: 12),
                ),
                const SizedBox(height: 16),
                const _DashedDivider(),
                const SizedBox(height: 12),
                ...items.map((item) => _TicketLine(item: item)),
                const SizedBox(height: 4),
                const _DashedDivider(),
                const SizedBox(height: 12),
                const Text(
                  'Sent to kitchen printer',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: Colors.grey, fontSize: 12, fontStyle: FontStyle.italic),
                ),
              ],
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
          Text('${item['quantity']}x', style: const TextStyle(fontWeight: FontWeight.bold)),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(item['name'], style: const TextStyle(fontWeight: FontWeight.w600)),
                if (modifiers.isNotEmpty)
                  Text(modifiers.join(', '), style: const TextStyle(fontSize: 12, color: Colors.grey)),
                if (remark.isNotEmpty)
                  Text('Note: $remark', style: const TextStyle(fontSize: 12, color: Colors.grey, fontStyle: FontStyle.italic)),
              ],
            ),
          ),
          if (label != null)
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
              decoration: BoxDecoration(
                color: (label == 'CANCEL' ? Colors.red : Colors.orange).withOpacity(0.1),
                borderRadius: BorderRadius.circular(6),
              ),
              child: Text(
                label,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.bold,
                  color: label == 'CANCEL' ? Colors.red : Colors.orange[800],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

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

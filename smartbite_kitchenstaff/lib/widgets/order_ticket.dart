import 'package:flutter/material.dart';

class OrderTicket extends StatelessWidget {
  final Map<String, dynamic> order;
  final Function(String orderId, int itemId) onPrepareItem;
  final Function(String orderId, int itemId, bool? value) onItemToggle;

  const OrderTicket({
    super.key,
    required this.order,
    required this.onPrepareItem,
    required this.onItemToggle,
  });

  @override
  Widget build(BuildContext context) {
    bool isPending = order['status'] == 'Pending';

    return Card(
      color: Colors.white,
      margin: const EdgeInsets.only(bottom: 16),
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          // Header
          Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: isPending ? Colors.orange.shade100 : Colors.blue.shade100,
              borderRadius: const BorderRadius.only(topLeft: Radius.circular(12), topRight: Radius.circular(12)),
            ),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      order['id'],
                      style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${order['type']} • Table ${order['table']}',
                      style: TextStyle(color: Colors.grey.shade800, fontSize: 14),
                    ),
                  ],
                ),
                Text(
                  order['time'],
                  style: const TextStyle(fontWeight: FontWeight.bold, color: Colors.red),
                ),
              ],
            ),
          ),
          // Items
          Padding(
            padding: const EdgeInsets.all(12.0),
            child: Column(
              children: (order['items'] as List).map((item) {
                bool itemIsPreparing = item['isPreparing'] ?? false;
                bool itemCompleted = item['completed'] ?? false;

                return Padding(
                  padding: const EdgeInsets.symmetric(vertical: 8.0),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      // Item Checkbox or Prep Button
                      if (itemIsPreparing)
                        Checkbox(
                          value: itemCompleted,
                          onChanged: (val) => onItemToggle(order['id'], item['id'], val),
                          activeColor: const Color(0xFF556B2F),
                        )
                      else
                        Padding(
                          padding: const EdgeInsets.only(right: 12.0, top: 4.0),
                          child: ElevatedButton(
                            style: ElevatedButton.styleFrom(
                              backgroundColor: Colors.orange,
                              foregroundColor: Colors.white,
                              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 0),
                              minimumSize: const Size(0, 32),
                            ),
                            onPressed: () => onPrepareItem(order['id'], item['id']),
                            child: const Text('PREPARE', style: TextStyle(fontSize: 12, fontWeight: FontWeight.bold)),
                          ),
                        ),
                      
                      // Qty
                      Padding(
                        padding: const EdgeInsets.only(top: 10.0, right: 8.0),
                        child: Text(
                          '${item['qty']}x',
                          style: TextStyle(
                            fontWeight: FontWeight.bold,
                            fontSize: 16,
                            decoration: itemCompleted ? TextDecoration.lineThrough : null,
                          ),
                        ),
                      ),
                      
                      // Details
                      Expanded(
                        child: Padding(
                          padding: const EdgeInsets.only(top: 10.0),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                item['name'],
                                style: TextStyle(
                                  fontSize: 16,
                                  fontWeight: FontWeight.bold,
                                  decoration: itemCompleted ? TextDecoration.lineThrough : null,
                                  color: itemCompleted ? Colors.grey : Colors.black,
                                ),
                              ),
                              if (item['remarks'].toString().isNotEmpty)
                                Text(
                                  item['remarks'],
                                  style: const TextStyle(
                                    color: Colors.red,
                                    fontWeight: FontWeight.bold,
                                    fontSize: 13,
                                  ),
                                ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                );
              }).toList(),
            ),
          ),
        ],
      ),
    );
  }
}

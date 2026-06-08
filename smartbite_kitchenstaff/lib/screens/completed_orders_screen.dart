import 'package:flutter/material.dart';

class CompletedOrdersScreen extends StatelessWidget {
  const CompletedOrdersScreen({super.key});

  @override
  Widget build(BuildContext context) {
    // Mock data for completed orders
    final List<Map<String, dynamic>> completedOrders = [
      {
        'id': '#ORD-2045',
        'table': '08',
        'type': 'Dine-in',
        'time': '30 mins ago',
        'items': [
          {'name': 'Nasi Goreng Kampung', 'qty': 1},
          {'name': 'Milo Ais', 'qty': 1},
          {'name': 'Teh O Ais', 'qty': 2},
        ],
      },
      {
        'id': '#ORD-2046',
        'table': 'N/A',
        'type': 'Takeaway',
        'time': '45 mins ago',
        'items': [
          {'name': 'Bihun Tomyam', 'qty': 2},
          {'name': 'Nasi Lemak Ayam Goreng', 'qty': 1},
        ],
      },
    ];

    return Scaffold(
      appBar: AppBar(
        title: const Text('Completed Orders History'),
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
      ),
      body: ListView.builder(
        padding: const EdgeInsets.all(16),
        itemCount: completedOrders.length,
        itemBuilder: (context, index) {
          final order = completedOrders[index];
          return Card(
            margin: const EdgeInsets.only(bottom: 16),
            color: Colors.green.shade50,
            child: Padding(
              padding: const EdgeInsets.all(16.0),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    mainAxisAlignment: MainAxisAlignment.spaceBetween,
                    children: [
                      Text(
                        '${order['id']} • Table ${order['table']} (${order['type']})',
                        style: const TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
                      ),
                      Text(
                        order['time'],
                        style: const TextStyle(color: Colors.grey),
                      ),
                    ],
                  ),
                  const Divider(),
                  ...(order['items'] as List).map((item) {
                    return Padding(
                      padding: const EdgeInsets.symmetric(vertical: 4.0),
                      child: Row(
                        children: [
                          Text('${item['qty']}x ', style: const TextStyle(fontWeight: FontWeight.bold)),
                          Text(item['name']),
                        ],
                      ),
                    );
                  }).toList(),
                ],
              ),
            ),
          );
        },
      ),
    );
  }
}

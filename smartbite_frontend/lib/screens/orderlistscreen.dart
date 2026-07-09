import 'package:flutter/material.dart';
import 'orderdetailscreen.dart';
import '../theme/app_colors.dart';
import '../utils/order_status.dart';

class OrderListScreen extends StatelessWidget {
  const OrderListScreen({super.key});

  final List<Map<String, dynamic>> _openOrders = const [
    {
      'id': '#ORD-1042',
      'table': '12',
      'type': 'Dine-in',
      'items': 4,
      'status': 'Open',
      'time': '12:30 PM',
      'total': 24.50,
    },
    {
      'id': '#ORD-1043',
      'table': 'N/A',
      'type': 'Takeaway',
      'items': 2,
      'status': 'Open',
      'time': '12:35 PM',
      'total': 14.00,
    },
  ];

  final List<Map<String, dynamic>> _paidOrders = const [
    {
      'id': '#ORD-1040',
      'table': '04',
      'type': 'Dine-in',
      'items': 3,
      'status': 'Paid',
      'time': '12:10 PM',
      'total': 28.50,
      // Paid across two split-payment transactions — Order Detail shows a
      // Payment History picker instead of a single combined receipt.
      'payments': [
        {
          'method': 'Cash',
          'time': '12:08 PM',
          'items': [
            {'name': 'Nasi Goreng Kampung', 'quantity': 2, 'modifiers': ['Add Fried Egg'], 'price': 17.00},
            {'name': 'Teh O Ais', 'quantity': 2, 'modifiers': [], 'price': 4.00},
          ],
        },
        {
          'method': 'QR Pay',
          'time': '12:10 PM',
          'items': [
            {'name': 'Bihun Tomyam', 'quantity': 1, 'modifiers': ['Extra Spicy'], 'price': 7.50},
          ],
        },
      ],
    },
  ];

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('List of Orders'),
          bottom: const TabBar(
            indicatorColor: AppColors.primary,
            labelColor: AppColors.textPrimary,
            unselectedLabelColor: Colors.grey,
            tabs: [
              Tab(text: 'Open'),
              Tab(text: 'Paid'),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            // Active Tab
            ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: _openOrders.length,
              itemBuilder: (context, index) {
                return _buildOrderCard(context, _openOrders[index]);
              },
            ),
            // Paid Tab
            ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: _paidOrders.length,
              itemBuilder: (context, index) {
                return _buildOrderCard(context, _paidOrders[index]);
              },
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildOrderCard(BuildContext context, Map<String, dynamic> order) {
    final Color statusColor = orderStatusColor(order['status']);

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () {
          Navigator.push(
            context,
            MaterialPageRoute(
              builder: (context) => OrderDetailScreen(order: order),
            ),
          );
        },
        child: Padding(
          padding: const EdgeInsets.all(16.0),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    order['id'],
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: statusColor.withOpacity(0.1),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      order['status'],
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.bold,
                        color: statusColor,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              Row(
                children: [
                  Icon(order['type'] == 'Dine-in' ? Icons.restaurant : Icons.takeout_dining, size: 16, color: Colors.grey),
                  const SizedBox(width: 8),
                  Text(
                    '${order['type']} • Table ${order['table']}',
                    style: const TextStyle(fontWeight: FontWeight.w500),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    '${order['items']} items • ${order['time']}',
                    style: const TextStyle(color: Colors.grey),
                  ),
                  Text(
                    'RM ${order['total'].toStringAsFixed(2)}',
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.bold,
                      color: AppColors.primary,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

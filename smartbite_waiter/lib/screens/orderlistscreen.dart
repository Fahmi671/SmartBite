import 'package:flutter/material.dart';
import 'orderdetailscreen.dart';

class OrderListScreen extends StatelessWidget {
  const OrderListScreen({super.key});

  final List<Map<String, dynamic>> _activeOrders = const [
    {
      'id': '#ORD-1042',
      'table': '12',
      'type': 'Dine-in',
      'items': 4,
      'status': 'Preparing',
      'time': '12:30 PM',
      'total': 24.50,
    },
    {
      'id': '#ORD-1043',
      'table': 'N/A',
      'type': 'Takeaway',
      'items': 2,
      'status': 'Pending',
      'time': '12:35 PM',
      'total': 14.00,
    },
  ];

  final List<Map<String, dynamic>> _completedOrders = const [
    {
      'id': '#ORD-1040',
      'table': '04',
      'type': 'Dine-in',
      'items': 3,
      'status': 'Completed',
      'time': '12:10 PM',
      'total': 18.00,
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
            indicatorColor: Color(0xFF556B2F),
            labelColor: Color(0xFF2D3748),
            unselectedLabelColor: Colors.grey,
            tabs: [
              Tab(text: 'Active Orders'),
              Tab(text: 'Completed'),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            // Active Tab
            ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: _activeOrders.length,
              itemBuilder: (context, index) {
                return _buildOrderCard(context, _activeOrders[index], isActive: true);
              },
            ),
            // Completed Tab
            ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: _completedOrders.length,
              itemBuilder: (context, index) {
                return _buildOrderCard(context, _completedOrders[index], isActive: false);
              },
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildOrderCard(BuildContext context, Map<String, dynamic> order, {required bool isActive}) {
    Color statusColor;
    switch (order['status']) {
      case 'Pending':
        statusColor = Colors.grey; // Changed to silver/grey as requested
        break;
      case 'Preparing':
        statusColor = Colors.orange;
        break;
      case 'Completed':
        statusColor = const Color(0xFF556B2F);
        break;
      default:
        statusColor = Colors.grey;
    }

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
                      color: Color(0xFF556B2F),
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

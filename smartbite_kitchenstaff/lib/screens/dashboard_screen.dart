import 'package:flutter/material.dart';
import '../widgets/order_ticket.dart';
import 'completed_orders_screen.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key});

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  // Mock data
  List<Map<String, dynamic>> orders = [
    {
      'id': '#ORD-2051',
      'table': '12',
      'type': 'Dine-in',
      'time': 'Just now',
      'status': 'Pending',
      'items': [
        {'id': 1, 'name': 'Nasi Goreng Kampung', 'qty': 2, 'remarks': 'Add Fried Egg', 'isPreparing': false, 'completed': false},
        {'id': 2, 'name': 'Teh O Ais', 'qty': 2, 'remarks': '', 'isPreparing': false, 'completed': false},
      ]
    },
    {
      'id': '#ORD-2052',
      'table': 'N/A',
      'type': 'Takeaway',
      'time': '3 mins ago',
      'status': 'Pending',
      'items': [
        {'id': 3, 'name': 'Bihun Tomyam', 'qty': 1, 'remarks': 'Extra Spicy, No Veg', 'isPreparing': false, 'completed': false},
      ]
    },
    {
      'id': '#ORD-2049',
      'table': '04',
      'type': 'Dine-in',
      'time': '10 mins ago',
      'status': 'Preparing',
      'items': [
        {'id': 4, 'name': 'Nasi Lemak Ayam Goreng', 'qty': 1, 'remarks': '', 'isPreparing': true, 'completed': true},
        {'id': 5, 'name': 'Milo Ais', 'qty': 1, 'remarks': 'Kurang Manis', 'isPreparing': true, 'completed': false},
      ]
    },
  ];

  void _prepareItem(String orderId, int itemId) {
    setState(() {
      final order = orders.firstWhere((o) => o['id'] == orderId);
      final item = (order['items'] as List).firstWhere((i) => i['id'] == itemId);
      item['isPreparing'] = true;
      
      // If the order was Pending, it now becomes Preparing because at least one item is being prepared.
      if (order['status'] == 'Pending') {
        order['status'] = 'Preparing';
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Order $orderId moved to Preparing. Ingredients deducted!'),
            backgroundColor: const Color(0xFF556B2F),
          ),
        );
      }
    });
  }

  void _toggleItemStatus(String orderId, int itemId, bool? value) {
    setState(() {
      final order = orders.firstWhere((o) => o['id'] == orderId);
      final item = (order['items'] as List).firstWhere((i) => i['id'] == itemId);
      item['completed'] = value ?? false;

      // Check if all items are completed
      bool allCompleted = (order['items'] as List).every((i) => i['completed'] == true);
      if (allCompleted && order['status'] == 'Preparing') {
        order['status'] = 'Ready';
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Order $orderId is Ready! Waiter notified.'),
            backgroundColor: const Color(0xFF556B2F),
          ),
        );
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final pendingOrders = orders.where((o) => o['status'] == 'Pending').toList();
    final preparingOrders = orders.where((o) => o['status'] == 'Preparing').toList();

    return Scaffold(
      appBar: AppBar(
        title: const Text('Kitchen Dashboard'),
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.transparent,
        actions: [
          TextButton.icon(
            onPressed: () {
              Navigator.push(
                context,
                MaterialPageRoute(builder: (context) => const CompletedOrdersScreen()),
              );
            },
            icon: const Icon(Icons.history, color: Color(0xFF556B2F)),
            label: const Text('Completed Orders', style: TextStyle(color: Color(0xFF556B2F), fontWeight: FontWeight.bold)),
          ),
          const SizedBox(width: 16),
        ],
      ),
      body: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Pending Column
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Padding(
                  padding: const EdgeInsets.all(16.0),
                  child: Text(
                    'Incoming Orders (${pendingOrders.length})',
                    style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold, color: Colors.orange),
                  ),
                ),
                Expanded(
                  child: ListView.builder(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    itemCount: pendingOrders.length,
                    itemBuilder: (context, index) {
                      return OrderTicket(
                        order: pendingOrders[index],
                        onPrepareItem: _prepareItem,
                        onItemToggle: _toggleItemStatus,
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
          const VerticalDivider(thickness: 1, width: 1),
          // Preparing Column
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Padding(
                  padding: const EdgeInsets.all(16.0),
                  child: Text(
                    'Preparing (${preparingOrders.length})',
                    style: const TextStyle(fontSize: 20, fontWeight: FontWeight.bold, color: Colors.blue),
                  ),
                ),
                Expanded(
                  child: ListView.builder(
                    padding: const EdgeInsets.symmetric(horizontal: 16),
                    itemCount: preparingOrders.length,
                    itemBuilder: (context, index) {
                      return OrderTicket(
                        order: preparingOrders[index],
                        onPrepareItem: _prepareItem,
                        onItemToggle: _toggleItemStatus,
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

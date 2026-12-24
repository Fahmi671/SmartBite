import 'package:flutter/material.dart';
import 'package:smartbite_waiter/screens/Order/w_order_details.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';

/// The waiter's orders in three tabs: Open, Paid and Cancelled.
class OrderListScreen extends StatefulWidget {
  const OrderListScreen({super.key});

  @override
  State<OrderListScreen> createState() => _OrderListScreenState();
}

class _OrderListScreenState extends State<OrderListScreen> {
  late Future<List<Map<String, dynamic>>> _ordersFuture;

  @override
  void initState() {
    super.initState();
    _ordersFuture = _loadOrders();
  }

  Future<List<Map<String, dynamic>>> _fetchOrders() async {
    final response = await ApiClient.get('/orders');
    return ApiClient.decodeList(response).cast<Map<String, dynamic>>();
  }

  Future<List<Map<String, dynamic>>> _loadOrders() async {
    final orders = await _fetchOrders();
    return orders.map(_toCardData).toList();
  }

  /// Picks the details shown on an order card.
  Map<String, dynamic> _toCardData(Map<String, dynamic> order) {
    return {
      'id': order['Order_ID'],
      'table': order['TableNumber']?.toString() ?? 'N/A',
      'type': order['OrderType'],
      'items': order['ItemCount'] ?? 0,
      'status': order['OrderStatus'],
      'time': _formatTime(order['OrderTime'] as String?),
      'total': double.tryParse(order['TotalAmount'].toString()) ?? 0.0,
    };
  }

  /// Changes 14:30:00 into 2:30 PM.
  String _formatTime(String? time) {
    if (time == null) return '';
    final parts = time.split(':');
    if (parts.length < 2) return time;
    int hour = int.parse(parts[0]);
    final minute = parts[1];
    final period = hour >= 12 ? 'PM' : 'AM';
    hour = hour % 12;
    if (hour == 0) hour = 12;
    return '$hour:$minute $period';
  }

  /// Loads the orders again.
  Future<void> _refresh() async {
    final future = _loadOrders();
    setState(() => _ordersFuture = future);
    await future;
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 3,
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
              Tab(text: 'Cancelled'),
            ],
          ),
        ),
        body: FutureBuilder<List<Map<String, dynamic>>>(
          future: _ordersFuture,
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
                      Text('Failed to load orders: ${snapshot.error}', textAlign: TextAlign.center),
                      const SizedBox(height: 16),
                      ElevatedButton(onPressed: _refresh, child: const Text('Retry')),
                    ],
                  ),
                ),
              );
            }

            final orders = snapshot.data!;
            final openOrders = orders.where((o) => o['status'] == 'Open').toList();
            final paidOrders = orders.where((o) => o['status'] == 'Paid').toList();

            final cancelledOrders = orders.where((o) => o['status'] == 'Cancelled').toList();

            return TabBarView(
              children: [
                _buildOrderTab(openOrders, 'No open orders.'),
                _buildOrderTab(paidOrders, 'No paid orders yet.'),
                _buildOrderTab(cancelledOrders, 'No cancelled orders.'),
              ],
            );
          },
        ),
      ),
    );
  }

  /// The list of orders in one tab.
  Widget _buildOrderTab(List<Map<String, dynamic>> orders, String emptyMessage) {
    return RefreshIndicator(
      onRefresh: _refresh,
      child: orders.isEmpty
          ? ListView(
              children: [
                Padding(
                  padding: const EdgeInsets.only(top: 80),
                  child: Center(child: Text(emptyMessage, style: const TextStyle(color: Colors.grey))),
                ),
              ],
            )
          : ListView.builder(
              padding: const EdgeInsets.all(16),
              itemCount: orders.length,
              itemBuilder: (context, index) {
                return _buildOrderCard(context, orders[index]);
              },
            ),
    );
  }

  /// The colour for each order status.
  Color _orderStatusColor(String status) {
    switch (status) {
      case 'Paid':
        return AppColors.statusPaid;
      case 'Cancelled':
        return Colors.red;
      case 'Open':
      default:
        return AppColors.statusOpen;
    }
  }

  /// One order in the list.
  Widget _buildOrderCard(BuildContext context, Map<String, dynamic> order) {
    final Color statusColor = _orderStatusColor(order['status']);

    return Card(
      margin: const EdgeInsets.only(bottom: 12),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: () async {
          await Navigator.push(
            context,
            MaterialPageRoute(
              builder: (context) => OrderDetailScreen(orderId: order['id'] as String),
            ),
          );
          _refresh();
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
                      color: statusColor.withValues(alpha: 0.1),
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
                  Expanded(
                    child: Text(
                      '${order['type']} • Table ${order['table']}',
                      style: const TextStyle(fontWeight: FontWeight.w500),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Expanded(
                    child: Text(
                      '${order['items']} items • ${order['time']}',
                      style: const TextStyle(color: Colors.grey),
                    ),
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

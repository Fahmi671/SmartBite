import 'package:flutter/material.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';

/// Returns the display color for an order status.
Color orderStatusColor(String status) {
  switch (status) {
    case 'Paid':
      return AppColors.statusPaid;
    case 'Open':
    default:
      return AppColors.statusOpen;
  }
}

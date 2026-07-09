import 'package:flutter/material.dart';
import '../theme/app_colors.dart';

/// The order lifecycle has exactly two states: an order is 'Open' (unpaid
/// or partially paid, still editable) until it's fully settled and becomes
/// 'Paid'. Any other value is treated as 'Open' defensively.
Color orderStatusColor(String status) {
  switch (status) {
    case 'Paid':
      return AppColors.statusPaid;
    case 'Open':
    default:
      return AppColors.statusOpen;
  }
}

import 'package:flutter_test/flutter_test.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/utils/order_status.dart';

void main() {
  group('orderStatusColor', () {
    test('returns statusOpen amber for Open', () {
      expect(orderStatusColor('Open'), AppColors.statusOpen);
    });

    test('returns statusPaid green for Paid', () {
      expect(orderStatusColor('Paid'), AppColors.statusPaid);
    });

    test('falls back to statusOpen for any unrecognized value', () {
      expect(orderStatusColor('Preparing'), AppColors.statusOpen);
    });
  });
}

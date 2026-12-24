import 'package:flutter_test/flutter_test.dart';

import 'package:smartbite_waiter/main.dart';
import 'package:smartbite_waiter/widgets/item_edit_sheet.dart';

void main() {
  testWidgets('App boots to the Login screen', (WidgetTester tester) async {
    await tester.pumpWidget(const SmartBiteWaiterApp());

    expect(find.text('User ID'), findsOneWidget);
    expect(find.text('Password'), findsOneWidget);
  });

  group('calculateUnitPrice', () {
    final modifiers = [
      {'Modifier_ID': 'MOD001', 'ModifierName': 'Add Egg', 'PriceChange': 1.5},
      {'Modifier_ID': 'MOD002', 'ModifierName': 'Extra Spicy', 'PriceChange': 0},
    ];

    test('no modifiers selected returns just the base price', () {
      expect(calculateUnitPrice(7.0, modifiers, {}), 7.0);
    });

    test('adds PriceChange for each selected modifier', () {
      expect(calculateUnitPrice(7.0, modifiers, {'MOD001'}), 8.5);
      expect(calculateUnitPrice(7.0, modifiers, {'MOD001', 'MOD002'}), 8.5);
    });

    test('ignores a selected ID not present in availableModifiers', () {
      expect(calculateUnitPrice(7.0, modifiers, {'MOD999'}), 7.0);
    });
  });
}

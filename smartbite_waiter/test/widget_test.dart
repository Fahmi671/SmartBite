import 'package:flutter_test/flutter_test.dart';

import 'package:smartbite_waiter/main.dart';

void main() {
  testWidgets('Smoke test', (WidgetTester tester) async {
    // Build our app and trigger a frame.
    await tester.pumpWidget(const SmartBiteWaiterApp());

    // Verify that the title is there.
    expect(find.text('SmartBite Waiter'), findsWidgets);
  });
}

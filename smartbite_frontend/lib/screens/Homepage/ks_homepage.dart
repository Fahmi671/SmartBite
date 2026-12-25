import 'dart:async';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter_foreground_task/flutter_foreground_task.dart';
import 'package:smartbite_waiter/screens/Menu/ks_menu.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_ingredient_stock_main.dart';
import 'package:smartbite_waiter/screens/Homepage/ks_printer_setup.dart';
import 'package:smartbite_waiter/screens/Auth/login.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/services/kitchen_printing.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';
import 'package:smartbite_waiter/widgets/confirm_dialog.dart';

/// Home screen for kitchen staff. It also keeps the kitchen tickets printing.
class KitchenHomeScreen extends StatefulWidget {
  const KitchenHomeScreen({super.key});

  @override
  State<KitchenHomeScreen> createState() => _KitchenHomeScreenState();
}

class _KitchenHomeScreenState extends State<KitchenHomeScreen> {
  final _poller = PrintPoller();
  Timer? _printPollTimer;
  int _waiting = 0;
  bool _onlyWhileOpen = false;

  @override
  void initState() {
    super.initState();
    if (Platform.isAndroid) {
      _startInBackground();
    } else {
      _printFromThisScreen();
    }
  }

  @override
  void dispose() {
    _printPollTimer?.cancel();
    FlutterForegroundTask.removeTaskDataCallback(_onServiceData);
    super.dispose();
  }

  /// Prints in the background. If that cannot start, tickets print only while this screen is open.
  Future<void> _startInBackground() async {
    FlutterForegroundTask.addTaskDataCallback(_onServiceData);
    final started = await BackgroundPrinting.start();
    if (!mounted || started) return;
    setState(() => _onlyWhileOpen = true);
    _printFromThisScreen();
  }

  /// Checks for new tickets every few seconds while this screen is open.
  void _printFromThisScreen() {
    _printPollTimer = Timer.periodic(pollEvery, (_) async {
      final status = await _poller.poll();
      if (status != null) _showStatus(status);
    });
  }

  /// Receives the printing status from the background service.
  void _onServiceData(Object data) => _showStatus(PrintStatus.fromMap(data as Map));

  /// Shows what was printed and how many tickets are still waiting.
  void _showStatus(PrintStatus status) {
    if (!mounted) return;
    if (status.signedOut) {
      _logOut(message: 'Your login has ended. Log in again to keep printing.');
      return;
    }
    if (status.waiting != _waiting) setState(() => _waiting = status.waiting);
    for (final title in status.printed) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Printed: $title'),
          duration: const Duration(seconds: 2),
          behavior: SnackBarBehavior.floating,
        ),
      );
    }
  }

  /// Stops printing, logs out and returns to the login screen.
  Future<void> _logOut({String? message}) async {
    _printPollTimer?.cancel();
    final navigator = Navigator.of(context);
    final messenger = ScaffoldMessenger.of(context);
    await BackgroundPrinting.stop();
    await KitchenSession.clear();
    await ApiClient.logout();
    navigator.pushAndRemoveUntil(MaterialPageRoute(builder: (context) => const LoginScreen()), (_) => false);
    if (message != null) messenger.showSnackBar(SnackBar(content: Text(message)));
  }

  void _openPrinterSetup() {
    Navigator.push(context, MaterialPageRoute(builder: (context) => const PrinterSetupScreen()));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        child: Column(
          children: [
            // Custom Header
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 24.0, vertical: 32.0),
              decoration: const BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [
                    AppColors.primaryDark,
                    AppColors.primary,
                    AppColors.primaryLight,
                  ],
                ),
                borderRadius: BorderRadius.only(
                  bottomLeft: Radius.circular(32),
                  bottomRight: Radius.circular(32),
                ),
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.start,
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Happy Working,',
                          style: TextStyle(
                            fontSize: 16,
                            color: Colors.white70,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                        const SizedBox(height: 4),
                        Text(
                          ApiClient.greetingName,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 28,
                            fontWeight: FontWeight.bold,
                            color: Colors.white,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                          decoration: BoxDecoration(
                            color: Colors.white.withValues(alpha: 0.18),
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: const Text(
                            'Kitchen Staff',
                            style: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.bold,
                              color: Colors.white,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  Container(
                    margin: const EdgeInsets.only(right: 8),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.18),
                      shape: BoxShape.circle,
                    ),
                    child: IconButton(
                      icon: const Icon(Icons.print, color: Colors.white),
                      tooltip: 'Printer Setup',
                      onPressed: _openPrinterSetup,
                    ),
                  ),
                  Container(
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.18),
                      shape: BoxShape.circle,
                    ),
                    child: IconButton(
                      icon: const Icon(Icons.logout, color: Colors.white),
                      tooltip: 'Log Out',
                      onPressed: () async {
                        if (await confirmDialog(context, 'Log Out?', null, 'LOG OUT') && mounted) _logOut();
                      },
                    ),
                  ),
                ],
              ),
            ),

            if (_waiting > 0 || _onlyWhileOpen)
              Padding(
                padding: const EdgeInsets.fromLTRB(24, 16, 24, 0),
                child: Material(
                  color: AppColors.warningBg,
                  borderRadius: BorderRadius.circular(12),
                  child: ListTile(
                    leading: const Icon(Icons.print_disabled, color: AppColors.warningIcon),
                    title: Text(
                      _waiting > 0 ? '$_waiting ticket(s) waiting to print' : 'Keep this app open to print',
                      style: const TextStyle(color: AppColors.warningText, fontWeight: FontWeight.bold),
                    ),
                    subtitle: Text(
                      _waiting > 0
                          ? 'The printer is not connected. Turn it on, or tap here to choose it.'
                          : 'Background printing could not start on this phone.',
                      style: const TextStyle(color: AppColors.warningText),
                    ),
                    onTap: _waiting > 0 ? _openPrinterSetup : null,
                  ),
                ),
              ),

            const SizedBox(height: 32),

            // Actions Section
            Expanded(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 24.0),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'MAIN MENU',
                      style: TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w700,
                        color: Colors.grey,
                        letterSpacing: 1.2,
                      ),
                    ),
                    const SizedBox(height: 16),

                    // Menu Availability
                    Expanded(
                      child: GestureDetector(
                        onTap: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (context) => const MenuAvailabilityScreen(),
                            ),
                          );
                        },
                        child: Container(
                          width: double.infinity,
                          decoration: BoxDecoration(
                            gradient: const LinearGradient(
                              begin: Alignment.topLeft,
                              end: Alignment.bottomRight,
                              colors: [AppColors.primary, AppColors.primaryLight],
                            ),
                            borderRadius: BorderRadius.circular(24),
                            boxShadow: [
                              BoxShadow(
                                color: AppColors.primary.withValues(alpha: 0.3),
                                blurRadius: 15,
                                offset: const Offset(0, 8),
                              ),
                            ],
                          ),
                          child: FittedBox(
                            fit: BoxFit.scaleDown,
                            child: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Container(
                                  padding: const EdgeInsets.all(14),
                                  decoration: BoxDecoration(
                                    color: Colors.white.withValues(alpha: 0.15),
                                    shape: BoxShape.circle,
                                  ),
                                  child: const Icon(
                                    Icons.restaurant_menu,
                                    size: 36,
                                    color: Colors.white,
                                  ),
                                ),
                                const SizedBox(height: 12),
                                const Text(
                                  'Menu Availability',
                                  style: TextStyle(
                                    fontSize: 24,
                                    fontWeight: FontWeight.bold,
                                    color: Colors.white,
                                  ),
                                ),
                                const SizedBox(height: 8),
                                const Text(
                                  'View menu items and toggle availability',
                                  style: TextStyle(
                                    fontSize: 14,
                                    color: Colors.white70,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),

                    const SizedBox(height: 24),

                    // Ingredient Stock
                    Expanded(
                      child: GestureDetector(
                        onTap: () {
                          Navigator.push(
                            context,
                            MaterialPageRoute(
                              builder: (context) => const IngredientStockHubScreen(),
                            ),
                          );
                        },
                        child: Container(
                          width: double.infinity,
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(24),
                            border: Border.all(color: AppColors.border),
                            boxShadow: [
                              BoxShadow(
                                color: Colors.black.withValues(alpha: 0.02),
                                blurRadius: 10,
                                offset: const Offset(0, 4),
                              ),
                            ],
                          ),
                          child: FittedBox(
                            fit: BoxFit.scaleDown,
                            child: Column(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Container(
                                  padding: const EdgeInsets.all(14),
                                  decoration: const BoxDecoration(
                                    color: AppColors.surfaceTint,
                                    shape: BoxShape.circle,
                                  ),
                                  child: const Icon(
                                    Icons.inventory_2_outlined,
                                    size: 36,
                                    color: AppColors.primary,
                                  ),
                                ),
                                const SizedBox(height: 12),
                                const Text(
                                  'Ingredient Stock',
                                  style: TextStyle(
                                    fontSize: 24,
                                    fontWeight: FontWeight.bold,
                                    color: AppColors.textPrimary,
                                  ),
                                ),
                                const SizedBox(height: 8),
                                const Text(
                                  'Opening, closing, restock and waste',
                                  style: TextStyle(
                                    fontSize: 14,
                                    color: Colors.grey,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ),
                    ),

                    const SizedBox(height: 32),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

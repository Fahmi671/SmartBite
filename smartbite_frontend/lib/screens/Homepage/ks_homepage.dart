import 'dart:async';

import 'package:esc_pos_utils_plus/esc_pos_utils_plus.dart';
import 'package:flutter/material.dart';
import 'package:print_bluetooth_thermal/print_bluetooth_thermal.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:smartbite_waiter/screens/Menu/ks_menu.dart';
import 'package:smartbite_waiter/screens/Ingredient/ks_ingredient_stock_main.dart';
import 'package:smartbite_waiter/screens/Homepage/ks_printer_setup.dart';
import 'package:smartbite_waiter/screens/Auth/login.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';

// Shared with ks_printer_setup.dart — both read/write the same saved printer MAC.
const _printerMacPrefsKey = 'kitchen_printer_mac';

/// Formats a printed-ticket timestamp, e.g. "26 Jul 2026, 3:45 PM".
String _formatPrintedAt(DateTime dt) {
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  final hour12 = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
  final period = dt.hour >= 12 ? 'PM' : 'AM';
  final minute = dt.minute.toString().padLeft(2, '0');
  return '${dt.day} ${months[dt.month - 1]} ${dt.year}, $hour12:$minute $period';
}

class KitchenHomeScreen extends StatefulWidget {
  const KitchenHomeScreen({super.key});

  @override
  State<KitchenHomeScreen> createState() => _KitchenHomeScreenState();
}

class _KitchenHomeScreenState extends State<KitchenHomeScreen> {
  Timer? _printPollTimer;
  bool _polling = false;

  @override
  void initState() {
    super.initState();
    _printPollTimer = Timer.periodic(const Duration(seconds: 5), (_) => _pollPrintJobs());
  }

  @override
  void dispose() {
    _printPollTimer?.cancel();
    super.dispose();
  }

  // Polls for pending print jobs and prints them via the connected printer.
  Future<void> _pollPrintJobs() async {
    if (_polling) return;
    // The home screen stays mounted while staff use the menu and stock screens.
    if (!mounted) return;
    _polling = true;
    try {
      final jobs = await _fetchPendingPrintJobs();
      for (final job in jobs) {
        if (!mounted) return;
        final printed = await _printJob(job);
        if (!printed) break;
        if (!mounted) return;

        await _markPrintJobPrinted(job['Print_ID'] as String);
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('Printed: ${job['Title']}'),
            duration: const Duration(seconds: 2),
            behavior: SnackBarBehavior.floating,
          ),
        );
      }
    } on Exception {
      // Silently retry next tick.
    } finally {
      _polling = false;
    }
  }

  Future<List<Map<String, dynamic>>> _fetchPendingPrintJobs() async {
    final response = await ApiClient.get('/print-jobs/pending');
    return ApiClient.decodeList(response).cast<Map<String, dynamic>>();
  }

  Future<void> _markPrintJobPrinted(String printId) async {
    final response = await ApiClient.post('/print-jobs/$printId/mark-printed');
    ApiClient.decode(response);
  }

  /// Reconnects to the previously saved printer, if any.
  Future<bool> _reconnectSavedPrinter() async {
    if (await PrintBluetoothThermal.connectionStatus) return true;
    final prefs = await SharedPreferences.getInstance();
    final mac = prefs.getString(_printerMacPrefsKey);
    if (mac == null) return false;
    return PrintBluetoothThermal.connect(macPrinterAddress: mac);
  }

  /// Formats and sends one print job to the connected printer.
  Future<bool> _printJob(Map<String, dynamic> job) async {
    if (!await _reconnectSavedPrinter()) return false;

    final profile = await CapabilityProfile.load();
    final generator = Generator(PaperSize.mm58, profile);
    final bytes = <int>[];

    final subtitle = job['Subtitle'] as String?;
    final title = (job['Title'] as String?) ?? '';
    final printedAt = _formatPrintedAt(DateTime.now());

    final items = ((job['Items'] as List?) ?? const [])
        .cast<Map<String, dynamic>>();
    bool isDrink(Map<String, dynamic> item) =>
        (item['category'] as String? ?? '').trim().toLowerCase() == 'minuman';
    final foodItems = items.where((item) => !isDrink(item)).toList();
    final drinkItems = items.where(isDrink).toList();
    void addSection(String heading, List<Map<String, dynamic>> sectionItems) {
      bytes.addAll(generator.text(
        title,
        styles: const PosStyles(
          align: PosAlign.center,
          bold: true,
          height: PosTextSize.size2,
          width: PosTextSize.size2,
        ),
      ));
      if (subtitle != null && subtitle.isNotEmpty) {
        for (final line in subtitle.split('\n')) {
          bytes.addAll(generator.text(line, styles: const PosStyles(align: PosAlign.center)));
        }
      }
      bytes.addAll(generator.text(printedAt, styles: const PosStyles(align: PosAlign.center)));
      bytes.addAll(generator.hr());
      bytes.addAll(generator.text(heading, styles: const PosStyles(align: PosAlign.center, bold: true)));
      bytes.addAll(generator.hr());

      for (final item in sectionItems) {
        final modifiers = (item['modifiers'] as List?) ?? const [];
        final remark = (item['remark'] as String?) ?? '';
        final label = item['label'] as String?;

        final name = '${item['quantity']}x ${item['name']}${label != null ? '  [$label]' : ''}';
        bytes.addAll(generator.text(name, styles: const PosStyles(bold: true)));
        for (final modifier in modifiers) {
          bytes.addAll(generator.text('  - $modifier'));
        }
        if (remark.isNotEmpty) {
          bytes.addAll(generator.text('  Note: $remark'));
        }
      }
    }

    if (foodItems.isNotEmpty) addSection('MAKANAN', foodItems);
    if (foodItems.isNotEmpty && drinkItems.isNotEmpty) {
      bytes.addAll(generator.hr(ch: '='));
      bytes.addAll(generator.text('CUT HERE', styles: const PosStyles(align: PosAlign.center, bold: true)));
      bytes.addAll(generator.hr(ch: '='));
    }
    if (drinkItems.isNotEmpty) addSection('MINUMAN', drinkItems);

    bytes.addAll(generator.hr());
    bytes.addAll(generator.feed(2));
    bytes.addAll(generator.cut());

    return PrintBluetoothThermal.writeBytes(bytes);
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
                  Column(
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
                          color: Colors.white.withOpacity(0.18),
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
                  const Spacer(),
                  Container(
                    margin: const EdgeInsets.only(right: 8),
                    decoration: BoxDecoration(
                      color: Colors.white.withOpacity(0.18),
                      shape: BoxShape.circle,
                    ),
                    child: IconButton(
                      icon: const Icon(Icons.print, color: Colors.white),
                      tooltip: 'Printer Setup',
                      onPressed: () {
                        Navigator.push(
                          context,
                          MaterialPageRoute(builder: (context) => const PrinterSetupScreen()),
                        );
                      },
                    ),
                  ),
                  Container(
                    decoration: BoxDecoration(
                      color: Colors.white.withOpacity(0.18),
                      shape: BoxShape.circle,
                    ),
                    child: IconButton(
                      icon: const Icon(Icons.logout, color: Colors.white),
                      tooltip: 'Log Out',
                      onPressed: () async {
                        await ApiClient.logout();
                        if (!context.mounted) return;
                        Navigator.pushReplacement(
                          context,
                          MaterialPageRoute(
                            builder: (context) => const LoginScreen(),
                          ),
                        );
                      },
                    ),
                  ),
                ],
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
                                color: AppColors.primary.withOpacity(0.3),
                                blurRadius: 15,
                                offset: const Offset(0, 8),
                              ),
                            ],
                          ),
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            children: [
                              Container(
                                padding: const EdgeInsets.all(14),
                                decoration: BoxDecoration(
                                  color: Colors.white.withOpacity(0.15),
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
                                color: Colors.black.withOpacity(0.02),
                                blurRadius: 10,
                                offset: const Offset(0, 4),
                              ),
                            ],
                          ),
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

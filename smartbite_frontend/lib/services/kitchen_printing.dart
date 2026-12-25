import 'dart:async';
import 'dart:io';

import 'package:esc_pos_utils_plus/esc_pos_utils_plus.dart';
import 'package:flutter_foreground_task/flutter_foreground_task.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:print_bluetooth_thermal/print_bluetooth_thermal.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:smartbite_waiter/config/api.dart';

// Prints kitchen tickets. On Android this runs in a background service, so tickets still print with the
// screen off or another app open. Elsewhere, and if the service cannot start, the kitchen screen does it.

const pollEvery = Duration(seconds: 5);

// The printer package gives no answer at all when Bluetooth permission is missing.
const _printerTimeout = Duration(seconds: 20);

/// The Bluetooth address of the printer chosen in Printer Setup.
const printerMacPrefsKey = 'kitchen_printer_mac';

/// Formats a printed-ticket timestamp, e.g. "26 Jul 2026, 3:45 PM".
String _formatPrintedAt(DateTime dt) {
  const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  final hour12 = dt.hour % 12 == 0 ? 12 : dt.hour % 12;
  final period = dt.hour >= 12 ? 'PM' : 'AM';
  final minute = dt.minute.toString().padLeft(2, '0');
  return '${dt.day} ${months[dt.month - 1]} ${dt.year}, $hour12:$minute $period';
}

/// The printer cannot print emoji or Chinese, and one such character would block every later ticket.
String printableText(String value) => value.replaceAll(RegExp(r'[^\x00-\xFF’•]', unicode: true), '?');

/// Reconnects to the previously saved printer, if any.
Future<bool> _reconnectSavedPrinter() async {
  if (await PrintBluetoothThermal.connectionStatus.timeout(_printerTimeout, onTimeout: () => false)) return true;
  final prefs = await SharedPreferences.getInstance();
  await prefs.reload(); // the printer may have been changed while this ran in the background
  final mac = prefs.getString(printerMacPrefsKey);
  if (mac == null) return false;
  return PrintBluetoothThermal.connect(macPrinterAddress: mac).timeout(_printerTimeout, onTimeout: () => false);
}

/// Sends one print job to the connected printer.
Future<bool> printKitchenTicket(Map<String, dynamic> job) async {
  if (!await _reconnectSavedPrinter()) return false;
  return PrintBluetoothThermal.writeBytes(await ticketBytes(job)).timeout(_printerTimeout, onTimeout: () => false);
}

/// Formats one print job for the printer. Food and drinks are separate tickets, so both carry the order remark.
Future<List<int>> ticketBytes(Map<String, dynamic> job) async {
  final profile = await CapabilityProfile.load();
  final generator = Generator(PaperSize.mm58, profile);
  final bytes = <int>[];
  List<int> text(String value, {PosStyles styles = const PosStyles()}) =>
      generator.text(printableText(value), styles: styles);

  final subtitle = job['Subtitle'] as String?;
  final title = (job['Title'] as String?) ?? '';
  final orderRemark = (job['Remark'] as String?) ?? '';
  final printedAt = _formatPrintedAt(DateTime.now());

  final items = ((job['Items'] as List?) ?? const [])
      .cast<Map<String, dynamic>>();
  bool isDrink(Map<String, dynamic> item) =>
      (item['category'] as String? ?? '').trim().toLowerCase() == 'minuman';
  final foodItems = items.where((item) => !isDrink(item)).toList();
  final drinkItems = items.where(isDrink).toList();
  void addSection(String heading, List<Map<String, dynamic>> sectionItems) {
    bytes.addAll(text(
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
        bytes.addAll(text(line, styles: const PosStyles(align: PosAlign.center)));
      }
    }
    bytes.addAll(text(printedAt, styles: const PosStyles(align: PosAlign.center)));
    if (orderRemark.isNotEmpty) {
      bytes.addAll(text('ORDER NOTE: $orderRemark', styles: const PosStyles(bold: true)));
    }
    bytes.addAll(generator.hr());
    bytes.addAll(text(heading, styles: const PosStyles(align: PosAlign.center, bold: true)));
    bytes.addAll(generator.hr());

    for (final item in sectionItems) {
      final modifiers = (item['modifiers'] as List?) ?? const [];
      final remark = (item['remark'] as String?) ?? '';
      final label = item['label'] as String?;

      final name = '${item['quantity']}x ${item['name']}${label != null ? '  [$label]' : ''}';
      bytes.addAll(text(name, styles: const PosStyles(bold: true)));
      for (final modifier in modifiers) {
        bytes.addAll(text('  - $modifier'));
      }
      if (remark.isNotEmpty) {
        bytes.addAll(text('  Note: $remark'));
      }
    }
  }

  if (foodItems.isNotEmpty) addSection('MAKANAN', foodItems);
  if (foodItems.isNotEmpty && drinkItems.isNotEmpty) {
    bytes.addAll(generator.hr(ch: '='));
    bytes.addAll(text('CUT HERE', styles: const PosStyles(align: PosAlign.center, bold: true)));
    bytes.addAll(generator.hr(ch: '='));
  }
  if (drinkItems.isNotEmpty) addSection('MINUMAN', drinkItems);

  bytes.addAll(generator.hr());
  bytes.addAll(generator.feed(2));
  bytes.addAll(generator.cut());
  return bytes;
}

/// The result of one check for new tickets.
class PrintStatus {
  /// Tickets still waiting, because the printer did not take them.
  final int waiting;
  final List<String> printed;

  /// The login is no longer valid, so nothing can be printed until staff log in again.
  final bool signedOut;

  const PrintStatus({this.waiting = 0, this.printed = const [], this.signedOut = false});

  // Only simple values can travel between the background service and the screen.
  Map<String, dynamic> toMap() => {'waiting': waiting, 'printed': printed, 'signedOut': signedOut};

  factory PrintStatus.fromMap(Map<dynamic, dynamic> map) => PrintStatus(
        waiting: map['waiting'] as int,
        printed: (map['printed'] as List).cast<String>(),
        signedOut: map['signedOut'] as bool,
      );
}

/// Checks the server for waiting tickets and prints them, oldest first.
class PrintPoller {
  final Future<bool> Function(Map<String, dynamic> job) printTicket;
  final Set<String> _printedButNotMarked = {};
  bool _busy = false;

  PrintPoller({this.printTicket = printKitchenTicket});

  /// Returns null when there is nothing new to say: still busy, or the server could not be reached.
  Future<PrintStatus?> poll() async {
    if (_busy) return null;
    _busy = true;
    try {
      final response = await ApiClient.get('/print-jobs/pending');
      final jobs = ApiClient.decodeList(response).cast<Map<String, dynamic>>();
      final printed = <String>[];
      var waiting = jobs.length;
      for (final job in jobs) {
        final id = job['Print_ID'] as String;
        // Printed before, but the server was not told: do not print it twice.
        if (!_printedButNotMarked.contains(id)) {
          if (!await printTicket(job)) break;
          _printedButNotMarked.add(id);
          printed.add(job['Title'] as String? ?? '');
        }
        waiting--;
        try {
          ApiClient.decode(await ApiClient.post('/print-jobs/$id/mark-printed'));
          _printedButNotMarked.remove(id);
        } on OrderServiceException {
          // Tell the server at the next check.
        }
      }
      return PrintStatus(waiting: waiting, printed: printed);
    } on OrderServiceException catch (e) {
      return e.statusCode == 401 || e.statusCode == 403 ? const PrintStatus(signedOut: true) : null;
    } on Exception {
      return null;
    } finally {
      _busy = false;
    }
  }
}

/// Keeps kitchen staff logged in on this phone until they log out, so printing survives closing the app.
class KitchenSession {
  static const _tokenKey = 'kitchen_token';
  static const _nameKey = 'kitchen_name';

  static Future<void> save() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString(_tokenKey, ApiClient.token!);
    await prefs.setString(_nameKey, ApiClient.userName ?? '');
  }

  static Future<bool> restore() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.reload();
    final token = prefs.getString(_tokenKey);
    if (token == null) return false;
    ApiClient.setToken(token);
    ApiClient.role = 'KitchenStaff';
    ApiClient.userName = prefs.getString(_nameKey);
    return true;
  }

  static Future<void> clear() async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_tokenKey);
    await prefs.remove(_nameKey);
  }
}

/// Turns the background printing service on and off.
class BackgroundPrinting {
  /// Returns false when the service cannot run here.
  static Future<bool> start() async {
    if (!Platform.isAndroid) return false;
    try {
      await Permission.bluetoothConnect.request();
      await FlutterForegroundTask.requestNotificationPermission();
      if (!await FlutterForegroundTask.isIgnoringBatteryOptimizations) {
        await FlutterForegroundTask.requestIgnoreBatteryOptimization();
      }
      FlutterForegroundTask.init(
        androidNotificationOptions: AndroidNotificationOptions(
          channelId: 'kitchen_printing',
          channelName: 'Kitchen printing',
          onlyAlertOnce: true,
        ),
        iosNotificationOptions: const IOSNotificationOptions(),
        foregroundTaskOptions: ForegroundTaskOptions(
          eventAction: ForegroundTaskEventAction.repeat(pollEvery.inMilliseconds),
          allowWifiLock: true,
          stopWithTask: false,
        ),
      );
      // Start again, so it uses the login of whoever is signed in now.
      if (await FlutterForegroundTask.isRunningService) await FlutterForegroundTask.stopService();
      final result = await FlutterForegroundTask.startService(
        serviceId: 500,
        serviceTypes: [ForegroundServiceTypes.connectedDevice],
        notificationTitle: _notificationTitle,
        notificationText: _notificationText(const PrintStatus()),
        notificationIcon: const NotificationIcon(metaDataName: 'com.smartbite.NOTIFICATION_ICON'),
        callback: startPrintingService,
      );
      return result is ServiceRequestSuccess;
    } on Exception {
      return false;
    }
  }

  static Future<void> stop() async {
    if (Platform.isAndroid && await FlutterForegroundTask.isRunningService) {
      await FlutterForegroundTask.stopService();
    }
  }
}

const _notificationTitle = 'SmartBite: kitchen printing is on';

String _notificationText(PrintStatus status) => status.waiting == 0
    ? 'New orders print automatically.'
    : '${status.waiting} ticket(s) waiting. Check the printer.';

@pragma('vm:entry-point')
void startPrintingService() => FlutterForegroundTask.setTaskHandler(_PrintingService());

class _PrintingService extends TaskHandler {
  final _poller = PrintPoller();
  int _shownWaiting = 0;
  bool _signedIn = false;

  @override
  Future<void> onStart(DateTime timestamp, TaskStarter starter) async {
    _signedIn = await KitchenSession.restore();
  }

  @override
  void onRepeatEvent(DateTime timestamp) => unawaited(_check());

  Future<void> _check() async {
    if (!_signedIn) return;
    final status = await _poller.poll();
    if (status == null) return;
    FlutterForegroundTask.sendDataToMain(status.toMap());
    if (status.signedOut) {
      _signedIn = false;
      await KitchenSession.clear();
      await FlutterForegroundTask.stopService();
    } else if (status.waiting != _shownWaiting) {
      _shownWaiting = status.waiting;
      await FlutterForegroundTask.updateService(notificationText: _notificationText(status));
    }
  }

  @override
  Future<void> onDestroy(DateTime timestamp, bool isTimeout) async {}

  @override
  void onNotificationPressed() => FlutterForegroundTask.launchApp();
}

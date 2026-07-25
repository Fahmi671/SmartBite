import 'package:esc_pos_utils_plus/esc_pos_utils_plus.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:print_bluetooth_thermal/print_bluetooth_thermal.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:smartbite_waiter/utils/ticket_format.dart';

// Handles Bluetooth thermal printer pairing and ESC/POS ticket printing.
class PrinterService {
  PrinterService._();

  static const _prefsKey = 'kitchen_printer_mac';

  static Future<bool> requestPermissions() async {
    final statuses = await [
      Permission.bluetoothScan,
      Permission.bluetoothConnect,
    ].request();
    return statuses.values.every((status) => status.isGranted);
  }

  static Future<List<BluetoothInfo>> pairedDevices() {
    return PrintBluetoothThermal.pairedBluetooths;
  }

  static Future<String?> savedPrinterMac() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString(_prefsKey);
  }

  static Future<bool> connect(String macAddress) async {
    final connected = await PrintBluetoothThermal.connect(macPrinterAddress: macAddress);
    if (connected) {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_prefsKey, macAddress);
    }
    return connected;
  }

  /// Reconnects to the previously saved printer, if any.
  static Future<bool> reconnectSaved() async {
    if (await PrintBluetoothThermal.connectionStatus) return true;
    final mac = await savedPrinterMac();
    if (mac == null) return false;
    return PrintBluetoothThermal.connect(macPrinterAddress: mac);
  }

  static Future<bool> get isConnected => PrintBluetoothThermal.connectionStatus;

  static Future<void> disconnect() async {
    await PrintBluetoothThermal.disconnect;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_prefsKey);
  }

  /// Formats and sends one print job to the connected printer.
  static Future<bool> printJob(Map<String, dynamic> job) async {
    if (!await reconnectSaved()) return false;

    final profile = await CapabilityProfile.load();
    final generator = Generator(PaperSize.mm58, profile);
    final bytes = <int>[];

    bytes.addAll(generator.text(
      (job['Title'] as String?) ?? '',
      styles: const PosStyles(
        align: PosAlign.center,
        bold: true,
        height: PosTextSize.size2,
        width: PosTextSize.size2,
      ),
    ));

    final subtitle = job['Subtitle'] as String?;
    if (subtitle != null && subtitle.isNotEmpty) {
      for (final line in subtitle.split('\n')) {
        bytes.addAll(generator.text(line, styles: const PosStyles(align: PosAlign.center)));
      }
    }
    bytes.addAll(generator.text(formatPrintedAt(DateTime.now()), styles: const PosStyles(align: PosAlign.center)));
    bytes.addAll(generator.hr());

    final items = (job['Items'] as List?) ?? const [];
    for (final raw in items) {
      final item = raw as Map<String, dynamic>;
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

    bytes.addAll(generator.hr());
    bytes.addAll(generator.feed(2));
    bytes.addAll(generator.cut());

    return PrintBluetoothThermal.writeBytes(bytes);
  }
}

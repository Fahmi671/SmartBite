import 'package:flutter/material.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:print_bluetooth_thermal/print_bluetooth_thermal.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:smartbite_waiter/services/kitchen_printing.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';

// Lets Kitchen Staff pair the device with the Bluetooth thermal printer.
class PrinterSetupScreen extends StatefulWidget {
  const PrinterSetupScreen({super.key});

  @override
  State<PrinterSetupScreen> createState() => _PrinterSetupScreenState();
}

class _PrinterSetupScreenState extends State<PrinterSetupScreen> {
  List<BluetoothInfo> _devices = [];
  String? _savedMac;
  bool _connected = false;
  bool _loading = true;
  bool _permissionGranted = true;
  String? _connectingMac;

  @override
  void initState() {
    super.initState();
    _load();
  }

  /// Gets the paired Bluetooth devices and the saved printer.
  Future<void> _load() async {
    setState(() => _loading = true);
    final permissionGranted = await _requestPermissions();
    final devices = await PrintBluetoothThermal.pairedBluetooths;
    final prefs = await SharedPreferences.getInstance();
    final savedMac = prefs.getString(printerMacPrefsKey);
    final connected = await PrintBluetoothThermal.connectionStatus;
    if (!mounted) return;
    setState(() {
      _permissionGranted = permissionGranted;
      _devices = devices;
      _savedMac = savedMac;
      _connected = connected;
      _loading = false;
    });
  }

  /// Asks for permission to use Bluetooth.
  Future<bool> _requestPermissions() async {
    final statuses = await [
      Permission.bluetoothScan,
      Permission.bluetoothConnect,
    ].request();
    return statuses.values.every((status) => status.isGranted);
  }

  /// Connects to the chosen printer and remembers it for next time.
  Future<void> _connect(BluetoothInfo device) async {
    final scaffoldMessenger = ScaffoldMessenger.of(context);
    setState(() => _connectingMac = device.macAdress);
    final ok = await PrintBluetoothThermal.connect(macPrinterAddress: device.macAdress);
    if (ok) {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(printerMacPrefsKey, device.macAdress);
    }
    if (!mounted) return;
    setState(() {
      _connectingMac = null;
      _connected = ok;
      _savedMac = ok ? device.macAdress : _savedMac;
    });
    scaffoldMessenger.showSnackBar(
      SnackBar(content: Text(ok ? 'Connected to ${device.name}' : 'Failed to connect to ${device.name}')),
    );
  }

  /// Disconnects and forgets the saved printer.
  Future<void> _disconnect() async {
    await PrintBluetoothThermal.disconnect;
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(printerMacPrefsKey);
    if (!mounted) return;
    setState(() {
      _connected = false;
      _savedMac = null;
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Printer Setup'),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            tooltip: 'Refresh paired devices',
            onPressed: _loading ? null : _load,
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  color: _connected ? AppColors.surfaceTint : null,
                  child: ListTile(
                    leading: Icon(
                      _connected ? Icons.print : Icons.print_disabled,
                      color: _connected ? AppColors.primary : Colors.grey,
                    ),
                    title: Text(_connected ? 'Printer connected' : 'No printer connected'),
                    subtitle: Text(_savedMac ?? 'Select a paired device below'),
                    trailing: _connected
                        ? TextButton(onPressed: _disconnect, child: const Text('DISCONNECT'))
                        : null,
                  ),
                ),
                const SizedBox(height: 16),
                const Text(
                  'PAIRED BLUETOOTH DEVICES',
                  style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: Colors.grey, letterSpacing: 1.0),
                ),
                const SizedBox(height: 8),
                if (!_permissionGranted)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 24),
                    child: Text(
                      'Bluetooth permission was denied, so paired devices can\'t be listed. '
                      'Enable Bluetooth permission for this app in Android Settings, then refresh.',
                      style: TextStyle(color: Colors.red),
                    ),
                  )
                else if (_devices.isEmpty)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 24),
                    child: Text(
                      'No paired devices found. Pair the printer in Android Bluetooth settings first, then refresh.',
                      style: TextStyle(color: Colors.grey),
                    ),
                  )
                else
                  ..._devices.map((device) {
                    final isSaved = device.macAdress == _savedMac;
                    return Card(
                      margin: const EdgeInsets.only(bottom: 8),
                      child: ListTile(
                        leading: const Icon(Icons.bluetooth),
                        title: Text(device.name),
                        subtitle: Text(device.macAdress),
                        trailing: _connectingMac == device.macAdress
                            ? const SizedBox(width: 20, height: 20, child: CircularProgressIndicator(strokeWidth: 2))
                            : (isSaved && _connected
                                ? const Icon(Icons.check_circle, color: AppColors.primary)
                                : TextButton(
                                    onPressed: () => _connect(device),
                                    child: const Text('CONNECT'),
                                  )),
                      ),
                    );
                  }),
              ],
            ),
    );
  }
}

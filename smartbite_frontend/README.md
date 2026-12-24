# SmartBite mobile app

The Android app for the waiters and kitchen staff of Kedai Makan Sri Gerong. The manager uses the
SmartBite website in `smartbite_backend` instead.

| User | What they do in the app |
|---|---|
| Waiter | Take orders, change or cancel them, take cash or QR payments, split bills and email receipts |
| Kitchen staff | Print order tickets by Bluetooth, set menu availability and record opening, restock, waste and closing stock |

## Run it on a phone

1. Start the backend on the PC: in `smartbite_backend`, run `php artisan serve --host=0.0.0.0 --port=8000`.
2. Put the phone and PC on the same Wi-Fi, and find the PC address with `ipconfig` (IPv4 Address under Wi-Fi).
3. Connect the phone by USB with USB debugging on, then run:

```
flutter run --release --dart-define=API_HOST=http://<PC address>:8000
```

If the PC address changes later, tap **Server address** on the login screen and type the new one. There is no need to build the app again.

## Kitchen printer

Pair the Bluetooth thermal printer in the phone's Bluetooth settings, log in as kitchen staff and
choose the printer under Printer Setup. Tickets keep printing with the screen off, and a notification
shows while printing is on. Kitchen staff stay logged in until they tap Log Out.

## Code

| Folder | Contents |
|---|---|
| `lib/screens` | The screens. Files starting with `w_` are for the waiter and `ks_` for kitchen staff |
| `lib/services/kitchen_printing.dart` | Ticket printing and the background printing service |
| `lib/config/api.dart` | Backend address and requests |
| `lib/widgets` | Parts shared by several screens |
| `test` | Automated tests: run `flutter test` |

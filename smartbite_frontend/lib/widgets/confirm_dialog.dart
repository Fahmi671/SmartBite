import 'package:flutter/material.dart';

/// Asks staff to confirm. Returns true when they agree. The message may be left out.
Future<bool> confirmDialog(BuildContext context, String title, String? message, String confirmLabel) async {
  final confirmed = await showDialog<bool>(
    context: context,
    builder: (context) => AlertDialog(
      title: Text(title),
      content: message == null ? null : Text(message),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('GO BACK')),
        TextButton(
          onPressed: () => Navigator.pop(context, true),
          child: Text(confirmLabel, style: const TextStyle(color: Colors.red)),
        ),
      ],
    ),
  );
  return confirmed == true;
}

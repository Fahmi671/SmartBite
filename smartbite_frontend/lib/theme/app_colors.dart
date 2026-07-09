import 'package:flutter/material.dart';

/// SmartBite green brand palette, mirroring the redesigned Manager web app.
class AppColors {
  AppColors._();

  static const primary = Color(0xFF166534); // green-800
  static const primaryDark = Color(0xFF14532D); // green-900
  static const primaryLight = Color(0xFF15803D); // green-700
  static const accent = Color(0xFFA3E635); // lime-400 (gradient glow)

  static const background = Color(0xFFF5F7F0); // cream
  static const surfaceTint = Color(0xFFEEF5E6); // light green tint

  static const textPrimary = Color(0xFF1A2E22); // ink
  static const textMuted = Color(0xFF5F6B62); // muted
  static const border = Color(0xFFE4E8DF);

  static const statusOpen = Color(0xFFD97706); // amber - order still open
  static const statusPaid = Color(0xFF16A34A); // green - order fully paid

  static const warningBg = Color(0xFFFFFBEB);
  static const warningIcon = Color(0xFFD97706);
  static const warningText = Color(0xFF92400E);
}

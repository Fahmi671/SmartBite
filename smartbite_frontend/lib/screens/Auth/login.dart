import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:smartbite_waiter/screens/Homepage/w_homepage.dart';
import 'package:smartbite_waiter/screens/Homepage/ks_homepage.dart';
import 'package:smartbite_waiter/services/kitchen_printing.dart';
import 'package:smartbite_waiter/config/api.dart';
import 'package:smartbite_waiter/theme/app_colors.dart';

/// Login screen for waiters and kitchen staff.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final TextEditingController _idController = TextEditingController();
  final TextEditingController _passwordController = TextEditingController();
  String _selectedRole = 'Waiter';
  bool _isLoading = false;

  @override
  void dispose() {
    _idController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  /// Sends the login to the server. Returns an error message, or null when it worked.
  Future<String?> _login(String userId, String password) async {
    final response = await ApiClient.post('/login', {'user_id': userId, 'password': password});
    final body = jsonDecode(response.body) as Map<String, dynamic>;

    if (response.statusCode != 200) {
      return body['message'] as String? ?? 'Login failed.';
    }

    ApiClient.role = body['role'] as String;
    ApiClient.employmentType = body['employment_type'] as String?;
    ApiClient.userName = (body['user'] as Map<String, dynamic>?)?['User_FullName'] as String?;
    ApiClient.setToken(body['token'] as String);
    return null; // no error
  }

  /// Logs in, then opens the home screen of the chosen role.
  Future<void> _handleLogin() async {
    if (_isLoading) return;
    setState(() => _isLoading = true);

    try {
      final error = await _login(_idController.text.trim(), _passwordController.text);

      if (!mounted) return;

      if (error != null) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(error)));
        return;
      }

      // Verify the picked role matches the account's real role.
      final expectedRole = _selectedRole == 'Waiter' ? 'Waiter' : 'KitchenStaff';
      if (ApiClient.role != expectedRole) {
        await ApiClient.logout();
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('This account is not registered as $_selectedRole.')),
        );
        return;
      }

      if (expectedRole == 'KitchenStaff') await KitchenSession.save();
      if (!mounted) return;

      Navigator.pushReplacement(
        context,
        MaterialPageRoute(
          builder: (_) => _selectedRole == 'Waiter' ? HomeScreen() : const KitchenHomeScreen(),
        ),
      );
    } catch (_) {
      // Network or parsing errors.
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text("Couldn't reach the server. Check your connection and try again.")),
        );
      }
    } finally {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  /// Lets staff type the address of the PC again when it changes, without installing the app again.
  Future<void> _editServerAddress() async {
    var typed = ApiConfig.host;
    final save = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Server address'),
        content: TextFormField(
          initialValue: typed,
          autofocus: true,
          keyboardType: TextInputType.url,
          decoration: const InputDecoration(
            hintText: '10.220.48.199',
            helperText: 'The IPv4 Address of the PC',
            border: OutlineInputBorder(),
          ),
          onChanged: (value) => typed = value,
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context, false), child: const Text('CANCEL')),
          TextButton(onPressed: () => Navigator.pop(context, true), child: const Text('SAVE')),
        ],
      ),
    );
    if (save != true) return;
    await ApiConfig.save(typed);
    if (!mounted) return;
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('Server address: ${ApiConfig.host}')));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      body: Center(
        child: SingleChildScrollView(
          child: Padding(
            padding: const EdgeInsets.all(24.0),
            child: Container(
              constraints: const BoxConstraints(maxWidth: 400),
              child: Card(
                color: Colors.white,
                elevation: 4,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
                child: Padding(
                  padding: const EdgeInsets.all(32.0),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Image.asset(
                        'assets/smartbite_logo.png',
                        width: 260,
                        semanticLabel: 'SmartBite POS System',
                      ),
                      const SizedBox(height: 32),
                      SegmentedButton<String>(
                        segments: const [
                          ButtonSegment(value: 'Waiter', label: Text('Waiter'), icon: Icon(Icons.restaurant)),
                          ButtonSegment(value: 'Kitchen Staff', label: Text('Kitchen Staff'), icon: Icon(Icons.kitchen)),
                        ],
                        selected: {_selectedRole},
                        onSelectionChanged: (selection) {
                          setState(() => _selectedRole = selection.first);
                        },
                        style: SegmentedButton.styleFrom(
                          selectedBackgroundColor: AppColors.primary,
                          selectedForegroundColor: Colors.white,
                        ),
                      ),
                      const SizedBox(height: 24),
                      TextField(
                        controller: _idController,
                        decoration: const InputDecoration(
                          labelText: 'User ID',
                          prefixIcon: Icon(Icons.person_outline),
                          border: OutlineInputBorder(),
                        ),
                        onSubmitted: (_) => _handleLogin(),
                      ),
                      const SizedBox(height: 16),
                      TextField(
                        controller: _passwordController,
                        obscureText: true,
                        decoration: const InputDecoration(
                          labelText: 'Password',
                          prefixIcon: Icon(Icons.lock_outline),
                          border: OutlineInputBorder(),
                        ),
                        onSubmitted: (_) => _handleLogin(),
                      ),
                      const SizedBox(height: 32),
                      SizedBox(
                        width: double.infinity,
                        height: 48,
                        child: ElevatedButton(
                          style: ElevatedButton.styleFrom(
                            backgroundColor: AppColors.primary,
                            foregroundColor: Colors.white,
                            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                          ),
                          onPressed: _isLoading ? null : _handleLogin,
                          child: _isLoading
                              ? const SizedBox(
                                  width: 20,
                                  height: 20,
                                  child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                )
                              : const Text('LOGIN', style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16)),
                        ),
                      ),
                      const SizedBox(height: 8),
                      TextButton(
                        onPressed: _isLoading ? null : _editServerAddress,
                        child: const Text('Server address'),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

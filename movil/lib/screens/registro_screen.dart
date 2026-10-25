import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../state/sesion_provider.dart';

/// Crea la cuenta con el código de una orden ya leído (QR o escrito): solo faltan correo y contraseña.
class RegistroScreen extends StatefulWidget {
  const RegistroScreen({super.key, required this.codigo});

  final String codigo;

  @override
  State<RegistroScreen> createState() => _RegistroScreenState();
}

class _RegistroScreenState extends State<RegistroScreen> {
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _enviando = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _crear() async {
    if (_email.text.trim().isEmpty || _password.text.length < 8) {
      setState(() => _error = 'Ingrese su correo y una contraseña de al menos 8 caracteres.');
      return;
    }
    setState(() {
      _enviando = true;
      _error = null;
    });
    final navegador = Navigator.of(context);
    try {
      await context.read<SesionProvider>().registrar(widget.codigo, _email.text.trim(), _password.text);
      navegador.popUntil((ruta) => ruta.isFirst);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.mensaje);
    } finally {
      if (mounted) setState(() => _enviando = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final texto = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(),
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text('Crear mi cuenta', style: texto.headlineMedium),
              const SizedBox(height: 8),
              Text('Con su cuenta verá todas sus reparaciones, también las futuras.', style: texto.bodyMedium),
              const SizedBox(height: 24),
              TextField(
                controller: _email,
                keyboardType: TextInputType.emailAddress,
                autofillHints: const [AutofillHints.email],
                decoration: const InputDecoration(labelText: 'Correo'),
              ),
              const SizedBox(height: 16),
              TextField(
                controller: _password,
                obscureText: true,
                onSubmitted: (_) => _crear(),
                decoration: const InputDecoration(labelText: 'Contraseña', helperText: 'Mínimo 8 caracteres.'),
              ),
              if (_error != null) ...[
                const SizedBox(height: 12),
                Text(_error!, style: texto.bodyMedium!.copyWith(color: Theme.of(context).colorScheme.error)),
              ],
              const SizedBox(height: 24),
              FilledButton(
                onPressed: _enviando ? null : _crear,
                child: _enviando
                    ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2))
                    : const Text('Crear cuenta'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

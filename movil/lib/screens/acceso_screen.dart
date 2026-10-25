import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../models/seguimiento.dart';
import '../state/sesion_provider.dart';

/// Inicio de sesión y creación de cuenta del cliente.
class AccesoScreen extends StatefulWidget {
  const AccesoScreen({super.key});

  @override
  State<AccesoScreen> createState() => _AccesoScreenState();
}

class _AccesoScreenState extends State<AccesoScreen> {
  final _codigo = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _registro = false;
  bool _enviando = false;
  String? _error;

  @override
  void dispose() {
    _codigo.dispose();
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _enviar() async {
    final email = _email.text.trim();
    if (email.isEmpty || _password.text.isEmpty) {
      setState(() => _error = 'Ingrese su correo y contraseña.');
      return;
    }

    String? codigo;
    if (_registro) {
      codigo = extraerCodigo(_codigo.text);
      if (codigo == null) {
        setState(() => _error = 'Ese código no es válido. Copie el código completo que recibió del taller.');
        return;
      }
    }

    setState(() {
      _enviando = true;
      _error = null;
    });
    final sesion = context.read<SesionProvider>();
    try {
      if (_registro) {
        await sesion.registrar(codigo!, email, _password.text);
      } else {
        await sesion.login(email, _password.text);
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.mensaje);
    } finally {
      if (mounted) setState(() => _enviando = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final aviso = context.watch<SesionProvider>().aviso;
    final mensaje = _error ?? aviso;
    final tema = Theme.of(context);

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Text('MORANSOFT', textAlign: TextAlign.center, style: tema.textTheme.headlineMedium),
                  const SizedBox(height: 4),
                  Text(
                    _registro ? 'Crear mi cuenta' : 'Siga la reparación de su equipo',
                    textAlign: TextAlign.center,
                    style: tema.textTheme.bodyMedium,
                  ),
                  const SizedBox(height: 32),
                  if (_registro) ...[
                    TextField(
                      controller: _codigo,
                      decoration: const InputDecoration(
                        labelText: 'Código de seguimiento',
                        helperText: 'Está en el comprobante o mensaje que le dio el taller.',
                        border: OutlineInputBorder(),
                      ),
                    ),
                    const SizedBox(height: 16),
                  ],
                  TextField(
                    controller: _email,
                    keyboardType: TextInputType.emailAddress,
                    autofillHints: const [AutofillHints.email],
                    decoration: const InputDecoration(labelText: 'Correo', border: OutlineInputBorder()),
                  ),
                  const SizedBox(height: 16),
                  TextField(
                    controller: _password,
                    obscureText: true,
                    onSubmitted: (_) => _enviar(),
                    decoration: InputDecoration(
                      labelText: 'Contraseña',
                      helperText: _registro ? 'Mínimo 8 caracteres.' : null,
                      border: const OutlineInputBorder(),
                    ),
                  ),
                  if (mensaje != null) ...[
                    const SizedBox(height: 12),
                    Text(mensaje, style: TextStyle(color: tema.colorScheme.error)),
                  ],
                  const SizedBox(height: 24),
                  FilledButton(
                    onPressed: _enviando ? null : _enviar,
                    child: _enviando
                        ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2))
                        : Text(_registro ? 'Crear cuenta' : 'Ingresar'),
                  ),
                  TextButton(
                    onPressed: _enviando
                        ? null
                        : () => setState(() {
                              _registro = !_registro;
                              _error = null;
                            }),
                    child: Text(_registro ? 'Ya tengo cuenta' : 'Es mi primera vez'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../state/sesion_provider.dart';
import '../widgets/cabecera_marca.dart';
import '../widgets/pedir_codigo.dart';
import 'escaner_screen.dart';
import 'iniciar_sesion_screen.dart';
import 'seguimiento_screen.dart';

/// Pantalla de bienvenida. El camino principal es escanear el QR del comprobante: sin escribir códigos largos
/// y sin cuenta se ve el estado de la reparación; la cuenta se crea después, con el código ya cargado.
class AccesoScreen extends StatelessWidget {
  const AccesoScreen({super.key});

  void _abrir(BuildContext context, String codigo) {
    Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => SeguimientoScreen(codigo: codigo)));
  }

  Future<void> _escanear(BuildContext context) async {
    final codigo = await Navigator.of(context).push<String>(MaterialPageRoute(builder: (_) => const EscanerScreen()));
    if (codigo != null && context.mounted) _abrir(context, codigo);
  }

  Future<void> _escribir(BuildContext context) async {
    final codigo = await pedirCodigo(context);
    if (codigo != null && context.mounted) _abrir(context, codigo);
  }

  @override
  Widget build(BuildContext context) {
    final texto = Theme.of(context).textTheme;
    final aviso = context.watch<SesionProvider>().aviso;

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(16),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const CabeceraMarca(),
                  const SizedBox(height: 32),
                  Text('Siga la reparación de su televisor', style: texto.headlineMedium, textAlign: TextAlign.center),
                  const SizedBox(height: 8),
                  Text(
                    'Escanee el código QR que recibió al dejar su equipo en el taller.',
                    style: texto.bodyMedium,
                    textAlign: TextAlign.center,
                  ),
                  if (aviso != null) ...[
                    const SizedBox(height: 12),
                    Text(aviso, textAlign: TextAlign.center, style: texto.bodyMedium!.copyWith(color: Theme.of(context).colorScheme.error)),
                  ],
                  const SizedBox(height: 32),
                  FilledButton.icon(
                    onPressed: () => _escanear(context),
                    icon: const Icon(Icons.qr_code_scanner),
                    label: const Text('Escanear QR del comprobante'),
                  ),
                  const SizedBox(height: 12),
                  OutlinedButton(onPressed: () => _escribir(context), child: const Text('Escribir el código')),
                  const SizedBox(height: 8),
                  TextButton(
                    onPressed: () => Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => const IniciarSesionScreen())),
                    child: const Text('Ya tengo cuenta'),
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

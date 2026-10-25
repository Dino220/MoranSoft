import 'package:flutter/material.dart';

import '../models/codigo.dart';
import '../theme/tema.dart';

/// Hoja inferior para escribir el código corto (respaldo del QR). Devuelve el código ya normalizado.
Future<String?> pedirCodigo(BuildContext context) {
  return showModalBottomSheet<String>(
    context: context,
    isScrollControlled: true,
    showDragHandle: true,
    builder: (_) => const _HojaCodigo(),
  );
}

class _HojaCodigo extends StatefulWidget {
  const _HojaCodigo();

  @override
  State<_HojaCodigo> createState() => _HojaCodigoState();
}

class _HojaCodigoState extends State<_HojaCodigo> {
  final _controlador = TextEditingController();
  String? _error;

  @override
  void dispose() {
    _controlador.dispose();
    super.dispose();
  }

  void _buscar() {
    final codigo = normalizarCodigo(_controlador.text);
    if (codigo == null) {
      setState(() => _error = 'El código tiene 10 caracteres, por ejemplo K7M2Q-9XA4B.');
      return;
    }
    Navigator.of(context).pop(codigo);
  }

  @override
  Widget build(BuildContext context) {
    final texto = Theme.of(context).textTheme;

    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, 16 + MediaQuery.of(context).viewInsets.bottom),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text('Código de seguimiento', style: texto.headlineSmall),
          const SizedBox(height: 4),
          Text('Está debajo del QR de su comprobante. No distingue mayúsculas.', style: texto.bodySmall),
          const SizedBox(height: 16),
          TextField(
            controller: _controlador,
            autofocus: true,
            textCapitalization: TextCapitalization.characters,
            autocorrect: false,
            inputFormatters: [FormateadorCodigo()],
            style: estiloCodigo(context, grande: true),
            onSubmitted: (_) => _buscar(),
            decoration: InputDecoration(labelText: 'Código', errorText: _error),
          ),
          const SizedBox(height: 16),
          FilledButton(onPressed: _buscar, child: const Text('Buscar mi reparación')),
        ],
      ),
    );
  }
}

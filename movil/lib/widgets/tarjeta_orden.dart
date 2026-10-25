import 'package:flutter/material.dart';

import '../models/seguimiento.dart';
import '../theme/tema.dart';
import 'insignia_estado.dart';

/// Fila de la lista Mis reparaciones.
class TarjetaOrden extends StatelessWidget {
  const TarjetaOrden({super.key, required this.orden, required this.onTap});

  final Seguimiento orden;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final texto = Theme.of(context).textTheme;

    return Card(
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(16),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(orden.numero, style: estiloCodigo(context)),
              const SizedBox(height: 4),
              Text(orden.equipo, style: texto.titleMedium),
              const SizedBox(height: 2),
              Text('Recibido el ${formatoFecha(orden.recibidoEl)}', style: texto.bodySmall),
              const SizedBox(height: 12),
              InsigniaEstado(estado: orden.estado, texto: orden.estadoTexto),
            ],
          ),
        ),
      ),
    );
  }
}

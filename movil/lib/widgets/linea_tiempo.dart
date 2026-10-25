import 'package:flutter/material.dart';

import '../models/seguimiento.dart';
import '../theme/colores_marca.dart';

/// Avance de una reparación, del cambio más antiguo al más reciente.
class LineaTiempo extends StatelessWidget {
  const LineaTiempo({super.key, required this.cambios});

  final List<CambioEstado> cambios;

  @override
  Widget build(BuildContext context) {
    final c = context.marca;
    final texto = Theme.of(context).textTheme;

    return Column(
      children: [
        for (var i = 0; i < cambios.length; i++)
          IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                SizedBox(
                  width: 24,
                  child: Column(
                    children: [
                      _Marcador(
                        actual: i == cambios.length - 1,
                        color: cambios[i].estado == 'CANCELADO' ? c.danger : c.accent,
                      ),
                      if (i < cambios.length - 1)
                        Expanded(child: Center(child: Container(width: 2, color: c.borderStrong))),
                    ],
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Padding(
                    padding: EdgeInsets.only(bottom: i < cambios.length - 1 ? 16 : 0),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(cambios[i].estadoTexto, style: texto.titleSmall),
                        Text(formatoFecha(cambios[i].fecha, conHora: true), style: texto.bodySmall),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }
}

class _Marcador extends StatelessWidget {
  const _Marcador({required this.actual, required this.color});

  final bool actual;
  final Color color;

  @override
  Widget build(BuildContext context) {
    final c = context.marca;

    return Container(
      width: 24,
      height: 24,
      decoration: BoxDecoration(
        shape: BoxShape.circle,
        color: actual ? c.accentSoft : color,
        border: Border.all(color: color, width: 2),
        boxShadow: actual ? [BoxShadow(color: c.accentSoft, spreadRadius: 4)] : null,
      ),
    );
  }
}

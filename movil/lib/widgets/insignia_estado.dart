import 'package:flutter/material.dart';

import '../theme/colores_marca.dart';

/// Estado de una orden: píldora con contorno de color, un punto y la palabra.
class InsigniaEstado extends StatelessWidget {
  const InsigniaEstado({super.key, required this.estado, required this.texto});

  final String estado;
  final String texto;

  static Color colorDe(String estado, ColoresMarca c) {
    switch (estado) {
      case 'EN_DIAGNOSTICO':
        return c.accent;
      case 'ESPERANDO_APROBACION':
        return c.warn;
      case 'EN_REPARACION':
        return c.violet;
      case 'LISTO':
      case 'ENTREGADO':
        return c.ok;
      case 'CANCELADO':
        return c.danger;
      default:
        return c.inkMuted;
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.marca;
    final color = colorDe(estado, c);

    Widget punto = Container(
      width: 8,
      height: 8,
      decoration: BoxDecoration(
        color: color,
        shape: estado == 'ENTREGADO' || estado == 'CANCELADO' ? BoxShape.rectangle : BoxShape.circle,
        borderRadius: estado == 'ENTREGADO' ? BorderRadius.circular(2) : null,
      ),
    );
    if (estado == 'CANCELADO') punto = Transform.rotate(angle: 0.785398, child: punto);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
      decoration: BoxDecoration(
        color: c.surface,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          punto,
          const SizedBox(width: 8),
          Flexible(
            child: Text(texto, style: Theme.of(context).textTheme.labelLarge!.copyWith(color: color)),
          ),
        ],
      ),
    );
  }
}

import 'package:flutter/material.dart';

/// Emblema de MORANSOFT sobre su fondo oscuro, más el nombre. El emblema solo se ve bien sobre oscuro,
/// por eso va dentro de una pieza oscura también en el tema claro.
class CabeceraMarca extends StatelessWidget {
  const CabeceraMarca({super.key});

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Container(
          width: double.infinity,
          padding: const EdgeInsets.symmetric(vertical: 20),
          decoration: BoxDecoration(
            color: const Color(0xFF090A0C),
            borderRadius: BorderRadius.circular(20),
          ),
          child: Image.asset('assets/moransoft-simbolo.png', height: 110, semanticLabel: 'Logo de MORANSOFT'),
        ),
        const SizedBox(height: 16),
        Text('MORANSOFT', style: Theme.of(context).textTheme.displayLarge),
      ],
    );
  }
}

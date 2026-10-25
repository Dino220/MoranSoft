import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../models/seguimiento.dart';
import '../state/sesion_provider.dart';

class SeguimientoScreen extends StatefulWidget {
  const SeguimientoScreen({super.key, required this.ordenId});

  final int ordenId;

  @override
  State<SeguimientoScreen> createState() => _SeguimientoScreenState();
}

class _SeguimientoScreenState extends State<SeguimientoScreen> {
  Seguimiento? _datos;
  String? _error;

  @override
  void initState() {
    super.initState();
    _cargar();
  }

  Future<void> _cargar() async {
    try {
      final json = await context.read<SesionProvider>().api.get('/cliente/ordenes/${widget.ordenId}');
      final datos = Seguimiento.fromJson(json);
      if (mounted) {
        setState(() {
          _datos = datos;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.mensaje);
    }
  }

  @override
  Widget build(BuildContext context) {
    final datos = _datos;
    final tema = Theme.of(context);

    return Scaffold(
      appBar: AppBar(title: Text(datos?.numero ?? 'Mi reparación')),
      body: datos == null
          ? Center(
              child: _error != null
                  ? Padding(
                      padding: const EdgeInsets.all(24),
                      child: Column(mainAxisSize: MainAxisSize.min, children: [
                        Text(_error!, textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        OutlinedButton(onPressed: _cargar, child: const Text('Reintentar')),
                      ]),
                    )
                  : const CircularProgressIndicator(),
            )
          : RefreshIndicator(
              onRefresh: _cargar,
              child: ListView(
                padding: const EdgeInsets.all(16),
                children: [
                  Card(
                    color: datos.estado == 'CANCELADO' ? tema.colorScheme.errorContainer : tema.colorScheme.primaryContainer,
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Text(datos.equipo, style: tema.textTheme.labelLarge),
                        const SizedBox(height: 4),
                        Text(datos.estadoTexto, style: tema.textTheme.headlineSmall),
                      ]),
                    ),
                  ),
                  const SizedBox(height: 12),
                  _Dato('Recibido el', formatoFecha(datos.recibidoEl)),
                  if (!datos.terminada) _Dato('Fecha estimada', formatoFecha(datos.fechaEstimada)),
                  if (datos.entregadoEl != null) _Dato('Entregado el', formatoFecha(datos.entregadoEl)),
                  if (datos.garantiaHasta != null) _Dato('Garantía hasta', formatoFecha(datos.garantiaHasta)),
                  const SizedBox(height: 16),
                  Text('Avance', style: tema.textTheme.titleMedium),
                  const SizedBox(height: 8),
                  for (var i = 0; i < datos.historial.length; i++)
                    _Paso(
                      cambio: datos.historial[i],
                      actual: i == datos.historial.length - 1,
                      ultimo: i == datos.historial.length - 1,
                    ),
                ],
              ),
            ),
    );
  }
}

class _Dato extends StatelessWidget {
  const _Dato(this.titulo, this.valor);

  final String titulo;
  final String valor;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 4),
        child: Row(mainAxisAlignment: MainAxisAlignment.spaceBetween, children: [Text(titulo), Text(valor)]),
      );
}

class _Paso extends StatelessWidget {
  const _Paso({required this.cambio, required this.actual, required this.ultimo});

  final CambioEstado cambio;
  final bool actual;
  final bool ultimo;

  @override
  Widget build(BuildContext context) {
    final color = Theme.of(context).colorScheme.primary;

    return IntrinsicHeight(
      child: Row(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        SizedBox(
          width: 32,
          child: Column(children: [
            Icon(actual ? Icons.radio_button_checked : Icons.check_circle, size: 20, color: color),
            if (!ultimo) Expanded(child: Container(width: 2, color: color.withValues(alpha: 0.4))),
          ]),
        ),
        Expanded(
          child: Padding(
            padding: const EdgeInsets.only(bottom: 16),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(cambio.estadoTexto, style: TextStyle(fontWeight: actual ? FontWeight.bold : FontWeight.normal)),
              Text(formatoFecha(cambio.fecha, conHora: true), style: Theme.of(context).textTheme.bodySmall),
            ]),
          ),
        ),
      ]),
    );
  }
}

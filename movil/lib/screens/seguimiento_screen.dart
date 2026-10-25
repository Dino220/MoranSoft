import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../models/seguimiento.dart';
import '../state/sesion_provider.dart';
import '../theme/colores_marca.dart';
import '../theme/tema.dart';
import '../widgets/insignia_estado.dart';
import '../widgets/linea_tiempo.dart';
import 'registro_screen.dart';

/// Estado de una reparación. Se abre por `ordenId` (cliente con sesión) o por `codigo` (QR o escrito, sin cuenta).
class SeguimientoScreen extends StatefulWidget {
  const SeguimientoScreen({super.key, this.ordenId, this.codigo}) : assert(ordenId != null || codigo != null);

  final int? ordenId;
  final String? codigo;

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
    final api = context.read<SesionProvider>().api;
    final ruta = widget.ordenId != null ? '/cliente/ordenes/${widget.ordenId}' : '/seguimiento/${widget.codigo}';
    try {
      final datos = Seguimiento.fromJson(await api.get(ruta));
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
    final texto = Theme.of(context).textTheme;
    final sinSesion = context.watch<SesionProvider>().estado != EstadoSesion.activa;
    final ofrecerCuenta = widget.codigo != null && sinSesion && datos != null;

    return Scaffold(
      appBar: AppBar(title: Text(datos?.numero ?? 'Mi reparación', style: datos == null ? null : estiloCodigo(context, grande: true))),
      bottomNavigationBar: ofrecerCuenta
          ? SafeArea(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: FilledButton(
                  onPressed: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(builder: (_) => RegistroScreen(codigo: widget.codigo!)),
                  ),
                  child: const Text('Crear mi cuenta'),
                ),
              ),
            )
          : null,
      body: datos == null
          ? Center(
              child: _error != null
                  ? Padding(
                      padding: const EdgeInsets.all(24),
                      child: Column(mainAxisSize: MainAxisSize.min, children: [
                        Text(_error!, textAlign: TextAlign.center, style: texto.bodyLarge),
                        const SizedBox(height: 16),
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
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                        Text(datos.equipo, style: texto.titleMedium),
                        const SizedBox(height: 12),
                        Text(datos.estadoTexto, style: texto.displaySmall),
                        const SizedBox(height: 12),
                        InsigniaEstado(estado: datos.estado, texto: datos.estadoTexto),
                      ]),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Card(
                    child: Padding(
                      padding: const EdgeInsets.all(16),
                      child: Column(children: [
                        _Dato('Recibido el', formatoFecha(datos.recibidoEl)),
                        if (!datos.terminada) _Dato('Fecha estimada', formatoFecha(datos.fechaEstimada)),
                        if (datos.entregadoEl != null) _Dato('Entregado el', formatoFecha(datos.entregadoEl)),
                        if (datos.garantiaHasta != null) _Dato('Garantía hasta', formatoFecha(datos.garantiaHasta)),
                      ]),
                    ),
                  ),
                  const SizedBox(height: 24),
                  Text('Avance', style: texto.titleMedium),
                  const SizedBox(height: 16),
                  LineaTiempo(cambios: datos.historial),
                  if (ofrecerCuenta) ...[
                    const SizedBox(height: 24),
                    Text(
                      'Cree una cuenta para ver todas sus reparaciones en un solo lugar.',
                      style: texto.bodySmall,
                    ),
                  ],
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
  Widget build(BuildContext context) {
    final texto = Theme.of(context).textTheme;

    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 4),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Text(titulo, style: texto.bodyMedium!.copyWith(color: context.marca.inkMuted)),
          Text(valor, style: texto.bodyMedium),
        ],
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../models/seguimiento.dart';
import '../state/notificaciones_provider.dart';
import '../state/sesion_provider.dart';
import '../widgets/tarjeta_orden.dart';
import 'escaner_screen.dart';
import 'notificaciones_screen.dart';
import 'seguimiento_screen.dart';

class OrdenesScreen extends StatefulWidget {
  const OrdenesScreen({super.key});

  @override
  State<OrdenesScreen> createState() => _OrdenesScreenState();
}

class _OrdenesScreenState extends State<OrdenesScreen> {
  late Future<List<Seguimiento>> _futuro;

  @override
  void initState() {
    super.initState();
    _futuro = _cargar();
    _avisos = context.read<NotificacionesProvider>()..iniciar();
  }

  late final NotificacionesProvider _avisos;

  @override
  void dispose() {
    _avisos.detener();
    super.dispose();
  }

  Future<List<Seguimiento>> _cargar() async {
    final datos = await context.read<SesionProvider>().api.get('/cliente/ordenes');
    return (datos['ordenes'] as List).map((e) => Seguimiento.fromJson(e as Map<String, dynamic>)).toList();
  }

  Future<void> _recargar() async {
    final nuevo = _cargar();
    setState(() => _futuro = nuevo);
    try {
      await nuevo;
    } catch (_) {
      // El error se muestra en el FutureBuilder.
    }
  }

  Future<void> _escanear() async {
    final codigo = await Navigator.of(context).push<String>(MaterialPageRoute(builder: (_) => const EscanerScreen()));
    if (codigo != null && mounted) {
      await Navigator.of(context).push<void>(MaterialPageRoute(builder: (_) => SeguimientoScreen(codigo: codigo)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final sesion = context.watch<SesionProvider>();
    final texto = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Mis reparaciones'),
        actions: [
          const CampanaAvisos(),
          PopupMenuButton<String>(
            tooltip: 'Mi cuenta',
            icon: const Icon(Icons.account_circle_outlined),
            onSelected: (valor) {
              if (valor == 'salir') sesion.logout();
            },
            itemBuilder: (_) => [
              PopupMenuItem<String>(enabled: false, child: Text(sesion.email ?? '')),
              const PopupMenuItem<String>(value: 'salir', child: Text('Cerrar sesión')),
            ],
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _escanear,
        icon: const Icon(Icons.qr_code_scanner),
        label: const Text('Escanear QR'),
      ),
      body: FutureBuilder<List<Seguimiento>>(
        future: _futuro,
        builder: (context, snapshot) {
          if (snapshot.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            final error = snapshot.error;
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(mainAxisSize: MainAxisSize.min, children: [
                  Text(
                    error is ApiException ? error.mensaje : 'No se pudieron cargar sus reparaciones.',
                    textAlign: TextAlign.center,
                    style: texto.bodyLarge,
                  ),
                  const SizedBox(height: 16),
                  OutlinedButton(onPressed: _recargar, child: const Text('Reintentar')),
                ]),
              ),
            );
          }

          final ordenes = snapshot.data!;
          return RefreshIndicator(
            onRefresh: _recargar,
            child: ordenes.isEmpty
                ? ListView(children: [
                    const SizedBox(height: 120),
                    Center(child: Text('Todavía no tiene reparaciones.', style: texto.bodyLarge)),
                  ])
                : ListView.separated(
                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 96),
                    itemCount: ordenes.length,
                    separatorBuilder: (_, __) => const SizedBox(height: 12),
                    itemBuilder: (context, i) {
                      final orden = ordenes[i];
                      return TarjetaOrden(
                        orden: orden,
                        onTap: () async {
                          await Navigator.of(context).push<void>(
                            MaterialPageRoute(builder: (_) => SeguimientoScreen(ordenId: orden.id)),
                          );
                          if (mounted) _recargar();
                        },
                      );
                    },
                  ),
          );
        },
      ),
    );
  }
}

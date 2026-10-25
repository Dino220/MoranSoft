import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../api/api_client.dart';
import '../models/seguimiento.dart';
import '../state/sesion_provider.dart';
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

  @override
  Widget build(BuildContext context) {
    final sesion = context.watch<SesionProvider>();

    return Scaffold(
      appBar: AppBar(
        title: const Text('Mis reparaciones'),
        actions: [
          IconButton(tooltip: 'Cerrar sesión', icon: const Icon(Icons.logout), onPressed: () => sesion.logout()),
        ],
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
                  Text(error is ApiException ? error.mensaje : 'No se pudieron cargar sus reparaciones.', textAlign: TextAlign.center),
                  const SizedBox(height: 12),
                  OutlinedButton(onPressed: _recargar, child: const Text('Reintentar')),
                ]),
              ),
            );
          }

          final ordenes = snapshot.data!;
          return RefreshIndicator(
            onRefresh: _recargar,
            child: ordenes.isEmpty
                ? ListView(children: const [SizedBox(height: 120), Center(child: Text('Todavía no tiene reparaciones.'))])
                : ListView.separated(
                    itemCount: ordenes.length,
                    separatorBuilder: (_, __) => const Divider(height: 1),
                    itemBuilder: (context, i) {
                      final orden = ordenes[i];
                      return ListTile(
                        leading: const Icon(Icons.tv),
                        title: Text('${orden.numero} · ${orden.equipo}'),
                        subtitle: Text('Recibido el ${formatoFecha(orden.recibidoEl)}'),
                        trailing: Chip(label: Text(orden.estadoTexto)),
                        onTap: () => Navigator.of(context).push(
                          MaterialPageRoute(builder: (_) => SeguimientoScreen(ordenId: orden.id!)),
                        ),
                      );
                    },
                  ),
          );
        },
      ),
    );
  }
}

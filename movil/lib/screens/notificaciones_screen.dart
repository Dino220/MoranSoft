import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../models/aviso.dart';
import '../state/notificaciones_provider.dart';
import 'seguimiento_screen.dart';

/// Campana con el número de avisos sin leer, para la barra superior.
class CampanaAvisos extends StatelessWidget {
  const CampanaAvisos({super.key});

  @override
  Widget build(BuildContext context) {
    final n = context.watch<NotificacionesProvider>().noLeidas;
    return IconButton(
      tooltip: 'Avisos',
      icon: Badge(
        isLabelVisible: n > 0,
        label: Text(n > 99 ? '99+' : '$n'),
        child: const Icon(Icons.notifications_outlined),
      ),
      onPressed: () => Navigator.of(context).push<void>(
        MaterialPageRoute(builder: (_) => const NotificacionesScreen()),
      ),
    );
  }
}

class NotificacionesScreen extends StatefulWidget {
  const NotificacionesScreen({super.key});

  @override
  State<NotificacionesScreen> createState() => _NotificacionesScreenState();
}

class _NotificacionesScreenState extends State<NotificacionesScreen> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) context.read<NotificacionesProvider>().cargar();
    });
  }

  String _cuando(DateTime? f) {
    if (f == null) return '';
    final d = DateTime.now().difference(f);
    if (d.inMinutes < 1) return 'Ahora';
    if (d.inMinutes < 60) return 'Hace ${d.inMinutes} min';
    if (d.inHours < 24) return 'Hace ${d.inHours} h';
    if (d.inDays < 7) return 'Hace ${d.inDays} d';
    return '${f.day.toString().padLeft(2, '0')}/${f.month.toString().padLeft(2, '0')}/${f.year}';
  }

  Future<void> _abrir(Aviso aviso) async {
    final prov = context.read<NotificacionesProvider>();
    await prov.marcarLeida(aviso);
    if (aviso.ordenId != null && mounted) {
      await Navigator.of(context).push<void>(
        MaterialPageRoute(builder: (_) => SeguimientoScreen(ordenId: aviso.ordenId)),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final prov = context.watch<NotificacionesProvider>();
    final texto = Theme.of(context).textTheme;
    final color = Theme.of(context).colorScheme;

    Widget cuerpo;
    if (prov.cargando && prov.avisos.isEmpty) {
      cuerpo = const Center(child: CircularProgressIndicator());
    } else if (prov.error != null && prov.avisos.isEmpty) {
      cuerpo = Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(mainAxisSize: MainAxisSize.min, children: [
            Text(prov.error!, textAlign: TextAlign.center, style: texto.bodyLarge),
            const SizedBox(height: 16),
            OutlinedButton(onPressed: prov.cargar, child: const Text('Reintentar')),
          ]),
        ),
      );
    } else if (prov.avisos.isEmpty) {
      cuerpo = ListView(children: [
        const SizedBox(height: 120),
        Center(child: Text('No tiene avisos por ahora.', style: texto.bodyLarge)),
      ]);
    } else {
      cuerpo = ListView.separated(
        itemCount: prov.avisos.length,
        separatorBuilder: (_, __) => const Divider(height: 1),
        itemBuilder: (context, i) {
          final a = prov.avisos[i];
          return ListTile(
            onTap: () => _abrir(a),
            leading: Icon(
              a.leida ? Icons.notifications_none : Icons.notifications_active,
              color: a.leida ? color.outline : color.primary,
            ),
            title: Text(a.titulo, style: TextStyle(fontWeight: a.leida ? FontWeight.w500 : FontWeight.w700)),
            subtitle: Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text('${a.mensaje}\n${_cuando(a.fecha)}'),
            ),
            isThreeLine: true,
            trailing: a.ordenId != null ? const Icon(Icons.chevron_right) : null,
          );
        },
      );
    }

    return Scaffold(
      appBar: AppBar(
        title: const Text('Avisos'),
        actions: [
          if (prov.noLeidas > 0)
            TextButton(onPressed: prov.marcarTodas, child: const Text('Marcar todas')),
        ],
      ),
      body: RefreshIndicator(onRefresh: prov.cargar, child: cuerpo),
    );
  }
}

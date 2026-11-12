import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import 'api/api_client.dart';
import 'config.dart';
import 'screens/acceso_screen.dart';
import 'screens/ordenes_screen.dart';
import 'state/notificaciones_provider.dart';
import 'state/sesion_provider.dart';
import 'theme/tema.dart';

void main() {
  runApp(const MoransoftApp());
}

class MoransoftApp extends StatelessWidget {
  const MoransoftApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        ChangeNotifierProvider(
          create: (_) => SesionProvider(
            api: ApiClient(baseUrl: apiUrl),
            almacen: AlmacenTokenSeguro(),
          )..iniciar(),
        ),
        ChangeNotifierProvider(
          create: (c) => NotificacionesProvider(api: c.read<SesionProvider>().api),
        ),
      ],
      child: MaterialApp(
        title: 'MORANSOFT',
        debugShowCheckedModeBanner: false,
        theme: construirTema(Brightness.light),
        darkTheme: construirTema(Brightness.dark),
        themeMode: ThemeMode.system,
        home: const _Raiz(),
      ),
    );
  }
}

class _Raiz extends StatelessWidget {
  const _Raiz();

  @override
  Widget build(BuildContext context) {
    switch (context.watch<SesionProvider>().estado) {
      case EstadoSesion.cargando:
        return const Scaffold(body: Center(child: CircularProgressIndicator()));
      case EstadoSesion.sinSesion:
        return const AccesoScreen();
      case EstadoSesion.activa:
        return const OrdenesScreen();
    }
  }
}

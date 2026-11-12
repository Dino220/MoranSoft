import 'dart:async';

import 'package:flutter/foundation.dart';

import '../api/api_client.dart';
import '../models/aviso.dart';

/// Bandeja de avisos del cliente: lista, contador de no leídos y consulta periódica mientras la app está abierta.
class NotificacionesProvider extends ChangeNotifier {
  NotificacionesProvider({required this.api, this.intervalo = const Duration(seconds: 60)});

  final ApiClient api;
  final Duration intervalo;

  List<Aviso> avisos = [];
  int noLeidas = 0;
  bool cargando = false;
  String? error;
  Timer? _reloj;

  /// Empieza a consultar (al entrar a la sesión).
  void iniciar() {
    detener();
    Future.microtask(cargar);
    _reloj = Timer.periodic(intervalo, (_) => actualizarContador());
  }

  /// Deja de consultar y vacía la bandeja (al cerrar sesión).
  void detener() {
    _reloj?.cancel();
    _reloj = null;
    avisos = [];
    noLeidas = 0;
    error = null;
  }

  Future<void> cargar() async {
    cargando = true;
    notifyListeners();
    try {
      final datos = await api.get('/cliente/notificaciones');
      avisos = (datos['notificaciones'] as List)
          .map((e) => Aviso.fromJson(e as Map<String, dynamic>))
          .toList();
      noLeidas = (datos['no_leidas'] as num?)?.toInt() ?? 0;
      error = null;
    } on ApiException catch (e) {
      error = e.mensaje;
    }
    cargando = false;
    notifyListeners();
  }

  /// Consulta liviana: solo el número de la campana.
  Future<void> actualizarContador() async {
    try {
      final datos = await api.get('/cliente/notificaciones/contador');
      final nuevo = (datos['no_leidas'] as num?)?.toInt() ?? 0;
      if (nuevo != noLeidas) {
        noLeidas = nuevo;
        notifyListeners();
      }
    } on ApiException {
      // Sin red: se reintenta en el siguiente ciclo.
    }
  }

  Future<void> marcarLeida(Aviso aviso) async {
    if (aviso.leida) return;
    final i = avisos.indexWhere((a) => a.id == aviso.id);
    if (i >= 0) avisos[i] = aviso.comoLeida();
    if (noLeidas > 0) noLeidas--;
    notifyListeners();
    try {
      await api.post('/cliente/notificaciones/${aviso.id}/leida');
    } on ApiException {
      // Se corrige solo en la próxima consulta.
    }
  }

  Future<void> marcarTodas() async {
    avisos = avisos.map((a) => a.comoLeida()).toList();
    noLeidas = 0;
    notifyListeners();
    try {
      await api.post('/cliente/notificaciones/leidas');
    } on ApiException {
      // Se corrige solo en la próxima consulta.
    }
  }

  @override
  void dispose() {
    _reloj?.cancel();
    super.dispose();
  }
}

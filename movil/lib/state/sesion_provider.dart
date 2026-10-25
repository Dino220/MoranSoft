import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../api/api_client.dart';

/// Dónde se guarda el token en el teléfono.
abstract class AlmacenToken {
  Future<String?> leer();
  Future<void> guardar(String token);
  Future<void> borrar();
}

class AlmacenTokenSeguro implements AlmacenToken {
  static const _clave = 'moransoft_cliente_token';
  final _storage = const FlutterSecureStorage();

  @override
  Future<String?> leer() => _storage.read(key: _clave);

  @override
  Future<void> guardar(String token) => _storage.write(key: _clave, value: token);

  @override
  Future<void> borrar() => _storage.delete(key: _clave);
}

enum EstadoSesion { cargando, sinSesion, activa }

class SesionProvider extends ChangeNotifier {
  SesionProvider({required this.api, required this.almacen}) {
    api.alExpirar = _sesionExpirada;
  }

  final ApiClient api;
  final AlmacenToken almacen;

  EstadoSesion estado = EstadoSesion.cargando;
  String? nombre;
  String? email;
  String? aviso;

  /// Recupera la sesión guardada al abrir la app.
  Future<void> iniciar() async {
    final token = await almacen.leer();
    if (token == null) {
      estado = EstadoSesion.sinSesion;
      notifyListeners();
      return;
    }

    api.token = token;
    try {
      _guardarPerfil(await api.get('/cliente/me'));
      estado = EstadoSesion.activa;
    } on ApiException catch (e) {
      // Un 401 ya limpia todo en _sesionExpirada; otros errores (sin red) piden entrar de nuevo.
      if (e.status != 401) {
        api.token = null;
        aviso = e.mensaje;
      }
      estado = EstadoSesion.sinSesion;
    }
    notifyListeners();
  }

  Future<void> login(String email, String password) async {
    await _abrirSesion(await api.post('/cliente/login', {'email': email, 'password': password, 'dispositivo': 'app-movil'}));
  }

  /// Crea la cuenta con el código de seguimiento de una de sus órdenes.
  Future<void> registrar(String codigo, String email, String password) async {
    await _abrirSesion(await api.post('/cliente/registro', {
      'codigo': codigo,
      'email': email,
      'password': password,
      'dispositivo': 'app-movil',
    }));
  }

  Future<void> logout() async {
    try {
      await api.post('/cliente/logout');
    } on ApiException {
      // Sin red igual se cierra la sesión en el teléfono.
    }
    await _limpiar();
  }

  Future<void> _abrirSesion(Map<String, dynamic> datos) async {
    final token = datos['token'] as String;
    await almacen.guardar(token);
    api.token = token;
    _guardarPerfil(datos['cliente'] as Map<String, dynamic>);
    aviso = null;
    estado = EstadoSesion.activa;
    notifyListeners();
  }

  void _guardarPerfil(Map<String, dynamic> perfil) {
    nombre = perfil['nombre'] as String?;
    email = perfil['email'] as String?;
  }

  void _sesionExpirada() {
    aviso = 'Su sesión venció. Inicie sesión nuevamente.';
    _limpiar();
  }

  Future<void> _limpiar() async {
    api.token = null;
    nombre = null;
    email = null;
    estado = EstadoSesion.sinSesion;
    await almacen.borrar();
    notifyListeners();
  }
}

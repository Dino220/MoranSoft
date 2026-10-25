import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

/// Error legible para mostrar al usuario.
class ApiException implements Exception {
  ApiException(this.mensaje, {this.status});

  final String mensaje;
  final int? status;

  @override
  String toString() => mensaje;
}

/// Cliente de la API de MORANSOFT (prefijo /api) con token de portador.
class ApiClient {
  ApiClient({required this.baseUrl, http.Client? cliente, this.token, this.alExpirar})
      : _http = cliente ?? http.Client();

  final String baseUrl;
  final http.Client _http;
  String? token;

  /// Se llama cuando el servidor responde 401 teniendo un token puesto (token vencido o revocado).
  void Function()? alExpirar;

  Future<Map<String, dynamic>> get(String ruta) => _enviar('GET', ruta);

  Future<Map<String, dynamic>> post(String ruta, [Map<String, dynamic>? cuerpo]) =>
      _enviar('POST', ruta, cuerpo: cuerpo);

  Future<Map<String, dynamic>> _enviar(String metodo, String ruta, {Map<String, dynamic>? cuerpo}) async {
    final uri = Uri.parse('$baseUrl/api$ruta');
    final cabeceras = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (token != null) 'Authorization': 'Bearer $token',
    };

    http.Response respuesta;
    try {
      final peticion = metodo == 'GET'
          ? _http.get(uri, headers: cabeceras)
          : _http.post(uri, headers: cabeceras, body: jsonEncode(cuerpo ?? <String, dynamic>{}));
      respuesta = await peticion.timeout(const Duration(seconds: 20));
    } on TimeoutException {
      throw ApiException('El servidor tardó demasiado en responder.');
    } catch (_) {
      throw ApiException('No se pudo conectar con el servidor. Revise su conexión.');
    }

    Map<String, dynamic> datos = {};
    if (respuesta.body.isNotEmpty) {
      try {
        final decodificado = jsonDecode(respuesta.body);
        if (decodificado is Map<String, dynamic>) datos = decodificado;
      } catch (_) {
        // No era JSON: se trata como error genérico más abajo.
      }
    }

    if (respuesta.statusCode >= 200 && respuesta.statusCode < 300) return datos;

    if (respuesta.statusCode == 401 && token != null) alExpirar?.call();

    throw ApiException(_mensajeDeError(datos, respuesta.statusCode), status: respuesta.statusCode);
  }

  String _mensajeDeError(Map<String, dynamic> datos, int status) {
    final errores = datos['errors'];
    if (errores is Map && errores.isNotEmpty) {
      final primero = errores.values.first;
      if (primero is List && primero.isNotEmpty) return primero.first.toString();
    }
    final mensaje = datos['mensaje'] ?? datos['message'];
    if (mensaje is String && mensaje.isNotEmpty) return mensaje;
    if (status == 404) return 'No encontramos lo que buscaba.';
    if (status == 429) return 'Demasiados intentos. Espere un momento.';
    return 'Ocurrió un error inesperado ($status).';
  }
}

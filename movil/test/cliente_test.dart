import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:moransoft_movil/api/api_client.dart';
import 'package:moransoft_movil/models/codigo.dart';
import 'package:moransoft_movil/models/seguimiento.dart';
import 'package:moransoft_movil/state/sesion_provider.dart';

const _codigo = '3f2b8c1e-9a4d-4e6f-8b7a-1c2d3e4f5a6b';

class _AlmacenMemoria implements AlmacenToken {
  String? valor;

  @override
  Future<String?> leer() async => valor;

  @override
  Future<void> guardar(String token) async => valor = token;

  @override
  Future<void> borrar() async => valor = null;
}

http.Response _json(Object cuerpo, [int status = 200]) =>
    http.Response(jsonEncode(cuerpo), status, headers: {'content-type': 'application/json'});

final _sesionJson = {
  'token': 'tok123',
  'tipo': 'Bearer',
  'cliente': {'nombre': 'Ana Pérez', 'email': 'ana@example.com'},
};

void main() {
  test('normalizarCodigo entiende el código largo, el enlace del QR y el código corto', () {
    expect(normalizarCodigo(_codigo), _codigo);
    expect(normalizarCodigo('  ${_codigo.toUpperCase()} '), _codigo);
    expect(normalizarCodigo('https://taller.ec/s/$_codigo'), _codigo);
    expect(normalizarCodigo('k7m2q-9xa4b'), 'K7M2Q9XA4B');
    expect(normalizarCodigo('K7M2Q 9XA4B'), 'K7M2Q9XA4B');
    expect(normalizarCodigo('K7M2Q-9XA4B-X'), isNull);
    expect(normalizarCodigo('K7M2Q-9XA4U'), isNull);
    expect(normalizarCodigo('hola'), isNull);
  });

  test('el código corto corrige confusiones comunes al escribir', () {
    expect(limpiarCodigoCorto('o1l-ABC'), '011ABC');

    final formateador = FormateadorCodigo();
    final resultado = formateador.formatEditUpdate(TextEditingValue.empty, const TextEditingValue(text: 'k7m2q9xa4b'));
    expect(resultado.text, 'K7M2Q-9XA4B');

    final largo = formateador.formatEditUpdate(TextEditingValue.empty, const TextEditingValue(text: _codigo));
    expect(largo.text, _codigo);
  });

  test('Seguimiento.fromJson arma el equipo y el historial', () {
    final s = Seguimiento.fromJson({
      'id': 7,
      'numero': 'OS-MAT-000007',
      'estado': 'EN_REPARACION',
      'estado_texto': 'En reparación',
      'equipo': {'tipo': 'Televisor', 'marca': 'Samsung', 'modelo': 'UN43'},
      'recibido_el': '2026-10-20T09:00:00-05:00',
      'historial': [
        {'estado': 'RECIBIDO', 'estado_texto': 'Recibido', 'fecha': '2026-10-20T09:00:00-05:00'},
      ],
    });

    expect(s.id, 7);
    expect(s.equipo, 'Televisor Samsung UN43');
    expect(s.historial, hasLength(1));
    expect(s.terminada, isFalse);
    expect(formatoFecha(DateTime(2026, 10, 5)), '05/10/2026');
    expect(formatoFecha(null), '—');
  });

  test('el cliente traduce los errores del servidor y avisa si el token venció', () async {
    var avisado = false;
    final cliente = ApiClient(
      baseUrl: 'http://prueba',
      token: 'viejo',
      alExpirar: () => avisado = true,
      cliente: MockClient((peticion) async {
        if (peticion.url.path == '/api/validacion') {
          return _json({'message': 'x', 'errors': {'email': ['Correo inválido']}}, 422);
        }
        return _json({'mensaje': 'No autenticado.'}, 401);
      }),
    );

    await expectLater(cliente.post('/validacion'), throwsA(isA<ApiException>().having((e) => e.mensaje, 'mensaje', 'Correo inválido')));
    expect(avisado, isFalse);
    await expectLater(cliente.get('/cliente/me'), throwsA(isA<ApiException>()));
    expect(avisado, isTrue);
  });

  test('registrar y login guardan el token; logout lo borra', () async {
    final almacen = _AlmacenMemoria();
    final rutas = <String>[];
    final api = ApiClient(
      baseUrl: 'http://prueba',
      cliente: MockClient((peticion) async {
        rutas.add(peticion.url.path);
        if (peticion.url.path.endsWith('/logout')) return _json({'mensaje': 'Sesión cerrada.'});
        return _json(_sesionJson);
      }),
    );
    final sesion = SesionProvider(api: api, almacen: almacen);

    await sesion.registrar(_codigo, 'ana@example.com', 'clave-segura-1');
    expect(sesion.estado, EstadoSesion.activa);
    expect(sesion.nombre, 'Ana Pérez');
    expect(almacen.valor, 'tok123');
    expect(api.token, 'tok123');

    await sesion.logout();
    expect(sesion.estado, EstadoSesion.sinSesion);
    expect(almacen.valor, isNull);

    await sesion.login('ana@example.com', 'clave-segura-1');
    expect(sesion.estado, EstadoSesion.activa);
    expect(rutas, ['/api/cliente/registro', '/api/cliente/logout', '/api/cliente/login']);
  });

  test('al abrir la app recupera la sesión guardada, y sin token pide entrar', () async {
    final conToken = _AlmacenMemoria()..valor = 'guardado';
    final api = ApiClient(baseUrl: 'http://prueba', cliente: MockClient((_) async => _json(_sesionJson['cliente']!)));
    final sesion = SesionProvider(api: api, almacen: conToken);
    await sesion.iniciar();
    expect(sesion.estado, EstadoSesion.activa);
    expect(sesion.email, 'ana@example.com');

    final sinToken = SesionProvider(api: ApiClient(baseUrl: 'http://prueba', cliente: MockClient((_) async => _json({}))), almacen: _AlmacenMemoria());
    await sinToken.iniciar();
    expect(sinToken.estado, EstadoSesion.sinSesion);
  });

  test('un token vencido al abrir la app limpia la sesión con aviso', () async {
    final almacen = _AlmacenMemoria()..valor = 'vencido';
    final api = ApiClient(baseUrl: 'http://prueba', cliente: MockClient((_) async => _json({'mensaje': 'No autenticado.'}, 401)));
    final sesion = SesionProvider(api: api, almacen: almacen);

    await sesion.iniciar();

    expect(sesion.estado, EstadoSesion.sinSesion);
    expect(sesion.aviso, isNotNull);
    expect(almacen.valor, isNull);
  });
}

class CambioEstado {
  CambioEstado({required this.estado, required this.estadoTexto, this.fecha});

  factory CambioEstado.fromJson(Map<String, dynamic> json) => CambioEstado(
        estado: (json['estado'] ?? '') as String,
        estadoTexto: (json['estado_texto'] ?? json['estado'] ?? '') as String,
        fecha: json['fecha'] == null ? null : DateTime.tryParse(json['fecha'] as String),
      );

  final String estado;
  final String estadoTexto;
  final DateTime? fecha;
}

class Seguimiento {
  Seguimiento({
    required this.id,
    required this.numero,
    required this.estado,
    required this.estadoTexto,
    required this.equipo,
    required this.historial,
    this.recibidoEl,
    this.fechaEstimada,
    this.entregadoEl,
    this.garantiaHasta,
  });

  factory Seguimiento.fromJson(Map<String, dynamic> json) {
    final equipo = (json['equipo'] as Map<String, dynamic>?) ?? {};
    final partes = [equipo['tipo'], equipo['marca'], equipo['modelo']]
        .whereType<String>()
        .where((p) => p.trim().isNotEmpty)
        .toList();

    return Seguimiento(
      id: json['id'] as int?,
      numero: (json['numero'] ?? '') as String,
      estado: (json['estado'] ?? '') as String,
      estadoTexto: (json['estado_texto'] ?? json['estado'] ?? '') as String,
      equipo: partes.isEmpty ? 'Equipo' : partes.join(' '),
      recibidoEl: _fecha(json['recibido_el']),
      fechaEstimada: _fecha(json['fecha_estimada']),
      entregadoEl: _fecha(json['entregado_el']),
      garantiaHasta: _fecha(json['garantia_hasta']),
      historial: ((json['historial'] ?? []) as List)
          .map((e) => CambioEstado.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }

  static DateTime? _fecha(Object? valor) => valor is String ? DateTime.tryParse(valor) : null;

  final int? id;
  final String numero;
  final String estado;
  final String estadoTexto;
  final String equipo;
  final DateTime? recibidoEl;
  final DateTime? fechaEstimada;
  final DateTime? entregadoEl;
  final DateTime? garantiaHasta;
  final List<CambioEstado> historial;

  bool get terminada => estado == 'ENTREGADO' || estado == 'CANCELADO';
}

/// Extrae el código de seguimiento de lo que pegue el cliente: el código solo o el enlace completo.
String? extraerCodigo(String texto) {
  final coincidencia = RegExp(
    r'[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}',
  ).firstMatch(texto);
  return coincidencia?.group(0)?.toLowerCase();
}

String formatoFecha(DateTime? fecha, {bool conHora = false}) {
  if (fecha == null) return '—';
  final f = fecha.toLocal();
  String d2(int n) => n.toString().padLeft(2, '0');
  final dia = '${d2(f.day)}/${d2(f.month)}/${f.year}';
  return conHora ? '$dia ${d2(f.hour)}:${d2(f.minute)}' : dia;
}

/// Un aviso de la bandeja del cliente.
class Aviso {
  Aviso({
    required this.id,
    required this.tipo,
    required this.titulo,
    required this.mensaje,
    required this.leida,
    required this.fecha,
    this.ordenId,
  });

  final int id;
  final String tipo;
  final String titulo;
  final String mensaje;
  final int? ordenId;
  final bool leida;
  final DateTime? fecha;

  factory Aviso.fromJson(Map<String, dynamic> json) => Aviso(
        id: json['id'] as int,
        tipo: (json['tipo'] ?? '') as String,
        titulo: (json['titulo'] ?? '') as String,
        mensaje: (json['mensaje'] ?? '') as String,
        ordenId: json['orden_id'] as int?,
        leida: json['leida'] == true,
        fecha: DateTime.tryParse((json['fecha'] ?? '') as String)?.toLocal(),
      );

  Aviso comoLeida() => Aviso(
        id: id,
        tipo: tipo,
        titulo: titulo,
        mensaje: mensaje,
        ordenId: ordenId,
        leida: true,
        fecha: fecha,
      );
}

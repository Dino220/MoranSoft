import 'package:flutter/services.dart';

/// Letras y números que puede tener un código corto (sin I, L, O ni U, para no confundir con 0 y 1).
const String _alfabeto = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

final RegExp _uuid = RegExp(
  r'[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}',
);

String _limpiar(String texto) => texto
    .toUpperCase()
    .replaceAll(RegExp(r'[^A-Z0-9]'), '')
    .replaceAll('O', '0')
    .replaceAll('I', '1')
    .replaceAll('L', '1');

/// Pasa a mayúsculas, quita lo que no sea letra o número, corrige confusiones comunes
/// (O por 0, I y L por 1) y corta a diez caracteres.
String limpiarCodigoCorto(String texto) {
  final limpio = _limpiar(texto);
  return limpio.length > 10 ? limpio.substring(0, 10) : limpio;
}

/// Entiende lo que lee el escáner o escribe el cliente:
/// el código largo (solo o dentro de un enlace) o el código corto de diez caracteres.
/// Devuelve null si no parece un código de MORANSOFT.
String? normalizarCodigo(String texto) {
  final largo = _uuid.firstMatch(texto)?.group(0);
  if (largo != null) return largo.toLowerCase();

  final corto = _limpiar(texto);
  if (corto.length == 10 && corto.split('').every(_alfabeto.contains)) return corto;
  return null;
}

/// Mientras el cliente escribe: mayúsculas y un guion después del quinto carácter (K7M2Q-9XA4B).
/// Si pega el código largo, lo deja como está.
class FormateadorCodigo extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(TextEditingValue anterior, TextEditingValue nuevo) {
    if (_uuid.hasMatch(nuevo.text)) return nuevo;

    final limpio = limpiarCodigoCorto(nuevo.text);
    final texto = limpio.length > 5 ? '${limpio.substring(0, 5)}-${limpio.substring(5)}' : limpio;
    return TextEditingValue(text: texto, selection: TextSelection.collapsed(offset: texto.length));
  }
}

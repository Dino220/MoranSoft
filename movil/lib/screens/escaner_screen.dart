import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';

import '../models/codigo.dart';
import '../theme/colores_marca.dart';
import '../widgets/pedir_codigo.dart';

/// Lee el QR del comprobante y devuelve el código normalizado (o el que escriba el cliente).
class EscanerScreen extends StatefulWidget {
  const EscanerScreen({super.key});

  @override
  State<EscanerScreen> createState() => _EscanerScreenState();
}

class _EscanerScreenState extends State<EscanerScreen> {
  final _controlador = MobileScannerController(
    formats: const [BarcodeFormat.qrCode],
    detectionSpeed: DetectionSpeed.noDuplicates,
  );
  bool _resuelto = false;
  String? _error;

  @override
  void dispose() {
    _controlador.dispose();
    super.dispose();
  }

  void _alDetectar(BarcodeCapture captura) {
    if (_resuelto) return;

    for (final barra in captura.barcodes) {
      final codigo = normalizarCodigo(barra.rawValue ?? '');
      if (codigo != null) {
        _resuelto = true;
        Navigator.of(context).pop(codigo);
        return;
      }
    }
    setState(() => _error = 'Ese QR no es de un comprobante de MORANSOFT.');
  }

  Future<void> _escribir() async {
    final codigo = await pedirCodigo(context);
    if (codigo != null && mounted) {
      _resuelto = true;
      Navigator.of(context).pop(codigo);
    }
  }

  @override
  Widget build(BuildContext context) {
    final c = context.marca;
    final texto = Theme.of(context).textTheme;

    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.transparent,
        foregroundColor: Colors.white,
        title: const Text('Escanear QR'),
        actions: [
          IconButton(
            tooltip: 'Linterna',
            icon: const Icon(Icons.flashlight_on_outlined),
            onPressed: () => _controlador.toggleTorch(),
          ),
        ],
      ),
      extendBodyBehindAppBar: true,
      body: Stack(
        fit: StackFit.expand,
        children: [
          MobileScanner(controller: _controlador, onDetect: _alDetectar),
          Center(child: IgnorePointer(child: _Marco(color: _error == null ? c.accent : c.danger))),
          Positioned(
            left: 16,
            right: 16,
            bottom: 0,
            child: SafeArea(
              child: Padding(
                padding: const EdgeInsets.only(bottom: 16),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      _error ?? 'Apunte al código QR de su comprobante de ingreso.',
                      textAlign: TextAlign.center,
                      style: texto.bodyMedium!.copyWith(color: Colors.white),
                    ),
                    const SizedBox(height: 16),
                    OutlinedButton(
                      onPressed: _escribir,
                      style: OutlinedButton.styleFrom(foregroundColor: Colors.white, side: const BorderSide(color: Colors.white70)),
                      child: const Text('Escribir el código'),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Esquinas del visor (sistema de diseño: VisorQR).
class _Marco extends StatelessWidget {
  const _Marco({required this.color});

  final Color color;

  @override
  Widget build(BuildContext context) {
    BorderSide lado() => BorderSide(color: color, width: 4);
    const brazo = 40.0;

    Widget esquina({required bool arriba, required bool izquierda}) {
      return Positioned(
        top: arriba ? 0 : null,
        bottom: arriba ? null : 0,
        left: izquierda ? 0 : null,
        right: izquierda ? null : 0,
        child: Container(
          width: brazo,
          height: brazo,
          decoration: BoxDecoration(
            border: Border(
              top: arriba ? lado() : BorderSide.none,
              bottom: arriba ? BorderSide.none : lado(),
              left: izquierda ? lado() : BorderSide.none,
              right: izquierda ? BorderSide.none : lado(),
            ),
            borderRadius: BorderRadius.only(
              topLeft: Radius.circular(arriba && izquierda ? 12 : 0),
              topRight: Radius.circular(arriba && !izquierda ? 12 : 0),
              bottomLeft: Radius.circular(!arriba && izquierda ? 12 : 0),
              bottomRight: Radius.circular(!arriba && !izquierda ? 12 : 0),
            ),
          ),
        ),
      );
    }

    return SizedBox(
      width: 240,
      height: 240,
      child: Stack(
        children: [
          esquina(arriba: true, izquierda: true),
          esquina(arriba: true, izquierda: false),
          esquina(arriba: false, izquierda: true),
          esquina(arriba: false, izquierda: false),
        ],
      ),
    );
  }
}

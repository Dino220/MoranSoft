import 'package:flutter/material.dart';

/// Colores de MORANSOFT (sistema de diseño, tokens.json). Se leen con `context.marca`.
@immutable
class ColoresMarca extends ThemeExtension<ColoresMarca> {
  const ColoresMarca({
    required this.bg,
    required this.surface,
    required this.surfaceRaised,
    required this.border,
    required this.borderStrong,
    required this.ink,
    required this.inkMuted,
    required this.accent,
    required this.onAccent,
    required this.accentSoft,
    required this.violet,
    required this.violetSoft,
    required this.ok,
    required this.warn,
    required this.danger,
  });

  final Color bg;
  final Color surface;
  final Color surfaceRaised;
  final Color border;
  final Color borderStrong;
  final Color ink;
  final Color inkMuted;
  final Color accent;
  final Color onAccent;
  final Color accentSoft;
  final Color violet;
  final Color violetSoft;
  final Color ok;
  final Color warn;
  final Color danger;

  static const oscuro = ColoresMarca(
    bg: Color(0xFF090A0C),
    surface: Color(0xFF121418),
    surfaceRaised: Color(0xFF1A1D23),
    border: Color(0xFF2A2E36),
    borderStrong: Color(0xFF646B77),
    ink: Color(0xFFF4F5F7),
    inkMuted: Color(0xFFA3A9B3),
    accent: Color(0xFF2898D8),
    onAccent: Color(0xFF04131C),
    accentSoft: Color(0xFF0F2B3D),
    violet: Color(0xFFA599C7),
    violetSoft: Color(0xFF25203A),
    ok: Color(0xFF4CC38A),
    warn: Color(0xFFE3A92F),
    danger: Color(0xFFF0736B),
  );

  static const claro = ColoresMarca(
    bg: Color(0xFFF4F6F8),
    surface: Color(0xFFFFFFFF),
    surfaceRaised: Color(0xFFEAEEF2),
    border: Color(0xFFD3D9E0),
    borderStrong: Color(0xFF6B7480),
    ink: Color(0xFF0E1116),
    inkMuted: Color(0xFF4A525D),
    accent: Color(0xFF0A6EA6),
    onAccent: Color(0xFFFFFFFF),
    accentSoft: Color(0xFFE3F1FA),
    violet: Color(0xFF5B4F7A),
    violetSoft: Color(0xFFECE8F5),
    ok: Color(0xFF12704A),
    warn: Color(0xFF8A5A00),
    danger: Color(0xFFB3261E),
  );

  @override
  ColoresMarca copyWith() => this;

  @override
  ColoresMarca lerp(ThemeExtension<ColoresMarca>? other, double t) => t < 0.5 || other is! ColoresMarca ? this : other;
}

extension ColoresMarcaContexto on BuildContext {
  ColoresMarca get marca => Theme.of(this).extension<ColoresMarca>()!;
}

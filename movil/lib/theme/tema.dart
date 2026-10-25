import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

import 'colores_marca.dart';

/// Tema claro u oscuro de MORANSOFT. El oscuro es el de la marca.
ThemeData construirTema(Brightness brillo) {
  final c = brillo == Brightness.dark ? ColoresMarca.oscuro : ColoresMarca.claro;

  final esquema = ColorScheme(
    brightness: brillo,
    primary: c.accent,
    onPrimary: c.onAccent,
    primaryContainer: c.accentSoft,
    onPrimaryContainer: c.accent,
    secondary: c.violet,
    onSecondary: brillo == Brightness.dark ? c.bg : Colors.white,
    secondaryContainer: c.violetSoft,
    onSecondaryContainer: c.violet,
    error: c.danger,
    onError: brillo == Brightness.dark ? c.bg : Colors.white,
    surface: c.bg,
    onSurface: c.ink,
    onSurfaceVariant: c.inkMuted,
    surfaceContainerHighest: c.surfaceRaised,
    outline: c.borderStrong,
    outlineVariant: c.border,
  );

  final base = GoogleFonts.ibmPlexSansTextTheme(ThemeData(brightness: brillo).textTheme)
      .apply(bodyColor: c.ink, displayColor: c.ink);
  final serif = GoogleFonts.sourceSerif4(fontWeight: FontWeight.w600, color: c.ink);

  final texto = base.copyWith(
    displayLarge: serif.copyWith(fontSize: 36, height: 40 / 36),
    displayMedium: serif.copyWith(fontSize: 28, height: 34 / 28),
    displaySmall: serif.copyWith(fontSize: 22, height: 28 / 22),
    headlineMedium: serif.copyWith(fontSize: 28, height: 34 / 28),
    headlineSmall: serif.copyWith(fontSize: 22, height: 28 / 22),
    titleLarge: serif.copyWith(fontSize: 22, height: 28 / 22),
    titleMedium: base.titleMedium!.copyWith(fontSize: 18, height: 24 / 18, fontWeight: FontWeight.w600),
    titleSmall: base.titleSmall!.copyWith(fontSize: 16, height: 24 / 16, fontWeight: FontWeight.w600),
    bodyLarge: base.bodyLarge!.copyWith(fontSize: 16, height: 24 / 16),
    bodyMedium: base.bodyMedium!.copyWith(fontSize: 14, height: 20 / 14),
    bodySmall: base.bodySmall!.copyWith(fontSize: 12, height: 16 / 12, color: c.inkMuted),
    labelLarge: base.labelLarge!.copyWith(fontSize: 13, height: 16 / 13, fontWeight: FontWeight.w600, letterSpacing: 0.5),
  );

  final forma = RoundedRectangleBorder(borderRadius: BorderRadius.circular(12));
  final estiloBoton = GoogleFonts.ibmPlexSans(fontSize: 15, fontWeight: FontWeight.w600);

  return ThemeData(
    useMaterial3: true,
    brightness: brillo,
    colorScheme: esquema,
    scaffoldBackgroundColor: c.bg,
    textTheme: texto,
    extensions: [c],
    appBarTheme: AppBarTheme(
      backgroundColor: c.bg,
      foregroundColor: c.ink,
      elevation: 0,
      scrolledUnderElevation: 0,
      centerTitle: false,
      titleTextStyle: serif.copyWith(fontSize: 22),
    ),
    cardTheme: CardThemeData(
      color: c.surface,
      elevation: 0,
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20), side: BorderSide(color: c.border)),
    ),
    dividerTheme: DividerThemeData(color: c.border, space: 1, thickness: 1),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        minimumSize: const Size.fromHeight(48),
        shape: forma,
        textStyle: estiloBoton,
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        minimumSize: const Size.fromHeight(48),
        shape: forma,
        foregroundColor: c.ink,
        side: BorderSide(color: c.borderStrong),
        textStyle: estiloBoton,
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(
        minimumSize: const Size(48, 48),
        foregroundColor: c.accent,
        textStyle: estiloBoton,
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: c.surfaceRaised,
      labelStyle: TextStyle(color: c.inkMuted),
      helperStyle: TextStyle(color: c.inkMuted),
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: c.borderStrong)),
      enabledBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: c.borderStrong)),
      focusedBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: c.accent, width: 2)),
      errorBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: c.danger)),
      focusedErrorBorder: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide(color: c.danger, width: 2)),
    ),
    floatingActionButtonTheme: FloatingActionButtonThemeData(
      backgroundColor: c.accent,
      foregroundColor: c.onAccent,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
    ),
    snackBarTheme: SnackBarThemeData(
      behavior: SnackBarBehavior.floating,
      backgroundColor: c.surfaceRaised,
      contentTextStyle: TextStyle(color: c.ink),
    ),
    bottomSheetTheme: BottomSheetThemeData(
      backgroundColor: c.surface,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    ),
  );
}

/// Estilo de números de orden y códigos (IBM Plex Mono).
TextStyle estiloCodigo(BuildContext context, {bool grande = false, Color? color}) {
  final c = context.marca;
  return GoogleFonts.ibmPlexMono(
    fontSize: grande ? 22 : 14,
    height: grande ? 28 / 22 : 20 / 14,
    fontWeight: FontWeight.w500,
    letterSpacing: grande ? 1.8 : 0,
    color: color ?? (grande ? c.ink : c.inkMuted),
  );
}

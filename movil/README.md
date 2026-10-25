# MORANSOFT móvil (cliente)

Aplicativo Flutter para que el **cliente** vea cómo va la reparación de su equipo. El técnico registra los avances desde la versión web.

## Cómo entra el cliente

1. Al dejar el equipo recibe un **comprobante de ingreso** con un **QR** y un **código corto** (K7M2Q-9XA4B).
2. En la app toca **Escanear QR del comprobante** (o **Escribir el código**). Sin cuenta ya ve el estado y el avance.
3. Desde ahí toca **Crear mi cuenta**: el código ya va cargado, solo escribe correo y contraseña. Después entra con correo y contraseña y ve todas sus reparaciones.
4. Si escanea el QR con la cámara del teléfono y no tiene la app, se abre una página web con el mismo estado (`/s/{codigo}`).

API usada: `/api/seguimiento/{codigo}` (pública) y `/api/cliente/registro`, `/login`, `/logout`, `/me`, `/ordenes`, `/ordenes/{id}`.

## Diseño

Colores, tipografías y componentes salen del sistema de diseño de MORANSOFT (tema oscuro de marca y tema claro; Source Serif 4 para titulares, IBM Plex Sans para el texto, IBM Plex Mono para códigos). Las fuentes se descargan de Google Fonts la primera vez, por eso la app necesita internet.

## Primera vez

```
cd movil
flutter create . --org ec.moransoft --project-name moransoft_movil --platforms android
del test\widget_test.dart
flutter pub get
```

Mientras se trabaja en local con HTTP, en `android/app/src/main/AndroidManifest.xml` agregar `android:usesCleartextTraffic="true"` dentro de `<application ...>`. Quitarlo en producción (usar HTTPS).

Para compilar la versión de publicación (`flutter build apk --release`), agregar también dentro de `<manifest>`, antes de `<application>`: `<uses-permission android:name="android.permission.INTERNET"/>`.

## Ejecutar

Servidor: `php artisan serve --host=0.0.0.0` (o Laragon).

- Emulador Android: `flutter run` (usa `http://10.0.2.2:8000`). La cámara del emulador es virtual; para probar sin QR use **Escribir el código**.
- Teléfono físico: `flutter run --dart-define=API_URL=http://IP-DEL-PC:8000` (mismo Wi-Fi).

## Pruebas

```
flutter test
flutter analyze
```

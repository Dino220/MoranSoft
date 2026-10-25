# MORANSOFT móvil (cliente)

Aplicativo Flutter para que el **cliente** vea cómo va la reparación de su equipo.

- La primera vez crea su cuenta con su correo, una contraseña y el **código de seguimiento** de cualquiera de sus órdenes
  (así se comprueba que es el dueño). Después entra solo con correo y contraseña y ve todas sus reparaciones.
- El técnico registra los avances desde la versión web en el computador.
- API usada: `/api/cliente/registro`, `/login`, `/logout`, `/me`, `/ordenes`, `/ordenes/{id}`.

## Primera vez

```
cd movil
flutter create . --org ec.moransoft --project-name moransoft_movil --platforms android
del test\widget_test.dart
flutter pub get
```

Mientras se trabaja en local con HTTP, en `android/app/src/main/AndroidManifest.xml` agregar
`android:usesCleartextTraffic="true"` dentro de `<application ...>`. Quitarlo en producción (usar HTTPS).

## Ejecutar

Servidor: `php artisan serve --host=0.0.0.0` (o Laragon).

- Emulador Android: `flutter run` (usa `http://10.0.2.2:8000`).
- Teléfono físico: `flutter run --dart-define=API_URL=http://IP-DEL-PC:8000` (mismo Wi-Fi).

## Pruebas

```
flutter test
flutter analyze
```

# Notificaciones push con Firebase (FCM)

La app ya muestra los avisos dentro de la aplicación (campana con contador, consulta cada 60 s mientras está abierta).
Las notificaciones push (las que llegan con la app cerrada) requieren una cuenta de Firebase. El servidor ya está
preparado: si no se configura nada, simplemente no envía push y todo lo demás sigue funcionando.

## 1. Crear el proyecto en Firebase

1. Entrar a https://console.firebase.google.com con una cuenta de Google y crear un proyecto (p. ej. `moransoft`).
2. Agregar una app **Android** con el identificador del paquete de `movil/android/app/build.gradle` (`applicationId`).
3. Descargar `google-services.json` y colocarlo en `movil/android/app/`.
4. En *Configuración del proyecto → Cuentas de servicio → Generar nueva clave privada* se descarga un JSON.
   Ese archivo es secreto: no se sube al repositorio.

## 2. Configurar el servidor

En el `.env` del servidor:

```
FCM_PROJECT_ID=moransoft            # el ID del proyecto de Firebase
FCM_CREDENTIALS=C:\ruta\segura\cuenta-de-servicio.json
```

Luego `php artisan config:clear`. El servidor usa la API HTTP v1 de FCM y envía un push cada vez que crea un aviso
para un cliente o un empleado que tenga dispositivos registrados.

## 3. Activar en la app Flutter

Se deja desactivado a propósito para que la versión de demostración compile sin Firebase.

```
cd movil
flutter pub add firebase_core firebase_messaging
```

En `android/build.gradle` y `android/app/build.gradle` agregar el plugin `com.google.gms.google-services`
(las instrucciones exactas las muestra la consola de Firebase al registrar la app).

En `main.dart`, antes de `runApp`:

```dart
await Firebase.initializeApp();
await FirebaseMessaging.instance.requestPermission();
```

Y cuando la sesión quede activa, registrar el token en el servidor:

```dart
final token = await FirebaseMessaging.instance.getToken();
if (token != null) {
  await api.post('/cliente/dispositivos', {'token': token, 'plataforma': 'android'});
}
FirebaseMessaging.instance.onTokenRefresh.listen((t) =>
    api.post('/cliente/dispositivos', {'token': t, 'plataforma': 'android'}));
```

Al cerrar sesión, llamar `POST /cliente/dispositivos/baja` con el mismo token para dejar de recibir avisos de esa cuenta.

## 4. Probar

1. Con la app instalada e iniciada la sesión, cambiar el estado de una orden desde el panel web.
2. El teléfono debe recibir la notificación y la campana mostrar el contador.
3. Si no llega: revisar `storage/logs/laravel.log` (el servidor registra los errores de FCM) y que
   `FCM_PROJECT_ID`/`FCM_CREDENTIALS` estén bien.

El personal usa las mismas rutas sin el prefijo `/cliente` (`/api/dispositivos`, `/api/notificaciones`).

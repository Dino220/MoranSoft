/// Dirección del servidor. Se cambia al compilar:
///   flutter run --dart-define=API_URL=http://192.168.1.10:8000
/// En el emulador de Android, 10.0.2.2 apunta al computador donde corre Laragon / artisan serve.
const String apiUrl = String.fromEnvironment('API_URL', defaultValue: 'http://10.0.2.2:8000');

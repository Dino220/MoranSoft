<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Respaldos de la base de datos
    |--------------------------------------------------------------------------
    */
    'respaldos' => [
        // Carpeta donde se guardan los archivos .sql
        'ruta' => env('RESPALDO_RUTA', storage_path('app/respaldos')),
        // Ruta al ejecutable mysqldump (en Laragon suele estar dentro de bin\mysql)
        'mysqldump' => env('RESPALDO_MYSQLDUMP', 'mysqldump'),
        // Días que se conservan los respaldos antes de depurarlos
        'retencion_dias' => (int) env('RESPALDO_RETENCION_DIAS', 30),
        // Hora diaria del respaldo automático
        'hora' => env('RESPALDO_HORA', '02:00'),
    ],

];

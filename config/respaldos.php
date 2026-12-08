<?php

/*
 * COPIAS DE SEGURIDAD DE LA BASE DE DATOS (MySQL)
 *
 * Todo se ajusta desde el .env. Lo más importante:
 *  - RESPALDO_RUTA: carpeta donde se guardan las copias. 
 *  - RESPALDO_MYSQLDUMP: ruta de mysqldump.exe si no está en el PATH de Windows.
 */
return [
    // Carpeta de las copias (por defecto, dentro de storage; no es accesible desde la web)
    'ruta' => env('RESPALDO_RUTA') ?: storage_path('app/respaldos'),

    // Segunda carpeta opcional: cada copia nueva se copia también aquí (USB, carpeta de red, OneDrive...)
    'copia_extra' => env('RESPALDO_COPIA_EXTRA') ?: null,

    // Ejecutable de mysqldump
    'mysqldump' => env('RESPALDO_MYSQLDUMP') ?: 'mysqldump',

    // Cuántas copias correctas se conservan; las más viejas se borran solas
    'conservar' => (int) (env('RESPALDO_CONSERVAR') ?: 30),

    // Segundos máximos que puede tardar una copia
    'timeout' => 600,
];
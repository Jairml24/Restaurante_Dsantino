<?php

/*
 * CATÁLOGO DE PERMISOS
 *
 * Cada módulo declara sus permisos aquí. Los nombres quedan como "modulo.accion"
 * (por ejemplo "usuarios.ver"). Después de agregar un módulo o una acción nueva,
 * ejecuta:  php artisan db:seed --class=RolesPermisosSeeder
 *
 * La pantalla de Roles lee este archivo para mostrar las casillas agrupadas.
 */
return [
    'usuarios' => [
        'etiqueta' => 'Usuarios',
        'permisos' => [
            'ver' => 'Ver listado',
            'crear' => 'Crear',
            'editar' => 'Editar',
            'estado' => 'Activar / desactivar',
            'eliminar' => 'Eliminar',
        ],
    ],

    'roles' => [
        'etiqueta' => 'Roles',
        'permisos' => [
            'ver' => 'Ver listado',
            'crear' => 'Crear',
            'editar' => 'Editar',
            'eliminar' => 'Eliminar',
        ],
    ],
];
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

    'salas' => [
        'etiqueta' => 'Salas',
        'permisos' => [
            'ver' => 'Ver listado',
            'crear' => 'Crear',
            'editar' => 'Editar',
            'estado' => 'Activar / desactivar',
            'eliminar' => 'Eliminar',
        ],
    ],

    'mesas' => [
        'etiqueta' => 'Mesas',
        'permisos' => [
            'ver' => 'Ver listado',
            'crear' => 'Crear',
            'editar' => 'Editar',
            'estado' => 'Activar / desactivar',
            'eliminar' => 'Eliminar',
        ],
    ],

    'categorias' => [
        'etiqueta' => 'Categorías',
        'permisos' => [
            'ver' => 'Ver listado',
            'crear' => 'Crear',
            'editar' => 'Editar',
            'estado' => 'Activar / desactivar',
            'eliminar' => 'Eliminar',
        ],
    ],

    'medios_pago' => [
        'etiqueta' => 'Medios de pago',
        'permisos' => [
            'ver' => 'Ver listado',
            'crear' => 'Crear',
            'editar' => 'Editar',
            'estado' => 'Activar / desactivar',
            'eliminar' => 'Eliminar',
        ],
    ],

    'productos' => [
        'etiqueta' => 'Productos',
        'permisos' => [
            'ver' => 'Ver listado',
            'crear' => 'Crear',
            'editar' => 'Editar',
            'disponibilidad' => 'Marcar agotado / disponible',
            'estado' => 'Activar / desactivar',
            'eliminar' => 'Eliminar',
        ],
    ],

    'caja' => [
        'etiqueta' => 'Caja',
        'permisos' => [
            'ver' => 'Ver turno actual',
            'abrir' => 'Abrir turno',
            'movimientos' => 'Registrar ingresos y egresos',
            'cerrar' => 'Cerrar turno',
            'historial' => 'Ver historial de turnos (todos los cajeros)',
            'ajustar' => 'Ajustar turnos cerrados',
        ],
    ],

    'salon' => [
        'etiqueta' => 'Salón',
        'permisos' => [
            'ver' => 'Ver mapa de mesas y cuentas',
            'abrir' => 'Abrir cuentas',
            'anular' => 'Anular cuentas vacías',
            'pedido' => 'Tomar pedidos (agregar productos y enviar a cocina)',
            'cobrar' => 'Cobrar cuentas',
        ],
    ],

    'comprobantes' => [
        'etiqueta' => 'Tickets emitidos',
        'permisos' => [
            'ver' => 'Ver tickets emitidos',
            'anular' => 'Anular tickets (mientras la caja siga abierta)',
        ],
    ],
        'sunat' => [
        'etiqueta' => 'SUNAT (boletas y facturas)',
        'permisos' => [
            'ver' => 'Ver boletas y facturas por declarar',
            'marcar' => 'Marcar como declarado en SUNAT (y desmarcar)',
        ],
    ],
        
    'delivery' => [
        'etiqueta' => 'Delivery',
        'permisos' => [
            'ver' => 'Ver pedidos de delivery',
            'crear' => 'Crear y cerrar pedidos de delivery',
            'despachar' => 'Cambiar el estado del pedido (enviado / entregado)',
            'anular' => 'Anular pedidos de delivery (también los ya enviados a cocina o cobrados)',
        ],
    ],

    'promociones' => [
        'etiqueta' => 'Promociones',
        'permisos' => [
            'ver' => 'Ver listado',
            'crear' => 'Crear',
            'editar' => 'Editar',
            'estado' => 'Activar / desactivar',
            'eliminar' => 'Eliminar',
        ],
    ],

    'reservas' => [
        'etiqueta' => 'Reservas',
        'permisos' => [
            'ver' => 'Ver calendario',
            'crear' => 'Crear',
            'editar' => 'Editar',
            'estado' => 'Marcar llegada / no asistió / cancelar',
        ],
    ],
    
    'reportes' => [
        'etiqueta' => 'Reportes',
        'permisos' => [
            'ver' => 'Ver reportes y estadísticas',
        ],
    ],

    'respaldos' => [
        'etiqueta' => 'Copias de seguridad',
        'permisos' => [
            'ver' => 'Ver copias de seguridad',
            'crear' => 'Crear copia ahora',
            'descargar' => 'Descargar copias',
            'eliminar' => 'Eliminar copias',
        ],
    ],
];
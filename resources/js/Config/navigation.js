import {
    LayoutDashboard,
    ShieldCheck,
    Store,
    Wallet,
    UtensilsCrossed,
    Truck,CalendarDays,ChartColumn
} from "lucide-vue-next";

// Un link normal:      { label, route, icon, permiso? }
// Un grupo con submenú: { label, icon, children: [{ label, route, permiso? }, ...] }
// `permiso` es opcional: si se indica, el ítem solo se muestra a quien tenga ese permiso.
// Un grupo sin hijos visibles se oculta solo.
export const navigation = [
    { label: "Inicio", route: "inicio", icon: LayoutDashboard },
    {
        label: "Maestros",
        icon: Store,
        children: [
            { label: "Salas", route: "salas.index", permiso: "salas.ver" },
            { label: "Mesas", route: "mesas.index", permiso: "mesas.ver" },
            {
                label: "Categorías",
                route: "categorias.index",
                permiso: "categorias.ver",
            },
            {
                label: "Medios de pago",
                route: "medios-pago.index",
                permiso: "medios_pago.ver",
            },
            {
                label: "Productos",
                route: "productos.index",
                permiso: "productos.ver",
            },
            {
                label: "Promociones",
                route: "promociones.index",
                permiso: "promociones.ver",
            },
        ],
    },

    {
        label: "Salón",
        icon: UtensilsCrossed,
        children: [
            {
                label: "Mapa de mesas",
                route: "salon.index",
                permiso: "salon.ver",
            },
        ],
    },
    {
        label: "Delivery",
        route: "delivery.index",
        icon: Truck,
        permiso: "delivery.ver",
    },
    {
        label: "Reservas",
        route: "reservas.index",
        icon: CalendarDays,
        permiso: "reservas.ver",
    },
    {
        label: "Caja",
        icon: Wallet,
        children: [
            { label: "Turno actual", route: "caja.turno", permiso: "caja.ver" },
            {
                label: "Historial de turnos",
                route: "caja.historial",
                permiso: "caja.historial",
            },
            {
                label: "Tickets emitidos",
                route: "comprobantes.index",
                permiso: "comprobantes.ver",
            },
            {
                label: "SUNAT",
                route: "sunat.index",
                permiso: "sunat.ver",
            },
        ],
    },

    {
        label: "Reportes",
        route: "reportes.index",
        icon: ChartColumn,
        permiso: "reportes.ver",
    },

    {
        label: "Seguridad",
        icon: ShieldCheck,
        children: [
            {
                label: "Usuarios",
                route: "usuarios.index",
                permiso: "usuarios.ver",
            },
            { label: "Roles", route: "roles.index", permiso: "roles.ver" },
            {
                label: "Copias de seguridad",
                route: "respaldos.index",
                permiso: "respaldos.ver",
            },
        ],
    },
];

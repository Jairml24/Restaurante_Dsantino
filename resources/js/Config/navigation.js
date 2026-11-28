import { LayoutDashboard, ShieldCheck } from "lucide-vue-next";

// Un link normal:      { label, route, icon, permiso? }
// Un grupo con submenú: { label, icon, children: [{ label, route, permiso? }, ...] }
// `permiso` es opcional: si se indica, el ítem solo se muestra a quien tenga ese permiso.
// Un grupo sin hijos visibles se oculta solo.
export const navigation = [
    { label: "Inicio", route: "inicio", icon: LayoutDashboard },
    {
        label: "Seguridad",
        icon: ShieldCheck,
        children: [
            { label: "Usuarios", route: "usuarios.index", permiso: "usuarios.ver" },
            { label: "Roles", route: "roles.index", permiso: "roles.ver" },
        ],
    },
];

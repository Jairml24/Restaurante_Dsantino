<script setup>
    import { router } from "@inertiajs/vue3";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VTable from "@/Components/VTable.vue";

    defineProps({
        turnos: { type: Array, required: true },
    });

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;
    const vacio = '<span class="text-gray-400">—</span>';

    const estado = (abierto) =>
        abierto
            ? '<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Abierto</span>'
            : '<span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Cerrado</span>';

    // Cuadra = verde, falta = rojo, sobra = ámbar
    function celdaDiferencia(p) {
        if (p.value === null || p.value === undefined) return vacio;
        const n = Number(p.value);
        if (n === 0) return '<span class="font-semibold text-emerald-600">Cuadra</span>';
        return n < 0
            ? `<span class="font-semibold text-red-600">Falta ${soles(Math.abs(n))}</span>`
            : `<span class="font-semibold text-amber-600">Sobra ${soles(n)}</span>`;
    }

    const dinero = (campo, ancho = 130) => ({
        field: campo,
        width: ancho,
        valueFormatter: (p) => (p.value === null || p.value === undefined ? "—" : soles(p.value)),
    });

    const columnas = [
        { field: "cajero", headerName: "Cajero", flex: 1 },
        { field: "abierto_at", headerName: "Abierto", width: 160 },
        { field: "cerrado_at", headerName: "Cerrado", width: 160, valueFormatter: (p) => p.value ?? "—" },
        { field: "abierto", headerName: "Estado", width: 120, cellRenderer: (p) => estado(p.value) },
        { ...dinero("apertura"), headerName: "Apertura" },
        { ...dinero("vendido"), headerName: "Vendido" },
        { ...dinero("esperado", 140), headerName: "Esperado" },
        { ...dinero("contado"), headerName: "Contado" },
        { field: "diferencia", headerName: "Diferencia", width: 150, cellRenderer: celdaDiferencia },
    ];

    const acciones = [{ key: "ver", label: "Ver detalle", icono: "ver", color: "primary", visible: () => true }];

    function alAccion(key, fila) {
        if (key === "ver") router.visit(route("caja.detalle", fila.id));
    }
</script>

<template>
    <AppLayout title="Historial de turnos">
        <VTable
            :datos="turnos"
            :columnas="columnas"
            :acciones="acciones"
            busqueda
            archivo="turnos-caja.csv"
            @accion="alAccion"
        />
    </AppLayout>
</template>
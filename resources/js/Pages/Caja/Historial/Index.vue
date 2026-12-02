<script setup>
    import { ref, watch } from "vue";
    import { router } from "@inertiajs/vue3";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VTable from "@/Components/VTable.vue";
    import VInput from "@/Components/VInput.vue";

    const props = defineProps({
        turnos: { type: Array, required: true },
        filtros: { type: Object, required: true },
    });

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;
    const vacio = '<span class="text-gray-400">—</span>';

    // ---------- Filtro por rango de fechas ----------
    const desde = ref(props.filtros.desde);
    const hasta = ref(props.filtros.hasta);

    const aISO = (d) =>
        `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;

    const atajos = [
        { etiqueta: "Hoy", rango: () => [new Date(), new Date()] },
        {
            etiqueta: "Ayer",
            rango: () => {
                const d = new Date();
                d.setDate(d.getDate() - 1);
                return [d, d];
            },
        },
        {
            etiqueta: "Últimos 7 días",
            rango: () => {
                const d = new Date();
                d.setDate(d.getDate() - 6);
                return [d, new Date()];
            },
        },
        {
            etiqueta: "Este mes",
            rango: () => {
                const h = new Date();
                return [new Date(h.getFullYear(), h.getMonth(), 1), h];
            },
        },
    ];

    function aplicarAtajo(a) {
        const [d, h] = a.rango();
        desde.value = aISO(d);
        hasta.value = aISO(h);
    }

    const esAtajoActivo = (a) => {
        const [d, h] = a.rango();
        return desde.value === aISO(d) && hasta.value === aISO(h);
    };

    watch([desde, hasta], ([d, h]) => {
        if (!d || !h) return;
        if (d === props.filtros.desde && h === props.filtros.hasta) return;

        router.get(
            route("caja.historial"),
            { desde: d, hasta: h },
            { preserveState: true, preserveScroll: true, replace: true, only: ["turnos", "filtros"] }
        );
    });

    // ---------- Tabla ----------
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
        {
            field: "id",
            headerName: "Caja",
            width: 120,
            valueFormatter: (p) => `Caja N° ${p.value}`,
            cellRenderer: (p) => `<span class="font-semibold text-gray-900">Caja N° ${p.value}</span>`,
        },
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
        <div class="mb-3 flex flex-wrap items-end gap-3">
            <div class="flex items-end gap-2">
                <VInput label="Desde" name="desde" type="date" v-model="desde" :max="hasta" />
                <VInput label="Hasta" name="hasta" type="date" v-model="hasta" :min="desde" />
            </div>

            <div class="flex flex-wrap gap-1.5 pb-0.5">
                <button
                    v-for="a in atajos"
                    :key="a.etiqueta"
                    type="button"
                    class="rounded-lg border px-3 py-2 text-xs font-semibold transition"
                    :class="
                        esAtajoActivo(a)
                            ? 'border-primary-600 bg-primary-50 text-primary-700'
                            : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                    "
                    @click="aplicarAtajo(a)"
                >
                    {{ a.etiqueta }}
                </button>
            </div>

            <p class="pb-2 text-xs text-gray-500">{{ turnos.length }} turno(s)</p>
        </div>

        <VTable
            :datos="turnos"
            :columnas="columnas"
            :acciones="acciones"
            filtros
            archivo="turnos-caja.csv"
            altura="calc(100vh - 230px)"
            @accion="alAccion"
        />
    </AppLayout>
</template>
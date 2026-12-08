<script setup>
    import { computed, ref } from "vue";
    import { useForm } from "@inertiajs/vue3";
    import { CheckCircle2, DatabaseBackup, Download, Info } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";
    import VTable from "@/Components/VTable.vue";
    import VConfirm from "@/Components/VConfirm.vue";
    import { usePermisos } from "@/composables/usePermisos";

    const props = defineProps({
        respaldos: { type: Array, required: true },
        ultimo_ok: { type: String, default: null },
        carpeta: { type: String, default: "" },
        copia_extra: { type: String, default: null },
        conservar: { type: Number, default: 30 },
    });

    const { can } = usePermisos();

    // ---------- Aviso de estado ----------
    const MS_HORA = 3600 * 1000;

    const horasDesdeUltimo = computed(() =>
        props.ultimo_ok ? (Date.now() - new Date(props.ultimo_ok).getTime()) / MS_HORA : null,
    );

    // Más de 48 horas sin una copia correcta = hay que avisar
    const alDia = computed(() => horasDesdeUltimo.value !== null && horasDesdeUltimo.value <= 48);

    function formatearFecha(iso) {
        return new Date(iso).toLocaleString("es-PE", { dateStyle: "short", timeStyle: "short" });
    }

    function hace(horas) {
        if (horas < 1) return "hace menos de una hora";
        if (horas < 24) return `hace ${Math.floor(horas)} h`;
        const dias = Math.floor(horas / 24);
        return `hace ${dias} ${dias === 1 ? "día" : "días"}`;
    }

    function formatearTamano(bytes) {
        if (!bytes) return "—";
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    }

    // ---------- Tabla ----------
    const insignia = (texto, clases) =>
        `<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ${clases}">${texto}</span>`;

    const columnas = [
        { field: "fecha", headerName: "Fecha", width: 170, valueFormatter: (p) => formatearFecha(p.value) },
        { field: "archivo", headerName: "Archivo", flex: 3, valueFormatter: (p) => p.value ?? "—" },
        { field: "tamano", headerName: "Tamaño", width: 120, valueFormatter: (p) => formatearTamano(p.value) },
        {
            field: "origen",
            headerName: "Origen",
            width: 130,
            cellRenderer: (p) =>
                p.value === "programado"
                    ? insignia("Programada", "bg-sky-100 text-sky-700")
                    : insignia("Manual", "bg-slate-200 text-slate-600"),
        },
        { field: "usuario", headerName: "Creada por", flex: 1, valueFormatter: (p) => p.value ?? "Automática" },
        {
            field: "estado",
            headerName: "Estado",
            width: 150,
            cellRenderer: (p) => {
                if (p.value === "error") return insignia("Con error", "bg-red-100 text-red-700");
                if (!p.data.existe) return insignia("Archivo borrado", "bg-amber-100 text-amber-700");
                return insignia("Correcta", "bg-emerald-100 text-emerald-700");
            },
        },
        { field: "mensaje", headerName: "Detalle", flex: 3, valueFormatter: (p) => p.value ?? "" },
    ];

    const acciones = [
        {
            key: "descargar",
            label: "Descargar",
            icono: Download,
            color: "info",
            visible: (fila) => can("respaldos.descargar") && fila.estado === "ok" && fila.existe,
        },
        { key: "eliminar", label: "Eliminar", icono: "eliminar", color: "danger", visible: () => can("respaldos.eliminar") },
    ];

    function alAccion(key, fila) {
        if (key === "descargar") window.location.href = route("respaldos.descargar", fila.id);
        if (key === "eliminar") pedirEliminar(fila);
    }

    // ---------- Crear copia ahora ----------
    const crear = useForm({});

    function crearCopia() {
        crear.post(route("respaldos.store"), { preserveScroll: true });
    }

    // ---------- Confirmar eliminar ----------
    const mostrarEliminar = ref(false);
    const aEliminar = ref(null);
    const eliminacion = useForm({});

    function pedirEliminar(fila) {
        aEliminar.value = fila;
        mostrarEliminar.value = true;
    }

    function confirmarEliminar() {
        eliminacion.delete(route("respaldos.destroy", aEliminar.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarEliminar.value = false),
        });
    }
</script>

<template>
    <AppLayout title="Copias de seguridad">
        <div class="space-y-4">
            <!-- Estado de las copias -->
            <div
                v-if="alDia"
                class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800"
            >
                <CheckCircle2 :size="20" class="mt-0.5 shrink-0" />
                <div>
                    <p class="font-semibold">Las copias están al día</p>
                    <p>Última copia correcta: {{ formatearFecha(ultimo_ok) }} ({{ hace(horasDesdeUltimo) }}).</p>
                </div>
            </div>
            <div
                v-else
                class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"
            >
                <Info :size="20" class="mt-0.5 shrink-0" />
                <div>
                    <p class="font-semibold">Falta una copia reciente</p>
                    <p v-if="ultimo_ok">
                        La última copia correcta fue el {{ formatearFecha(ultimo_ok) }} ({{ hace(horasDesdeUltimo) }}).
                        Crea una ahora y revisa que la copia programada esté funcionando.
                    </p>
                    <p v-else>Todavía no hay ninguna copia correcta. Crea la primera ahora.</p>
                </div>
            </div>

            <!-- Datos de configuración -->
            <div class="rounded-xl border border-gray-200 bg-white p-4 text-sm text-gray-600">
                <p>
                    <span class="font-semibold text-gray-800">Carpeta de las copias:</span>
                    {{ carpeta }}
                </p>
                <p v-if="copia_extra">
                    <span class="font-semibold text-gray-800">Segunda copia en:</span>
                    {{ copia_extra }}
                </p>
                <p>
                    <span class="font-semibold text-gray-800">Se conservan:</span>
                    las últimas {{ conservar }} copias correctas; las más antiguas se borran solas.
                </p>
            </div>

            <VTable :datos="respaldos" :columnas="columnas" :acciones="acciones" @accion="alAccion">
                <template #superior>
                    <VButton
                        v-if="can('respaldos.crear')"
                        variant="success"
                        :disabled="crear.processing"
                        class="inline-flex items-center gap-2"
                        @click="crearCopia"
                    >
                        <DatabaseBackup :size="16" :stroke-width="2.5" />
                        {{ crear.processing ? "Creando copia…" : "Crear copia ahora" }}
                    </VButton>
                </template>
            </VTable>
        </div>

        <!-- Confirmar eliminar -->
        <VConfirm
            v-model="mostrarEliminar"
            title="Eliminar copia"
            confirm-text="Eliminar"
            :loading="eliminacion.processing"
            @confirm="confirmarEliminar"
        >
            <template v-if="aEliminar?.archivo">
                Se borrará el archivo
                <span class="font-semibold text-slate-900">{{ aEliminar.archivo }}</span>
                del servidor. Esta acción no se puede deshacer.
            </template>
            <template v-else>Se quitará este registro de intento fallido de la lista.</template>
        </VConfirm>
    </AppLayout>
</template>
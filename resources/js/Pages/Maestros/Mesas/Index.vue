<script setup>
    import { ref, computed } from "vue";
    import { useForm } from "@inertiajs/vue3";
    import { Plus } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";
    import VInput from "@/Components/VInput.vue";
    import VSelect from "@/Components/VSelect.vue";
    import VForm from "@/Components/VForm.vue";
    import VModal from "@/Components/VModal.vue";
    import VTable from "@/Components/VTable.vue";
    import VConfirm from "@/Components/VConfirm.vue";
    import { usePermisos } from "@/composables/usePermisos";

    const props = defineProps({
        mesas: { type: Array, required: true },
        salas: { type: Array, default: () => [] },
    });

    const { can } = usePermisos();

    const hayActivas = computed(() => props.salas.some((s) => s.activo));

    // ---------- Tabla ----------
    const insignia = (activo) =>
        activo
            ? '<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Activa</span>'
            : '<span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Inactiva</span>';

    const columnas = [
        { field: "nombre", headerName: "Mesa", flex: 1 },
        { field: "sala", headerName: "Sala", flex: 2 },
        { field: "capacidad", headerName: "Capacidad", width: 130 },
        { field: "orden", headerName: "Orden", width: 110 },
        { field: "activo", headerName: "Estado", width: 130, cellRenderer: (p) => insignia(p.value) },
    ];

    const acciones = [
        {
            key: "editar",
            label: "Editar",
            icono: "editar",
            color: "primary",
            visible: () => can("mesas.editar"),
        },
        {
            key: "estado",
            label: (fila) => (fila.activo ? "Desactivar" : "Activar"),
            icono: "estado",
            color: (fila) => (fila.activo ? "warning" : "success"),
            visible: () => can("mesas.estado"),
        },
        {
            key: "eliminar",
            label: "Eliminar",
            icono: "eliminar",
            color: "danger",
            visible: () => can("mesas.eliminar"),
        },
    ];

    function alAccion(key, fila) {
        if (key === "editar") abrirEditar(fila);
        if (key === "estado") pedirConfirmacion(fila);
        if (key === "eliminar") pedirEliminar(fila);
    }

    // ---------- Formulario (crear / editar) ----------
    const form = useForm({
        sala_id: "",
        nombre: "",
        capacidad: "4",
        orden: "",
    });

    const mostrarForm = ref(false);
    const editando = ref(null); // id de la mesa que se edita; null = mesa nueva
    const formKey = ref(0);     // al cambiar se limpia la validación del formulario

    // Solo salas activas; al editar se conserva la sala actual aunque esté inactiva
    const opcionesSala = computed(() =>
        props.salas
            .filter((s) => s.activo || String(s.id) === form.sala_id)
            .map((s) => ({
                value: String(s.id),
                label: s.activo ? s.nombre : `${s.nombre} (inactiva)`,
            }))
    );

    function prepararForm(datos) {
        form.defaults(datos);
        form.reset();
        form.clearErrors();
        formKey.value++;
        mostrarForm.value = true;
    }

    function abrirNuevo() {
        editando.value = null;
        prepararForm({ sala_id: "", nombre: "", capacidad: "4", orden: "" });
    }

    function abrirEditar(m) {
        editando.value = m.id;
        prepararForm({
            sala_id: String(m.sala_id),
            nombre: m.nombre,
            capacidad: String(m.capacidad),
            orden: String(m.orden ?? ""),
        });
    }

    function guardar() {
        const opciones = {
            preserveScroll: true,
            onSuccess: () => (mostrarForm.value = false),
        };

        if (editando.value) {
            form.put(route("mesas.update", editando.value), opciones);
        } else {
            form.post(route("mesas.store"), opciones);
        }
    }

    // ---------- Confirmar activar / desactivar ----------
    const mostrarConfirmar = ref(false);
    const objetivo = ref(null);
    const cambioEstado = useForm({});

    function pedirConfirmacion(fila) {
        objetivo.value = fila;
        mostrarConfirmar.value = true;
    }

    function confirmarEstado() {
        cambioEstado.patch(route("mesas.estado", objetivo.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarConfirmar.value = false),
        });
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
        eliminacion.delete(route("mesas.destroy", aEliminar.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarEliminar.value = false),
        });
    }
</script>

<template>
    <AppLayout title="Mesas">
        <VTable
            :datos="mesas"
            :columnas="columnas"
            :acciones="acciones"
            filtros
            archivo="mesas.csv"
            @accion="alAccion"
        >
            <template #superior>
                <VButton
                    v-if="can('mesas.crear')"
                    variant="success"
                    :disabled="!hayActivas"
                    :title="hayActivas ? '' : 'Primero crea o activa una sala'"
                    @click="abrirNuevo"
                    class="inline-flex items-center gap-2"
                >
                    <Plus :size="16" :stroke-width="2.5" />
                    Nueva mesa
                </VButton>
            </template>
        </VTable>

        <!-- Crear / editar -->
        <VModal v-model="mostrarForm" size="sm" :title="editando ? 'Editar mesa' : 'Nueva mesa'">
            <VForm id="form-mesa" :key="formKey" @submit="guardar" class="space-y-4">
                <VSelect
                    label="Sala"
                    name="sala_id"
                    rules="required"
                    :options="opcionesSala"
                    v-model="form.sala_id"
                    :server-error="form.errors.sala_id"
                />
                <VInput
                    label="Nombre o número de mesa"
                    name="nombre"
                    rules="required"
                    v-model="form.nombre"
                    :server-error="form.errors.nombre"
                />
                <VInput
                    label="Capacidad (personas)"
                    name="capacidad"
                    type="number"
                    rules="required|numeric"
                    v-model="form.capacidad"
                    :server-error="form.errors.capacidad"
                />
                <VInput
                    label="Orden en la sala (vacío = al final)"
                    name="orden"
                    type="number"
                    rules="numeric"
                    v-model="form.orden"
                    :server-error="form.errors.orden"
                />
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarForm = false">Cancelar</VButton>
                <VButton variant="success" type="submit" form="form-mesa" :disabled="form.processing">
                    {{ editando ? "Guardar cambios" : "Crear mesa" }}
                </VButton>
            </template>
        </VModal>

        <!-- Confirmar activar / desactivar -->
        <VConfirm
            v-model="mostrarConfirmar"
            :title="objetivo?.activo ? 'Desactivar mesa' : 'Activar mesa'"
            :confirm-text="objetivo?.activo ? 'Desactivar' : 'Activar'"
            :variant="objetivo?.activo ? 'danger' : 'success'"
            :loading="cambioEstado.processing"
            @confirm="confirmarEstado"
        >
            <template v-if="objetivo?.activo">
                La mesa <span class="font-semibold text-slate-900">{{ objetivo?.nombre }}</span>
                ({{ objetivo?.sala }}) quedará inactiva. Podrás activarla de nuevo cuando quieras.
            </template>
            <template v-else>
                La mesa <span class="font-semibold text-slate-900">{{ objetivo?.nombre }}</span>
                ({{ objetivo?.sala }}) volverá a estar activa.
            </template>
        </VConfirm>

        <!-- Confirmar eliminar -->
        <VConfirm
            v-model="mostrarEliminar"
            title="Eliminar mesa"
            confirm-text="Eliminar"
            :loading="eliminacion.processing"
            @confirm="confirmarEliminar"
        >
            Se eliminará la mesa
            <span class="font-semibold text-slate-900">{{ aEliminar?.nombre }}</span>
            ({{ aEliminar?.sala }}). Esta acción no se puede deshacer. Si ya tiene registros
            relacionados, no se podrá eliminar y conviene desactivarla.
        </VConfirm>
    </AppLayout>
</template>
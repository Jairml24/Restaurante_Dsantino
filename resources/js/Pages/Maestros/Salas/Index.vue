<script setup>
    import { ref } from "vue";
    import { useForm } from "@inertiajs/vue3";
    import { Plus } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";
    import VInput from "@/Components/VInput.vue";
    import VForm from "@/Components/VForm.vue";
    import VModal from "@/Components/VModal.vue";
    import VTable from "@/Components/VTable.vue";
    import VConfirm from "@/Components/VConfirm.vue";
    import { usePermisos } from "@/composables/usePermisos";

    defineProps({
        salas: { type: Array, required: true },
    });

    const { can } = usePermisos();

    // ---------- Tabla ----------
    const insignia = (activo) =>
        activo
            ? '<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Activa</span>'
            : '<span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Inactiva</span>';

    const columnas = [
        { field: "nombre", headerName: "Sala", flex: 2 },
        { field: "orden", headerName: "Orden", width: 110 },
        { field: "mesas_count", headerName: "Mesas", width: 110 },
        { field: "activo", headerName: "Estado", width: 130, cellRenderer: (p) => insignia(p.value) },
    ];

    const acciones = [
        {
            key: "editar",
            label: "Editar",
            icono: "editar",
            color: "primary",
            visible: () => can("salas.editar"),
        },
        {
            key: "estado",
            label: (fila) => (fila.activo ? "Desactivar" : "Activar"),
            icono: "estado",
            color: (fila) => (fila.activo ? "warning" : "success"),
            visible: () => can("salas.estado"),
        },
        {
            key: "eliminar",
            label: "Eliminar",
            icono: "eliminar",
            color: "danger",
            visible: () => can("salas.eliminar"),
        },
    ];

    function alAccion(key, fila) {
        if (key === "editar") abrirEditar(fila);
        if (key === "estado") pedirConfirmacion(fila);
        if (key === "eliminar") pedirEliminar(fila);
    }

    // ---------- Formulario (crear / editar) ----------
    const form = useForm({
        nombre: "",
        orden: "",
    });

    const mostrarForm = ref(false);
    const editando = ref(null); // id de la sala que se edita; null = sala nueva
    const formKey = ref(0);     // al cambiar se limpia la validación del formulario

    function prepararForm(datos) {
        form.defaults(datos);
        form.reset();
        form.clearErrors();
        formKey.value++;
        mostrarForm.value = true;
    }

    function abrirNuevo() {
        editando.value = null;
        prepararForm({ nombre: "", orden: "" });
    }

    function abrirEditar(s) {
        editando.value = s.id;
        prepararForm({ nombre: s.nombre, orden: String(s.orden ?? "") });
    }

    function guardar() {
        const opciones = {
            preserveScroll: true,
            onSuccess: () => (mostrarForm.value = false),
        };

        if (editando.value) {
            form.put(route("salas.update", editando.value), opciones);
        } else {
            form.post(route("salas.store"), opciones);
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
        cambioEstado.patch(route("salas.estado", objetivo.value.id), {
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
        eliminacion.delete(route("salas.destroy", aEliminar.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarEliminar.value = false),
        });
    }
</script>

<template>
    <AppLayout title="Salas">
        <VTable
            :datos="salas"
            :columnas="columnas"
            :acciones="acciones"
            busqueda
            archivo="salas.csv"
            @accion="alAccion"
        >
            <template #superior>
                <VButton
                    v-if="can('salas.crear')"
                    variant="success"
                    @click="abrirNuevo"
                    class="inline-flex items-center gap-2"
                >
                    <Plus :size="16" :stroke-width="2.5" />
                    Nueva sala
                </VButton>
            </template>
        </VTable>

        <!-- Crear / editar -->
        <VModal v-model="mostrarForm" size="sm" :title="editando ? 'Editar sala' : 'Nueva sala'">
            <VForm id="form-sala" :key="formKey" @submit="guardar" class="space-y-4">
                <VInput
                    label="Nombre"
                    name="nombre"
                    rules="required"
                    v-model="form.nombre"
                    :server-error="form.errors.nombre"
                />
                <VInput
                    label="Orden en pantalla (vacío = al final)"
                    name="orden"
                    type="number"
                    rules="numeric"
                    v-model="form.orden"
                    :server-error="form.errors.orden"
                />
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarForm = false">Cancelar</VButton>
                <VButton variant="success" type="submit" form="form-sala" :disabled="form.processing">
                    {{ editando ? "Guardar cambios" : "Crear sala" }}
                </VButton>
            </template>
        </VModal>

        <!-- Confirmar activar / desactivar -->
        <VConfirm
            v-model="mostrarConfirmar"
            :title="objetivo?.activo ? 'Desactivar sala' : 'Activar sala'"
            :confirm-text="objetivo?.activo ? 'Desactivar' : 'Activar'"
            :variant="objetivo?.activo ? 'danger' : 'success'"
            :loading="cambioEstado.processing"
            @confirm="confirmarEstado"
        >
            <template v-if="objetivo?.activo">
                La sala <span class="font-semibold text-slate-900">{{ objetivo?.nombre }}</span> quedará inactiva.
                Podrás activarla de nuevo cuando quieras.
            </template>
            <template v-else>
                La sala <span class="font-semibold text-slate-900">{{ objetivo?.nombre }}</span> volverá a estar activa.
            </template>
        </VConfirm>

        <!-- Confirmar eliminar -->
        <VConfirm
            v-model="mostrarEliminar"
            title="Eliminar sala"
            confirm-text="Eliminar"
            :loading="eliminacion.processing"
            @confirm="confirmarEliminar"
        >
            Se eliminará la sala
            <span class="font-semibold text-slate-900">{{ aEliminar?.nombre }}</span>.
            Esta acción no se puede deshacer. Si ya tiene mesas u otros registros, no se podrá eliminar
            y conviene desactivarla.
        </VConfirm>
    </AppLayout>
</template>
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
        medios: { type: Array, required: true },
    });

    const { can } = usePermisos();

    // ---------- Tabla ----------
    const insignia = (activo) =>
        activo
            ? '<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Activo</span>'
            : '<span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Inactivo</span>';

    const columnas = [
        { field: "nombre", headerName: "Nombre", flex: 2 },
        { field: "activo", headerName: "Estado", width: 130, cellRenderer: (p) => insignia(p.value) },
    ];

        const acciones = [
        {
            key: "editar",
            label: "Editar",
            icono: "editar",
            color: "primary",
            visible: (fila) => !fila.es_efectivo && can("medios_pago.editar"),
        },
        {
            key: "estado",
            label: (fila) => (fila.activo ? "Desactivar" : "Activar"),
            icono: "estado",
            color: (fila) => (fila.activo ? "warning" : "success"),
            visible: (fila) => !fila.es_efectivo && can("medios_pago.estado"),
        },
        {
            key: "eliminar",
            label: "Eliminar",
            icono: "eliminar",
            color: "danger",
            visible: (fila) => !fila.es_efectivo && can("medios_pago.eliminar"),
        },
    ];

    function alAccion(key, fila) {
        if (key === "editar") abrirEditar(fila);
        if (key === "estado") pedirConfirmacion(fila);
        if (key === "eliminar") pedirEliminar(fila);
    }

    // ---------- Formulario (crear / editar) ----------
    const form = useForm({ nombre: "" });

    const mostrarForm = ref(false);
    const editando = ref(null); // id que se edita; null = nuevo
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
        prepararForm({ nombre: "" });
    }

    function abrirEditar(m) {
        editando.value = m.id;
        prepararForm({ nombre: m.nombre });
    }

    function guardar() {
        const opciones = {
            preserveScroll: true,
            onSuccess: () => (mostrarForm.value = false),
        };

        if (editando.value) {
            form.put(route("medios-pago.update", editando.value), opciones);
        } else {
            form.post(route("medios-pago.store"), opciones);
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
        cambioEstado.patch(route("medios-pago.estado", objetivo.value.id), {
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
        eliminacion.delete(route("medios-pago.destroy", aEliminar.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarEliminar.value = false),
        });
    }
</script>

<template>
    <AppLayout title="Medios de pago">
        <VTable
            :datos="medios"
            :columnas="columnas"
            :acciones="acciones"
            busqueda
            archivo="medios-pago.csv"
            @accion="alAccion"
        >
            <template #superior>
                <VButton
                    v-if="can('medios_pago.crear')"
                    variant="success"
                    @click="abrirNuevo"
                    class="inline-flex items-center gap-2"
                >
                    <Plus :size="16" :stroke-width="2.5" />
                    Nuevo medio de pago
                </VButton>
            </template>
        </VTable>

        <!-- Crear / editar -->
        <VModal v-model="mostrarForm" size="sm" :title="editando ? 'Editar medio de pago' : 'Nuevo medio de pago'">
            <VForm id="form-medio" :key="formKey" @submit="guardar" class="space-y-4">
                <VInput
                    label="Nombre (Efectivo, Yape, Visa...)"
                    name="nombre"
                    rules="required"
                    v-model="form.nombre"
                    :server-error="form.errors.nombre"
                />
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarForm = false">Cancelar</VButton>
                <VButton variant="success" type="submit" form="form-medio" :disabled="form.processing">
                    {{ editando ? "Guardar cambios" : "Crear medio de pago" }}
                </VButton>
            </template>
        </VModal>

        <!-- Confirmar activar / desactivar -->
        <VConfirm
            v-model="mostrarConfirmar"
            :title="objetivo?.activo ? 'Desactivar medio de pago' : 'Activar medio de pago'"
            :confirm-text="objetivo?.activo ? 'Desactivar' : 'Activar'"
            :variant="objetivo?.activo ? 'danger' : 'success'"
            :loading="cambioEstado.processing"
            @confirm="confirmarEstado"
        >
            <template v-if="objetivo?.activo">
                <span class="font-semibold text-slate-900">{{ objetivo?.nombre }}</span>
                dejará de aparecer al cobrar. Podrás activarlo de nuevo cuando quieras.
            </template>
            <template v-else>
                <span class="font-semibold text-slate-900">{{ objetivo?.nombre }}</span>
                volverá a estar disponible al cobrar.
            </template>
        </VConfirm>

        <!-- Confirmar eliminar -->
        <VConfirm
            v-model="mostrarEliminar"
            title="Eliminar medio de pago"
            confirm-text="Eliminar"
            :loading="eliminacion.processing"
            @confirm="confirmarEliminar"
        >
            Se eliminará
            <span class="font-semibold text-slate-900">{{ aEliminar?.nombre }}</span>.
            Esta acción no se puede deshacer. Si ya se usó en cobros, no se podrá eliminar y conviene desactivarlo.
        </VConfirm>
    </AppLayout>
</template>
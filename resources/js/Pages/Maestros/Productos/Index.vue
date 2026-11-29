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
        productos: { type: Array, required: true },
        categorias: { type: Array, default: () => [] },
    });

    const { can } = usePermisos();

    const hayActivas = computed(() => props.categorias.some((c) => c.activo));

    // ---------- Tabla ----------
    const insignia = (ok, si, no) =>
        ok
            ? `<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">${si}</span>`
            : `<span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">${no}</span>`;

    const columnas = [
        { field: "categoria", headerName: "Categoría", flex: 1 },
        { field: "nombre", headerName: "Producto", flex: 2 },
        {
            field: "precio",
            headerName: "Precio",
            width: 120,
            valueFormatter: (p) => `S/ ${Number(p.value).toFixed(2)}`,
        },
        {
            field: "disponible",
            headerName: "Disponibilidad",
            width: 150,
            cellRenderer: (p) => insignia(p.value, "Disponible", "Agotado"),
        },
        {
            field: "activo",
            headerName: "Estado",
            width: 120,
            cellRenderer: (p) => insignia(p.value, "Activo", "Inactivo"),
        },
    ];

    const acciones = [
        { key: "editar", label: "Editar", icono: "editar", color: "info", visible: () => can("productos.editar") },
        {
            key: "agotar",
            label: "Marcar agotado",
            icono: "agotar",
            color: "warning",
            visible: (fila) => fila.disponible && can("productos.disponibilidad"),
        },
        {
            key: "disponible",
            label: "Marcar disponible",
            icono: "disponible",
            color: "success",
            visible: (fila) => !fila.disponible && can("productos.disponibilidad"),
        },
        {
            key: "estado",
            label: (fila) => (fila.activo ? "Desactivar" : "Activar"),
            icono: "estado",
            color: (fila) => (fila.activo ? "warning" : "success"),
            visible: () => can("productos.estado"),
        },
        { key: "eliminar", label: "Eliminar", icono: "eliminar", color: "danger", visible: () => can("productos.eliminar") },
    ];

        function alAccion(key, fila) {
        if (key === "editar") abrirEditar(fila);
        if (key === "agotar" || key === "disponible") alternarDisponibilidad(fila);
        if (key === "estado") pedirConfirmacion(fila);
        if (key === "eliminar") pedirEliminar(fila);
    }

    // ---------- Formulario (crear / editar) ----------
    const form = useForm({ categoria_id: "", nombre: "", descripcion: "", precio: "" });

    const mostrarForm = ref(false);
    const editando = ref(null); // id que se edita; null = nuevo
    const formKey = ref(0);     // al cambiar se limpia la validación del formulario

    // Solo categorías activas; al editar se conserva la actual aunque esté inactiva
    const opcionesCategoria = computed(() =>
        props.categorias
            .filter((c) => c.activo || String(c.id) === form.categoria_id)
            .map((c) => ({
                value: String(c.id),
                label: c.activo ? c.nombre : `${c.nombre} (inactiva)`,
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
        prepararForm({ categoria_id: "", nombre: "", descripcion: "", precio: "" });
    }

    function abrirEditar(p) {
        editando.value = p.id;
        prepararForm({
            categoria_id: String(p.categoria_id),
            nombre: p.nombre,
            descripcion: p.descripcion ?? "",
            precio: String(p.precio),
        });
    }

    function guardar() {
        const opciones = {
            preserveScroll: true,
            onSuccess: () => (mostrarForm.value = false),
        };

        if (editando.value) {
            form.put(route("productos.update", editando.value), opciones);
        } else {
            form.post(route("productos.store"), opciones);
        }
    }

    // ---------- Disponibilidad (directo, sin confirmación: es reversible y frecuente) ----------
    const cambioDisponibilidad = useForm({});

    function alternarDisponibilidad(fila) {
        cambioDisponibilidad.patch(route("productos.disponibilidad", fila.id), { preserveScroll: true });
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
        cambioEstado.patch(route("productos.estado", objetivo.value.id), {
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
        eliminacion.delete(route("productos.destroy", aEliminar.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarEliminar.value = false),
        });
    }
</script>

<template>
    <AppLayout title="Productos">
        <VTable
            :datos="productos"
            :columnas="columnas"
            :acciones="acciones"
            filtros
            archivo="productos.csv"
            @accion="alAccion"
        >
            <template #superior>
                <VButton
                    v-if="can('productos.crear')"
                    variant="success"
                    :disabled="!hayActivas"
                    :title="hayActivas ? '' : 'Primero crea o activa una categoría'"
                    @click="abrirNuevo"
                    class="inline-flex items-center gap-2"
                >
                    <Plus :size="16" :stroke-width="2.5" />
                    Nuevo producto
                </VButton>
            </template>
        </VTable>

        <!-- Crear / editar -->
        <VModal v-model="mostrarForm" size="md" :title="editando ? 'Editar producto' : 'Nuevo producto'">
            <VForm id="form-producto" :key="formKey" @submit="guardar" class="space-y-4">
                <VSelect
                    label="Categoría"
                    name="categoria_id"
                    rules="required"
                    :options="opcionesCategoria"
                    v-model="form.categoria_id"
                    :server-error="form.errors.categoria_id"
                />
                <VInput
                    label="Nombre"
                    name="nombre"
                    rules="required"
                    v-model="form.nombre"
                    :server-error="form.errors.nombre"
                />
                <VInput
                    label="Descripción (opcional)"
                    name="descripcion"
                    v-model="form.descripcion"
                    :server-error="form.errors.descripcion"
                />
                <VInput
                    label="Precio (S/)"
                    name="precio"
                    type="number"
                    step="0.01"
                    rules="required"
                    v-model="form.precio"
                    :server-error="form.errors.precio"
                />
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarForm = false">Cancelar</VButton>
                <VButton variant="success" type="submit" form="form-producto" :disabled="form.processing">
                    {{ editando ? "Guardar cambios" : "Crear producto" }}
                </VButton>
            </template>
        </VModal>

        <!-- Confirmar activar / desactivar -->
        <VConfirm
            v-model="mostrarConfirmar"
            :title="objetivo?.activo ? 'Desactivar producto' : 'Activar producto'"
            :confirm-text="objetivo?.activo ? 'Desactivar' : 'Activar'"
            :variant="objetivo?.activo ? 'danger' : 'success'"
            :loading="cambioEstado.processing"
            @confirm="confirmarEstado"
        >
            <template v-if="objetivo?.activo">
                <span class="font-semibold text-slate-900">{{ objetivo?.nombre }}</span>
                saldrá de la carta. Podrás activarlo de nuevo cuando quieras.
            </template>
            <template v-else>
                <span class="font-semibold text-slate-900">{{ objetivo?.nombre }}</span>
                volverá a la carta.
            </template>
        </VConfirm>

        <!-- Confirmar eliminar -->
        <VConfirm
            v-model="mostrarEliminar"
            title="Eliminar producto"
            confirm-text="Eliminar"
            :loading="eliminacion.processing"
            @confirm="confirmarEliminar"
        >
            Se eliminará
            <span class="font-semibold text-slate-900">{{ aEliminar?.nombre }}</span>.
            Esta acción no se puede deshacer. Si ya se vendió, no se podrá eliminar y conviene desactivarlo.
        </VConfirm>
    </AppLayout>
</template>
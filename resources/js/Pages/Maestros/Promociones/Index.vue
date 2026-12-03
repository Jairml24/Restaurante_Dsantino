<script setup>
    import { ref, computed } from "vue";
    import { useForm } from "@inertiajs/vue3";
    import { Plus, Trash2 } from "lucide-vue-next";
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
        promociones: { type: Array, required: true },
        productos: { type: Array, default: () => [] },
    });

    const { can } = usePermisos();

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;
    const hayProductos = computed(() => props.productos.some((p) => p.activo));

    // ---------- Tabla ----------
    const insignia = (ok, si, no) =>
        ok
            ? `<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">${si}</span>`
            : `<span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">${no}</span>`;

    const columnas = [
        { field: "nombre", headerName: "Promoción", flex: 1.2, minWidth: 180 },
        { field: "contenido", headerName: "Incluye", flex: 2, minWidth: 260 },
        {
            field: "normal",
            headerName: "Precio normal",
            width: 140,
            valueFormatter: (p) => soles(p.value),
        },
        {
            field: "precio",
            headerName: "Precio promo",
            width: 140,
            cellRenderer: (p) => `<span class="font-semibold">${soles(p.value)}</span>`,
        },
        {
            field: "ahorro",
            headerName: "Ahorro",
            width: 130,
            cellRenderer: (p) =>
                Number(p.value) > 0
                    ? `<span class="font-semibold text-emerald-600">${soles(p.value)}</span>`
                    : '<span class="text-gray-400">—</span>',
        },
        {
            field: "activo",
            headerName: "Estado",
            width: 120,
            cellRenderer: (p) => insignia(p.value, "Activa", "Inactiva"),
        },
    ];

    const acciones = [
        { key: "editar", label: "Editar", icono: "editar", color: "info", visible: () => can("promociones.editar") },
        {
            key: "estado",
            label: (fila) => (fila.activo ? "Desactivar" : "Activar"),
            icono: "estado",
            color: (fila) => (fila.activo ? "warning" : "success"),
            visible: () => can("promociones.estado"),
        },
        { key: "eliminar", label: "Eliminar", icono: "eliminar", color: "danger", visible: () => can("promociones.eliminar") },
    ];

    function alAccion(key, fila) {
        if (key === "editar") abrirEditar(fila);
        if (key === "estado") pedirConfirmacion(fila);
        if (key === "eliminar") pedirEliminar(fila);
    }

    // ---------- Formulario (crear / editar) ----------
    const form = useForm({ nombre: "", descripcion: "", precio: "", items: [{ producto_id: "", cantidad: 1 }] });

    form.transform((d) => ({
        ...d,
        precio: String(d.precio ?? "").replace(",", "."),
        items: d.items
            .filter((l) => l.producto_id)
            .map((l) => ({ producto_id: Number(l.producto_id), cantidad: parseInt(l.cantidad) || 1 })),
    }));

    const mostrarForm = ref(false);
    const editando = ref(null);
    const formKey = ref(0);

    function prepararForm(datos) {
        form.defaults(datos);
        form.reset();
        form.clearErrors();
        formKey.value++;
        mostrarForm.value = true;
    }

    function abrirNuevo() {
        editando.value = null;
        prepararForm({ nombre: "", descripcion: "", precio: "", items: [{ producto_id: "", cantidad: 1 }] });
    }

    function abrirEditar(p) {
        editando.value = p.id;
        prepararForm({
            nombre: p.nombre,
            descripcion: p.descripcion ?? "",
            precio: String(p.precio),
            items: p.items.map((i) => ({ producto_id: String(i.producto_id), cantidad: i.cantidad })),
        });
    }

    // Un producto no se repite en dos líneas
    const opcionesProducto = (linea) =>
        props.productos
            .filter(
                (p) =>
                    String(p.id) === String(linea.producto_id) ||
                    !form.items.some((l) => String(l.producto_id) === String(p.id))
            )
            .map((p) => ({
                value: String(p.id),
                label: `${p.nombre} — ${soles(p.precio)}${p.activo ? "" : " (inactivo)"}`,
            }));

    function agregarLinea() {
        if (form.items.length < 20) form.items.push({ producto_id: "", cantidad: 1 });
    }

    function quitarLinea(i) {
        if (form.items.length > 1) form.items.splice(i, 1);
    }

    // Resumen: precio normal vs precio de la promo
    const precioDe = (id) => Number(props.productos.find((p) => String(p.id) === String(id))?.precio ?? 0);

    const normalC = computed(() =>
        form.items.reduce(
            (n, l) => n + (l.producto_id ? Math.round(precioDe(l.producto_id) * 100) * (parseInt(l.cantidad) || 0) : 0),
            0
        )
    );

    const precioC = computed(() => {
        const n = parseFloat(String(form.precio ?? "").replace(",", "."));
        return Number.isFinite(n) ? Math.round(n * 100) : 0;
    });

    const ahorroC = computed(() => normalC.value - precioC.value);

    const lineasValidas = computed(() => form.items.some((l) => l.producto_id && parseInt(l.cantidad) >= 1));

    function guardar() {
        const opciones = {
            preserveScroll: true,
            onSuccess: () => (mostrarForm.value = false),
        };

        if (editando.value) {
            form.put(route("promociones.update", editando.value), opciones);
        } else {
            form.post(route("promociones.store"), opciones);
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
        cambioEstado.patch(route("promociones.estado", objetivo.value.id), {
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
        eliminacion.delete(route("promociones.destroy", aEliminar.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarEliminar.value = false),
        });
    }
</script>

<template>
    <AppLayout title="Promociones">
        <VTable
            :datos="promociones"
            :columnas="columnas"
            :acciones="acciones"
            filtros
            archivo="promociones.csv"
            @accion="alAccion"
        >
            <template #superior>
                <VButton
                    v-if="can('promociones.crear')"
                    variant="success"
                    :disabled="!hayProductos"
                    :title="hayProductos ? '' : 'Primero crea productos'"
                    @click="abrirNuevo"
                    class="inline-flex items-center gap-2"
                >
                    <Plus :size="16" :stroke-width="2.5" />
                    Nueva promoción
                </VButton>
            </template>
        </VTable>

        <!-- Crear / editar -->
        <VModal v-model="mostrarForm" size="lg" :title="editando ? 'Editar promoción' : 'Nueva promoción'">
            <VForm id="form-promocion" :key="formKey" @submit="guardar" class="space-y-4">
                <div class="grid gap-3 sm:grid-cols-2">
                    <VInput
                        label="Nombre (ej. Pollo + gaseosa)"
                        name="nombre"
                        rules="required"
                        v-model="form.nombre"
                        :server-error="form.errors.nombre"
                    />
                    <VInput
                        label="Precio de la promo (S/)"
                        name="precio"
                        type="text"
                        inputmode="decimal"
                        placeholder="0.00"
                        rules="required"
                        v-model="form.precio"
                        :server-error="form.errors.precio"
                    />
                    <VInput
                        class="sm:col-span-2"
                        label="Descripción (opcional)"
                        name="descripcion"
                        v-model="form.descripcion"
                        :server-error="form.errors.descripcion"
                    />
                </div>

                <!-- Qué lleva -->
                <div class="rounded-2xl border border-gray-200 bg-gray-50 p-3">
                    <p class="mb-2 text-sm font-bold text-gray-800">¿Qué lleva la promoción?</p>

                    <div class="space-y-2">
                        <div
                            v-for="(l, i) in form.items"
                            :key="i"
                            class="grid grid-cols-[1fr_90px_auto] items-end gap-2"
                        >
                            <VSelect
                                label="Producto"
                                :name="`producto-${i}`"
                                :options="opcionesProducto(l)"
                                v-model="l.producto_id"
                                :server-error="form.errors[`items.${i}.producto_id`]"
                            />
                            <VInput
                                label="Cant."
                                :name="`cantidad-${i}`"
                                type="number"
                                min="1"
                                max="99"
                                v-model="l.cantidad"
                                :server-error="form.errors[`items.${i}.cantidad`]"
                            />
                            <button
                                type="button"
                                class="mb-0.5 flex h-10 w-10 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 hover:bg-red-50 disabled:opacity-40"
                                :disabled="form.items.length === 1"
                                @click="quitarLinea(i)"
                            >
                                <Trash2 :size="16" />
                            </button>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-700 hover:text-gray-900"
                        @click="agregarLinea"
                    >
                        <Plus :size="16" /> Agregar producto
                    </button>

                    <p v-if="form.errors.items" class="mt-2 text-xs font-semibold text-red-600">{{ form.errors.items }}</p>
                </div>

                <!-- Resumen -->
                <div class="space-y-1 rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm">
                    <div class="flex justify-between text-gray-600">
                        <span>Precio normal (por separado)</span>
                        <span class="font-semibold">{{ soles(normalC / 100) }}</span>
                    </div>
                    <div class="flex justify-between text-gray-600">
                        <span>Precio de la promo</span>
                        <span class="font-semibold">{{ soles(precioC / 100) }}</span>
                    </div>
                    <div
                        v-if="precioC > 0"
                        class="flex justify-between border-t border-gray-100 pt-1 font-extrabold"
                        :class="ahorroC >= 0 ? 'text-emerald-700' : 'text-amber-700'"
                    >
                        <span>{{ ahorroC >= 0 ? "El cliente ahorra" : "Cuesta más que por separado" }}</span>
                        <span>{{ soles(Math.abs(ahorroC) / 100) }}</span>
                    </div>
                </div>
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarForm = false">Cancelar</VButton>
                <VButton
                    variant="success"
                    type="submit"
                    form="form-promocion"
                    :disabled="form.processing || !lineasValidas"
                >
                    {{ editando ? "Guardar cambios" : "Crear promoción" }}
                </VButton>
            </template>
        </VModal>

        <!-- Confirmar activar / desactivar -->
        <VConfirm
            v-model="mostrarConfirmar"
            :title="objetivo?.activo ? 'Desactivar promoción' : 'Activar promoción'"
            :confirm-text="objetivo?.activo ? 'Desactivar' : 'Activar'"
            :variant="objetivo?.activo ? 'danger' : 'success'"
            :loading="cambioEstado.processing"
            @confirm="confirmarEstado"
        >
            <template v-if="objetivo?.activo">
                <span class="font-semibold text-slate-900">{{ objetivo?.nombre }}</span>
                dejará de salir en la carta. Podrás activarla de nuevo cuando quieras.
            </template>
            <template v-else>
                <span class="font-semibold text-slate-900">{{ objetivo?.nombre }}</span>
                volverá a salir en la carta.
            </template>
        </VConfirm>

        <!-- Confirmar eliminar -->
        <VConfirm
            v-model="mostrarEliminar"
            title="Eliminar promoción"
            confirm-text="Eliminar"
            :loading="eliminacion.processing"
            @confirm="confirmarEliminar"
        >
            Se eliminará
            <span class="font-semibold text-slate-900">{{ aEliminar?.nombre }}</span>.
            Esta acción no se puede deshacer. Si ya se vendió, no se podrá eliminar y conviene desactivarla.
        </VConfirm>
    </AppLayout>
</template>
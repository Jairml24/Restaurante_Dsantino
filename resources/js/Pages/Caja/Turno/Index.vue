<script setup>
    import { ref } from "vue";
    import { useForm } from "@inertiajs/vue3";
    import { Plus, Minus, Lock } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";
    import VInput from "@/Components/VInput.vue";
    import VSelect from "@/Components/VSelect.vue";
    import VForm from "@/Components/VForm.vue";
    import VModal from "@/Components/VModal.vue";
    import VTable from "@/Components/VTable.vue";
    import { usePermisos } from "@/composables/usePermisos";

    defineProps({
        turno: { type: Object, default: null },
        resumen: { type: Object, default: null },
        movimientos: { type: Array, default: () => [] },
    });

    const { can } = usePermisos();

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;
    const aPunto = (v) => String(v).trim().replace(",", ".");

    // ---------- Abrir turno ----------
    const abrirForm = useForm({ monto_apertura: "" });
    abrirForm.transform((d) => ({ ...d, monto_apertura: aPunto(d.monto_apertura) }));

    function abrir() {
        abrirForm.post(route("caja.abrir"), { preserveScroll: true });
    }

    // ---------- Ingreso / egreso ----------
    const movForm = useForm({ tipo: "egreso", monto: "", concepto: "" });
    movForm.transform((d) => ({ ...d, monto: aPunto(d.monto) }));

    const mostrarMov = ref(false);
    const movKey = ref(0);

    const tipos = [
        { value: "ingreso", label: "Ingreso (entra efectivo)" },
        { value: "egreso", label: "Egreso (sale efectivo)" },
    ];

    function abrirMov(tipo) {
        movForm.defaults({ tipo, monto: "", concepto: "" });
        movForm.reset();
        movForm.clearErrors();
        movKey.value++;
        mostrarMov.value = true;
    }

    function guardarMov() {
        movForm.post(route("caja.movimientos"), {
            preserveScroll: true,
            onSuccess: () => (mostrarMov.value = false),
        });
    }

    // ---------- Cerrar turno ----------
    const cerrarForm = useForm({ efectivo_contado: "", observacion: "" });
    cerrarForm.transform((d) => ({ ...d, efectivo_contado: aPunto(d.efectivo_contado) }));

    const mostrarCerrar = ref(false);
    const cerrarKey = ref(0);

    function abrirCerrar() {
        cerrarForm.defaults({ efectivo_contado: "", observacion: "" });
        cerrarForm.reset();
        cerrarForm.clearErrors();
        cerrarKey.value++;
        mostrarCerrar.value = true;
    }

    function cerrar() {
        cerrarForm.post(route("caja.cerrar"), {
            preserveScroll: true,
            onSuccess: () => (mostrarCerrar.value = false),
        });
    }

    // ---------- Tabla de movimientos ----------
    const insignia = (tipo) =>
        tipo === "ingreso"
            ? '<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Ingreso</span>'
            : '<span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700">Egreso</span>';

    const columnas = [
        { field: "hora", headerName: "Hora", width: 100 },
        { field: "tipo", headerName: "Tipo", width: 120, cellRenderer: (p) => insignia(p.value) },
        { field: "concepto", headerName: "Concepto", flex: 2 },
        { field: "monto", headerName: "Monto", width: 130, valueFormatter: (p) => soles(p.value) },
    ];
</script>

<template>
    <AppLayout title="Turno actual">
        <!-- Sin turno abierto -->
        <div
            v-if="!turno"
            class="mx-auto max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-sm"
        >
            <h2 class="text-lg font-semibold text-gray-900">Abrir turno de caja</h2>
            <p class="mt-1 text-sm text-gray-500">
                No tienes un turno abierto. Indica con cuánto efectivo empiezas.
            </p>

            <VForm id="form-abrir" @submit="abrir" class="mt-5 space-y-4">
                <VInput
                    label="Monto de apertura (S/)"
                    name="monto_apertura"
                    type="text"
                    inputmode="decimal"
                    placeholder="0.00"
                    rules="required"
                    v-model="abrirForm.monto_apertura"
                    :server-error="abrirForm.errors.monto_apertura"
                />
                <VButton
                    v-if="can('caja.abrir')"
                    variant="success"
                    type="submit"
                    class="w-full"
                    :disabled="abrirForm.processing"
                >
                    Abrir turno
                </VButton>
            </VForm>
        </div>

        <!-- Turno abierto -->
        <div v-else class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-gray-500">
                    Turno abierto el <span class="font-semibold text-gray-800">{{ turno.abierto_at }}</span>
                </p>

                <div class="flex flex-wrap gap-2">
                    <VButton
                        v-if="can('caja.movimientos')"
                        variant="success"
                        class="inline-flex items-center gap-2"
                        @click="abrirMov('ingreso')"
                    >
                        <Plus :size="16" :stroke-width="2.5" /> Ingreso
                    </VButton>
                    <VButton
                        v-if="can('caja.movimientos')"
                        variant="secondary"
                        class="inline-flex items-center gap-2"
                        @click="abrirMov('egreso')"
                    >
                        <Minus :size="16" :stroke-width="2.5" /> Egreso
                    </VButton>
                    <VButton
                        v-if="can('caja.cerrar')"
                        variant="danger"
                        class="inline-flex items-center gap-2"
                        @click="abrirCerrar"
                    >
                        <Lock :size="16" :stroke-width="2.5" /> Cerrar turno
                    </VButton>
                </div>
            </div>

            <!-- Resumen -->
            <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-gray-500">Apertura</p>
                    <p class="mt-1 text-xl font-semibold text-gray-900">{{ soles(resumen.apertura) }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-gray-500">Cobros en efectivo</p>
                    <p class="mt-1 text-xl font-semibold text-gray-900">{{ soles(resumen.efectivo) }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-gray-500">Ingresos</p>
                    <p class="mt-1 text-xl font-semibold text-emerald-600">{{ soles(resumen.ingresos) }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                    <p class="text-xs font-medium text-gray-500">Egresos</p>
                    <p class="mt-1 text-xl font-semibold text-red-600">{{ soles(resumen.egresos) }}</p>
                </div>
                <div class="col-span-2 rounded-xl border border-orange-200 bg-orange-50 p-4 shadow-sm lg:col-span-1">
                    <p class="text-xs font-medium text-orange-700">Efectivo esperado</p>
                    <p class="mt-1 text-xl font-bold text-orange-700">{{ soles(resumen.esperado) }}</p>
                </div>
            </div>

            <!-- Cobrado por medio -->
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900">Cobrado en este turno</h3>
                    <span class="text-sm font-semibold text-gray-900">{{ soles(resumen.total_cobrado) }}</span>
                </div>
                <p v-if="!resumen.por_medio.length" class="mt-2 text-sm text-gray-500">
                    Todavía no hay cobros.
                </p>
                <ul v-else class="mt-2 divide-y divide-gray-100">
                    <li
                        v-for="m in resumen.por_medio"
                        :key="m.medio"
                        class="flex justify-between py-1.5 text-sm text-gray-700"
                    >
                        <span>{{ m.medio }}</span>
                        <span class="font-medium">{{ soles(m.total) }}</span>
                    </li>
                </ul>
            </div>

            <!-- Movimientos -->
            <div>
                <h3 class="mb-2 text-sm font-semibold text-gray-900">Ingresos y egresos del turno</h3>
                <VTable :datos="movimientos" :columnas="columnas" :acciones="[]" archivo="movimientos-caja.csv" />
            </div>
        </div>

        <!-- Ingreso / egreso -->
        <VModal v-model="mostrarMov" size="sm" title="Movimiento de efectivo">
            <VForm id="form-movimiento" :key="movKey" @submit="guardarMov" class="space-y-4">
                <VSelect
                    label="Tipo"
                    name="tipo"
                    rules="required"
                    :options="tipos"
                    v-model="movForm.tipo"
                    :server-error="movForm.errors.tipo"
                />
                <VInput
                    label="Monto (S/)"
                    name="monto"
                    type="text"
                    inputmode="decimal"
                    placeholder="0.00"
                    rules="required"
                    v-model="movForm.monto"
                    :server-error="movForm.errors.monto"
                />
                <VInput
                    label="Concepto (compra de hielo, sencillo, retiro...)"
                    name="concepto"
                    rules="required"
                    v-model="movForm.concepto"
                    :server-error="movForm.errors.concepto"
                />
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarMov = false">Cancelar</VButton>
                <VButton variant="success" type="submit" form="form-movimiento" :disabled="movForm.processing">
                    Registrar
                </VButton>
            </template>
        </VModal>

        <!-- Cerrar turno -->
        <VModal v-model="mostrarCerrar" size="sm" title="Cerrar turno">
            <VForm id="form-cerrar" :key="cerrarKey" @submit="cerrar" class="space-y-4">
                <p class="text-sm text-gray-600">
                    Cuenta el efectivo que hay en la caja y escribe el total. El sistema lo compara con lo
                    esperado. Al cerrar, el turno ya no se puede modificar.
                </p>
                <VInput
                    label="Efectivo contado (S/)"
                    name="efectivo_contado"
                    type="text"
                    inputmode="decimal"
                    placeholder="0.00"
                    rules="required"
                    v-model="cerrarForm.efectivo_contado"
                    :server-error="cerrarForm.errors.efectivo_contado"
                />
                <VInput
                    label="Observación (opcional)"
                    name="observacion"
                    v-model="cerrarForm.observacion"
                    :server-error="cerrarForm.errors.observacion"
                />
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarCerrar = false">Cancelar</VButton>
                <VButton variant="danger" type="submit" form="form-cerrar" :disabled="cerrarForm.processing">
                    Cerrar turno
                </VButton>
            </template>
        </VModal>
    </AppLayout>
</template>
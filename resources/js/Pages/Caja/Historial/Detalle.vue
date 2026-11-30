<script setup>
    import { ref, computed } from "vue";
    import { Link, useForm } from "@inertiajs/vue3";
    import { ArrowLeft, Wrench } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";
    import VInput from "@/Components/VInput.vue";
    import VSelect from "@/Components/VSelect.vue";
    import VForm from "@/Components/VForm.vue";
    import VModal from "@/Components/VModal.vue";
    import VTable from "@/Components/VTable.vue";
    import { usePermisos } from "@/composables/usePermisos";

    const props = defineProps({
        turno: { type: Object, required: true },
        resumen: { type: Object, required: true },
        movimientos: { type: Array, default: () => [] },
        pagos: { type: Array, default: () => [] },
    });

    const { can } = usePermisos();

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;
    const opcional = (p) => (p.value === null || p.value === undefined ? "—" : soles(p.value));

    const frase = (n) =>
        n === 0 ? "cuadra exacto" : n < 0 ? `faltan ${soles(Math.abs(n))}` : `sobran ${soles(n)}`;
    const color = (n) => (n === 0 ? "text-emerald-600" : n < 0 ? "text-red-600" : "text-amber-600");

    const dif = computed(() => Number(props.turno.diferencia ?? 0));
    const difOriginal = computed(() =>
        props.turno.diferencia_original === null || props.turno.diferencia_original === undefined
            ? null
            : Number(props.turno.diferencia_original)
    );

    // ---------- Tablas ----------
    const insignia = (tipo) =>
        tipo === "ingreso"
            ? '<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Ingreso</span>'
            : '<span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700">Egreso</span>';

    const colMovimientos = [
        { field: "hora", headerName: "Hora", width: 100 },
        { field: "tipo", headerName: "Tipo", width: 120, cellRenderer: (p) => insignia(p.value) },
        { field: "concepto", headerName: "Concepto", flex: 2 },
        { field: "monto", headerName: "Monto", width: 130, valueFormatter: (p) => soles(p.value) },
        {
            field: "posterior",
            headerName: "Registro",
            width: 180,
            cellRenderer: (p) =>
                p.value
                    ? '<span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Después del cierre</span>'
                    : "",
        },
    ];

    const colPagos = [
        { field: "hora", headerName: "Hora", width: 100 },
        { field: "medio", headerName: "Medio", flex: 1 },
        { field: "monto", headerName: "Monto", width: 130, valueFormatter: (p) => soles(p.value) },
        { field: "recibido", headerName: "Recibido", width: 130, valueFormatter: opcional },
        { field: "vuelto", headerName: "Vuelto", width: 130, valueFormatter: opcional },
    ];

    // ---------- Ajuste posterior al cierre ----------
    const form = useForm({ tipo: "egreso", monto: "", concepto: "" });
    form.transform((d) => ({ ...d, monto: String(d.monto).trim().replace(",", ".") }));

    const mostrarAjuste = ref(false);
    const formKey = ref(0);

    const tipos = [
        { value: "ingreso", label: "Ingreso (entró efectivo que no se anotó)" },
        { value: "egreso", label: "Egreso (salió efectivo que no se anotó)" },
    ];

    function abrirAjuste() {
        form.defaults({ tipo: "egreso", monto: "", concepto: "" });
        form.reset();
        form.clearErrors();
        formKey.value++;
        mostrarAjuste.value = true;
    }

    function guardarAjuste() {
        form.post(route("caja.ajustar", props.turno.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarAjuste.value = false),
        });
    }
</script>

<template>
    <AppLayout :title="`Turno #${turno.id}`">
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    :href="route('caja.historial')"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-gray-900"
                >
                    <ArrowLeft :size="16" /> Volver al historial
                </Link>

                <div class="flex flex-wrap items-center gap-3">
                    <p class="text-sm text-gray-500">
                        <span class="font-semibold text-gray-800">{{ turno.cajero }}</span>
                        · abierto {{ turno.abierto_at }}
                        <template v-if="turno.cerrado_at"> · cerrado {{ turno.cerrado_at }}</template>
                        <span
                            class="ml-2 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="turno.abierto ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600'"
                        >
                            {{ turno.abierto ? "Abierto" : "Cerrado" }}
                        </span>
                    </p>

                    <VButton
                        v-if="!turno.abierto && can('caja.ajustar')"
                        variant="secondary"
                        class="inline-flex items-center gap-2"
                        @click="abrirAjuste"
                    >
                        <Wrench :size="16" /> Ajustar
                    </VButton>
                </div>
            </div>

            <!-- Cajón -->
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

            <!-- Arqueo (solo turnos cerrados) -->
            <div v-if="!turno.abierto" class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <h3 class="text-sm font-semibold text-gray-900">Arqueo</h3>
                <div class="mt-2 space-y-1 text-sm text-gray-700">
                    <p>Contado por el cajero: <b>{{ soles(turno.efectivo_contado) }}</b></p>
                    <p>
                        Resultado actual:
                        <span class="font-semibold" :class="color(dif)">La caja {{ frase(dif) }}</span>
                    </p>
                    <p v-if="difOriginal !== null" class="text-gray-500">
                        Al cerrar, el cajero dejó la caja así:
                        <span class="font-semibold" :class="color(difOriginal)">{{ frase(difOriginal) }}</span>
                        (corregido con ajustes posteriores)
                    </p>
                </div>
                <p v-if="turno.observacion" class="mt-2 text-sm text-gray-600">
                    Observación: {{ turno.observacion }}
                </p>
            </div>

            <!-- Cobrado por medio -->
            <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-gray-900">Cobrado en el turno (todos los medios)</h3>
                    <span class="text-sm font-semibold text-gray-900">{{ soles(resumen.total_cobrado) }}</span>
                </div>
                <p v-if="!resumen.por_medio.length" class="mt-2 text-sm text-gray-500">No hubo cobros.</p>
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

            <div>
                <h3 class="mb-2 text-sm font-semibold text-gray-900">Pagos</h3>
                <VTable :datos="pagos" :columnas="colPagos" :acciones="[]" archivo="pagos-turno.csv" />
            </div>

            <div>
                <h3 class="mb-2 text-sm font-semibold text-gray-900">Ingresos y egresos</h3>
                <VTable :datos="movimientos" :columnas="colMovimientos" :acciones="[]" archivo="movimientos-turno.csv" />
            </div>
        </div>

        <!-- Ajuste -->
        <VModal v-model="mostrarAjuste" size="sm" title="Ajustar turno cerrado">
            <VForm id="form-ajuste" :key="formKey" @submit="guardarAjuste" class="space-y-4">
                <p class="text-sm text-gray-600">
                    Registra un movimiento de efectivo que no se anotó durante el turno. Quedará marcado
                    como <b>después del cierre</b>, con tu usuario y la hora, y el sistema recalculará la diferencia.
                </p>
                <VSelect
                    label="Tipo"
                    name="tipo"
                    rules="required"
                    :options="tipos"
                    v-model="form.tipo"
                    :server-error="form.errors.tipo"
                />
                <VInput
                    label="Monto (S/)"
                    name="monto"
                    type="text"
                    inputmode="decimal"
                    placeholder="0.00"
                    rules="required"
                    v-model="form.monto"
                    :server-error="form.errors.monto"
                />
                <VInput
                    label="Motivo (qué pasó y por qué no se anotó)"
                    name="concepto"
                    rules="required"
                    v-model="form.concepto"
                    :server-error="form.errors.concepto"
                />
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarAjuste = false">Cancelar</VButton>
                <VButton variant="success" type="submit" form="form-ajuste" :disabled="form.processing">
                    Registrar ajuste
                </VButton>
            </template>
        </VModal>
    </AppLayout>
</template>
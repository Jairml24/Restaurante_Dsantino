<script setup>
    import { ref, watch } from "vue";
    import { useForm, router } from "@inertiajs/vue3";
    import { Ban, Printer } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VTable from "@/Components/VTable.vue";
    import VModal from "@/Components/VModal.vue";
    import VForm from "@/Components/VForm.vue";
    import VInput from "@/Components/VInput.vue";
    import VButton from "@/Components/VButton.vue";
    import { usePermisos } from "@/composables/usePermisos";

    const props = defineProps({
        comprobantes: { type: Array, required: true },
        filtros: { type: Object, required: true },
        limite_alcanzado: { type: Boolean, default: false },
    });;

    const { can } = usePermisos();

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;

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

    // Al cambiar cualquiera de las dos fechas se vuelve a consultar
    watch([desde, hasta], ([d, h]) => {
        if (!d || !h) return;
        if (d === props.filtros.desde && h === props.filtros.hasta) return;

        router.get(
            route("comprobantes.index"),
            { desde: d, hasta: h },
            { preserveState: true, preserveScroll: true, replace: true, only: ["comprobantes", "filtros", "limite_alcanzado"] }
        );
    });

    // Los textos que vienen de la base se escapan antes de armar HTML para la tabla
    const esc = (s) =>
        String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);

    // Cada orden con varios recibos tiene su color: así se ve que forman parte de la misma cuenta
    const paleta = [
        { punto: "bg-sky-500", pill: "bg-sky-100 text-sky-700" },
        { punto: "bg-violet-500", pill: "bg-violet-100 text-violet-700" },
        { punto: "bg-amber-500", pill: "bg-amber-100 text-amber-700" },
        { punto: "bg-pink-500", pill: "bg-pink-100 text-pink-700" },
        { punto: "bg-teal-500", pill: "bg-teal-100 text-teal-700" },
        { punto: "bg-orange-500", pill: "bg-orange-100 text-orange-700" },
    ];
    const colorOrden = (cuentaId) => paleta[cuentaId % paleta.length];

    // ---------- Tabla ----------
    const celdaNumero = (p) => {
        const f = p.data;
        const punto =
            f.orden_total > 1
                ? `<span class="mr-2 inline-block h-2.5 w-2.5 rounded-full ${colorOrden(f.cuenta_id).punto}"></span>`
                : "";
        const estilo = f.estado === "anulado" ? "text-gray-400 line-through" : "font-semibold text-gray-900";
        return `${punto}<span class="${estilo}">${esc(f.numero)}</span>`;
    };

    const celdaOrden = (p) => {
        const f = p.data;
        if (f.orden_total <= 1) return '<span class="text-gray-400">Pago único</span>';
        return `<span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ${colorOrden(f.cuenta_id).pill}">Orden #${f.cuenta_id} · ${f.orden_pos} de ${f.orden_total}</span>`;
    };

    const insigniaCaja = (abierta) =>
        abierta
            ? '<span class="ml-1 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Abierta</span>'
            : '<span class="ml-1 rounded-full bg-slate-200 px-2 py-0.5 text-[11px] font-semibold text-slate-600">Cerrada</span>';

    const celdaCaja = (p) => `${esc(p.data.caja)} ${insigniaCaja(p.data.turno_abierto)}`;

    const celdaTotal = (p) =>
        p.data.estado === "anulado"
            ? `<span class="text-gray-400 line-through">${soles(p.value)}</span>`
            : `<span class="font-semibold">${soles(p.value)}</span>`;

    const celdaEstado = (p) =>
        p.value === "anulado"
            ? '<span class="rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700">Anulado</span>'
            : '<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Emitido</span>';

    const columnas = [
        { field: "numero", headerName: "Recibo", width: 150, cellRenderer: celdaNumero },
        { field: "fecha_hora", headerName: "Fecha", width: 150 },
        { field: "mesa", headerName: "Mesa", flex: 1 },
        { field: "caja", headerName: "Caja", flex: 1.4, minWidth: 250, cellRenderer: celdaCaja },
        { field: "orden", headerName: "Orden", width: 160, cellRenderer: celdaOrden },
        { field: "cobro", headerName: "Cobro", width: 130 },
       
        { field: "medios", headerName: "Medios de pago", flex: 1 },
        { field: "total", headerName: "Total", width: 120, cellRenderer: celdaTotal },
        { field: "estado", headerName: "Estado", width: 120, cellRenderer: celdaEstado },
    ];

    const acciones = [
        { key: "ver", label: "Ver detalle", icono: "ver", color: "primary", visible: () => true },
        {
            key: "ticket",
            label: "Imprimir ticket",
            icono: Printer,
            color: "info",
            visible: () => can("salon.cobrar"),
        },
        {
            key: "anular",
            label: "Anular recibo",
            icono: Ban,
            color: "danger",
            visible: (fila) => fila.puede_anular && can("comprobantes.anular"),
        },
    ];

    function alAccion(key, fila) {
        if (key === "ver") abrirDetalle(fila);
        if (key === "ticket") imprimir(fila);
        if (key === "anular") abrirAnular(fila);
    }

    // Se abre en una pestaña nueva: imprime solo y se cierra
    function imprimir(fila) {
        window.open(route("tickets.comprobante", fila.id), "_blank");
    }

    // ---------- Detalle ----------
    const mostrarDetalle = ref(false);
    const detalle = ref(null);

    function abrirDetalle(fila) {
        detalle.value = fila;
        mostrarDetalle.value = true;
    }

    // ---------- Anular ----------
    const mostrarAnular = ref(false);
    const aAnular = ref(null);
    const formKey = ref(0);
    const form = useForm({ motivo: "" });

    function abrirAnular(fila) {
        aAnular.value = fila;
        form.reset();
        form.clearErrors();
        formKey.value++;
        mostrarDetalle.value = false;
        mostrarAnular.value = true;
    }

    function confirmarAnular() {
        form.post(route("comprobantes.anular", aAnular.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarAnular.value = false),
        });
    }
</script>

<template>
    <AppLayout title="Tickets emitidos">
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

            <p class="pb-2 text-xs text-gray-500">{{ comprobantes.length }} recibo(s)</p>
        </div>

        <p
            v-if="limite_alcanzado"
            class="mb-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-800"
        >
            Se muestran solo los últimos 1000 recibos del rango. Acorta el rango para ver el resto.
        </p>

        <VTable
            :datos="comprobantes"
            :columnas="columnas"
            :acciones="acciones"
            filtros
            exportar
            archivo="tickets-emitidos.csv"
            altura="calc(100vh - 230px)"
            @accion="alAccion"
        />

        <!-- Detalle del recibo -->
        <VModal v-model="mostrarDetalle" size="lg" :title="detalle ? `Recibo ${detalle.numero}` : 'Recibo'">
            <div v-if="detalle" class="space-y-4 text-sm">
                <div
                    v-if="detalle.estado === 'anulado'"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-800"
                >
                    <p class="font-bold">Recibo anulado</p>
                    <p>Motivo: {{ detalle.motivo_anulacion }}</p>
                    <p>Anuló: {{ detalle.anulado_por }} · {{ detalle.anulado_at }}</p>
                </div>

                <dl class="grid grid-cols-1 gap-x-6 gap-y-2 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Fecha</dt>
                        <dd class="text-gray-900">{{ detalle.fecha_hora }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Mesa</dt>
                        <dd class="text-gray-900">{{ detalle.mesa }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Caja</dt>
                        <dd class="text-gray-900">
                            {{ detalle.caja }}
                            <span class="text-gray-500">
                                · {{ detalle.turno_abierto ? "abierta" : "cerrada" }} (desde {{ detalle.turno_abierto_at }})
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Cobró</dt>
                        <dd class="text-gray-900">{{ detalle.cobrado_por }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Forma de cobro</dt>
                        <dd class="text-gray-900">{{ detalle.cobro }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Pidió</dt>
                        <dd class="text-gray-900">
                            {{ detalle.pidio }}<template v-if="detalle.cliente"> · {{ detalle.cliente }}</template>
                        </dd>
                    </div>
                </dl>

                <div class="rounded-xl border border-gray-200">
                    <div class="flex items-center justify-between border-b border-gray-200 bg-gray-50 px-4 py-2">
                        <span class="font-semibold text-gray-700">Pagos</span>
                        <span class="text-base font-extrabold text-gray-900">{{ soles(detalle.total) }}</span>
                    </div>
                    <ul class="divide-y divide-gray-100 px-4">
                        <li v-for="p in detalle.pagos" :key="p.id" class="flex justify-between py-1.5 text-gray-700">
                            <span>{{ p.medio }}</span>
                            <span class="font-semibold">{{ soles(p.monto) }}</span>
                        </li>
                    </ul>
                </div>

                <!-- Otros recibos de la misma orden -->
                <div v-if="detalle.orden_total > 1" class="rounded-xl border border-gray-200">
                    <div class="border-b border-gray-200 bg-gray-50 px-4 py-2 font-semibold text-gray-700">
                        <span
                            class="mr-2 inline-block h-2.5 w-2.5 rounded-full"
                            :class="colorOrden(detalle.cuenta_id).punto"
                        ></span>
                        Esta orden se pagó en {{ detalle.orden_total }} recibos
                    </div>
                    <ul class="divide-y divide-gray-100 px-4">
                        <li
                            v-for="h in detalle.hermanos"
                            :key="h.id"
                            class="flex items-center justify-between py-1.5"
                            :class="h.id === detalle.id ? 'font-bold text-gray-900' : 'text-gray-600'"
                        >
                            <span>
                                {{ h.numero }}
                                <span v-if="h.id === detalle.id" class="text-xs font-semibold text-primary-700">· este</span>
                                <span v-if="h.estado === 'anulado'" class="ml-1 text-xs font-semibold text-red-600">· anulado</span>
                            </span>
                            <span :class="h.estado === 'anulado' ? 'line-through' : ''">{{ soles(h.total) }}</span>
                        </li>
                    </ul>
                </div>

                <p v-if="detalle.puede_anular" class="text-xs text-gray-500">
                    Este recibo se puede anular porque la caja en la que se cobró sigue abierta.
                </p>
                <p v-else-if="detalle.estado === 'emitido'" class="text-xs text-gray-500">
                    No se puede anular: la caja en la que se cobró ya está cerrada.
                </p>
            </div>

            <template #footer>
                <VButton variant="secondary" @click="mostrarDetalle = false">Cerrar</VButton>
                <VButton v-if="detalle && can('salon.cobrar')" variant="primary" @click="imprimir(detalle)">
                    Imprimir ticket
                </VButton>
                <VButton
                    v-if="detalle && detalle.puede_anular && can('comprobantes.anular')"
                    variant="danger"
                    @click="abrirAnular(detalle)"
                >
                    Anular recibo
                </VButton>
            </template>
        </VModal>

        <!-- Anular -->
        <VModal v-model="mostrarAnular" size="md" title="Anular recibo">
            <div v-if="aAnular" class="space-y-4">
                <p class="text-sm text-slate-600">
                    Vas a anular el recibo
                    <span class="font-semibold text-slate-900">{{ aAnular.numero }}</span>
                    por <span class="font-semibold text-slate-900">{{ soles(aAnular.total) }}</span>
                    ({{ aAnular.caja }}). Sus pagos se descuentan de la caja y sus platos vuelven a quedar
                    pendientes de cobro. Si la cuenta estaba pagada, vuelve a estar por cobrar.
                </p>

                <VForm id="form-anular" :key="formKey" @submit="confirmarAnular">
                    <VInput
                        label="Motivo de la anulación"
                        name="motivo"
                        rules="required|min:5"
                        v-model="form.motivo"
                        :server-error="form.errors.motivo"
                    />
                </VForm>
            </div>

            <template #footer>
                <VButton variant="secondary" @click="mostrarAnular = false">Cancelar</VButton>
                <VButton variant="danger" type="submit" form="form-anular" :disabled="form.processing">
                    Anular recibo
                </VButton>
            </template>
        </VModal>
    </AppLayout>
</template>
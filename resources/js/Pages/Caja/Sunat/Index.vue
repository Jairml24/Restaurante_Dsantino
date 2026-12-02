<script setup>
    import { ref, computed, watch } from "vue";
    import { useForm, router } from "@inertiajs/vue3";
    import { CheckCircle2, Undo2, MessageCircle } from "lucide-vue-next";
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
        pendientes_antes: { type: Number, default: 0 },
        primera_pendiente: { type: String, default: null },
        limite_alcanzado: { type: Boolean, default: false },
    });

    const { can } = usePermisos();

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;

    const esc = (s) =>
        String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);

    // ---------- Resumen ----------
    const pendientes = computed(() => props.comprobantes.filter((c) => !c.enviado));
    const montoPendiente = computed(() => pendientes.value.reduce((n, c) => n + Math.round(Number(c.total) * 100), 0) / 100);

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

    function verPendientesAnteriores() {
        desde.value = props.primera_pendiente;
    }

    watch([desde, hasta], ([d, h]) => {
        if (!d || !h) return;
        if (d === props.filtros.desde && h === props.filtros.hasta) return;

        router.get(
            route("sunat.index"),
            { desde: d, hasta: h },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ["comprobantes", "filtros", "pendientes_antes", "primera_pendiente", "limite_alcanzado"],
            }
        );
    });

    // ---------- Tabla ----------
    const celdaTipo = (p) =>
        p.value === "Factura"
            ? '<span class="rounded-full bg-violet-100 px-2.5 py-0.5 text-xs font-semibold text-violet-700">Factura</span>'
            : '<span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-700">Boleta</span>';

    const celdaDocumento = (p) => {
        const f = p.data;
        if (!f.documento) return '<span class="text-gray-400">—</span>';
        return `<span class="font-mono text-gray-900">${esc(f.documento)}</span> <span class="text-xs text-gray-400">${f.tipo === "Factura" ? "RUC" : "DNI"}</span>`;
    };

    const celdaEstado = (p) =>
        p.data.enviado
            ? '<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Declarado</span>'
            : '<span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Pendiente de envío</span>';

    const celdaSunat = (p) => {
        const f = p.data;
        if (!f.enviado) return '<span class="text-gray-300">—</span>';
        const num = f.sunat_comprobante
            ? `<span class="font-mono font-semibold text-gray-900">${esc(f.sunat_comprobante)}</span>`
            : '<span class="text-gray-400">sin número</span>';
        return `${num} <span class="text-xs text-gray-400">${esc(f.enviado_at)} · ${esc(f.enviado_por)}</span>`;
    };

    const columnas = [
        { field: "numero", headerName: "Recibo", width: 140 },
        { field: "fecha_hora", headerName: "Fecha", width: 150 },
        { field: "tipo", headerName: "Tipo", width: 110, cellRenderer: celdaTipo },
        { field: "documento", headerName: "RUC / DNI", width: 170, cellRenderer: celdaDocumento },
        { field: "cliente", headerName: "Razón social / Nombre", flex: 1.3, minWidth: 200 },
        { field: "telefono", headerName: "Teléfono", width: 130 },
        { field: "total", headerName: "Total", width: 110, valueFormatter: (p) => soles(p.value) },
        { field: "enviado", headerName: "Estado", width: 190, cellRenderer: celdaEstado },
        { field: "sunat_comprobante", headerName: "Comprobante SUNAT", flex: 1.4, minWidth: 260, cellRenderer: celdaSunat },
    ];

    const acciones = [
        {
            key: "marcar",
            label: "Marcar como declarado",
            icono: CheckCircle2,
            color: "success",
            visible: (fila) => !fila.enviado && can("sunat.marcar"),
        },
        {
            key: "desmarcar",
            label: "Volver a pendiente",
            icono: Undo2,
            color: "warning",
            visible: (fila) => fila.enviado && can("sunat.marcar"),
        },
        {
            key: "whatsapp",
            label: "Enviar por WhatsApp",
            icono: MessageCircle,
            color: "success",
            visible: (fila) => fila.enviado && !!fila.telefono,
        },
    ];

        function alAccion(key, fila) {
        if (key === "marcar") abrirMarcar(fila);
        if (key === "desmarcar") abrirDesmarcar(fila);
        if (key === "whatsapp") enviarWhatsapp(fila);
    }

    // ---------- WhatsApp ----------
    const NOMBRE_NEGOCIO = "D' SANTINO RESTAURANT";

    // Deja solo dígitos; un celular peruano de 9 dígitos lleva el 51 delante
    function numeroWhatsapp(tel) {
        const d = String(tel ?? "").replace(/\D/g, "");
        return d.length === 9 ? `51${d}` : d;
    }

    function enviarWhatsapp(fila) {
        const comprobante = fila.sunat_comprobante
            ? `Su comprobante ya fue emitido, es el siguiente: ${fila.sunat_comprobante}`
            : "Su comprobante ya fue emitido.";

        const mensaje = `${comprobante}\n\n¡Gracias por su preferencia! Vuelva pronto.\n${NOMBRE_NEGOCIO}`;

        window.open(
            `https://wa.me/${numeroWhatsapp(fila.telefono)}?text=${encodeURIComponent(mensaje)}`,
            "_blank"
        );
    }

    // ---------- Marcar ----------
    const mostrarMarcar = ref(false);
    const seleccionado = ref(null);
    const formKey = ref(0);
    const form = useForm({ sunat_comprobante: "" });

    function abrirMarcar(fila) {
        seleccionado.value = fila;
        form.reset();
        form.clearErrors();
        formKey.value++;
        mostrarMarcar.value = true;
    }

    function confirmarMarcar() {
        form.post(route("sunat.marcar", seleccionado.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarMarcar.value = false),
        });
    }

    // ---------- Desmarcar ----------
    const mostrarDesmarcar = ref(false);
    const procesando = ref(false);

    function abrirDesmarcar(fila) {
        seleccionado.value = fila;
        mostrarDesmarcar.value = true;
    }

    function confirmarDesmarcar() {
        procesando.value = true;
        router.post(
            route("sunat.desmarcar", seleccionado.value.id),
            {},
            {
                preserveScroll: true,
                onSuccess: () => (mostrarDesmarcar.value = false),
                onFinish: () => (procesando.value = false),
            }
        );
    }
</script>

<template>
    <AppLayout title="SUNAT · Boletas y facturas">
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

            <p class="pb-2 text-sm text-gray-600">
                <b class="text-amber-700">{{ pendientes.length }}</b> pendiente(s) por
                <b>{{ soles(montoPendiente) }}</b>
                · {{ comprobantes.length }} en el rango
            </p>
        </div>

        <div
            v-if="pendientes_antes > 0"
            class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-800"
        >
            <span>Hay {{ pendientes_antes }} boleta(s)/factura(s) pendientes de días anteriores a este rango.</span>
            <button type="button" class="underline" @click="verPendientesAnteriores">Verlas</button>
        </div>

        <p
            v-if="limite_alcanzado"
            class="mb-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-800"
        >
            Se muestran solo los primeros 1000 recibos del rango. Acorta el rango para ver el resto.
        </p>

        <VTable
            :datos="comprobantes"
            :columnas="columnas"
            :acciones="acciones"
            filtros
            archivo="sunat-boletas-facturas.csv"
            altura="calc(100vh - 230px)"
            @accion="alAccion"
        />

        <!-- Marcar como declarado -->
        <VModal v-model="mostrarMarcar" size="md" title="Marcar como declarado en SUNAT">
            <div v-if="seleccionado" class="space-y-4">
                <div class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm">
                    <p class="font-bold text-gray-900">
                        {{ seleccionado.tipo }} · Recibo {{ seleccionado.numero }} · {{ soles(seleccionado.total) }}
                    </p>
                    <p v-if="seleccionado.documento" class="text-gray-600">
                        {{ seleccionado.tipo === "Factura" ? "RUC" : "DNI" }} {{ seleccionado.documento }}
                    </p>
                    <p v-if="seleccionado.cliente" class="text-gray-600">{{ seleccionado.cliente }}</p>
                </div>

                <VForm id="form-marcar" :key="formKey" @submit="confirmarMarcar">
                    <VInput
                        label="Serie y correlativo generado en SUNAT (opcional)"
                        name="sunat_comprobante"
                        placeholder="Ej. B001-123 o F001-45"
                        rules="max:30"
                        v-model="form.sunat_comprobante"
                        :server-error="form.errors.sunat_comprobante"
                    />
                </VForm>
            </div>

            <template #footer>
                <VButton variant="secondary" @click="mostrarMarcar = false">Cancelar</VButton>
                <VButton variant="success" type="submit" form="form-marcar" :disabled="form.processing">
                    Marcar como declarado
                </VButton>
            </template>
        </VModal>

        <!-- Volver a pendiente -->
        <VModal v-model="mostrarDesmarcar" size="md" title="Volver a pendiente">
            <p v-if="seleccionado" class="text-sm text-slate-600">
                El recibo <span class="font-semibold text-slate-900">{{ seleccionado.numero }}</span> volverá a
                <b>pendiente de envío</b> y se borrará el comprobante de SUNAT registrado
                <span v-if="seleccionado.sunat_comprobante">({{ seleccionado.sunat_comprobante }})</span>.
            </p>

            <template #footer>
                <VButton variant="secondary" @click="mostrarDesmarcar = false">Cancelar</VButton>
                <VButton variant="warning" :disabled="procesando" @click="confirmarDesmarcar">
                    Volver a pendiente
                </VButton>
            </template>
        </VModal>
    </AppLayout>
</template>
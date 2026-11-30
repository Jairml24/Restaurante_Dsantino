<script setup>
    import { ref, computed, watch } from "vue";
    import { router } from "@inertiajs/vue3";
    import { Plus, Trash2 } from "lucide-vue-next";
    import VButton from "@/Components/VButton.vue";
    import VInput from "@/Components/VInput.vue";
    import VSelect from "@/Components/VSelect.vue";
    import VModal from "@/Components/VModal.vue";

    const props = defineProps({
        modelValue: { type: Boolean, default: false },
        cuentaId: { type: Number, required: true },
        total: { type: Number, required: true },
        items: { type: Array, default: () => [] },
        mesa: { type: String, default: "" },
        sala: { type: String, default: "" },
        medios: { type: Array, default: () => [] },
        turnoAbierto: { type: Boolean, default: false },
    });

    const emit = defineEmits(["update:modelValue"]);

    // ---------- Utilidades (todo en céntimos para no arrastrar decimales) ----------
    const aCent = (v) => {
        const n = parseFloat(String(v ?? "").replace(",", "."));
        return Number.isFinite(n) ? Math.round(n * 100) : 0;
    };
    const soles = (c) => `S/ ${(c / 100).toFixed(2)}`;

    const unidades = computed(() => props.items.reduce((n, i) => n + i.cantidad, 0));
    const detalleAbierto = ref(false); // solo se usa en celular

    // ---------- Comprobante solicitado ----------
    const tipos = [
        { valor: "ticket", etiqueta: "Ticket" },
        { valor: "boleta", etiqueta: "Boleta" },
        { valor: "factura", etiqueta: "Factura" },
    ];

    const tipo = ref("ticket");
    const cliente = ref("");
    const documento = ref("");
    const telefono = ref("");

    // Solo números en DNI / RUC; al cambiar de tipo se limpia
    watch(documento, (v) => {
        const limpio = String(v).replace(/\D/g, "");
        if (limpio !== v) documento.value = limpio;
    });
    watch(tipo, () => (documento.value = ""));

    const documentoValido = computed(() => {
        if (tipo.value === "factura") return /^\d{11}$/.test(documento.value);
        if (tipo.value === "boleta") return documento.value === "" || /^\d{8}$/.test(documento.value);
        return true;
    });

    // ---------- Líneas de pago ----------
    const lineas = ref([]);
    const procesando = ref(false);
    const errorMsg = ref("");

    const esEfectivo = (l) => props.medios.find((m) => String(m.id) === l.medio)?.es_efectivo === true;

    function iniciar() {
        const efectivo = props.medios.find((m) => m.es_efectivo) ?? props.medios[0];
        lineas.value = [
            { medio: efectivo ? String(efectivo.id) : "", monto: Number(props.total).toFixed(2), recibido: "" },
        ];
        errorMsg.value = "";
        detalleAbierto.value = false;
        tipo.value = "ticket";
        cliente.value = "";
        documento.value = "";
        telefono.value = "";
    }

    watch(
        () => props.modelValue,
        (abierto) => abierto && iniciar()
    );

    const totalC = computed(() => aCent(props.total));
    const pagadoC = computed(() => lineas.value.reduce((n, l) => n + aCent(l.monto), 0));
    const faltaC = computed(() => totalC.value - pagadoC.value);

    // Efectivo recibido: vacío = recibió justo el monto
    const recibidoC = (l) => (l.recibido === "" ? aCent(l.monto) : aCent(l.recibido));
    const vueltoC = (l) => (esEfectivo(l) ? Math.max(0, recibidoC(l) - aCent(l.monto)) : 0);
    const vueltoTotalC = computed(() => lineas.value.reduce((n, l) => n + vueltoC(l), 0));

    const lineaValida = (l) =>
        l.medio !== "" && aCent(l.monto) > 0 && (!esEfectivo(l) || recibidoC(l) >= aCent(l.monto));

    const puedeCobrar = computed(
        () =>
            props.turnoAbierto &&
            !procesando.value &&
            lineas.value.length > 0 &&
            faltaC.value === 0 &&
            lineas.value.every(lineaValida) &&
            documentoValido.value
    );

    // Un medio no se repite en dos líneas
    const opcionesMedio = (l) =>
        props.medios
            .filter((m) => String(m.id) === l.medio || !lineas.value.some((x) => x.medio === String(m.id)))
            .map((m) => ({ value: String(m.id), label: m.nombre }));

    const hayMediosLibres = computed(() =>
        props.medios.some((m) => !lineas.value.some((x) => x.medio === String(m.id)))
    );

    function agregarLinea() {
        const libre = props.medios.find((m) => !lineas.value.some((x) => x.medio === String(m.id)));
        if (!libre) return;
        lineas.value.push({
            medio: String(libre.id),
            monto: faltaC.value > 0 ? (faltaC.value / 100).toFixed(2) : "",
            recibido: "",
        });
    }

    function quitarLinea(i) {
        if (lineas.value.length > 1) lineas.value.splice(i, 1);
    }

    const billetes = [10, 20, 50, 100, 200];
    const billetesPara = (l) => billetes.filter((b) => b * 100 >= aCent(l.monto));

    // ---------- Cobrar ----------
    function cobrar() {
        if (!puedeCobrar.value) return;

        procesando.value = true;
        errorMsg.value = "";

        const conDatos = tipo.value !== "ticket";

        router.post(
            route("salon.cobrar", props.cuentaId),
            {
                pagos: lineas.value.map((l) => ({
                    medio_pago_id: l.medio,
                    monto: String(l.monto).replace(",", "."),
                    recibido: esEfectivo(l) && l.recibido !== "" ? String(l.recibido).replace(",", ".") : null,
                })),
                cliente: cliente.value.trim() || null,
                tipo_solicitado: tipo.value,
                documento: conDatos ? documento.value || null : null,
                telefono: conDatos ? telefono.value.trim() || null : null,
            },
            {
                preserveScroll: true,
                onError: (errores) => (errorMsg.value = Object.values(errores)[0] ?? "No se pudo cobrar."),
                onFinish: () => (procesando.value = false),
            }
        );
    }
</script>

<template>
    <VModal
        :model-value="modelValue"
        size="xl"
        title="Cobrar cuenta"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="space-y-4">
            <p
                v-if="!turnoAbierto"
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-800"
            >
                No tienes un turno de caja abierto. Ábrelo en <b>Caja → Turno actual</b> para poder cobrar.
            </p>

            <div class="grid gap-5 lg:grid-cols-[320px_1fr]">
                <!-- ============ Izquierda: la cuenta ============ -->
                <aside class="space-y-3 lg:sticky lg:top-0 lg:self-start">
                    <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    {{ sala }}
                                </p>
                                <p class="truncate text-lg font-extrabold text-gray-900">Mesa {{ mesa }}</p>
                            </div>
                            <button
                                type="button"
                                class="shrink-0 text-xs font-semibold text-primary-700 underline lg:hidden"
                                @click="detalleAbierto = !detalleAbierto"
                            >
                                {{ detalleAbierto ? "Ocultar detalle" : `Ver detalle (${unidades})` }}
                            </button>
                        </div>

                        <ul
                            class="mt-3 max-h-64 divide-y divide-gray-200 overflow-y-auto text-sm lg:block"
                            :class="detalleAbierto ? 'block' : 'hidden'"
                        >
                            <li v-for="i in items" :key="i.id" class="flex justify-between gap-3 py-1.5">
                                <span class="min-w-0 text-gray-800"><b>{{ i.cantidad }}×</b> {{ i.nombre }}</span>
                                <span class="shrink-0 font-semibold text-gray-900">{{ soles(aCent(i.subtotal)) }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="flex items-center justify-between rounded-2xl bg-gray-900 px-4 py-3 text-white">
                        <span class="text-sm font-medium opacity-80">Total a cobrar</span>
                        <span class="text-2xl font-extrabold">{{ soles(totalC) }}</span>
                    </div>

                    <div class="space-y-1 rounded-2xl border border-gray-200 bg-white px-4 py-3 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>Pagado</span>
                            <span class="font-semibold">{{ soles(pagadoC) }}</span>
                        </div>
                        <div class="flex justify-between font-semibold">
                            <span>{{ faltaC >= 0 ? "Falta" : "Sobra" }}</span>
                            <span :class="faltaC === 0 ? 'text-emerald-600' : 'text-red-600'">
                                {{ faltaC === 0 ? "Completo" : soles(Math.abs(faltaC)) }}
                            </span>
                        </div>
                        <div
                            v-if="vueltoTotalC > 0"
                            class="flex justify-between border-t border-gray-100 pt-1 text-base font-extrabold text-emerald-700"
                        >
                            <span>Vuelto</span>
                            <span>{{ soles(vueltoTotalC) }}</span>
                        </div>
                    </div>
                </aside>

                <!-- ============ Derecha: pasos ============ -->
                <div class="space-y-4">
                    <!-- 1. Comprobante -->
                    <section class="rounded-2xl border border-gray-200 bg-white p-4">
                        <h3 class="mb-3 flex items-center gap-2 text-sm font-bold text-gray-800">
                            <span
                                class="flex h-6 w-6 items-center justify-center rounded-full bg-primary-600 text-xs text-white"
                            >
                                1
                            </span>
                            Comprobante
                        </h3>

                        <div class="grid grid-cols-3 gap-2">
                            <button
                                v-for="t in tipos"
                                :key="t.valor"
                                type="button"
                                class="rounded-xl border-2 py-2 text-sm font-bold transition"
                                :class="
                                    tipo === t.valor
                                        ? 'border-primary-600 bg-primary-50 text-primary-700'
                                        : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300'
                                "
                                @click="tipo = t.valor"
                            >
                                {{ t.etiqueta }}
                            </button>
                        </div>

                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <VInput
                                class="sm:col-span-2"
                                :label="tipo === 'ticket' ? 'Cliente (opcional)' : 'Nombre o razón social (opcional)'"
                                name="cliente"
                                v-model="cliente"
                            />

                            <template v-if="tipo !== 'ticket'">
                                <VInput
                                    :label="tipo === 'factura' ? 'RUC' : 'DNI (opcional)'"
                                    name="documento"
                                    inputmode="numeric"
                                    :maxlength="tipo === 'factura' ? 11 : 8"
                                    v-model="documento"
                                />
                                <VInput
                                    label="Teléfono (opcional)"
                                    name="telefono"
                                    inputmode="tel"
                                    v-model="telefono"
                                />
                            </template>
                        </div>

                        <p v-if="tipo !== 'ticket' && !documentoValido" class="mt-2 text-xs font-semibold text-red-600">
                            {{ tipo === "factura" ? "El RUC debe tener 11 dígitos." : "El DNI debe tener 8 dígitos." }}
                        </p>
                    </section>

                    <!-- 2. Forma de pago -->
                    <section class="rounded-2xl border border-gray-200 bg-white p-4">
                        <h3 class="mb-3 flex items-center gap-2 text-sm font-bold text-gray-800">
                            <span
                                class="flex h-6 w-6 items-center justify-center rounded-full bg-primary-600 text-xs text-white"
                            >
                                2
                            </span>
                            Forma de pago
                        </h3>

                        <div class="space-y-3">
                            <div v-for="(l, i) in lineas" :key="i" class="rounded-xl border border-gray-200 bg-gray-50 p-3">
                                <div class="grid grid-cols-[1fr_120px_auto] items-end gap-2">
                                    <VSelect
                                        label="Medio"
                                        :name="`medio-${i}`"
                                        :options="opcionesMedio(l)"
                                        v-model="l.medio"
                                    />
                                    <VInput
                                        label="Monto"
                                        :name="`monto-${i}`"
                                        type="text"
                                        inputmode="decimal"
                                        placeholder="0.00"
                                        v-model="l.monto"
                                    />
                                    <button
                                        type="button"
                                        class="mb-0.5 flex h-10 w-10 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 hover:bg-red-50 disabled:opacity-40"
                                        :disabled="lineas.length === 1"
                                        @click="quitarLinea(i)"
                                    >
                                        <Trash2 :size="16" />
                                    </button>
                                </div>

                                <!-- Solo efectivo: recibido y vuelto -->
                                <div v-if="esEfectivo(l)" class="mt-3 space-y-2">
                                    <VInput
                                        label="Efectivo recibido (vacío = justo)"
                                        :name="`recibido-${i}`"
                                        type="text"
                                        inputmode="decimal"
                                        placeholder="0.00"
                                        v-model="l.recibido"
                                    />
                                    <div class="flex flex-wrap gap-1.5">
                                        <button
                                            type="button"
                                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 active:bg-gray-100"
                                            @click="l.recibido = ''"
                                        >
                                            Exacto
                                        </button>
                                        <button
                                            v-for="b in billetesPara(l)"
                                            :key="b"
                                            type="button"
                                            class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 active:bg-gray-100"
                                            @click="l.recibido = String(b)"
                                        >
                                            {{ b }}
                                        </button>
                                    </div>
                                    <p v-if="recibidoC(l) < aCent(l.monto)" class="text-xs font-semibold text-red-600">
                                        Lo recibido es menor al monto.
                                    </p>
                                    <p v-else-if="vueltoC(l) > 0" class="text-sm font-bold text-emerald-700">
                                        Vuelto: {{ soles(vueltoC(l)) }}
                                    </p>
                                </div>
                            </div>

                            <button
                                v-if="hayMediosLibres"
                                type="button"
                                class="inline-flex items-center gap-1.5 text-sm font-semibold text-gray-700 hover:text-gray-900"
                                @click="agregarLinea"
                            >
                                <Plus :size="16" /> Agregar medio de pago
                            </button>
                        </div>
                    </section>

                    <p v-if="errorMsg" class="text-sm font-semibold text-red-600">{{ errorMsg }}</p>
                </div>
            </div>
        </div>

        <template #footer>
            <VButton variant="secondary" @click="emit('update:modelValue', false)">Cancelar</VButton>
            <VButton variant="success" :disabled="!puedeCobrar" @click="cobrar">
                Cobrar {{ soles(totalC) }}
            </VButton>
        </template>
    </VModal>
</template>
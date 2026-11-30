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
            lineas.value.every(lineaValida)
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

        router.post(
            route("salon.cobrar", props.cuentaId),
            {
                pagos: lineas.value.map((l) => ({
                    medio_pago_id: l.medio,
                    monto: String(l.monto).replace(",", "."),
                    recibido: esEfectivo(l) && l.recibido !== "" ? String(l.recibido).replace(",", ".") : null,
                })),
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
        size="md"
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

            <div class="flex items-center justify-between rounded-xl bg-gray-900 px-4 py-3 text-white">
                <span class="text-sm font-medium opacity-80">Total a cobrar</span>
                <span class="text-2xl font-extrabold">{{ soles(totalC) }}</span>
            </div>

            <!-- Líneas de pago -->
            <div class="space-y-3">
                <div v-for="(l, i) in lineas" :key="i" class="rounded-xl border border-gray-200 p-3">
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
                            class="mb-0.5 flex h-10 w-10 items-center justify-center rounded-lg border border-red-200 text-red-600 hover:bg-red-50 disabled:opacity-40"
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

            <!-- Resumen -->
            <div class="space-y-1 rounded-xl bg-gray-50 px-4 py-3 text-sm">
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
                <div v-if="vueltoTotalC > 0" class="flex justify-between text-base font-extrabold text-emerald-700">
                    <span>Vuelto a entregar</span>
                    <span>{{ soles(vueltoTotalC) }}</span>
                </div>
            </div>

            <p v-if="errorMsg" class="text-sm font-semibold text-red-600">{{ errorMsg }}</p>
        </div>

        <template #footer>
            <VButton variant="secondary" @click="emit('update:modelValue', false)">Cancelar</VButton>
            <VButton variant="success" :disabled="!puedeCobrar" @click="cobrar">
                Cobrar {{ soles(totalC) }}
            </VButton>
        </template>
    </VModal>
</template>
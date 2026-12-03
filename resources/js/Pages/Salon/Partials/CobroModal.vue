<script setup>
    import { ref, computed, watch } from "vue";
    import { router } from "@inertiajs/vue3";
    import { Check, Minus, Plus, Trash2 } from "lucide-vue-next";
    import VButton from "@/Components/VButton.vue";
    import VInput from "@/Components/VInput.vue";
    import VSelect from "@/Components/VSelect.vue";
    import VModal from "@/Components/VModal.vue";

    const props = defineProps({
        modelValue: { type: Boolean, default: false },
        cuentaId: { type: Number, required: true },
        total: { type: Number, required: true }, // saldo pendiente de la cuenta
        pagado: { type: Number, default: 0 }, // lo ya cobrado en esta cuenta
        items: { type: Array, default: () => [] }, // platos pendientes de cobro
        itemsPagados: { type: Array, default: () => [] }, // platos ya cobrados (bloqueados)
        mesa: { type: String, default: "" },
        sala: { type: String, default: "" },
        medios: { type: Array, default: () => [] },
        turnoAbierto: { type: Boolean, default: false },
        delivery: { type: Boolean, default: false }, // un solo medio de pago, sin dividir
        envio: { type: Number, default: 0 }, // costo de envío incluido en el total
        clienteInicial: { type: String, default: "" },
        telefonoInicial: { type: String, default: "" },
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

    // ---------- Forma de cobro: toda la cuenta, por platos o por monto ----------
    const modos = [
        { valor: "toda", etiqueta: "Toda la cuenta" },
        { valor: "platos", etiqueta: "Por platos" },
        { valor: "monto", etiqueta: "Por monto" },
    ];

    const modo = ref("toda");
    const seleccion = ref({}); // id del plato => unidades elegidas
    const montoParcial = ref("");

    const saldoC = computed(() => aCent(props.total));

    // Por platos
    const cantSel = (i) => seleccion.value[i.id] ?? 0;

    function alternarPlato(i) {
        seleccion.value = { ...seleccion.value, [i.id]: cantSel(i) > 0 ? 0 : i.cantidad };
    }

    function cambiarCant(i, delta) {
        const n = Math.min(i.cantidad, Math.max(0, cantSel(i) + delta));
        seleccion.value = { ...seleccion.value, [i.id]: n };
    }

    function elegirTodos() {
        seleccion.value = Object.fromEntries(props.items.map((i) => [i.id, i.cantidad]));
    }

    function limpiarSeleccion() {
        seleccion.value = {};
    }

    const seleccionadoC = computed(() =>
        props.items.reduce((n, i) => n + aCent(i.precio_unitario) * cantSel(i), 0)
    );
    const hayPlatosElegidos = computed(() => props.items.some((i) => cantSel(i) > 0));

    // Por monto: partes iguales; la última parte paga lo que quede (incluye el céntimo sobrante)
    const partes = [2, 3, 4];
    const parteC = (n) => Math.floor(saldoC.value / n);

    function dividir(n) {
        montoParcial.value = (parteC(n) / 100).toFixed(2);
    }

    function cobrarResto() {
        montoParcial.value = (saldoC.value / 100).toFixed(2);
    }

    // Lo que se cobra ahora
    const cobrarC = computed(() => {
        if (modo.value === "platos") return seleccionadoC.value;
        if (modo.value === "monto") return aCent(montoParcial.value);
        return saldoC.value;
    });

    const montoValido = computed(() => {
        if (modo.value === "platos") return hayPlatosElegidos.value && cobrarC.value <= saldoC.value;
        if (modo.value === "monto") return cobrarC.value > 0 && cobrarC.value <= saldoC.value;
        return cobrarC.value > 0;
    });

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

        // Solo números en DNI / RUC / teléfono; al cambiar de tipo se limpia el documento
    watch(documento, (v) => {
        const limpio = String(v).replace(/\D/g, "");
        if (limpio !== v) documento.value = limpio;
    });
    watch(telefono, (v) => {
        const limpio = String(v).replace(/\D/g, "");
        if (limpio !== v) telefono.value = limpio;
    });
    watch(tipo, () => (documento.value = ""));

    // Boleta: DNI (8) y teléfono (9) obligatorios. Factura: RUC (11) obligatorio, teléfono opcional pero de 9.
    const documentoValido = computed(() => {
        if (tipo.value === "factura") return /^\d{11}$/.test(documento.value);
        if (tipo.value === "boleta") return /^\d{8}$/.test(documento.value);
        return true;
    });

    const telefonoValido = computed(() => {
        if (tipo.value === "boleta") return /^\d{9}$/.test(telefono.value);
        if (tipo.value === "factura") return telefono.value === "" || /^\d{9}$/.test(telefono.value);
        return true;
    });

    // Solo se avisa cuando ya escribieron algo incompleto (vacío = el botón queda bloqueado, sin mensaje)
    const errorDocumento = computed(() => {
        if (tipo.value === "ticket" || documento.value === "" || documentoValido.value) return "";
        return tipo.value === "factura" ? "El RUC debe tener 11 dígitos." : "El DNI debe tener 8 dígitos.";
    });

    const errorTelefono = computed(() => {
        if (tipo.value === "ticket" || telefono.value === "" || telefonoValido.value) return "";
        return "El teléfono debe tener 9 dígitos.";
    });

    // ---------- Líneas de pago ----------
    const lineas = ref([]);
    const procesando = ref(false);
    const errorMsg = ref("");

    const esEfectivo = (l) => props.medios.find((m) => String(m.id) === l.medio)?.es_efectivo === true;

    function iniciar() {
        const efectivo = props.medios.find((m) => m.es_efectivo) ?? props.medios[0];
        modo.value = "toda";
        seleccion.value = {};
        montoParcial.value = "";
        lineas.value = [
            { medio: efectivo ? String(efectivo.id) : "", monto: Number(props.total).toFixed(2), recibido: "" },
        ];
        errorMsg.value = "";
        detalleAbierto.value = false;
        tipo.value = "ticket";
        cliente.value = props.clienteInicial ?? "";
        documento.value = "";
        telefono.value = String(props.telefonoInicial ?? "").replace(/\D/g, "");
    }

    watch(
        () => props.modelValue,
        (abierto) => abierto && iniciar()
    );

    // Al cambiar de forma de cobro se limpia lo elegido
    watch(modo, () => {
        seleccion.value = {};
        montoParcial.value = "";
    });

    // Con una sola línea de pago, su monto sigue a lo que se cobra
    watch(cobrarC, (c) => {
        if (lineas.value.length === 1) lineas.value[0].monto = c > 0 ? (c / 100).toFixed(2) : "";
    });

    const pagadoC = computed(() => lineas.value.reduce((n, l) => n + aCent(l.monto), 0));
    const faltaC = computed(() => cobrarC.value - pagadoC.value);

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
            montoValido.value &&
            lineas.value.length > 0 &&
            faltaC.value === 0 &&
            lineas.value.every(lineaValida) &&
            documentoValido.value &&
            telefonoValido.value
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

        const datos = {
            modo: modo.value,
            pagos: lineas.value.map((l) => ({
                medio_pago_id: l.medio,
                monto: String(l.monto).replace(",", "."),
                recibido: esEfectivo(l) && l.recibido !== "" ? String(l.recibido).replace(",", ".") : null,
            })),
            cliente: cliente.value.trim() || null,
            tipo_solicitado: tipo.value,
            documento: conDatos ? documento.value || null : null,
            telefono: conDatos ? telefono.value.trim() || null : null,
        };

        if (modo.value === "platos") {
            datos.items = props.items
                .filter((i) => cantSel(i) > 0)
                .map((i) => ({ id: i.id, cantidad: cantSel(i) }));
        }

        if (modo.value === "monto") {
            datos.monto = String(montoParcial.value).replace(",", ".");
        }

        router.post(route("salon.cobrar", props.cuentaId), datos, {
            preserveScroll: true,
            onError: (errores) => (errorMsg.value = Object.values(errores)[0] ?? "No se pudo cobrar."),
            onFinish: () => (procesando.value = false),
        });
    }
</script>

<template>
    <VModal
        :model-value="modelValue"
        size="xl"
        :title="delivery ? 'Cobrar delivery' : 'Cobrar cuenta'"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="space-y-4">
            <p
                v-if="!turnoAbierto"
                class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-800"
            >
                No tienes un turno de caja abierto. Ábrelo en <b>Caja → Turno actual</b> para poder cobrar.
            </p>

            <!-- Forma de cobro (en delivery siempre se cobra completo) -->
            <div v-if="!delivery" class="grid grid-cols-3 gap-2">
                <button
                    v-for="m in modos"
                    :key="m.valor"
                    type="button"
                    class="rounded-xl border-2 py-2 text-sm font-bold transition"
                    :class="
                        modo === m.valor
                            ? 'border-primary-600 bg-primary-50 text-primary-700'
                            : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300'
                    "
                    @click="modo = m.valor"
                >
                    {{ m.etiqueta }}
                </button>
            </div>

            <div class="grid gap-5 lg:grid-cols-[320px_1fr]">
                <!-- ============ Izquierda: la cuenta ============ -->
                <aside class="space-y-3 lg:sticky lg:top-0 lg:self-start">
                    <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    {{ delivery ? "Delivery" : sala }}
                                </p>
                                <p class="truncate text-lg font-extrabold text-gray-900">
                                    {{ delivery ? "Pedido" : `Mesa ${mesa}` }}
                                </p>
                            </div>
                            <button
                                v-if="modo !== 'platos'"
                                type="button"
                                class="shrink-0 text-xs font-semibold text-primary-700 underline lg:hidden"
                                @click="detalleAbierto = !detalleAbierto"
                            >
                                {{ detalleAbierto ? "Ocultar detalle" : `Ver detalle (${unidades})` }}
                            </button>
                        </div>

                        <div v-if="modo === 'platos'" class="mt-2 flex gap-3 text-xs font-semibold">
                            <button type="button" class="text-primary-700 underline" @click="elegirTodos">
                                Elegir todos
                            </button>
                            <button type="button" class="text-gray-600 underline" @click="limpiarSeleccion">
                                Limpiar
                            </button>
                        </div>

                        <ul
                            class="mt-3 divide-y divide-gray-200 overflow-y-auto text-sm lg:block"
                            :class="[
                                modo === 'platos' ? 'max-h-80' : 'max-h-64',
                                detalleAbierto || modo === 'platos' ? 'block' : 'hidden',
                            ]"
                        >
                            <!-- Pendientes de cobro -->
                            <li v-for="i in items" :key="i.id" class="py-1.5">
                                <div class="flex items-start justify-between gap-3">
                                    <label
                                        v-if="modo === 'platos'"
                                        class="flex min-w-0 flex-1 cursor-pointer items-start gap-2"
                                    >
                                        <input
                                            type="checkbox"
                                            class="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                            :checked="cantSel(i) > 0"
                                            @change="alternarPlato(i)"
                                        />
                                        <span class="min-w-0 text-gray-800"><b>{{ i.cantidad }}×</b> {{ i.nombre }}</span>
                                    </label>
                                    <span v-else class="min-w-0 text-gray-800"><b>{{ i.cantidad }}×</b> {{ i.nombre }}</span>
                                    <span class="shrink-0 font-semibold text-gray-900">{{ soles(aCent(i.subtotal)) }}</span>
                                </div>

                                <!-- Varias unidades: se elige cuántas se cobran -->
                                <div
                                    v-if="modo === 'platos' && i.cantidad > 1 && cantSel(i) > 0"
                                    class="mt-1 flex items-center gap-2 pl-6"
                                >
                                    <button
                                        type="button"
                                        class="flex h-7 w-7 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 active:bg-gray-100"
                                        @click="cambiarCant(i, -1)"
                                    >
                                        <Minus :size="14" />
                                    </button>
                                    <span class="text-xs font-semibold text-gray-700">{{ cantSel(i) }} de {{ i.cantidad }}</span>
                                    <button
                                        type="button"
                                        class="flex h-7 w-7 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 active:bg-gray-100 disabled:opacity-40"
                                        :disabled="cantSel(i) >= i.cantidad"
                                        @click="cambiarCant(i, 1)"
                                    >
                                        <Plus :size="14" />
                                    </button>
                                </div>
                            </li>

                            <!-- Costo de envío (delivery) -->
                            <li v-if="envio > 0" class="flex items-start justify-between gap-3 py-1.5">
                                <span class="min-w-0 text-gray-800">Costo de envío</span>
                                <span class="shrink-0 font-semibold text-gray-900">{{ soles(aCent(envio)) }}</span>
                            </li>

                            <!-- Ya cobrados: bloqueados -->
                            <li
                                v-for="p in itemsPagados"
                                :key="`p-${p.id}`"
                                class="flex items-start justify-between gap-3 py-1.5 text-gray-400"
                            >
                                <span class="flex min-w-0 items-start gap-2">
                                    <Check :size="14" class="mt-0.5 shrink-0 text-emerald-500" />
                                    <span class="min-w-0">
                                        <b>{{ p.cantidad }}×</b> {{ p.nombre }}
                                        <span class="block text-[11px]">Pagado · {{ p.comprobante }}</span>
                                    </span>
                                </span>
                                <span class="shrink-0 font-semibold">{{ soles(aCent(p.subtotal)) }}</span>
                            </li>
                        </ul>
                    </div>

                    <div class="flex items-center justify-between rounded-2xl bg-gray-900 px-4 py-3 text-white">
                        <span class="text-sm font-medium opacity-80">Total a cobrar</span>
                        <span class="text-2xl font-extrabold">{{ soles(cobrarC) }}</span>
                    </div>

                    <div
                        v-if="pagado > 0 || modo !== 'toda'"
                        class="space-y-1 rounded-2xl border border-gray-200 bg-white px-4 py-3 text-sm"
                    >
                        <div v-if="pagado > 0" class="flex justify-between text-gray-600">
                            <span>Ya pagado antes</span>
                            <span class="font-semibold">{{ soles(aCent(pagado)) }}</span>
                        </div>
                        <div class="flex justify-between text-gray-600">
                            <span>Saldo de la cuenta</span>
                            <span class="font-semibold">{{ soles(saldoC) }}</span>
                        </div>
                        <div v-if="modo !== 'toda'" class="flex justify-between font-semibold text-gray-800">
                            <span>Quedará pendiente</span>
                            <span>{{ soles(Math.max(0, saldoC - cobrarC)) }}</span>
                        </div>
                    </div>

                    <div class="space-y-1 rounded-2xl border border-gray-200 bg-white px-4 py-3 text-sm">
                        <div class="flex justify-between text-gray-600">
                            <span>Pagado ahora</span>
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
                    <!-- Por monto: cuánto paga esta persona -->
                    <section v-if="modo === 'monto'" class="rounded-2xl border border-gray-200 bg-white p-4">
                        <h3 class="mb-3 text-sm font-bold text-gray-800">Monto a cobrar</h3>

                        <VInput
                            label="Monto (S/)"
                            name="monto-parcial"
                            type="text"
                            inputmode="decimal"
                            placeholder="0.00"
                            v-model="montoParcial"
                        />

                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <button
                                v-for="n in partes"
                                :key="n"
                                type="button"
                                class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 active:bg-gray-100"
                                @click="dividir(n)"
                            >
                                ÷{{ n }} · {{ soles(parteC(n)) }}
                            </button>
                            <button
                                type="button"
                                class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 active:bg-gray-100"
                                @click="cobrarResto"
                            >
                                Todo el saldo
                            </button>
                        </div>

                        <p v-if="cobrarC > saldoC" class="mt-2 text-xs font-semibold text-red-600">
                            El monto supera el saldo de la cuenta ({{ soles(saldoC) }}).
                        </p>
                        <p v-else class="mt-2 text-xs text-gray-500">
                            Al dividir, la última persona paga lo que quede (incluye el céntimo sobrante).
                        </p>
                    </section>

                    <!-- Por platos: ayuda -->
                    <p
                        v-if="modo === 'platos' && !hayPlatosElegidos"
                        class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-2 text-sm text-gray-600"
                    >
                        Marca a la izquierda los platos que paga esta persona.
                    </p>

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
                                    :label="tipo === 'factura' ? 'RUC' : 'DNI'"
                                    name="documento"
                                    inputmode="numeric"
                                    :maxlength="tipo === 'factura' ? 11 : 8"
                                    v-model="documento"
                                    :server-error="errorDocumento || undefined"
                                />
                                <VInput
                                    :label="tipo === 'boleta' ? 'Teléfono' : 'Teléfono (opcional)'"
                                    name="telefono"
                                    inputmode="numeric"
                                    :maxlength="9"
                                    v-model="telefono"
                                    :server-error="errorTelefono || undefined"
                                />
                            </template>
                        </div>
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

                            <!-- En delivery se paga con un solo medio -->
                            <button
                                v-if="hayMediosLibres && !delivery"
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
                Cobrar {{ soles(cobrarC) }}
            </VButton>
        </template>
    </VModal>
</template>
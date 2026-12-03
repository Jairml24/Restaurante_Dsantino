<script setup>
    import { ref, computed } from "vue";
    import { Link, router, useForm, usePoll } from "@inertiajs/vue3";
    import { ArrowLeft, Minus, Plus, Trash2, MessageSquare, Send, Receipt, RotateCcw, Wallet, Printer, Truck, Pencil } from "lucide-vue-next";
    import CobroModal from "./Partials/CobroModal.vue";
    import DeliveryModal from "./Partials/DeliveryModal.vue";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";
    import VInput from "@/Components/VInput.vue";
    import VForm from "@/Components/VForm.vue";
    import VModal from "@/Components/VModal.vue";
    import VConfirm from "@/Components/VConfirm.vue";
    import { usePermisos } from "@/composables/usePermisos";

    const props = defineProps({
        cuenta: { type: Object, required: true },
        items: { type: Array, default: () => [] },
        total: { type: Number, default: 0 },
        carta: { type: Array, default: () => [] },
        medios: { type: Array, default: () => [] },
        turnoAbierto: { type: Boolean, default: false },
        itemsPagados: { type: Array, default: () => [] },
    });

    const { can } = usePermisos();
    const puedePedir = computed(() => can("salon.pedido") && props.cuenta.estado === "abierta");

    // Ve lo que agregan los demás (mozo, cajero) sin recargar
    usePoll(5000, { only: ["cuenta", "items", "itemsPagados", "total", "carta"] });

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;

    // ---------- Delivery ----------
    const esDelivery = computed(() => props.cuenta.tipo === "delivery");
    const mostrarDatosDelivery = ref(false);
    const subtotalProductos = computed(
        () => props.items.reduce((n, i) => n + Math.round(Number(i.subtotal) * 100), 0) / 100
    );

    // ---------- Vista en celular: Carta / Pedido ----------
    const vista = ref("carta");

    // ---------- Carta ----------
    const catId = ref(null);
    const catActual = computed(() => props.carta.find((c) => c.id === catId.value) ?? props.carta[0] ?? null);

    // Toques seguidos: se juntan y se mandan de uno en uno
    const porAgregar = {}; // clave ("prod-1" o "promo-3") -> unidades pendientes de enviar
    let enviandoAgregar = false;

    function agregar(producto) {
        if (!producto.disponible || !puedePedir.value) return;
        const clave = `${producto.promocion ? "promo" : "prod"}-${producto.id}`;
        porAgregar[clave] = (porAgregar[clave] ?? 0) + 1;
        vaciarCola();
    }

    function vaciarCola() {
        if (enviandoAgregar) return;

        const clave = Object.keys(porAgregar)[0];
        if (clave === undefined) return;

        const [tipo, id] = clave.split("-");
        const cantidad = Math.min(porAgregar[clave], 99);
        delete porAgregar[clave];
        enviandoAgregar = true;

        router.post(
            route("salon.items.store", props.cuenta.id),
            { [tipo === "promo" ? "promocion_id" : "producto_id"]: Number(id), cantidad },
            {
                preserveScroll: true,
                onFinish: () => {
                    enviandoAgregar = false;
                    vaciarCola();
                },
            }
        );
    }

    // ---------- Pedido ----------
    const pendientes = computed(() => props.items.filter((i) => i.estado === "pendiente"));
    const unidades = computed(() => props.items.reduce((n, i) => n + i.cantidad, 0));

    const cambiando = ref(false);
    const opcionesCambio = {
        preserveScroll: true,
        onStart: () => (cambiando.value = true),
        onFinish: () => (cambiando.value = false),
    };

    function cambiarCantidad(item, delta) {
        if (cambiando.value) return;

        const nueva = item.cantidad + delta;
        if (nueva < 1) return quitar(item);

        router.patch(route("salon.items.update", [props.cuenta.id, item.id]), { cantidad: nueva }, opcionesCambio);
    }

    function quitar(item) {
        if (cambiando.value) return;

        router.delete(route("salon.items.destroy", [props.cuenta.id, item.id]), opcionesCambio);
    }

    const enviando = ref(false);

    function enviar() {
        if (enviando.value) return;
        enviando.value = true;
        router.post(route("salon.enviar", props.cuenta.id), {}, {
            preserveScroll: true,
            onFinish: () => (enviando.value = false),
        });
    }

    // ---------- Nota para cocina ----------
    const notaForm = useForm({ observacion: "" });
    const mostrarNota = ref(false);
    const notaItem = ref(null);
    const notaKey = ref(0);

    function abrirNota(item) {
        notaItem.value = item;
        notaForm.defaults({ observacion: item.observacion ?? "" });
        notaForm.reset();
        notaForm.clearErrors();
        notaKey.value++;
        mostrarNota.value = true;
    }

    function guardarNota() {
        notaForm.patch(route("salon.items.update", [props.cuenta.id, notaItem.value.id]), {
            preserveScroll: true,
            onSuccess: () => (mostrarNota.value = false),
        });
    }

    // ---------- Anular (solo cuenta vacía) ----------
    const mostrarAnular = ref(false);
    const anulacion = useForm({});

    function confirmarAnular() {
        anulacion.post(route("salon.anular", props.cuenta.id), {
            onSuccess: () => (mostrarAnular.value = false),
        });
    }

    // ---------- Pedir la cuenta / volver a abrir / cobrar ----------
    const cambiandoEstado = ref(false);

    function cambiarEstado(nombreRuta) {
        router.post(route(nombreRuta, props.cuenta.id), {}, {
            preserveScroll: true,
            onStart: () => (cambiandoEstado.value = true),
            onFinish: () => (cambiandoEstado.value = false),
        });
    }

    function imprimirPrecuenta() {
        window.open(route("tickets.precuenta", props.cuenta.id), "_blank");
    }

    const mostrarCobro = ref(false);
</script>

<template>
    <AppLayout :title="esDelivery ? `Delivery #${cuenta.id}` : `Mesa ${cuenta.mesa}`">
        <div class="space-y-3">
            <!-- Cabecera -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <Link
                    :href="route(esDelivery ? 'delivery.index' : 'salon.index')"
                    class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-600 hover:text-gray-900"
                >
                    <ArrowLeft :size="16" /> {{ esDelivery ? "Delivery" : "Mapa" }}
                </Link>

                <VButton
                    v-if="items.length === 0 && can('salon.anular')"
                    variant="danger"
                    @click="mostrarAnular = true"
                >
                    Anular cuenta
                </VButton>
            </div>

            <div class="flex items-center justify-between rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-sm">
                <div class="min-w-0">
                    <p class="truncate text-xs font-medium uppercase tracking-wide text-gray-500">
                        {{ esDelivery ? "Delivery" : cuenta.sala }}
                    </p>
                    <h2 class="truncate text-xl font-bold text-gray-900">
                        {{ esDelivery ? `Pedido #${cuenta.id}` : `Mesa ${cuenta.mesa}` }}
                    </h2>
                    <p class="truncate text-xs text-gray-500">
                        #{{ cuenta.id }} · {{ cuenta.mozo }} · {{ cuenta.abierta_at }}
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-xs font-medium text-gray-500">
                        {{ cuenta.pagado > 0 ? "Saldo por cobrar" : "Total" }}
                    </p>
                    <p class="text-2xl font-extrabold text-gray-900">{{ soles(total) }}</p>
                    <p v-if="cuenta.pagado > 0" class="text-xs font-semibold text-emerald-700">
                        Ya pagado {{ soles(cuenta.pagado) }}
                    </p>
                </div>
            </div>

            <!-- Pestañas (solo celular) -->
            <div class="grid grid-cols-2 gap-2 lg:hidden">
                <button
                    type="button"
                    class="rounded-xl border py-2 text-sm font-semibold transition"
                    :class="vista === 'carta' ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-300 bg-white text-gray-700'"
                    @click="vista = 'carta'"
                >
                    Carta
                </button>
                <button
                    type="button"
                    class="rounded-xl border py-2 text-sm font-semibold transition"
                    :class="vista === 'pedido' ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-300 bg-white text-gray-700'"
                    @click="vista = 'pedido'"
                >
                    Pedido ({{ unidades }})
                </button>
            </div>

            <div class="grid gap-4 lg:grid-cols-[1fr_380px]">
                <!-- Carta -->
                <section :class="[vista === 'carta' ? 'block' : 'hidden', 'lg:block']">
                    <p
                        v-if="!carta.length"
                        class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-500 shadow-sm"
                    >
                        No hay productos activos. Créalos en <b>Maestros</b>.
                    </p>

                    <template v-else>
                        <div class="-mx-1 mb-3 flex gap-1.5 overflow-x-auto px-1 pb-1">
                            <button
                                v-for="c in carta"
                                :key="c.id"
                                type="button"
                                class="shrink-0 rounded-full border px-3.5 py-1.5 text-sm font-semibold transition"
                                :class="
                                    catActual?.id === c.id
                                        ? 'border-primary-600 bg-primary-600 text-white'
                                        : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                                "
                                @click="catId = c.id"
                            >
                                {{ c.nombre }}
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-4">
                            <button
                                v-for="p in catActual?.productos"
                                :key="p.promocion ? `promo-${p.id}` : `prod-${p.id}`"
                                type="button"
                                class="flex min-h-[92px] flex-col justify-between rounded-xl border-2 p-3 text-left shadow-sm transition"
                                :class="
                                    p.disponible
                                        ? 'border-gray-200 bg-white hover:border-primary-300 active:scale-[0.97]'
                                        : 'cursor-not-allowed border-gray-200 bg-gray-100 opacity-60'
                                "
                                :disabled="!p.disponible || !puedePedir"
                                @click="agregar(p)"
                            >
                                <span>
                                    <span class="block text-sm font-bold leading-snug text-gray-900">{{ p.nombre }}</span>
                                    <span
                                        v-if="p.promocion && p.descripcion"
                                        class="mt-0.5 block text-[11px] leading-snug text-gray-500"
                                    >
                                        {{ p.descripcion }}
                                    </span>
                                </span>
                                <span class="mt-1 flex items-end justify-between gap-1">
                                    <span class="text-base font-extrabold text-gray-900">{{ soles(p.precio) }}</span>
                                    <span
                                        v-if="!p.disponible"
                                        class="rounded-full bg-gray-300 px-2 py-0.5 text-[11px] font-semibold text-gray-700"
                                    >
                                        Agotado
                                    </span>
                                </span>
                            </button>
                        </div>
                    </template>
                </section>

                <!-- Pedido -->
                <section :class="[vista === 'pedido' ? 'block' : 'hidden', 'lg:block']">
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <!-- Datos de entrega (delivery cerrado) -->
                        <div
                            v-if="esDelivery && cuenta.estado === 'por_cobrar'"
                            class="mb-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 space-y-0.5">
                                    <p v-if="cuenta.delivery.cliente" class="font-bold">{{ cuenta.delivery.cliente }}</p>
                                    <p>Tel. {{ cuenta.delivery.telefono }}</p>
                                    <p>{{ cuenta.delivery.direccion }}</p>
                                </div>
                                <button
                                    v-if="can('delivery.crear')"
                                    type="button"
                                    class="flex shrink-0 items-center gap-1 rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-amber-800 active:bg-amber-100"
                                    @click="mostrarDatosDelivery = true"
                                >
                                    <Pencil :size="13" /> Editar
                                </button>
                            </div>
                        </div>

                        <h3 class="text-sm font-semibold text-gray-900">Pedido</h3>

                        <p v-if="!items.length" class="mt-3 text-sm text-gray-500">
                            Aún no hay productos. Toca los de la carta para agregarlos.
                        </p>

                        <ul v-else class="mt-2 divide-y divide-gray-100">
                            <li v-for="i in items" :key="i.id" class="py-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-semibold leading-snug text-gray-900">{{ i.nombre }}</p>
                                        <p class="text-xs text-gray-500">{{ soles(i.precio_unitario) }} c/u</p>
                                        <p v-if="i.detalle" class="text-xs text-gray-500">{{ i.detalle }}</p>
                                        <p v-if="i.observacion" class="mt-0.5 text-xs italic text-amber-700">
                                            “{{ i.observacion }}”
                                        </p>
                                    </div>
                                    <p class="shrink-0 font-bold text-gray-900">{{ soles(i.subtotal) }}</p>
                                </div>

                                <div class="mt-2 flex items-center justify-between gap-2">
                                    <!-- Sin enviar: se puede editar -->
                                    <template v-if="i.estado === 'pendiente' && puedePedir">
                                        <div class="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 active:bg-gray-100"
                                                @click="cambiarCantidad(i, -1)"
                                            >
                                                <Minus :size="16" />
                                            </button>
                                            <span class="w-8 text-center text-base font-bold">{{ i.cantidad }}</span>
                                            <button
                                                type="button"
                                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 active:bg-gray-100"
                                                @click="cambiarCantidad(i, 1)"
                                            >
                                                <Plus :size="16" />
                                            </button>
                                        </div>

                                        <div class="flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                class="flex h-9 items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-2.5 text-xs font-semibold text-gray-700 active:bg-gray-100"
                                                @click="abrirNota(i)"
                                            >
                                                <MessageSquare :size="14" />
                                                {{ i.observacion ? "Editar nota" : "Nota" }}
                                            </button>
                                            <button
                                                type="button"
                                                class="flex h-9 w-9 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 active:bg-red-50"
                                                @click="quitar(i)"
                                            >
                                                <Trash2 :size="16" />
                                            </button>
                                        </div>
                                    </template>

                                    <!-- Ya enviado -->
                                    <template v-else>
                                        <span class="text-sm font-semibold text-gray-700">x{{ i.cantidad }}</span>
                                        <span
                                            class="rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-semibold text-orange-700"
                                        >
                                            {{ i.estado === "enviado" ? "En cocina" : i.estado }}
                                        </span>
                                    </template>
                                </div>
                            </li>
                        </ul>

                        <div
                            v-if="esDelivery && cuenta.delivery.costo_envio > 0"
                            class="mt-3 flex items-center justify-between text-sm text-gray-600"
                        >
                            <span>Costo de envío</span>
                            <span class="font-semibold">{{ soles(cuenta.delivery.costo_envio) }}</span>
                        </div>

                        <div class="mt-3 flex items-center justify-between border-t border-gray-200 pt-3">
                            <span class="text-sm font-semibold text-gray-600">Total</span>
                            <span class="text-xl font-extrabold text-gray-900">{{ soles(total) }}</span>
                        </div>

                        <p
                            v-if="cuenta.estado === 'por_cobrar'"
                            class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-800"
                        >
                            Cuenta por cobrar: el pedido ya no admite cambios.
                        </p>

                        <VButton
                            v-if="puedePedir"
                            variant="success"
                            class="mt-3 inline-flex w-full items-center justify-center gap-2"
                            :disabled="!pendientes.length || enviando"
                            @click="enviar"
                        >
                            <Send :size="16" />
                            Enviar a cocina<template v-if="pendientes.length"> ({{ pendientes.length }})</template>
                        </VButton>

                        <p
                            v-if="items.length && pendientes.length && cuenta.estado === 'abierta'"
                            class="mt-2 text-center text-xs text-gray-500"
                        >
                            {{
                                esDelivery
                                    ? "Envía todo a cocina para poder cerrar el pedido."
                                    : "Envía todo a cocina para poder pedir la cuenta."
                            }}
                        </p>

                        <div v-if="items.length" class="mt-2 grid gap-2">
                            <!-- Delivery: cerrar pedido (todo enviado a cocina) pide los datos de entrega -->
                            <VButton
                                v-if="esDelivery && cuenta.estado === 'abierta' && !pendientes.length && can('delivery.crear')"
                                variant="primary"
                                class="inline-flex w-full items-center justify-center gap-2"
                                @click="mostrarDatosDelivery = true"
                            >
                                <Truck :size="16" /> Cerrar pedido
                            </VButton>

                            <!-- Mesa: pedir la cuenta (todo enviado a cocina) -->
                            <VButton
                                v-if="!esDelivery && cuenta.estado === 'abierta' && !pendientes.length && can('salon.pedido')"
                                variant="secondary"
                                class="inline-flex w-full items-center justify-center gap-2"
                                :disabled="cambiandoEstado"
                                @click="cambiarEstado('salon.pedir-cuenta')"
                            >
                                <Receipt :size="16" /> Pedir la cuenta
                            </VButton>

                            <!-- Pre-cuenta: solo cuando ya se pidió la cuenta / se cerró el pedido -->
                            <VButton
                                v-if="cuenta.estado === 'por_cobrar' && can('salon.pedido')"
                                variant="secondary"
                                class="inline-flex w-full items-center justify-center gap-2"
                                @click="imprimirPrecuenta"
                            >
                                <Printer :size="16" /> Imprimir pre-cuenta
                            </VButton>

                            <VButton
                                v-if="cuenta.estado === 'por_cobrar' && can('salon.pedido')"
                                variant="secondary"
                                class="inline-flex w-full items-center justify-center gap-2"
                                :disabled="cambiandoEstado"
                                @click="cambiarEstado('salon.reabrir')"
                            >
                                <RotateCcw :size="16" /> Volver a abrir el pedido
                            </VButton>

                            <VButton
                                v-if="can('salon.cobrar') && cuenta.estado === 'por_cobrar'"
                                variant="primary"
                                class="inline-flex w-full items-center justify-center gap-2"
                                @click="mostrarCobro = true"
                            >
                                <Wallet :size="16" /> Cobrar {{ soles(total) }}
                            </VButton>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <CobroModal
            v-model="mostrarCobro"
            :cuenta-id="cuenta.id"
            :total="total"
            :pagado="cuenta.pagado"
            :items="items"
            :items-pagados="itemsPagados"
            :mesa="cuenta.mesa"
            :sala="cuenta.sala"
            :medios="medios"
            :turno-abierto="turnoAbierto"
            :delivery="esDelivery"
            :envio="cuenta.delivery?.costo_envio ?? 0"
            :cliente-inicial="cuenta.delivery?.cliente ?? ''"
            :telefono-inicial="cuenta.delivery?.telefono ?? ''"
        />

        <!-- Datos de entrega y costo de envío -->
        <DeliveryModal
            v-if="esDelivery"
            v-model="mostrarDatosDelivery"
            :cuenta-id="cuenta.id"
            :productos="subtotalProductos"
            :datos="cuenta.delivery"
            :editando="cuenta.estado === 'por_cobrar'"
        />

        <!-- Nota para cocina -->
        <VModal v-model="mostrarNota" size="sm" :title="notaItem ? `Nota: ${notaItem.nombre}` : 'Nota'">
            <VForm id="form-nota" :key="notaKey" @submit="guardarNota" class="space-y-4">
                <VInput
                    label="Nota para cocina (sin cebolla, bien cocido...)"
                    name="observacion"
                    v-model="notaForm.observacion"
                    :server-error="notaForm.errors.observacion"
                />
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarNota = false">Cancelar</VButton>
                <VButton variant="success" type="submit" form="form-nota" :disabled="notaForm.processing">
                    Guardar
                </VButton>
            </template>
        </VModal>

        <!-- Anular cuenta vacía -->
        <VConfirm
            v-model="mostrarAnular"
            title="Anular cuenta"
            confirm-text="Anular"
            :loading="anulacion.processing"
            @confirm="confirmarAnular"
        >
            <template v-if="esDelivery">Se anulará este pedido de delivery.</template>
            <template v-else>
                Se anulará la cuenta de la mesa
                <span class="font-semibold text-slate-900">{{ cuenta.mesa }}</span>
                y quedará libre.
            </template>
            Solo se puede anular mientras no tenga productos.
        </VConfirm>
    </AppLayout>
</template>
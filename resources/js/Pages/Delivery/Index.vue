<script setup>
    import { ref, computed } from "vue";
    import { router, useForm, usePoll } from "@inertiajs/vue3";
    import { Plus, Phone, MapPin, Truck, PackageCheck, Undo2, Clock, Ban } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";
    import VForm from "@/Components/VForm.vue";
    import VInput from "@/Components/VInput.vue";
    import VModal from "@/Components/VModal.vue";
    import { usePermisos } from "@/composables/usePermisos";

    const props = defineProps({
        pedidos: { type: Array, required: true },
    });

    const { can } = usePermisos();

    // Se refresca solo cada 5 segundos
    usePoll(5000, { only: ["pedidos"] });

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;

    // ---------- Estados del pedido ----------
    const estados = {
        armando: { etiqueta: "Armando", tarjeta: "border-sky-300 bg-sky-50", insignia: "bg-sky-200 text-sky-900" },
        en_cocina: { etiqueta: "En cocina", tarjeta: "border-orange-300 bg-orange-50", insignia: "bg-orange-200 text-orange-900" },
        enviado: { etiqueta: "Enviado", tarjeta: "border-violet-300 bg-violet-50", insignia: "bg-violet-200 text-violet-900" },
        entregado: { etiqueta: "Entregado", tarjeta: "border-emerald-300 bg-emerald-50", insignia: "bg-emerald-200 text-emerald-900" },
    };

    // ---------- Filtro ----------
    const filtro = ref("todos");

    const conteo = (clave) => props.pedidos.filter((p) => p.delivery_estado === clave).length;

    const filtros = computed(() => [
        { clave: "todos", etiqueta: "Todos", n: props.pedidos.length, activo: "bg-gray-800 text-white border-gray-800" },
        { clave: "en_cocina", etiqueta: "En cocina", n: conteo("en_cocina"), activo: "bg-orange-500 text-white border-orange-500" },
        { clave: "enviado", etiqueta: "Enviados", n: conteo("enviado"), activo: "bg-violet-600 text-white border-violet-600" },
        { clave: "entregado", etiqueta: "Por cobrar", n: conteo("entregado"), activo: "bg-amber-500 text-white border-amber-500" },
    ]);

    const visibles = computed(() =>
        filtro.value === "todos" ? props.pedidos : props.pedidos.filter((p) => p.delivery_estado === filtro.value)
    );

    // ---------- Acciones ----------
    const creando = ref(false);

    function nuevo() {
        if (creando.value) return;
        router.post(route("delivery.store"), {}, {
            onStart: () => (creando.value = true),
            onFinish: () => (creando.value = false),
        });
    }

    // Solo se entra al pedido si sigue abierto o por cobrar (uno ya pagado no tiene pantalla)
    function abrir(p) {
        if (p.activa) router.visit(route("salon.cuenta", p.id));
    }

    const cambiando = ref(null); // id del pedido que se está actualizando

    function cambiarEstado(p, sentido) {
        if (cambiando.value) return;
        router.post(route("delivery.estado", p.id), { sentido }, {
            preserveScroll: true,
            onStart: () => (cambiando.value = p.id),
            onFinish: () => (cambiando.value = null),
        });
    }

    const hace = (min) => (min < 60 ? `${min} min` : `${Math.floor(min / 60)} h ${min % 60} min`);

    // Pasa a rojo si lleva mucho en cocina o en la calle
    const demorado = (p) => ["en_cocina", "enviado"].includes(p.delivery_estado) && p.minutos >= 40;

    // ---------- Barra de acciones de cada tarjeta ----------
    const puedeDespachar = (p) =>
        can("delivery.despachar") && ["en_cocina", "enviado", "entregado"].includes(p.delivery_estado);
    const puedeAnular = (p) => can("delivery.anular") && p.delivery_estado !== "entregado";
    const mostrarBarra = (p) => puedeDespachar(p) || puedeAnular(p);

    // ---------- Anular pedido ----------
    const mostrarAnular = ref(false);
    const aAnular = ref(null);
    const formKey = ref(0);
    const form = useForm({ motivo: "" });

    function abrirAnular(p) {
        aAnular.value = p;
        form.reset();
        form.clearErrors();
        formKey.value++;
        mostrarAnular.value = true;
    }

    function confirmarAnular() {
        form.post(route("delivery.anular", aAnular.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarAnular.value = false),
        });
    }
</script>

<template>
    <AppLayout title="Delivery">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="f in filtros"
                        :key="f.clave"
                        type="button"
                        class="rounded-full border px-3.5 py-1.5 text-sm font-semibold transition"
                        :class="filtro === f.clave ? f.activo : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                        @click="filtro = f.clave"
                    >
                        {{ f.etiqueta }} · {{ f.n }}
                    </button>
                </div>

                <VButton
                    v-if="can('delivery.crear')"
                    variant="primary"
                    class="inline-flex items-center gap-2"
                    :disabled="creando"
                    @click="nuevo"
                >
                    <Plus :size="16" /> Nuevo pedido
                </VButton>
            </div>

            <p
                v-if="!visibles.length"
                class="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500 shadow-sm"
            >
                <Truck :size="32" class="mx-auto mb-2 text-gray-300" />
                No hay pedidos de delivery en esta lista.
            </p>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <div
                    v-for="p in visibles"
                    :key="p.id"
                    class="flex flex-col rounded-2xl border-2 shadow-sm"
                    :class="estados[p.delivery_estado].tarjeta"
                >
                    <!-- Cuerpo: abre el pedido si todavía se puede cobrar o editar -->
                    <div
                        class="flex-1 p-4"
                        :class="p.activa ? 'cursor-pointer active:opacity-80' : ''"
                        @click="abrir(p)"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                    Pedido #{{ p.id }} · {{ p.hora }}
                                </p>
                                <p class="truncate text-lg font-extrabold text-gray-900">
                                    {{ p.cliente || (p.delivery_estado === "armando" ? "Armando pedido…" : "Sin nombre") }}
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-1">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                    :class="estados[p.delivery_estado].insignia"
                                >
                                    {{ estados[p.delivery_estado].etiqueta }}
                                </span>
                                <span
                                    v-if="p.pagado"
                                    class="rounded-full bg-emerald-600 px-2.5 py-0.5 text-xs font-semibold text-white"
                                >
                                    Pagado
                                </span>
                                <span
                                    v-else-if="p.estado === 'por_cobrar'"
                                    class="rounded-full bg-amber-500 px-2.5 py-0.5 text-xs font-semibold text-white"
                                >
                                    Por cobrar
                                </span>
                            </div>
                        </div>

                        <div v-if="p.telefono || p.direccion" class="mt-2 space-y-0.5 text-sm text-gray-700">
                            <p v-if="p.telefono" class="flex items-center gap-1.5">
                                <Phone :size="14" class="shrink-0 text-gray-400" /> {{ p.telefono }}
                            </p>
                            <p v-if="p.direccion" class="flex items-start gap-1.5">
                                <MapPin :size="14" class="mt-0.5 shrink-0 text-gray-400" /> {{ p.direccion }}
                            </p>
                        </div>

                        <div class="mt-3 flex items-end justify-between border-t border-black/5 pt-2">
                            <div class="text-xs text-gray-500">
                                <p>
                                    {{ p.unidades }} producto(s) · {{ p.mozo }}
                                    <span v-if="p.sin_enviar" class="font-semibold text-orange-700">
                                        · {{ p.sin_enviar }} sin enviar
                                    </span>
                                </p>
                                <p
                                    class="mt-0.5 flex items-center gap-1 font-semibold"
                                    :class="demorado(p) ? 'text-red-600' : 'text-gray-600'"
                                >
                                    <Clock :size="12" /> {{ estados[p.delivery_estado].etiqueta }} hace {{ hace(p.minutos) }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p v-if="p.envio > 0" class="text-[11px] text-gray-500">incluye envío {{ soles(p.envio) }}</p>
                                <p class="text-xl font-extrabold text-gray-900">{{ soles(p.total) }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Cambio de estado y anulación -->
                    <div v-if="mostrarBarra(p)" class="flex items-center gap-2 border-t border-black/5 px-3 py-2">
                        <template v-if="puedeDespachar(p)">
                            <button
                                v-if="p.delivery_estado !== 'en_cocina'"
                                type="button"
                                class="flex h-9 items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 text-xs font-semibold text-gray-600 active:bg-gray-100 disabled:opacity-50"
                                :disabled="cambiando !== null"
                                @click="cambiarEstado(p, 'anterior')"
                            >
                                <Undo2 :size="14" /> Atrás
                            </button>

                            <button
                                v-if="p.delivery_estado === 'en_cocina'"
                                type="button"
                                class="flex h-9 flex-1 items-center justify-center gap-1.5 rounded-lg bg-violet-600 px-3 text-sm font-semibold text-white active:bg-violet-700 disabled:opacity-50"
                                :disabled="cambiando !== null"
                                @click="cambiarEstado(p, 'siguiente')"
                            >
                                <Truck :size="15" /> Marcar enviado
                            </button>

                            <button
                                v-else-if="p.delivery_estado === 'enviado'"
                                type="button"
                                class="flex h-9 flex-1 items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3 text-sm font-semibold text-white active:bg-emerald-700 disabled:opacity-50"
                                :disabled="cambiando !== null"
                                @click="cambiarEstado(p, 'siguiente')"
                            >
                                <PackageCheck :size="15" /> Marcar entregado
                            </button>

                            <p v-else class="flex-1 text-center text-xs font-semibold text-amber-700">
                                Entregado · falta cobrar
                            </p>
                        </template>
                        <span v-else class="flex-1"></span>

                        <button
                            v-if="puedeAnular(p)"
                            type="button"
                            class="flex h-9 items-center gap-1 rounded-lg border border-red-200 bg-white px-2.5 text-xs font-semibold text-red-600 active:bg-red-50"
                            @click="abrirAnular(p)"
                        >
                            <Ban :size="14" /> Anular
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Anular pedido -->
        <VModal v-model="mostrarAnular" size="md" :title="aAnular ? `Anular pedido #${aAnular.id}` : 'Anular pedido'">
            <div v-if="aAnular" class="space-y-4 text-sm">
                <p class="text-slate-600">
                    Vas a anular el pedido
                    <span class="font-semibold text-slate-900">#{{ aAnular.id }}</span>
                    <template v-if="aAnular.cliente"> de {{ aAnular.cliente }}</template>
                    por <span class="font-semibold text-slate-900">{{ soles(aAnular.total) }}</span>.
                </p>

                <p
                    v-if="['en_cocina', 'enviado'].includes(aAnular.delivery_estado)"
                    class="rounded-xl border border-orange-200 bg-orange-50 px-4 py-2 font-semibold text-orange-800"
                >
                    Ya fue enviado a cocina: avisa en cocina para que no lo preparen.
                </p>

                <!-- Ya cobrado: también se anulan sus recibos -->
                <div
                    v-if="aAnular.recibos.length && !aAnular.bloqueo_anular"
                    class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900"
                >
                    <p class="font-bold">Este pedido ya está cobrado ({{ soles(aAnular.cobrado) }})</p>
                    <p>
                        Se anularán sus recibos
                        (<span v-for="(r, i) in aAnular.recibos" :key="r.numero">{{ i ? ", " : "" }}{{ r.numero }}</span>)
                        y el cobro se descuenta de la caja. Devuelve el dinero al cliente.
                    </p>
                </div>

                <p
                    v-if="aAnular.bloqueo_anular"
                    class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 font-semibold text-red-800"
                >
                    No se puede anular: {{ aAnular.bloqueo_anular }}
                </p>

                <VForm v-if="!aAnular.bloqueo_anular" id="form-anular-delivery" :key="formKey" @submit="confirmarAnular">
                    <VInput
                        label="Motivo de la anulación (ej. cliente no contestó, pedido por error)"
                        name="motivo"
                        rules="required|min:5"
                        v-model="form.motivo"
                        :server-error="form.errors.motivo"
                    />
                </VForm>
            </div>

            <template #footer>
                <VButton variant="secondary" @click="mostrarAnular = false">Cerrar</VButton>
                <VButton
                    v-if="aAnular && !aAnular.bloqueo_anular"
                    variant="danger"
                    type="submit"
                    form="form-anular-delivery"
                    :disabled="form.processing"
                >
                    Anular pedido
                </VButton>
            </template>
        </VModal>
    </AppLayout>
</template>
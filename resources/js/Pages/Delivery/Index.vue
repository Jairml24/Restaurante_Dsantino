<script setup>
    import { ref } from "vue";
    import { router, usePoll } from "@inertiajs/vue3";
    import { Plus, Phone, MapPin, Truck } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";
    import { usePermisos } from "@/composables/usePermisos";

    defineProps({
        pedidos: { type: Array, required: true },
    });

    const { can } = usePermisos();

    // Se refresca solo cada 5 segundos
    usePoll(5000, { only: ["pedidos"] });

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;

    const creando = ref(false);

    function nuevo() {
        if (creando.value) return;
        router.post(route("delivery.store"), {}, {
            onStart: () => (creando.value = true),
            onFinish: () => (creando.value = false),
        });
    }

    function abrir(p) {
        router.visit(route("salon.cuenta", p.id));
    }
</script>

<template>
    <AppLayout title="Delivery">
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-gray-600">
                    <b>{{ pedidos.length }}</b> pedido(s) en curso
                </p>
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
                v-if="!pedidos.length"
                class="rounded-2xl border border-gray-200 bg-white p-8 text-center text-sm text-gray-500 shadow-sm"
            >
                <Truck :size="32" class="mx-auto mb-2 text-gray-300" />
                No hay pedidos de delivery en curso.
            </p>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                <button
                    v-for="p in pedidos"
                    :key="p.id"
                    type="button"
                    class="rounded-2xl border-2 p-4 text-left shadow-sm transition active:scale-[0.99]"
                    :class="
                        p.estado === 'por_cobrar'
                            ? 'border-amber-300 bg-amber-50 hover:bg-amber-100'
                            : 'border-sky-300 bg-sky-50 hover:bg-sky-100'
                    "
                    @click="abrir(p)"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">
                                Pedido #{{ p.id }} · {{ p.hora }}
                            </p>
                            <p class="truncate text-lg font-extrabold text-gray-900">
                                {{ p.cliente || (p.estado === "por_cobrar" ? "Sin nombre" : "Armando pedido…") }}
                            </p>
                        </div>
                        <span
                            class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="
                                p.estado === 'por_cobrar'
                                    ? 'bg-amber-200 text-amber-900'
                                    : 'bg-sky-200 text-sky-900'
                            "
                        >
                            {{ p.estado === "por_cobrar" ? "Por cobrar" : "En armado" }}
                        </span>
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
                        <p class="text-xs text-gray-500">
                            {{ p.unidades }} producto(s) · {{ p.mozo }}
                            <span v-if="p.sin_enviar" class="font-semibold text-orange-700">
                                · {{ p.sin_enviar }} sin enviar
                            </span>
                        </p>
                        <div class="text-right">
                            <p v-if="p.envio > 0" class="text-[11px] text-gray-500">incluye envío {{ soles(p.envio) }}</p>
                            <p class="text-xl font-extrabold text-gray-900">{{ soles(p.total) }}</p>
                        </div>
                    </div>
                </button>
            </div>
        </div>
    </AppLayout>
</template>
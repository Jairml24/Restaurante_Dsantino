<script setup>
    import { Link } from "@inertiajs/vue3";
    import { CheckCircle2, Printer, LayoutGrid, Wallet } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";

    const props = defineProps({
        comprobante: { type: Object, required: true },
    });

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;

    const etiquetaModo = { platos: "Pago por platos", monto: "Pago por monto" };

    // Se abre en una pestaña nueva: imprime solo y se cierra
    function imprimir() {
        window.open(route("tickets.comprobante", props.comprobante.id), "_blank");
    }
</script>

<template>
    <AppLayout :title="comprobante.cuenta_activa ? 'Pago registrado' : 'Cuenta cobrada'">
        <div class="mx-auto max-w-md space-y-4">
            <div class="rounded-2xl border border-gray-200 bg-white p-6 text-center shadow-sm">
                <CheckCircle2 :size="56" class="mx-auto text-emerald-500" />
                <h2 class="mt-2 text-xl font-bold text-gray-900">
                    {{ comprobante.cuenta_activa ? "Pago registrado" : "Cuenta cobrada" }}
                </h2>
                <p class="text-sm text-gray-500">
                    Recibo <span class="font-semibold text-gray-800">{{ comprobante.numero }}</span>
                    <template v-if="comprobante.mesa"> · Mesa {{ comprobante.mesa }}</template>
                    <template v-else-if="comprobante.delivery"> · Delivery</template>
                </p>
                <p v-if="etiquetaModo[comprobante.modo]" class="mt-1 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    {{ etiquetaModo[comprobante.modo] }}
                </p>

                <div
                    v-if="comprobante.tipo_solicitado !== 'ticket'"
                    class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-left text-sm text-amber-800"
                >
                    <p class="font-bold">
                        {{ comprobante.tipo_solicitado === "factura" ? "Pidió FACTURA" : "Pidió BOLETA" }}: emitir en SUNAT
                    </p>
                    <p>{{ comprobante.tipo_solicitado === "factura" ? "RUC" : "DNI" }}: {{ comprobante.documento || "—" }}</p>
                    <p v-if="comprobante.cliente">Nombre: {{ comprobante.cliente }}</p>
                    <p v-if="comprobante.telefono">Teléfono: {{ comprobante.telefono }}</p>
                </div>

                <p class="mt-4 text-4xl font-extrabold text-gray-900">{{ soles(comprobante.total) }}</p>

                <div
                    v-if="comprobante.cuenta_activa"
                    class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-bold text-amber-800"
                >
                    La cuenta sigue abierta · Saldo pendiente: {{ soles(comprobante.saldo) }}
                </div>

                <div
                    v-if="comprobante.vuelto > 0"
                    class="mt-3 rounded-xl bg-emerald-50 px-4 py-2 text-lg font-bold text-emerald-700"
                >
                    Vuelto: {{ soles(comprobante.vuelto) }}
                </div>

                <ul class="mt-4 divide-y divide-gray-100 text-left text-sm">
                    <li v-for="p in comprobante.pagos" :key="p.id" class="flex justify-between py-1.5 text-gray-700">
                        <span>{{ p.medio }}</span>
                        <span class="font-semibold">{{ soles(p.monto) }}</span>
                    </li>
                </ul>
            </div>

            <Link
                v-if="comprobante.cuenta_activa"
                :href="route('salon.cuenta', comprobante.cuenta_id)"
                class="flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700"
            >
                <Wallet :size="16" /> Seguir cobrando · saldo {{ soles(comprobante.saldo) }}
            </Link>

            <VButton variant="primary" class="inline-flex w-full items-center justify-center gap-2" @click="imprimir">
                <Printer :size="18" /> Imprimir ticket
            </VButton>

            <Link
                :href="route(comprobante.delivery ? 'delivery.index' : 'salon.index')"
                class="flex w-full items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50"
            >
                <LayoutGrid :size="16" /> {{ comprobante.delivery ? "Volver a delivery" : "Volver al mapa" }}
            </Link>
        </div>
    </AppLayout>
</template>
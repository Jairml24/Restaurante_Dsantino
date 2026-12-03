<script setup>
    import { ref, computed, watch } from "vue";
    import { useForm } from "@inertiajs/vue3";
    import VButton from "@/Components/VButton.vue";
    import VForm from "@/Components/VForm.vue";
    import VInput from "@/Components/VInput.vue";
    import VModal from "@/Components/VModal.vue";

    const props = defineProps({
        modelValue: { type: Boolean, default: false },
        cuentaId: { type: Number, required: true },
        productos: { type: Number, default: 0 }, // suma de los productos del pedido
        datos: { type: Object, default: () => ({}) }, // datos ya guardados (al editar)
        editando: { type: Boolean, default: false },
    });

    const emit = defineEmits(["update:modelValue"]);

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;

    const form = useForm({ cliente: "", telefono: "", direccion: "", costo_envio: "" });
    const formKey = ref(0);

    form.transform((d) => ({ ...d, costo_envio: String(d.costo_envio ?? "").replace(",", ".") }));

     // Solo números en el teléfono
    watch(
        () => form.telefono,
        (v) => {
            const limpio = String(v ?? "").replace(/\D/g, "");
            if (limpio !== v) form.telefono = limpio;
        }
    );

    watch(
        () => props.modelValue,
        (abierto) => {
            if (!abierto) return;
            form.defaults({
                cliente: props.datos?.cliente ?? "",
                telefono: String(props.datos?.telefono ?? "").replace(/\D/g, ""),
                direccion: props.datos?.direccion ?? "",
                costo_envio: props.datos?.costo_envio > 0 ? Number(props.datos.costo_envio).toFixed(2) : "",
            });
            form.reset();
            form.clearErrors();
            formKey.value++;
        }
    );

    const envioNum = computed(() => {
        const n = parseFloat(String(form.costo_envio ?? "").replace(",", "."));
        return Number.isFinite(n) && n > 0 ? n : 0;
    });

    const totalPedido = computed(() => Math.round((props.productos + envioNum.value) * 100) / 100);

    function guardar() {
        form.post(route("delivery.cerrar", props.cuentaId), {
            preserveScroll: true,
            onSuccess: () => emit("update:modelValue", false),
        });
    }
</script>

<template>
    <VModal
        :model-value="modelValue"
        size="md"
        :title="editando ? 'Datos del delivery' : 'Cerrar pedido de delivery'"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <VForm id="form-delivery" :key="formKey" class="space-y-3" @submit="guardar">
            <VInput label="Nombre del cliente (opcional)" name="cliente" v-model="form.cliente" :server-error="form.errors.cliente" />
            <VInput
                label="Teléfono (9 dígitos)"
                name="telefono"
                inputmode="numeric"
                :maxlength="9"
                rules="required|min:9|max:9"
                v-model="form.telefono"
                :server-error="form.errors.telefono"
            />
            <VInput
                label="Dirección"
                name="direccion"
                rules="required|min:5"
                v-model="form.direccion"
                :server-error="form.errors.direccion"
            />
            <VInput
                label="Costo de envío (S/, opcional)"
                name="costo_envio"
                type="text"
                inputmode="decimal"
                placeholder="0.00"
                v-model="form.costo_envio"
                :server-error="form.errors.costo_envio"
            />
        </VForm>

        <div class="mt-4 space-y-1 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm">
            <div class="flex justify-between text-gray-600">
                <span>Productos</span>
                <span class="font-semibold">{{ soles(productos) }}</span>
            </div>
            <div class="flex justify-between text-gray-600">
                <span>Costo de envío</span>
                <span class="font-semibold">{{ soles(envioNum) }}</span>
            </div>
            <div class="flex justify-between border-t border-gray-200 pt-1 text-base font-extrabold text-gray-900">
                <span>Total a cobrar</span>
                <span>{{ soles(totalPedido) }}</span>
            </div>
        </div>

        <p v-if="!editando" class="mt-3 text-xs text-gray-500">
            Al cerrar, los productos que falten se envían a cocina y el pedido ya no admite cambios.
        </p>

        <template #footer>
            <VButton variant="secondary" @click="emit('update:modelValue', false)">Cancelar</VButton>
            <VButton variant="success" type="submit" form="form-delivery" :disabled="form.processing">
                {{ editando ? "Guardar datos" : "Cerrar pedido" }}
            </VButton>
        </template>
    </VModal>
</template>
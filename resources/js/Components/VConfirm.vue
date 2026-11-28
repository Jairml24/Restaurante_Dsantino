<script setup>
    import VModal from "./VModal.vue";
    import VButton from "./VButton.vue";

    defineProps({
        modelValue: { type: Boolean, default: false },
        title: { type: String, default: "Confirmar" },
        message: { type: String, default: "" },         // texto simple; para contenido con formato usar el slot
        confirmText: { type: String, default: "Confirmar" },
        cancelText: { type: String, default: "Cancelar" },
        variant: { type: String, default: "danger" },   // color del botón de confirmar (success | danger | warning | primary)
        loading: { type: Boolean, default: false },     // deshabilita el botón mientras se envía
        size: { type: String, default: "sm" },
    });

    // No se cierra solo al confirmar: el padre lo cierra en onSuccess,
    // así, si el servidor rechaza la acción, el modal queda abierto.
    const emit = defineEmits(["update:modelValue", "confirm"]);
</script>

<template>
    <VModal
        :model-value="modelValue"
        :size="size"
        :title="title"
        @update:model-value="emit('update:modelValue', $event)"
    >
        <div class="text-sm text-slate-600">
            <slot>{{ message }}</slot>
        </div>

        <template #footer>
            <!-- El foco inicial va a Cancelar: Enter no ejecuta una acción peligrosa por accidente -->
            <VButton variant="secondary" autofocus @click="emit('update:modelValue', false)">
                {{ cancelText }}
            </VButton>
            <VButton :variant="variant" :disabled="loading" @click="emit('confirm')">
                {{ confirmText }}
            </VButton>
        </template>
    </VModal>
</template>
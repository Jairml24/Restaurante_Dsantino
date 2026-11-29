<script setup>
    import { computed, useAttrs, watch } from 'vue'
    import { useField } from 'vee-validate'

    // Los atributos extra (placeholder, inputmode, step, maxlength...) van al <input>;
    // class y style se quedan en el contenedor.
    defineOptions({ inheritAttrs: false })

    const props = defineProps({
        label: { type: String, default: 'Input' },
        name: { type: String, required: true },
        rules: { type: String, default: '' },
        type: { type: String, default: 'text' },
        modelValue: { type: String, default: '' },
        serverError: { type: String, default: '' },
    })

    const emit = defineEmits(['update:modelValue'])

    const attrs = useAttrs()
    const atributosInput = computed(() => {
        const { class: _clase, style: _estilo, ...resto } = attrs
        return resto
    })

    const { value, errorMessage, meta, handleBlur } = useField(
        () => props.name,
        props.rules,
        { initialValue: props.modelValue, validateOnMount: false, label: props.label }
    )

    watch(value, (v) => {
        emit('update:modelValue', v)
    })

    watch(() => props.modelValue, (v) => {
        value.value = v
    })
</script>
<template>
    <div class="w-full" :class="attrs.class" :style="attrs.style">
        <label class="block text-sm font-medium text-gray-700 mb-1.5">
            {{ label }}
        </label>

        <input
            v-model="value"
            v-bind="atributosInput"
            :type="type"
            @blur="handleBlur"
            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm outline-none transition
                   placeholder:text-gray-400
                   hover:border-gray-400
                   focus:border-stone-500 focus:ring-2 focus:ring-stone-200"
            :class="{
                'border-red-400 hover:border-red-400 focus:border-red-400 focus:ring-red-100':
                    (meta.touched && errorMessage) || serverError
            }"
        >

        <span
            v-if="(meta.touched && errorMessage) || serverError"
            class="mt-1.5 block text-sm text-red-500"
        >
            {{ (meta.touched && errorMessage) || serverError }}
        </span>
    </div>
</template>
<script setup>
    import { watch } from 'vue'
    import { useField } from 'vee-validate'

    const props = defineProps({
        label: { type: String, default: 'Seleccione' },
        name: { type: String, required: true },
        rules: { type: String, default: '' },
        // [{ value, label }]
        options: { type: Array, default: () => [] },
        placeholder: { type: String, default: 'Seleccione una opción' },
        modelValue: { type: [String, Number], default: '' },
        serverError: { type: String, default: '' },
        disabled: { type: Boolean, default: false },
    })

    const emit = defineEmits(['update:modelValue'])

    const { value, errorMessage, meta, handleBlur } = useField(
        () => props.name,
        props.rules,
        { initialValue: props.modelValue ?? '', validateOnMount: false, label: props.label }
    )

    watch(value, (v) => {
        emit('update:modelValue', v)
    })

    watch(() => props.modelValue, (v) => {
        value.value = v ?? ''
    })
</script>

<template>
    <div class="w-full">
        <label class="block text-sm font-medium text-gray-700 mb-1.5">
            {{ label }}
        </label>

        <select
            v-model="value"
            :disabled="disabled"
            @blur="handleBlur"
            class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm outline-none transition
                   hover:border-gray-400
                   focus:border-stone-500 focus:ring-2 focus:ring-stone-200
                   disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-500 disabled:hover:border-gray-300"
            :class="{
                'text-gray-400': value === '' || value === null,
                'border-red-400 hover:border-red-400 focus:border-red-400 focus:ring-red-100':
                    (meta.touched && errorMessage) || serverError
            }"
        >
            <option value="" disabled>{{ placeholder }}</option>
            <option
                v-for="op in options"
                :key="op.value"
                :value="op.value"
                class="text-gray-900"
            >
                {{ op.label }}
            </option>
        </select>

        <span
            v-if="(meta.touched && errorMessage) || serverError"
            class="mt-1.5 block text-sm text-red-500"
        >
            {{ (meta.touched && errorMessage) || serverError }}
        </span>
    </div>
</template>
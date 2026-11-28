<script setup>
    defineProps({
        variant: { type: String, default: "primary" },
        type: { type: String, default: "button" },
        disabled: { type: Boolean, default: false },
    })

    const estilos = {
        // Color de marca (cambia con la paleta de app.css)
        primary: "bg-primary-600 text-white hover:bg-primary-700 focus:ring-primary-500",
        // Acciones positivas: crear, guardar, activar
        success: "bg-emerald-600 text-white hover:bg-emerald-700 focus:ring-emerald-500",
        // Acciones peligrosas: eliminar, desactivar
        danger: "bg-red-600 text-white hover:bg-red-700 focus:ring-red-500",
        // Precaución
        warning: "bg-amber-500 text-white hover:bg-amber-600 focus:ring-amber-400",
        // Neutro: cancelar, cerrar
        secondary: "bg-gray-100 text-gray-800 hover:bg-gray-200 focus:ring-gray-400",
        indigo: "bg-indigo-600 text-white hover:bg-indigo-700 focus:ring-indigo-500",
    }
</script>

<template>
    <button
        :type="type"
        :disabled="disabled"
        class="px-4 text-sm py-2 rounded-md font-medium transition-all duration-150 shadow-sm
               focus:outline-none focus:ring-2 focus:ring-offset-1
               active:scale-[0.98]
               disabled:opacity-50 disabled:cursor-not-allowed disabled:active:scale-100"
        :class="estilos[variant]"
    >
        <slot />
    </button>
</template>
<script setup>
    import { computed } from "vue";
    import { Link } from "@inertiajs/vue3";

    const props = defineProps({
        status: { type: Number, default: 500 },
    });

    const mensajes = {
        403: { titulo: "Sin permiso", texto: "No tienes permiso para ver esta página. Si crees que es un error, consulta con el administrador." },
        404: { titulo: "Página no encontrada", texto: "La página que buscas no existe o fue movida." },
        500: { titulo: "Algo salió mal", texto: "Ocurrió un error en el servidor. Inténtalo de nuevo en unos minutos." },
        503: { titulo: "Servicio no disponible", texto: "El sistema está en mantenimiento. Vuelve a intentarlo en un momento." },
    };

    const info = computed(() => mensajes[props.status] ?? mensajes[500]);
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-slate-50 px-4">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <p class="text-6xl font-bold text-primary-600">{{ status }}</p>
            <h1 class="mt-3 text-xl font-semibold text-slate-900">{{ info.titulo }}</h1>
            <p class="mt-2 text-sm text-slate-500">{{ info.texto }}</p>

            <Link
                :href="route('inicio')"
                class="mt-6 inline-flex items-center rounded-md bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-primary-700"
            >
                Volver al inicio
            </Link>
        </div>
    </div>
</template>

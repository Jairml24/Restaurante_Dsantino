<script setup>
    // Celda de "Acciones" de VTable. No se usa directamente: lo carga VTable.
    import { computed } from 'vue'
    import { Pencil, Trash2, Eye, Power ,Ban, CheckCircle2} from 'lucide-vue-next'

    const props = defineProps({
        params: { type: Object, required: true },
    })

     const iconos = {
        editar: Pencil,
        eliminar: Trash2,
        ver: Eye,
        estado: Power,
        agotar: Ban,
        disponible: CheckCircle2,
    }

    // Colores fijos (no dependen de la paleta `primary`).
    // La clave `primary` se conserva para no tocar las pantallas: ahora es verde azulado.
        const colores = {
        primary: 'text-teal-600 hover:bg-teal-50',
        info: 'text-sky-600 hover:bg-sky-50',
        success: 'text-emerald-600 hover:bg-emerald-50',
        danger: 'text-red-600 hover:bg-red-50',
        warning: 'text-amber-600 hover:bg-amber-50',
        slate: 'text-stone-500 hover:bg-stone-100',
    }

    const visibles = computed(() =>
        (props.params.acciones ?? []).filter((a) =>
            typeof a.visible === 'function' ? a.visible(props.params.data) : a.visible !== false,
        ),
    )

    const iconoDe = (a) => (typeof a.icono === 'string' ? iconos[a.icono] : a.icono) ?? Pencil

    // `color` y `label` pueden ser un texto fijo o una función que recibe la fila
    const valorDe = (v, fila) => (typeof v === 'function' ? v(fila) : v)
    const colorDe = (a) => colores[valorDe(a.color, props.params.data) ?? 'slate']
    const textoDe = (a) => valorDe(a.label, props.params.data)

    const ejecutar = (a) => props.params.context.emitirAccion(a.key, props.params.data)
</script>

<template>
    <div class="flex h-full items-center justify-center gap-1">
        <button
            v-for="a in visibles"
            :key="a.key"
            type="button"
            :title="textoDe(a)"
            :aria-label="textoDe(a)"
            class="rounded-md p-1.5 transition"
            :class="colorDe(a)"
            @click.stop="ejecutar(a)"
        >
            <component :is="iconoDe(a)" :size="16" :stroke-width="2.2" />
        </button>
    </div>
</template>
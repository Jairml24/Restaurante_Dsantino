<script>
    // Estado compartido entre TODOS los modales de la página
    const abiertos = []   // pila de modales abiertos: el último es el que está arriba
    let bloqueos = 0      // cuántos modales mantienen bloqueado el scroll del fondo
    let contador = 0      // para generar ids únicos (accesibilidad)

    const ENFOCABLES =
        'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
</script>

<script setup>
    import { ref, watch, nextTick, onBeforeUnmount } from 'vue'
    import { X } from 'lucide-vue-next'

    const props = defineProps({
        modelValue: { type: Boolean, default: false },
        title: { type: String, default: '' },
        size: { type: String, default: 'md' },          // sm | md | lg | xl
        closable: { type: Boolean, default: true },     // muestra la X y permite cerrar con ESC
        closeOnBackdrop: { type: Boolean, default: false }, // cerrar al hacer clic afuera (false para formularios)
    })

    const emit = defineEmits(['update:modelValue', 'close'])

    const sizes = {
        sm: 'max-w-sm',
        md: 'max-w-lg',
        lg: 'max-w-2xl',
        xl: 'max-w-4xl',
    }

    const id = `vmodal-${++contador}`
    const dialog = ref(null)
    let elementoPrevio = null

    function close() {
        if (!props.closable) return
        emit('update:modelValue', false)
        emit('close')
    }

    // Efecto "rebote": avisa que el modal solo se cierra con Cancelar o con la X
    const rebotando = ref(false)
    let temporizador = null

    function rebotar() {
        clearTimeout(temporizador)
        rebotando.value = false
        nextTick(() => {
            rebotando.value = true
            temporizador = setTimeout(() => (rebotando.value = false), 350)
        })
    }

    function onBackdrop() {
        if (props.closeOnBackdrop) close()
        else rebotar()
    }

    // Mantiene el foco dentro del modal mientras está abierto
    function atraparFoco(e) {
        const el = dialog.value
        if (!el) return
        const items = [...el.querySelectorAll(ENFOCABLES)].filter((n) => n.offsetParent !== null)
        if (!items.length) {
            e.preventDefault()
            el.focus()
            return
        }
        const primero = items[0]
        const ultimo = items[items.length - 1]
        const activo = document.activeElement
        if (e.shiftKey && (activo === primero || activo === el)) {
            e.preventDefault()
            ultimo.focus()
        } else if (!e.shiftKey && activo === ultimo) {
            e.preventDefault()
            primero.focus()
        }
    }

    function onKeydown(e) {
        // Solo reacciona el modal que está arriba de la pila
        if (abiertos[abiertos.length - 1] !== id) return
        if (e.key === 'Escape') close()
        else if (e.key === 'Tab') atraparFoco(e)
    }

    function abrir() {
        if (abiertos.includes(id)) return
        elementoPrevio = document.activeElement
        abiertos.push(id)
        if (bloqueos++ === 0) document.body.style.overflow = 'hidden'
        document.addEventListener('keydown', onKeydown)
        nextTick(() => {
            const el = dialog.value
            if (!el) return
            const campo = el.querySelector('[autofocus], input:not([type=hidden]), select, textarea')
            ;(campo ?? el).focus()
        })
    }

    function cerrar() {
        const i = abiertos.indexOf(id)
        if (i === -1) return
        abiertos.splice(i, 1)
        document.removeEventListener('keydown', onKeydown)
        if (--bloqueos === 0) document.body.style.overflow = ''
        elementoPrevio?.focus?.()
        elementoPrevio = null
    }

    watch(() => props.modelValue, (abierto) => (abierto ? abrir() : cerrar()), { immediate: true })

    // Si el modal se destruye estando abierto, se libera el scroll y los eventos
    onBeforeUnmount(() => {
        clearTimeout(temporizador)
        cerrar()
    })
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            leave-active-class="transition duration-150 ease-in"
            enter-from-class="opacity-0"
            leave-to-class="opacity-0"
        >
            <div v-if="modelValue" class="fixed inset-0 z-50 flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-[2px]" @click="onBackdrop" />

                <Transition
                    enter-active-class="transition duration-200 ease-out"
                    leave-active-class="transition duration-150 ease-in"
                    enter-from-class="opacity-0 translate-y-2 scale-[0.98]"
                    leave-to-class="opacity-0 translate-y-2 scale-[0.98]"
                >
                    <div
                        v-if="modelValue"
                        ref="dialog"
                        role="dialog"
                        aria-modal="true"
                        :aria-labelledby="`${id}-title`"
                        tabindex="-1"
                        class="relative flex max-h-[90vh] w-full flex-col rounded-lg border-t-[3px] border-primary-500 bg-white shadow-xl outline-none"
                        :class="[sizes[size] ?? sizes.md, { 'vmodal-rebote': rebotando }]"
                    >
                        <!-- Encabezado -->
                        <div class="flex shrink-0 items-start justify-between border-b border-slate-100 px-6 py-5">
                            <h3 :id="`${id}-title`" class="text-base font-semibold text-slate-900">
                                <slot name="title">{{ title }}</slot>
                            </h3>
                            <button
                                v-if="closable"
                                type="button"
                                @click="close"
                                class="-mr-1 -mt-1 rounded p-1 text-slate-400 transition hover:text-slate-700"
                                aria-label="Cerrar"
                            >
                                <X :size="18" />
                            </button>
                        </div>

                        <!-- Cuerpo: es lo único que hace scroll si el contenido es largo -->
                        <div class="min-h-0 flex-1 overflow-y-auto px-6 py-5">
                            <slot />
                        </div>

                        <!-- Pie opcional (botones Cancelar / Guardar) -->
                        <div
                            v-if="$slots.footer"
                            class="flex shrink-0 items-center justify-end gap-2 border-t border-slate-100 bg-slate-50 px-6 py-4"
                        >
                            <slot name="footer" />
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
    .vmodal-rebote {
        animation: vmodal-rebote 0.35s ease-out;
    }

    @keyframes vmodal-rebote {
        0% { transform: scale(1); }
        35% { transform: scale(1.035); }
        70% { transform: scale(0.99); }
        100% { transform: scale(1); }
    }

    @media (prefers-reduced-motion: reduce) {
        .vmodal-rebote {
            animation: none;
        }
    }
</style>
<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import {
    ChefHat,
    Coffee,
    Croissant,
    Pizza,
    Salad,
    Soup,
    UtensilsCrossed,
    Wine,
} from 'lucide-vue-next'
import VForm from '@/Components/VForm.vue'
import VInput from '@/Components/VInput.vue'
import VAlert from '@/Components/VAlert.vue'

const props = defineProps({
    canResetPassword: { type: Boolean, default: false },
    status: { type: String, default: '' },
})

const form = useForm({
    dni: '',
    password: '',
})

const enviar = () => {
    form.post(route('login.try'), {
        onFinish: () => form.reset('password'),
    })
}

// Puntos sutiles del fondo derecho
const fondoPuntos = {
    backgroundImage: 'radial-gradient(rgba(194, 65, 12, 0.18) 1px, transparent 1px)',
    backgroundSize: '22px 22px',
}
</script>

<template>
    <Head title="Iniciar sesión" />

    <div class="flex min-h-screen flex-col lg:flex-row">
        <!-- Panel de marca (arriba en móvil, izquierda en escritorio) -->
        <section
            class="relative flex flex-1 flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-orange-700 via-orange-600 to-amber-400 px-6 py-12 text-center lg:min-h-screen lg:flex-none lg:basis-1/2"
        >
            <!-- Círculos decorativos -->
            <div class="pointer-events-none absolute -left-24 -top-24 h-72 w-72 rounded-full bg-white/10"></div>
            <div
                class="pointer-events-none absolute -bottom-40 -right-28 h-[28rem] w-[28rem] rounded-full border-[28px] border-white/10"
            ></div>
            <div class="pointer-events-none absolute -bottom-16 right-0 h-52 w-52 rounded-full bg-white/10"></div>

            <!-- Íconos decorativos -->
            <Pizza class="pointer-events-none absolute left-[7%] top-[9%] h-12 w-12 text-white/40" :stroke-width="1.5" />
            <Coffee class="pointer-events-none absolute right-[10%] top-[12%] h-10 w-10 text-white/40" :stroke-width="1.5" />
            <Soup class="pointer-events-none absolute left-[11%] top-[46%] hidden h-10 w-10 text-white/40 lg:block" :stroke-width="1.5" />
            <Wine class="pointer-events-none absolute right-[14%] top-[46%] hidden h-9 w-9 text-white/40 lg:block" :stroke-width="1.5" />
            <Salad class="pointer-events-none absolute bottom-[9%] left-[9%] hidden h-12 w-12 text-white/40 lg:block" :stroke-width="1.5" />
            <Croissant class="pointer-events-none absolute bottom-[10%] right-[12%] h-12 w-12 text-white/40" :stroke-width="1.5" />
            <UtensilsCrossed
                class="pointer-events-none absolute bottom-[8%] left-1/2 hidden h-9 w-9 -translate-x-1/2 text-white/40 lg:block"
                :stroke-width="1.5"
            />

            <!-- Marca -->
            <div class="relative z-10 flex flex-col items-center">
                <div class="rounded-full bg-white/25 p-2 shadow-lg">
                    <div class="flex h-20 w-20 items-center justify-center rounded-full bg-white lg:h-24 lg:w-24">
                        <ChefHat class="h-9 w-9 text-orange-700 lg:h-11 lg:w-11" :stroke-width="1.75" />
                    </div>
                </div>

                <h1 class="mt-6 text-5xl font-extrabold tracking-tight text-white lg:text-6xl">D'Santino</h1>
                <div class="mt-5 h-1 w-16 rounded-full bg-white/80"></div>
               
            </div>

            <p class="absolute bottom-3 left-0 right-0 hidden text-xs text-white/80 lg:block">
                © {{ new Date().getFullYear() }} D'Santino
            </p>
        </section>

        <!-- Formulario -->
        <section
            class="flex flex-none items-center justify-center bg-orange-50 px-5 py-10 lg:min-h-screen lg:flex-1 lg:py-0"
            :style="fondoPuntos"
        >
            <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl shadow-orange-900/10">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-orange-100 text-orange-700">
                    <UtensilsCrossed class="h-5 w-5" />
                </div>

                <h2 class="mt-5 text-2xl font-bold text-slate-900">¡Bienvenido!</h2>
                <p class="mt-1 text-sm text-slate-500">Ingresa con tu usuario para empezar el turno.</p>

                <VForm class="mt-7 space-y-5" @submit="enviar">
                    <VInput
                        v-model="form.dni"
                        label="Usuario"
                        name="dni"
                        rules="required"
                        autocomplete="username"
                        :server-error="form.errors.dni"
                    />

                    <VInput
                        v-model="form.password"
                        label="Contraseña"
                        name="password"
                        type="password"
                        rules="required"
                        autocomplete="current-password"
                        :server-error="form.errors.password"
                    />

                    <button
                        type="submit"
                        class="w-full rounded-lg bg-orange-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-orange-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="form.processing"
                    >
                        Iniciar sesión
                    </button>

                    <VAlert v-if="status" variant="success" :message="status" />
                    <VAlert variant="error" :message="form.errors.credentials" />
                </VForm>

                <div v-if="canResetPassword" class="mt-6 text-center">
                    <Link
                        :href="route('password.request')"
                        class="text-sm text-slate-500 transition hover:text-orange-700"
                    >
                        ¿Olvidaste tu contraseña?
                    </Link>
                </div>
            </div>
        </section>
    </div>
</template>
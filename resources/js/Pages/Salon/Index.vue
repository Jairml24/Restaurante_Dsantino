<script setup>
    import { ref, computed } from "vue";
    import { router, usePoll } from "@inertiajs/vue3";
    import { ChevronDown, Users } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import { usePermisos } from "@/composables/usePermisos";

    const props = defineProps({
        salas: { type: Array, required: true },
    });

    const { can } = usePermisos();

    // Se refresca solo cada 5 segundos para ver los cambios de otros mozos
    usePoll(5000, { only: ["salas"] });

    // ---------- Estilo de las mesas ----------
    const estilos = {
        libre: "border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100",
        ocupada: "border-red-300 bg-red-50 text-red-800 hover:bg-red-100",
        por_cobrar: "border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100",
    };

    const etiquetas = { libre: "Libre", ocupada: "Ocupada", por_cobrar: "Por cobrar" };

    // ---------- Filtro ----------
    const filtro = ref("todas");

    const conteo = (mesas) => ({
        libre: mesas.filter((m) => m.estado === "libre").length,
        ocupada: mesas.filter((m) => m.estado === "ocupada").length,
        por_cobrar: mesas.filter((m) => m.estado === "por_cobrar").length,
    });

    const totales = computed(() => conteo(props.salas.flatMap((s) => s.mesas)));
    const totalMesas = computed(() => props.salas.reduce((n, s) => n + s.mesas.length, 0));

    const filtros = computed(() => [
        { clave: "todas", etiqueta: "Todas", n: totalMesas.value, activo: "bg-gray-800 text-white border-gray-800" },
        { clave: "libre", etiqueta: "Libres", n: totales.value.libre, activo: "bg-emerald-600 text-white border-emerald-600" },
        { clave: "ocupada", etiqueta: "Ocupadas", n: totales.value.ocupada, activo: "bg-red-600 text-white border-red-600" },
        { clave: "por_cobrar", etiqueta: "Por cobrar", n: totales.value.por_cobrar, activo: "bg-amber-500 text-white border-amber-500" },
    ]);

    const salasVisibles = computed(() =>
        props.salas
            .map((s) => ({
                ...s,
                resumen: conteo(s.mesas),
                visibles: filtro.value === "todas" ? s.mesas : s.mesas.filter((m) => m.estado === filtro.value),
            }))
            .filter((s) => s.visibles.length)
    );

    // ---------- Contraer / desplegar salas (se recuerda en este dispositivo) ----------
    const CLAVE = "salon.colapsadas";

    function cargar() {
        try {
            return JSON.parse(localStorage.getItem(CLAVE) || "{}");
        } catch {
            return {};
        }
    }

    function guardar() {
        try {
            localStorage.setItem(CLAVE, JSON.stringify(colapsadas.value));
        } catch {
            /* sin almacenamiento: simplemente no se recuerda */
        }
    }

    const colapsadas = ref(cargar());
    const estaAbierta = (id) => !colapsadas.value[id];

    function alternar(id) {
        colapsadas.value = { ...colapsadas.value, [id]: !colapsadas.value[id] };
        guardar();
    }

    const todasAbiertas = computed(() => props.salas.every((s) => estaAbierta(s.id)));

    function alternarTodas() {
        const nuevas = {};
        if (todasAbiertas.value) props.salas.forEach((s) => (nuevas[s.id] = true));
        colapsadas.value = nuevas;
        guardar();
    }

    // ---------- Tocar una mesa ----------
    const abriendo = ref(false);

    function tocar(mesa) {
        if (abriendo.value) return;

        if (mesa.estado === "libre") {
            if (!can("salon.abrir")) return;
            abriendo.value = true;
            router.post(route("salon.abrir", mesa.id), {}, { onFinish: () => (abriendo.value = false) });
            return;
        }

        router.visit(route("salon.cuenta", mesa.cuenta_id));
    }
</script>

<template>
    <AppLayout title="Mapa de mesas">
        <div class="space-y-3">
            <!-- Filtros -->
            <div class="flex items-center gap-2">
                <div class="-mx-1 flex flex-1 gap-1.5 overflow-x-auto px-1 pb-0.5">
                    <button
                        v-for="f in filtros"
                        :key="f.clave"
                        type="button"
                        class="shrink-0 rounded-full border px-3 py-1 text-sm font-semibold transition"
                        :class="filtro === f.clave ? f.activo : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'"
                        @click="filtro = f.clave"
                    >
                        {{ f.etiqueta }}
                        <span class="ml-0.5 opacity-80">{{ f.n }}</span>
                    </button>
                </div>

                <button
                    v-if="salas.length > 1"
                    type="button"
                    class="shrink-0 text-sm font-medium text-gray-600 hover:text-gray-900"
                    @click="alternarTodas"
                >
                    {{ todasAbiertas ? "Contraer todas" : "Desplegar todas" }}
                </button>
            </div>

            <p
                v-if="!salas.length"
                class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-500 shadow-sm"
            >
                No hay mesas activas. Crea salas y mesas en <b>Maestros</b>.
            </p>

            <p
                v-else-if="!salasVisibles.length"
                class="rounded-xl border border-gray-200 bg-white p-6 text-sm text-gray-500 shadow-sm"
            >
                No hay mesas con ese estado.
            </p>

            <!-- Salas -->
            <section
                v-for="sala in salasVisibles"
                :key="sala.id"
                class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm"
            >
                <button
                    type="button"
                    class="flex w-full items-center gap-3 px-3.5 py-2.5 text-left transition hover:bg-gray-50"
                    :aria-expanded="estaAbierta(sala.id)"
                    @click="alternar(sala.id)"
                >
                    <span class="h-6 w-1.5 shrink-0 rounded-full bg-primary-500"></span>

                    <span class="min-w-0 flex-1 truncate text-lg font-bold text-gray-900">{{ sala.nombre }}</span>

                    <!-- Contadores al costado -->
                    <span class="flex shrink-0 items-center gap-2.5 text-xs font-semibold">
                        <span class="inline-flex items-center gap-1 text-emerald-700" title="Libres">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>{{ sala.resumen.libre }}
                            <span class="hidden font-medium sm:inline">libres</span>
                        </span>
                        <span class="inline-flex items-center gap-1 text-red-700" title="Ocupadas">
                            <span class="h-2 w-2 rounded-full bg-red-500"></span>{{ sala.resumen.ocupada }}
                            <span class="hidden font-medium sm:inline">ocupadas</span>
                        </span>
                        <span
                            v-if="sala.resumen.por_cobrar"
                            class="inline-flex items-center gap-1 text-amber-700"
                            title="Por cobrar"
                        >
                            <span class="h-2 w-2 rounded-full bg-amber-500"></span>{{ sala.resumen.por_cobrar }}
                            <span class="hidden font-medium sm:inline">por cobrar</span>
                        </span>
                    </span>

                    <ChevronDown
                        :size="20"
                        class="shrink-0 text-gray-400 transition-transform duration-200"
                        :class="{ 'rotate-180': estaAbierta(sala.id) }"
                    />
                </button>

                <!-- Contenido que se pliega con animación -->
                <div
                    class="grid transition-[grid-template-rows] duration-300 ease-out"
                    :class="estaAbierta(sala.id) ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'"
                >
                    <div class="min-h-0 overflow-hidden">
                        <div
                            class="grid grid-cols-2 gap-2.5 border-t border-gray-100 p-3 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6"
                        >
                            <button
                                v-for="mesa in sala.visibles"
                                :key="mesa.id"
                                type="button"
                                class="flex min-h-[96px] flex-col justify-between rounded-xl border-2 p-3 text-left shadow-sm transition active:scale-[0.97]"
                                :class="estilos[mesa.estado]"
                                @click="tocar(mesa)"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-lg font-bold leading-tight">{{ mesa.nombre }}</span>
                                    <span class="inline-flex items-center gap-1 text-xs opacity-80">
                                        <Users :size="14" /> {{ mesa.capacidad }}
                                    </span>
                                </div>

                                <div class="text-xs">
                                    <p class="font-semibold">{{ etiquetas[mesa.estado] }}</p>
                                    <p v-if="mesa.desde" class="opacity-80">
                                        desde {{ mesa.desde }}
                                        <template v-if="mesa.cuentas > 1"> · {{ mesa.cuentas }} cuentas</template>
                                    </p>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
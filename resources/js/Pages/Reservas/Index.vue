<script setup>
    import { ref, computed, watch } from "vue";
    import { router, useForm } from "@inertiajs/vue3";
    import { ChevronLeft, ChevronRight, Plus, Trash2, Pencil } from "lucide-vue-next";
    import {  } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";
    import VInput from "@/Components/VInput.vue";
    import VSelect from "@/Components/VSelect.vue";
    import VForm from "@/Components/VForm.vue";
    import VModal from "@/Components/VModal.vue";
    import VConfirm from "@/Components/VConfirm.vue";
    import { usePermisos } from "@/composables/usePermisos";

    const props = defineProps({
        hoy: { type: String, required: true },
        fecha: { type: String, required: true },
        mes: { type: String, required: true },
        resumen: { type: Object, default: () => ({}) },
        reservas: { type: Array, default: () => [] },
        salas: { type: Array, default: () => [] },
        productos: { type: Array, default: () => [] },
        duraciones: { type: Array, default: () => [60, 90, 120, 150, 180, 240] },
    });

    const { can } = usePermisos();

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;
    const pad = (n) => String(n).padStart(2, "0");

    // ---------- Calendario ----------
    const anio = computed(() => Number(props.mes.split("-")[0]));
    const mesNum = computed(() => Number(props.mes.split("-")[1]));

    const tituloMes = computed(() => {
        const t = new Date(anio.value, mesNum.value - 1, 1).toLocaleDateString("es-PE", {
            month: "long",
            year: "numeric",
        });
        return t.charAt(0).toUpperCase() + t.slice(1);
    });

    const celdas = computed(() => {
        const primero = new Date(anio.value, mesNum.value - 1, 1);
        const vacias = (primero.getDay() + 6) % 7; // semana desde lunes
        const dias = new Date(anio.value, mesNum.value, 0).getDate();

        return [
            ...Array(vacias).fill(null),
            ...Array.from({ length: dias }, (_, i) => {
                const fecha = `${props.mes}-${pad(i + 1)}`;
                return { dia: i + 1, fecha, total: props.resumen[fecha] ?? 0 };
            }),
        ];
    });

    const fechaLarga = computed(() => {
        const [y, m, d] = props.fecha.split("-").map(Number);
        return new Date(y, m - 1, d).toLocaleDateString("es-PE", {
            weekday: "long",
            day: "numeric",
            month: "long",
        });
    });

    const fechaPasada = computed(() => props.fecha < props.hoy);

    function irA(fecha) {
        router.get(
            route("reservas.index"),
            { fecha },
            {
                preserveState: true,
                preserveScroll: true,
                only: ["fecha", "mes", "hoy", "resumen", "reservas"],
            }
        );
    }

    function cambiarMes(delta) {
        const d = new Date(anio.value, mesNum.value - 1 + delta, 1);
        const ym = `${d.getFullYear()}-${pad(d.getMonth() + 1)}`;
        irA(ym === props.hoy.slice(0, 7) ? props.hoy : `${ym}-01`);
    }

    // ---------- Resumen del día ----------
    const vigentes = computed(() => props.reservas.filter((r) => r.estado !== "cancelada"));
    const adelantos = computed(
        () => vigentes.value.reduce((n, r) => n + Math.round(Number(r.adelanto) * 100), 0) / 100
    );

    const estados = {
        reservada: { texto: "Pendiente", clase: "bg-amber-100 text-amber-800" },
        cumplida: { texto: "Atendida", clase: "bg-emerald-100 text-emerald-700" },
        no_asistio: { texto: "No asistió", clase: "bg-slate-200 text-slate-600" },
        cancelada: { texto: "Cancelada", clase: "bg-red-100 text-red-700" },
    };

    // ---------- Formulario ----------
    const form = useForm({
        cliente: "",
        telefono: "",
        personas: 2,
        hora: "13:00",
        duracion: 120,
        adelanto: "",
        nota: "",
        mesas: [],
        platos: [],
    });

    form.transform((d) => ({
        ...d,
        fecha: props.fecha,
        telefono: String(d.telefono ?? "").replace(/\D/g, ""),
        adelanto: String(d.adelanto ?? "").replace(",", ".") || 0,
        mesas: d.mesas.map(Number),
        platos: d.platos
            .filter((l) => l.producto_id)
            .map((l) => ({ producto_id: Number(l.producto_id), cantidad: parseInt(l.cantidad) || 1 })),
    }));

    const mostrarForm = ref(false);
    const editando = ref(null);
    const formKey = ref(0);

    function prepararForm(datos) {
        form.defaults(datos);
        form.reset();
        form.clearErrors();
        formKey.value++;
        mostrarForm.value = true;
    }

    function abrirNueva() {
        editando.value = null;
        prepararForm({
            cliente: "",
            telefono: "",
            personas: 2,
            hora: "13:00",
            duracion: 120,
            adelanto: "",
            nota: "",
            mesas: [],
            platos: [],
        });
    }

    function abrirEditar(r) {
        editando.value = r.id;
        prepararForm({
            cliente: r.cliente,
            telefono: r.telefono,
            personas: r.personas,
            hora: r.hora,
            duracion: r.duracion,
            adelanto: Number(r.adelanto) > 0 ? String(r.adelanto) : "",
            nota: r.nota ?? "",
            mesas: r.mesas.map((m) => m.id),
            platos: r.platos.map((p) => ({ producto_id: String(p.producto_id), cantidad: p.cantidad })),
        });
    }

    const opcionesDuracion = computed(() =>
        props.duraciones.map((m) => ({
            value: m,
            label: m % 60 === 0 ? `${m / 60} h` : `${Math.floor(m / 60)} h ${m % 60} min`,
        }))
    );

    // Mesas ocupadas en el rango elegido (solo reservas pendientes del día)
    const horaMin = computed(() => {
        const [h, m] = String(form.hora || "").split(":").map(Number);
        return Number.isFinite(h) && Number.isFinite(m) ? h * 60 + m : null;
    });

    const ocupadas = computed(() => {
        const o = {};
        if (horaMin.value === null) return o;
        const fin = horaMin.value + Number(form.duracion);

        for (const r of props.reservas) {
            if (r.estado !== "reservada" || r.id === editando.value) continue;
            if (horaMin.value < r.fin_min && fin > r.ini_min) {
                for (const m of r.mesas) o[m.id] = `${r.hora}–${r.hasta}`;
            }
        }
        return o;
    });

    // Si al cambiar la hora una mesa elegida queda ocupada, se desmarca
    watch(ocupadas, (o) => {
        form.mesas = form.mesas.filter((id) => !o[id]);
    });

    function alternarMesa(m) {
        if (ocupadas.value[m.id]) return;
        form.mesas = form.mesas.includes(m.id) ? form.mesas.filter((id) => id !== m.id) : [...form.mesas, m.id];
    }

    const capacidadElegida = computed(() =>
        props.salas
            .flatMap((s) => s.mesas)
            .filter((m) => form.mesas.includes(m.id))
            .reduce((n, m) => n + (m.capacidad ?? 0), 0)
    );

    const faltaCapacidad = computed(
        () => form.mesas.length > 0 && capacidadElegida.value > 0 && Number(form.personas) > capacidadElegida.value
    );

    // Platos (referencia)
    const opcionesPlato = (linea) =>
        props.productos
            .filter(
                (p) =>
                    String(p.id) === String(linea.producto_id) ||
                    !form.platos.some((l) => String(l.producto_id) === String(p.id))
            )
            .map((p) => ({ value: String(p.id), label: `${p.nombre} — ${soles(p.precio)}` }));

    function agregarPlato() {
        if (form.platos.length < 30) form.platos.push({ producto_id: "", cantidad: 1 });
    }

    function quitarPlato(i) {
        form.platos.splice(i, 1);
    }

    function guardar() {
        const opciones = {
            preserveScroll: true,
            onSuccess: () => (mostrarForm.value = false),
        };

        if (editando.value) {
            form.put(route("reservas.update", editando.value), opciones);
        } else {
            form.post(route("reservas.store"), opciones);
        }
    }

    // ---------- Cambiar estado ----------
    const mostrarEstado = ref(false);
    const objetivo = ref(null);
    const nuevoEstado = ref("cumplida");
    const cambio = useForm({ estado: "cumplida" });

    const textosEstado = {
        cumplida: { titulo: "Marcar como atendida", boton: "Sí, llegó", variante: "success", texto: "El cliente llegó y fue atendido." },
        no_asistio: { titulo: "Marcar como no asistió", boton: "No asistió", variante: "danger", texto: "Las mesas quedarán libres para ese horario." },
        cancelada: { titulo: "Cancelar reserva", boton: "Cancelar reserva", variante: "danger", texto: "Las mesas quedarán libres para ese horario." },
    };

    function pedirEstado(r, estado) {
        objetivo.value = r;
        nuevoEstado.value = estado;
        mostrarEstado.value = true;
    }

    function confirmarEstado() {
        cambio.estado = nuevoEstado.value;
        cambio.patch(route("reservas.estado", objetivo.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarEstado.value = false),
        });
    }
</script>

<template>
    <AppLayout title="Reservas">
        <div class="grid gap-4 lg:grid-cols-[360px_1fr]">
            <!-- Calendario -->
            <section class="self-start rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="mb-3 flex items-center justify-between">
                    <button
                        type="button"
                        class="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 active:bg-gray-100"
                        @click="cambiarMes(-1)"
                    >
                        <ChevronLeft :size="18" />
                    </button>
                    <div class="text-center">
                        <p class="text-base font-bold text-gray-900">{{ tituloMes }}</p>
                        <button
                            v-if="fecha !== hoy"
                            type="button"
                            class="text-xs font-semibold text-primary-600 hover:underline"
                            @click="irA(hoy)"
                        >
                            Ir a hoy
                        </button>
                    </div>
                    <button
                        type="button"
                        class="flex h-9 w-9 items-center justify-center rounded-lg border border-gray-300 bg-white text-gray-700 active:bg-gray-100"
                        @click="cambiarMes(1)"
                    >
                        <ChevronRight :size="18" />
                    </button>
                </div>

                <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold uppercase text-gray-400">
                    <span v-for="d in ['L', 'M', 'M', 'J', 'V', 'S', 'D']" :key="d + Math.random()">{{ d }}</span>
                </div>

                <div class="mt-1 grid grid-cols-7 gap-1">
                    <template v-for="(c, i) in celdas" :key="i">
                        <span v-if="!c" />
                        <button
                            v-else
                            type="button"
                            class="relative flex aspect-square flex-col items-center justify-center rounded-lg border text-sm font-semibold transition"
                            :class="[
                                c.fecha === fecha
                                    ? 'border-primary-600 bg-primary-600 text-white'
                                    : c.fecha === hoy
                                      ? 'border-primary-300 bg-primary-50 text-primary-700'
                                      : c.fecha < hoy
                                        ? 'border-transparent text-gray-400 hover:bg-gray-50'
                                        : 'border-transparent text-gray-800 hover:bg-gray-100',
                            ]"
                            @click="irA(c.fecha)"
                        >
                            {{ c.dia }}
                            <span
                                v-if="c.total"
                                class="absolute bottom-0.5 rounded-full px-1.5 text-[10px] font-bold leading-4"
                                :class="c.fecha === fecha ? 'bg-white/90 text-primary-700' : 'bg-primary-100 text-primary-700'"
                            >
                                {{ c.total }}
                            </span>
                        </button>
                    </template>
                </div>
            </section>

            <!-- Día elegido -->
            <section class="space-y-3">
                <div
                    class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-sm"
                >
                    <div>
                        <h2 class="text-lg font-bold capitalize text-gray-900">{{ fechaLarga }}</h2>
                        <p class="text-xs text-gray-500">
                            {{ vigentes.length }} reserva(s) · Adelantos anotados {{ soles(adelantos) }}
                        </p>
                    </div>
                    <VButton
                        v-if="can('reservas.crear')"
                        variant="success"
                        class="inline-flex items-center gap-2"
                        :disabled="fechaPasada"
                        :title="fechaPasada ? 'No se puede reservar en una fecha pasada' : ''"
                        @click="abrirNueva"
                    >
                        <Plus :size="16" :stroke-width="2.5" /> Nueva reserva
                    </VButton>
                </div>

                <p
                    v-if="!reservas.length"
                    class="rounded-2xl border border-gray-200 bg-white p-6 text-sm text-gray-500 shadow-sm"
                >
                    No hay reservas para este día.
                </p>

                <article
                    v-for="r in reservas"
                    :key="r.id"
                    class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm"
                    :class="r.estado === 'cancelada' || r.estado === 'no_asistio' ? 'opacity-70' : ''"
                >
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-500">{{ r.hora }} – {{ r.hasta }}</p>
                            <h3 class="truncate text-lg font-bold text-gray-900">{{ r.cliente }}</h3>
                            <p class="text-sm text-gray-600">Tel. {{ r.telefono }} · {{ r.personas }} persona(s)</p>
                        </div>
                        <span
                            class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                            :class="estados[r.estado]?.clase"
                        >
                            {{ estados[r.estado]?.texto }}
                        </span>
                    </div>

                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <span
                            v-for="m in r.mesas"
                            :key="m.id"
                            class="rounded-lg bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700"
                        >
                            {{ m.sala }} · {{ m.nombre }}
                        </span>
                    </div>

                    <p v-if="Number(r.adelanto) > 0" class="mt-2 text-sm font-semibold text-emerald-700">
                        Adelanto: {{ soles(r.adelanto) }}
                    </p>

                    <ul v-if="r.platos.length" class="mt-2 text-sm text-gray-600">
                        <li v-for="p in r.platos" :key="p.producto_id">{{ p.cantidad }}× {{ p.nombre }}</li>
                    </ul>

                    <p v-if="r.nota" class="mt-2 text-xs italic text-amber-700">“{{ r.nota }}”</p>

                    <div v-if="r.estado === 'reservada'" class="mt-3 flex flex-wrap gap-2 border-t border-gray-100 pt-3">
                        <VButton
                            v-if="can('reservas.estado')"
                            variant="success"
                            @click="pedirEstado(r, 'cumplida')"
                        >
                            Llegó
                        </VButton>
                        <VButton
                            v-if="can('reservas.editar')"
                            variant="secondary"
                            class="inline-flex items-center gap-1.5"
                            @click="abrirEditar(r)"
                        >
                            <Pencil :size="14" /> Editar
                        </VButton>
                        <VButton v-if="can('reservas.estado')" variant="secondary" @click="pedirEstado(r, 'no_asistio')">
                            No vino
                        </VButton>
                        <VButton v-if="can('reservas.estado')" variant="danger" @click="pedirEstado(r, 'cancelada')">
                            Cancelar
                        </VButton>
                    </div>
                </article>
            </section>
        </div>

        <!-- Crear / editar -->
        <VModal
            v-model="mostrarForm"
            size="lg"
            :title="(editando ? 'Editar reserva' : 'Nueva reserva') + ' · ' + fechaLarga"
        >
            <VForm id="form-reserva" :key="formKey" @submit="guardar" class="space-y-4">
                <div class="grid gap-3 sm:grid-cols-2">
                    <VInput
                        label="Cliente"
                        name="cliente"
                        rules="required"
                        v-model="form.cliente"
                        :server-error="form.errors.cliente"
                    />
                    <VInput
                        label="Teléfono (9 dígitos)"
                        name="telefono"
                        type="text"
                        inputmode="numeric"
                        maxlength="9"
                        rules="required"
                        v-model="form.telefono"
                        :server-error="form.errors.telefono"
                    />
                    <VInput
                        label="Hora"
                        name="hora"
                        type="time"
                        rules="required"
                        v-model="form.hora"
                        :server-error="form.errors.hora"
                    />
                    <VSelect
                        label="Duración"
                        name="duracion"
                        :options="opcionesDuracion"
                        v-model="form.duracion"
                        :server-error="form.errors.duracion"
                    />
                    <VInput
                        label="Personas"
                        name="personas"
                        type="number"
                        min="1"
                        rules="required"
                        v-model="form.personas"
                        :server-error="form.errors.personas"
                    />
                    <VInput
                        label="Adelanto (S/, opcional)"
                        name="adelanto"
                        type="text"
                        inputmode="decimal"
                        placeholder="0.00"
                        v-model="form.adelanto"
                        :server-error="form.errors.adelanto"
                    />
                </div>

                <!-- Mesas -->
                <div class="rounded-2xl border border-gray-200 bg-gray-50 p-3">
                    <p class="mb-2 text-sm font-bold text-gray-800">Mesas a reservar</p>

                    <div v-for="s in salas" :key="s.id" class="mb-2">
                        <p class="mb-1 text-xs font-semibold uppercase text-gray-500">{{ s.nombre }}</p>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="m in s.mesas"
                                :key="m.id"
                                type="button"
                                class="rounded-lg border px-3 py-1.5 text-left text-sm font-semibold transition"
                                :class="
                                    ocupadas[m.id]
                                        ? 'cursor-not-allowed border-gray-200 bg-gray-100 text-gray-400'
                                        : form.mesas.includes(m.id)
                                          ? 'border-primary-600 bg-primary-600 text-white'
                                          : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                                "
                                :disabled="!!ocupadas[m.id]"
                                @click="alternarMesa(m)"
                            >
                                {{ m.nombre }}
                                <span class="block text-[10px] font-medium opacity-80">
                                    {{ ocupadas[m.id] ? `Ocupada ${ocupadas[m.id]}` : `${m.capacidad} pers.` }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <p v-if="faltaCapacidad" class="mt-1 text-xs font-semibold text-amber-700">
                        Las mesas elegidas caben {{ capacidadElegida }} persona(s) y la reserva es para
                        {{ form.personas }}.
                    </p>
                    <p v-if="form.errors.mesas" class="mt-1 text-xs font-semibold text-red-600">{{ form.errors.mesas }}</p>
                </div>

                <!-- Platos (referencia) -->
                <div class="rounded-2xl border border-gray-200 bg-gray-50 p-3">
                    <p class="mb-2 text-sm font-bold text-gray-800">
                        Platos <span class="font-normal text-gray-500">(opcional, de referencia)</span>
                    </p>

                    <div class="space-y-2">
                        <div
                            v-for="(l, i) in form.platos"
                            :key="i"
                            class="grid grid-cols-[1fr_90px_auto] items-end gap-2"
                        >
                            <VSelect
                                label="Plato"
                                :name="`plato-${i}`"
                                :options="opcionesPlato(l)"
                                v-model="l.producto_id"
                                :server-error="form.errors[`platos.${i}.producto_id`]"
                            />
                            <VInput
                                label="Cant."
                                :name="`cant-${i}`"
                                type="number"
                                min="1"
                                max="99"
                                v-model="l.cantidad"
                                :server-error="form.errors[`platos.${i}.cantidad`]"
                            />
                            <button
                                type="button"
                                class="mb-0.5 flex h-10 w-10 items-center justify-center rounded-lg border border-red-200 bg-white text-red-600 hover:bg-red-50"
                                @click="quitarPlato(i)"
                            >
                                <Trash2 :size="16" />
                            </button>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold text-gray-700 hover:text-gray-900"
                        @click="agregarPlato"
                    >
                        <Plus :size="16" /> Agregar plato
                    </button>
                </div>

                <VInput
                    label="Nota (cumpleaños, alergias...)"
                    name="nota"
                    v-model="form.nota"
                    :server-error="form.errors.nota"
                />
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarForm = false">Cancelar</VButton>
                <VButton
                    variant="success"
                    type="submit"
                    form="form-reserva"
                    :disabled="form.processing || !form.mesas.length"
                >
                    {{ editando ? "Guardar cambios" : "Registrar reserva" }}
                </VButton>
            </template>
        </VModal>

        <!-- Confirmar cambio de estado -->
        <VConfirm
            v-model="mostrarEstado"
            :title="textosEstado[nuevoEstado].titulo"
            :confirm-text="textosEstado[nuevoEstado].boton"
            :variant="textosEstado[nuevoEstado].variante"
            :loading="cambio.processing"
            @confirm="confirmarEstado"
        >
            Reserva de <span class="font-semibold text-slate-900">{{ objetivo?.cliente }}</span>
            ({{ objetivo?.hora }}). {{ textosEstado[nuevoEstado].texto }}
        </VConfirm>
    </AppLayout>
</template>
<script setup>
    import { ref, computed, watch } from "vue";
    import { router } from "@inertiajs/vue3";
    import { Bar } from "vue-chartjs";
    import { Chart as ChartJS, BarElement, CategoryScale, LinearScale, Tooltip } from "chart.js";
    import { Wallet, Receipt, TrendingUp } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VInput from "@/Components/VInput.vue";

    // Plugin propio: escribe valor y % sobre (o dentro de) cada barra, sin salirse del gráfico
    const etiquetasBarras = {
        id: "etiquetasBarras",
        defaults: { textos: null, rotar: false, tamano: 11 },
        afterDatasetsDraw(chart, _args, opts) {
            const textos = opts?.textos;
            if (!textos) return;

            const { ctx } = chart;
            const horizontal = chart.options.indexAxis === "y";
            const tamano = opts.tamano ?? 11;
            const alto = tamano + 2;
            const OSCURO = "#374151";

            ctx.save();
            ctx.font = `600 ${tamano}px ${ChartJS.defaults.font.family}`;
            ctx.textBaseline = "middle";

            chart.getDatasetMeta(0).data.forEach((bar, i) => {
                const lineas = textos[i];
                if (!lineas || !lineas.length) return;

                const ancho = Math.max(...lineas.map((l) => ctx.measureText(l).width));
                const bloque = lineas.length * alto;

                if (horizontal) {
                    // Barras horizontales: texto a la derecha; si no cabe, dentro de la barra
                    const fuera = bar.x + 6 + ancho <= chart.width - 2;
                    ctx.fillStyle = fuera ? OSCURO : "#ffffff";
                    ctx.textAlign = fuera ? "left" : "right";
                    const x = fuera ? bar.x + 6 : bar.x - 6;

                    lineas.forEach((l, k) => ctx.fillText(l, x, bar.y - bloque / 2 + alto * (k + 0.5)));
                } else if (opts.rotar) {
                    // Barras verticales con texto vertical
                    const fuera = bar.y - 6 - ancho >= 0;
                    ctx.save();
                    ctx.fillStyle = fuera ? OSCURO : "#ffffff";
                    ctx.textAlign = fuera ? "left" : "right";
                    ctx.translate(bar.x, fuera ? bar.y - 6 : bar.y + 6);
                    ctx.rotate(-Math.PI / 2);
                    ctx.fillText(lineas[0], 0, 0);
                    ctx.restore();
                } else {
                    // Barras verticales con texto horizontal: arriba; si no cabe, dentro
                    const fuera = bar.y - 4 - bloque >= 0;
                    ctx.fillStyle = fuera ? OSCURO : "#ffffff";
                    ctx.textAlign = "center";
                    const inicio = fuera ? bar.y - 4 - bloque : bar.y + 4;

                    lineas.forEach((l, k) => ctx.fillText(l, bar.x, inicio + alto * (k + 0.5)));
                }
            });

            ctx.restore();
        },
    };

    ChartJS.register(BarElement, CategoryScale, LinearScale, Tooltip, etiquetasBarras);

    const props = defineProps({
        hoy: { type: String, required: true },
        filtros: { type: Object, required: true },
        kpi: { type: Object, required: true },
        serie: { type: Array, default: () => [] },
        medios: { type: Array, default: () => [] },
        turnos: { type: Array, default: () => [] },
        platos: { type: Array, default: () => [] },
        mesas: { type: Array, default: () => [] },
        horas: { type: Array, default: () => [] },
        dias: { type: Array, default: () => [] },
        canales: { type: Array, default: () => [] },
        comparativo: { type: Object, default: () => ({ meses: [], dia: 1 }) },
    });

    const soles = (n) => `S/ ${Number(n ?? 0).toFixed(2)}`;
    const pad = (n) => String(n).padStart(2, "0");
    const fmt = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    const aFecha = (s) => {
        const [y, m, d] = s.split("-").map(Number);
        return new Date(y, m - 1, d);
    };

    // Números para las etiquetas
    const pct = (parte, total) => (total > 0 ? (parte / total) * 100 : 0);
    const textoPct = (p) => (p > 0 && p < 1 ? "<1%" : p >= 10 ? `${Math.round(p)}%` : `${p.toFixed(1)}%`);
    const entero = (v) => Math.round(v).toLocaleString("en-US");
    const duracion = (min) => {
        const m = Math.round(min);
        return m >= 60 ? `${Math.floor(m / 60)} h ${m % 60} min` : `${m} min`;
    };

    // Variación entre dos montos (null si no hay base para comparar)
    const cambio = (actual, base) => (base > 0 ? ((actual - base) / base) * 100 : null);
    const textoVar = (v) => (v === null || v === undefined ? "—" : `${v >= 0 ? "▲" : "▼"} ${Math.abs(v).toFixed(1)}%`);
    const claseVar = (v) =>
        v === null || v === undefined ? "text-gray-400" : v >= 0 ? "text-emerald-600" : "text-red-600";

    const tab = ref("ventas");

    // Colores de las barras: naranja, celeste, verde, violeta, ámbar, rosa, turquesa, índigo, rojo, lima
    const PALETA = [
        "#ea580c",
        "#0ea5e9",
        "#10b981",
        "#8b5cf6",
        "#f59e0b",
        "#ec4899",
        "#14b8a6",
        "#6366f1",
        "#ef4444",
        "#84cc16",
    ];
    const color = (i) => PALETA[i % PALETA.length];

    // ---------- Filtros ----------
    const desde = ref(props.filtros.desde);
    const hasta = ref(props.filtros.hasta);
    const agrupar = ref(props.filtros.agrupar);

    function aplicar() {
        if (!desde.value || !hasta.value) return;
        if (
            desde.value === props.filtros.desde &&
            hasta.value === props.filtros.hasta &&
            agrupar.value === props.filtros.agrupar
        )
            return;

        router.get(
            route("reportes.index"),
            { desde: desde.value, hasta: hasta.value, agrupar: agrupar.value },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ["filtros", "kpi", "serie", "medios", "turnos", "platos", "mesas", "horas", "dias", "canales"],
            }
        );
    }

    watch([desde, hasta, agrupar], aplicar);

    // El servidor puede corregir el rango (invertido o demasiado largo)
    watch(
        () => props.filtros,
        (f) => {
            desde.value = f.desde;
            hasta.value = f.hasta;
            agrupar.value = f.agrupar;
        }
    );

    const atajos = computed(() => {
        const h = aFecha(props.hoy);
        const lunes = new Date(h.getFullYear(), h.getMonth(), h.getDate() - ((h.getDay() + 6) % 7));
        const mesIni = new Date(h.getFullYear(), h.getMonth(), 1);
        const mesPasadoIni = new Date(h.getFullYear(), h.getMonth() - 1, 1);
        const mesPasadoFin = new Date(h.getFullYear(), h.getMonth(), 0);
        const hace30 = new Date(h.getFullYear(), h.getMonth(), h.getDate() - 29);

        return [
            { texto: "Hoy", desde: fmt(h), hasta: fmt(h) },
            { texto: "Esta semana", desde: fmt(lunes), hasta: fmt(h) },
            { texto: "Este mes", desde: fmt(mesIni), hasta: fmt(h) },
            { texto: "Mes pasado", desde: fmt(mesPasadoIni), hasta: fmt(mesPasadoFin) },
            { texto: "Últimos 30 días", desde: fmt(hace30), hasta: fmt(h) },
        ];
    });

    function usarAtajo(a) {
        desde.value = a.desde;
        hasta.value = a.hasta;
    }

    const agrupaciones = [
        { valor: "dia", texto: "Día" },
        { valor: "semana", texto: "Semana" },
        { valor: "mes", texto: "Mes" },
    ];

    // ---------- Gráfico de ventas ----------
    const mejorIdx = computed(() => {
        let idx = -1;
        let max = 0;
        props.serie.forEach((s, i) => {
            if (s.total > max) {
                max = s.total;
                idx = i;
            }
        });
        return idx;
    });

    const mejor = computed(() => (mejorIdx.value >= 0 ? props.serie[mejorIdx.value] : null));

    // h = texto horizontal (≤10 barras) · v = texto vertical (≤40) · ninguno = demasiadas barras
    const modoVentas = computed(() => {
        const n = props.serie.length;
        return n <= 10 ? "h" : n <= 40 ? "v" : "ninguno";
    });

    const textosVentas = computed(() => {
        if (modoVentas.value === "ninguno") return null;

        return props.serie.map((s) => {
            if (s.total <= 0) return null;
            const p = textoPct(pct(s.total, props.kpi.total));
            return modoVentas.value === "h" ? [`S/ ${entero(s.total)}`, p] : [`${entero(s.total)} · ${p}`];
        });
    });

    const datosVentas = computed(() => ({
        labels: props.serie.map((s) => s.etiqueta),
        datasets: [
            {
                label: "Ventas",
                data: props.serie.map((s) => s.total),
                backgroundColor: props.serie.map((_, i) => (i === mejorIdx.value ? "#10b981" : "#6366f1")),
                hoverBackgroundColor: "#f59e0b",
                borderRadius: 6,
                maxBarThickness: 40,
            },
        ],
    }));

    const opcionesVentas = computed(() => ({
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { top: 6, right: 8 } },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (c) => ` ${soles(c.parsed.y)} · ${textoPct(pct(c.parsed.y, props.kpi.total))}`,
                },
            },
            etiquetasBarras: { textos: textosVentas.value, rotar: modoVentas.value === "v" },
        },
        scales: {
            // "grace" deja aire sobre la barra más alta para que quepa el número
            y: {
                beginAtZero: true,
                grace: modoVentas.value === "v" ? "40%" : "20%",
                ticks: { callback: (v) => `S/ ${v}` },
            },
            x: { grid: { display: false }, ticks: { autoSkipPadding: 6, maxRotation: 60 } },
        },
    }));

    // ---------- Canales de venta ----------
    const COLOR_CANAL = { salon: "#6366f1", delivery: "#f97316", llevar: "#8b5cf6" };
    const totalCanales = computed(() => props.canales.reduce((n, c) => n + c.total, 0));
    const pctCanal = (c) => pct(c.total, totalCanales.value);

    // ---------- Gráfico de platos ----------
    const top10 = computed(() => props.platos.slice(0, 10));

    const datosPlatos = computed(() => ({
        labels: top10.value.map((p) => p.nombre),
        datasets: [
            {
                label: "Unidades",
                data: top10.value.map((p) => p.unidades),
                backgroundColor: top10.value.map((_, i) => color(i)),
                borderRadius: 6,
                maxBarThickness: 28,
            },
        ],
    }));

    // Recorta nombres largos en el eje para no robar espacio al gráfico
    function recortar(value) {
        const t = this.getLabelForValue(value);
        return t.length > 22 ? `${t.slice(0, 21)}…` : t;
    }

    const opcionesPlatos = computed(() => ({
        indexAxis: "y",
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { right: 8 } },
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: (c) => ` ${c.parsed.x} unidades` } },
            etiquetasBarras: { textos: top10.value.map((p) => [`${p.unidades} u`]) },
        },
        scales: {
            x: { beginAtZero: true, grace: "25%", ticks: { precision: 0 } },
            y: { grid: { display: false }, ticks: { autoSkip: false, callback: recortar } },
        },
    }));

    const altoPlatos = computed(() => `${Math.max(top10.value.length * 40, 120)}px`);
    const totalMedios = computed(() => props.medios.reduce((n, m) => n + m.total, 0));

    // ---------- Operación: horas pico, días y mesas ----------
    function mejorDe(lista) {
        let best = null;
        for (const x of lista) {
            if (!best || x.cuentas > best.cuentas || (x.cuentas === best.cuentas && x.total > best.total)) best = x;
        }
        return best && best.cuentas > 0 ? best : null;
    }

    const picoHora = computed(() => mejorDe(props.horas));
    const mejorDia = computed(() => mejorDe(props.dias));

    const datosConteo = (lista, base, destacado, resaltada) => ({
        labels: lista.map((x) => x.etiqueta),
        datasets: [
            {
                label: "Cuentas",
                data: lista.map((x) => x.cuentas),
                backgroundColor: lista.map((x) => (x === resaltada ? destacado : base)),
                hoverBackgroundColor: "#f59e0b",
                borderRadius: 6,
                maxBarThickness: 36,
            },
        ],
    });

    const opcionesConteo = (lista) => ({
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { top: 6, right: 8 } },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (c) => {
                        const x = lista[c.dataIndex];
                        return ` ${x.cuentas} cuenta(s) · ${soles(x.total)}`;
                    },
                },
            },
            etiquetasBarras: { textos: lista.map((x) => (x.cuentas > 0 ? [String(x.cuentas)] : null)) },
        },
        scales: {
            y: { beginAtZero: true, grace: "20%", ticks: { precision: 0 } },
            x: { grid: { display: false }, ticks: { autoSkipPadding: 4 } },
        },
    });

    const datosHoras = computed(() => datosConteo(props.horas, "#0ea5e9", "#f97316", picoHora.value));
    const opcionesHoras = computed(() => opcionesConteo(props.horas));
    const datosDias = computed(() => datosConteo(props.dias, "#8b5cf6", "#10b981", mejorDia.value));
    const opcionesDias = computed(() => opcionesConteo(props.dias));

    const top10Mesas = computed(() => props.mesas.slice(0, 10));
    const nombreMesa = (m) => `${m.sala} · ${m.mesa}`;

    const datosMesas = computed(() => ({
        labels: top10Mesas.value.map(nombreMesa),
        datasets: [
            {
                label: "Cuentas",
                data: top10Mesas.value.map((m) => m.atendidas),
                backgroundColor: top10Mesas.value.map((_, i) => color(i)),
                borderRadius: 6,
                maxBarThickness: 28,
            },
        ],
    }));

    const opcionesMesas = computed(() => ({
        indexAxis: "y",
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { right: 8 } },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (c) => {
                        const m = top10Mesas.value[c.dataIndex];
                        return ` ${m.atendidas} cuenta(s) · ${soles(m.total)}`;
                    },
                },
            },
            etiquetasBarras: { textos: top10Mesas.value.map((m) => [`${m.atendidas} cuentas`]) },
        },
        scales: {
            x: { beginAtZero: true, grace: "30%", ticks: { precision: 0 } },
            y: { grid: { display: false }, ticks: { autoSkip: false, callback: recortar } },
        },
    }));

    const altoMesas = computed(() => `${Math.max(top10Mesas.value.length * 40, 120)}px`);

    // ---------- Comparativo mensual ----------
    const meses = computed(() => props.comparativo.meses ?? []);
    const mesesTabla = computed(() => [...meses.value].reverse());
    const hayMeses = computed(() => meses.value.some((m) => m.total > 0));

    // Mejor mes entre los ya cerrados
    const mejorMesIdx = computed(() => {
        let idx = -1;
        let max = 0;
        meses.value.forEach((m, i) => {
            if (!m.en_curso && m.total > max) {
                max = m.total;
                idx = i;
            }
        });
        return idx;
    });

    const datosMeses = computed(() => ({
        labels: meses.value.map((m) => m.etiqueta),
        datasets: [
            {
                label: "Ventas",
                data: meses.value.map((m) => m.total),
                backgroundColor: meses.value.map((m, i) =>
                    m.en_curso ? "#f59e0b" : i === mejorMesIdx.value ? "#10b981" : "#6366f1"
                ),
                hoverBackgroundColor: "#ea580c",
                borderRadius: 6,
                maxBarThickness: 44,
            },
        ],
    }));

    const opcionesMeses = computed(() => ({
        responsive: true,
        maintainAspectRatio: false,
        layout: { padding: { top: 6, right: 8 } },
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: (c) => {
                        const m = meses.value[c.dataIndex];
                        return ` ${soles(m.total)} · ${m.cantidad} comprobantes`;
                    },
                },
            },
            etiquetasBarras: {
                textos: meses.value.map((m) => (m.total > 0 ? [entero(m.total)] : null)),
                rotar: true,
            },
        },
        scales: {
            y: { beginAtZero: true, grace: "40%", ticks: { callback: (v) => `S/ ${v}` } },
            x: { grid: { display: false }, ticks: { maxRotation: 60, autoSkip: false } },
        },
    }));

    const actual = computed(() => props.comparativo.actual ?? { total: 0, cantidad: 0, etiqueta: "" });
    const tramo = computed(() => props.comparativo.anterior_tramo ?? { total: 0, cantidad: 0, etiqueta: "" });
    const mesPasado = computed(() => props.comparativo.anterior_mes ?? { total: 0, cantidad: 0, etiqueta: "" });
    const varTramo = computed(() => cambio(actual.value.total, tramo.value.total));

    const tabs = [
        { id: "ventas", texto: "Ventas" },
        { id: "platos", texto: "Platos más vendidos" },
        { id: "operacion", texto: "Operación" },
        { id: "comparativo", texto: "Comparativo" },
    ];
</script>

<template>
    <AppLayout title="Reportes">
        <div class="space-y-4">
            <!-- Filtros -->
            <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                <div class="grid gap-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                    <VInput label="Desde" name="desde" type="date" v-model="desde" />
                    <VInput label="Hasta" name="hasta" type="date" v-model="hasta" />

                    <div>
                        <p class="mb-1 text-sm font-medium text-gray-700">Agrupar por</p>
                        <div class="inline-flex overflow-hidden rounded-lg border border-gray-300">
                            <button
                                v-for="a in agrupaciones"
                                :key="a.valor"
                                type="button"
                                class="px-3 py-2 text-sm font-semibold transition"
                                :class="
                                    agrupar === a.valor
                                        ? 'bg-gray-800 text-white'
                                        : 'bg-white text-gray-700 hover:bg-gray-50'
                                "
                                @click="agrupar = a.valor"
                            >
                                {{ a.texto }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap gap-1.5">
                    <button
                        v-for="a in atajos"
                        :key="a.texto"
                        type="button"
                        class="rounded-full border px-3 py-1 text-xs font-semibold transition"
                        :class="
                            desde === a.desde && hasta === a.hasta
                                ? 'border-primary-600 bg-primary-600 text-white'
                                : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                        "
                        @click="usarAtajo(a)"
                    >
                        {{ a.texto }}
                    </button>
                </div>
            </div>

            <!-- Totales -->
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 shadow-sm">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-500 text-white">
                        <Wallet :size="22" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-emerald-800">Total vendido</p>
                        <p class="text-2xl font-extrabold text-emerald-900">{{ soles(kpi.total) }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-2xl border border-sky-200 bg-sky-50 px-4 py-3 shadow-sm">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-500 text-white">
                        <Receipt :size="22" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-sky-800">Comprobantes emitidos</p>
                        <p class="text-2xl font-extrabold text-sky-900">{{ kpi.cantidad }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-2xl border border-violet-200 bg-violet-50 px-4 py-3 shadow-sm">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-violet-500 text-white">
                        <TrendingUp :size="22" />
                    </span>
                    <div>
                        <p class="text-xs font-semibold text-violet-800">Ticket promedio</p>
                        <p class="text-2xl font-extrabold text-violet-900">{{ soles(kpi.promedio) }}</p>
                    </div>
                </div>
            </div>

            <!-- Pestañas -->
            <div class="grid grid-cols-2 gap-2 sm:max-w-2xl sm:grid-cols-4">
                <button
                    v-for="t in tabs"
                    :key="t.id"
                    type="button"
                    class="rounded-xl border px-2 py-2 text-sm font-semibold transition"
                    :class="
                        tab === t.id
                            ? 'border-gray-800 bg-gray-800 text-white'
                            : 'border-gray-300 bg-white text-gray-700'
                    "
                    @click="tab = t.id"
                >
                    {{ t.texto }}
                </button>
            </div>

            <!-- Ventas -->
            <template v-if="tab === 'ventas'">
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-gray-900">
                            Ventas por {{ agrupar === "dia" ? "día" : agrupar === "semana" ? "semana" : "mes" }}
                        </h3>
                        <span v-if="mejor" class="flex items-center gap-1.5 text-xs font-semibold text-gray-600">
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500" />
                            Mejor: {{ mejor.etiqueta }} · {{ soles(mejor.total) }}
                        </span>
                    </div>
                    <p v-if="!kpi.cantidad" class="py-8 text-center text-sm text-gray-500">
                        No hay ventas en este rango.
                    </p>
                    <div v-else class="h-72">
                        <Bar :data="datosVentas" :options="opcionesVentas" />
                    </div>
                    <p v-if="kpi.cantidad && modoVentas === 'ninguno'" class="mt-2 text-xs text-gray-500">
                        Son muchas barras para mostrar los números: agrupa por semana o por mes.
                    </p>
                </div>

                <!-- Por canal de venta -->
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-gray-900">Por canal de venta</h3>
                    <p v-if="!kpi.cantidad || !totalCanales" class="text-sm text-gray-500">
                        Sin ventas en este rango.
                    </p>

                    <template v-else>
                        <div class="flex h-3 overflow-hidden rounded-full bg-gray-100">
                            <div
                                v-for="c in canales"
                                :key="c.tipo"
                                class="h-full"
                                :style="{ width: `${pctCanal(c)}%`, backgroundColor: COLOR_CANAL[c.tipo] }"
                            />
                        </div>

                        <div class="mt-3 grid gap-3" :class="canales.length === 3 ? 'sm:grid-cols-3' : 'sm:grid-cols-2'">
                            <div v-for="c in canales" :key="c.tipo" class="rounded-xl border border-gray-200 px-4 py-3">
                                <p class="flex items-center gap-2 text-sm font-semibold text-gray-700">
                                    <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: COLOR_CANAL[c.tipo] }" />
                                    {{ c.etiqueta }}
                                </p>
                                <p class="mt-1 text-2xl font-extrabold text-gray-900">{{ soles(c.total) }}</p>
                                <p class="text-xs font-semibold text-gray-500">
                                    {{ textoPct(pctCanal(c)) }} de las ventas
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ c.cuentas }} cuenta(s) · promedio {{ soles(c.promedio) }}
                                </p>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="grid gap-4 lg:grid-cols-[1fr_320px]">
                    <!-- Por turno -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <h3 class="mb-3 text-sm font-semibold text-gray-900">Ventas por turno</h3>
                        <p v-if="!turnos.length" class="text-sm text-gray-500">No hubo turnos en este rango.</p>
                        <div v-else class="overflow-x-auto">
                            <table class="w-full min-w-[480px] text-left text-sm">
                                <thead class="text-xs uppercase text-gray-500">
                                    <tr>
                                        <th class="py-2 pr-3">Caja</th>
                                        <th class="py-2 pr-3">Cajero</th>
                                        <th class="py-2 pr-3">Apertura</th>
                                        <th class="py-2 pr-3">Cierre</th>
                                        <th class="py-2 pr-3 text-right">Tickets</th>
                                        <th class="py-2 text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="t in turnos" :key="t.id">
                                        <td class="py-2 pr-3 font-semibold text-gray-900">Caja N° {{ t.id }}</td>
                                        <td class="py-2 pr-3 text-gray-700">{{ t.cajero }}</td>
                                        <td class="py-2 pr-3 text-gray-700">{{ t.abierto_at }}</td>
                                        <td class="py-2 pr-3 text-gray-700">
                                            <span v-if="t.cerrado_at">{{ t.cerrado_at }}</span>
                                            <span v-else class="font-semibold text-emerald-700">Abierto</span>
                                        </td>
                                        <td class="py-2 pr-3 text-right text-gray-700">{{ t.cantidad }}</td>
                                        <td class="py-2 text-right font-bold text-gray-900">{{ soles(t.total) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Por medio de pago -->
                    <div class="self-start rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <h3 class="mb-3 text-sm font-semibold text-gray-900">Por medio de pago</h3>
                        <p v-if="!medios.length" class="text-sm text-gray-500">Sin cobros en este rango.</p>
                        <ul v-else class="space-y-3">
                            <li v-for="(m, i) in medios" :key="m.medio">
                                <div class="flex justify-between text-sm">
                                    <span class="font-medium text-gray-700">{{ m.medio }}</span>
                                    <span class="font-bold text-gray-900">{{ soles(m.total) }}</span>
                                </div>
                                <div class="mt-1 h-2 overflow-hidden rounded-full bg-gray-100">
                                    <div
                                        class="h-full rounded-full"
                                        :style="{
                                            backgroundColor: color(i + 1),
                                            width: totalMedios ? `${(m.total / totalMedios) * 100}%` : '0%',
                                        }"
                                    />
                                </div>
                                <p class="mt-0.5 text-right text-[11px] text-gray-500">
                                    {{ totalMedios ? ((m.total / totalMedios) * 100).toFixed(0) : 0 }}%
                                </p>
                            </li>
                        </ul>
                    </div>
                </div>
            </template>

            <!-- Platos más vendidos -->
            <template v-else-if="tab === 'platos'">
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-gray-900">Top 10 por unidades vendidas</h3>
                    <p v-if="!platos.length" class="py-8 text-center text-sm text-gray-500">
                        No hay platos vendidos en este rango.
                    </p>
                    <div v-else :style="{ height: altoPlatos }">
                        <Bar :data="datosPlatos" :options="opcionesPlatos" />
                    </div>
                </div>

                <div v-if="platos.length" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-gray-900">Ranking</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[420px] text-left text-sm">
                            <thead class="text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="py-2 pr-3">#</th>
                                    <th class="py-2 pr-3">Plato</th>
                                    <th class="py-2 pr-3 text-right">Unidades</th>
                                    <th class="py-2 text-right">Importe</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="(p, i) in platos" :key="p.nombre">
                                    <td class="py-2 pr-3 text-gray-500">{{ i + 1 }}</td>
                                    <td class="py-2 pr-3 font-semibold text-gray-900">
                                        <span
                                            v-if="i < 10"
                                            class="mr-1.5 inline-block h-2.5 w-2.5 rounded-full align-middle"
                                            :style="{ backgroundColor: color(i) }"
                                        />
                                        {{ p.nombre }}
                                        <span
                                            v-if="p.promo"
                                            class="ml-1 rounded-full bg-primary-100 px-2 py-0.5 text-[10px] font-bold text-primary-700"
                                        >
                                            Promo
                                        </span>
                                    </td>
                                    <td class="py-2 pr-3 text-right font-bold text-gray-900">{{ p.unidades }}</td>
                                    <td class="py-2 text-right text-gray-700">{{ soles(p.total) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </template>

            <!-- Operación: horas pico, días y mesas -->
            <template v-else-if="tab === 'operacion'">
                <div class="grid gap-4 lg:grid-cols-2">
                    <!-- Horas pico -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-gray-900">Horas pico</h3>
                            <span v-if="picoHora" class="flex items-center gap-1.5 text-xs font-semibold text-gray-600">
                                <span class="h-2.5 w-2.5 rounded-full bg-orange-500" />
                                Pico: {{ picoHora.etiqueta }} – {{ String(picoHora.hora + 1).padStart(2, "0") }}:00 ·
                                {{ picoHora.cuentas }} cuentas
                            </span>
                        </div>
                        <p v-if="!horas.length" class="py-8 text-center text-sm text-gray-500">
                            No hay cuentas cobradas en este rango.
                        </p>
                        <div v-else class="h-64">
                            <Bar :data="datosHoras" :options="opcionesHoras" />
                        </div>
                        <p v-if="horas.length" class="mt-2 text-xs text-gray-500">
                            Cuentas según la hora en que se abrieron (cuándo llega la gente).
                        </p>
                    </div>

                    <!-- Días de la semana -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-gray-900">Días de la semana</h3>
                            <span v-if="mejorDia" class="flex items-center gap-1.5 text-xs font-semibold text-gray-600">
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500" />
                                Más fuerte: {{ mejorDia.etiqueta }} · {{ mejorDia.cuentas }} cuentas
                            </span>
                        </div>
                        <p v-if="!mejorDia" class="py-8 text-center text-sm text-gray-500">
                            No hay cuentas cobradas en este rango.
                        </p>
                        <div v-else class="h-64">
                            <Bar :data="datosDias" :options="opcionesDias" />
                        </div>
                        <p v-if="mejorDia" class="mt-2 text-xs text-gray-500">
                            Suma de todos los lunes, martes, etc. del rango elegido.
                        </p>
                    </div>
                </div>

                <!-- Mesas más utilizadas -->
                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-gray-900">Mesas más utilizadas</h3>
                    <p v-if="!mesas.length" class="py-8 text-center text-sm text-gray-500">
                        No hay cuentas de salón cobradas en este rango.
                    </p>

                    <template v-else>
                        <div :style="{ height: altoMesas }">
                            <Bar :data="datosMesas" :options="opcionesMesas" />
                        </div>

                        <div class="mt-4 overflow-x-auto">
                            <table class="w-full min-w-[460px] text-left text-sm">
                                <thead class="text-xs uppercase text-gray-500">
                                    <tr>
                                        <th class="py-2 pr-3">#</th>
                                        <th class="py-2 pr-3">Mesa</th>
                                        <th class="py-2 pr-3 text-right">Cuentas</th>
                                        <th class="py-2 pr-3 text-right">Ventas</th>
                                        <th class="py-2 text-right">Tiempo promedio</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <tr v-for="(m, i) in mesas" :key="m.id">
                                        <td class="py-2 pr-3 text-gray-500">{{ i + 1 }}</td>
                                        <td class="py-2 pr-3 font-semibold text-gray-900">
                                            <span
                                                v-if="i < 10"
                                                class="mr-1.5 inline-block h-2.5 w-2.5 rounded-full align-middle"
                                                :style="{ backgroundColor: color(i) }"
                                            />
                                            {{ nombreMesa(m) }}
                                        </td>
                                        <td class="py-2 pr-3 text-right font-bold text-gray-900">{{ m.atendidas }}</td>
                                        <td class="py-2 pr-3 text-right text-gray-700">{{ soles(m.total) }}</td>
                                        <td class="py-2 text-right text-gray-700">{{ duracion(m.minutos) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </div>
            </template>

            <!-- Comparativo mensual -->
            <template v-else>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-sm">
                        <p class="text-xs font-medium text-gray-500">
                            {{ actual.etiqueta }} (del 1 al {{ comparativo.dia }})
                        </p>
                        <p class="text-2xl font-extrabold text-gray-900">{{ soles(actual.total) }}</p>
                        <p class="text-xs text-gray-500">{{ actual.cantidad }} comprobantes</p>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-sm">
                        <p class="text-xs font-medium text-gray-500">
                            {{ tramo.etiqueta }}, mismo tramo (1 al {{ comparativo.dia }})
                        </p>
                        <p class="text-2xl font-extrabold text-gray-900">{{ soles(tramo.total) }}</p>
                        <p class="text-xs font-bold" :class="claseVar(varTramo)">
                            {{ textoVar(varTramo) }}
                            <span class="font-medium text-gray-500">este mes vs. ese tramo</span>
                        </p>
                    </div>

                    <div class="rounded-2xl border border-gray-200 bg-white px-4 py-3 shadow-sm">
                        <p class="text-xs font-medium text-gray-500">{{ mesPasado.etiqueta }} completo</p>
                        <p class="text-2xl font-extrabold text-gray-900">{{ soles(mesPasado.total) }}</p>
                        <p class="text-xs text-gray-500">{{ mesPasado.cantidad }} comprobantes</p>
                    </div>
                </div>

                <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                        <h3 class="text-sm font-semibold text-gray-900">Ventas de los últimos 12 meses</h3>
                        <div class="flex items-center gap-3 text-xs font-semibold text-gray-600">
                            <span class="flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500" /> Mejor mes
                            </span>
                            <span class="flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-amber-500" /> Mes en curso
                            </span>
                        </div>
                    </div>

                    <p v-if="!hayMeses" class="py-8 text-center text-sm text-gray-500">
                        Todavía no hay ventas para comparar.
                    </p>
                    <div v-else class="h-72">
                        <Bar :data="datosMeses" :options="opcionesMeses" />
                    </div>
                </div>

                <div v-if="hayMeses" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                    <h3 class="mb-3 text-sm font-semibold text-gray-900">Detalle por mes</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[480px] text-left text-sm">
                            <thead class="text-xs uppercase text-gray-500">
                                <tr>
                                    <th class="py-2 pr-3">Mes</th>
                                    <th class="py-2 pr-3 text-right">Ventas</th>
                                    <th class="py-2 pr-3 text-right">Comprobantes</th>
                                    <th class="py-2 pr-3 text-right">Ticket prom.</th>
                                    <th class="py-2 text-right">vs. mes anterior</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="m in mesesTabla" :key="m.etiqueta">
                                    <td class="py-2 pr-3 font-semibold text-gray-900">
                                        {{ m.etiqueta }}
                                        <span v-if="m.en_curso" class="ml-1 text-[11px] font-medium text-amber-600">
                                            en curso
                                        </span>
                                    </td>
                                    <td class="py-2 pr-3 text-right font-bold text-gray-900">{{ soles(m.total) }}</td>
                                    <td class="py-2 pr-3 text-right text-gray-700">{{ m.cantidad }}</td>
                                    <td class="py-2 pr-3 text-right text-gray-700">{{ soles(m.promedio) }}</td>
                                    <td class="py-2 text-right font-semibold" :class="claseVar(m.variacion)">
                                        {{ textoVar(m.variacion) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-xs text-gray-500">
                        El mes en curso está incompleto: su variación sale baja hasta que termine. Para comparar
                        parejo, usa las tarjetas de arriba.
                    </p>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
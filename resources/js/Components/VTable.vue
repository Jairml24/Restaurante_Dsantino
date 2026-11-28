<script setup>
    import { ref, computed, watch } from 'vue'
    import { AgGridVue } from 'ag-grid-vue3'
    import { themeQuartz } from 'ag-grid-community'
    import { Download, Search } from 'lucide-vue-next'
    import VTableAcciones from './VTableAcciones.vue'

    const props = defineProps({
        datos: { type: Array, required: true },
        columnas: { type: Array, required: true },
        // Botones por fila: [{ key, label, icono: 'editar'|'eliminar'|'ver'|'estado', color: 'primary'|'danger'|'warning'|'slate', visible?: (fila) => boolean }]
        acciones: { type: Array, default: () => [] },
        mostrarTotales: { type: Boolean, default: false }, // suma las columnas con `totalizar: true`
        altura: { type: String, default: 'auto' },          // 'auto' o una altura fija: '60vh', '500px'
        filtros: { type: Boolean, default: false },         // filtros por columna
        busqueda: { type: Boolean, default: false },        // caja de búsqueda rápida
        exportar: { type: Boolean, default: false },
        archivo: { type: String, default: 'reporte.csv' },
        tamanoPagina: { type: Number, default: 25 },
        cargando: { type: Boolean, default: false },
        seleccionable: { type: Boolean, default: false },   // casillas para seleccionar filas
        interlineado: { type: [Number, String], default: 1.4 },
    })

    const emit = defineEmits(['accion', 'fila-seleccionada', 'seleccion-cambiada'])

    const miGrid = ref(null)
    const filaTotales = ref([])
    const textoBusqueda = ref('')

    const tema = themeQuartz.withParams({
        fontFamily: 'inherit',
        fontSize: 13,

        // Datos: fondo blanco y texto oscuro para que se lean bien
        backgroundColor: '#ffffff',
        foregroundColor: '#262626',
        accentColor: 'rgb(var(--primary-600))',

        // Cabecera: gris claro, texto negro y en negrita
        headerBackgroundColor: '#f0f0f0',
        headerTextColor: '#171717',
        headerFontWeight: 700,
        headerColumnBorder: { style: 'solid', width: 1, color: '#d4d4d4' },
        headerColumnBorderHeight: '100%',
        headerColumnResizeHandleColor: '#737373',
        headerHeight: 38,
        floatingFiltersHeight: 36,

        // Líneas finas y neutras
        borderColor: '#e5e5e5',
        columnBorder: { style: 'solid', width: 1, color: '#e5e5e5' },
        rowBorder: { style: 'solid', width: 1, color: '#e5e5e5' },

        // El borde exterior lo pone el contenedor
        wrapperBorder: false,
        wrapperBorderRadius: 0,

        // Sin filas alternas: todo blanco, así el hover sí se nota
        oddRowBackgroundColor: '#ffffff',
        rowHoverColor: '#fafafa',
        selectedRowBackgroundColor: '#f4f4f4',

        cellHorizontalPadding: 20,
        spacing: 7,

        // Acento: naranja apagado 
        accentColor: '#e8a574',
        focusShadow: { spread: 2, color: '#fde8d6' },
        rangeSelectionBorderColor: '#e8a574',
    })

    const esAuto = computed(() => props.altura === 'auto')
    const estiloGrid = computed(() =>
        esAuto.value ? { width: '100%' } : { height: props.altura, width: '100%' },
    )

    const defaultColDef = computed(() => ({
        resizable: true,
        sortable: true,
        filter: props.filtros,
        floatingFilter: props.filtros,
        wrapText: true,
        autoHeight: true,
        minWidth: 100,
    }))

    // ---------- Columnas ----------
    const minWidthPorFlex = { 1: 120, 2: 220, 3: 320 }

    const columnasProcesadas = computed(() => {
        const cols = props.columnas.map(({ totalizar, ...col }) => {
            if (col.minWidth !== undefined || !col.flex) return col
            return { ...col, minWidth: minWidthPorFlex[col.flex] ?? col.flex * 120 }
        })

        if (props.acciones.length) {
            cols.push({
                headerName: 'Acciones',
                colId: '__acciones',
                cellRenderer: VTableAcciones,
                cellRendererParams: { acciones: props.acciones },
                width: props.acciones.length * 34 + 28,
                sortable: false,
                filter: false,
                floatingFilter: false,
                resizable: false,
                wrapText: false,
                autoHeight: false,
                pinned: 'right',
                lockPinned: true,
                suppressMovable: true,
            })
        }
        return cols
    })

    // Permite que VTableAcciones avise al componente padre
    const contexto = { emitirAccion: (key, fila) => emit('accion', key, fila) }

    // ---------- Totales (solo columnas con `totalizar: true`) ----------
    const calcularFilaTotales = () => {
        const cols = props.columnas.filter((c) => c.field)
        if (!props.mostrarTotales || !props.datos?.length || !cols.length) {
            filaTotales.value = []
            return
        }

        const fila = {}
        cols.forEach((col, i) => {
            if (col.totalizar) {
                const suma = props.datos.reduce((acc, d) => {
                    const n = parseFloat(d[col.field])
                    return acc + (isFinite(n) ? n : 0)
                }, 0)
                fila[col.field] = Math.round((suma + Number.EPSILON) * 100) / 100
            } else {
                fila[col.field] = ''
            }
        })

        // La etiqueta "TOTAL" va en la primera columna que no se suma
        const primera = cols.find((c) => !c.totalizar)
        if (primera) fila[primera.field] = 'TOTAL'

        filaTotales.value = [fila]
    }

    watch(() => [props.datos, props.columnas, props.mostrarTotales], calcularFilaTotales, {
        immediate: true,
    })

    // ---------- Paginación ----------
    const opcionesPagina = computed(() =>
        [...new Set([10, 25, 50, 100, props.tamanoPagina])].sort((a, b) => a - b),
    )

    // ---------- Selección ----------
    const opcionSeleccion = computed(() =>
        props.seleccionable
            ? { mode: 'multiRow', checkboxes: true, headerCheckbox: true, enableClickSelection: false }
            : undefined,
    )

    const alCambiarSeleccion = (e) => emit('seleccion-cambiada', e.api.getSelectedRows())
    const alDobleClic = (e) => emit('fila-seleccionada', e.data)

    // ---------- Exportar (CSV con tildes correctas en Excel) ----------
    const exportarCSV = () => {
        const api = miGrid.value?.api
        if (!api) return

        const csv = api.getDataAsCsv({
            columnSeparator: ';',
            columnKeys: props.columnas.map((c) => c.colId ?? c.field).filter(Boolean),
        })
        const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' })
        const url = URL.createObjectURL(blob)
        const a = document.createElement('a')
        a.href = url
        a.download = props.archivo
        a.click()
        URL.revokeObjectURL(url)
    }

    const overlayNoRowsTemplate =
        '<span style="padding:10px;color:#a8a29e;font-size:0.85rem;">No hay datos para mostrar</span>'

    const localeText = {
        page: 'Página', more: 'más', to: 'a', of: 'de', next: 'Siguiente', last: 'Último',
        first: 'Primero', previous: 'Anterior', loadingOoo: 'Cargando...',
        pageSizeSelectorLabel: 'Filas por página:',
        noRowsToShow: 'No hay filas para mostrar', filterOoo: 'Filtro...', equals: 'Igual a',
        notEqual: 'Distinto de', lessThan: 'Menor que', greaterThan: 'Mayor que',
        lessThanOrEqual: 'Menor o igual que', greaterThanOrEqual: 'Mayor o igual que',
        inRange: 'En rango', contains: 'Contiene', notContains: 'No contiene',
        startsWith: 'Empieza con', endsWith: 'Termina con', blank: '(Vacíos)',
        notBlank: '(No vacíos)', andCondition: 'Y', orCondition: 'O', applyFilter: 'Aplicar',
        resetFilter: 'Resetear', clearFilter: 'Limpiar', cancelFilter: 'Cancelar',
        columns: 'Columnas', filters: 'Filtros', pivotMode: 'Modo Pivote', groups: 'Grupos',
        rowGroupColumns: 'Columnas de grupo de filas',
        rowGroupColumnsEmptyMessage: 'Arrastra aquí para agrupar', pinColumn: 'Fijar columna',
        valueAggregation: 'Agregación', autosizeThiscolumn: 'Autoajustar esta columna',
        autosizeAllColumns: 'Autoajustar todas', groupBy: 'Agrupar por', ungroupBy: 'Desagrupar por',
        resetColumns: 'Restablecer columnas', expandAll: 'Expandir todo', collapseAll: 'Colapsar todo',
        selectAll: 'Seleccionar todo', searchOoo: 'Buscar...', blanks: 'Vacíos', export: 'Exportar',
        csvExport: 'Exportar CSV', excelExport: 'Exportar Excel',
        search: 'Buscar...',
    }
</script>

<template>
    <div class="flex flex-col gap-2">
        <!-- Barra superior: búsqueda a la izquierda; exportar y botones propios a la derecha -->
        <div v-if="busqueda || exportar || $slots.superior" class="flex items-center justify-between gap-3">
            <div v-if="busqueda" class="relative w-full max-w-xs">
                <Search :size="15" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-stone-400" />
                <input
                    v-model="textoBusqueda"
                    type="search"
                    placeholder="Buscar..."
                    class="w-full rounded-xl border border-stone-300 bg-white py-2 pl-9 pr-3 text-sm text-stone-700 placeholder-stone-400 shadow-sm outline-none transition hover:border-stone-400 focus:border-stone-500 focus:ring-2 focus:ring-stone-200"
                />
            </div>
            <span v-else />

            <div class="flex items-center gap-2">
                <button
                    v-if="exportar"
                    type="button"
                    @click="exportarCSV"
                    class="inline-flex cursor-pointer items-center gap-2 rounded-xl border border-stone-300 bg-white px-3.5 py-2 text-xs font-semibold text-stone-700 shadow-sm transition-all hover:bg-stone-50"
                >
                    <Download :size="15" :stroke-width="2.5" />
                    Exportar CSV
                </button>

                <!-- Aquí cada pantalla pone sus botones (por ejemplo "Nuevo") -->
                <slot name="superior" />
            </div>
        </div>

        <div
            class="vtable-wrap overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm"
            :style="{ '--vt-lh': interlineado }"
        >
            <ag-grid-vue
                ref="miGrid"
                :theme="tema"
                :style="estiloGrid"
                :domLayout="esAuto ? 'autoHeight' : 'normal'"
                :rowData="datos"
                :columnDefs="columnasProcesadas"
                :defaultColDef="defaultColDef"
                :localeText="localeText"
                :overlayNoRowsTemplate="overlayNoRowsTemplate"
                :pinnedBottomRowData="filaTotales"
                :loading="cargando"
                :quickFilterText="textoBusqueda"
                :context="contexto"
                :rowSelection="opcionSeleccion"
                :pagination="true"
                :paginationPageSize="tamanoPagina"
                :paginationPageSizeSelector="opcionesPagina"
                :enableCellTextSelection="true"
                @rowDoubleClicked="alDobleClic"
                @selectionChanged="alCambiarSeleccion"
            />
        </div>
    </div>
</template>

<style>
    /* Interlineado del texto que se parte en varias líneas */
    .vtable-wrap .ag-cell.ag-cell-wrap-text,
    .vtable-wrap .ag-cell.ag-cell-wrap-text .ag-cell-value {
        line-height: var(--vt-lh, 1.4);
    }

    .vtable-wrap .ag-cell.ag-cell-wrap-text {
        padding-top: 8px;
        padding-bottom: 8px;
    }

    /* Filtros flotantes compactos */
    .vtable-wrap .ag-floating-filter {
        display: flex;
        align-items: center;
        padding: 0 6px !important;
    }

    .vtable-wrap .ag-floating-filter-input input,
    .vtable-wrap .ag-input-text-wrapper input {
        height: 26px !important;
        min-height: 26px !important;
        font-size: 11.5px !important;
        line-height: normal !important;
    }

    .vtable-wrap .ag-floating-filter-body {
        display: flex;
        align-items: center;
    }

    /* Celda de acciones sin padding extra */
    .vtable-wrap .ag-cell[col-id='__acciones'] {
        padding-left: 4px;
        padding-right: 4px;
    }
</style>
<script setup>
    import { ref } from "vue";
    import { useForm } from "@inertiajs/vue3";
    import { Plus } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";
    import VInput from "@/Components/VInput.vue";
    import VForm from "@/Components/VForm.vue";
    import VModal from "@/Components/VModal.vue";
    import VTable from "@/Components/VTable.vue";
    import VConfirm from "@/Components/VConfirm.vue";   
    import { usePermisos } from "@/composables/usePermisos";
    

    const props = defineProps({
        roles: { type: Array, required: true },
        catalogo: { type: Array, required: true },
    });

    const { can } = usePermisos();

    // ---------- Tabla ----------
    const columnas = [
        { field: "name", headerName: "Rol", flex: 2 },
        {
            field: "permissions_count",
            headerName: "Permisos",
            width: 130,
            valueFormatter: (p) => (p.data.protegido ? "Todos" : p.value),
        },
        { field: "users_count", headerName: "Usuarios", width: 130 },
    ];

    const acciones = [
        {
            key: "editar",
            label: "Editar",
            icono: "editar",
            color: "primary",
            visible: (fila) => !fila.protegido && can("roles.editar"),
        },
        {
            key: "eliminar",
            label: "Eliminar",
            icono: "eliminar",
            color: "danger",
            visible: (fila) => !fila.protegido && can("roles.eliminar"),
        },
    ];

    function alAccion(key, fila) {
        if (key === "editar") abrirEditar(fila);
        if (key === "eliminar") pedirEliminar(fila);
    }

    // ---------- Formulario (crear / editar) ----------
    const form = useForm({ name: "", permisos: [] });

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

    function abrirNuevo() {
        editando.value = null;
        prepararForm({ name: "", permisos: [] });
    }

    function abrirEditar(rol) {
        editando.value = rol.id;
        prepararForm({ name: rol.name, permisos: [...rol.permisos] });
    }

    function guardar() {
        const opciones = {
            preserveScroll: true,
            onSuccess: () => (mostrarForm.value = false),
        };

        if (editando.value) {
            form.put(route("roles.update", editando.value), opciones);
        } else {
            form.post(route("roles.store"), opciones);
        }
    }

    // ---------- Casillas de permisos agrupadas por módulo ----------
    const nombresDe = (grupo) => grupo.permisos.map((p) => p.name);

    const moduloCompleto = (grupo) => nombresDe(grupo).every((n) => form.permisos.includes(n));
    const moduloParcial = (grupo) =>
        !moduloCompleto(grupo) && nombresDe(grupo).some((n) => form.permisos.includes(n));

    function alternarModulo(grupo) {
        const nombres = nombresDe(grupo);
        if (moduloCompleto(grupo)) {
            form.permisos = form.permisos.filter((n) => !nombres.includes(n));
        } else {
            form.permisos = [...new Set([...form.permisos, ...nombres])];
        }
    }

    // ---------- Confirmar eliminar ----------
    const mostrarEliminar = ref(false);
    const objetivo = ref(null);
    const eliminacion = useForm({});

    function pedirEliminar(fila) {
        objetivo.value = fila;
        mostrarEliminar.value = true;
    }

    function confirmarEliminar() {
        eliminacion.delete(route("roles.destroy", objetivo.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarEliminar.value = false),
        });
    }
</script>

<template>
    <AppLayout title="Roles">
        <VTable
            :datos="roles"
            :columnas="columnas"
            :acciones="acciones"
            busqueda
            @accion="alAccion"
        >
            <template #superior>
                <VButton
                    v-if="can('roles.crear')"
                    variant="success"
                    @click="abrirNuevo"
                    class="inline-flex items-center gap-2"
                >
                    <Plus :size="16" :stroke-width="2.5" />
                    Nuevo rol
                </VButton>
            </template>
        </VTable>

        <!-- Crear / editar -->
        <VModal v-model="mostrarForm" size="lg" :title="editando ? 'Editar rol' : 'Nuevo rol'">
            <VForm id="form-rol" :key="formKey" @submit="guardar" class="space-y-5">
                <VInput
                    label="Nombre del rol"
                    name="name"
                    rules="required"
                    v-model="form.name"
                    :server-error="form.errors.name"
                />

                <div>
                    <p class="mb-2 text-sm font-medium text-gray-700">Permisos</p>

                    <div class="space-y-3">
                        <div
                            v-for="grupo in catalogo"
                            :key="grupo.modulo"
                            class="overflow-hidden rounded-lg border border-slate-200"
                        >
                            <label class="flex cursor-pointer items-center gap-2 bg-slate-50 px-3 py-2 text-sm font-semibold text-slate-800">
                                <input
                                    type="checkbox"
                                    class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                    :checked="moduloCompleto(grupo)"
                                    :indeterminate="moduloParcial(grupo)"
                                    @change="alternarModulo(grupo)"
                                />
                                {{ grupo.etiqueta }}
                            </label>

                            <div class="grid grid-cols-1 gap-2 p-3 sm:grid-cols-2">
                                <label
                                    v-for="permiso in grupo.permisos"
                                    :key="permiso.name"
                                    class="flex cursor-pointer items-center gap-2 text-sm text-slate-700"
                                >
                                    <input
                                        type="checkbox"
                                        class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                        :value="permiso.name"
                                        v-model="form.permisos"
                                    />
                                    {{ permiso.etiqueta }}
                                </label>
                            </div>
                        </div>
                    </div>

                    <span v-if="form.errors.permisos" class="mt-1.5 block text-sm text-red-500">
                        {{ form.errors.permisos }}
                    </span>
                </div>
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarForm = false">Cancelar</VButton>
                <VButton variant="success" type="submit" form="form-rol" :disabled="form.processing">
                    {{ editando ? "Guardar cambios" : "Crear rol" }}
                </VButton>
            </template>
        </VModal>

        <!-- Confirmar eliminar -->
        <VConfirm
            v-model="mostrarEliminar"
            title="Eliminar rol"
            confirm-text="Eliminar"
            :loading="eliminacion.processing"
            @confirm="confirmarEliminar"
        >
            Se eliminará el rol
            <span class="font-semibold text-slate-900">{{ objetivo?.name }}</span>.
            Esta acción no se puede deshacer. Solo se puede eliminar si no tiene usuarios asignados.
        </VConfirm>
    </AppLayout>
</template>
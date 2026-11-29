<script setup>
    import { ref, computed } from "vue";
    import { useForm, usePage } from "@inertiajs/vue3";
    import { Plus } from "lucide-vue-next";
    import AppLayout from "@/Layouts/AppLayout.vue";
    import VButton from "@/Components/VButton.vue";
    import VInput from "@/Components/VInput.vue";
    import VForm from "@/Components/VForm.vue";
    import VModal from "@/Components/VModal.vue";
    import VTable from "@/Components/VTable.vue";
    import VSelect from "@/Components/VSelect.vue";
    import VConfirm from "@/Components/VConfirm.vue";
    import { usePermisos } from "@/composables/usePermisos";

    const props = defineProps({
        usuarios: { type: Array, required: true },
        roles: { type: Array, default: () => [] },
    });

    const { can } = usePermisos();
    const opcionesRol = computed(() => props.roles.map((r) => ({ value: r, label: r })));

    const page = usePage();
    const miId = computed(() => page.props.auth.user.id);

    // ---------- Tabla ----------
    const insignia = (activo) =>
        activo
            ? '<span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Activo</span>'
            : '<span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Inactivo</span>';

    const columnas = [
        { field: "dni", headerName: "DNI", width: 140 },
        { field: "name", headerName: "Nombre", flex: 2 },
        { field: "email", headerName: "Correo", flex: 2, valueFormatter: (p) => p.value || "—" },
        { field: "rol", headerName: "Rol", width: 170, valueFormatter: (p) => p.value || "—" },
        { field: "activo", headerName: "Estado", width: 130, cellRenderer: (p) => insignia(p.value) },
    ];

    const acciones = [
        {
            key: "editar",
            label: "Editar",
            icono: "editar",
            color: "primary",
            visible: () => can("usuarios.editar"),
        },
        {
            key: "estado",
            label: (fila) => (fila.activo ? "Desactivar" : "Activar"),
            icono: "estado",
            color: (fila) => (fila.activo ? "warning" : "success"),
            // nadie se desactiva a sí mismo, y hace falta el permiso
            visible: (fila) => fila.id !== miId.value && can("usuarios.estado"),
        },
        {
            key: "eliminar",
            label: "Eliminar",
            icono: "eliminar",
            color: "danger",
            visible: (fila) => fila.id !== miId.value && can("usuarios.eliminar"),
        },
    ];

    function alAccion(key, fila) {
        if (key === "editar") abrirEditar(fila);
        if (key === "estado") pedirConfirmacion(fila);
        if (key === "eliminar") pedirEliminar(fila);
    }

    // ---------- Formulario (crear / editar) ----------
    const form = useForm({
        dni: "",
        name: "",
        email: "",
        rol: "",
        password: "",
        password_confirmation: "",
    });

    const mostrarForm = ref(false);
    const editando = ref(null); // id del usuario que se edita; null = usuario nuevo
    const formKey = ref(0);     // al cambiar se limpia la validación del formulario

    function prepararForm(datos) {
        form.defaults(datos);
        form.reset();
        form.clearErrors();
        formKey.value++;
        mostrarForm.value = true;
    }

    function abrirNuevo() {
        editando.value = null;
        prepararForm({ dni: "", name: "", email: "", rol: "", password: "", password_confirmation: "" });
    }

    function abrirEditar(u) {
        editando.value = u.id;
        prepararForm({
            dni: u.dni,
            name: u.name,
            email: u.email ?? "",
            rol: u.rol ?? "",
            password: "",
            password_confirmation: "",
        });
    }

    function guardar() {
        const opciones = {
            preserveScroll: true,
            onSuccess: () => (mostrarForm.value = false),
        };

        if (editando.value) {
            form.put(route("usuarios.update", editando.value), opciones);
        } else {
            form.post(route("usuarios.store"), opciones);
        }
    }

    // ---------- Confirmar activar / desactivar ----------
    const mostrarConfirmar = ref(false);
    const objetivo = ref(null);
    const cambioEstado = useForm({});

    function pedirConfirmacion(fila) {
        objetivo.value = fila;
        mostrarConfirmar.value = true;
    }

    function confirmarEstado() {
        cambioEstado.patch(route("usuarios.estado", objetivo.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarConfirmar.value = false),
        });
    }

    // ---------- Confirmar eliminar ----------
    const mostrarEliminar = ref(false);
    const aEliminar = ref(null);
    const eliminacion = useForm({});

    function pedirEliminar(fila) {
        aEliminar.value = fila;
        mostrarEliminar.value = true;
    }

    function confirmarEliminar() {
        eliminacion.delete(route("usuarios.destroy", aEliminar.value.id), {
            preserveScroll: true,
            onSuccess: () => (mostrarEliminar.value = false),
        });
    }
</script>

<template>
    <AppLayout title="Usuarios">
        <VTable
            :datos="usuarios"
            :columnas="columnas"
            :acciones="acciones"
            busqueda
            archivo="usuarios.csv"
            @accion="alAccion"
        >
            <template #superior>
                <VButton
                    v-if="can('usuarios.crear')"
                    variant="success"
                    @click="abrirNuevo"
                    class="inline-flex items-center gap-2"
                >
                    <Plus :size="16" :stroke-width="2.5" />
                    Nuevo usuario
                </VButton>
            </template>
        </VTable>

        <!-- Crear / editar -->
        <VModal v-model="mostrarForm" :title="editando ? 'Editar usuario' : 'Nuevo usuario'">
            <VForm id="form-usuario" :key="formKey" @submit="guardar" class="space-y-4">
                <VInput
                    label="DNI"
                    name="dni"
                    rules="required"
                    v-model="form.dni"
                    :server-error="form.errors.dni"
                />
                <VInput
                    label="Nombre"
                    name="name"
                    rules="required"
                    v-model="form.name"
                    :server-error="form.errors.name"
                />
                <VInput
                    label="Correo electrónico (opcional)"
                    name="email"
                    type="email"
                    rules="email"
                    v-model="form.email"
                    :server-error="form.errors.email"
                />
                <VSelect
                    label="Rol"
                    name="rol"
                    rules="required"
                    :options="opcionesRol"
                    v-model="form.rol"
                    :server-error="form.errors.rol"
                    :disabled="editando === miId"
                />
                <VInput
                    :label="editando ? 'Nueva contraseña (vacío = no cambiar)' : 'Contraseña'"
                    name="password"
                    type="password"
                    :rules="editando ? 'min:8' : 'required|min:8'"
                    v-model="form.password"
                    :server-error="form.errors.password"
                />
                <VInput
                    label="Confirmar contraseña"
                    name="password_confirmation"
                    type="password"
                    :rules="editando ? 'confirmed:@password' : 'required|confirmed:@password'"
                    v-model="form.password_confirmation"
                    :server-error="form.errors.password_confirmation"
                />
            </VForm>

            <template #footer>
                <VButton variant="secondary" @click="mostrarForm = false">Cancelar</VButton>
                <VButton variant="success" type="submit" form="form-usuario" :disabled="form.processing">
                    {{ editando ? "Guardar cambios" : "Crear usuario" }}
                </VButton>
            </template>
        </VModal>

                <!-- Confirmar activar / desactivar -->
        <VConfirm
            v-model="mostrarConfirmar"
            :title="objetivo?.activo ? 'Desactivar usuario' : 'Activar usuario'"
            :confirm-text="objetivo?.activo ? 'Desactivar' : 'Activar'"
            :variant="objetivo?.activo ? 'danger' : 'success'"
            :loading="cambioEstado.processing"
            @confirm="confirmarEstado"
        >
            <template v-if="objetivo?.activo">
                <span class="font-semibold text-slate-900">{{ objetivo?.name }}</span> ya no podrá iniciar sesión.
                Podrás activarlo de nuevo cuando quieras.
            </template>
            <template v-else>
                <span class="font-semibold text-slate-900">{{ objetivo?.name }}</span> podrá volver a iniciar sesión.
            </template>
        </VConfirm>

        <!-- Confirmar eliminar -->
        <VConfirm
            v-model="mostrarEliminar"
            title="Eliminar usuario"
            confirm-text="Eliminar"
            :loading="eliminacion.processing"
            @confirm="confirmarEliminar"
        >
            Se eliminará a
            <span class="font-semibold text-slate-900">{{ aEliminar?.name }}</span>.
            Esta acción no se puede deshacer. Si el usuario ya tiene registros en el sistema,
            no se podrá eliminar y conviene desactivarlo.
        </VConfirm>
    </AppLayout>
</template>
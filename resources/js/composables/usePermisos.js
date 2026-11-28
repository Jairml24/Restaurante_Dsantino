import { usePage } from '@inertiajs/vue3'

/**
 * Permite preguntar en cualquier componente si el usuario tiene un permiso:
 *   const { can } = usePermisos()
 *   can('usuarios.crear')   // true / false
 * Sin argumento (o vacío) devuelve true: sirve para ítems de menú sin restricción.
 */
export function usePermisos() {
    const page = usePage()

    const can = (permiso) => {
        if (!permiso) return true
        return (page.props.auth?.permisos ?? []).includes(permiso)
    }

    return { can }
}

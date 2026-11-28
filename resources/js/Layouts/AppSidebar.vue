<script setup>
    import { reactive, computed } from "vue";
    import { Link } from "@inertiajs/vue3";
    import { ChefHat, ChevronDown, X } from "lucide-vue-next";
    import { navigation } from "@/Config/navigation";
    import { usePermisos } from "@/composables/usePermisos";

    defineProps({
        open: { type: Boolean, default: true },
    });
    defineEmits(["close"]);

    const appName = import.meta.env.VITE_APP_NAME || 'Sistema'
    const { can } = usePermisos();

    // Solo se muestra lo que el usuario tiene permitido
    const links = computed(() =>
        navigation
            .map((link) =>
                link.children
                    ? { ...link, children: link.children.filter((c) => can(c.permiso)) }
                    : link
            )
            .filter((link) => (link.children ? link.children.length > 0 : can(link.permiso)))
    );

    // true/false por cada grupo (usamos el label como key)
    const openGroups = reactive({});

    function groupHasActiveChild(group) {
        return (
            group.children?.some((child) => route().current(child.route)) ?? false
        );
    }

    // Auto-expandir el grupo si estamos parados en una de sus rutas hijas
    navigation.forEach((link) => {
        if (link.children) {
            openGroups[link.label] = groupHasActiveChild(link);
        }
    });

    function toggleGroup(label) {
        openGroups[label] = !openGroups[label];
    }
</script>

<template>
    <Transition
        enter-active-class="transition-opacity duration-200"
        leave-active-class="transition-opacity duration-200"
        enter-from-class="opacity-0"
        leave-to-class="opacity-0"
    >
        <div
            v-if="open"
            class="fixed inset-0 z-30 bg-black/40 lg:hidden"
            @click="$emit('close')"
        />
    </Transition>

    <aside
        class="fixed inset-y-0 left-0 z-40 flex flex-col overflow-hidden bg-gradient-to-b from-orange-700 via-orange-600 to-orange-500 text-white shadow-xl transition-all duration-300 ease-in-out lg:relative"
        :class="open ? 'w-64' : 'w-0'"
    >
        <!-- Círculos decorativos -->
        <div class="pointer-events-none absolute -bottom-24 -right-24 h-64 w-64 rounded-full border-[24px] border-white/10"></div>
        <div class="pointer-events-none absolute -left-16 -top-16 h-40 w-40 rounded-full bg-white/10"></div>

        <!-- Marca -->
        <div class="relative z-10 flex h-16 items-center justify-between border-b border-white/20 px-4">
            <div class="flex items-center gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white shadow">
                    <ChefHat :size="20" class="text-orange-700" :stroke-width="1.75" />
                </span>
                <span class="whitespace-nowrap text-lg font-extrabold tracking-tight">{{ appName }}</span>
            </div>
            <button class="text-white/80 hover:text-white lg:hidden" @click="$emit('close')">
                <X :size="20" />
            </button>
        </div>

        <nav class="relative z-10 flex-1 space-y-1 overflow-y-auto p-3 whitespace-nowrap">
            <template v-for="link in links" :key="link.label">
                <!-- Link simple, sin hijos -->
                <Link
                    v-if="!link.children"
                    :href="route(link.route)"
                    class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                    :class="
                        route().current(link.route)
                            ? 'bg-white text-orange-700 shadow-sm'
                            : 'text-white/90 hover:bg-white/15 hover:text-white'
                    "
                >
                    <component :is="link.icon" :size="18" class="shrink-0" />
                    <span>{{ link.label }}</span>
                </Link>

                <!-- Grupo con submenú -->
                <div v-else>
                    <button
                        type="button"
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors"
                        :class="
                            groupHasActiveChild(link)
                                ? 'bg-white/15 text-white'
                                : 'text-white/90 hover:bg-white/15 hover:text-white'
                        "
                        @click="toggleGroup(link.label)"
                    >
                        <component :is="link.icon" :size="18" class="shrink-0" />
                        <span class="flex-1 text-left">{{ link.label }}</span>
                        <ChevronDown
                            :size="16"
                            class="shrink-0 transition-transform"
                            :class="{ 'rotate-180': openGroups[link.label] }"
                        />
                    </button>

                    <Transition
                        enter-active-class="transition-all duration-200 ease-out"
                        leave-active-class="transition-all duration-150 ease-in"
                        enter-from-class="max-h-0 opacity-0"
                        enter-to-class="max-h-96 opacity-100"
                        leave-from-class="max-h-96 opacity-100"
                        leave-to-class="max-h-0 opacity-0"
                    >
                        <div
                            v-show="openGroups[link.label]"
                            class="ml-4 mt-1 space-y-1 overflow-hidden border-l border-white/25 pl-3"
                        >
                            <Link
                                v-for="child in link.children"
                                :key="child.route"
                                :href="route(child.route)"
                                class="block rounded-lg px-3 py-1.5 text-sm transition-colors"
                                :class="
                                    route().current(child.route)
                                        ? 'bg-white font-medium text-orange-700 shadow-sm'
                                        : 'text-white/80 hover:bg-white/15 hover:text-white'
                                "
                            >
                                {{ child.label }}
                            </Link>
                        </div>
                    </Transition>
                </div>
            </template>
        </nav>
    </aside>
</template>
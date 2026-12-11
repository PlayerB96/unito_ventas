<script setup lang="ts">
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { BarChart3, LogOut, Settings } from 'lucide-vue-next';

interface StoreConfig {
    base_code: string;
    store_name: string;
    auto_refresh_minutes: number;
}

interface NavItem {
    label: string;
    route: string;
}

interface NavModule {
    key: string;
    label: string;
    items: NavItem[];
}

interface AuthUser {
    id: number;
    name: string;
    username: string;
    role: string;
    is_admin: boolean;
    permissions: string[];
}

interface PageProps {
    auth: {
        user: AuthUser | null;
    };
    store: StoreConfig;
    navigation: NavModule[];
    flash: {
        success: string | null;
        error: string | null;
    };
    [key: string]: unknown;
}

defineProps<{
    title?: string;
    updatedAt?: string;
}>();

const page = usePage<PageProps>();
const store = computed(() => page.props.store);
const navigation = computed(() => page.props.navigation);
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash);

function handleLogout(): void {
    router.post(route('logout'));
}
</script>

<template>
    <div class="min-h-screen flex flex-col bg-gray-50 text-gray-900 overflow-x-hidden">
        <header class="bg-white border-b border-gray-200 px-3 sm:px-4 py-3 flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <div class="w-9 h-9 shrink-0 rounded-lg bg-primary-light flex items-center justify-center">
                    <BarChart3 class="w-5 h-5 text-primary-dark" />
                </div>
                <div class="min-w-0">
                    <p class="text-sm font-semibold leading-tight text-gray-900 truncate">
                        Unito Ventas · {{ store.base_code }}
                    </p>
                    <p class="text-xs font-lato text-gray-500 truncate">
                        {{ store.store_name }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <div v-if="user" class="hidden md:flex items-center gap-2">
                    <div class="text-right">
                        <p class="text-xs font-semibold text-gray-900 leading-tight">
                            {{ user.name }}
                        </p>
                        <span
                            class="inline-block rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide"
                            :class="user.is_admin ? 'bg-primary-light text-primary-dark' : 'bg-accent-light text-accent-dark'"
                        >
                            {{ user.role }}
                        </span>
                    </div>
                </div>

                <button
                    v-if="user"
                    type="button"
                    title="Cerrar sesión"
                    class="inline-flex items-center gap-1.5 rounded-md border border-gray-300 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-red-50 hover:text-red-700 hover:border-red-200 cursor-pointer"
                    @click="handleLogout"
                >
                    <LogOut class="w-3.5 h-3.5" />
                    <span class="hidden sm:inline">Salir</span>
                </button>
            </div>
        </header>

        <div class="flex-1 flex flex-col lg:flex-row min-h-0">
            <aside class="w-full lg:w-48 shrink-0 bg-white border-b lg:border-b-0 lg:border-r border-gray-200 p-2 sm:p-3">
                <nav class="flex lg:flex-col gap-2 lg:gap-4 overflow-x-auto lg:overflow-visible pb-1 lg:pb-0 -mx-1 px-1">
                    <div
                        v-for="module in navigation"
                        :key="module.key"
                        class="flex lg:block items-center gap-2 lg:gap-0 shrink-0"
                    >
                        <p class="hidden lg:block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1.5 px-2">
                            {{ module.label }}
                        </p>
                        <ul class="flex lg:block gap-1 lg:space-y-1">
                            <li v-for="item in module.items" :key="item.route">
                                <Link
                                    :href="route(item.route)"
                                    class="block whitespace-nowrap rounded-lg px-2.5 py-2 text-[13px] font-medium transition-colors"
                                    :class="route().current(item.route)
                                        ? 'bg-primary-light text-primary-dark font-semibold'
                                        : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900'"
                                >
                                    {{ item.label }}
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div
                        v-if="user?.is_admin"
                        class="flex lg:block items-center shrink-0 lg:pt-3 lg:border-t border-gray-200"
                    >
                        <p class="hidden lg:block text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1.5 px-2">
                            Administración
                        </p>
                        <Link
                            :href="route('admin.settings.index')"
                            class="flex items-center gap-2 whitespace-nowrap rounded-lg px-2.5 py-2 text-[13px] font-medium transition-colors"
                            :class="route().current('admin.settings.*')
                                ? 'bg-primary-light text-primary-dark font-semibold'
                                : 'text-gray-700 hover:bg-gray-100 hover:text-gray-900'"
                        >
                            <Settings class="w-4 h-4 shrink-0" />
                            <span class="hidden sm:inline">Configuraciones</span>
                            <span class="sm:hidden">Config</span>
                        </Link>
                    </div>
                </nav>
            </aside>

            <main class="flex-1 min-w-0 p-3 sm:p-4 lg:p-5">
                <div
                    v-if="flash.success"
                    class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-2.5 text-xs font-medium text-green-800"
                >
                    {{ flash.success }}
                </div>
                <div
                    v-if="flash.error"
                    class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-2.5 text-xs font-medium text-red-800"
                >
                    {{ flash.error }}
                </div>

                <h1 v-if="title" class="text-lg font-semibold text-gray-900 mb-4">
                    {{ title }}
                </h1>
                <slot />
            </main>
        </div>
    </div>
</template>

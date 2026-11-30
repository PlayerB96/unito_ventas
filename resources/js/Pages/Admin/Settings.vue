<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Eye,
    Lock,
    Plus,
    Search,
    Settings2,
    Shield,
    Trash2,
    X,
} from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';

interface PermissionItem {
    id: number;
    name: string;
    label: string;
    description: string;
    category: 'modulo' | 'vista' | 'accion' | string;
    assigned_to_coordinator: boolean;
}

interface SystemConfig {
    base_code: string;
    store_name: string;
    auto_refresh_minutes: number;
    central_cache_ttl_seconds: number;
    enable_magnolia_rule: boolean;
}

const props = defineProps<{
    permissions: PermissionItem[];
    systemConfig: SystemConfig;
}>();

const activeTab = ref<'permissions' | 'system'>('permissions');
const searchQuery = ref('');
const selectedCategory = ref<'all' | 'modulo' | 'vista' | 'accion'>('all');
const selectedPermissionId = ref<number | null>(null);
const showCreateModal = ref(false);
const togglingId = ref<number | null>(null);

const categoryChips = [
    { key: 'all' as const, label: 'Todos' },
    { key: 'modulo' as const, label: 'Módulo' },
    { key: 'vista' as const, label: 'Vista' },
    { key: 'accion' as const, label: 'Acción' },
];

const filteredPermissions = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.permissions.filter((item) => {
        const matchesCategory = selectedCategory.value === 'all' || item.category === selectedCategory.value;
        const matchesQuery =
            q === '' ||
            item.name.toLowerCase().includes(q) ||
            item.label.toLowerCase().includes(q) ||
            item.description.toLowerCase().includes(q);

        return matchesCategory && matchesQuery;
    });
});

const selectedPermission = computed(() =>
    props.permissions.find((item) => item.id === selectedPermissionId.value) ?? null,
);

const createForm = useForm({
    name: '',
    label: '',
    description: '',
    category: 'vista' as 'modulo' | 'vista' | 'accion',
    assign_to_coordinator: false,
});

function toggleCoordinator(permission: PermissionItem, enabled: boolean): void {
    togglingId.value = permission.id;
    router.patch(
        route('admin.settings.permissions.toggle-coordinator', permission.id),
        { enabled },
        {
            preserveScroll: true,
            onFinish: () => {
                togglingId.value = null;
            },
        },
    );
}

function submitNewPermission(): void {
    createForm.post(route('admin.settings.permissions.store'), {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            showCreateModal.value = false;
        },
    });
}

function deletePermission(permission: PermissionItem): void {
    if (!window.confirm(`¿Eliminar el permiso "${permission.name}" del catálogo?`)) {
        return;
    }

    router.delete(route('admin.settings.permissions.destroy', permission.id), {
        preserveScroll: true,
        onSuccess: () => {
            if (selectedPermissionId.value === permission.id) {
                selectedPermissionId.value = null;
            }
        },
    });
}

function categoryBadgeLabel(category: string): string {
    if (category === 'modulo') return 'MÓDULO';
    if (category === 'accion') return 'ACCIÓN';
    return 'VISTA';
}
</script>

<template>
    <Head title="Configuraciones del Sistema" />

    <AppLayout title="Configuraciones del Sistema">
        <!-- Pestañas superiores -->
        <div class="mb-5 border-b border-gray-200 flex items-center gap-2">
            <button
                type="button"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium border-b-2 transition-colors cursor-pointer"
                :class="activeTab === 'permissions'
                    ? 'border-primary-dark text-primary-dark'
                    : 'border-transparent text-gray-500 hover:text-gray-700'"
                @click="activeTab = 'permissions'"
            >
                <Shield class="w-4 h-4" />
                Permisos del Coordinador
            </button>

            <button
                type="button"
                class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium border-b-2 transition-colors cursor-pointer"
                :class="activeTab === 'system'
                    ? 'border-primary-dark text-primary-dark'
                    : 'border-transparent text-gray-500 hover:text-gray-700'"
                @click="activeTab = 'system'"
            >
                <Settings2 class="w-4 h-4" />
                Parámetros de Tienda
            </button>
        </div>

        <!-- TAB 1: Catálogo de Permisos estilo Intranet -->
        <div v-if="activeTab === 'permissions'" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Columna izquierda: Catálogo -->
            <section class="lg:col-span-5 bg-white rounded-xl border border-gray-200 p-4 flex flex-col">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-semibold text-gray-900">
                        Catálogo
                    </h2>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md border border-gray-300 bg-white px-2.5 py-1 text-xs font-medium text-gray-700 hover:bg-primary-light hover:text-primary-dark hover:border-primary cursor-pointer"
                        @click="showCreateModal = true"
                    >
                        <Plus class="w-3.5 h-3.5" />
                        Nuevo
                    </button>
                </div>

                <!-- Buscador -->
                <div class="relative mb-3">
                    <Search class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Buscar por etiqueta o clave..."
                        class="w-full rounded-lg border border-gray-300 bg-gray-50 pl-9 pr-3 py-2 text-xs text-gray-900 placeholder:text-gray-400 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary-light focus:outline-none"
                    >
                </div>

                <!-- Filtros tipo chips -->
                <div class="flex flex-wrap items-center gap-1.5 mb-2.5">
                    <button
                        v-for="chip in categoryChips"
                        :key="chip.key"
                        type="button"
                        class="rounded-md border px-2.5 py-1 text-xs font-medium transition-colors cursor-pointer"
                        :class="selectedCategory === chip.key
                            ? 'border-accent bg-accent-light text-accent-dark'
                            : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50'"
                        @click="selectedCategory = chip.key"
                    >
                        {{ chip.label }}
                    </button>
                </div>

                <p class="text-[11px] font-lato text-gray-400 mb-3">
                    {{ filteredPermissions.length }} de {{ permissions.length }} permisos
                </p>

                <!-- Lista de tarjetas -->
                <div class="space-y-2.5 max-h-[540px] overflow-y-auto pr-1">
                    <div
                        v-for="item in filteredPermissions"
                        :key="item.id"
                        class="rounded-lg border p-3 transition-colors cursor-pointer"
                        :class="selectedPermissionId === item.id
                            ? 'border-primary bg-primary-light/60'
                            : 'border-gray-200 bg-white hover:border-gray-300'"
                        @click="selectedPermissionId = item.id"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-gray-900 truncate">
                                    {{ item.name }}
                                </p>
                                <p class="text-xs font-lato text-gray-500 mt-0.5 truncate">
                                    {{ item.label }}
                                </p>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <span
                                    :title="item.assigned_to_coordinator ? 'Visible para Coordinador' : 'Oculto para Coordinador'"
                                    class="p-1 rounded"
                                    :class="item.assigned_to_coordinator ? 'text-primary-dark' : 'text-gray-300'"
                                >
                                    <Eye class="w-4 h-4" />
                                </span>
                                <span
                                    title="Siempre activo para Administrador"
                                    class="p-1 rounded text-primary"
                                >
                                    <Lock class="w-3.5 h-3.5" />
                                </span>
                                <button
                                    type="button"
                                    title="Eliminar permiso"
                                    class="p-1 rounded text-red-500 hover:bg-red-50 cursor-pointer"
                                    @click.stop="deletePermission(item)"
                                >
                                    <Trash2 class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>

                        <div class="mt-2 flex items-center gap-2">
                            <span class="inline-block rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold text-gray-600">
                                {{ categoryBadgeLabel(item.category) }}
                            </span>
                            <span class="text-[11px] font-lato text-gray-500">
                                {{ item.assigned_to_coordinator ? 'Coordinador habilitado' : 'Solo Administrador' }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Columna derecha: Detalle y asignación al rol Coordinador -->
            <section class="lg:col-span-7 bg-white rounded-xl border border-gray-200 p-6 flex flex-col justify-center">
                <div v-if="!selectedPermission" class="text-center py-20">
                    <Shield class="w-8 h-8 text-gray-400 mx-auto mb-3" />
                    <h3 class="text-sm font-semibold text-gray-700">
                        Elige un permiso
                    </h3>
                    <p class="text-xs font-lato text-gray-500 mt-1 max-w-sm mx-auto">
                        Selecciona un ítem del catálogo para revisar su alcance y habilitarlo o quitarlo del rol Coordinador.
                    </p>
                </div>

                <div v-else class="space-y-6 self-stretch">
                    <div class="border-b border-gray-200 pb-4">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="inline-block rounded bg-primary-light px-2 py-0.5 text-[11px] font-semibold text-primary-dark">
                                {{ categoryBadgeLabel(selectedPermission.category) }}
                            </span>
                            <span class="text-xs font-lato text-gray-400">
                                Spatie Permission · guard web
                            </span>
                        </div>
                        <h3 class="text-base font-bold text-gray-900">
                            {{ selectedPermission.label }}
                        </h3>
                        <p class="text-xs font-mono text-gray-500 mt-0.5">
                            {{ selectedPermission.name }}
                        </p>
                        <p v-if="selectedPermission.description" class="text-sm font-lato text-gray-600 mt-3">
                            {{ selectedPermission.description }}
                        </p>
                    </div>

                    <!-- Asignación por rol -->
                    <div class="space-y-3">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                            Acceso por Rol
                        </h4>

                        <!-- Rol Administrador (siempre activo) -->
                        <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 flex items-center justify-between">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">
                                    Administrador
                                </p>
                                <p class="text-xs font-lato text-gray-500">
                                    Tiene acceso permanente a todos los reportes y configuraciones del sistema.
                                </p>
                            </div>
                            <span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">
                                <CheckCircle2 class="w-3.5 h-3.5" />
                                Siempre activo
                            </span>
                        </div>

                        <!-- Rol Coordinador (editable) -->
                        <div class="rounded-lg border border-primary/40 bg-primary-light/40 p-4 flex items-center justify-between gap-4">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">
                                    Coordinador
                                </p>
                                <p class="text-xs font-lato text-gray-600">
                                    Controla si el rol Coordinador puede ver o ejecutar esta opción en el sistema.
                                </p>
                            </div>

                            <button
                                type="button"
                                :disabled="togglingId === selectedPermission.id"
                                class="rounded-lg px-4 py-2 text-xs font-semibold transition-colors cursor-pointer shrink-0 disabled:opacity-50"
                                :class="selectedPermission.assigned_to_coordinator
                                    ? 'bg-red-50 text-red-700 border border-red-200 hover:bg-red-100'
                                    : 'bg-primary-dark text-white hover:bg-primary'"
                                @click="toggleCoordinator(selectedPermission, !selectedPermission.assigned_to_coordinator)"
                            >
                                {{ selectedPermission.assigned_to_coordinator ? 'Quitar al Coordinador' : 'Habilitar al Coordinador' }}
                            </button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- TAB 2: Parámetros del sistema -->
        <div v-else class="bg-white rounded-xl border border-gray-200 p-6 max-w-3xl">
            <h2 class="text-sm font-semibold text-gray-900 mb-1">
                Configuración de Tienda (Solo lectura desde .env)
            </h2>
            <p class="text-xs font-lato text-gray-500 mb-5">
                Estos parámetros definen la sede local y los tiempos de caché en red LAN sin conexión a Internet.
            </p>

            <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3.5">
                    <dt class="text-xs font-lato text-gray-500">Código de Base</dt>
                    <dd class="text-sm font-semibold text-gray-900 mt-0.5">{{ systemConfig.base_code }}</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3.5">
                    <dt class="text-xs font-lato text-gray-500">Nombre de Tienda</dt>
                    <dd class="text-sm font-semibold text-gray-900 mt-0.5">{{ systemConfig.store_name }}</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3.5">
                    <dt class="text-xs font-lato text-gray-500">Auto-refresco</dt>
                    <dd class="text-sm font-semibold text-gray-900 mt-0.5">{{ systemConfig.auto_refresh_minutes }} minutos</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3.5">
                    <dt class="text-xs font-lato text-gray-500">TTL Caché Central LAN</dt>
                    <dd class="text-sm font-semibold text-gray-900 mt-0.5">{{ systemConfig.central_cache_ttl_seconds }} segundos</dd>
                </div>
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3.5 md:col-span-2">
                    <dt class="text-xs font-lato text-gray-500">Regla Marca Magnolia → DAMA TG</dt>
                    <dd class="text-sm font-semibold mt-0.5" :class="systemConfig.enable_magnolia_rule ? 'text-green-700' : 'text-gray-700'">
                        {{ systemConfig.enable_magnolia_rule ? 'Activa' : 'Inactiva' }}
                    </dd>
                </div>
            </dl>
        </div>

        <!-- Modal crear nuevo permiso -->
        <div
            v-if="showCreateModal"
            class="fixed inset-0 z-50 bg-gray-900/40 flex items-center justify-center p-4"
        >
            <div class="w-full max-w-md rounded-xl bg-white border border-gray-200 shadow-xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold text-gray-900">
                        Nuevo permiso en catálogo
                    </h3>
                    <button
                        type="button"
                        class="text-gray-400 hover:text-gray-600 cursor-pointer"
                        @click="showCreateModal = false"
                    >
                        <X class="w-4 h-4" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submitNewPermission">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Clave (Spatie)</label>
                        <input
                            v-model="createForm.name"
                            type="text"
                            required
                            placeholder="ej. vista.stock.resumen"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-900 focus:border-primary focus:ring-2 focus:ring-primary-light focus:outline-none"
                        >
                        <p v-if="createForm.errors.name" class="mt-1 text-xs text-red-600">{{ createForm.errors.name }}</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Etiqueta</label>
                        <input
                            v-model="createForm.label"
                            type="text"
                            required
                            placeholder="ej. Resumen de Stock"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-900 focus:border-primary focus:ring-2 focus:ring-primary-light focus:outline-none"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tipo</label>
                        <select
                            v-model="createForm.category"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-900 focus:border-primary focus:ring-2 focus:ring-primary-light focus:outline-none"
                        >
                            <option value="modulo">Módulo</option>
                            <option value="vista">Vista</option>
                            <option value="accion">Acción</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Descripción</label>
                        <input
                            v-model="createForm.description"
                            type="text"
                            placeholder="Breve descripción del permiso"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs text-gray-900 focus:border-primary focus:ring-2 focus:ring-primary-light focus:outline-none"
                        >
                    </div>

                    <label class="inline-flex items-center gap-2 text-xs font-lato text-gray-700 cursor-pointer">
                        <input
                            v-model="createForm.assign_to_coordinator"
                            type="checkbox"
                            class="rounded border-gray-300 text-primary-dark focus:ring-primary"
                        >
                        Habilitar inmediatamente para el rol Coordinador
                    </label>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="rounded-lg border border-gray-300 px-3.5 py-2 text-xs font-medium text-gray-700 hover:bg-gray-50 cursor-pointer"
                            @click="showCreateModal = false"
                        >
                            Cancelar
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="rounded-lg bg-primary-dark hover:bg-primary px-4 py-2 text-xs font-semibold text-white cursor-pointer disabled:opacity-50"
                        >
                            Guardar permiso
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>

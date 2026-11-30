<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { ArrowRight, Clock, Eye, EyeOff, Lock, User } from 'lucide-vue-next';

interface StoreConfig {
    base_code: string;
    store_name: string;
}

interface PageProps {
    store: StoreConfig;
    [key: string]: unknown;
}

interface DevAccount {
    role: string;
    username: string;
    password: string;
    variant: 'primary' | 'accent';
}

const props = withDefaults(defineProps<{
    devQuickLogin?: DevAccount[];
}>(), {
    devQuickLogin: () => [],
});

const page = usePage<PageProps>();
const store = computed(() => page.props.store);
const showPassword = ref(false);

const now = ref(new Date());
const taglines = [
    'Seguimiento de ventas en tiempo real',
    'Control de presupuestos por vendedor',
    'Operación directa en red local de tienda',
];
const taglineIndex = ref(0);

let clockTimer: ReturnType<typeof setInterval> | null = null;
let taglineTimer: ReturnType<typeof setInterval> | null = null;

onMounted(() => {
    clockTimer = setInterval(() => {
        now.value = new Date();
    }, 30000);

    taglineTimer = setInterval(() => {
        taglineIndex.value = (taglineIndex.value + 1) % taglines.length;
    }, 4500);
});

onUnmounted(() => {
    if (clockTimer) clearInterval(clockTimer);
    if (taglineTimer) clearInterval(taglineTimer);
});

const greeting = computed(() => {
    const hour = now.value.getHours();
    if (hour < 12) return '¡Buenos días!';
    if (hour < 19) return '¡Buenas tardes!';
    return '¡Buenas noches!';
});

const formattedTime = computed(() =>
    now.value.toLocaleTimeString('es-PE', {
        hour: '2-digit',
        minute: '2-digit',
    }),
);

const form = useForm({
    username: '',
    password: '',
    remember: false,
});

function fillDevCredentials(account: DevAccount): void {
    form.username = account.username;
    form.password = account.password;
    form.clearErrors();
}

function submit(): void {
    form.post(route('login.store'), {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <Head title="Iniciar sesión" />

    <div class="min-h-screen bg-gradient-to-br from-primary-light via-gray-50 to-accent-light/60 flex items-center justify-center p-4">
        <div class="w-full max-w-4xl bg-white rounded-3xl shadow-xl border border-gray-200/80 overflow-hidden grid grid-cols-1 md:grid-cols-12">
            <!-- Panel izquierdo: Mascota Unito + Branding dinámico -->
            <div class="md:col-span-5 bg-gradient-to-br from-primary via-primary-dark to-primary-dark text-white p-8 flex flex-col items-center justify-between relative overflow-hidden">
                <div class="absolute -top-14 -left-14 w-44 h-44 rounded-full bg-white/10" />
                <div class="absolute -bottom-16 -right-16 w-52 h-52 rounded-full bg-accent/25" />

                <div class="relative z-10 w-full flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/15 backdrop-blur-xs px-3 py-1 text-xs font-medium">
                        <span class="w-2 h-2 rounded-full bg-accent animate-pulse" />
                        {{ store.base_code }} · LAN
                    </span>
                    <span class="inline-flex items-center gap-1 text-xs font-lato text-primary-light">
                        <Clock class="w-3.5 h-3.5" />
                        {{ formattedTime }}
                    </span>
                </div>

                <div class="relative z-10 my-5 flex flex-col items-center">
                    <div class="relative flex items-center justify-center">
                        <div class="absolute w-44 h-44 rounded-full bg-white/20 blur-2xl" />
                        <img
                            src="/images/unito-mascota.gif"
                            alt="Unito"
                            class="relative w-44 md:w-52 h-auto object-contain drop-shadow-xl select-none transition-transform duration-300 hover:scale-105"
                        >
                    </div>
                </div>

                <div class="relative z-10 text-center w-full">
                    <h1 class="text-2xl font-bold tracking-tight">
                        Unito Ventas
                    </h1>
                    <p class="text-xs font-lato text-primary-light mt-0.5">
                        {{ store.store_name }}
                    </p>

                    <div class="mt-4 pt-3 border-t border-white/15">
                        <p class="text-xs font-lato text-white/95 min-h-[18px] transition-opacity duration-300">
                            {{ taglines[taglineIndex] }}
                        </p>
                        <div class="flex items-center justify-center gap-1.5 mt-2">
                            <span
                                v-for="(_, index) in taglines"
                                :key="index"
                                class="h-1.5 rounded-full transition-all duration-300"
                                :class="index === taglineIndex ? 'w-5 bg-accent' : 'w-1.5 bg-white/35'"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel derecho: Formulario limpio -->
            <div class="md:col-span-7 p-8 md:p-12 flex flex-col justify-center">
                <div class="mb-8">
                    <span class="inline-block h-1.5 w-12 rounded-full bg-accent mb-4" />
                    <h2 class="text-2xl font-bold text-gray-900">
                        {{ greeting }}
                    </h2>
                    <p class="text-sm font-lato text-gray-500 mt-1">
                        Inicia sesión para consultar los reportes de <strong class="text-gray-700">{{ store.base_code }}</strong>.
                    </p>
                </div>

                <form class="space-y-5" @submit.prevent="submit">
                    <div>
                        <label for="username" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Usuario
                        </label>
                        <div class="relative">
                            <User class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <input
                                id="username"
                                v-model="form.username"
                                type="text"
                                autocomplete="username"
                                required
                                placeholder="Ingresa tu usuario"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50/70 pl-10 pr-4 py-3 text-sm text-gray-900 placeholder:text-gray-400 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary-light focus:outline-none transition-colors"
                            >
                        </div>
                        <p v-if="form.errors.username" class="mt-1.5 text-xs font-medium text-red-600">
                            {{ form.errors.username }}
                        </p>
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-gray-700 mb-1.5">
                            Contraseña
                        </label>
                        <div class="relative">
                            <Lock class="w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <input
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                autocomplete="current-password"
                                required
                                placeholder="••••••••"
                                class="w-full rounded-xl border border-gray-300 bg-gray-50/70 pl-10 pr-10 py-3 text-sm text-gray-900 placeholder:text-gray-400 focus:bg-white focus:border-primary focus:ring-2 focus:ring-primary-light focus:outline-none transition-colors"
                            >
                            <button
                                type="button"
                                class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-primary-dark cursor-pointer"
                                @click="showPassword = !showPassword"
                            >
                                <EyeOff v-if="showPassword" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </button>
                        </div>
                        <p v-if="form.errors.password" class="mt-1.5 text-xs font-medium text-red-600">
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-lato text-gray-600 cursor-pointer">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="rounded border-gray-300 text-primary-dark focus:ring-primary"
                            >
                            Recordarme
                        </label>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="group w-full inline-flex items-center justify-center gap-2 rounded-xl bg-primary-dark hover:bg-primary disabled:opacity-60 text-white font-semibold text-sm py-3 px-4 transition-all shadow-md shadow-primary/25 cursor-pointer"
                    >
                        <span>{{ form.processing ? 'Ingresando...' : 'Ingresar' }}</span>
                        <ArrowRight v-if="!form.processing" class="w-4 h-4 transition-transform duration-200 group-hover:translate-x-0.5" />
                    </button>
                </form>

                <!-- Acceso rápido solo en desarrollo (APP_ENV=local) -->
                <div
                    v-if="props.devQuickLogin.length > 0"
                    class="mt-6 pt-5 border-t border-dashed border-gray-200"
                >
                    <div class="flex items-center justify-between mb-2.5">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">
                            Acceso rápido (solo desarrollo)
                        </span>
                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700">
                            LOCAL
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button
                            v-for="account in props.devQuickLogin"
                            :key="account.username"
                            type="button"
                            class="rounded-xl border px-3 py-2 text-left transition-colors cursor-pointer"
                            :class="account.variant === 'primary'
                                ? 'border-primary/30 bg-primary-light/60 hover:bg-primary-light text-primary-dark'
                                : 'border-accent/40 bg-accent-light/70 hover:bg-accent-light text-accent-dark'"
                            @click="fillDevCredentials(account)"
                        >
                            <p class="text-xs font-semibold leading-tight">
                                {{ account.role }}
                            </p>
                            <p class="text-[11px] font-lato opacity-80 mt-0.5">
                                {{ account.username }} / {{ account.password }}
                            </p>
                        </button>
                    </div>
                </div>

                <p class="mt-8 text-center text-xs font-lato text-gray-400">
                    La Número 1 · Plataforma BI de Tienda
                </p>
            </div>
        </div>
    </div>
</template>

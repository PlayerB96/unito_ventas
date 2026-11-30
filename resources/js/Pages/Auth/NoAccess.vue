<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { ShieldAlert } from 'lucide-vue-next';
import AppLayout from '@/Layouts/AppLayout.vue';
</script>

<template>
    <Head title="Sin reportes asignados" />

    <AppLayout title="Sin reportes habilitados">
        <div class="max-w-lg mx-auto mt-10 rounded-xl border border-gray-200 bg-white p-8 text-center shadow-xs">
            <div class="w-12 h-12 rounded-full bg-accent-light text-accent-dark flex items-center justify-center mx-auto mb-4">
                <ShieldAlert class="w-6 h-6" />
            </div>
            <h2 class="text-base font-semibold text-gray-900">
                No tienes reportes habilitados actualmente
            </h2>
            <p class="text-sm font-lato text-gray-500 mt-2">
                Solicita al Administrador de tienda que habilite los permisos correspondientes para tu rol de Coordinador desde el panel de Configuraciones.
            </p>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref } from 'vue';
import { auth } from '@/lib/auth';

const open = ref(false);
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <header class="sticky top-0 z-40 border-b border-gray-100 bg-white/85 backdrop-blur">
            <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
                <RouterLink to="/" class="flex items-center gap-2 text-lg font-bold">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-600 text-white">C</span>
                    Coaching
                </RouterLink>

                <div class="hidden items-center gap-1 sm:flex">
                    <RouterLink to="/" class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 hover:text-gray-900">Accueil</RouterLink>
                    <RouterLink :to="{ path: '/', hash: '#rdv' }" class="rounded-lg px-3 py-2 text-sm font-medium text-gray-600 hover:text-gray-900">Prendre RDV</RouterLink>
                    <RouterLink :to="auth.client ? '/espace' : '/connexion'" class="btn-primary ml-2">Espace client</RouterLink>
                </div>

                <button class="rounded-lg p-2 sm:hidden" aria-label="Menu" @click="open = !open">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" /></svg>
                </button>
            </nav>
            <div v-if="open" class="space-y-1 border-t border-gray-100 px-4 py-3 sm:hidden" @click="open = false">
                <RouterLink to="/" class="block rounded-lg px-3 py-2 font-medium">Accueil</RouterLink>
                <RouterLink :to="{ path: '/', hash: '#rdv' }" class="block rounded-lg px-3 py-2 font-medium">Prendre RDV</RouterLink>
                <RouterLink :to="auth.client ? '/espace' : '/connexion'" class="btn-primary mt-2 w-full">Espace client</RouterLink>
            </div>
        </header>

        <main class="flex-1"><slot /></main>

        <footer class="border-t border-gray-100 bg-white py-8 text-center text-sm text-gray-500">
            © {{ new Date().getFullYear() }} Coaching ·
            <RouterLink to="/admin" class="hover:text-gray-700">Accès coach</RouterLink>
        </footer>
    </div>
</template>

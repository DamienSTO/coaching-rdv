<script setup>
import { useRouter } from 'vue-router';
import { auth, logoutClient } from '@/lib/auth';
import Icon from '@/components/Icon.vue';

const router = useRouter();
const links = [
    { to: '/espace/planning', label: 'Planning', icon: 'calendar' },
    { to: '/espace/paiement', label: 'Paiement', icon: 'card' },
    { to: '/espace/contact', label: 'Contact', icon: 'chat' },
];

async function logout() {
    await logoutClient();
    router.push('/');
}
</script>

<template>
    <div class="min-h-screen pb-24 sm:pb-0">
        <header class="sticky top-0 z-40 border-b border-gray-100 bg-white/90 backdrop-blur">
            <nav class="mx-auto flex h-16 max-w-5xl items-center justify-between gap-4 px-4 sm:px-6">
                <RouterLink to="/espace" class="flex items-center gap-2 font-bold">
                    <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-600 text-white">C</span>
                    <span class="hidden sm:inline">Mon coaching</span>
                </RouterLink>

                <div class="hidden items-center gap-1 sm:flex">
                    <RouterLink v-for="l in links" :key="l.to" :to="l.to"
                        class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-50 hover:text-gray-900"
                        active-class="!bg-emerald-50 !text-emerald-700">
                        <Icon :name="l.icon" size="h-4 w-4" /> {{ l.label }}
                    </RouterLink>
                </div>

                <div class="flex items-center gap-3">
                    <span class="text-sm text-gray-500">Bonjour <strong class="text-gray-800">{{ auth.client?.first_name }}</strong></span>
                    <button class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" title="Se déconnecter" @click="logout">
                        <Icon name="logout" />
                    </button>
                </div>
            </nav>
        </header>

        <main class="mx-auto max-w-5xl px-4 py-6 sm:px-6 sm:py-10"><slot /></main>

        <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-3 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] sm:hidden">
            <RouterLink v-for="l in links" :key="l.to" :to="l.to" class="flex flex-col items-center gap-1 py-2.5 text-xs font-medium text-gray-500" active-class="!text-emerald-600">
                <Icon :name="l.icon" size="h-6 w-6" />
                {{ l.label }}
            </RouterLink>
        </nav>
    </div>
</template>

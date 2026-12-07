<script setup>
import { useRouter } from 'vue-router';
import { auth, logoutAdmin } from '@/lib/auth';
import Icon from '@/components/Icon.vue';

const router = useRouter();
const links = [
    { to: '/admin', label: 'Clients', icon: 'users', exact: true },
    { to: '/admin/planning', label: 'Planning', icon: 'calendar' },
    { to: '/admin/messages', label: 'Messages', icon: 'chat' },
];

async function logout() {
    await logoutAdmin();
    router.push('/admin/connexion');
}
</script>

<template>
    <div class="min-h-screen bg-gray-50 pb-24 lg:pb-0 lg:pl-64">
        <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col bg-gray-900 text-gray-300 lg:flex">
            <div class="flex h-16 items-center gap-2 px-6 font-bold text-white">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-500 text-white">C</span>
                Panel coach
            </div>
            <nav class="flex-1 space-y-1 px-3 py-4">
                <RouterLink v-for="l in links" :key="l.to" :to="l.to"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-white/5 hover:text-white"
                    :exact-active-class="l.exact ? '!bg-white/10 !text-white' : ''"
                    :active-class="l.exact ? '' : '!bg-white/10 !text-white'">
                    <Icon :name="l.icon" /> {{ l.label }}
                </RouterLink>
            </nav>
            <div class="border-t border-white/10 p-4">
                <p class="truncate text-sm text-white">{{ auth.admin?.name }}</p>
                <p class="truncate text-xs text-gray-400">{{ auth.admin?.email }}</p>
                <button class="mt-3 flex items-center gap-2 text-sm text-gray-400 hover:text-white" @click="logout">
                    <Icon name="logout" size="h-4 w-4" /> Déconnexion
                </button>
            </div>
        </aside>

        <header class="sticky top-0 z-30 flex h-14 items-center justify-between border-b border-gray-200 bg-white px-4 lg:hidden">
            <span class="flex items-center gap-2 font-bold"><span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-600 text-sm text-white">C</span>Panel coach</span>
            <button class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" title="Déconnexion" @click="logout"><Icon name="logout" /></button>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-10 lg:py-10"><slot /></main>

        <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-3 border-t border-gray-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden">
            <RouterLink v-for="l in links" :key="l.to" :to="l.to" class="flex flex-col items-center gap-1 py-2.5 text-xs font-medium text-gray-500"
                :exact-active-class="l.exact ? '!text-emerald-600' : ''" :active-class="l.exact ? '' : '!text-emerald-600'">
                <Icon :name="l.icon" size="h-6 w-6" />
                {{ l.label }}
            </RouterLink>
        </nav>
    </div>
</template>

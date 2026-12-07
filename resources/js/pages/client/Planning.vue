<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '@/lib/api';
import { formatDate, formatTime, toDate, SESSION_STATUSES } from '@/lib/format';
import Icon from '@/components/Icon.vue';

const client = ref(null);
const sessions = ref([]);
const loading = ref(true);

const now = new Date();
const upcoming = computed(() => sessions.value.filter((s) => s.status === 'planned' && toDate(s.starts_at) >= now));
const past = computed(() => sessions.value.filter((s) => !(s.status === 'planned' && toDate(s.starts_at) >= now)).reverse());
const next = computed(() => upcoming.value[0]);

onMounted(async () => {
    const { data } = await api.get('/client/planning');
    client.value = data.client;
    sessions.value = data.sessions;
    loading.value = false;
});
</script>

<template>
    <h1 class="text-2xl font-bold sm:text-3xl">Mon planning</h1>
    <p class="mt-1 text-gray-600">Retrouvez toutes vos séances de coaching.</p>

    <div v-if="loading" class="mt-8 text-gray-500">Chargement…</div>

    <template v-else>
        <div v-if="client.status !== 'paid'" class="mt-6 flex flex-col gap-4 rounded-2xl border border-orange-200 bg-orange-50 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-orange-100 text-orange-600"><Icon name="card" /></span>
                <div>
                    <p class="font-semibold text-orange-900">Finalisez votre inscription</p>
                    <p class="text-sm text-orange-800">Vos séances seront planifiées par votre coach dès réception du paiement.</p>
                </div>
            </div>
            <RouterLink to="/espace/paiement" class="btn-primary shrink-0">Payer maintenant</RouterLink>
        </div>

        <div v-if="next" class="mt-6 rounded-3xl bg-gradient-to-br from-emerald-600 to-emerald-700 p-6 text-white shadow-lg sm:p-8">
            <p class="text-sm font-medium text-emerald-100">Prochaine séance</p>
            <p class="mt-2 text-2xl font-bold capitalize sm:text-3xl">{{ formatDate(next.starts_at) }}</p>
            <p class="mt-1 text-lg text-emerald-50">{{ formatTime(next.starts_at) }} · {{ next.duration_minutes }} min · {{ next.title }}</p>
            <p v-if="next.notes" class="mt-3 text-sm text-emerald-100">{{ next.notes }}</p>
        </div>

        <div v-else-if="client.status === 'paid'" class="card mt-6 text-center text-gray-600">
            Paiement reçu ✅ — votre coach va très bientôt planifier vos séances.
        </div>

        <section v-if="upcoming.length > 1" class="mt-8">
            <h2 class="mb-3 font-semibold text-gray-900">À venir</h2>
            <ul class="space-y-3">
                <li v-for="s in upcoming.slice(1)" :key="s.id" class="card flex items-center gap-4 p-4">
                    <div class="w-14 shrink-0 rounded-xl bg-emerald-50 py-2 text-center text-emerald-700">
                        <p class="text-xs uppercase">{{ toDate(s.starts_at).toLocaleDateString('fr-FR', { month: 'short' }) }}</p>
                        <p class="text-xl font-bold leading-none">{{ toDate(s.starts_at).getDate() }}</p>
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium">{{ s.title }}</p>
                        <p class="text-sm capitalize text-gray-500">{{ formatDate(s.starts_at, { weekday: 'long' }) }} · {{ formatTime(s.starts_at) }} · {{ s.duration_minutes }} min</p>
                    </div>
                </li>
            </ul>
        </section>

        <section v-if="past.length" class="mt-8">
            <h2 class="mb-3 font-semibold text-gray-900">Historique</h2>
            <ul class="divide-y divide-gray-100 rounded-2xl border border-gray-100 bg-white">
                <li v-for="s in past" :key="s.id" class="flex items-center justify-between gap-3 px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate font-medium text-gray-700">{{ s.title }}</p>
                        <p class="text-sm text-gray-500">{{ formatDate(s.starts_at, { day: 'numeric', month: 'long' }) }} · {{ formatTime(s.starts_at) }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset" :class="SESSION_STATUSES[s.status]?.badge">
                        {{ s.status === 'planned' ? 'Passée' : SESSION_STATUSES[s.status]?.label }}
                    </span>
                </li>
            </ul>
        </section>
    </template>
</template>

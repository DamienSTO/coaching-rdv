<script setup>
import { onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/lib/api';
import { CLIENT_STATUSES, formatDateTime, formatPhone, toDate } from '@/lib/format';
import StatusDot from '@/components/StatusDot.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import Icon from '@/components/Icon.vue';

const router = useRouter();
const clients = ref([]);
const stats = ref({ to_call: 0, called: 0, paid: 0, unread_messages: 0 });
const status = ref('');
const q = ref('');
const loading = ref(true);
let timer;

async function load() {
    const { data } = await api.get('/admin/clients', { params: { status: status.value || undefined, q: q.value || undefined } });
    clients.value = data.clients;
    stats.value = data.stats;
    loading.value = false;
}

watch(status, load);
watch(q, () => {
    clearTimeout(timer);
    timer = setTimeout(load, 250);
});
onMounted(load);

const isLate = (c) => c.status === 'to_call' && toDate(c.call_at) < new Date();
const open = (c) => router.push(`/admin/clients/${c.id}`);

const cards = [
    { key: 'to_call', title: 'À appeler', ring: 'ring-red-200', text: 'text-red-600' },
    { key: 'called', title: 'À conclure', ring: 'ring-orange-200', text: 'text-orange-600' },
    { key: 'paid', title: 'Clients actifs', ring: 'ring-emerald-200', text: 'text-emerald-600' },
];
</script>

<template>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold sm:text-3xl">Clients</h1>
            <p class="mt-1 text-gray-600">Tous les rendez-vous et clients, du plus urgent au plus avancé.</p>
        </div>
        <RouterLink v-if="stats.unread_messages" to="/admin/messages" class="btn-secondary">
            <Icon name="chat" size="h-4 w-4" /> {{ stats.unread_messages }} message(s) non lu(s)
        </RouterLink>
    </div>

    <div class="mt-6 grid grid-cols-3 gap-3 sm:gap-4">
        <button v-for="c in cards" :key="c.key" class="card p-4 text-left transition sm:p-5"
            :class="status === c.key ? ['ring-2', c.ring] : 'hover:border-gray-200'" @click="status = status === c.key ? '' : c.key">
            <div class="flex items-center gap-2">
                <StatusDot :status="c.key" />
                <span class="truncate text-xs font-medium text-gray-500 sm:text-sm">{{ c.title }}</span>
            </div>
            <p class="mt-2 text-2xl font-bold sm:text-3xl" :class="c.text">{{ stats[c.key] }}</p>
        </button>
    </div>

    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative sm:w-80">
            <Icon name="search" size="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
            <input v-model="q" class="input pl-9" placeholder="Rechercher nom, téléphone…" type="search" />
        </div>
        <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500">
            <span v-for="(info, key) in CLIENT_STATUSES" :key="key" class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full" :class="info.dot" />{{ info.label }}</span>
        </div>
    </div>

    <div v-if="loading" class="mt-8 text-gray-500">Chargement…</div>
    <div v-else-if="!clients.length" class="card mt-6 py-12 text-center text-gray-500">Aucun client pour le moment.</div>

    <template v-else>
        <div class="mt-4 hidden overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm md:block">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Client</th>
                        <th class="px-5 py-3 font-medium">Téléphone</th>
                        <th class="px-5 py-3 font-medium">Appel prévu</th>
                        <th class="px-5 py-3 font-medium">Statut</th>
                        <th class="px-5 py-3 font-medium">Code</th>
                        <th class="px-5 py-3 text-right font-medium">Séances</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="c in clients" :key="c.id" class="cursor-pointer hover:bg-gray-50" @click="open(c)">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">
                                <StatusDot :status="c.status" />
                                <span class="font-medium text-gray-900">{{ c.full_name }}</span>
                            </div>
                        </td>
                        <td class="px-5 py-4">
                            <a :href="`tel:${c.phone}`" class="whitespace-nowrap text-emerald-700 hover:underline" @click.stop>{{ formatPhone(c.phone) }}</a>
                        </td>
                        <td class="whitespace-nowrap px-5 py-4" :class="isLate(c) ? 'font-medium text-red-600' : 'text-gray-600'">
                            {{ formatDateTime(c.call_at) }}<span v-if="isLate(c)"> · en retard</span>
                        </td>
                        <td class="px-5 py-4"><StatusBadge :status="c.status" short /></td>
                        <td class="px-5 py-4 text-gray-500">{{ c.has_code ? 'Envoyé' : '—' }}</td>
                        <td class="px-5 py-4 text-right text-gray-600">{{ c.upcoming_sessions_count || '—' }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <ul class="mt-4 space-y-3 md:hidden">
            <li v-for="c in clients" :key="c.id" class="card flex items-center gap-3 p-4 active:bg-gray-50" @click="open(c)">
                <StatusDot :status="c.status" size="h-3.5 w-3.5" />
                <div class="min-w-0 flex-1">
                    <p class="truncate font-semibold">{{ c.full_name }}</p>
                    <p class="text-sm" :class="isLate(c) ? 'text-red-600' : 'text-gray-500'">
                        <template v-if="c.status === 'to_call'">Appel {{ formatDateTime(c.call_at) }}</template>
                        <template v-else>{{ CLIENT_STATUSES[c.status].short }}<span v-if="c.upcoming_sessions_count"> · {{ c.upcoming_sessions_count }} séance(s)</span></template>
                    </p>
                </div>
                <a :href="`tel:${c.phone}`" class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-emerald-50 text-emerald-700" :aria-label="`Appeler ${c.full_name}`" @click.stop>
                    <Icon name="phone" />
                </a>
            </li>
        </ul>
    </template>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '@/lib/api';
import { formatPhone, formatTime, isoDay } from '@/lib/format';
import StatusDot from '@/components/StatusDot.vue';
import Icon from '@/components/Icon.vue';

function mondayOf(d) {
    const x = new Date(d);
    x.setHours(0, 0, 0, 0);
    x.setDate(x.getDate() - ((x.getDay() + 6) % 7));
    return x;
}

const weekStart = ref(mondayOf(new Date()));
const sessions = ref([]);
const calls = ref([]);
const loading = ref(true);

const days = computed(() =>
    Array.from({ length: 7 }, (_, i) => {
        const d = new Date(weekStart.value);
        d.setDate(d.getDate() + i);
        const iso = isoDay(d);
        const items = [
            ...calls.value.filter((c) => c.call_at.startsWith(iso)).map((c) => ({ type: 'call', at: c.call_at, data: c })),
            ...sessions.value.filter((s) => s.starts_at.startsWith(iso)).map((s) => ({ type: 'session', at: s.starts_at, data: s })),
        ].sort((a, b) => a.at.localeCompare(b.at));
        return { iso, date: d, items, today: iso === isoDay(new Date()) };
    }),
);

const label = computed(() => {
    const end = new Date(weekStart.value);
    end.setDate(end.getDate() + 6);
    const opts = { day: 'numeric', month: 'short' };
    return `${weekStart.value.toLocaleDateString('fr-FR', opts)} – ${end.toLocaleDateString('fr-FR', { ...opts, year: 'numeric' })}`;
});

async function load() {
    loading.value = true;
    const end = new Date(weekStart.value);
    end.setDate(end.getDate() + 6);
    const { data } = await api.get('/admin/sessions', { params: { from: isoDay(weekStart.value), to: isoDay(end) } });
    sessions.value = data.sessions;
    calls.value = data.calls;
    loading.value = false;
}

function shift(weeks) {
    const d = new Date(weekStart.value);
    d.setDate(d.getDate() + weeks * 7);
    weekStart.value = d;
    load();
}

function thisWeek() {
    weekStart.value = mondayOf(new Date());
    load();
}

onMounted(load);
</script>

<template>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold sm:text-3xl">Planning global</h1>
            <p class="mt-1 text-gray-600">Les séances de tous les clients et les appels à passer.</p>
        </div>
        <div class="flex items-center gap-2">
            <button class="btn-secondary px-3" aria-label="Semaine précédente" @click="shift(-1)"><Icon name="chevronLeft" size="h-4 w-4" /></button>
            <button class="btn-secondary flex-1 sm:min-w-[12rem]" title="Revenir à cette semaine" @click="thisWeek">{{ label }}</button>
            <button class="btn-secondary px-3" aria-label="Semaine suivante" @click="shift(1)"><Icon name="chevronRight" size="h-4 w-4" /></button>
        </div>
    </div>

    <div class="mt-4 flex gap-4 text-xs text-gray-500">
        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-red-400" /> Appel à passer</span>
        <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-500" /> Séance de coaching</span>
    </div>

    <div class="mt-4 grid gap-3 transition-opacity md:grid-cols-7" :class="loading ? 'opacity-50' : ''">
        <div v-for="day in days" :key="day.iso" class="rounded-2xl border bg-white p-3 md:min-h-[16rem]" :class="day.today ? 'border-emerald-300 ring-1 ring-emerald-200' : 'border-gray-100'">
            <p class="mb-2 flex items-baseline gap-1.5 md:flex-col md:gap-0">
                <span class="text-xs font-medium uppercase text-gray-500">{{ day.date.toLocaleDateString('fr-FR', { weekday: 'short' }) }}</span>
                <span class="text-lg font-bold" :class="day.today ? 'text-emerald-600' : ''">{{ day.date.getDate() }}</span>
                <span class="text-sm text-gray-400 md:hidden">{{ day.date.toLocaleDateString('fr-FR', { month: 'long' }) }}</span>
            </p>
            <p v-if="!day.items.length" class="text-xs text-gray-300">—</p>
            <ul class="space-y-2">
                <li v-for="item in day.items" :key="item.type + item.data.id">
                    <RouterLink v-if="item.type === 'call'" :to="`/admin/clients/${item.data.id}`"
                        class="block rounded-xl border-l-4 border-red-400 bg-red-50 px-2.5 py-2 text-xs hover:bg-red-100">
                        <p class="font-semibold text-red-800">{{ formatTime(item.at) }} · Appel</p>
                        <p class="truncate text-red-700">{{ item.data.first_name }} {{ item.data.last_name }}</p>
                        <p class="text-red-600/80">{{ formatPhone(item.data.phone) }}</p>
                    </RouterLink>
                    <RouterLink v-else :to="`/admin/clients/${item.data.client.id}`"
                        class="block rounded-xl border-l-4 px-2.5 py-2 text-xs"
                        :class="item.data.status === 'cancelled' ? 'border-gray-300 bg-gray-50 text-gray-400 line-through' : 'border-emerald-500 bg-emerald-50 hover:bg-emerald-100'">
                        <p class="font-semibold text-emerald-900">{{ formatTime(item.at) }} · {{ item.data.duration_minutes }} min</p>
                        <p class="flex items-center gap-1 truncate text-emerald-800"><StatusDot :status="item.data.client.status" size="h-1.5 w-1.5" />{{ item.data.client.first_name }} {{ item.data.client.last_name }}</p>
                        <p class="truncate text-emerald-700/80">{{ item.data.title }}</p>
                    </RouterLink>
                </li>
            </ul>
        </div>
    </div>
</template>

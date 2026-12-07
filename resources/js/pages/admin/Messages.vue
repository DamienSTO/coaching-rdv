<script setup>
import { onMounted, ref } from 'vue';
import api from '@/lib/api';
import { formatDateTime, formatPhone } from '@/lib/format';
import StatusDot from '@/components/StatusDot.vue';

const messages = ref([]);
const loading = ref(true);

async function markRead(m) {
    if (m.read_at) return;
    const { data } = await api.post(`/admin/messages/${m.id}/read`);
    m.read_at = data.message.read_at;
}

onMounted(async () => {
    const { data } = await api.get('/admin/messages');
    messages.value = data.messages;
    loading.value = false;
});
</script>

<template>
    <h1 class="text-2xl font-bold sm:text-3xl">Messages</h1>
    <p class="mt-1 text-gray-600">Messages envoyés par vos clients depuis leur espace. Cliquez pour marquer comme lu.</p>

    <div v-if="loading" class="mt-8 text-gray-500">Chargement…</div>
    <div v-else-if="!messages.length" class="card mt-6 py-12 text-center text-gray-500">Aucun message.</div>

    <ul v-else class="mt-6 space-y-3">
        <li v-for="m in messages" :key="m.id" class="card cursor-pointer p-4 sm:p-5" :class="m.read_at ? '' : 'border-emerald-200 bg-emerald-50/40'" @click="markRead(m)">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span v-if="!m.read_at" class="h-2 w-2 rounded-full bg-emerald-500" title="Non lu" />
                    <p class="font-semibold">{{ m.subject }}</p>
                </div>
                <span class="text-xs text-gray-400">{{ formatDateTime(m.created_at) }}</span>
            </div>
            <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ m.body }}</p>
            <div class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                <RouterLink :to="`/admin/clients/${m.client.id}`" class="flex items-center gap-1.5 font-medium text-gray-700 hover:underline" @click.stop>
                    <StatusDot :status="m.client.status" size="h-2 w-2" /> {{ m.client.first_name }} {{ m.client.last_name }}
                </RouterLink>
                <a :href="`tel:${m.client.phone}`" class="text-emerald-700 hover:underline" @click.stop>{{ formatPhone(m.client.phone) }}</a>
            </div>
        </li>
    </ul>
</template>

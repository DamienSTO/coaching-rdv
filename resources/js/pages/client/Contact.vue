<script setup>
import { onMounted, reactive, ref } from 'vue';
import api, { parseError } from '@/lib/api';
import { formatDateTime } from '@/lib/format';
import Icon from '@/components/Icon.vue';

const contact = ref(null);
const messages = ref([]);
const form = reactive({ subject: '', body: '' });
const errors = ref({});
const sending = ref(false);
const sent = ref(false);

async function load() {
    const { data } = await api.get('/client/contact');
    contact.value = data.contact;
    messages.value = data.messages;
}

async function submit() {
    errors.value = {};
    sending.value = true;
    try {
        await api.post('/client/contact', form);
        Object.assign(form, { subject: '', body: '' });
        sent.value = true;
        setTimeout(() => (sent.value = false), 4000);
        await load();
    } catch (e) {
        errors.value = parseError(e).errors;
    } finally {
        sending.value = false;
    }
}

onMounted(load);
</script>

<template>
    <h1 class="text-2xl font-bold sm:text-3xl">Contact</h1>
    <p class="mt-1 text-gray-600">Une question, un empêchement ? Votre coach vous répond rapidement.</p>

    <div v-if="contact" class="mt-6 grid gap-4 sm:grid-cols-2">
        <a :href="`tel:${contact.phone.replace(/\s/g, '')}`" class="card flex items-center gap-4 transition hover:border-emerald-200">
            <span class="grid h-12 w-12 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><Icon name="phone" /></span>
            <div><p class="text-sm text-gray-500">Téléphone</p><p class="font-semibold">{{ contact.phone }}</p></div>
        </a>
        <a :href="`mailto:${contact.email}`" class="card flex items-center gap-4 transition hover:border-emerald-200">
            <span class="grid h-12 w-12 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><Icon name="mail" /></span>
            <div class="min-w-0"><p class="text-sm text-gray-500">E-mail</p><p class="truncate font-semibold">{{ contact.email }}</p></div>
        </a>
    </div>

    <form class="card mt-6 space-y-4" @submit.prevent="submit">
        <h2 class="font-semibold">Envoyer un message</h2>
        <div>
            <label class="label" for="subject">Sujet</label>
            <input id="subject" v-model="form.subject" class="input" maxlength="120" required />
            <p v-if="errors.subject" class="field-error">{{ errors.subject }}</p>
        </div>
        <div>
            <label class="label" for="body">Message</label>
            <textarea id="body" v-model="form.body" rows="5" class="input" maxlength="3000" required />
            <p v-if="errors.body" class="field-error">{{ errors.body }}</p>
        </div>
        <div class="flex items-center justify-end gap-3">
            <span v-if="sent" class="text-sm font-medium text-emerald-600">Message envoyé ✓</span>
            <button class="btn-primary" :disabled="sending">{{ sending ? 'Envoi…' : 'Envoyer' }}</button>
        </div>
    </form>

    <section v-if="messages.length" class="mt-8">
        <h2 class="mb-3 font-semibold">Mes messages envoyés</h2>
        <ul class="space-y-3">
            <li v-for="m in messages" :key="m.id" class="card p-4">
                <div class="flex items-start justify-between gap-3">
                    <p class="font-medium">{{ m.subject }}</p>
                    <span class="shrink-0 text-xs text-gray-400">{{ formatDateTime(m.created_at) }}</span>
                </div>
                <p class="mt-1 whitespace-pre-line text-sm text-gray-600">{{ m.body }}</p>
                <p class="mt-2 text-xs" :class="m.read_at ? 'text-emerald-600' : 'text-gray-400'">{{ m.read_at ? 'Lu par le coach' : 'Non lu' }}</p>
            </li>
        </ul>
    </section>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { parseError } from '@/lib/api';
import { auth } from '@/lib/auth';
import Icon from '@/components/Icon.vue';

const route = useRoute();
const router = useRouter();
const code = ref('');
const error = ref('');
const loading = ref(false);

function onInput(e) {
    const raw = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 8);
    code.value = raw.length > 4 ? `${raw.slice(0, 4)}-${raw.slice(4)}` : raw;
}

async function submit() {
    error.value = '';
    loading.value = true;
    try {
        const { data } = await api.post('/client/login', { code: code.value });
        auth.client = data.client;
        auth.clientLoaded = true;
        router.push(route.query.redirect || '/espace/planning');
    } catch (e) {
        const err = parseError(e);
        error.value = err.errors.code ?? err.message;
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="mx-auto flex max-w-md flex-col px-4 py-16 sm:py-24">
        <div class="card p-8">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-2xl bg-emerald-100 text-emerald-700"><Icon name="key" size="h-7 w-7" /></div>
            <h1 class="mt-5 text-center text-2xl font-bold">Espace client</h1>
            <p class="mt-2 text-center text-sm text-gray-600">Entrez le code de connexion reçu après votre appel avec le coach.</p>

            <form class="mt-8 space-y-4" @submit.prevent="submit">
                <input :value="code" class="input text-center font-mono text-2xl tracking-[0.3em] uppercase" placeholder="XXXX-XXXX"
                    autocomplete="one-time-code" autocapitalize="characters" spellcheck="false" aria-label="Code de connexion" @input="onInput" />
                <p v-if="error" class="field-error text-center">{{ error }}</p>
                <button class="btn-primary w-full py-3 text-base" :disabled="loading || code.length < 9">{{ loading ? 'Connexion…' : 'Se connecter' }}</button>
            </form>
        </div>
        <p class="mt-6 text-center text-sm text-gray-600">
            Pas encore de code ? <RouterLink :to="{ path: '/', hash: '#rdv' }" class="font-semibold text-emerald-700 hover:underline">Réservez un appel</RouterLink>
        </p>
    </div>
</template>

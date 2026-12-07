<script setup>
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { parseError } from '@/lib/api';
import { auth } from '@/lib/auth';

const route = useRoute();
const router = useRouter();
const form = reactive({ email: '', password: '', remember: true });
const error = ref('');
const loading = ref(false);

async function submit() {
    error.value = '';
    loading.value = true;
    try {
        const { data } = await api.post('/admin/login', form);
        auth.admin = data.admin;
        auth.adminLoaded = true;
        router.push(route.query.redirect || '/admin');
    } catch (e) {
        const err = parseError(e);
        error.value = err.errors.email ?? err.message;
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="mx-auto max-w-md px-4 py-16 sm:py-24">
        <form class="card space-y-5 p-8" @submit.prevent="submit">
            <div>
                <h1 class="text-2xl font-bold">Panel coach</h1>
                <p class="mt-1 text-sm text-gray-600">Connexion administrateur</p>
            </div>
            <div>
                <label class="label" for="email">E-mail</label>
                <input id="email" v-model="form.email" type="email" class="input" autocomplete="username" required />
            </div>
            <div>
                <label class="label" for="password">Mot de passe</label>
                <input id="password" v-model="form.password" type="password" class="input" autocomplete="current-password" required />
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-600"><input v-model="form.remember" type="checkbox" class="rounded accent-emerald-600" /> Rester connecté</label>
            <p v-if="error" class="field-error">{{ error }}</p>
            <button class="btn-primary w-full py-3" :disabled="loading">{{ loading ? 'Connexion…' : 'Se connecter' }}</button>
        </form>
    </div>
</template>

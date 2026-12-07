<script setup>
import { nextTick, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { loadStripe } from '@stripe/stripe-js';
import api, { parseError } from '@/lib/api';
import { auth } from '@/lib/auth';
import { formatDateTime, formatMoney } from '@/lib/format';
import Icon from '@/components/Icon.vue';

const route = useRoute();
const router = useRouter();
const cfg = ref(null);
const loading = ref(true);
const ready = ref(false);
const paying = ref(false);
const error = ref('');
const paymentEl = ref(null);
let stripe = null;
let elements = null;

async function confirmOnServer() {
    const { data } = await api.post('/client/payment/confirm');
    if (data.paid) {
        cfg.value.paid = true;
        if (auth.client) auth.client.status = 'paid';
    }
    return data;
}

async function mountPaymentElement() {
    stripe = await loadStripe(cfg.value.publishable_key);
    const { data } = await api.post('/client/payment/intent');
    elements = stripe.elements({
        clientSecret: data.client_secret,
        locale: 'fr',
        appearance: { theme: 'stripe', variables: { colorPrimary: '#059669', borderRadius: '12px', fontFamily: 'Instrument Sans, system-ui, sans-serif' } },
    });
    const el = elements.create('payment', { layout: { type: 'tabs', defaultCollapsed: false }, wallets: { applePay: 'auto', googlePay: 'auto' } });
    el.on('ready', () => (ready.value = true));
    await nextTick();
    el.mount(paymentEl.value);
}

async function pay() {
    error.value = '';
    paying.value = true;
    const { error: stripeError } = await stripe.confirmPayment({
        elements,
        confirmParams: { return_url: `${window.location.origin}/espace/paiement` },
        redirect: 'if_required',
    });
    if (stripeError) {
        error.value = stripeError.message;
        paying.value = false;
        return;
    }
    const res = await confirmOnServer().catch(() => ({ paid: false }));
    if (!res.paid) error.value = 'Paiement en cours de traitement, vous serez notifié dès sa validation.';
    paying.value = false;
}

onMounted(async () => {
    try {
        const { data } = await api.get('/client/payment');
        cfg.value = data;
        if (!data.paid && route.query.payment_intent) {
            await confirmOnServer();
            router.replace({ query: {} });
        }
        if (!cfg.value.paid && cfg.value.configured) {
            loading.value = false;
            await mountPaymentElement();
        }
    } catch (e) {
        error.value = parseError(e).message;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <h1 class="text-2xl font-bold sm:text-3xl">Paiement</h1>
    <p class="mt-1 text-gray-600">Réglez votre programme en toute sécurité.</p>

    <div v-if="loading" class="mt-8 text-gray-500">Chargement…</div>

    <div v-else-if="cfg?.paid" class="card mt-6 p-8 text-center">
        <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-emerald-100 text-emerald-600"><Icon name="check" size="h-7 w-7" /></div>
        <h2 class="mt-4 text-xl font-semibold">Paiement reçu, merci !</h2>
        <p v-if="cfg.paid_at" class="mt-1 text-sm text-gray-500">Réglé le {{ formatDateTime(cfg.paid_at) }}</p>
        <p class="mt-3 text-gray-600">Votre coach va planifier vos séances, elles apparaîtront dans votre planning.</p>
        <RouterLink to="/espace/planning" class="btn-primary mt-6">Voir mon planning</RouterLink>
    </div>

    <div v-else-if="cfg" class="mt-6 grid gap-6 lg:grid-cols-5">
        <div class="card h-fit lg:col-span-2">
            <p class="text-sm text-gray-500">Récapitulatif</p>
            <p class="mt-2 font-semibold">{{ cfg.offer_name }}</p>
            <div class="mt-4 flex items-end justify-between border-t border-gray-100 pt-4">
                <span class="text-gray-600">Total</span>
                <span class="text-3xl font-bold">{{ formatMoney(cfg.amount_cents, cfg.currency) }}</span>
            </div>
            <ul class="mt-5 space-y-2 text-sm text-gray-600">
                <li class="flex items-center gap-2"><Icon name="check" size="h-4 w-4 text-emerald-600" /> Carte bancaire, Apple Pay, Google Pay</li>
                <li class="flex items-center gap-2"><Icon name="check" size="h-4 w-4 text-emerald-600" /> Paiement sécurisé par Stripe</li>
                <li class="flex items-center gap-2"><Icon name="check" size="h-4 w-4 text-emerald-600" /> Planning débloqué après paiement</li>
            </ul>
        </div>

        <div class="card lg:col-span-3">
            <div v-if="!cfg.configured" class="rounded-xl bg-orange-50 p-4 text-sm text-orange-800">
                Le paiement en ligne n'est pas encore activé. Contactez votre coach.
            </div>
            <form v-else @submit.prevent="pay">
                <div ref="paymentEl" class="min-h-[120px]" />
                <p v-if="!ready && !error" class="text-sm text-gray-500">Chargement du formulaire de paiement…</p>
                <p v-if="error" class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>
                <button class="btn-primary mt-6 w-full py-3 text-base" :disabled="!ready || paying">
                    {{ paying ? 'Paiement en cours…' : `Payer ${formatMoney(cfg.amount_cents, cfg.currency)}` }}
                </button>
            </form>
        </div>
    </div>

    <p v-else-if="error" class="mt-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>
</template>

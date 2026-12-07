<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api, { parseError } from '@/lib/api';
import { CLIENT_STATUSES, SESSION_STATUSES, formatDateTime, formatMoney, formatPhone, isoDay, toDate } from '@/lib/format';
import StatusBadge from '@/components/StatusBadge.vue';
import StatusDot from '@/components/StatusDot.vue';
import Modal from '@/components/Modal.vue';
import Icon from '@/components/Icon.vue';

const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();

const client = ref(null);
const notes = ref('');
const price = ref('');
const savingNotes = ref(false);
const notice = ref('');
const error = ref('');

const codeModal = ref(null);
const copied = ref(false);
const sessionModal = ref(null);
const sessionErrors = ref({});
const editModal = ref(null);
const editErrors = ref({});

const smsBody = computed(() =>
    codeModal.value
        ? `Bonjour ${client.value.first_name}, voici votre code pour accéder à votre espace coaching : ${codeModal.value}\n${window.location.origin}/connexion`
        : '',
);

const upcomingCount = computed(
    () => client.value?.sessions.filter((s) => s.status === 'planned' && toDate(s.starts_at) >= new Date()).length ?? 0,
);

function flash(msg) {
    notice.value = msg;
    setTimeout(() => (notice.value = ''), 2500);
}

function setClient(c) {
    client.value = c;
    notes.value = c.notes ?? '';
    price.value = (c.amount_due_cents / 100).toString();
}

async function load() {
    const { data } = await api.get(`/admin/clients/${props.id}`);
    setClient(data.client);
}

async function update(payload, msg = 'Enregistré') {
    error.value = '';
    try {
        const { data } = await api.patch(`/admin/clients/${props.id}`, payload);
        setClient(data.client);
        flash(msg);
        return true;
    } catch (e) {
        const err = parseError(e);
        error.value = Object.values(err.errors)[0] ?? err.message;
        return false;
    }
}

async function setStatus(status) {
    if (status === client.value.status) return;
    if (status === 'paid' && !confirm('Marquer ce client comme payé (paiement hors Stripe) ?')) return;
    await update({ status }, 'Statut mis à jour');
}

async function saveNotes() {
    savingNotes.value = true;
    await update({ notes: notes.value }, 'Notes enregistrées');
    savingNotes.value = false;
}

async function savePrice() {
    const cents = Math.round(parseFloat(String(price.value).replace(',', '.')) * 100);
    if (!cents || cents < 100) {
        error.value = 'Montant invalide';
        return;
    }
    await update({ price_cents: cents }, 'Montant mis à jour');
}

async function generateCode() {
    if (client.value.has_code && !confirm('Un code existe déjà. En générer un nouveau désactivera l\'ancien. Continuer ?')) return;
    const { data } = await api.post(`/admin/clients/${props.id}/code`);
    setClient(data.client);
    copied.value = false;
    codeModal.value = data.code;
}

async function copyCode() {
    await navigator.clipboard.writeText(codeModal.value);
    copied.value = true;
}

async function remove() {
    if (!confirm(`Supprimer définitivement ${client.value.full_name} et toutes ses séances ?`)) return;
    await api.delete(`/admin/clients/${props.id}`);
    router.push('/admin');
}

function openEdit() {
    editErrors.value = {};
    const c = client.value;
    editModal.value = { first_name: c.first_name, last_name: c.last_name, phone: c.phone, date: c.call_at.slice(0, 10), time: c.call_at.slice(11, 16) };
}

async function saveEdit() {
    const m = editModal.value;
    try {
        const { data } = await api.patch(`/admin/clients/${props.id}`, {
            first_name: m.first_name,
            last_name: m.last_name,
            phone: m.phone,
            call_at: `${m.date} ${m.time}`,
        });
        setClient(data.client);
        editModal.value = null;
        flash('Fiche mise à jour');
    } catch (e) {
        editErrors.value = parseError(e).errors;
    }
}

function openSession(s = null) {
    sessionErrors.value = {};
    const n = client.value.sessions.length + 1;
    sessionModal.value = s
        ? { id: s.id, title: s.title, date: s.starts_at.slice(0, 10), time: s.starts_at.slice(11, 16), duration_minutes: s.duration_minutes, status: s.status, notes: s.notes ?? '' }
        : { title: `Séance ${n}`, date: isoDay(new Date(Date.now() + 86400000)), time: '18:00', duration_minutes: 60, status: 'planned', notes: '' };
}

async function saveSession() {
    const m = sessionModal.value;
    const payload = {
        title: m.title,
        starts_at: `${m.date} ${m.time}`,
        duration_minutes: Number(m.duration_minutes),
        status: m.status,
        notes: m.notes || null,
    };
    try {
        if (m.id) await api.patch(`/admin/sessions/${m.id}`, payload);
        else await api.post(`/admin/clients/${props.id}/sessions`, payload);
        sessionModal.value = null;
        await load();
        flash('Séance enregistrée');
    } catch (e) {
        const err = parseError(e);
        sessionErrors.value = { ...err.errors, global: err.errors.client ?? (Object.keys(err.errors).length ? '' : err.message) };
    }
}

async function deleteSession() {
    if (!confirm('Supprimer cette séance ?')) return;
    await api.delete(`/admin/sessions/${sessionModal.value.id}`);
    sessionModal.value = null;
    await load();
}

onMounted(load);
</script>

<template>
    <RouterLink to="/admin" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-800"><Icon name="arrowLeft" size="h-4 w-4" /> Clients</RouterLink>

    <div v-if="!client" class="mt-8 text-gray-500">Chargement…</div>

    <template v-else>
        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-center gap-4">
                <div class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-gray-900 text-lg font-bold text-white uppercase">
                    {{ client.first_name[0] }}{{ client.last_name[0] }}
                </div>
                <div>
                    <h1 class="text-2xl font-bold">{{ client.full_name }}</h1>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                        <StatusBadge :status="client.status" />
                        <button class="text-sm text-gray-500 hover:text-gray-800 hover:underline" @click="openEdit">Modifier la fiche</button>
                    </div>
                </div>
            </div>
            <a :href="`tel:${client.phone}`" class="btn-primary py-3 text-base"><Icon name="phone" /> Appeler {{ formatPhone(client.phone) }}</a>
        </div>

        <p v-if="notice" class="fixed bottom-24 left-1/2 z-50 -translate-x-1/2 rounded-full bg-gray-900 px-4 py-2 text-sm text-white shadow-lg lg:bottom-8">{{ notice }}</p>
        <p v-if="error" class="mt-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6">
                <div class="card">
                    <h2 class="font-semibold">Suivi</h2>
                    <p class="mt-1 text-sm text-gray-500">Appel prévu : <strong class="text-gray-700">{{ formatDateTime(client.call_at) }}</strong></p>
                    <div class="mt-4 space-y-2">
                        <button v-for="(info, key) in CLIENT_STATUSES" :key="key"
                            class="flex w-full items-center gap-3 rounded-xl border px-3 py-2.5 text-left text-sm transition"
                            :class="client.status === key ? 'border-gray-900 bg-gray-50 font-semibold' : 'border-gray-200 hover:bg-gray-50'"
                            @click="setStatus(key)">
                            <StatusDot :status="key" />
                            {{ info.label }}
                            <Icon v-if="client.status === key" name="check" size="ml-auto h-4 w-4" />
                        </button>
                    </div>
                </div>

                <div class="card">
                    <h2 class="font-semibold">Code de connexion</h2>
                    <p class="mt-1 text-sm text-gray-500">
                        <template v-if="client.has_code">Généré le {{ formatDateTime(client.code_generated_at) }}. Par sécurité, il n'est affiché qu'une seule fois.</template>
                        <template v-else>À générer après l'appel : le client pourra se connecter, payer et voir son planning.</template>
                    </p>
                    <button class="mt-4 w-full" :class="client.has_code ? 'btn-secondary' : 'btn-primary'" @click="generateCode">
                        <Icon name="key" size="h-4 w-4" /> {{ client.has_code ? 'Générer un nouveau code' : 'Générer le code' }}
                    </button>
                </div>

                <div class="card">
                    <h2 class="font-semibold">Paiement</h2>
                    <p v-if="client.status === 'paid'" class="mt-2 flex items-center gap-2 text-sm text-emerald-700">
                        <Icon name="check" size="h-4 w-4" /> Payé le {{ formatDateTime(client.paid_at) }}
                    </p>
                    <form v-else class="mt-3" @submit.prevent="savePrice">
                        <label class="label" for="price">Montant à régler (€)</label>
                        <div class="flex gap-2">
                            <input id="price" v-model="price" class="input" inputmode="decimal" />
                            <button class="btn-secondary shrink-0">OK</button>
                        </div>
                        <p class="mt-2 text-xs text-gray-500">Le client paiera {{ formatMoney(client.amount_due_cents) }} depuis son espace (carte, Apple Pay, Google Pay).</p>
                    </form>
                </div>
            </div>

            <div class="space-y-6 lg:col-span-2">
                <div class="card">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="font-semibold">Planning de coaching</h2>
                            <p class="text-sm text-gray-500">{{ upcomingCount }} séance(s) à venir</p>
                        </div>
                        <button class="btn-primary" :disabled="client.status !== 'paid'" @click="openSession()">
                            <Icon name="plus" size="h-4 w-4" /> Séance
                        </button>
                    </div>
                    <p v-if="client.status !== 'paid'" class="mt-4 rounded-xl bg-orange-50 px-4 py-3 text-sm text-orange-800">
                        Les séances pourront être planifiées une fois le client passé au vert (payé).
                    </p>
                    <ul v-if="client.sessions.length" class="mt-4 divide-y divide-gray-100">
                        <li v-for="s in client.sessions" :key="s.id" class="flex cursor-pointer items-center gap-4 py-3 hover:bg-gray-50 sm:-mx-2 sm:rounded-xl sm:px-2" @click="openSession(s)">
                            <div class="w-12 shrink-0 rounded-xl bg-gray-50 py-1.5 text-center">
                                <p class="text-[10px] uppercase text-gray-500">{{ toDate(s.starts_at).toLocaleDateString('fr-FR', { month: 'short' }) }}</p>
                                <p class="text-lg font-bold leading-none">{{ toDate(s.starts_at).getDate() }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium" :class="s.status === 'cancelled' ? 'text-gray-400 line-through' : ''">{{ s.title }}</p>
                                <p class="text-sm text-gray-500">{{ formatDateTime(s.starts_at) }} · {{ s.duration_minutes }} min</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset" :class="SESSION_STATUSES[s.status].badge">
                                {{ SESSION_STATUSES[s.status].label }}
                            </span>
                        </li>
                    </ul>
                </div>

                <div class="card">
                    <h2 class="font-semibold">Notes de l'appel</h2>
                    <textarea v-model="notes" rows="5" class="input mt-3" placeholder="Objectifs, disponibilités, remarques…" />
                    <div class="mt-3 flex justify-end">
                        <button class="btn-secondary" :disabled="savingNotes || notes === (client.notes ?? '')" @click="saveNotes">Enregistrer</button>
                    </div>
                </div>

                <div v-if="client.messages.length" class="card">
                    <h2 class="font-semibold">Messages du client</h2>
                    <ul class="mt-3 space-y-3">
                        <li v-for="m in client.messages" :key="m.id" class="rounded-xl bg-gray-50 p-3">
                            <div class="flex justify-between gap-2">
                                <p class="font-medium">{{ m.subject }}</p>
                                <span class="shrink-0 text-xs text-gray-400">{{ formatDateTime(m.created_at) }}</span>
                            </div>
                            <p class="mt-1 whitespace-pre-line text-sm text-gray-600">{{ m.body }}</p>
                        </li>
                    </ul>
                </div>

                <div class="flex justify-end">
                    <button class="flex items-center gap-1.5 text-sm text-red-600 hover:underline" @click="remove"><Icon name="trash" size="h-4 w-4" /> Supprimer ce client</button>
                </div>
            </div>
        </div>

        <Modal v-if="codeModal" title="Code de connexion généré" @close="codeModal = null">
            <p class="text-sm text-gray-600">Transmettez ce code à {{ client.first_name }}. Il ne sera plus affiché ensuite.</p>
            <p class="my-6 rounded-2xl bg-gray-900 py-5 text-center font-mono text-3xl font-bold tracking-[0.25em] text-white select-all">{{ codeModal }}</p>
            <div class="grid gap-2 sm:grid-cols-2">
                <button class="btn-secondary" @click="copyCode">{{ copied ? 'Copié ✓' : 'Copier le code' }}</button>
                <a :href="`sms:${client.phone}?&body=${encodeURIComponent(smsBody)}`" class="btn-primary"><Icon name="chat" size="h-4 w-4" /> Envoyer par SMS</a>
            </div>
        </Modal>

        <Modal v-if="sessionModal" :title="sessionModal.id ? 'Modifier la séance' : 'Nouvelle séance'" @close="sessionModal = null">
            <form class="space-y-4" @submit.prevent="saveSession">
                <div>
                    <label class="label">Intitulé</label>
                    <input v-model="sessionModal.title" class="input" required maxlength="120" />
                    <p v-if="sessionErrors.title" class="field-error">{{ sessionErrors.title }}</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">Date</label><input v-model="sessionModal.date" type="date" class="input" required /></div>
                    <div><label class="label">Heure</label><input v-model="sessionModal.time" type="time" class="input" required /></div>
                </div>
                <p v-if="sessionErrors.starts_at" class="field-error">{{ sessionErrors.starts_at }}</p>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label">Durée</label>
                        <select v-model="sessionModal.duration_minutes" class="input">
                            <option v-for="d in [30, 45, 60, 90, 120]" :key="d" :value="d">{{ d }} min</option>
                        </select>
                    </div>
                    <div>
                        <label class="label">Statut</label>
                        <select v-model="sessionModal.status" class="input">
                            <option v-for="(info, key) in SESSION_STATUSES" :key="key" :value="key">{{ info.label }}</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="label">Notes (visibles par le client)</label>
                    <textarea v-model="sessionModal.notes" rows="3" class="input" />
                </div>
                <p v-if="sessionErrors.global" class="field-error">{{ sessionErrors.global }}</p>
                <div class="flex items-center justify-between gap-3 pt-2">
                    <button v-if="sessionModal.id" type="button" class="text-sm text-red-600 hover:underline" @click="deleteSession">Supprimer</button>
                    <span v-else />
                    <button class="btn-primary">Enregistrer</button>
                </div>
            </form>
        </Modal>

        <Modal v-if="editModal" title="Modifier la fiche" @close="editModal = null">
            <form class="space-y-4" @submit.prevent="saveEdit">
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">Prénom</label><input v-model="editModal.first_name" class="input" required /></div>
                    <div><label class="label">Nom</label><input v-model="editModal.last_name" class="input" required /></div>
                </div>
                <div>
                    <label class="label">Téléphone</label>
                    <input v-model="editModal.phone" type="tel" class="input" required />
                    <p v-if="editErrors.phone" class="field-error">{{ editErrors.phone }}</p>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label">Date d'appel</label><input v-model="editModal.date" type="date" class="input" required /></div>
                    <div><label class="label">Heure</label><input v-model="editModal.time" type="time" class="input" required /></div>
                </div>
                <div class="flex justify-end pt-2"><button class="btn-primary">Enregistrer</button></div>
            </form>
        </Modal>
    </template>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { AsYouType, parsePhoneNumberFromString } from 'libphonenumber-js';
import api, { parseError } from '@/lib/api';
import { fetchHolidays } from '@/lib/holidays';
import { formatDate, isoDay } from '@/lib/format';
import Icon from './Icon.vue';

const holidays = ref({});
const selectedDay = ref(null);
const selectedTime = ref(null);
const slots = ref([]);
const loadingSlots = ref(false);
const form = reactive({ first_name: '', last_name: '', phone: '' });
const errors = ref({});
const globalError = ref('');
const sending = ref(false);
const done = ref(null);

const days = computed(() => {
    const list = [];
    for (let i = 0; i <= 21; i++) {
        const day = new Date();
        day.setHours(0, 0, 0, 0);
        day.setDate(day.getDate() + i);
        if (day.getDay() === 0 || day.getDay() === 6) continue;
        const iso = isoDay(day);
        list.push({ iso, date: day, holiday: holidays.value[iso] });
    }
    return list;
});

const phone = computed(() => parsePhoneNumberFromString(form.phone, 'FR'));
const phoneValid = computed(() => phone.value && phone.value.isValid());

function onPhoneInput(e) {
    const value = e.target.value;
    if (value.length < form.phone.length) {
        form.phone = value;
    } else {
        form.phone = new AsYouType('FR').input(value);
    }
}

async function loadSlots() {
    loadingSlots.value = true;
    const { data } = await api.get('/slots', { params: { date: selectedDay.value } });
    slots.value = data.slots;
    loadingSlots.value = false;
}

function selectDay(day) {
    if (day.holiday) return;
    selectedDay.value = day.iso;
    selectedTime.value = null;
    loadSlots();
}

async function submit() {
    errors.value = {};
    globalError.value = '';

    if (!selectedDay.value || !selectedTime.value) {
        globalError.value = 'Choisissez un jour et un créneau pour l\'appel.';
        return;
    }
    if (!phoneValid.value) {
        errors.value.phone = 'Numéro de téléphone invalide.';
        return;
    }

    sending.value = true;
    try {
        const { data } = await api.post('/bookings', {
            first_name: form.first_name,
            last_name: form.last_name,
            phone: phone.value.number,
            call_at: selectedDay.value + ' ' + selectedTime.value,
        });
        done.value = data;
    } catch (e) {
        const err = parseError(e);
        errors.value = err.errors;
        if (err.errors.call_at) {
            globalError.value = err.errors.call_at;
            loadSlots();
        }
    }
    sending.value = false;
}

function reset() {
    done.value = null;
    selectedDay.value = null;
    selectedTime.value = null;
    form.first_name = '';
    form.last_name = '';
    form.phone = '';
}

onMounted(async () => {
    holidays.value = await fetchHolidays();
});
</script>

<template>
    <div v-if="done" class="card p-8 text-center">
        <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-emerald-100 text-emerald-600">
            <Icon name="check" size="h-7 w-7" />
        </div>
        <h3 class="mt-4 text-xl font-semibold">C'est noté, {{ done.first_name }} !</h3>
        <p class="mt-2 text-gray-600">
            Votre coach vous appellera le <strong>{{ formatDate(done.call_at) }}</strong> à <strong>{{ done.call_at.slice(11) }}</strong>.
        </p>
        <p class="mt-4 text-sm text-gray-500">À la suite de l'appel, vous recevrez un code personnel pour accéder à votre espace client.</p>
        <button class="btn-secondary mt-6" @click="reset">Prendre un autre rendez-vous</button>
    </div>

    <form v-else class="card space-y-7 p-5 sm:p-8" novalidate @submit.prevent="submit">
        <div>
            <p class="label flex items-center gap-2"><span class="grid h-6 w-6 place-items-center rounded-full bg-emerald-600 text-xs text-white">1</span>Choisissez un jour</p>
            <div class="-mx-5 flex snap-x gap-2 overflow-x-auto px-5 pb-2 sm:-mx-8 sm:px-8">
                <button v-for="day in days" :key="day.iso" type="button" :disabled="!!day.holiday" :title="day.holiday ?? ''"
                    class="flex w-[4.5rem] shrink-0 snap-start flex-col items-center rounded-2xl border px-2 py-3 transition"
                    :class="[
                        selectedDay === day.iso ? 'border-emerald-600 bg-emerald-600 text-white shadow' : 'border-gray-200 bg-white hover:border-emerald-400',
                        day.holiday ? 'cursor-not-allowed opacity-40' : '',
                    ]"
                    @click="selectDay(day)">
                    <span class="text-xs uppercase opacity-80">{{ day.date.toLocaleDateString('fr-FR', { weekday: 'short' }) }}</span>
                    <span class="text-xl font-bold">{{ day.date.getDate() }}</span>
                    <span class="text-xs opacity-80">{{ day.date.toLocaleDateString('fr-FR', { month: 'short' }) }}</span>
                    <span v-if="day.holiday" class="mt-0.5 text-[10px] leading-tight">Férié</span>
                </button>
            </div>
        </div>

        <div>
            <p class="label flex items-center gap-2"><span class="grid h-6 w-6 place-items-center rounded-full bg-emerald-600 text-xs text-white">2</span>Choisissez l'heure de l'appel</p>
            <p v-if="!selectedDay" class="rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-500">Sélectionnez d'abord un jour.</p>
            <p v-else-if="loadingSlots" class="text-sm text-gray-500">Chargement des créneaux…</p>
            <p v-else-if="!slots.some((s) => s.available)" class="rounded-xl bg-orange-50 px-4 py-3 text-sm text-orange-700">Plus de créneau disponible ce jour-là.</p>
            <div v-else class="grid grid-cols-4 gap-2 sm:grid-cols-6">
                <button v-for="s in slots" :key="s.time" type="button" :disabled="!s.available"
                    class="rounded-xl border py-2 text-sm font-medium transition disabled:cursor-not-allowed disabled:border-gray-100 disabled:bg-gray-50 disabled:text-gray-300 disabled:line-through"
                    :class="selectedTime === s.time ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-gray-200 bg-white hover:border-emerald-400'"
                    @click="selectedTime = s.time">
                    {{ s.time }}
                </button>
            </div>
        </div>

        <div>
            <p class="label flex items-center gap-2"><span class="grid h-6 w-6 place-items-center rounded-full bg-emerald-600 text-xs text-white">3</span>Vos coordonnées</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="first_name">Prénom</label>
                    <input id="first_name" v-model="form.first_name" class="input" autocomplete="given-name" required maxlength="60" />
                    <p v-if="errors.first_name" class="field-error">{{ errors.first_name }}</p>
                </div>
                <div>
                    <label class="label" for="last_name">Nom</label>
                    <input id="last_name" v-model="form.last_name" class="input" autocomplete="family-name" required maxlength="60" />
                    <p v-if="errors.last_name" class="field-error">{{ errors.last_name }}</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="phone">Numéro de téléphone</label>
                    <div class="relative">
                        <input id="phone" :value="form.phone" class="input pr-10" type="tel" inputmode="tel" autocomplete="tel" placeholder="06 12 34 56 78" required @input="onPhoneInput" />
                        <span v-if="phoneValid" class="absolute inset-y-0 right-3 flex items-center text-emerald-600"><Icon name="check" /></span>
                    </div>
                    <p v-if="errors.phone" class="field-error">{{ errors.phone }}</p>
                </div>
            </div>
        </div>

        <p v-if="globalError" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ globalError }}</p>

        <div class="flex flex-col-reverse items-stretch gap-3 sm:flex-row sm:items-center sm:justify-between">
            <p v-if="selectedDay && selectedTime" class="text-sm text-gray-600">
                Appel prévu le <strong>{{ formatDate(selectedDay) }}</strong> à <strong>{{ selectedTime }}</strong>
            </p>
            <span v-else />
            <button type="submit" class="btn-primary py-3 text-base" :disabled="sending">
                <Icon name="phone" /> {{ sending ? 'Envoi…' : 'Réserver mon appel' }}
            </button>
        </div>
    </form>
</template>

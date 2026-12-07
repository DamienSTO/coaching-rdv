<script setup>
import BookingForm from '@/components/BookingForm.vue';
import Icon from '@/components/Icon.vue';

const steps = [
    { icon: 'phone', title: 'Réservez un appel', text: 'Choisissez un créneau, laissez votre numéro : c\'est gratuit et sans engagement.' },
    { icon: 'key', title: 'Recevez votre code', text: 'Après notre échange, je vous envoie un code personnel pour accéder à votre espace.' },
    { icon: 'calendar', title: 'Suivez votre planning', text: 'Réglez en ligne (carte, Apple Pay, Google Pay) et retrouvez toutes vos séances.' },
];
</script>

<template>
    <section class="relative overflow-hidden bg-gradient-to-b from-emerald-50 to-gray-50">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-2">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-sm font-medium text-emerald-700 shadow-sm ring-1 ring-emerald-100">
                    <Icon name="sparkles" size="h-4 w-4" /> Premier appel offert
                </span>
                <h1 class="mt-5 text-4xl font-bold tracking-tight text-gray-900 sm:text-5xl">
                    Atteignez vos objectifs avec un <span class="text-emerald-600">coaching sur mesure</span>
                </h1>
                <p class="mt-5 text-lg text-gray-600">
                    Un accompagnement personnalisé, un planning clair et un coach disponible. Commencez par un simple appel téléphonique.
                </p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="#rdv" class="btn-primary px-6 py-3 text-base">Réserver mon appel gratuit</a>
                    <RouterLink to="/connexion" class="btn-secondary px-6 py-3 text-base">J'ai déjà un code</RouterLink>
                </div>
            </div>
            <div class="hidden lg:block">
                <div class="relative mx-auto max-w-sm rotate-2 rounded-3xl bg-white p-6 shadow-xl ring-1 ring-gray-100">
                    <p class="text-sm font-medium text-gray-500">Votre planning</p>
                    <div v-for="(s, i) in ['Lundi 18:00 · Séance cardio', 'Jeudi 18:00 · Renforcement', 'Samedi 10:00 · Bilan']" :key="i"
                        class="mt-3 flex items-center gap-3 rounded-2xl bg-gray-50 p-3">
                        <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><Icon name="calendar" /></span>
                        <span class="text-sm font-medium">{{ s }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        <h2 class="text-center text-2xl font-bold sm:text-3xl">Comment ça marche ?</h2>
        <div class="mt-10 grid gap-5 md:grid-cols-3">
            <div v-for="(s, i) in steps" :key="s.title" class="card">
                <div class="flex items-center gap-3">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-emerald-100 text-emerald-700"><Icon :name="s.icon" /></span>
                    <span class="text-sm font-semibold text-emerald-700">Étape {{ i + 1 }}</span>
                </div>
                <h3 class="mt-4 font-semibold">{{ s.title }}</h3>
                <p class="mt-1 text-sm text-gray-600">{{ s.text }}</p>
            </div>
        </div>
    </section>

    <section id="rdv" class="scroll-mt-20 bg-white py-14">
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            <h2 class="text-center text-2xl font-bold sm:text-3xl">Réservez votre appel découverte</h2>
            <p class="mt-2 text-center text-gray-600">Du lundi au vendredi, de 9h à 18h. Les jours fériés sont automatiquement exclus.</p>
            <div class="mt-8"><BookingForm /></div>
        </div>
    </section>
</template>

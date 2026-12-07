<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import PublicLayout from './layouts/PublicLayout.vue';
import ClientLayout from './layouts/ClientLayout.vue';
import AdminLayout from './layouts/AdminLayout.vue';

const route = useRoute();
const layouts = { public: PublicLayout, client: ClientLayout, admin: AdminLayout };
const layout = computed(() => layouts[route.meta.layout] ?? PublicLayout);
</script>

<template>
    <component :is="layout">
        <RouterView />
    </component>
</template>

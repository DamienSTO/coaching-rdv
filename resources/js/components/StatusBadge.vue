<script setup>
import { computed } from 'vue';
import { CLIENT_STATUSES } from '@/lib/format';
import StatusDot from './StatusDot.vue';

const props = defineProps({ status: { type: String, required: true }, short: Boolean });
const info = computed(() => CLIENT_STATUSES[props.status] ?? CLIENT_STATUSES.to_call);
</script>

<template>
    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset" :class="info.badge">
        <StatusDot :status="status" size="h-2 w-2" />
        {{ short ? info.short : info.label }}
    </span>
</template>

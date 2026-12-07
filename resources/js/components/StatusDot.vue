<script setup>
import { computed } from 'vue';
import { CLIENT_STATUSES } from '@/lib/format';

const props = defineProps({ status: { type: String, required: true }, size: { type: String, default: 'h-3 w-3' } });
const info = computed(() => CLIENT_STATUSES[props.status] ?? CLIENT_STATUSES.to_call);
</script>

<template>
    <span class="relative inline-flex shrink-0" :class="size" :title="info.label">
        <span v-if="status === 'to_call'" class="absolute inline-flex h-full w-full animate-ping rounded-full opacity-60" :class="info.dot" />
        <span class="relative inline-flex rounded-full" :class="[size, info.dot]" />
    </span>
</template>

<script setup>
import { onMounted, onBeforeUnmount } from 'vue';

defineProps({ title: String });
const emit = defineEmits(['close']);
const onKey = (e) => e.key === 'Escape' && emit('close');
onMounted(() => document.addEventListener('keydown', onKey));
onBeforeUnmount(() => document.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-gray-900/50 p-0 sm:items-center sm:p-4" @click.self="emit('close')">
            <div class="max-h-[92vh] w-full overflow-y-auto rounded-t-3xl bg-white p-6 shadow-xl sm:max-w-lg sm:rounded-3xl" role="dialog" aria-modal="true">
                <div class="mb-4 flex items-start justify-between gap-4">
                    <h2 class="text-lg font-semibold">{{ title }}</h2>
                    <button class="-m-2 rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600" aria-label="Fermer" @click="emit('close')">✕</button>
                </div>
                <slot />
            </div>
        </div>
    </Teleport>
</template>

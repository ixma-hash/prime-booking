<script setup>
defineProps({
    title: { type: String, default: 'Sin resultados' },
    description: { type: String, default: '' },
});
</script>

<template>
    <div class="flex flex-col items-center justify-center gap-3 px-4 py-12 text-center">
        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-zinc-100 text-zinc-400">
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                <path stroke-linecap="round" d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2m-8 0h8m-9 0a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V9a2 2 0 00-2-2" />
            </svg>
        </div>
        <div>
            <p class="text-sm font-semibold text-ink">{{ title }}</p>
            <p v-if="description" class="mt-1 text-sm text-ash">{{ description }}</p>
        </div>
        <slot />
    </div>
</template>

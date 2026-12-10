<script setup>
defineProps({
    label: { type: String, required: true },
    value: { type: [String, Number], required: true },
    hint: { type: String, default: '' },
    icon: { type: String, default: '' },
});
</script>

<template>
    <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm">
        <div class="flex items-start justify-between">
            <p class="text-xs font-medium uppercase tracking-wide text-ash">{{ label }}</p>
            <span v-if="icon" class="text-zinc-300">{{ icon }}</span>
        </div>
        <p class="mt-2 text-2xl font-semibold tracking-tight text-ink">{{ value }}</p>
        <p v-if="hint" class="mt-1 text-xs text-ash">{{ hint }}</p>
    </div>
</template>

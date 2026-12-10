<script setup>
import { computed } from 'vue';
import { statusStyles, statusLabels } from '../utils/format';

const props = defineProps({
    status: { type: String, required: true },
    label: { type: String, default: null },
});

const classes = computed(() => statusStyles[props.status] ?? 'bg-zinc-100 text-zinc-600');
const text = computed(() => props.label ?? statusLabels[props.status] ?? props.status);
</script>

<template>
    <span
        :class="classes"
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset"
    >
        <span class="h-1.5 w-1.5 rounded-full bg-current opacity-70" />
        {{ text }}
    </span>
</template>

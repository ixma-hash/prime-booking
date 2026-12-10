<script setup>
import { computed } from 'vue';

const props = defineProps({
    name: { type: String, default: '' },
    color: { type: String, default: '#0a0a0a' },
    size: { type: String, default: 'md' },
});

const initials = computed(() => {
    const parts = props.name.trim().split(/\s+/).slice(0, 2);
    return parts.map((part) => part.charAt(0).toUpperCase()).join('') || '?';
});

const sizes = {
    sm: 'h-8 w-8 text-[11px]',
    md: 'h-10 w-10 text-xs',
    lg: 'h-14 w-14 text-base',
};

const style = computed(() => ({
    backgroundColor: props.color || '#0a0a0a',
}));
</script>

<template>
    <span
        :class="sizes[size] ?? sizes.md"
        :style="style"
        class="inline-flex shrink-0 items-center justify-center rounded-full font-semibold text-white"
    >
        {{ initials }}
    </span>
</template>

<script setup>
defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    padding: { type: Boolean, default: true },
});
</script>

<template>
    <section class="rounded-2xl border border-zinc-200/80 bg-white shadow-sm">
        <header
            v-if="title || $slots.header || $slots.actions"
            class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 px-5 py-4"
        >
            <div>
                <slot name="header">
                    <h2 class="text-sm font-semibold tracking-tight text-ink">{{ title }}</h2>
                    <p v-if="subtitle" class="mt-0.5 text-xs text-ash">{{ subtitle }}</p>
                </slot>
            </div>
            <div v-if="$slots.actions" class="flex items-center gap-2">
                <slot name="actions" />
            </div>
        </header>
        <div :class="padding ? 'p-5' : ''">
            <slot />
        </div>
    </section>
</template>

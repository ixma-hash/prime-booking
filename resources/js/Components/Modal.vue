<script setup>
import { watch } from 'vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: '' },
    maxWidth: { type: String, default: 'lg' },
});

const emit = defineEmits(['close']);

const widths = {
    sm: 'max-w-sm',
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-2xl',
    '2xl': 'max-w-4xl',
};

watch(
    () => props.show,
    (value) => {
        document.body.style.overflow = value ? 'hidden' : '';
    },
);
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-0 backdrop-blur-sm sm:items-center sm:p-6"
                @click.self="emit('close')"
            >
                <Transition
                    appear
                    enter-active-class="transition duration-200 ease-out"
                    enter-from-class="translate-y-6 opacity-0 sm:translate-y-0 sm:scale-95"
                    enter-to-class="translate-y-0 opacity-100 sm:scale-100"
                >
                    <div
                        :class="['w-full rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl', widths[maxWidth] ?? widths.lg]"
                    >
                        <header class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
                            <h3 class="text-sm font-semibold text-ink">{{ title }}</h3>
                            <button
                                type="button"
                                class="rounded-lg p-1.5 text-zinc-400 transition hover:bg-zinc-100 hover:text-ink"
                                @click="emit('close')"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                                </svg>
                            </button>
                        </header>
                        <div class="max-h-[70vh] overflow-y-auto px-5 py-5">
                            <slot />
                        </div>
                        <footer v-if="$slots.footer" class="flex justify-end gap-2 border-t border-zinc-100 px-5 py-4">
                            <slot name="footer" />
                        </footer>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>

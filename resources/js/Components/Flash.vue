<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const page = usePage();
const flash = computed(() => page.props.flash ?? {});
</script>

<template>
    <div class="pointer-events-none fixed inset-x-0 top-4 z-[60] flex flex-col items-center gap-2 px-4">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="-translate-y-3 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="-translate-y-3 opacity-0"
        >
            <div
                v-if="flash.success"
                class="pointer-events-auto flex items-center gap-2 rounded-xl bg-ink px-4 py-2.5 text-sm font-medium text-white shadow-lg"
            >
                <svg class="h-4 w-4 text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
                {{ flash.success }}
            </div>
        </Transition>
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="-translate-y-3 opacity-0"
            leave-active-class="transition duration-150 ease-in"
            leave-to-class="-translate-y-3 opacity-0"
        >
            <div
                v-if="flash.error"
                class="pointer-events-auto flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-sm font-medium text-white shadow-lg"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" d="M12 8v4m0 4h.01M10.3 3.7L2.4 17a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.7a2 2 0 00-3.4 0z" />
                </svg>
                {{ flash.error }}
            </div>
        </Transition>
    </div>
</template>

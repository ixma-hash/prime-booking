<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Flash from '../Components/Flash.vue';

const page = usePage();
const open = ref(false);
const user = computed(() => page.props.auth?.user);
const businessName = computed(() => page.props.business?.name || 'Prime Booking');
const year = new Date().getFullYear();

const homeFor = computed(() => {
    if (!user.value) return '/login';
    if (user.value.role === 'admin') return '/admin';
    if (user.value.role === 'barber') return '/barbero';
    return '/mi-cuenta';
});

const appointmentHref = computed(() => {
    if (!user.value) return '/registro';
    if (user.value.role === 'client') return '/reservar';
    return homeFor.value;
});

const appointmentLabel = computed(() => {
    if (!user.value) return 'Agenda tu cita';
    if (user.value.role === 'client') return 'Reservar cita';
    return 'Mi panel';
});
</script>

<template>
    <div class="flex min-h-screen flex-col bg-[#f7f7f8]">
        <Flash />

        <header class="sticky top-0 z-40 border-b border-zinc-200/70 bg-white/80 backdrop-blur">
            <div class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between px-4 sm:px-6">
                <Link href="/" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#211e19] text-sm font-bold text-[#d3b27a]">{{ businessName.slice(0, 1).toUpperCase() }}</span>
                    <span class="max-w-[13rem] truncate text-sm font-semibold tracking-[0.12em] text-ink">{{ businessName }}</span>
                </Link>

                <nav class="hidden items-center gap-1 md:flex">
                    <Link href="/" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-ink">Inicio</Link>
                    <Link href="/#servicios" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-ink">Servicios</Link>
                    <template v-if="user">
                        <Link :href="homeFor" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-ink">Mi panel</Link>
                        <Link href="/logout" method="post" as="button" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-ink">Salir</Link>
                    </template>
                    <template v-else>
                        <Link href="/login" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-ink">Iniciar sesión</Link>
                        <Link :href="appointmentHref" class="ml-2 rounded-xl bg-[#211e19] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#3b3429]">{{ appointmentLabel }}</Link>
                    </template>
                    <Link v-if="user?.role === 'client'" :href="appointmentHref" class="ml-2 rounded-xl bg-[#211e19] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#3b3429]">{{ appointmentLabel }}</Link>
                </nav>

                <button
                    type="button"
                    class="rounded-lg p-2 text-zinc-600 transition hover:bg-zinc-100 md:hidden"
                    @click="open = !open"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path v-if="!open" stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                        <path v-else stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                    </svg>
                </button>
            </div>

            <div v-if="open" class="border-t border-zinc-100 bg-white px-4 py-3 md:hidden">
                <div class="flex flex-col gap-1">
                    <Link href="/" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100" @click="open = false">Inicio</Link>
                    <Link href="/#servicios" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100" @click="open = false">Servicios</Link>
                    <template v-if="user">
                        <Link v-if="user.role === 'client'" :href="appointmentHref" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100" @click="open = false">Reservar cita</Link>
                        <Link :href="homeFor" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100" @click="open = false">Mi panel</Link>
                        <Link href="/logout" method="post" as="button" class="rounded-lg px-3 py-2 text-left text-sm font-medium text-zinc-600 hover:bg-zinc-100">Salir</Link>
                    </template>
                    <template v-else>
                        <Link href="/login" class="rounded-lg px-3 py-2 text-sm font-medium text-zinc-600 hover:bg-zinc-100" @click="open = false">Acceso clientes</Link>
                        <Link :href="appointmentHref" class="rounded-lg px-3 py-2 text-sm font-semibold text-[#80643a] hover:bg-zinc-100" @click="open = false">Agenda tu cita</Link>
                    </template>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-zinc-200/70 bg-white">
            <div class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-4 py-8 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#211e19] text-xs font-bold text-[#d3b27a]">{{ businessName.slice(0, 1).toUpperCase() }}</span>
                    <div>
                        <p class="text-sm font-semibold tracking-[0.08em] text-ink">{{ businessName }}</p>
                        <p class="text-xs text-ash">{{ page.props.business?.tagline || 'Barbería & Grooming' }}</p>
                    </div>
                </div>
                <p class="text-xs text-ash">© {{ year }} {{ businessName }}. Reserva tu estilo.</p>
            </div>
        </footer>
    </div>
</template>

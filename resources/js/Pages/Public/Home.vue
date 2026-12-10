<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import GuestLayout from '../../Layouts/GuestLayout.vue';
import Avatar from '../../Components/Avatar.vue';
import Icon from '../../Components/Icon.vue';
import { formatMoney } from '../../utils/format';

defineProps({
    services: { type: Array, default: () => [] },
    barbers: { type: Array, default: () => [] },
    business: { type: Object, default: () => ({}) },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? null);
const appointmentHref = computed(() => {
    if (!user.value) return '/registro';
    if (user.value.role === 'client') return '/reservar';
    return user.value.role === 'admin' ? '/admin' : '/barbero';
});
const appointmentLabel = computed(() => {
    if (!user.value) return 'Crear cuenta y agendar';
    if (user.value.role === 'client') return 'Agendar mi cita';
    return 'Ir a mi panel';
});

const gallery = [
    {
        image: 'https://images.unsplash.com/photo-1622286342621-4bd786c2447c?auto=format&fit=crop&w=900&q=85',
        alt: 'Corte fade con acabado limpio en barbería',
        label: 'Fade preciso',
        detail: 'Líneas limpias. Presencia total.',
    },
    {
        image: 'https://images.unsplash.com/photo-1622296089863-eb7fc530daa8?auto=format&fit=crop&w=900&q=85',
        alt: 'Barbero trabajando un corte clásico',
        label: 'Estilo clásico',
        detail: 'Tradición con un toque actual.',
    },
    {
        image: 'https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=900&q=85',
        alt: 'Detalle de un corte y arreglo de barba',
        label: 'Barba y detalle',
        detail: 'Cada detalle cuenta.',
    },
];

const steps = [
    { title: 'Elige tu servicio', text: 'Encuentra el corte o tratamiento que va contigo.' },
    { title: 'Elige tu barbero', text: 'Reserva con tu barbero favorito o descubre a tu próximo experto.' },
    { title: 'Escoge tu horario', text: 'Consulta disponibilidad real y elige el momento ideal.' },
    { title: 'Confirma y listo', text: 'Tu próximo gran corte ya está en la agenda.' },
];
</script>

<template>
    <GuestLayout>
        <Head :title="business.name || 'Barbería'" />
        <section class="relative isolate overflow-hidden bg-[#171511] text-white">
            <div class="absolute inset-0 -z-10">
                <img
                    src="https://images.unsplash.com/photo-1599351431202-1e0f0137899a?auto=format&fit=crop&w=2200&q=90"
                    :alt="`Interior y estilo de ${business.name || 'la barbería'}`"
                    fetchpriority="high"
                    class="hero-image h-full w-full object-cover object-center"
                />
                <div class="absolute inset-0 bg-gradient-to-r from-[#171511] via-[#171511]/90 to-[#171511]/35" />
                <div class="absolute inset-0 bg-gradient-to-t from-[#171511]/70 via-transparent to-black/20" />
            </div>

            <div class="relative mx-auto grid min-h-[620px] w-full max-w-7xl items-center gap-12 px-4 py-20 sm:px-6 lg:min-h-[690px] lg:grid-cols-[1.1fr_0.9fr] lg:px-10">
                <div class="animate-fade-up max-w-2xl">
                    <p class="inline-flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.28em] text-[#d3b27a]">
                        <span class="h-px w-8 bg-[#d3b27a]" />
                        {{ business.tagline || 'Barbería · Estilo · Actitud' }}
                    </p>
                    <h1 class="mt-6 max-w-2xl text-5xl font-semibold leading-[0.98] tracking-[-0.045em] sm:text-6xl lg:text-7xl">
                        {{ business.name || 'Prime Booking' }}<br />
                        <span class="font-serif font-normal italic text-[#d3b27a]">el estilo se nota.</span>
                    </h1>
                    <p class="mt-6 max-w-lg text-base leading-7 text-stone-300 sm:text-lg">
                        Un buen corte cambia cómo te ves. Un gran corte cambia cómo te sientes.
                        Encuentra el tuyo con manos expertas y atención a cada detalle.
                    </p>
                    <div class="mt-9 flex flex-wrap items-center gap-3">
                        <Link
                            :href="appointmentHref"
                            class="group inline-flex items-center gap-3 rounded-full bg-[#c4a16a] px-6 py-3.5 text-sm font-semibold text-[#171511] shadow-lg shadow-black/20 transition duration-300 hover:-translate-y-0.5 hover:bg-[#d6b77f] hover:shadow-[0_12px_40px_rgba(196,161,106,0.28)]"
                        >
                            {{ appointmentLabel }}
                            <Icon name="chevron" :size="16" class="transition-transform group-hover:translate-x-1" />
                        </Link>
                        <Link
                            v-if="!user"
                            href="/login"
                            class="inline-flex items-center gap-2 rounded-full border border-white/25 px-6 py-3.5 text-sm font-semibold text-white transition hover:border-[#d3b27a] hover:text-[#e4c995]"
                        >
                            Ya tengo cuenta
                        </Link>
                        <a
                            href="#cortes"
                            class="inline-flex items-center gap-2 px-2 py-3.5 text-sm font-medium text-stone-300 transition hover:text-white"
                        >
                            Explorar estilos
                            <Icon name="arrowLeft" :size="15" class="rotate-180" />
                        </a>
                    </div>
                </div>

                <div class="relative hidden min-h-[430px] animate-fade-up lg:block" style="animation-delay: 160ms">
                    <div class="absolute right-8 top-2 h-[390px] w-[310px] rotate-3 overflow-hidden rounded-[10rem_10rem_1.5rem_1.5rem] border border-white/15 shadow-2xl shadow-black/40">
                        <img
                            src="https://images.unsplash.com/photo-1622286342621-4bd786c2447c?auto=format&fit=crop&w=900&q=85"
                            alt="Corte de cabello con acabado profesional"
                            class="h-full w-full object-cover transition duration-700 hover:scale-105"
                        />
                    </div>
                    <div class="absolute bottom-1 left-0 w-56 -rotate-3 overflow-hidden rounded-2xl border-4 border-[#171511] shadow-2xl">
                        <img
                            src="https://images.unsplash.com/photo-1622296089863-eb7fc530daa8?auto=format&fit=crop&w=700&q=85"
                            alt="Barbero trabajando en un corte clásico"
                            class="h-52 w-full object-cover"
                        />
                    </div>
                    <div class="absolute bottom-5 right-0 rounded-2xl border border-white/15 bg-[#201d18]/90 px-5 py-4 shadow-xl backdrop-blur">
                        <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-[#d3b27a]">Tu momento</p>
                        <p class="mt-1 text-sm font-medium text-white">Un corte. Una nueva actitud.</p>
                    </div>
                    <span class="absolute right-0 top-0 h-20 w-20 rounded-full border border-[#d3b27a]/40" />
                    <span class="absolute right-5 top-5 h-2 w-2 rounded-full bg-[#d3b27a] shadow-[0_0_24px_8px_rgba(211,178,122,0.3)]" />
                </div>
            </div>
            <div class="absolute bottom-0 left-0 right-0 h-px bg-gradient-to-r from-transparent via-[#c4a16a]/60 to-transparent" />
        </section>

        <section class="bg-[#f4f0e9]">
            <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-5 text-center sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:text-left lg:px-10">
                <p class="text-xs font-medium uppercase tracking-[0.18em] text-[#6c6253]">El detalle hace la diferencia</p>
                <p class="font-serif text-lg italic text-[#3a342b]">“No es solo un corte. Es cómo entras al mundo.”</p>
                <a v-if="business.phone" :href="`tel:${business.phone}`" class="text-xs font-semibold text-[#6c6253] transition hover:text-black">{{ business.phone }}</a>
            </div>
        </section>

        <!-- Services -->
        <section id="servicios" class="border-t border-stone-200 bg-[#fbfaf7]">
            <div class="mx-auto w-full max-w-7xl px-4 py-20 sm:px-6 lg:px-10">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-[#9a7948]">El ritual empieza aquí</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#211e19] sm:text-4xl">Servicios hechos a tu medida</h2>
                    </div>
                    <Link :href="appointmentHref" class="text-sm font-semibold text-[#80643a] underline-offset-4 transition hover:text-black hover:underline">Agenda tu cita →</Link>
                </div>

                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="service in services"
                        :key="service.id"
                        class="service-card group flex flex-col justify-between rounded-2xl border border-stone-200 bg-white p-6 transition duration-300 hover:-translate-y-1 hover:border-[#c4a16a]/60 hover:shadow-[0_18px_48px_rgba(55,43,24,0.1)]"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="text-base font-semibold text-[#211e19]">{{ service.name }}</h3>
                                <span class="shrink-0 rounded-full bg-[#f4f0e9] px-2.5 py-1 text-xs font-medium text-[#716047]">{{ service.duration }} min</span>
                            </div>
                            <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ service.description }}</p>
                        </div>
                        <div class="mt-5 flex items-center justify-between">
                            <p class="text-lg font-semibold text-[#211e19]">{{ formatMoney(service.price) }}</p>
                            <Link
                                :href="user?.role === 'client' ? `/reservar?service=${service.id}` : appointmentHref"
                                class="inline-flex items-center gap-1 rounded-lg bg-[#f4f0e9] px-3 py-2 text-xs font-semibold text-[#342d21] transition group-hover:bg-[#211e19] group-hover:text-white"
                            >
                                Agendar
                                <Icon name="chevron" :size="14" />
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="cortes" class="overflow-hidden bg-[#211e19] text-white">
            <div class="mx-auto w-full max-w-7xl px-4 py-20 sm:px-6 lg:px-10">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-[#d3b27a]">Inspiración para tu próximo look</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight sm:text-4xl">Un estilo para cada personalidad</h2>
                    </div>
                    <p class="max-w-sm text-sm leading-6 text-stone-400">De un fade impecable a un clásico renovado: encuentra la idea, nosotros ponemos la técnica.</p>
                </div>
                <div class="mt-9 grid gap-4 md:grid-cols-3">
                    <article
                        v-for="(item, index) in gallery"
                        :key="item.label"
                        class="gallery-card group relative min-h-[360px] overflow-hidden rounded-2xl bg-[#302b23]"
                        :style="{ animationDelay: `${index * 100}ms` }"
                    >
                        <img :src="item.image" :alt="item.alt" loading="lazy" class="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-110" />
                        <div class="absolute inset-0 bg-gradient-to-t from-black/85 via-black/10 to-transparent transition group-hover:from-black/90" />
                        <div class="absolute inset-x-0 bottom-0 p-6">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-[#e2c58f]">{{ item.label }}</p>
                            <h3 class="mt-2 font-serif text-2xl italic text-white">{{ item.detail }}</h3>
                        </div>
                        <span class="absolute right-5 top-5 flex h-9 w-9 items-center justify-center rounded-full border border-white/30 bg-black/20 text-xs text-white backdrop-blur">0{{ index + 1 }}</span>
                    </article>
                </div>
            </div>
        </section>

        <!-- Barbers -->
        <section class="border-t border-stone-200 bg-[#f8f6f1]">
            <div class="mx-auto w-full max-w-7xl px-4 py-20 sm:px-6 lg:px-10">
                <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-[#9a7948]">Buenas manos. Gran resultado.</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#211e19] sm:text-4xl">Conoce a quienes hacen el corte</h2>

                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div
                        v-for="barber in barbers"
                        :key="barber.id"
                        class="group flex flex-col rounded-2xl border border-stone-200 bg-white p-6 transition duration-300 hover:-translate-y-1 hover:shadow-[0_18px_48px_rgba(55,43,24,0.1)]"
                    >
                        <div class="flex items-center gap-3">
                            <Avatar :name="barber.name" :color="barber.avatar_color || '#0a0a0a'" size="lg" />
                            <div>
                                <h3 class="text-base font-semibold text-[#211e19]">{{ barber.name }}</h3>
                                <p class="text-xs font-medium uppercase tracking-wide text-[#9a7948]">{{ barber.specialty }}</p>
                            </div>
                        </div>
                        <p class="mt-4 line-clamp-2 text-sm leading-relaxed text-stone-600">{{ barber.bio }}</p>
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            <span
                                v-for="service in barber.services"
                                :key="service"
                                class="rounded-full bg-[#f4f0e9] px-2 py-0.5 text-[11px] font-medium text-[#716047]"
                            >
                                {{ service }}
                            </span>
                        </div>
                        <Link
                            :href="user?.role === 'client' ? `/reservar?barber=${barber.id}` : appointmentHref"
                            class="mt-5 inline-flex items-center justify-center gap-1 rounded-xl border border-stone-300 px-3 py-2.5 text-xs font-semibold text-[#342d21] transition hover:border-[#211e19] hover:bg-[#211e19] hover:text-white"
                        >
                            Reservar con {{ barber.name.split(' ')[0] }}
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <!-- Steps -->
        <section class="border-t border-stone-200 bg-[#fbfaf7]">
            <div class="mx-auto w-full max-w-7xl px-4 py-20 sm:px-6 lg:px-10">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.22em] text-[#9a7948]">Sin llamadas. Sin complicaciones.</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-[#211e19] sm:text-4xl">Tu cita, en cuatro pasos</h2>
                    </div>
                </div>
                <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div v-for="(step, index) in steps" :key="step.title" class="rounded-2xl border border-stone-200 bg-white p-5 transition duration-300 hover:-translate-y-1 hover:border-[#c4a16a]/60 hover:shadow-lg">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#211e19] font-serif text-lg italic text-[#d3b27a]">{{ index + 1 }}</span>
                        <h3 class="mt-4 text-sm font-semibold text-[#211e19]">{{ step.title }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-stone-600">{{ step.text }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="agenda" class="relative overflow-hidden bg-[#171511] px-4 py-20 text-center text-white sm:px-6 sm:py-24">
            <div class="pointer-events-none absolute -left-24 top-0 h-72 w-72 rounded-full bg-[#c4a16a]/10 blur-3xl" />
            <div class="pointer-events-none absolute -right-20 bottom-0 h-80 w-80 rounded-full bg-[#c4a16a]/10 blur-3xl" />
            <div class="relative mx-auto max-w-3xl">
                <p class="text-[11px] font-semibold uppercase tracking-[0.24em] text-[#d3b27a]">Tu próximo look te espera</p>
                <h2 class="mt-4 font-serif text-4xl italic tracking-tight sm:text-5xl">Agenda tu cita</h2>
                <p class="mx-auto mt-4 max-w-xl text-sm leading-6 text-stone-300 sm:text-base">
                    Reserva tu espacio con {{ business.name || 'nuestro equipo' }}. Crea tu cuenta para empezar o inicia sesión si ya eres parte de la casa.
                </p>
                <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <Link
                        :href="appointmentHref"
                        class="group inline-flex min-w-52 items-center justify-center gap-2 rounded-full bg-[#c4a16a] px-6 py-3.5 text-sm font-semibold text-[#171511] transition duration-300 hover:-translate-y-0.5 hover:bg-[#d6b77f] hover:shadow-[0_12px_40px_rgba(196,161,106,0.28)]"
                    >
                        {{ appointmentLabel }}
                        <Icon name="chevron" :size="16" class="transition-transform group-hover:translate-x-1" />
                    </Link>
                    <Link
                        v-if="!user"
                        href="/login"
                        class="inline-flex min-w-52 items-center justify-center gap-2 rounded-full border border-white/25 px-6 py-3.5 text-sm font-semibold text-white transition hover:border-[#d3b27a] hover:text-[#e4c995]"
                    >
                        Ya tengo cuenta · Iniciar sesión
                    </Link>
                </div>
            </div>
        </section>
    </GuestLayout>
</template>

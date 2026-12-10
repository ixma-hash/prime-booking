<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import GuestLayout from '../../Layouts/GuestLayout.vue';
import Icon from '../../Components/Icon.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { formatLongDate, formatMoney, formatTime } from '../../utils/format';

const props = defineProps({
    appointment: { type: Object, required: true },
    business: { type: Object, default: () => ({}) },
});

const page = usePage();
const user = computed(() => page.props.auth?.user);
const accountLink = computed(() => {
    if (!user.value) return null;
    if (user.value.role === 'admin') return '/admin';
    if (user.value.role === 'barber') return '/barbero';
    return '/mi-cuenta';
});
</script>

<template>
    <GuestLayout>
        <div class="mx-auto w-full max-w-xl px-4 py-12 sm:px-6">
            <div class="rounded-3xl border border-zinc-200/80 bg-white p-6 text-center shadow-sm sm:p-10">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                    <Icon name="check" :size="28" />
                </span>
                <h1 class="mt-5 text-2xl font-semibold tracking-tight text-ink">¡Reserva confirmada!</h1>
                <p class="mt-2 text-sm text-ash">
                    Te esperamos, {{ appointment.client_name }}. Guarda tu código de reserva.
                </p>

                <div class="mt-6 rounded-2xl bg-zinc-50 p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-widest text-zinc-400">Código</p>
                    <p class="mt-1 text-2xl font-semibold tracking-[0.2em] text-ink">{{ appointment.code }}</p>
                    <div class="mt-2 flex justify-center">
                        <StatusBadge :status="appointment.status" :label="appointment.status_label" />
                    </div>
                </div>

                <dl class="mt-6 space-y-3 text-left">
                    <div class="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3">
                        <dt class="text-sm text-ash">Servicio</dt>
                        <dd class="text-right text-sm font-medium text-ink">
                            {{ appointment.service }}
                            <span class="block text-xs font-normal text-ash">{{ appointment.duration }} min</span>
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3">
                        <dt class="text-sm text-ash">Barbero</dt>
                        <dd class="text-right text-sm font-medium text-ink">{{ appointment.barber }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3 border-b border-zinc-100 pb-3">
                        <dt class="text-sm text-ash">Fecha</dt>
                        <dd class="text-right text-sm font-medium capitalize text-ink">
                            {{ formatLongDate(appointment.starts_at) }}
                            <span class="block text-xs font-normal text-ash">{{ formatTime(appointment.starts_at) }} hrs</span>
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-sm text-ash">Total</dt>
                        <dd class="text-right text-sm font-semibold text-ink">{{ formatMoney(appointment.price) }}</dd>
                    </div>
                </dl>

                <div class="mt-6 rounded-xl border border-zinc-200 bg-white p-3 text-xs text-ash">
                    {{ business.name }} · {{ business.address }}
                    <span class="mt-1 block">{{ business.phone }}</span>
                </div>

                <div class="mt-7 flex flex-col gap-2 sm:flex-row sm:justify-center">
                    <a
                        v-if="appointment.whatsapp_link"
                        :href="appointment.whatsapp_link"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#25D366] px-5 py-3 text-sm font-semibold text-white transition hover:bg-[#1eb955]"
                    >
                        <Icon name="whatsapp" :size="18" />
                        Confirmar por WhatsApp
                    </a>
                    <Link
                        :href="accountLink || '/reservar'"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-ink px-5 py-3 text-sm font-semibold text-white transition hover:bg-zinc-800"
                    >
                        {{ accountLink ? 'Ir a mi cuenta' : 'Reservar otra cita' }}
                    </Link>
                    <Link
                        href="/"
                        class="inline-flex items-center justify-center gap-2 rounded-xl border border-zinc-300 px-5 py-3 text-sm font-semibold text-ink transition hover:bg-zinc-50"
                    >
                        Volver al inicio
                    </Link>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>

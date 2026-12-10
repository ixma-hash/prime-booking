<script setup>
import { router } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import StatCard from '../../Components/StatCard.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import Icon from '../../Components/Icon.vue';
import Modal from '../../Components/Modal.vue';
import { formatDate, formatLongDate, formatMoney, formatTime } from '../../utils/format';

const props = defineProps({
    barber: { type: Object, default: () => ({}) },
    appointments: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    stats: { type: Object, default: () => ({}) },
    today: { type: String, default: '' },
});

const date = ref(props.filters.date);
const view = ref(props.filters.view);
const actionTarget = ref(null);
const selected = ref(null);
const now = ref(new Date());
let clock = null;
const HOUR_HEIGHT = 56;
const SNAP_MINUTES = 15;

function iso(dateObject) {
    const offset = dateObject.getTimezoneOffset();
    return new Date(dateObject.getTime() - offset * 60000).toISOString().slice(0, 10);
}

function parseDate(value) {
    return new Date(`${value}T12:00:00`);
}

function apply(overrides = {}) {
    router.get(
        '/barbero',
        {
            date: overrides.date ?? date.value,
            view: overrides.view ?? view.value,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function shift(direction) {
    const base = parseDate(date.value);
    base.setDate(base.getDate() + direction * (view.value === 'week' ? 7 : 1));
    date.value = iso(base);
    apply();
}

function setView(next) {
    view.value = next;
    apply({ view: next });
}

function setDate(value) {
    date.value = value;
    apply();
}

function goToToday() {
    date.value = props.today;
    apply();
}

function updateStatus(appointment, status, label) {
    if (!confirm(`¿Marcar la cita de ${appointment.client} como "${label}"?`)) return;
    router.patch(`/barbero/citas/${appointment.id}/estado`, { status }, {
        preserveScroll: true,
        onSuccess: () => (selected.value = null),
    });
}

onMounted(() => {
    clock = setInterval(() => (now.value = new Date()), 60000);
});

onUnmounted(() => {
    if (clock) clearInterval(clock);
});

const todayIso = computed(() => iso(new Date()));
const grouped = computed(() => {
    const groups = {};
    for (const appointment of props.appointments) {
        const key = appointment.starts_at.slice(0, 10);
        groups[key] = groups[key] ?? [];
        groups[key].push(appointment);
    }

    return groups;
});

const days = computed(() => {
    const start = parseDate(props.filters.range_start);
    const end = parseDate(props.filters.range_end);
    const result = [];

    for (const cursor = new Date(start); cursor <= end; cursor.setDate(cursor.getDate() + 1)) {
        const key = iso(cursor);
        result.push({
            date: key,
            day: cursor.getDate(),
            weekday: new Intl.DateTimeFormat('es-MX', { weekday: 'short' }).format(cursor).replace('.', ''),
            isToday: key === todayIso.value,
            items: grouped.value[key] ?? [],
        });
    }

    return result;
});

function minutesFromIso(value) {
    const [hour, minute] = value.slice(11, 16).split(':').map(Number);
    return hour * 60 + minute;
}

const startHour = computed(() => {
    const earliest = props.appointments.length
        ? Math.min(...props.appointments.map((appointment) => minutesFromIso(appointment.starts_at)))
        : 8 * 60;
    return Math.max(0, Math.min(8, Math.floor(earliest / 60))) ;
});
const endHour = computed(() => {
    const latest = props.appointments.length
        ? Math.max(...props.appointments.map((appointment) => minutesFromIso(appointment.ends_at)))
        : 20 * 60;
    return Math.min(24, Math.max(20, Math.ceil(latest / 60)));
});
const hourMarks = computed(() => Array.from(
    { length: endHour.value - startHour.value + 1 },
    (_, index) => startHour.value + index,
));
const gridHeight = computed(() => (endHour.value - startHour.value) * HOUR_HEIGHT);

function layoutDay(items) {
    const sorted = items.map((item) => ({
        ...item,
        _start: minutesFromIso(item.starts_at),
        _end: minutesFromIso(item.ends_at),
    })).sort((a, b) => a._start - b._start || a._end - b._end);
    const groups = [];
    let current = null;

    for (const item of sorted) {
        if (!current || item._start >= current.maxEnd) {
            current = { items: [], maxEnd: item._end };
            groups.push(current);
        }
        current.items.push(item);
        current.maxEnd = Math.max(current.maxEnd, item._end);
    }

    const laidOut = [];
    for (const group of groups) {
        const lanes = [];
        for (const item of group.items) {
            let lane = lanes.findIndex((end) => item._start >= end);
            if (lane === -1) {
                lane = lanes.length;
                lanes.push(item._end);
            } else {
                lanes[lane] = item._end;
            }
            item._lane = lane;
        }

        const columns = Math.max(1, lanes.length);
        for (const item of group.items) {
            item._left = (item._lane / columns) * 100;
            item._width = 100 / columns;
            laidOut.push(item);
        }
    }

    return laidOut;
}

const calendarDays = computed(() => days.value.map((day) => ({
    ...day,
    events: layoutDay(day.items),
})));

function eventTop(event) {
    const start = minutesFromIso(event.starts_at) - startHour.value * 60;
    return Math.max(0, (start / 60) * HOUR_HEIGHT);
}

function eventHeight(event) {
    const duration = minutesFromIso(event.ends_at) - minutesFromIso(event.starts_at);
    return Math.max(30, (duration / 60) * HOUR_HEIGHT - 2);
}

function eventDuration(event) {
    return minutesFromIso(event.ends_at) - minutesFromIso(event.starts_at);
}

const nowMinutes = computed(() => now.value.getHours() * 60 + now.value.getMinutes());
const showNow = computed(() => nowMinutes.value >= startHour.value * 60 && nowMinutes.value <= endHour.value * 60);
const nowTop = computed(() => ((nowMinutes.value - startHour.value * 60) / 60) * HOUR_HEIGHT);

const rangeLabel = computed(() => {
    if (view.value === 'week') {
        const start = formatDate(`${props.filters.range_start}T12:00:00`, { day: 'numeric', month: 'short' });
        const end = formatDate(`${props.filters.range_end}T12:00:00`, { day: 'numeric', month: 'short', year: 'numeric' });
        return `${start} – ${end}`;
    }
    return formatLongDate(`${props.filters.date}T12:00:00`);
});

const eventClasses = {
    pending: 'border-amber-400 bg-amber-100 text-amber-950 hover:bg-amber-200',
    confirmed: 'border-sky-500 bg-sky-100 text-sky-950 hover:bg-sky-200',
    completed: 'border-emerald-600 bg-emerald-100 text-emerald-950 hover:bg-emerald-200',
    cancelled: 'border-red-400 bg-red-100 text-red-900 hover:bg-red-200',
    no_show: 'border-zinc-400 bg-zinc-100 text-zinc-700 hover:bg-zinc-200',
};

function eventClass(status) {
    return eventClasses[status] ?? 'border-zinc-300 bg-zinc-100 text-zinc-800';
}

function openAppointment(appointment) {
    selected.value = appointment;
}

const whatsappLink = (phone) => {
    if (!phone) return null;
    const digits = phone.replace(/\D/g, '');
    return digits ? `https://wa.me/${digits}` : null;
};
</script>

<template>
    <AppLayout title="Mi agenda" :subtitle="`${barber.name} · ${barber.specialty}`">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard label="Citas hoy" :value="stats.today ?? 0" icon="calendar" />
            <StatCard label="Próximas" :value="stats.upcoming ?? 0" icon="clock" />
            <StatCard label="Completadas (mes)" :value="stats.completed_month ?? 0" icon="check" />
            <StatCard label="Ingresos (mes)" :value="formatMoney(stats.earnings_month ?? 0)" icon="money" />
        </div>

        <div class="mt-6">
            <AppCard>
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-2">
                        <button class="rounded-lg border border-zinc-200 p-2 text-zinc-600 transition hover:bg-zinc-50" @click="shift(view === 'week' ? -7 : -1)">
                            <Icon name="arrowLeft" :size="16" />
                        </button>
                        <div class="flex items-center gap-2">
                            <input
                                :value="date"
                                type="date"
                                class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none"
                                @change="setDate($event.target.value)"
                            />
                            <button
                                v-if="date !== today"
                                class="rounded-lg border border-zinc-200 px-3 py-2 text-xs font-semibold text-zinc-600 hover:bg-zinc-50"
                                @click="setDate(today)"
                            >
                                Hoy
                            </button>
                        </div>
                        <button class="rounded-lg border border-zinc-200 p-2 text-zinc-600 transition hover:bg-zinc-50" @click="shift(view === 'week' ? 7 : 1)">
                            <span class="block rotate-180"><Icon name="arrowLeft" :size="16" /></span>
                        </button>
                    </div>

                    <div class="flex items-center gap-3">
                        <span class="hidden text-xs font-medium capitalize text-ash sm:inline">{{ rangeLabel }}</span>
                        <div class="flex rounded-lg border border-zinc-200 p-0.5">
                            <button
                                class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                                :class="view === 'day' ? 'bg-ink text-white' : 'text-zinc-500 hover:text-ink'"
                                @click="setView('day')"
                            >
                                Día
                            </button>
                            <button
                                class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                                :class="view === 'week' ? 'bg-ink text-white' : 'text-zinc-500 hover:text-ink'"
                                @click="setView('week')"
                            >
                                Semana
                            </button>
                        </div>
                    </div>
                </div>
            </AppCard>
        </div>

        <div class="mt-6 space-y-6">
            <div v-if="grouped.length === 0">
                <AppCard>
                    <EmptyState title="Sin citas en este periodo" description="No tienes citas agendadas para las fechas seleccionadas." />
                </AppCard>
            </div>

            <div v-for="group in grouped" :key="group.date">
                <AppCard>
                    <template #header>
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-sm font-semibold capitalize text-ink">{{ formatLongDate(`${group.date}T12:00:00`) }}</h2>
                                <p class="mt-0.5 text-xs text-ash">{{ group.items.length }} citas · {{ formatMoney(group.total) }}</p>
                            </div>
                        </div>
                    </template>

                    <div class="space-y-3">
                        <div
                            v-for="appointment in group.items"
                            :key="appointment.id"
                            class="rounded-xl border border-zinc-200 p-4"
                        >
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex items-start gap-3">
                                    <div class="flex w-16 shrink-0 flex-col items-center rounded-xl bg-zinc-100 py-2">
                                        <span class="text-sm font-semibold text-ink">{{ formatTime(appointment.starts_at) }}</span>
                                        <span class="text-[10px] uppercase text-zinc-500">{{ appointment.duration }} min</span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <p class="text-sm font-semibold text-ink">{{ appointment.client }}</p>
                                            <StatusBadge :status="appointment.status" :label="appointment.status_label" />
                                        </div>
                                        <p class="mt-0.5 text-sm text-zinc-600">{{ appointment.service }} · {{ formatMoney(appointment.price) }}</p>
                                        <p class="mt-1 text-[11px] uppercase tracking-wide text-zinc-400">{{ appointment.code }}</p>
                                        <p v-if="appointment.notes" class="mt-1 text-xs text-ash">Nota: {{ appointment.notes }}</p>
                                        <div class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                                            <a v-if="appointment.client_phone" :href="`tel:${appointment.client_phone}`" class="text-zinc-500 hover:text-ink">{{ appointment.client_phone }}</a>
                                            <a
                                                v-if="whatsappLink(appointment.client_phone)"
                                                :href="whatsappLink(appointment.client_phone)"
                                                target="_blank"
                                                rel="noopener"
                                                class="inline-flex items-center gap-1 font-medium text-emerald-600 hover:text-emerald-700"
                                            >
                                                <Icon name="whatsapp" :size="13" />
                                                WhatsApp
                                            </a>
                                            <a v-if="appointment.client_email" :href="`mailto:${appointment.client_email}`" class="text-zinc-500 hover:text-ink">{{ appointment.client_email }}</a>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-wrap gap-2 sm:justify-end">
                                    <button
                                        v-if="appointment.status === 'pending'"
                                        class="rounded-lg bg-ink px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-zinc-800"
                                        @click="updateStatus(appointment, 'confirmed', 'Confirmada')"
                                    >
                                        Confirmar
                                    </button>
                                    <button
                                        v-if="appointment.status === 'confirmed'"
                                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-700"
                                        @click="updateStatus(appointment, 'completed', 'Completada')"
                                    >
                                        Completar
                                    </button>
                                    <button
                                        v-if="appointment.status === 'confirmed'"
                                        class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-600 transition hover:bg-zinc-50"
                                        @click="updateStatus(appointment, 'no_show', 'No asistió')"
                                    >
                                        No asistió
                                    </button>
                                    <button
                                        v-if="['pending', 'confirmed'].includes(appointment.status)"
                                        class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                        @click="updateStatus(appointment, 'cancelled', 'Cancelada')"
                                    >
                                        Cancelar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </AppCard>
            </div>
        </div>
    </AppLayout>
</template>

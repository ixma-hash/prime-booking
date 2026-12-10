<script setup>
import { router, useForm } from '@inertiajs/vue3';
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
const selectedId = ref(null);
const selected = computed(() => props.appointments.find((item) => item.id === selectedId.value) ?? null);
const incomeForm = useForm({ income_amount: '' });
const now = ref(new Date());
let clock = null;
const HOUR_HEIGHT = 56;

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
    if (!value) return;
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
    });
}

function recordIncome() {
    if (!selected.value) return;
    incomeForm.patch(`/barbero/citas/${selected.value.id}/ingreso`, {
        preserveScroll: true,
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
    return Math.max(0, Math.min(8, Math.floor(earliest / 60)));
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
    selectedId.value = appointment.id;
    incomeForm.clearErrors();
    incomeForm.income_amount = appointment.income_amount ?? appointment.price ?? '';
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
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            aria-label="Periodo anterior"
                            class="rounded-lg border border-zinc-200 p-2 text-zinc-600 transition hover:bg-zinc-50"
                            @click="shift(-1)"
                        >
                            <Icon name="arrowLeft" :size="16" />
                        </button>
                        <button
                            type="button"
                            class="rounded-lg border border-zinc-200 px-3 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50"
                            @click="goToToday"
                        >Hoy</button>
                        <input
                            :value="date"
                            aria-label="Seleccionar fecha"
                            type="date"
                            class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none"
                            @change="setDate($event.target.value)"
                        />
                        <button
                            type="button"
                            aria-label="Periodo siguiente"
                            class="rounded-lg border border-zinc-200 p-2 text-zinc-600 transition hover:bg-zinc-50"
                            @click="shift(1)"
                        >
                            <span class="block rotate-180"><Icon name="arrowLeft" :size="16" /></span>
                        </button>
                        <span class="ml-1 text-sm font-semibold capitalize text-ink">{{ rangeLabel }}</span>
                    </div>

                    <div class="flex rounded-lg border border-zinc-200 p-0.5">
                        <button
                            v-for="option in [{ value: 'day', label: 'Día' }, { value: 'week', label: 'Semana' }]"
                            :key="option.value"
                            type="button"
                            class="rounded-md px-3 py-1.5 text-xs font-semibold transition"
                            :class="view === option.value ? 'bg-ink text-white' : 'text-zinc-500 hover:text-ink'"
                            @click="setView(option.value)"
                        >{{ option.label }}</button>
                    </div>
                </div>
            </AppCard>
        </div>

        <div v-if="appointments.length === 0" class="mt-4 rounded-xl border border-sky-100 bg-sky-50 px-4 py-3 text-xs text-sky-800">
            No tienes citas en este periodo. Navega por el calendario para revisar otras fechas.
        </div>

        <div class="mt-4 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <div :class="view === 'week' ? 'min-w-[900px]' : 'min-w-[560px]'">
                    <div
                        class="grid border-b border-zinc-200 bg-white"
                        :style="{ gridTemplateColumns: `56px repeat(${calendarDays.length}, minmax(0, 1fr))` }"
                    >
                        <div class="border-r border-zinc-100" />
                        <div
                            v-for="day in calendarDays"
                            :key="`header-${day.date}`"
                            class="border-r border-zinc-100 px-2 py-2.5 text-center last:border-r-0"
                            :class="day.isToday ? 'bg-sky-50/60' : ''"
                        >
                            <span class="block text-[10px] font-semibold uppercase tracking-wide text-zinc-500">{{ day.weekday }}</span>
                            <span
                                class="mx-auto mt-1 flex h-8 w-8 items-center justify-center rounded-full text-sm font-medium"
                                :class="day.isToday ? 'bg-sky-600 font-semibold text-white' : 'text-zinc-800'"
                            >{{ day.day }}</span>
                        </div>
                    </div>

                    <div class="flex">
                        <div class="relative w-14 shrink-0 border-r border-zinc-100 bg-white" :style="{ height: `${gridHeight}px` }">
                            <div
                                v-for="hour in hourMarks"
                                :key="`time-${hour}`"
                                class="absolute right-2 -translate-y-1/2 text-[10px] tabular-nums text-zinc-500"
                                :style="{ top: `${(hour - startHour) * HOUR_HEIGHT}px` }"
                            >{{ String(hour).padStart(2, '0') }}:00</div>
                        </div>

                        <div
                            class="grid flex-1"
                            :style="{ gridTemplateColumns: `repeat(${calendarDays.length}, minmax(0, 1fr))`, height: `${gridHeight}px` }"
                        >
                            <div
                                v-for="day in calendarDays"
                                :key="day.date"
                                class="relative border-r border-zinc-100 last:border-r-0"
                                :class="day.isToday ? 'bg-sky-50/30' : 'bg-white'"
                            >
                                <div
                                    v-for="hour in hourMarks"
                                    :key="`line-${day.date}-${hour}`"
                                    class="pointer-events-none absolute inset-x-0 border-t border-zinc-100"
                                    :style="{ top: `${(hour - startHour) * HOUR_HEIGHT}px` }"
                                />

                                <div
                                    v-if="day.isToday && showNow"
                                    class="pointer-events-none absolute inset-x-0 z-20 border-t-2 border-red-500"
                                    :style="{ top: `${nowTop}px` }"
                                >
                                    <span class="absolute -left-1 -top-[5px] h-2 w-2 rounded-full bg-red-500" />
                                </div>

                                <button
                                    v-for="event in day.events"
                                    :key="event.id"
                                    type="button"
                                    class="absolute z-10 overflow-hidden rounded-md border-l-4 px-2 py-1.5 text-left text-[10px] leading-tight shadow-sm transition hover:z-30 hover:shadow-md focus:z-30 focus:outline-none focus:ring-2 focus:ring-sky-500"
                                    :class="eventClass(event.status)"
                                    :style="{
                                        top: `${eventTop(event)}px`,
                                        height: `${eventHeight(event)}px`,
                                        left: `calc(${event._left}% + 2px)`,
                                        width: `calc(${event._width}% - 4px)`,
                                    }"
                                    :aria-label="`${formatTime(event.starts_at)} ${event.client} - ${event.service}`"
                                    @click="openAppointment(event)"
                                >
                                    <span class="block truncate font-semibold">{{ formatTime(event.starts_at) }} – {{ formatTime(event.ends_at) }}</span>
                                    <span v-if="eventHeight(event) >= 38" class="mt-0.5 block truncate text-[11px] font-semibold">{{ event.client }}</span>
                                    <span v-if="eventHeight(event) >= 56" class="mt-0.5 block truncate opacity-80">{{ event.service }}</span>
                                    <span v-if="eventHeight(event) >= 74" class="mt-1 inline-block max-w-full truncate rounded bg-white/70 px-1.5 py-0.5 text-[9px] font-medium">{{ event.status === 'completed' && !event.has_income ? 'Ingreso pendiente' : event.status_label }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-zinc-100 px-4 py-3 text-[11px] text-zinc-600">
                <span v-for="status in [
                    { label: 'Pendiente', color: 'bg-amber-400' },
                    { label: 'Confirmada', color: 'bg-sky-500' },
                    { label: 'Completada', color: 'bg-emerald-600' },
                    { label: 'Cancelada', color: 'bg-red-400' },
                ]" :key="status.label" class="inline-flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full" :class="status.color" />
                    {{ status.label }}
                </span>
                <span class="ml-auto hidden text-zinc-400 sm:inline">Selecciona una cita para ver detalles y acciones</span>
            </div>
        </div>

        <Modal :show="!!selected" title="Detalle de la cita" max-width="md" @close="selectedId = null">
            <div v-if="selected" class="space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-base font-semibold text-ink">{{ selected.client }}</p>
                        <p class="mt-0.5 text-xs text-zinc-500">{{ selected.code }} · {{ selected.service }}</p>
                    </div>
                    <StatusBadge :status="selected.status" :label="selected.status_label" />
                </div>

                <dl class="space-y-2 rounded-xl bg-zinc-50 p-3 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-zinc-500">Fecha</dt>
                        <dd class="text-right font-medium capitalize text-ink">{{ formatLongDate(selected.starts_at) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-zinc-500">Horario</dt>
                        <dd class="font-medium text-ink">{{ formatTime(selected.starts_at) }} – {{ formatTime(selected.ends_at) }} ({{ eventDuration(selected) }} min)</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-zinc-500">Precio</dt>
                        <dd class="font-medium text-ink">{{ formatMoney(selected.price) }}</dd>
                    </div>
                    <p v-if="selected.notes" class="border-t border-zinc-200 pt-2 text-xs text-zinc-600">Nota: {{ selected.notes }}</p>
                </dl>

                <div v-if="selected.status === 'completed'" class="rounded-xl border border-emerald-100 bg-emerald-50/60 p-3">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Ingreso del servicio</p>
                        <span v-if="selected.has_income" class="rounded-full bg-emerald-600 px-2 py-0.5 text-[10px] font-semibold text-white">Registrado</span>
                        <span v-else class="rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-semibold text-amber-950">Pendiente</span>
                    </div>
                    <div class="mt-2 flex items-center gap-2">
                        <div class="relative flex-1">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm text-zinc-400">$</span>
                            <input v-model="incomeForm.income_amount" type="number" min="0" step="0.01" class="w-full rounded-lg border border-zinc-300 py-2 pl-7 pr-3 text-sm focus:border-ink focus:outline-none" />
                        </div>
                        <button class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-60" :disabled="incomeForm.processing" @click="recordIncome">
                            {{ selected.has_income ? 'Actualizar' : 'Registrar' }}
                        </button>
                    </div>
                    <p v-if="incomeForm.errors.income_amount" class="mt-1 text-xs text-red-600">{{ incomeForm.errors.income_amount }}</p>
                    <p v-else-if="selected.has_income && selected.income_recorded_at" class="mt-1 text-[11px] text-emerald-700">Registrado {{ formatDate(selected.income_recorded_at) }} · cuenta en ingresos.</p>
                    <p v-else class="mt-1 text-[11px] text-emerald-700/80">Se contabiliza en ingresos solo al registrarlo.</p>
                </div>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs">
                    <a v-if="selected.client_phone" :href="`tel:${selected.client_phone}`" class="text-zinc-600 hover:text-ink">{{ selected.client_phone }}</a>
                    <a
                        v-if="whatsappLink(selected.client_phone)"
                        :href="whatsappLink(selected.client_phone)"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 font-medium text-emerald-600 hover:text-emerald-700"
                    >
                        <Icon name="whatsapp" :size="13" />
                        WhatsApp
                    </a>
                    <a v-if="selected.client_email" :href="`mailto:${selected.client_email}`" class="text-zinc-600 hover:text-ink">{{ selected.client_email }}</a>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button
                        v-if="selected.status === 'pending'"
                        type="button"
                        class="rounded-lg bg-ink px-3 py-1.5 text-xs font-semibold text-white hover:bg-zinc-800"
                        @click="updateStatus(selected, 'confirmed', 'Confirmada')"
                    >Confirmar</button>
                    <button
                        v-if="selected.status === 'confirmed'"
                        type="button"
                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
                        @click="updateStatus(selected, 'completed', 'Completada')"
                    >Completar</button>
                    <button
                        v-if="selected.status === 'confirmed'"
                        type="button"
                        class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-600 hover:bg-zinc-50"
                        @click="updateStatus(selected, 'no_show', 'No asistió')"
                    >No asistió</button>
                    <button
                        v-if="['pending', 'confirmed'].includes(selected.status)"
                        type="button"
                        class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50"
                        @click="updateStatus(selected, 'cancelled', 'Cancelada')"
                    >Cancelar</button>
                </div>
            </div>
        </Modal>
    </AppLayout>
</template>

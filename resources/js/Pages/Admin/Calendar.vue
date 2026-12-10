<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import Modal from '../../Components/Modal.vue';
import AppButton from '../../Components/AppButton.vue';
import Icon from '../../Components/Icon.vue';
import { formatDate, formatMoney } from '../../utils/format';

const props = defineProps({
    appointments: { type: Array, default: () => [] },
    barbers: { type: Array, default: () => [] },
    services: { type: Array, default: () => [] },
    clients: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
});

const START_HOUR = 8;
const END_HOUR = 20;
const HOUR_HEIGHT = 60;
const SNAP_MINUTES = 15;

const hourMarks = Array.from({ length: END_HOUR - START_HOUR + 1 }, (_, i) => START_HOUR + i);
const gridHeight = (END_HOUR - START_HOUR) * HOUR_HEIGHT;

const view = ref(props.filters.view ?? 'day');
const date = ref(props.filters.date ?? new Date().toISOString().slice(0, 10));
const barberId = ref(props.filters.barber_id ?? '');
const selectedId = ref(null);
const selected = computed(() => props.appointments.find((item) => item.id === selectedId.value) ?? null);
const incomeForm = useForm({ income_amount: '' });
const reschedule = ref({ date: '', time: '' });
const createOpen = ref(false);
const now = ref(new Date());
let clock = null;

const weekdays = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];
const barberPalette = [
    { column: 'bg-sky-50/40', event: 'border-sky-500 bg-sky-500 text-white hover:bg-sky-600', badge: 'text-sky-800' },
    { column: 'bg-emerald-50/40', event: 'border-emerald-600 bg-emerald-600 text-white hover:bg-emerald-700', badge: 'text-emerald-800' },
    { column: 'bg-violet-50/40', event: 'border-violet-500 bg-violet-500 text-white hover:bg-violet-600', badge: 'text-violet-800' },
    { column: 'bg-amber-50/50', event: 'border-amber-400 bg-amber-300 text-amber-950 hover:bg-amber-400', badge: 'text-amber-900' },
    { column: 'bg-rose-50/40', event: 'border-rose-500 bg-rose-500 text-white hover:bg-rose-600', badge: 'text-rose-800' },
    { column: 'bg-cyan-50/40', event: 'border-cyan-600 bg-cyan-600 text-white hover:bg-cyan-700', badge: 'text-cyan-800' },
];

const createForm = useForm({
    client_id: '',
    guest_name: '',
    guest_email: '',
    guest_phone: '',
    service_id: '',
    barber_id: '',
    date: '',
    time: '',
    notes: '',
});

const availableBarbers = computed(() => {
    if (!createForm.service_id) return props.barbers;
    return props.barbers.filter((b) => (b.service_ids ?? []).includes(createForm.service_id));
});

const activeBarbers = computed(() =>
    props.barbers.filter((barber) => !barberId.value || String(barber.id) === String(barberId.value)),
);

watch(
    () => createForm.service_id,
    () => {
        if (createForm.barber_id && !availableBarbers.value.some((b) => String(b.id) === String(createForm.barber_id))) {
            createForm.barber_id = '';
        }
    },
);

onMounted(() => {
    clock = setInterval(() => (now.value = new Date()), 60000);
});

onUnmounted(() => {
    if (clock) clearInterval(clock);
});

function parseIso(value) {
    return new Date(`${value}T12:00:00`);
}

function iso(dateObj) {
    const offset = dateObj.getTimezoneOffset();
    return new Date(dateObj.getTime() - offset * 60000).toISOString().slice(0, 10);
}

function timeOf(value) {
    return value.slice(11, 16);
}

function minutesFromIso(value) {
    const [h, m] = value.slice(11, 16).split(':').map(Number);
    return h * 60 + m;
}

function minutesToTime(minutes) {
    const h = String(Math.floor(minutes / 60)).padStart(2, '0');
    const m = String(minutes % 60).padStart(2, '0');
    return `${h}:${m}`;
}

function apply(overrides = {}) {
    router.get(
        '/admin/calendario',
        {
            view: overrides.view ?? view.value,
            date: overrides.date ?? date.value,
            barber_id: overrides.barber_id ?? (barberId.value || undefined),
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function setView(next) {
    view.value = next;
    apply({ view: next });
}

function shift(direction) {
    const base = parseIso(date.value);
    if (view.value === 'day') base.setDate(base.getDate() + direction);
    else if (view.value === 'week') base.setDate(base.getDate() + direction * 7);
    else base.setMonth(base.getMonth() + direction);
    date.value = iso(base);
    apply();
}

function goToDay(day) {
    date.value = day;
    view.value = 'day';
    apply({ view: 'day', date: day });
}

const todayIso = computed(() => iso(new Date()));

const grouped = computed(() => {
    const map = {};
    for (const appointment of props.appointments) {
        const key = appointment.starts_at.slice(0, 10);
        map[key] = map[key] ?? [];
        map[key].push(appointment);
    }
    return map;
});

const days = computed(() => {
    const start = parseIso(props.filters.range_start);
    const end = parseIso(props.filters.range_end);
    const list = [];
    const cursor = new Date(start);
    while (cursor <= end) {
        const key = iso(cursor);
        list.push({
            date: key,
            day: cursor.getDate(),
            weekday: cursor.getDay(),
            items: grouped.value[key] ?? [],
            isToday: key === todayIso.value,
            isCurrentMonth:
                view.value !== 'month' ||
                parseIso(key).getMonth() === parseIso(date.value).getMonth(),
        });
        cursor.setDate(cursor.getDate() + 1);
    }
    return list;
});

const weeks = computed(() => {
    const chunks = [];
    for (let i = 0; i < days.value.length; i += 7) {
        chunks.push(days.value.slice(i, i + 7));
    }
    return chunks;
});

function layoutDay(items) {
    const sorted = items
        .map((item) => ({
            ...item,
            _start: minutesFromIso(item.starts_at),
            _end: minutesFromIso(item.ends_at),
        }))
        .sort((a, b) => a._start - b._start || a._end - b._end);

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

const gridDays = computed(() => {
    if (view.value === 'day') {
        const day = days.value[0];
        if (!day) return [];

        return activeBarbers.value.map((barber) => {
            const barberIndex = props.barbers.findIndex((item) => item.id === barber.id);
            const items = day.items.filter((item) => String(item.barber_id) === String(barber.id));

            return {
                ...day,
                columnKey: `${day.date}-${barber.id}`,
                barber,
                barberIndex,
                items,
                events: layoutDay(items),
            };
        });
    }

    return days.value.map((day) => ({
        ...day,
        columnKey: day.date,
        events: layoutDay(day.items),
    }));
});

function eventTop(event) {
    const start = minutesFromIso(event.starts_at) - START_HOUR * 60;
    return Math.max(0, (start / 60) * HOUR_HEIGHT);
}

function eventHeight(event) {
    const duration = minutesFromIso(event.ends_at) - minutesFromIso(event.starts_at);
    return Math.max(22, (duration / 60) * HOUR_HEIGHT - 2);
}

const nowMinutes = computed(() => now.value.getHours() * 60 + now.value.getMinutes());
const showNow = computed(() => nowMinutes.value >= START_HOUR * 60 && nowMinutes.value <= END_HOUR * 60);
const nowTop = computed(() => ((nowMinutes.value - START_HOUR * 60) / 60) * HOUR_HEIGHT);

const eventClasses = {
    pending: 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100',
    confirmed: 'border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100',
    completed: 'border-zinc-500 bg-zinc-800 text-white hover:bg-zinc-700',
    cancelled: 'border-red-300 bg-red-50 text-red-700 hover:bg-red-100',
    no_show: 'border-zinc-300 bg-zinc-100 text-zinc-500 hover:bg-zinc-200',
};

function eventClass(status) {
    return eventClasses[status] ?? 'border-zinc-300 bg-zinc-50 text-zinc-700 hover:bg-zinc-100';
}

function barberColumnClass(day) {
    return barberPalette[day.barberIndex % barberPalette.length].column;
}

function barberEventClass(day) {
    return barberPalette[day.barberIndex % barberPalette.length].event;
}

function barberBadgeClass(day) {
    return barberPalette[day.barberIndex % barberPalette.length].badge;
}

function barberInitials(name) {
    return name.split(/\s+/).slice(0, 2).map((part) => part.charAt(0)).join('').toUpperCase();
}

function eventDuration(event) {
    return minutesFromIso(event.ends_at) - minutesFromIso(event.starts_at);
}

const legend = [
    { label: 'Pendiente', dot: 'bg-amber-400' },
    { label: 'Confirmada', dot: 'bg-emerald-400' },
    { label: 'Completada', dot: 'bg-zinc-800' },
    { label: 'Cancelada', dot: 'bg-red-400' },
];

const statusChip = {
    pending: 'bg-amber-100 text-amber-800',
    confirmed: 'bg-emerald-100 text-emerald-800',
    completed: 'bg-zinc-800 text-white',
    cancelled: 'bg-red-100 text-red-700',
    no_show: 'bg-zinc-200 text-zinc-600',
};

function openAppointment(appointment) {
    selectedId.value = appointment.id;
    incomeForm.clearErrors();
    incomeForm.income_amount = appointment.income_amount ?? appointment.price ?? '';
    reschedule.value = {
        date: appointment.starts_at.slice(0, 10),
        time: timeOf(appointment.starts_at),
    };
}

function closeSelected() {
    selectedId.value = null;
}

function updateStatus(appointment, status) {
    if (!confirm(`¿Marcar cita como "${status}"?`)) return;
    router.patch(`/admin/citas/${appointment.id}/estado`, { status }, {
        preserveScroll: true,
    });
}

function recordIncome() {
    if (!selected.value) return;
    incomeForm.patch(`/admin/citas/${selected.value.id}/ingreso`, {
        preserveScroll: true,
    });
}

function submitReschedule() {
    if (!selected.value) return;
    router.patch(`/admin/citas/${selected.value.id}/reagendar`, reschedule.value, {
        preserveScroll: true,
        onSuccess: () => (selectedId.value = null),
    });
}

function onColumnClick(event, day) {
    const rect = event.currentTarget.getBoundingClientRect();
    const y = event.clientY - rect.top;
    const raw = START_HOUR * 60 + (y / HOUR_HEIGHT) * 60;
    const snapped = Math.round(raw / SNAP_MINUTES) * SNAP_MINUTES;
    const clamped = Math.min(Math.max(snapped, START_HOUR * 60), END_HOUR * 60 - SNAP_MINUTES);

    openCreate(day.date, minutesToTime(clamped), day.barber?.id);
}

function openCreate(day, time, selectedBarberId = '') {
    createForm.reset();
    createForm.clearErrors();
    createForm.date = day;
    createForm.time = time;
    createForm.barber_id = selectedBarberId || barberId.value || '';
    createOpen.value = true;
}

function submitCreate() {
    createForm.post('/admin/citas', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}

const rangeLabel = computed(() => {
    if (view.value === 'day') {
        return formatDate(`${date.value}T12:00:00`, { weekday: 'long', day: 'numeric', month: 'long' });
    }
    return `${formatDate(props.filters.range_start)} – ${formatDate(props.filters.range_end)}`;
});
</script>

<template>
    <AppLayout title="Agenda de citas" subtitle="Gestiona las reservas por barbero">
        <div>
            <AppCard>
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <button class="rounded-lg border border-zinc-200 p-2 text-zinc-600 hover:bg-zinc-50" @click="shift(-1)">
                            <Icon name="arrowLeft" :size="16" />
                        </button>
                        <input v-model="date" type="date" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" @change="apply()" />
                        <button class="rounded-lg border border-zinc-200 p-2 text-zinc-600 hover:bg-zinc-50" @click="shift(1)">
                            <span class="block rotate-180"><Icon name="arrowLeft" :size="16" /></span>
                        </button>
                        <button class="rounded-lg border border-zinc-200 px-3 py-2 text-xs font-semibold text-zinc-600 hover:bg-zinc-50" @click="date = todayIso; apply()">Hoy</button>
                        <span class="ml-1 hidden text-xs capitalize text-ash md:inline">{{ rangeLabel }}</span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <select v-model="barberId" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" @change="apply()">
                            <option value="">Todos los barberos</option>
                            <option v-for="barber in barbers" :key="barber.id" :value="barber.id">{{ barber.name }}</option>
                        </select>
                        <div class="flex rounded-lg border border-zinc-200 p-0.5">
                            <button v-for="v in ['day', 'week', 'month']" :key="v" class="rounded-md px-3 py-1.5 text-xs font-semibold capitalize transition" :class="view === v ? 'bg-ink text-white' : 'text-zinc-500 hover:text-ink'" @click="setView(v)">
                                {{ v === 'day' ? 'Día' : v === 'week' ? 'Semana' : 'Mes' }}
                            </button>
                        </div>
                        <AppButton href="/admin/citas" variant="secondary" size="sm">Lista de citas</AppButton>
                    </div>
                </div>
            </AppCard>
        </div>

        <!-- Month view -->
        <div v-if="view === 'month'" class="mt-6 overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-sm">
            <div class="grid grid-cols-7 border-b border-zinc-100 bg-zinc-50">
                <div v-for="day in weekdays" :key="day" class="px-2 py-2 text-center text-[10px] font-semibold uppercase tracking-wide text-zinc-400">{{ day }}</div>
            </div>
            <div v-for="(week, index) in weeks" :key="index" class="grid grid-cols-7 border-b border-zinc-100 last:border-0">
                <div
                    v-for="day in week"
                    :key="day.date"
                    class="min-h-[96px] border-r border-zinc-100 p-1.5 last:border-r-0"
                    :class="day.isCurrentMonth ? 'bg-white' : 'bg-zinc-50/60'"
                >
                    <div class="flex justify-end">
                        <button
                            type="button"
                            class="flex h-6 w-6 items-center justify-center rounded-full text-xs transition hover:bg-zinc-100"
                            :class="day.isToday ? 'bg-ink font-semibold text-white' : day.isCurrentMonth ? 'text-zinc-600' : 'text-zinc-300'"
                            @click="goToDay(day.date)"
                        >{{ day.day }}</button>
                    </div>
                    <div class="mt-1 space-y-1">
                        <button
                            v-for="appointment in day.items.slice(0, 3)"
                            :key="appointment.id"
                            class="block w-full truncate rounded px-1.5 py-0.5 text-left text-[10px] font-medium"
                            :class="statusChip[appointment.status] ?? 'bg-zinc-100 text-zinc-600'"
                            @click="openAppointment(appointment)"
                        >
                            {{ timeOf(appointment.starts_at) }} {{ appointment.client }}
                        </button>
                        <p v-if="day.items.length > 3" class="px-1.5 text-[10px] text-zinc-400">+{{ day.items.length - 3 }} más</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Time grid (week / day) -->
        <div v-else class="mt-6 overflow-hidden rounded-2xl border border-zinc-200/80 bg-white shadow-sm">
            <div v-if="view === 'day' && gridDays.length === 0" class="px-6 py-16 text-center">
                <p class="text-sm font-semibold text-ink">No hay barberos activos</p>
                <p class="mt-1 text-xs text-ash">Activa un barbero para mostrar su agenda.</p>
            </div>
            <div v-else class="overflow-x-auto">
                <div :class="view === 'week' ? 'min-w-[900px]' : view === 'day' ? 'min-w-[780px]' : 'min-w-0'">
                    <!-- Day headers -->
                    <div
                        class="grid border-b border-zinc-100 bg-zinc-50/80"
                        :style="{ gridTemplateColumns: `56px repeat(${gridDays.length}, minmax(0, 1fr))` }"
                    >
                        <div class="border-r border-zinc-100" />
                        <template v-for="day in gridDays" :key="'head-' + day.columnKey">
                            <div
                                v-if="day.barber"
                                class="flex items-center justify-center gap-2 border-r border-zinc-100 px-2 py-2 last:border-r-0"
                                :class="barberColumnClass(day)"
                            >
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-[11px] font-bold text-white"
                                    :style="{ backgroundColor: day.barber.avatar_color || '#0a0a0a' }"
                                >{{ barberInitials(day.barber.name) }}</span>
                                <span class="min-w-0 text-left">
                                    <span class="block truncate text-xs font-semibold text-ink">{{ day.barber.name }}</span>
                                    <span class="block text-[10px] text-ash">{{ day.items.length }} {{ day.items.length === 1 ? 'cita' : 'citas' }}</span>
                                </span>
                            </div>
                            <button
                                v-else
                                type="button"
                                class="border-r border-zinc-100 px-2 py-2 text-center last:border-r-0 transition hover:bg-zinc-100/70"
                                @click="goToDay(day.date)"
                            >
                                <span class="block text-[10px] font-semibold uppercase tracking-wide text-zinc-400">
                                    {{ weekdays[(day.weekday + 6) % 7] }}
                                </span>
                                <span
                                    class="mx-auto mt-1 flex h-7 w-7 items-center justify-center rounded-full text-sm font-semibold"
                                    :class="day.isToday ? 'bg-ink text-white' : 'text-zinc-700'"
                                >{{ day.day }}</span>
                            </button>
                        </template>
                    </div>

                    <!-- Grid body -->
                    <div class="flex">
                        <div class="relative w-14 shrink-0 border-r border-zinc-100" :style="{ height: gridHeight + 'px' }">
                            <div
                                v-for="h in hourMarks"
                                :key="'label-' + h"
                                class="absolute right-1.5 -translate-y-1/2 text-[10px] tabular-nums text-zinc-400"
                                :style="{ top: (h - START_HOUR) * HOUR_HEIGHT + 'px' }"
                            >
                                {{ String(h).padStart(2, '0') }}:00
                            </div>
                        </div>

                        <div
                            class="grid flex-1"
                            :style="{ gridTemplateColumns: `repeat(${gridDays.length}, minmax(0, 1fr))`, height: gridHeight + 'px' }"
                        >
                            <div
                                v-for="day in gridDays"
                                :key="day.columnKey"
                                class="relative cursor-pointer border-r border-zinc-100 last:border-r-0"
                                :class="day.barber ? barberColumnClass(day) : day.isToday ? 'bg-zinc-50/70' : ''"
                                @click="onColumnClick($event, day)"
                            >
                                <div
                                    v-for="h in hourMarks"
                                    :key="'line-' + h"
                                    class="pointer-events-none absolute inset-x-0 border-t border-zinc-100"
                                    :style="{ top: (h - START_HOUR) * HOUR_HEIGHT + 'px' }"
                                />

                                <div
                                    v-if="day.isToday && showNow"
                                    class="pointer-events-none absolute inset-x-0 z-20 border-t-2 border-red-500"
                                    :style="{ top: nowTop + 'px' }"
                                >
                                    <span class="absolute -left-1 -top-[5px] h-2 w-2 rounded-full bg-red-500" />
                                </div>

                                <button
                                    v-for="event in day.events"
                                    :key="event.id"
                                    type="button"
                                    class="absolute z-10 overflow-hidden rounded-lg border px-1.5 py-1 text-left text-[10px] leading-tight shadow-sm transition hover:z-30 hover:shadow-md"
                                    :class="day.barber ? barberEventClass(day) : eventClass(event.status)"
                                    :style="{
                                        top: eventTop(event) + 'px',
                                        height: eventHeight(event) + 'px',
                                        left: `calc(${event._left}% + 2px)`,
                                        width: `calc(${event._width}% - 4px)`,
                                    }"
                                    @click.stop="openAppointment(event)"
                                >
                                    <p class="flex items-center justify-between gap-1 font-semibold">
                                        <span class="truncate">{{ timeOf(event.starts_at) }} – {{ timeOf(event.ends_at) }}</span>
                                        <span class="shrink-0 opacity-80">{{ eventDuration(event) }}m</span>
                                    </p>
                                    <p v-if="eventHeight(event) >= 28" class="truncate font-semibold">{{ event.client }}</p>
                                    <p v-if="eventHeight(event) >= 54" class="truncate opacity-80">{{ event.service }}</p>
                                    <span
                                        v-if="eventHeight(event) >= 42"
                                        class="absolute bottom-1 right-1 max-w-[calc(100%-8px)] truncate rounded bg-white/90 px-1 py-0.5 text-[8px] font-semibold"
                                        :class="day.barber ? barberBadgeClass(day) : 'text-zinc-700'"
                                    >{{ event.status === 'completed' && !event.has_income ? 'Ingreso pendiente' : event.status_label }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-zinc-100 px-4 py-2.5 text-[11px] text-ash">
                <span v-if="view === 'day'" class="inline-flex items-center gap-1.5">
                    Los colores identifican a cada barbero
                </span>
                <span v-for="item in view === 'day' ? [] : legend" :key="item.label" class="inline-flex items-center gap-1.5">
                    <span class="h-2 w-2 rounded-full" :class="item.dot" />
                    {{ item.label }}
                </span>
                <span class="ml-auto hidden text-zinc-400 sm:inline">Haz clic en un espacio libre para crear una cita</span>
            </div>
        </div>

        <!-- Appointment detail -->
        <Modal :show="!!selected" title="Detalle de la cita" max-width="md" @close="closeSelected">
            <div v-if="selected" class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-semibold text-ink">{{ selected.client }}</p>
                        <p class="text-xs text-ash">{{ selected.code }} · {{ selected.service }}</p>
                    </div>
                    <StatusBadge :status="selected.status" :label="selected.status_label" />
                </div>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-ash">Barbero</dt><dd class="font-medium text-ink">{{ selected.barber }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ash">Fecha</dt><dd class="font-medium text-ink">{{ formatDate(selected.starts_at) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ash">Hora</dt><dd class="font-medium text-ink">{{ timeOf(selected.starts_at) }} – {{ timeOf(selected.ends_at) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-ash">Precio</dt><dd class="font-medium text-ink">{{ formatMoney(selected.price) }}</dd></div>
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

                <div class="rounded-xl bg-zinc-50 p-3">
                    <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Reprogramar</p>
                    <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                        <input v-model="reschedule.date" type="date" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
                        <input v-model="reschedule.time" type="time" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
                        <button class="rounded-lg bg-ink px-3 py-2 text-xs font-semibold text-white hover:bg-zinc-800" @click="submitReschedule">Guardar</button>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    <button v-if="selected.status === 'pending'" class="rounded-lg bg-ink px-3 py-1.5 text-xs font-semibold text-white" @click="updateStatus(selected, 'confirmed')">Confirmar</button>
                    <button v-if="['pending', 'confirmed'].includes(selected.status)" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white" @click="updateStatus(selected, 'completed')">Completar</button>
                    <button v-if="['pending', 'confirmed'].includes(selected.status)" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50" @click="updateStatus(selected, 'cancelled')">Cancelar</button>
                    <Link :href="`/admin/citas?q=${selected.code}`" class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-600 hover:bg-zinc-50">Gestionar</Link>
                </div>
            </div>
        </Modal>

        <!-- Create appointment -->
        <Modal :show="createOpen" title="Nueva cita" max-width="2xl" @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submitCreate">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Cliente registrado</label>
                        <select v-model="createForm.client_id" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none">
                            <option value="">Cliente nuevo / invitado</option>
                            <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.name }} — {{ client.email }}</option>
                        </select>
                    </div>

                    <template v-if="!createForm.client_id">
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nombre</label>
                            <input v-model="createForm.guest_name" type="text" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                            <p v-if="createForm.errors.guest_name" class="mt-1 text-xs text-red-600">{{ createForm.errors.guest_name }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Teléfono</label>
                            <input v-model="createForm.guest_phone" type="text" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Correo</label>
                            <input v-model="createForm.guest_email" type="email" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                        </div>
                    </template>

                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Servicio</label>
                        <select v-model="createForm.service_id" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none">
                            <option value="">Selecciona</option>
                            <option v-for="service in services" :key="service.id" :value="service.id">{{ service.name }} · {{ formatMoney(service.price) }}</option>
                        </select>
                        <p v-if="createForm.errors.service_id" class="mt-1 text-xs text-red-600">{{ createForm.errors.service_id }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Barbero</label>
                        <select v-model="createForm.barber_id" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none">
                            <option value="">Selecciona</option>
                            <option v-for="barber in availableBarbers" :key="barber.id" :value="barber.id">{{ barber.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Fecha</label>
                        <input v-model="createForm.date" type="date" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Hora</label>
                        <input v-model="createForm.time" type="time" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Notas</label>
                        <textarea v-model="createForm.notes" rows="2" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                </div>

                <p v-if="createForm.errors.starts_at" class="rounded-lg bg-red-50 px-3 py-2 text-xs text-red-600">{{ createForm.errors.starts_at }}</p>

                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" size="sm" @click="createOpen = false">Cancelar</AppButton>
                    <AppButton type="submit" size="sm" :loading="createForm.processing">Crear cita</AppButton>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>

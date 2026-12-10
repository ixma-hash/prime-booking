<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, ref, watch } from 'vue';
import GuestLayout from '../../Layouts/GuestLayout.vue';
import Icon from '../../Components/Icon.vue';
import Avatar from '../../Components/Avatar.vue';
import { formatMoney } from '../../utils/format';

const props = defineProps({
    services: { type: Array, default: () => [] },
    barbers: { type: Array, default: () => [] },
    preselect: { type: Object, default: () => ({}) },
    client: { type: Object, default: null },
    limits: { type: Object, default: () => ({ max_days_ahead: 60, lead_minutes: 60 }) },
    business: { type: Object, default: () => ({}) },
});

const page = usePage();
const isLoggedClient = computed(() => page.props.auth?.user?.role === 'client');

const step = ref(1);
const steps = [
    { id: 1, label: 'Servicio' },
    { id: 2, label: 'Barbero' },
    { id: 3, label: 'Fecha y hora' },
    { id: 4, label: 'Tus datos' },
];

const form = useForm({
    service_id: null,
    barber_id: null,
    date: '',
    time: '',
    guest_name: '',
    guest_email: '',
    guest_phone: '',
    whatsapp_reminder_opt_in: false,
    notes: '',
});

const slots = ref([]);
const loadingSlots = ref(false);
const slotsMessage = ref('');

const selectedService = computed(() => props.services.find((s) => s.id === form.service_id) ?? null);
const selectedBarber = computed(() => props.barbers.find((b) => b.id === form.barber_id) ?? null);

const availableBarbers = computed(() => {
    if (!form.service_id) return props.barbers;
    return props.barbers.filter((b) => (b.service_ids ?? []).includes(form.service_id));
});

function isoLocal(date) {
    const offset = date.getTimezoneOffset();
    const local = new Date(date.getTime() - offset * 60000);
    return local.toISOString().slice(0, 10);
}

const minDate = computed(() => isoLocal(new Date()));
const maxDate = computed(() => {
    const d = new Date();
    d.setDate(d.getDate() + props.limits.max_days_ahead);
    return isoLocal(d);
});

const quickDates = computed(() => {
    const list = [];
    for (let i = 0; i < 14; i++) {
        const d = new Date();
        d.setDate(d.getDate() + i);
        list.push({
            value: isoLocal(d),
            weekday: d.toLocaleDateString('es-MX', { weekday: 'short' }),
            day: d.getDate(),
            month: d.toLocaleDateString('es-MX', { month: 'short' }),
        });
    }
    return list;
});

function selectService(service) {
    if (form.service_id === service.id) return;
    form.service_id = service.id;
    form.time = '';
    if (form.barber_id && !availableBarbers.value.some((b) => b.id === form.barber_id)) {
        form.barber_id = null;
    }
}

function selectBarber(barber) {
    form.barber_id = barber.id;
    form.time = '';
}

function selectDate(value) {
    form.date = value;
    form.time = '';
}

async function loadSlots() {
    if (!form.service_id || !form.barber_id || !form.date) return;

    loadingSlots.value = true;
    slotsMessage.value = '';
    slots.value = [];

    try {
        const { data } = await axios.get('/reservar/disponibilidad', {
            params: {
                service_id: form.service_id,
                barber_id: form.barber_id,
                date: form.date,
            },
        });
        slots.value = data.slots ?? [];
        if (slots.value.length === 0) {
            slotsMessage.value = 'No hay horarios disponibles para este día. Prueba otra fecha o barbero.';
        }
    } catch (error) {
        slotsMessage.value = 'No pudimos cargar la disponibilidad. Intenta de nuevo.';
    } finally {
        loadingSlots.value = false;
    }
}

watch([() => form.service_id, () => form.barber_id, () => form.date, () => step.value], () => {
    if (step.value === 3) loadSlots();
});

const canContinue = computed(() => {
    if (step.value === 1) return !!form.service_id;
    if (step.value === 2) return !!form.barber_id;
    if (step.value === 3) return !!form.date && !!form.time;
    if (step.value === 4) {
        if (isLoggedClient.value) return true;
        return !!form.guest_name && !!form.guest_email && !!form.guest_phone;
    }
    return false;
});

const errors = computed(() => form.errors);

function next() {
    if (!canContinue.value) return;
    if (step.value < 4) step.value += 1;
}

function back() {
    if (step.value > 1) step.value -= 1;
}

const formattedDate = computed(() => {
    if (!form.date) return '';
    const [y, m, d] = form.date.split('-').map(Number);
    return new Date(y, m - 1, d).toLocaleDateString('es-MX', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });
});

const submitting = ref(false);

function submit() {
    if (!canContinue.value) return;
    submitting.value = true;
    form.post('/reservar', {
        onFinish: () => {
            submitting.value = false;
        },
    });
}

onMounted(() => {
    if (props.preselect?.service) {
        form.service_id = props.preselect.service;
    }
    if (props.preselect?.barber) {
        form.barber_id = props.preselect.barber;
    } else if (props.client?.favorite_barber_id) {
        form.barber_id = props.client.favorite_barber_id;
    }

    if (props.client) {
        form.guest_name = props.client.name ?? '';
        form.guest_email = props.client.email ?? '';
        form.guest_phone = props.client.phone ?? '';
    }

    if (form.service_id) step.value = form.barber_id ? 3 : 2;
    if (form.service_id && form.barber_id) {
        form.date = minDate.value;
    }
});

const summaryRows = computed(() => [
    { label: 'Servicio', value: selectedService.value?.name },
    { label: 'Duración', value: selectedService.value ? `${selectedService.value.duration} min` : null },
    { label: 'Barbero', value: selectedBarber.value?.name },
    { label: 'Fecha', value: formattedDate.value || null },
    { label: 'Hora', value: form.time || null },
]);
</script>

<template>
    <GuestLayout>
        <div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-zinc-400">Reservar</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight text-ink">Agenda tu cita</h1>
                    <p class="mt-1 text-sm text-ash">En {{ business.name }} · elige servicio, barbero, fecha y hora.</p>
                </div>
                <div class="hidden items-center gap-2 text-xs text-ash sm:flex">
                    <Icon name="clock" :size="16" />
                    Reserva con al menos {{ limits.lead_minutes }} min de anticipación
                </div>
            </div>

            <!-- Steps -->
            <div class="mt-8 grid gap-2 sm:grid-cols-4">
                <button
                    v-for="s in steps"
                    :key="s.id"
                    type="button"
                    :disabled="s.id > step"
                    class="flex items-center gap-2 rounded-xl border px-3 py-2.5 text-left text-sm font-medium transition disabled:cursor-not-allowed"
                    :class="s.id === step
                        ? 'border-ink bg-ink text-white'
                        : s.id < step
                            ? 'border-zinc-200 bg-white text-ink'
                            : 'border-zinc-200 bg-white text-zinc-400'"
                    @click="s.id < step && (step = s.id)"
                >
                    <span
                        class="flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold"
                        :class="s.id === step ? 'bg-white text-ink' : s.id < step ? 'bg-ink text-white' : 'bg-zinc-100 text-zinc-400'"
                    >
                        <Icon v-if="s.id < step" name="check" :size="13" />
                        <template v-else>{{ s.id }}</template>
                    </span>
                    {{ s.label }}
                </button>
            </div>

            <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_320px]">
                <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm sm:p-6">
                    <!-- Step 1 -->
                    <div v-if="step === 1" class="animate-fade-in">
                        <h2 class="text-lg font-semibold text-ink">Selecciona un servicio</h2>
                        <p class="mt-1 text-sm text-ash">Elige lo que necesitas y conoce el precio y la duración.</p>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2">
                            <button
                                v-for="service in services"
                                :key="service.id"
                                type="button"
                                class="flex flex-col rounded-xl border p-4 text-left transition"
                                :class="form.service_id === service.id
                                    ? 'border-ink bg-zinc-50 ring-1 ring-ink'
                                    : 'border-zinc-200 hover:border-zinc-400'"
                                @click="selectService(service)"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <span class="text-sm font-semibold text-ink">{{ service.name }}</span>
                                    <span class="shrink-0 rounded-full bg-zinc-100 px-2 py-0.5 text-[11px] font-medium text-zinc-600">{{ service.duration }} min</span>
                                </div>
                                <span class="mt-1.5 line-clamp-2 text-xs text-ash">{{ service.description }}</span>
                                <span class="mt-3 text-base font-semibold text-ink">{{ formatMoney(service.price) }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <div v-else-if="step === 2" class="animate-fade-in">
                        <h2 class="text-lg font-semibold text-ink">Elige tu barbero</h2>
                        <p class="mt-1 text-sm text-ash">Barberos disponibles para {{ selectedService?.name }}.</p>

                        <div v-if="availableBarbers.length === 0" class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-700">
                            Ningún barbero ofrece este servicio. Elige otro servicio.
                        </div>

                        <div class="mt-5 grid gap-3 sm:grid-cols-2">
                            <button
                                v-for="barber in availableBarbers"
                                :key="barber.id"
                                type="button"
                                class="flex items-start gap-3 rounded-xl border p-4 text-left transition"
                                :class="form.barber_id === barber.id
                                    ? 'border-ink bg-zinc-50 ring-1 ring-ink'
                                    : 'border-zinc-200 hover:border-zinc-400'"
                                @click="selectBarber(barber)"
                            >
                                <Avatar :name="barber.name" :color="barber.avatar_color || '#0a0a0a'" />
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-ink">{{ barber.name }}</p>
                                    <p class="text-xs uppercase tracking-wide text-zinc-400">{{ barber.specialty }}</p>
                                    <p class="mt-1 line-clamp-2 text-xs text-ash">{{ barber.bio }}</p>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Step 3 -->
                    <div v-else-if="step === 3" class="animate-fade-in">
                        <h2 class="text-lg font-semibold text-ink">Elige fecha y hora</h2>
                        <p class="mt-1 text-sm text-ash">Solo mostramos horarios realmente disponibles.</p>

                        <div class="mt-5">
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Fecha</label>
                            <input
                                v-model="form.date"
                                type="date"
                                :min="minDate"
                                :max="maxDate"
                                class="mt-2 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10 sm:max-w-xs"
                            />
                            <div class="mt-3 flex gap-2 overflow-x-auto pb-1">
                                <button
                                    v-for="d in quickDates"
                                    :key="d.value"
                                    type="button"
                                    class="flex min-w-[58px] flex-col items-center rounded-xl border px-2 py-2 text-center transition"
                                    :class="form.date === d.value ? 'border-ink bg-ink text-white' : 'border-zinc-200 text-ink hover:border-zinc-400'"
                                    @click="selectDate(d.value)"
                                >
                                    <span class="text-[10px] uppercase tracking-wide" :class="form.date === d.value ? 'text-zinc-300' : 'text-zinc-400'">{{ d.weekday }}</span>
                                    <span class="text-base font-semibold leading-tight">{{ d.day }}</span>
                                    <span class="text-[10px] uppercase" :class="form.date === d.value ? 'text-zinc-300' : 'text-zinc-400'">{{ d.month }}</span>
                                </button>
                            </div>
                        </div>

                        <div class="mt-6">
                            <div class="flex items-center justify-between">
                                <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Horarios disponibles</label>
                                <span v-if="form.date" class="text-xs text-ash">{{ formattedDate }}</span>
                            </div>

                            <div v-if="loadingSlots" class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4">
                                <div v-for="i in 8" :key="i" class="h-10 animate-pulse rounded-lg bg-zinc-100" />
                            </div>

                            <div v-else-if="slots.length" class="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4">
                                <button
                                    v-for="slot in slots"
                                    :key="slot"
                                    type="button"
                                    class="rounded-lg border px-2 py-2.5 text-sm font-semibold transition"
                                    :class="form.time === slot ? 'border-ink bg-ink text-white' : 'border-zinc-200 text-ink hover:border-zinc-400'"
                                    @click="form.time = slot"
                                >
                                    {{ slot }}
                                </button>
                            </div>

                            <div v-else-if="form.date" class="mt-3 rounded-xl border border-zinc-200 bg-zinc-50 p-4 text-sm text-ash">
                                {{ slotsMessage || 'Selecciona una fecha para ver horarios.' }}
                            </div>
                        </div>
                    </div>

                    <!-- Step 4 -->
                    <div v-else class="animate-fade-in">
                        <h2 class="text-lg font-semibold text-ink">Tus datos</h2>

                        <div v-if="isLoggedClient" class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-700">
                            Reservando como <span class="font-semibold">{{ client?.name }}</span>. La cita se guardará en tu cuenta.
                        </div>

                        <div class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nombre completo</label>
                                <input
                                    v-model="form.guest_name"
                                    type="text"
                                    :readonly="isLoggedClient"
                                    class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                                    placeholder="Tu nombre"
                                />
                                <p v-if="errors.guest_name" class="mt-1 text-xs text-red-600">{{ errors.guest_name }}</p>
                            </div>
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Correo</label>
                                <input
                                    v-model="form.guest_email"
                                    type="email"
                                    :readonly="isLoggedClient"
                                    class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                                    placeholder="tu@correo.com"
                                />
                                <p v-if="errors.guest_email" class="mt-1 text-xs text-red-600">{{ errors.guest_email }}</p>
                            </div>
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Teléfono / WhatsApp</label>
                                <input
                                    v-model="form.guest_phone"
                                    type="text"
                                    :readonly="isLoggedClient"
                                    class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                                    placeholder="+52 ..."
                                />
                                <p v-if="errors.guest_phone" class="mt-1 text-xs text-red-600">{{ errors.guest_phone }}</p>
                            </div>
                            <label class="sm:col-span-2 flex items-start gap-2 rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-xs leading-relaxed text-zinc-600">
                                <input v-model="form.whatsapp_reminder_opt_in" type="checkbox" class="mt-0.5 rounded border-zinc-300 text-ink focus:ring-ink" />
                                <span>Acepto recibir por WhatsApp un recordatorio de esta cita aproximadamente 5 minutos antes.</span>
                            </label>
                            <div class="sm:col-span-2">
                                <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Notas (opcional)</label>
                                <textarea
                                    v-model="form.notes"
                                    rows="3"
                                    class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                                    placeholder="¿Alguna preferencia o detalle que debamos saber?"
                                />
                            </div>
                        </div>

                        <p v-if="errors.starts_at" class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-600">{{ errors.starts_at }}</p>
                        <p v-if="errors.service_id" class="mt-3 rounded-lg bg-red-50 px-3 py-2 text-xs text-red-600">{{ errors.service_id }}</p>
                    </div>

                    <!-- Nav buttons -->
                    <div class="mt-7 flex items-center justify-between border-t border-zinc-100 pt-5">
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-medium text-zinc-500 transition hover:bg-zinc-100 hover:text-ink disabled:opacity-40"
                            :disabled="step === 1"
                            @click="back"
                        >
                            <Icon name="arrowLeft" :size="16" />
                            Atrás
                        </button>

                        <button
                            v-if="step < 4"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-ink px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="!canContinue"
                            @click="next"
                        >
                            Continuar
                            <Icon name="chevron" :size="16" />
                        </button>

                        <button
                            v-else
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-ink px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="!canContinue || submitting"
                            @click="submit"
                        >
                            <Icon v-if="submitting" name="clock" :size="16" />
                            <Icon v-else name="check" :size="16" />
                            Confirmar reserva
                        </button>
                    </div>
                </div>

                <!-- Summary -->
                <aside class="h-fit rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm lg:sticky lg:top-24">
                    <h3 class="text-sm font-semibold text-ink">Resumen de tu cita</h3>
                    <div class="mt-4 space-y-3">
                        <div v-for="row in summaryRows" :key="row.label" class="flex items-start justify-between gap-3 text-sm">
                            <span class="text-ash">{{ row.label }}</span>
                            <span class="text-right font-medium" :class="row.value ? 'text-ink' : 'text-zinc-300'">
                                {{ row.value || '—' }}
                            </span>
                        </div>
                    </div>
                    <div class="mt-4 border-t border-zinc-100 pt-4">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-ash">Total</span>
                            <span class="text-lg font-semibold text-ink">{{ formatMoney(selectedService?.price ?? 0) }}</span>
                        </div>
                    </div>
                    <div class="mt-4 rounded-xl bg-zinc-50 p-3 text-xs leading-relaxed text-ash">
                        <p class="font-semibold text-ink">{{ business.name }}</p>
                        <p class="mt-1">{{ business.address }}</p>
                    </div>
                </aside>
            </div>
        </div>
    </GuestLayout>
</template>

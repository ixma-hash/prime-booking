<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import AppButton from '../../Components/AppButton.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Icon from '../../Components/Icon.vue';
import { formatDate, formatTime } from '../../utils/format';

const props = defineProps({
    barber: { type: Object, default: () => ({}) },
    schedules: { type: Object, default: () => ({}) },
    timeOffs: { type: Array, default: () => [] },
    weekdays: { type: Object, default: () => ({}) },
});

const scheduleForm = useForm({
    weekday: 1,
    start_time: '09:00',
    end_time: '18:00',
});

const timeOffForm = useForm({
    date: new Date().toISOString().slice(0, 10),
    start_time: '12:00',
    end_time: '13:00',
    reason: '',
});

function addSchedule() {
    scheduleForm.post('/barbero/horarios', {
        preserveScroll: true,
        onSuccess: () => scheduleForm.reset('start_time', 'end_time'),
    });
}

function removeSchedule(schedule) {
    if (!confirm('¿Eliminar este bloque de horario?')) return;
    router.delete(`/barbero/horarios/${schedule.id}`, { preserveScroll: true });
}

function addTimeOff() {
    timeOffForm.post('/barbero/descansos', {
        preserveScroll: true,
        onSuccess: () => timeOffForm.reset('reason'),
    });
}

function removeTimeOff(timeOff) {
    if (!confirm('¿Eliminar este descanso?')) return;
    router.delete(`/barbero/descansos/${timeOff.id}`, { preserveScroll: true });
}

const week = computed(() =>
    Object.entries(props.weekdays).map(([value, label]) => ({
        value: Number(value),
        label,
        blocks: props.schedules[value] ?? [],
    })),
);
</script>

<template>
    <AppLayout title="Disponibilidad" :subtitle="`${barber.name} · intervalos de ${barber.slot_interval} min`">
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <AppCard title="Horario semanal" subtitle="Define los bloques en los que atiendes">
                    <div class="space-y-3">
                        <div
                            v-for="day in week"
                            :key="day.value"
                            class="rounded-xl border border-zinc-200 p-3"
                        >
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold text-ink">{{ day.label }}</p>
                                <span class="text-xs text-ash">{{ day.blocks.length }} bloque(s)</span>
                            </div>
                            <div v-if="day.blocks.length" class="mt-2 flex flex-wrap gap-2">
                                <div
                                    v-for="block in day.blocks"
                                    :key="block.id"
                                    class="inline-flex items-center gap-2 rounded-lg bg-zinc-100 px-3 py-1.5 text-xs font-medium text-zinc-700"
                                >
                                    {{ block.start_time }} – {{ block.end_time }}
                                    <button class="text-zinc-400 transition hover:text-red-600" @click="removeSchedule(block)">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" /></svg>
                                    </button>
                                </div>
                            </div>
                            <p v-else class="mt-2 text-xs text-ash">Día libre</p>
                        </div>
                    </div>

                    <form class="mt-5 rounded-xl bg-zinc-50 p-4" @submit.prevent="addSchedule">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Agregar bloque</p>
                        <div class="mt-2 grid gap-3 sm:grid-cols-3">
                            <select v-model="scheduleForm.weekday" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none">
                                <option v-for="(label, value) in weekdays" :key="value" :value="Number(value)">{{ label }}</option>
                            </select>
                            <input v-model="scheduleForm.start_time" type="time" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
                            <input v-model="scheduleForm.end_time" type="time" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
                        </div>
                        <p v-if="scheduleForm.errors.start_time" class="mt-1 text-xs text-red-600">{{ scheduleForm.errors.start_time }}</p>
                        <p v-if="scheduleForm.errors.end_time" class="mt-1 text-xs text-red-600">{{ scheduleForm.errors.end_time }}</p>
                        <AppButton type="submit" size="sm" class="mt-3" :loading="scheduleForm.processing">
                            <Icon name="plus" :size="15" />
                            Agregar horario
                        </AppButton>
                    </form>
                </AppCard>
            </div>

            <div>
                <AppCard title="Descansos y ausencias" subtitle="Bloquea fechas específicas">
                    <form class="space-y-3" @submit.prevent="addTimeOff">
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Fecha</label>
                            <input v-model="timeOffForm.date" type="date" class="mt-1 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
                            <p v-if="timeOffForm.errors.date" class="mt-1 text-xs text-red-600">{{ timeOffForm.errors.date }}</p>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Desde</label>
                                <input v-model="timeOffForm.start_time" type="time" class="mt-1 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
                            </div>
                            <div>
                                <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Hasta</label>
                                <input v-model="timeOffForm.end_time" type="time" class="mt-1 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
                            </div>
                        </div>
                        <p v-if="timeOffForm.errors.end_time" class="text-xs text-red-600">{{ timeOffForm.errors.end_time }}</p>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Motivo</label>
                            <input v-model="timeOffForm.reason" type="text" placeholder="Comida, cita médica..." class="mt-1 w-full rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
                        </div>
                        <AppButton type="submit" size="sm" block :loading="timeOffForm.processing">Registrar descanso</AppButton>
                    </form>

                    <div class="mt-5 border-t border-zinc-100 pt-4">
                        <div v-if="timeOffs.length === 0">
                            <EmptyState title="Sin descansos" description="No tienes ausencias próximas." />
                        </div>
                        <div v-else class="space-y-2">
                            <div v-for="timeOff in timeOffs" :key="timeOff.id" class="flex items-start justify-between gap-2 rounded-lg border border-zinc-200 p-3">
                                <div>
                                    <p class="text-xs font-semibold text-ink">{{ formatDate(timeOff.starts_at) }}</p>
                                    <p class="text-xs text-ash">{{ formatTime(timeOff.starts_at) }} – {{ formatTime(timeOff.ends_at) }}</p>
                                    <p v-if="timeOff.reason" class="text-xs text-zinc-500">{{ timeOff.reason }}</p>
                                </div>
                                <button class="text-zinc-400 transition hover:text-red-600" @click="removeTimeOff(timeOff)">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" /></svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </AppCard>
            </div>
        </div>
    </AppLayout>
</template>

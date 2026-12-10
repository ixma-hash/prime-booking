<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import AppButton from '../../Components/AppButton.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Modal from '../../Components/Modal.vue';
import Icon from '../../Components/Icon.vue';
import { formatDate, formatMoney, formatTime } from '../../utils/format';

const props = defineProps({
    appointments: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    barbers: { type: Array, default: () => [] },
    services: { type: Array, default: () => [] },
    clients: { type: Array, default: () => [] },
    statuses: { type: Array, default: () => [] },
});

const filters = ref({
    q: props.filters.q ?? '',
    status: props.filters.status ?? '',
    barber_id: props.filters.barber_id ?? '',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

const createOpen = ref(false);
const rescheduleTarget = ref(null);
const rescheduleForm = useForm({ date: '', time: '' });

const createForm = useForm({
    client_id: '',
    guest_name: '',
    guest_email: '',
    guest_phone: '',
    whatsapp_reminder_opt_in: false,
    service_id: '',
    barber_id: '',
    date: new Date().toISOString().slice(0, 10),
    time: '10:00',
    notes: '',
});

const availableBarbers = computed(() => {
    if (!createForm.service_id) return props.barbers;
    return props.barbers.filter((b) => (b.service_ids ?? []).includes(createForm.service_id));
});

function applyFilters() {
    const params = Object.fromEntries(Object.entries(filters.value).filter(([, v]) => v !== '' && v !== null));
    router.get('/admin/citas', params, { preserveState: true, preserveScroll: true, replace: true });
}

function resetFilters() {
    filters.value = { q: '', status: '', barber_id: '', date_from: '', date_to: '' };
    applyFilters();
}

function openCreate() {
    createForm.reset();
    createForm.clearErrors();
    createForm.date = new Date().toISOString().slice(0, 10);
    createForm.time = '10:00';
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

function updateStatus(appointment, status) {
    router.patch(`/admin/citas/${appointment.id}/estado`, { status }, { preserveScroll: true });
}

function openReschedule(appointment) {
    rescheduleTarget.value = appointment;
    rescheduleForm.date = appointment.starts_at.slice(0, 10);
    rescheduleForm.time = formatTime(appointment.starts_at);
    rescheduleForm.clearErrors();
}

function submitReschedule() {
    rescheduleForm.patch(`/admin/citas/${rescheduleTarget.value.id}/reagendar`, {
        preserveScroll: true,
        onSuccess: () => (rescheduleTarget.value = null),
    });
}

function destroy(appointment) {
    if (!confirm(`¿Eliminar definitivamente la cita ${appointment.code}?`)) return;
    router.delete(`/admin/citas/${appointment.id}`, { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Citas" subtitle="Gestiona todas las reservas de la barbería">
        <AppCard>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <input v-model="filters.q" type="search" placeholder="Buscar cliente, código..." class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none lg:col-span-2" @keyup.enter="applyFilters" />
                <select v-model="filters.status" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    <option value="">Todos los estados</option>
                    <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                </select>
                <select v-model="filters.barber_id" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none">
                    <option value="">Todos los barberos</option>
                    <option v-for="barber in barbers" :key="barber.id" :value="barber.id">{{ barber.name }}</option>
                </select>
                <input v-model="filters.date_from" type="date" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
                <input v-model="filters.date_to" type="date" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                <div class="flex gap-2">
                    <AppButton size="sm" @click="applyFilters">Filtrar</AppButton>
                    <AppButton size="sm" variant="ghost" @click="resetFilters">Limpiar</AppButton>
                </div>
                <AppButton size="sm" @click="openCreate">
                    <Icon name="plus" :size="15" />
                    Nueva cita
                </AppButton>
            </div>
        </AppCard>

        <div class="mt-6">
            <AppCard :padding="false">
                <div v-if="appointments.data.length === 0">
                    <EmptyState title="Sin citas" description="No se encontraron citas con estos filtros.">
                        <AppButton size="sm" @click="openCreate">Crear cita</AppButton>
                    </EmptyState>
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-zinc-100 bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-400">
                                <th class="px-4 py-3 font-medium">Código</th>
                                <th class="px-4 py-3 font-medium">Cliente</th>
                                <th class="px-4 py-3 font-medium">Fecha</th>
                                <th class="px-4 py-3 font-medium">Servicio</th>
                                <th class="px-4 py-3 font-medium">Barbero</th>
                                <th class="px-4 py-3 font-medium">Estado</th>
                                <th class="px-4 py-3 text-right font-medium">Precio</th>
                                <th class="px-4 py-3 text-right font-medium">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="appointment in appointments.data" :key="appointment.id" class="border-b border-zinc-50 last:border-0 hover:bg-zinc-50/60">
                                <td class="px-4 py-3 font-mono text-xs text-zinc-500">{{ appointment.code }}</td>
                                <td class="px-4 py-3">
                                    <p class="font-medium text-ink">{{ appointment.client }}</p>
                                    <p class="text-xs text-ash">{{ appointment.client_phone || appointment.client_email }}</p>
                                </td>
                                <td class="px-4 py-3 text-zinc-600">
                                    {{ formatDate(appointment.starts_at) }}
                                    <span class="block text-xs text-zinc-400">{{ formatTime(appointment.starts_at) }}</span>
                                </td>
                                <td class="px-4 py-3 text-zinc-600">{{ appointment.service }}</td>
                                <td class="px-4 py-3 text-zinc-600">{{ appointment.barber }}</td>
                                <td class="px-4 py-3">
                                    <select
                                        :value="appointment.status"
                                        class="rounded-lg border border-zinc-200 bg-white px-2 py-1 text-xs focus:border-ink focus:outline-none"
                                        @change="updateStatus(appointment, $event.target.value)"
                                    >
                                        <option v-for="status in statuses" :key="status.value" :value="status.value">{{ status.label }}</option>
                                    </select>
                                </td>
                                <td class="px-4 py-3 text-right font-medium text-ink">{{ formatMoney(appointment.price) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <button class="rounded-lg p-1.5 text-zinc-500 hover:bg-zinc-100 hover:text-ink" title="Reprogramar" @click="openReschedule(appointment)">
                                            <Icon name="calendar" :size="16" />
                                        </button>
                                        <button class="rounded-lg p-1.5 text-red-500 hover:bg-red-50" title="Eliminar" @click="destroy(appointment)">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M19 7l-.9 12A2 2 0 0116.1 21H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6M9 7V4h6v3M4 7h16" /></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="appointments.data.length" class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 px-4 py-3">
                    <p class="text-xs text-ash">Mostrando {{ appointments.from }}–{{ appointments.to }} de {{ appointments.total }} citas</p>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, index) in appointments.links" :key="index">
                            <Link
                                v-if="link.url"
                                :href="link.url"
                                class="rounded-lg px-3 py-1.5 text-xs font-medium transition"
                                :class="link.active ? 'bg-ink text-white' : 'text-zinc-500 hover:bg-zinc-100'"
                                preserve-scroll
                                v-html="link.label"
                            />
                            <span v-else class="rounded-lg px-3 py-1.5 text-xs text-zinc-300" v-html="link.label" />
                        </template>
                    </div>
                </div>
            </AppCard>
        </div>

        <!-- Create modal -->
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
                    <label class="sm:col-span-2 flex items-start gap-2 rounded-xl border border-zinc-200 bg-zinc-50 p-3 text-xs leading-relaxed text-zinc-600">
                        <input v-model="createForm.whatsapp_reminder_opt_in" type="checkbox" class="mt-0.5 rounded border-zinc-300 text-ink focus:ring-ink" />
                        <span>El cliente autorizó recibir por WhatsApp un recordatorio de esta cita aproximadamente 5 minutos antes.</span>
                    </label>
                </div>

                <p v-if="createForm.errors.starts_at" class="rounded-lg bg-red-50 px-3 py-2 text-xs text-red-600">{{ createForm.errors.starts_at }}</p>
                <p v-if="createForm.errors.service_id" class="rounded-lg bg-red-50 px-3 py-2 text-xs text-red-600">{{ createForm.errors.service_id }}</p>

                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" size="sm" @click="createOpen = false">Cancelar</AppButton>
                    <AppButton type="submit" size="sm" :loading="createForm.processing">Crear cita</AppButton>
                </div>
            </form>
        </Modal>

        <!-- Reschedule modal -->
        <Modal :show="!!rescheduleTarget" title="Reprogramar cita" max-width="md" @close="rescheduleTarget = null">
            <form class="space-y-4" @submit.prevent="submitReschedule">
                <p class="text-sm text-ash">
                    {{ rescheduleTarget?.client }} · {{ rescheduleTarget?.service }}
                </p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Fecha</label>
                        <input v-model="rescheduleForm.date" type="date" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Hora</label>
                        <input v-model="rescheduleForm.time" type="time" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                </div>
                <p v-if="rescheduleForm.errors.starts_at" class="text-xs text-red-600">{{ rescheduleForm.errors.starts_at }}</p>
                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" size="sm" @click="rescheduleTarget = null">Cancelar</AppButton>
                    <AppButton type="submit" size="sm" :loading="rescheduleForm.processing">Guardar</AppButton>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>

<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import AppButton from '../../Components/AppButton.vue';
import StatCard from '../../Components/StatCard.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import Modal from '../../Components/Modal.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Avatar from '../../Components/Avatar.vue';
import Icon from '../../Components/Icon.vue';
import { formatLongDate, formatMoney, formatTime, formatDate, toDateInput } from '../../utils/format';

const props = defineProps({
    upcoming: { type: Array, default: () => [] },
    history: { type: Array, default: () => [] },
    pendingRequests: { type: Array, default: () => [] },
    favoriteBarbers: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({}) },
    services: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});

const cancelTarget = ref(null);
const changeTarget = ref(null);
const profileOpen = ref(false);

const changeForm = useForm({
    requested_date: '',
    requested_time: '',
    reason: '',
});

const profileForm = useForm({
    name: user.value.name ?? '',
    phone: user.value.phone ?? '',
    favorite_barber_id: user.value.favorite_barber_id ?? null,
    password: '',
    password_confirmation: '',
});

function confirmCancel() {
    if (!cancelTarget.value) return;
    router.post(`/mi-cuenta/citas/${cancelTarget.value.id}/cancelar`, {}, {
        preserveScroll: true,
        onFinish: () => (cancelTarget.value = null),
    });
}

function openChange(appointment) {
    changeTarget.value = appointment;
    changeForm.reset();
    changeForm.clearErrors();
}

function submitChange() {
    changeForm.post(`/mi-cuenta/citas/${changeTarget.value.id}/cambio`, {
        preserveScroll: true,
        onSuccess: () => {
            changeTarget.value = null;
            changeForm.reset();
        },
    });
}

function openProfile() {
    profileForm.name = user.value.name ?? '';
    profileForm.phone = user.value.phone ?? '';
    profileForm.favorite_barber_id = user.value.favorite_barber_id ?? null;
    profileForm.password = '';
    profileForm.password_confirmation = '';
    profileForm.clearErrors();
    profileOpen.value = true;
}

function submitProfile() {
    profileForm.patch('/mi-cuenta/perfil', {
        preserveScroll: true,
        onSuccess: () => (profileOpen.value = false),
    });
}
</script>

<template>
    <AppLayout title="Mi cuenta" :subtitle="`Bienvenido de nuevo, ${user.name}`">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard label="Citas totales" :value="stats.total ?? 0" icon="ticket" />
            <StatCard label="Próximas" :value="stats.upcoming ?? 0" icon="calendar" />
            <StatCard label="Completadas" :value="stats.completed ?? 0" icon="check" />
            <StatCard label="Total invertido" :value="formatMoney(stats.spent ?? 0)" icon="money" />
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <AppCard title="Próximas citas" subtitle="Tus reservas activas">
                    <template #actions>
                        <AppButton href="/reservar" size="sm">
                            <Icon name="plus" :size="15" />
                            Nueva cita
                        </AppButton>
                    </template>

                    <div v-if="upcoming.length === 0">
                        <EmptyState title="No tienes citas próximas" description="Reserva tu próximo corte en segundos.">
                            <AppButton href="/reservar" size="sm">Reservar cita</AppButton>
                        </EmptyState>
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="appointment in upcoming"
                            :key="appointment.id"
                            class="flex flex-col gap-3 rounded-xl border border-zinc-200 p-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="flex items-start gap-3">
                                <div class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl bg-zinc-100">
                                    <span class="text-[10px] uppercase text-zinc-500">{{ formatDate(appointment.starts_at, { month: 'short', day: '2-digit', year: undefined }) }}</span>
                                    <span class="text-sm font-semibold text-ink">{{ formatTime(appointment.starts_at) }}</span>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-ink">{{ appointment.service }}</p>
                                    <p class="text-xs text-ash">{{ appointment.barber }} · {{ appointment.duration }} min · {{ formatMoney(appointment.price) }}</p>
                                    <p class="mt-1 text-[11px] uppercase tracking-wide text-zinc-400">{{ appointment.code }}</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <StatusBadge :status="appointment.status" :label="appointment.status_label" />
                                <button
                                    v-if="appointment.can_cancel"
                                    class="rounded-lg border border-zinc-300 px-3 py-1.5 text-xs font-semibold text-zinc-600 transition hover:bg-zinc-50"
                                    @click="openChange(appointment)"
                                >
                                    Solicitar cambio
                                </button>
                                <button
                                    v-if="appointment.can_cancel"
                                    class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50"
                                    @click="cancelTarget = appointment"
                                >
                                    Cancelar
                                </button>
                            </div>
                        </div>
                    </div>
                </AppCard>

                <AppCard title="Historial" subtitle="Tus últimas visitas">
                    <div v-if="history.length === 0">
                        <EmptyState title="Aún no hay historial" />
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-zinc-100 text-left text-xs uppercase tracking-wide text-zinc-400">
                                    <th class="pb-2 pr-3 font-medium">Fecha</th>
                                    <th class="pb-2 pr-3 font-medium">Servicio</th>
                                    <th class="pb-2 pr-3 font-medium">Barbero</th>
                                    <th class="pb-2 pr-3 font-medium">Estado</th>
                                    <th class="pb-2 text-right font-medium">Precio</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="appointment in history" :key="appointment.id" class="border-b border-zinc-50 last:border-0">
                                    <td class="py-3 pr-3 text-zinc-600">{{ formatDate(appointment.starts_at) }}<span class="block text-xs text-zinc-400">{{ formatTime(appointment.starts_at) }}</span></td>
                                    <td class="py-3 pr-3 font-medium text-ink">{{ appointment.service }}</td>
                                    <td class="py-3 pr-3 text-zinc-600">{{ appointment.barber }}</td>
                                    <td class="py-3 pr-3"><StatusBadge :status="appointment.status" :label="appointment.status_label" /></td>
                                    <td class="py-3 text-right font-medium text-ink">{{ formatMoney(appointment.price) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </AppCard>
            </div>

            <div class="space-y-6">
                <AppCard title="Mi perfil">
                    <div class="flex items-center gap-3">
                        <Avatar :name="user.name" :color="user.avatar_color || '#0a0a0a'" size="lg" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink">{{ user.name }}</p>
                            <p class="truncate text-xs text-ash">{{ user.email }}</p>
                            <p class="text-xs text-ash">{{ user.phone || 'Sin teléfono' }}</p>
                        </div>
                    </div>
                    <div class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-ash">Barbero favorito</span>
                            <span class="font-medium text-ink">
                                {{ favoriteBarbers.find((b) => b.id === user.favorite_barber_id)?.name ?? 'No definido' }}
                            </span>
                        </div>
                    </div>
                    <AppButton variant="secondary" size="sm" block class="mt-4" @click="openProfile">
                        Editar perfil
                    </AppButton>
                </AppCard>

                <AppCard title="Solicitudes" subtitle="Cambios pendientes">
                    <div v-if="pendingRequests.length === 0" class="text-sm text-ash">No tienes solicitudes pendientes.</div>
                    <div v-else class="space-y-2">
                        <div v-for="request in pendingRequests" :key="request.id" class="rounded-lg border border-zinc-200 p-3">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-semibold text-ink">{{ request.type_label }}</p>
                                <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-700">Pendiente</span>
                            </div>
                            <p class="mt-1 text-xs text-ash">{{ request.service }} · {{ request.appointment_code }}</p>
                            <p class="mt-1 text-xs text-zinc-500">{{ request.reason }}</p>
                        </div>
                    </div>
                </AppCard>

                <AppCard title="Servicios" subtitle="Precios actuales">
                    <div class="space-y-2">
                        <div v-for="service in services" :key="service.id" class="flex items-center justify-between text-sm">
                            <div>
                                <p class="font-medium text-ink">{{ service.name }}</p>
                                <p class="text-xs text-ash">{{ service.duration }} min</p>
                            </div>
                            <span class="font-semibold text-ink">{{ formatMoney(service.price) }}</span>
                        </div>
                    </div>
                </AppCard>
            </div>
        </div>

        <!-- Cancel modal -->
        <Modal :show="!!cancelTarget" title="Cancelar cita" max-width="md" @close="cancelTarget = null">
            <p class="text-sm text-ash">
                ¿Seguro que deseas cancelar tu cita de
                <span class="font-semibold text-ink">{{ cancelTarget?.service }}</span>
                el {{ cancelTarget ? formatLongDate(cancelTarget.starts_at) : '' }}?
            </p>
            <template #footer>
                <AppButton variant="secondary" size="sm" @click="cancelTarget = null">Volver</AppButton>
                <AppButton variant="danger" size="sm" @click="confirmCancel">Sí, cancelar</AppButton>
            </template>
        </Modal>

        <!-- Change modal -->
        <Modal :show="!!changeTarget" title="Solicitar cambio" max-width="md" @close="changeTarget = null">
            <form class="space-y-4" @submit.prevent="submitChange">
                <p class="text-sm text-ash">
                    Cita actual: {{ changeTarget?.service }} · {{ changeTarget ? formatLongDate(changeTarget.starts_at) : '' }} a las {{ changeTarget ? formatTime(changeTarget.starts_at) : '' }}.
                </p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nueva fecha (opcional)</label>
                        <input v-model="changeForm.requested_date" type="date" :min="toDateInput(new Date())" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nueva hora</label>
                        <input v-model="changeForm.requested_time" type="time" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                </div>
                <p class="text-xs text-ash">Para reprogramar, indica fecha y hora. Si dejas ambos campos vacíos, se enviará una solicitud de cancelación.</p>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Motivo</label>
                    <textarea v-model="changeForm.reason" rows="3" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" placeholder="Cuéntanos el motivo del cambio"></textarea>
                    <p v-if="changeForm.errors.reason" class="mt-1 text-xs text-red-600">{{ changeForm.errors.reason }}</p>
                    <p v-if="changeForm.errors.requested_date" class="mt-1 text-xs text-red-600">{{ changeForm.errors.requested_date }}</p>
                    <p v-if="changeForm.errors.requested_time" class="mt-1 text-xs text-red-600">{{ changeForm.errors.requested_time }}</p>
                </div>
                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" size="sm" @click="changeTarget = null">Cancelar</AppButton>
                    <AppButton type="submit" size="sm" :loading="changeForm.processing">Enviar solicitud</AppButton>
                </div>
            </form>
        </Modal>

        <!-- Profile modal -->
        <Modal :show="profileOpen" title="Editar perfil" max-width="md" @close="profileOpen = false">
            <form class="space-y-4" @submit.prevent="submitProfile">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nombre</label>
                    <input v-model="profileForm.name" type="text" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    <p v-if="profileForm.errors.name" class="mt-1 text-xs text-red-600">{{ profileForm.errors.name }}</p>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Teléfono</label>
                    <input v-model="profileForm.phone" type="text" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Barbero favorito</label>
                    <select v-model="profileForm.favorite_barber_id" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none">
                        <option :value="null">Sin preferencia</option>
                        <option v-for="barber in favoriteBarbers" :key="barber.id" :value="barber.id">{{ barber.name }} — {{ barber.specialty }}</option>
                    </select>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nueva contraseña</label>
                        <input v-model="profileForm.password" type="password" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" placeholder="Opcional" />
                        <p v-if="profileForm.errors.password" class="mt-1 text-xs text-red-600">{{ profileForm.errors.password }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Confirmar</label>
                        <input v-model="profileForm.password_confirmation" type="password" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" size="sm" @click="profileOpen = false">Cancelar</AppButton>
                    <AppButton type="submit" size="sm" :loading="profileForm.processing">Guardar</AppButton>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>

<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import AppButton from '../../Components/AppButton.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Modal from '../../Components/Modal.vue';
import { formatDate, formatTime } from '../../utils/format';

const props = defineProps({
    requests: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const status = ref(props.filters.status ?? '');
const target = ref(null);

const form = useForm({ status: 'approved', admin_note: '' });

function applyFilter(value) {
    status.value = value;
    router.get('/admin/solicitudes', value ? { status: value } : {}, { preserveState: true, preserveScroll: true, replace: true });
}

function open(request, resolution) {
    target.value = request;
    form.status = resolution;
    form.admin_note = '';
    form.clearErrors();
}

function submit() {
    form.patch(`/admin/solicitudes/${target.value.id}`, {
        preserveScroll: true,
        onSuccess: () => (target.value = null),
    });
}

const statusStyles = {
    pending: 'bg-amber-50 text-amber-700',
    approved: 'bg-emerald-50 text-emerald-700',
    rejected: 'bg-red-50 text-red-700',
};

const statusLabels = {
    pending: 'Pendiente',
    approved: 'Aprobada',
    rejected: 'Rechazada',
};
</script>

<template>
    <AppLayout title="Solicitudes" subtitle="Cancelaciones y cambios solicitados por clientes">
        <AppCard>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-for="option in [{ value: '', label: 'Todas' }, { value: 'pending', label: 'Pendientes' }, { value: 'approved', label: 'Aprobadas' }, { value: 'rejected', label: 'Rechazadas' }]"
                    :key="option.value"
                    class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                    :class="status === option.value ? 'bg-ink text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200'"
                    @click="applyFilter(option.value)"
                >
                    {{ option.label }}
                </button>
            </div>
        </AppCard>

        <div class="mt-6">
            <AppCard :padding="false">
                <div v-if="requests.data.length === 0">
                    <EmptyState title="Sin solicitudes" description="No hay solicitudes con este filtro." />
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-zinc-100 bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-400">
                                <th class="px-4 py-3 font-medium">Tipo</th>
                                <th class="px-4 py-3 font-medium">Cita</th>
                                <th class="px-4 py-3 font-medium">Cliente</th>
                                <th class="px-4 py-3 font-medium">Motivo</th>
                                <th class="px-4 py-3 font-medium">Nueva fecha</th>
                                <th class="px-4 py-3 font-medium">Estado</th>
                                <th class="px-4 py-3 text-right font-medium">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="request in requests.data" :key="request.id" class="border-b border-zinc-50 last:border-0 align-top">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-ink">{{ request.type_label }}</p>
                                    <p class="text-xs text-zinc-400">{{ formatDate(request.created_at) }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="font-mono text-xs text-zinc-500">{{ request.appointment?.code }}</p>
                                    <p class="text-xs text-zinc-600">{{ request.appointment?.service }}</p>
                                    <p class="text-xs text-zinc-400">{{ request.appointment?.barber }}</p>
                                    <p class="text-xs text-zinc-400">{{ request.appointment ? formatDate(request.appointment.starts_at) : '' }}</p>
                                </td>
                                <td class="px-4 py-3 text-zinc-600">{{ request.requester }}</td>
                                <td class="px-4 py-3 max-w-[240px] text-zinc-600">{{ request.reason }}</td>
                                <td class="px-4 py-3 text-zinc-600">
                                    <template v-if="request.requested_starts_at">
                                        {{ formatDate(request.requested_starts_at) }}
                                        <span class="block text-xs text-zinc-400">{{ formatTime(request.requested_starts_at) }}</span>
                                    </template>
                                    <span v-else class="text-xs text-zinc-400">—</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="statusStyles[request.status]">
                                        {{ statusLabels[request.status] }}
                                    </span>
                                    <p v-if="request.admin_note" class="mt-1 text-xs text-zinc-400">{{ request.admin_note }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    <div v-if="request.status === 'pending'" class="flex justify-end gap-1">
                                        <button class="rounded-lg bg-ink px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-zinc-800" @click="open(request, 'approved')">Aprobar</button>
                                        <button class="rounded-lg border border-red-200 px-2.5 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50" @click="open(request, 'rejected')">Rechazar</button>
                                    </div>
                                    <p v-else class="text-right text-xs text-zinc-400">{{ request.resolver || '—' }}</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="requests.data.length" class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 px-4 py-3">
                    <p class="text-xs text-ash">Mostrando {{ requests.from }}–{{ requests.to }} de {{ requests.total }}</p>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, index) in requests.links" :key="index">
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

        <Modal :show="!!target" :title="form.status === 'approved' ? 'Aprobar solicitud' : 'Rechazar solicitud'" max-width="md" @close="target = null">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="rounded-xl bg-zinc-50 p-3 text-sm">
                    <p class="font-semibold text-ink">{{ target?.type_label }} · {{ target?.appointment?.code }}</p>
                    <p class="text-ash">{{ target?.reason }}</p>
                    <p v-if="target?.requested_starts_at" class="mt-1 text-xs text-zinc-500">
                        Nueva fecha solicitada: {{ formatDate(target.requested_starts_at) }} {{ formatTime(target.requested_starts_at) }}
                    </p>
                </div>
                <p v-if="form.status === 'approved'" class="text-xs text-ash">
                    Al aprobar, la cita se actualizará o cancelará automáticamente según el tipo de solicitud.
                </p>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nota para el cliente (opcional)</label>
                    <textarea v-model="form.admin_note" rows="3" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                </div>
                <p v-if="form.errors.status" class="text-xs text-red-600">{{ form.errors.status }}</p>
                <p v-if="form.errors.starts_at" class="text-xs text-red-600">{{ form.errors.starts_at }}</p>
                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" size="sm" @click="target = null">Cancelar</AppButton>
                    <AppButton type="submit" size="sm" :variant="form.status === 'approved' ? 'primary' : 'danger'" :loading="form.processing">
                        {{ form.status === 'approved' ? 'Aprobar' : 'Rechazar' }}
                    </AppButton>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>

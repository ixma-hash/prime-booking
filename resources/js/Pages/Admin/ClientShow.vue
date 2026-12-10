<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import Avatar from '../../Components/Avatar.vue';
import StatCard from '../../Components/StatCard.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Icon from '../../Components/Icon.vue';
import { formatDate, formatMoney, formatTime } from '../../utils/format';

defineProps({
    client: { type: Object, required: true },
    appointments: { type: Array, default: () => [] },
    stats: { type: Object, default: () => ({}) },
    changeRequests: { type: Array, default: () => [] },
});
</script>

<template>
    <AppLayout :title="client.name" subtitle="Detalle del cliente">
        <Link href="/admin/clientes" class="mb-4 inline-flex items-center gap-1.5 text-xs font-semibold text-zinc-500 hover:text-ink">
            <Icon name="arrowLeft" :size="15" />
            Volver a clientes
        </Link>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard label="Citas totales" :value="stats.total ?? 0" />
            <StatCard label="Completadas" :value="stats.completed ?? 0" />
            <StatCard label="Canceladas" :value="stats.cancelled ?? 0" />
            <StatCard label="Total gastado" :value="formatMoney(stats.spent ?? 0)" />
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <AppCard title="Historial de citas">
                    <div v-if="appointments.length === 0">
                        <EmptyState title="Sin citas registradas" />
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
                                <tr v-for="appointment in appointments" :key="appointment.id" class="border-b border-zinc-50 last:border-0">
                                    <td class="py-3 pr-3 text-zinc-600">
                                        {{ formatDate(appointment.starts_at) }}
                                        <span class="block text-xs text-zinc-400">{{ formatTime(appointment.starts_at) }} · {{ appointment.code }}</span>
                                    </td>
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
                <AppCard title="Perfil">
                    <div class="flex items-center gap-3">
                        <Avatar :name="client.name" size="lg" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-ink">{{ client.name }}</p>
                            <p class="truncate text-xs text-ash">{{ client.email }}</p>
                            <p class="text-xs text-ash">{{ client.phone || 'Sin teléfono' }}</p>
                        </div>
                    </div>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-ash">Cliente desde</dt>
                            <dd class="font-medium text-ink">{{ formatDate(client.created_at) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-ash">Barbero favorito</dt>
                            <dd class="font-medium text-ink">{{ client.favorite_barber || '—' }}</dd>
                        </div>
                    </dl>
                    <a v-if="client.phone" :href="`tel:${client.phone}`" class="mt-4 inline-flex w-full items-center justify-center rounded-xl border border-zinc-300 px-3 py-2 text-xs font-semibold text-ink hover:bg-zinc-50">
                        Llamar
                    </a>
                </AppCard>

                <AppCard title="Solicitudes de cambio">
                    <div v-if="changeRequests.length === 0" class="text-sm text-ash">Sin solicitudes.</div>
                    <div v-else class="space-y-2">
                        <div v-for="request in changeRequests" :key="request.id" class="rounded-lg border border-zinc-200 p-3">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-semibold text-ink">{{ request.type_label }}</p>
                                <span class="text-[10px] uppercase text-zinc-400">{{ request.status }}</span>
                            </div>
                            <p class="mt-1 text-xs text-ash">{{ request.service }} · {{ request.appointment_code }}</p>
                            <p class="mt-1 text-xs text-zinc-500">{{ request.reason }}</p>
                        </div>
                    </div>
                </AppCard>
            </div>
        </div>
    </AppLayout>
</template>

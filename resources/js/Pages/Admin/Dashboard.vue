<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import AppButton from '../../Components/AppButton.vue';
import StatCard from '../../Components/StatCard.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Icon from '../../Components/Icon.vue';
import { formatMoney, formatTime, formatDate } from '../../utils/format';

const props = defineProps({
    stats: { type: Object, default: () => ({}) },
    todayAppointments: { type: Array, default: () => [] },
    daily: { type: Array, default: () => [] },
    topServices: { type: Array, default: () => [] },
    barberPerformance: { type: Array, default: () => [] },
    pendingRequests: { type: Array, default: () => [] },
});

const maxRevenue = computed(() => Math.max(1, ...props.daily.map((d) => d.revenue)));
const maxBookings = computed(() => Math.max(1, ...props.topServices.map((s) => Number(s.bookings))));
</script>

<template>
    <AppLayout title="Dashboard" subtitle="Resumen general de Prime Booking">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard label="Citas hoy" :value="stats.today ?? 0" :hint="`${stats.upcoming ?? 0} próximas`" icon="calendar" />
            <StatCard label="Ingresos del mes" :value="formatMoney(stats.revenue_month ?? 0)" :hint="`Hoy: ${formatMoney(stats.revenue_today ?? 0)}`" icon="money" />
            <StatCard label="Clientes" :value="stats.clients ?? 0" :hint="`${stats.barbers ?? 0} barberos activos`" icon="users" />
            <StatCard label="Solicitudes" :value="stats.pending_requests ?? 0" hint="Cambios pendientes" icon="clock" />
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <AppCard title="Ingresos (últimos 14 días)" subtitle="Solo citas completadas">
                    <div class="flex h-48 items-end gap-1.5 sm:gap-2">
                        <div
                            v-for="day in daily"
                            :key="day.date"
                            class="group flex flex-1 flex-col items-center justify-end gap-1"
                            :title="`${day.label}: ${formatMoney(day.revenue)}`"
                        >
                            <span class="text-[9px] font-medium text-zinc-400 opacity-0 transition group-hover:opacity-100">
                                {{ formatMoney(day.revenue) }}
                            </span>
                            <div
                                class="w-full rounded-t-md bg-zinc-200 transition group-hover:bg-ink"
                                :style="{ height: `${Math.max(4, (day.revenue / maxRevenue) * 100)}%` }"
                            />
                            <span class="text-[9px] text-zinc-400">{{ day.label }}</span>
                        </div>
                    </div>
                </AppCard>
            </div>

            <div class="space-y-6">
                <AppCard title="Estado del mes">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-ash">Completadas</span>
                            <span class="text-sm font-semibold text-ink">{{ stats.completed_month ?? 0 }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-ash">Canceladas</span>
                            <span class="text-sm font-semibold text-ink">{{ stats.cancelled_month ?? 0 }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-ash">Solicitudes pendientes</span>
                            <span class="text-sm font-semibold text-ink">{{ stats.pending_requests ?? 0 }}</span>
                        </div>
                    </div>
                    <Link href="/admin/ingresos" class="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-ink hover:underline">
                        Ver reporte de ingresos
                        <Icon name="chevron" :size="13" />
                    </Link>
                </AppCard>

                <AppCard title="Servicios top">
                    <div v-if="topServices.length === 0" class="text-sm text-ash">Sin datos aún.</div>
                    <div v-else class="space-y-3">
                        <div v-for="service in topServices" :key="service.id">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-ink">{{ service.name }}</span>
                                <span class="text-ash">{{ service.bookings }}</span>
                            </div>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-zinc-100">
                                <div class="h-full rounded-full bg-ink" :style="{ width: `${(Number(service.bookings) / maxBookings) * 100}%` }" />
                            </div>
                        </div>
                    </div>
                </AppCard>
            </div>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <AppCard title="Citas de hoy" subtitle="Agenda del día">
                    <template #actions>
                        <AppButton href="/admin/calendario" variant="secondary" size="sm">Ver calendario</AppButton>
                    </template>
                    <div v-if="todayAppointments.length === 0">
                        <EmptyState title="Sin citas hoy" description="No hay reservas para el día de hoy." />
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-zinc-100 text-left text-xs uppercase tracking-wide text-zinc-400">
                                    <th class="pb-2 pr-3 font-medium">Hora</th>
                                    <th class="pb-2 pr-3 font-medium">Cliente</th>
                                    <th class="pb-2 pr-3 font-medium">Servicio</th>
                                    <th class="pb-2 pr-3 font-medium">Barbero</th>
                                    <th class="pb-2 pr-3 font-medium">Estado</th>
                                    <th class="pb-2 text-right font-medium">Precio</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="appointment in todayAppointments" :key="appointment.id" class="border-b border-zinc-50 last:border-0">
                                    <td class="py-3 pr-3 font-semibold text-ink">{{ formatTime(appointment.starts_at) }}</td>
                                    <td class="py-3 pr-3 text-zinc-600">{{ appointment.client }}</td>
                                    <td class="py-3 pr-3 text-zinc-600">{{ appointment.service }}</td>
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
                <AppCard title="Solicitudes recientes">
                    <div v-if="pendingRequests.length === 0" class="text-sm text-ash">Sin solicitudes pendientes.</div>
                    <div v-else class="space-y-2">
                        <div v-for="request in pendingRequests" :key="request.id" class="rounded-lg border border-zinc-200 p-3">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-semibold text-ink">{{ request.type_label }}</p>
                                <span class="text-[10px] text-zinc-400">{{ request.created_at }}</span>
                            </div>
                            <p class="mt-1 text-xs text-ash">{{ request.requester }} · {{ request.service }}</p>
                            <p class="mt-1 line-clamp-2 text-xs text-zinc-500">{{ request.reason }}</p>
                        </div>
                        <Link href="/admin/solicitudes" class="inline-flex items-center gap-1 text-xs font-semibold text-ink hover:underline">
                            Ver todas
                            <Icon name="chevron" :size="13" />
                        </Link>
                    </div>
                </AppCard>

                <AppCard title="Rendimiento barberos">
                    <div v-if="barberPerformance.length === 0" class="text-sm text-ash">Sin datos.</div>
                    <div v-else class="space-y-3">
                        <div v-for="barber in barberPerformance" :key="barber.id" class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-medium text-ink">{{ barber.name }}</p>
                                <p class="text-xs text-ash">{{ barber.completed }} completadas</p>
                            </div>
                            <span class="text-sm font-semibold text-ink">{{ formatMoney(barber.revenue) }}</span>
                        </div>
                    </div>
                </AppCard>
            </div>
        </div>
    </AppLayout>
</template>

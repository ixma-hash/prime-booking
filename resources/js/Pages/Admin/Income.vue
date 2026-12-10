<script setup>
import { Link, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import AppButton from '../../Components/AppButton.vue';
import StatCard from '../../Components/StatCard.vue';
import EmptyState from '../../Components/EmptyState.vue';
import { formatMoney, formatDate } from '../../utils/format';

const props = defineProps({
    filters: { type: Object, default: () => ({}) },
    summary: { type: Object, default: () => ({}) },
    daily: { type: Array, default: () => [] },
    byService: { type: Array, default: () => [] },
    byBarber: { type: Array, default: () => [] },
    statusBreakdown: { type: Object, default: () => ({}) },
    pendingIncome: { type: Array, default: () => [] },
});

const dateFrom = ref(props.filters.date_from);
const dateTo = ref(props.filters.date_to);

function apply() {
    router.get('/admin/ingresos', { date_from: dateFrom.value, date_to: dateTo.value }, { preserveState: true, preserveScroll: true, replace: true });
}

const maxRevenue = computed(() => Math.max(1, ...props.daily.map((d) => d.revenue)));

const statusLabels = {
    pending: 'Pendientes',
    confirmed: 'Confirmadas',
    completed: 'Completadas',
    cancelled: 'Canceladas',
    no_show: 'No asistió',
};
</script>

<template>
    <AppLayout title="Ingresos" subtitle="Reporte de facturación y estadísticas">
        <AppCard>
            <div class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Desde</label>
                    <input v-model="dateFrom" type="date" class="mt-1.5 block rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Hasta</label>
                    <input v-model="dateTo" type="date" class="mt-1.5 block rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none" />
                </div>
                <AppButton size="sm" @click="apply">Aplicar</AppButton>
            </div>
        </AppCard>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard label="Ingresos registrados" :value="formatMoney(summary.total ?? 0)" />
            <StatCard label="Citas completadas" :value="summary.completed ?? 0" />
            <StatCard label="Ticket promedio" :value="formatMoney(summary.average ?? 0)" />
            <StatCard label="Pendiente de registrar" :value="formatMoney(summary.pending_total ?? 0)" />
        </div>

        <div v-if="pendingIncome.length" class="mt-6">
            <AppCard title="Pendientes de registrar ingreso" :subtitle="`${summary.pending_count ?? pendingIncome.length} citas completadas sin monto registrado`">
                <div class="divide-y divide-zinc-100">
                    <div v-for="row in pendingIncome" :key="row.id" class="flex flex-wrap items-center justify-between gap-3 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-ink">{{ row.client }} <span class="text-xs font-normal text-ash">· {{ row.service }}</span></p>
                            <p class="text-xs text-ash">{{ row.barber }} · {{ formatDate(row.starts_at) }} · {{ row.code }}</p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="text-sm font-semibold text-ink">{{ formatMoney(row.price) }}</span>
                            <Link :href="`/admin/calendario?view=day&date=${row.starts_at.slice(0, 10)}`" class="rounded-lg border border-zinc-300 px-2.5 py-1.5 text-xs font-semibold text-zinc-600 hover:bg-zinc-50">Registrar</Link>
                        </div>
                    </div>
                </div>
            </AppCard>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <AppCard title="Ingresos por día" subtitle="Citas completadas">
                    <div v-if="daily.length === 0">
                        <EmptyState title="Sin datos en el periodo" />
                    </div>
                    <div v-else class="flex h-56 items-end gap-1">
                        <div
                            v-for="day in daily"
                            :key="day.date"
                            class="group flex flex-1 flex-col items-center justify-end gap-1"
                            :title="`${day.label}: ${formatMoney(day.revenue)}`"
                        >
                            <span class="text-[9px] font-medium text-zinc-400 opacity-0 transition group-hover:opacity-100">{{ formatMoney(day.revenue) }}</span>
                            <div class="w-full rounded-t-md bg-zinc-200 transition group-hover:bg-ink" :style="{ height: `${Math.max(3, (day.revenue / maxRevenue) * 100)}%` }" />
                            <span class="text-[8px] text-zinc-400">{{ day.label }}</span>
                        </div>
                    </div>
                </AppCard>
            </div>

            <AppCard title="Citas por estado">
                <div class="space-y-3">
                    <div v-for="(label, key) in statusLabels" :key="key" class="flex items-center justify-between text-sm">
                        <span class="text-ash">{{ label }}</span>
                        <span class="font-semibold text-ink">{{ statusBreakdown[key] ?? 0 }}</span>
                    </div>
                </div>
            </AppCard>
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <AppCard title="Ingresos por servicio">
                <div v-if="byService.length === 0" class="text-sm text-ash">Sin datos.</div>
                <div v-else class="space-y-3">
                    <div v-for="row in byService" :key="row.name" class="flex items-center justify-between border-b border-zinc-50 pb-2 last:border-0">
                        <div>
                            <p class="text-sm font-medium text-ink">{{ row.name }}</p>
                            <p class="text-xs text-ash">{{ row.count }} citas</p>
                        </div>
                        <span class="text-sm font-semibold text-ink">{{ formatMoney(row.revenue) }}</span>
                    </div>
                </div>
            </AppCard>

            <AppCard title="Ingresos por barbero">
                <div v-if="byBarber.length === 0" class="text-sm text-ash">Sin datos.</div>
                <div v-else class="space-y-3">
                    <div v-for="row in byBarber" :key="row.name" class="flex items-center justify-between border-b border-zinc-50 pb-2 last:border-0">
                        <div>
                            <p class="text-sm font-medium text-ink">{{ row.name }}</p>
                            <p class="text-xs text-ash">{{ row.count }} citas</p>
                        </div>
                        <span class="text-sm font-semibold text-ink">{{ formatMoney(row.revenue) }}</span>
                    </div>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>

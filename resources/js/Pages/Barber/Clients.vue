<script setup>
import { computed, ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import Avatar from '../../Components/Avatar.vue';
import EmptyState from '../../Components/EmptyState.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import { formatDate, formatMoney } from '../../utils/format';

const props = defineProps({
    clients: { type: Array, default: () => [] },
});

const search = ref('');
const expanded = ref(null);

const filtered = computed(() => {
    const term = search.value.trim().toLowerCase();
    if (!term) return props.clients;
    return props.clients.filter(
        (c) =>
            c.name?.toLowerCase().includes(term) ||
            c.email?.toLowerCase().includes(term) ||
            c.phone?.toLowerCase().includes(term),
    );
});

const totals = computed(() => ({
    clients: props.clients.length,
    repeat: props.clients.filter((c) => c.visits > 1).length,
    revenue: props.clients.reduce((sum, c) => sum + c.total, 0),
}));

function toggle(client) {
    expanded.value = expanded.value === client.email ? null : client.email;
}
</script>

<template>
    <AppLayout title="Mis clientes" subtitle="Historial de clientes que has atendido">
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-ash">Clientes</p>
                <p class="mt-2 text-2xl font-semibold text-ink">{{ totals.clients }}</p>
            </div>
            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-ash">Recurrentes</p>
                <p class="mt-2 text-2xl font-semibold text-ink">{{ totals.repeat }}</p>
            </div>
            <div class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-ash">Ingresos generados</p>
                <p class="mt-2 text-2xl font-semibold text-ink">{{ formatMoney(totals.revenue) }}</p>
            </div>
        </div>

        <div class="mt-6">
            <AppCard title="Clientes" subtitle="Toca un cliente para ver su historial">
                <template #actions>
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Buscar cliente..."
                        class="rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none"
                    />
                </template>

                <div v-if="filtered.length === 0">
                    <EmptyState title="Sin clientes" description="Aún no tienes clientes registrados." />
                </div>

                <div v-else class="divide-y divide-zinc-100">
                    <div v-for="client in filtered" :key="client.email || client.name">
                        <button class="flex w-full items-center justify-between gap-3 py-3 text-left" @click="toggle(client)">
                            <div class="flex min-w-0 items-center gap-3">
                                <Avatar :name="client.name" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-ink">{{ client.name }}</p>
                                    <p class="truncate text-xs text-ash">{{ client.phone || client.email || 'Sin contacto' }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-4 text-right">
                                <div class="hidden sm:block">
                                    <p class="text-xs text-ash">Visitas</p>
                                    <p class="text-sm font-semibold text-ink">{{ client.visits }}</p>
                                </div>
                                <div class="hidden sm:block">
                                    <p class="text-xs text-ash">Total</p>
                                    <p class="text-sm font-semibold text-ink">{{ formatMoney(client.total) }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-ash">Última</p>
                                    <p class="text-sm text-ink">{{ formatDate(client.last_visit) }}</p>
                                </div>
                            </div>
                        </button>

                        <div v-if="expanded === (client.email || client.name)" class="pb-4">
                            <div class="rounded-xl bg-zinc-50 p-4">
                                <div v-if="client.next_visit" class="mb-3 rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-700">
                                    Próxima cita: {{ formatDate(client.next_visit) }}
                                </div>
                                <div class="space-y-2">
                                    <div v-for="appointment in client.appointments" :key="appointment.id" class="flex items-center justify-between gap-2 text-sm">
                                        <div>
                                            <p class="font-medium text-ink">{{ appointment.service }}</p>
                                            <p class="text-xs text-ash">{{ formatDate(appointment.starts_at) }} · {{ appointment.code }}</p>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <StatusBadge :status="appointment.status" :label="appointment.status_label" />
                                            <span class="text-sm font-medium text-ink">{{ formatMoney(appointment.price) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </AppCard>
        </div>
    </AppLayout>
</template>

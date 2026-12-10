<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import AppButton from '../../Components/AppButton.vue';
import Avatar from '../../Components/Avatar.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Modal from '../../Components/Modal.vue';
import { formatDate, formatMoney } from '../../utils/format';

const props = defineProps({
    clients: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.q ?? '');
const editingClient = ref(null);
const editForm = useForm({
    name: '',
    email: '',
    phone: '',
    is_active: true,
});

function apply() {
    router.get('/admin/clientes', search.value ? { q: search.value } : {}, { preserveState: true, preserveScroll: true, replace: true });
}

function openEdit(client) {
    editingClient.value = client;
    editForm.name = client.name;
    editForm.email = client.email;
    editForm.phone = client.phone ?? '';
    editForm.is_active = client.is_active;
    editForm.clearErrors();
}

function saveClient() {
    editForm.patch(`/admin/clientes/${editingClient.value.id}`, {
        preserveScroll: true,
        onSuccess: () => (editingClient.value = null),
    });
}

function deleteClient(client) {
    const action = client.appointments_count > 0
        ? 'desactivar el acceso del cliente para conservar su historial'
        : 'eliminar al cliente';

    if (!confirm(`¿Deseas ${action} (${client.name})?`)) return;
    router.delete(`/admin/clientes/${client.id}`, { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Clientes" subtitle="Administra la base de clientes">
        <AppCard>
            <div class="flex flex-wrap items-center gap-2">
                <input
                    v-model="search"
                    type="search"
                    placeholder="Buscar por nombre, correo o teléfono..."
                    class="w-full max-w-sm rounded-lg border border-zinc-300 px-3 py-2 text-sm focus:border-ink focus:outline-none"
                    @keyup.enter="apply"
                />
                <AppButton size="sm" @click="apply">Buscar</AppButton>
                <AppButton v-if="search" size="sm" variant="ghost" @click="search = ''; apply()">Limpiar</AppButton>
            </div>
        </AppCard>

        <div class="mt-6">
            <AppCard :padding="false">
                <div v-if="clients.data.length === 0">
                    <EmptyState title="Sin clientes" description="No se encontraron clientes." />
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-zinc-100 bg-zinc-50 text-left text-xs uppercase tracking-wide text-zinc-400">
                                <th class="px-4 py-3 font-medium">Cliente</th>
                                <th class="px-4 py-3 font-medium">Contacto</th>
                                <th class="px-4 py-3 font-medium">Citas</th>
                                <th class="px-4 py-3 font-medium">Última visita</th>
                                <th class="px-4 py-3 font-medium">Ingresos</th>
                                <th class="px-4 py-3 text-right font-medium">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="client in clients.data" :key="client.id" class="border-b border-zinc-50 last:border-0 hover:bg-zinc-50/60">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <Avatar :name="client.name" size="sm" />
                                        <div>
                                            <p class="font-medium text-ink">{{ client.name }}</p>
                                            <span
                                                class="text-[10px] font-semibold uppercase"
                                                :class="client.is_active ? 'text-emerald-600' : 'text-zinc-400'"
                                            >{{ client.is_active ? 'Activo' : 'Inactivo' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-zinc-600">
                                    {{ client.email }}
                                    <span class="block text-xs text-zinc-400">{{ client.phone || 'Sin teléfono' }}</span>
                                </td>
                                <td class="px-4 py-3 font-medium text-ink">{{ client.appointments_count }}</td>
                                <td class="px-4 py-3 text-zinc-600">{{ client.last_visit ? formatDate(client.last_visit) : '—' }}</td>
                                <td class="px-4 py-3 font-medium text-ink">{{ formatMoney(client.revenue) }}</td>
                                <td class="px-4 py-3 text-right">
                                    <div class="flex justify-end gap-1.5">
                                        <Link :href="`/admin/clientes/${client.id}`" class="inline-flex items-center rounded-lg border border-zinc-300 px-2.5 py-1.5 text-xs font-semibold text-zinc-600 hover:bg-zinc-50">
                                            Ver
                                        </Link>
                                        <button type="button" class="rounded-lg border border-zinc-300 px-2.5 py-1.5 text-xs font-semibold text-zinc-600 hover:bg-zinc-50" @click="openEdit(client)">
                                            Editar
                                        </button>
                                        <button type="button" class="rounded-lg border border-red-200 px-2.5 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50" @click="deleteClient(client)">
                                            {{ client.appointments_count > 0 ? 'Desactivar' : 'Eliminar' }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="clients.data.length" class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-100 px-4 py-3">
                    <p class="text-xs text-ash">Mostrando {{ clients.from }}–{{ clients.to }} de {{ clients.total }}</p>
                    <div class="flex flex-wrap gap-1">
                        <template v-for="(link, index) in clients.links" :key="index">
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

        <Modal :show="!!editingClient" title="Editar cliente" max-width="md" @close="editingClient = null">
            <form v-if="editingClient" class="space-y-4" @submit.prevent="saveClient">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nombre</label>
                    <input v-model="editForm.name" type="text" required maxlength="120" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    <p v-if="editForm.errors.name" class="mt-1 text-xs text-red-600">{{ editForm.errors.name }}</p>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Correo</label>
                    <input v-model="editForm.email" type="email" required maxlength="180" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    <p v-if="editForm.errors.email" class="mt-1 text-xs text-red-600">{{ editForm.errors.email }}</p>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Teléfono</label>
                    <input v-model="editForm.phone" type="tel" maxlength="30" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    <p v-if="editForm.errors.phone" class="mt-1 text-xs text-red-600">{{ editForm.errors.phone }}</p>
                </div>
                <label class="flex items-center gap-2 text-sm text-zinc-700">
                    <input v-model="editForm.is_active" type="checkbox" class="rounded border-zinc-300 text-ink focus:ring-ink" />
                    Cuenta activa
                </label>
                <div class="flex justify-end gap-2 border-t border-zinc-100 pt-4">
                    <AppButton type="button" variant="ghost" @click="editingClient = null">Cancelar</AppButton>
                    <AppButton type="submit" :disabled="editForm.processing">Guardar cambios</AppButton>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>

<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import AppButton from '../../Components/AppButton.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Modal from '../../Components/Modal.vue';
import Icon from '../../Components/Icon.vue';
import { formatMoney } from '../../utils/format';

const props = defineProps({
    services: { type: Array, default: () => [] },
});

const modalOpen = ref(false);
const editing = ref(null);

const form = useForm({
    name: '',
    description: '',
    duration: 30,
    price: 0,
    is_active: true,
    sort_order: 0,
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    form.duration = 30;
    form.price = 0;
    form.sort_order = props.services.length + 1;
    modalOpen.value = true;
}

function openEdit(service) {
    editing.value = service;
    form.clearErrors();
    form.name = service.name;
    form.description = service.description ?? '';
    form.duration = service.duration;
    form.price = Number(service.price);
    form.is_active = !!service.is_active;
    form.sort_order = service.sort_order ?? 0;
    modalOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.patch(`/admin/servicios/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (modalOpen.value = false),
        });
    } else {
        form.post('/admin/servicios', {
            preserveScroll: true,
            onSuccess: () => (modalOpen.value = false),
        });
    }
}

function destroy(service) {
    if (!confirm(`¿Eliminar "${service.name}"? Si tiene citas, solo se desactivará.`)) return;
    router.delete(`/admin/servicios/${service.id}`, { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Servicios" subtitle="Administra servicios y precios">
        <div class="mb-4 flex justify-end">
            <AppButton size="sm" @click="openCreate">
                <Icon name="plus" :size="15" />
                Nuevo servicio
            </AppButton>
        </div>

        <div v-if="services.length === 0">
            <AppCard>
                <EmptyState title="Sin servicios" description="Crea tu primer servicio.">
                    <AppButton size="sm" @click="openCreate">Crear servicio</AppButton>
                </EmptyState>
            </AppCard>
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="service in services" :key="service.id" class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-sm font-semibold text-ink">{{ service.name }}</p>
                        <p class="mt-1 line-clamp-2 text-xs text-ash">{{ service.description }}</p>
                    </div>
                    <span
                        class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                        :class="service.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-500'"
                    >
                        {{ service.is_active ? 'Activo' : 'Inactivo' }}
                    </span>
                </div>

                <div class="mt-4 flex items-end justify-between">
                    <div>
                        <p class="text-2xl font-semibold text-ink">{{ formatMoney(service.price) }}</p>
                        <p class="text-xs text-ash">{{ service.duration }} minutos</p>
                    </div>
                    <div class="text-right text-[11px] text-ash">
                        <p>{{ service.appointments_count }} citas</p>
                        <p>{{ service.barbers_count }} barberos</p>
                    </div>
                </div>

                <div class="mt-4 flex gap-2">
                    <AppButton variant="secondary" size="sm" block @click="openEdit(service)">Editar</AppButton>
                    <button class="rounded-xl border border-red-200 px-3 text-red-600 transition hover:bg-red-50" @click="destroy(service)">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M19 7l-.9 12A2 2 0 0116.1 21H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6M9 7V4h6v3M4 7h16" /></svg>
                    </button>
                </div>
            </div>
        </div>

        <Modal :show="modalOpen" :title="editing ? `Editar ${editing.name}` : 'Nuevo servicio'" max-width="lg" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nombre</label>
                    <input v-model="form.name" type="text" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">{{ form.errors.name }}</p>
                </div>
                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Descripción</label>
                    <textarea v-model="form.description" rows="2" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Duración (min)</label>
                        <input v-model.number="form.duration" type="number" min="5" max="480" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                        <p v-if="form.errors.duration" class="mt-1 text-xs text-red-600">{{ form.errors.duration }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Precio</label>
                        <input v-model.number="form.price" type="number" min="0" step="0.01" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                        <p v-if="form.errors.price" class="mt-1 text-xs text-red-600">{{ form.errors.price }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Orden</label>
                        <input v-model.number="form.sort_order" type="number" min="0" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-zinc-600">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-zinc-300 text-ink focus:ring-ink" />
                    Servicio activo (visible para reservar)
                </label>
                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" size="sm" @click="modalOpen = false">Cancelar</AppButton>
                    <AppButton type="submit" size="sm" :loading="form.processing">{{ editing ? 'Guardar cambios' : 'Crear servicio' }}</AppButton>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>

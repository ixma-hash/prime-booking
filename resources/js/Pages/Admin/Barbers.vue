<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import AppButton from '../../Components/AppButton.vue';
import Avatar from '../../Components/Avatar.vue';
import EmptyState from '../../Components/EmptyState.vue';
import Modal from '../../Components/Modal.vue';
import Icon from '../../Components/Icon.vue';

const props = defineProps({
    barbers: { type: Array, default: () => [] },
    services: { type: Array, default: () => [] },
});

const modalOpen = ref(false);
const editing = ref(null);

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
    bio: '',
    specialty: '',
    avatar_color: '#0a0a0a',
    slot_interval: 15,
    is_active: true,
    service_ids: [],
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    form.slot_interval = 15;
    form.avatar_color = '#0a0a0a';
    form.service_ids = [];
    modalOpen.value = true;
}

function openEdit(barber) {
    editing.value = barber;
    form.clearErrors();
    form.name = barber.name;
    form.email = barber.email;
    form.phone = barber.phone ?? '';
    form.password = '';
    form.password_confirmation = '';
    form.bio = barber.bio ?? '';
    form.specialty = barber.specialty ?? '';
    form.avatar_color = barber.avatar_color ?? '#0a0a0a';
    form.slot_interval = barber.slot_interval ?? 15;
    form.is_active = !!barber.is_active;
    form.service_ids = [...(barber.service_ids ?? [])];
    modalOpen.value = true;
}

function submit() {
    if (editing.value) {
        form.patch(`/admin/barberos/${editing.value.id}`, {
            preserveScroll: true,
            onSuccess: () => (modalOpen.value = false),
        });
    } else {
        form.post('/admin/barberos', {
            preserveScroll: true,
            onSuccess: () => (modalOpen.value = false),
        });
    }
}

function destroy(barber) {
    if (!confirm(`¿Eliminar a ${barber.name}? Si tiene citas, solo se desactivará.`)) return;
    router.delete(`/admin/barberos/${barber.id}`, { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Barberos" subtitle="Gestiona el equipo de la barbería">
        <div class="mb-4 flex justify-end">
            <AppButton size="sm" @click="openCreate">
                <Icon name="plus" :size="15" />
                Nuevo barbero
            </AppButton>
        </div>

        <div v-if="barbers.length === 0">
            <AppCard>
                <EmptyState title="Sin barberos" description="Agrega el primer barbero para comenzar.">
                    <AppButton size="sm" @click="openCreate">Crear barbero</AppButton>
                </EmptyState>
            </AppCard>
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div v-for="barber in barbers" :key="barber.id" class="rounded-2xl border border-zinc-200/80 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <Avatar :name="barber.name" :color="barber.avatar_color || '#0a0a0a'" size="lg" />
                        <div>
                            <p class="text-sm font-semibold text-ink">{{ barber.name }}</p>
                            <p class="text-xs uppercase tracking-wide text-zinc-400">{{ barber.specialty }}</p>
                        </div>
                    </div>
                    <span
                        class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                        :class="barber.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-500'"
                    >
                        {{ barber.is_active ? 'Activo' : 'Inactivo' }}
                    </span>
                </div>

                <p class="mt-3 line-clamp-2 text-xs text-ash">{{ barber.bio }}</p>
                <p class="mt-2 text-xs text-zinc-500">{{ barber.email }}<span class="block">{{ barber.phone || 'Sin teléfono' }}</span></p>

                <div class="mt-3 flex flex-wrap gap-1.5">
                    <span v-for="serviceId in barber.service_ids" :key="serviceId" class="rounded-full bg-zinc-100 px-2 py-0.5 text-[10px] font-medium text-zinc-600">
                        {{ services.find((s) => s.id === serviceId)?.name }}
                    </span>
                </div>

                <dl class="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-zinc-50 p-3 text-center">
                    <div>
                        <dt class="text-[10px] uppercase text-zinc-400">Citas</dt>
                        <dd class="text-sm font-semibold text-ink">{{ barber.appointments_count }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] uppercase text-zinc-400">Completas</dt>
                        <dd class="text-sm font-semibold text-ink">{{ barber.completed_count }}</dd>
                    </div>
                    <div>
                        <dt class="text-[10px] uppercase text-zinc-400">Bloques</dt>
                        <dd class="text-sm font-semibold text-ink">{{ barber.schedules_count }}</dd>
                    </div>
                </dl>

                <div class="mt-4 flex gap-2">
                    <AppButton variant="secondary" size="sm" block @click="openEdit(barber)">Editar</AppButton>
                    <button class="rounded-xl border border-red-200 px-3 text-red-600 transition hover:bg-red-50" @click="destroy(barber)">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M19 7l-.9 12A2 2 0 0116.1 21H7.9a2 2 0 01-2-1.9L5 7m5 4v6m4-6v6M9 7V4h6v3M4 7h16" /></svg>
                    </button>
                </div>
            </div>
        </div>

        <Modal :show="modalOpen" :title="editing ? `Editar ${editing.name}` : 'Nuevo barbero'" max-width="2xl" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nombre</label>
                        <input v-model="form.name" type="text" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">{{ form.errors.name }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Correo</label>
                        <input v-model="form.email" type="email" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Teléfono</label>
                        <input v-model="form.phone" type="text" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Especialidad</label>
                        <input v-model="form.specialty" type="text" placeholder="Fade, barba, color..." class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">
                            Contraseña {{ editing ? '(dejar vacío para mantener)' : '' }}
                        </label>
                        <input v-model="form.password" type="password" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                        <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Confirmar contraseña</label>
                        <input v-model="form.password_confirmation" type="password" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Biografía</label>
                        <textarea v-model="form.bio" rows="2" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Color de avatar</label>
                        <input v-model="form.avatar_color" type="color" class="mt-1.5 h-11 w-full rounded-xl border border-zinc-300 px-1.5 py-1" />
                    </div>
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Intervalo de citas (min)</label>
                        <input v-model.number="form.slot_interval" type="number" min="5" max="120" step="5" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                    </div>
                </div>

                <div>
                    <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Servicios que ofrece</label>
                    <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                        <label v-for="service in services" :key="service.id" class="flex items-center gap-2 rounded-lg border border-zinc-200 px-3 py-2 text-sm">
                            <input v-model="form.service_ids" type="checkbox" :value="service.id" class="h-4 w-4 rounded border-zinc-300 text-ink focus:ring-ink" />
                            {{ service.name }}
                        </label>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm text-zinc-600">
                    <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-zinc-300 text-ink focus:ring-ink" />
                    Barbero activo (recibe reservas)
                </label>

                <div class="flex justify-end gap-2">
                    <AppButton variant="secondary" size="sm" @click="modalOpen = false">Cancelar</AppButton>
                    <AppButton type="submit" size="sm" :loading="form.processing">{{ editing ? 'Guardar cambios' : 'Crear barbero' }}</AppButton>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>

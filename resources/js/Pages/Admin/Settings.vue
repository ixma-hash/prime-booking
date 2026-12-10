<script setup>
import { useForm } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import AppCard from '../../Components/AppCard.vue';
import AppButton from '../../Components/AppButton.vue';
import Icon from '../../Components/Icon.vue';

const props = defineProps({
    settings: { type: Object, default: () => ({}) },
});

const form = useForm({
    business_name: props.settings.business_name ?? '',
    business_tagline: props.settings.business_tagline ?? '',
    business_address: props.settings.business_address ?? '',
    business_phone: props.settings.business_phone ?? '',
    whatsapp_number: props.settings.whatsapp_number ?? '',
    booking_lead_minutes: Number(props.settings.booking_lead_minutes ?? 60),
    auto_confirm: String(props.settings.auto_confirm ?? '1') === '1',
    auto_complete: String(props.settings.auto_complete ?? '1') === '1',
    max_days_ahead: Number(props.settings.max_days_ahead ?? 60),
});

function submit() {
    form.post('/admin/configuracion', { preserveScroll: true });
}
</script>

<template>
    <AppLayout title="Configuración" subtitle="Ajustes generales del negocio y reservas">
        <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
            <div class="space-y-6 lg:col-span-2">
                <AppCard title="Información del negocio">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nombre</label>
                            <input v-model="form.business_name" type="text" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                            <p v-if="form.errors.business_name" class="mt-1 text-xs text-red-600">{{ form.errors.business_name }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Eslogan</label>
                            <input v-model="form.business_tagline" type="text" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Dirección</label>
                            <input v-model="form.business_address" type="text" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Teléfono</label>
                            <input v-model="form.business_phone" type="text" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">WhatsApp (con código de país)</label>
                            <input v-model="form.whatsapp_number" type="text" placeholder="+5215550000000" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                        </div>
                    </div>
                </AppCard>

                <AppCard title="Reglas de reserva">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Anticipación mínima (min)</label>
                            <input v-model.number="form.booking_lead_minutes" type="number" min="0" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                            <p class="mt-1 text-xs text-ash">Tiempo mínimo antes de una cita para poder reservar.</p>
                            <p v-if="form.errors.booking_lead_minutes" class="mt-1 text-xs text-red-600">{{ form.errors.booking_lead_minutes }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Días máximos de anticipación</label>
                            <input v-model.number="form.max_days_ahead" type="number" min="1" max="365" class="mt-1.5 w-full rounded-xl border border-zinc-300 px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none" />
                            <p v-if="form.errors.max_days_ahead" class="mt-1 text-xs text-red-600">{{ form.errors.max_days_ahead }}</p>
                        </div>
                    </div>
                    <label class="mt-4 flex items-start gap-2 rounded-xl bg-zinc-50 p-3 text-sm text-zinc-600">
                        <input v-model="form.auto_confirm" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-zinc-300 text-ink focus:ring-ink" />
                        <span>
                            <span class="font-medium text-ink">Confirmar citas automáticamente</span>
                            <span class="block text-xs text-ash">Si se desactiva, las reservas quedan pendientes de aprobación.</span>
                        </span>
                    </label>
                    <label class="mt-2 flex items-start gap-2 rounded-xl bg-zinc-50 p-3 text-sm text-zinc-600">
                        <input v-model="form.auto_complete" type="checkbox" class="mt-0.5 h-4 w-4 rounded border-zinc-300 text-ink focus:ring-ink" />
                        <span>
                            <span class="font-medium text-ink">Completar citas al terminar su hora</span>
                            <span class="block text-xs text-ash">Al pasar la hora de fin, las citas confirmadas se marcan como completadas automáticamente.</span>
                        </span>
                    </label>
                </AppCard>

                <div class="flex justify-end">
                    <AppButton type="submit" :loading="form.processing">Guardar configuración</AppButton>
                </div>
            </div>

            <div class="space-y-6">
                <AppCard title="Integración WhatsApp">
                    <div class="flex items-start gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                            <Icon name="whatsapp" :size="22" />
                        </span>
                        <div class="text-sm text-ash">
                            <p class="font-medium text-ink">Preparado para WhatsApp</p>
                            <p class="mt-1 text-xs leading-relaxed">
                                Cada cita genera un enlace de WhatsApp con un mensaje prellenado. Configura tu número arriba para activar los botones de contacto y confirmación.
                            </p>
                            <p class="mt-2 text-xs">
                                Número actual:
                                <span class="font-semibold text-ink">{{ form.whatsapp_number || 'No configurado' }}</span>
                            </p>
                        </div>
                    </div>
                </AppCard>

                <AppCard title="Notificaciones">
                    <ul class="space-y-2 text-xs text-ash">
                        <li class="flex items-start gap-2"><Icon name="check" :size="15" class="mt-0.5 text-emerald-500" /> Notificaciones internas al reservar.</li>
                        <li class="flex items-start gap-2"><Icon name="check" :size="15" class="mt-0.5 text-emerald-500" /> Aviso al barbero y al administrador.</li>
                        <li class="flex items-start gap-2"><Icon name="check" :size="15" class="mt-0.5 text-emerald-500" /> Registro de mensajes WhatsApp en logs.</li>
                    </ul>
                </AppCard>
            </div>
        </form>
    </AppLayout>
</template>

<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import GuestLayout from '../../Layouts/GuestLayout.vue';
import Icon from '../../Components/Icon.vue';

const props = defineProps({
    status: { type: String, default: null },
    portal: { type: String, default: 'client' },
});

const isStaff = computed(() => props.portal === 'staff');

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const isDev = import.meta.env.DEV;

function submit() {
    form.post(isStaff.value ? '/acceso' : '/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <GuestLayout>
        <div class="mx-auto grid w-full max-w-5xl items-center gap-10 px-4 py-12 sm:px-6 lg:grid-cols-2 lg:py-20">
            <div class="hidden lg:block">
                <span class="inline-flex items-center gap-2 rounded-full border border-zinc-300 bg-white px-3 py-1 text-xs font-medium text-zinc-600">
                    {{ isStaff ? 'Área del personal' : 'Prime Booking' }}
                </span>
                <h1 class="mt-5 text-4xl font-semibold leading-tight tracking-tight text-ink">
                    <template v-if="isStaff">Tu agenda,<br />siempre en orden.</template>
                    <template v-else>Tu estilo,<br />a un clic.</template>
                </h1>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-zinc-600">
                    <template v-if="isStaff">
                        Gestiona tus citas, tu disponibilidad y a tus clientes desde un solo lugar.
                    </template>
                    <template v-else>
                        Entra para reservar más rápido, ver tus próximas citas y administrar tu perfil.
                    </template>
                </p>
                <ul class="mt-8 space-y-3 text-sm text-zinc-600">
                    <template v-if="isStaff">
                        <li class="flex items-center gap-2"><Icon name="check" :size="16" /> Agenda independiente por barbero</li>
                        <li class="flex items-center gap-2"><Icon name="check" :size="16" /> Control total para administradores</li>
                        <li class="flex items-center gap-2"><Icon name="check" :size="16" /> Historial y estadísticas</li>
                    </template>
                    <template v-else>
                        <li class="flex items-center gap-2"><Icon name="check" :size="16" /> Reserva sin llamadas</li>
                        <li class="flex items-center gap-2"><Icon name="check" :size="16" /> Consulta y cancela tus citas</li>
                        <li class="flex items-center gap-2"><Icon name="check" :size="16" /> Tu barbero favorito, siempre a mano</li>
                    </template>
                </ul>
            </div>

            <div class="mx-auto w-full max-w-md rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-sm sm:p-8">
                <h2 class="text-xl font-semibold tracking-tight text-ink">
                    {{ isStaff ? 'Acceso del personal' : 'Iniciar sesión' }}
                </h2>
                <p class="mt-1 text-sm text-ash">
                    {{ isStaff ? 'Entra al panel de barberos o administración.' : 'Accede a tu cuenta de cliente.' }}
                </p>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Correo electrónico</label>
                        <input
                            v-model="form.email"
                            type="email"
                            autocomplete="email"
                            class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                            placeholder="tu@correo.com"
                        />
                        <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Contraseña</label>
                        <input
                            v-model="form.password"
                            type="password"
                            autocomplete="current-password"
                            class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                            placeholder="••••••••"
                        />
                        <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>
                    </div>

                    <label class="flex items-center gap-2 text-sm text-zinc-600">
                        <input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-zinc-300 text-ink focus:ring-ink" />
                        Recordarme
                    </label>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-ink px-4 py-3 text-sm font-semibold text-white transition hover:bg-zinc-800 disabled:opacity-50"
                        :disabled="form.processing"
                    >
                        Entrar
                    </button>
                </form>

                <p v-if="!isStaff" class="mt-5 text-center text-sm text-ash">
                    ¿No tienes cuenta?
                    <Link href="/registro" class="font-semibold text-ink underline-offset-2 hover:underline">Crear una cuenta</Link>
                </p>

                <p v-if="isStaff" class="mt-5 text-center text-sm text-ash">
                    ¿Eres cliente?
                    <Link href="/login" class="font-semibold text-ink underline-offset-2 hover:underline">Inicia sesión aquí</Link>
                </p>

                <div v-if="isDev" class="mt-6 rounded-xl bg-zinc-50 p-3 text-xs text-ash">
                    <p class="font-semibold text-zinc-600">Acceso de demostración</p>
                    <template v-if="isStaff">
                        <p class="mt-1">Admin: admin@primebooking.test · pass: password</p>
                        <p>Barbero: carlos@primebooking.test · pass: password</p>
                    </template>
                    <p v-else class="mt-1">Cliente: cliente@primebooking.test · pass: password</p>
                </div>
            </div>
        </div>
    </GuestLayout>
</template>

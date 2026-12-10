<script setup>
import { Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue';
import Icon from '../../Components/Icon.vue';

const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/registro', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <GuestLayout>
        <div class="mx-auto grid w-full max-w-5xl items-center gap-10 px-4 py-12 sm:px-6 lg:grid-cols-2 lg:py-20">
            <div class="hidden lg:block">
                <span class="inline-flex items-center gap-2 rounded-full border border-zinc-300 bg-white px-3 py-1 text-xs font-medium text-zinc-600">
                    Prime Booking
                </span>
                <h1 class="mt-5 text-4xl font-semibold leading-tight tracking-tight text-ink">
                    Reserva más rápido.<br />Vuelve cuando quieras.
                </h1>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-zinc-600">
                    Crea tu cuenta para guardar tu barbero favorito, consultar tu historial y gestionar tus citas.
                </p>
                <ul class="mt-8 space-y-3 text-sm text-zinc-600">
                    <li class="flex items-center gap-2"><Icon name="check" :size="16" /> Historial de citas</li>
                    <li class="flex items-center gap-2"><Icon name="check" :size="16" /> Barbero favorito</li>
                    <li class="flex items-center gap-2"><Icon name="check" :size="16" /> Cancelar o solicitar cambios</li>
                </ul>
            </div>

            <div class="mx-auto w-full max-w-md rounded-2xl border border-zinc-200/80 bg-white p-6 shadow-sm sm:p-8">
                <h2 class="text-xl font-semibold tracking-tight text-ink">Crear cuenta</h2>
                <p class="mt-1 text-sm text-ash">Únete a Prime Booking como cliente.</p>

                <form class="mt-6 space-y-4" @submit.prevent="submit">
                    <div>
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Nombre completo</label>
                        <input
                            v-model="form.name"
                            type="text"
                            autocomplete="name"
                            class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                            placeholder="Tu nombre"
                        />
                        <p v-if="form.errors.name" class="mt-1 text-xs text-red-600">{{ form.errors.name }}</p>
                    </div>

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
                        <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Teléfono / WhatsApp (opcional)</label>
                        <input
                            v-model="form.phone"
                            type="text"
                            autocomplete="tel"
                            class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                            placeholder="+52 ..."
                        />
                        <p v-if="form.errors.phone" class="mt-1 text-xs text-red-600">{{ form.errors.phone }}</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Contraseña</label>
                            <input
                                v-model="form.password"
                                type="password"
                                autocomplete="new-password"
                                class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                                placeholder="Mín. 8 caracteres"
                            />
                            <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>
                        </div>
                        <div>
                            <label class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Confirmar</label>
                            <input
                                v-model="form.password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-2.5 text-sm focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
                                placeholder="Repite la contraseña"
                            />
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-ink px-4 py-3 text-sm font-semibold text-white transition hover:bg-zinc-800 disabled:opacity-50"
                        :disabled="form.processing"
                    >
                        Crear cuenta
                    </button>
                </form>

                <p class="mt-5 text-center text-sm text-ash">
                    ¿Ya tienes cuenta?
                    <Link href="/login" class="font-semibold text-ink underline-offset-2 hover:underline">Inicia sesión</Link>
                </p>
            </div>
        </div>
    </GuestLayout>
</template>

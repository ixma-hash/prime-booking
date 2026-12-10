<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Avatar from '../Components/Avatar.vue';
import Flash from '../Components/Flash.vue';
import Icon from '../Components/Icon.vue';

defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
});

const page = usePage();
const user = computed(() => page.props.auth?.user ?? {});
const notifications = computed(() => page.props.notifications ?? []);
const notificationsCount = computed(() => page.props.notificationsCount ?? 0);
const currentUrl = computed(() => page.url.split('?')[0]);

const sidebarOpen = ref(false);
const notificationsOpen = ref(false);
const userOpen = ref(false);

const roleLabels = {
    admin: 'Administrador',
    barber: 'Barbero',
    client: 'Cliente',
};

const nav = computed(() => {
    if (user.value.role === 'admin') {
        return [
            { label: 'Dashboard', href: '/admin', icon: 'dashboard', exact: true },
            { label: 'Calendario', href: '/admin/calendario', icon: 'calendar' },
            { label: 'Citas', href: '/admin/citas', icon: 'ticket' },
            { label: 'Solicitudes', href: '/admin/solicitudes', icon: 'clock' },
            { label: 'Barberos', href: '/admin/barberos', icon: 'scissors' },
            { label: 'Servicios', href: '/admin/servicios', icon: 'star' },
            { label: 'Clientes', href: '/admin/clientes', icon: 'users' },
            { label: 'Ingresos', href: '/admin/ingresos', icon: 'money' },
            { label: 'Configuración', href: '/admin/configuracion', icon: 'settings' },
        ];
    }

    if (user.value.role === 'barber') {
        return [
            { label: 'Mi agenda', href: '/barbero', icon: 'calendar', exact: true },
            { label: 'Disponibilidad', href: '/barbero/disponibilidad', icon: 'clock' },
            { label: 'Mis clientes', href: '/barbero/clientes', icon: 'users' },
        ];
    }

    return [
        { label: 'Mi cuenta', href: '/mi-cuenta', icon: 'user', exact: true },
    ];
});

function isActive(item) {
    if (item.exact) return currentUrl.value === item.href;
    return currentUrl.value === item.href || currentUrl.value.startsWith(item.href + '/');
}

function markAllRead() {
    router.post('/notificaciones/leer', {}, { preserveScroll: true });
}
</script>

<template>
    <div class="min-h-screen bg-[#f7f7f8]">
        <Flash />

        <!-- Sidebar -->
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-zinc-200/70 bg-white transition-transform duration-200"
        >
            <div class="flex h-16 items-center justify-between border-b border-zinc-100 px-5">
                <Link href="/" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-ink text-sm font-bold text-white">PB</span>
                    <span class="text-xs font-semibold tracking-[0.16em] text-ink">PRIME BOOKING</span>
                </Link>
                <button class="rounded-lg p-1.5 text-zinc-400 hover:bg-zinc-100 lg:hidden" @click="sidebarOpen = false">
                    <Icon name="logout" :size="18" />
                </button>
            </div>

            <div class="flex-1 overflow-y-auto px-3 py-4">
                <p class="px-3 pb-2 text-[10px] font-semibold uppercase tracking-widest text-zinc-400">
                    {{ roleLabels[user.role] }}
                </p>
                <nav class="flex flex-col gap-1">
                    <Link
                        v-for="item in nav"
                        :key="item.href"
                        :href="item.href"
                        prefetch="hover"
                        :class="isActive(item)
                            ? 'bg-ink text-white shadow-sm'
                            : 'text-zinc-600 hover:bg-zinc-100 hover:text-ink'"
                        class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                        @click="sidebarOpen = false"
                    >
                        <Icon :name="item.icon" :size="18" />
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="mt-6 rounded-xl border border-zinc-200 bg-zinc-50 p-3">
                    <p class="text-xs font-semibold text-ink">Reserva pública</p>
                    <p class="mt-1 text-xs text-ash">Comparte el enlace para recibir reservas.</p>
                    <Link
                        href="/reservar"
                        class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-ink underline-offset-2 hover:underline"
                    >
                        Abrir página de reservas
                        <Icon name="chevron" :size="14" />
                    </Link>
                </div>
            </div>

            <div class="border-t border-zinc-100 p-3">
                <Link
                    href="/logout"
                    method="post"
                    as="button"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-ink"
                >
                    <Icon name="logout" :size="18" />
                    Cerrar sesión
                </Link>
            </div>
        </aside>

        <div v-if="sidebarOpen" class="fixed inset-0 z-40 bg-black/30 lg:hidden" @click="sidebarOpen = false" />

        <!-- Content -->
        <div class="lg:pl-64">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-zinc-200/70 bg-white/85 px-4 backdrop-blur sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <button class="rounded-lg p-2 text-zinc-600 hover:bg-zinc-100 lg:hidden" @click="sidebarOpen = true">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="truncate text-base font-semibold tracking-tight text-ink">{{ title }}</h1>
                        <p v-if="subtitle" class="truncate text-xs text-ash">{{ subtitle }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5">
                    <!-- Notifications -->
                    <div class="relative">
                        <button
                            class="relative rounded-xl p-2 text-zinc-600 transition hover:bg-zinc-100"
                            @click="notificationsOpen = !notificationsOpen; userOpen = false"
                        >
                            <Icon name="bell" :size="20" />
                            <span
                                v-if="notificationsCount > 0"
                                class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-ink px-1 text-[10px] font-bold text-white"
                            >
                                {{ notificationsCount }}
                            </span>
                        </button>

                        <div
                            v-if="notificationsOpen"
                            class="absolute right-0 mt-2 w-80 overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-xl"
                        >
                            <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3">
                                <p class="text-sm font-semibold text-ink">Notificaciones</p>
                                <button
                                    v-if="notificationsCount > 0"
                                    class="text-xs font-medium text-ash hover:text-ink"
                                    @click="markAllRead"
                                >
                                    Marcar leídas
                                </button>
                            </div>
                            <div class="max-h-80 overflow-y-auto">
                                <div v-if="notifications.length === 0" class="px-4 py-8 text-center text-sm text-ash">
                                    Sin notificaciones nuevas.
                                </div>
                                <div
                                    v-for="n in notifications"
                                    :key="n.id"
                                    class="border-b border-zinc-50 px-4 py-3 last:border-0"
                                >
                                    <p class="text-xs font-semibold text-ink">{{ n.data.title }}</p>
                                    <p class="mt-0.5 text-xs text-zinc-600">{{ n.data.message }}</p>
                                    <p class="mt-1 text-[10px] uppercase tracking-wide text-zinc-400">{{ n.created_at }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- User -->
                    <div class="relative">
                        <button
                            class="flex items-center gap-2 rounded-xl py-1 pl-1 pr-2 transition hover:bg-zinc-100"
                            @click="userOpen = !userOpen; notificationsOpen = false"
                        >
                            <Avatar :name="user.name" :color="user.avatar_color || '#0a0a0a'" size="sm" />
                            <div class="hidden text-left sm:block">
                                <p class="max-w-[140px] truncate text-xs font-semibold text-ink">{{ user.name }}</p>
                                <p class="text-[10px] uppercase tracking-wide text-zinc-400">{{ roleLabels[user.role] }}</p>
                            </div>
                        </button>

                        <div
                            v-if="userOpen"
                            class="absolute right-0 mt-2 w-56 overflow-hidden rounded-2xl border border-zinc-200 bg-white py-1 shadow-xl"
                        >
                            <div class="border-b border-zinc-100 px-4 py-3">
                                <p class="truncate text-sm font-semibold text-ink">{{ user.name }}</p>
                                <p class="truncate text-xs text-ash">{{ user.email }}</p>
                            </div>
                            <Link
                                v-if="user.role === 'client'"
                                href="/mi-cuenta"
                                class="block px-4 py-2 text-sm text-zinc-600 hover:bg-zinc-50"
                            >
                                Mi cuenta
                            </Link>
                            <Link href="/" class="block px-4 py-2 text-sm text-zinc-600 hover:bg-zinc-50">Sitio público</Link>
                            <Link href="/logout" method="post" as="button" class="block w-full px-4 py-2 text-left text-sm text-red-600 hover:bg-red-50">
                                Cerrar sesión
                            </Link>
                        </div>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 lg:py-8">
                <slot />
            </main>
        </div>

        <div
            v-if="notificationsOpen || userOpen"
            class="fixed inset-0 z-20"
            @click="notificationsOpen = false; userOpen = false"
        />
    </div>
</template>

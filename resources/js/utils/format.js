export function formatMoney(value) {
    const number = Number(value ?? 0);
    return new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
    }).format(number);
}

export function formatDate(value, options = {}) {
    if (!value) return '';
    const date = new Date(value);
    return new Intl.DateTimeFormat('es-MX', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        ...options,
    }).format(date);
}

export function formatLongDate(value) {
    if (!value) return '';
    const date = new Date(value);
    return new Intl.DateTimeFormat('es-MX', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }).format(date);
}

export function formatTime(value) {
    if (!value) return '';
    const date = new Date(value);
    return new Intl.DateTimeFormat('es-MX', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(date);
}

export function formatDateTime(value) {
    if (!value) return '';
    return `${formatDate(value)} · ${formatTime(value)}`;
}

export function formatShortDate(value) {
    if (!value) return '';
    const date = new Date(value);
    return new Intl.DateTimeFormat('es-MX', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    }).format(date);
}

export function toDateInput(value) {
    if (!value) return '';
    const date = new Date(value);
    const offset = date.getTimezoneOffset();
    const local = new Date(date.getTime() - offset * 60 * 1000);
    return local.toISOString().slice(0, 10);
}

export function toTimeInput(value) {
    if (!value) return '';
    const date = new Date(value);
    return `${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;
}

export const statusStyles = {
    pending: 'bg-amber-50 text-amber-700 ring-amber-600/20',
    confirmed: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    completed: 'bg-zinc-900 text-white ring-zinc-900/10',
    cancelled: 'bg-red-50 text-red-700 ring-red-600/20',
    no_show: 'bg-zinc-100 text-zinc-500 ring-zinc-500/20',
};

export const statusLabels = {
    pending: 'Pendiente',
    confirmed: 'Confirmada',
    completed: 'Completada',
    cancelled: 'Cancelada',
    no_show: 'No asistió',
};

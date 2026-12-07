export function toDate(value) {
    if (!value) return null;
    if (value instanceof Date) return value;
    return new Date(value.replace(' ', 'T'));
}

export function formatDate(value, options = { weekday: 'long', day: 'numeric', month: 'long' }) {
    const d = toDate(value);
    return d ? d.toLocaleDateString('fr-FR', options) : '';
}

export function formatTime(value) {
    const d = toDate(value);
    return d ? d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }) : '';
}

export function formatDateTime(value) {
    return value ? `${formatDate(value, { weekday: 'short', day: 'numeric', month: 'short' })} à ${formatTime(value)}` : '—';
}

export function formatMoney(cents, currency = 'eur') {
    return new Intl.NumberFormat('fr-FR', { style: 'currency', currency: currency.toUpperCase() }).format(cents / 100);
}

export function formatPhone(phone) {
    if (!phone) return '';
    const fr = phone.replace(/^\+33/, '0');
    return /^0\d{9}$/.test(fr) ? fr.replace(/(\d{2})(?=\d)/g, '$1 ') : phone;
}

export function isoDay(date) {
    const d = toDate(date);
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

export const CLIENT_STATUSES = {
    to_call: { label: 'À appeler', short: 'Appel à faire', dot: 'bg-red-500', badge: 'bg-red-50 text-red-700 ring-red-200' },
    called: { label: 'Appelé · paiement en attente', short: 'À conclure', dot: 'bg-orange-400', badge: 'bg-orange-50 text-orange-700 ring-orange-200' },
    paid: { label: 'Payé · coaching actif', short: 'Payé', dot: 'bg-emerald-500', badge: 'bg-emerald-50 text-emerald-700 ring-emerald-200' },
};

export const SESSION_STATUSES = {
    planned: { label: 'Prévue', badge: 'bg-sky-50 text-sky-700 ring-sky-200' },
    done: { label: 'Terminée', badge: 'bg-gray-100 text-gray-600 ring-gray-200' },
    cancelled: { label: 'Annulée', badge: 'bg-red-50 text-red-600 ring-red-200' },
};

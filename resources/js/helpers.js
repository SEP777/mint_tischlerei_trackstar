import { Globe, Mail, MessageCircle, Phone, UserRound } from 'lucide-vue-next';

// Icons (Lucide) je Kanal, eingesetzt mit <component :is="channelIcons[key]" />
export const channelIcons = {
    telefon: Phone,
    email: Mail,
    website: Globe,
    whatsapp: MessageCircle,
    persoenlich: UserRound,
};

/** Tage von heute bis zum Datum (negativ = in der Vergangenheit). Datum kommt als "2026-12-18". */
export function daysUntil(dateString) {
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return Math.round((new Date(dateString + 'T00:00:00') - today) / 86400000);
}

/** Fälligkeit als lesbarer Text: "seit 2 Tagen", "gestern", "heute", "morgen", "Mo, 21.12." */
export function dueLabel(dateString) {
    const days = daysUntil(dateString);
    if (days < -1) return `seit ${-days} Tagen`;
    if (days === -1) return 'gestern';
    if (days === 0) return 'heute';
    if (days === 1) return 'morgen';
    return new Date(dateString + 'T00:00:00').toLocaleDateString('de-DE', { weekday: 'short', day: '2-digit', month: '2-digit' });
}

/** CSS-Klasse für die Fälligkeit: rot wenn überfällig, gelb wenn heute. */
export function dueClass(dateString) {
    const days = daysUntil(dateString);
    if (days < 0) return 'due-overdue';
    if (days === 0) return 'due-today';
    return '';
}

/** Datum in n Tagen als "2026-12-21" (für <input type="date">), in lokaler Zeit. */
export function dateInDays(days) {
    const date = new Date();
    date.setDate(date.getDate() + days);
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${date.getFullYear()}-${month}-${day}`;
}

/** Zeitpunkt lesbar, z. B. "20.12.2026, 15:42". */
export function formatDateTime(isoString) {
    return new Date(isoString).toLocaleString('de-DE', { dateStyle: 'medium', timeStyle: 'short' });
}

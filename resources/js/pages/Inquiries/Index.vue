<script setup>
import { ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import { channelIcons, dueLabel, dueClass, daysUntil } from '../../helpers.js';

const props = defineProps({
    inquiries: Array,
    filter: String,
    search: String,
    counts: Object,
    channels: Object,
    statuses: Object,
});

const tabs = [
    { key: 'offen', label: 'Alle offenen' },
    { key: 'meine', label: 'Meine' },
    { key: 'ueberfaellig', label: 'Überfällig', warn: true },
    { key: 'niemand', label: 'Niemand zuständig', warn: true },
    { key: 'erledigt', label: 'Erledigt' },
];

// Suche: kurz nach dem letzten Tastendruck neu laden.
const searchText = ref(props.search ?? '');
let timer;
watch(searchText, (value) => {
    clearTimeout(timer);
    timer = setTimeout(() => {
        router.get('/', { filter: props.filter, suche: value || undefined }, { preserveState: true, replace: true });
    }, 300);
});

const isOverdue = (inquiry) => inquiry.status !== 'erledigt' && daysUntil(inquiry.due_date) < 0;
const open = (inquiry) => router.visit(`/anfragen/${inquiry.id}`);
</script>

<template>
    <AppLayout>
        <nav class="tabs">
            <Link v-for="tab in tabs" :key="tab.key"
                  :href="`/?filter=${tab.key}`"
                  :class="['tab', { active: filter === tab.key, warn: tab.warn }]">
                {{ tab.label }}
                <span v-if="counts[tab.key] !== undefined" class="count">{{ counts[tab.key] }}</span>
            </Link>
        </nav>

        <input v-model="searchText" class="search" placeholder="Suchen: Name, Telefon, Ort, Stichwort …">

        <div v-if="inquiries.length === 0" class="empty">Keine Anfragen in dieser Ansicht. 👍</div>

        <!-- PC: Tabelle -->
        <table v-else>
            <thead>
                <tr>
                    <th>Kunde</th><th>Anliegen</th><th>Kanal</th><th>Zuständig</th>
                    <th>Nächster Schritt</th><th>Fällig</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="inquiry in inquiries" :key="inquiry.id" :class="{ overdue: isOverdue(inquiry) }" @click="open(inquiry)">
                    <td><b>{{ inquiry.customer_name }}</b><div class="sub">{{ inquiry.phone || inquiry.email }}</div></td>
                    <td>{{ inquiry.subject }}</td>
                    <td class="sub">{{ channelIcons[inquiry.channel] }} {{ channels[inquiry.channel] }}</td>
                    <td>
                        <span v-if="inquiry.employee">{{ inquiry.employee.name }}</span>
                        <span v-else class="nobody">– niemand –</span>
                    </td>
                    <td>{{ inquiry.next_step }}</td>
                    <td :class="dueClass(inquiry.due_date)">{{ dueLabel(inquiry.due_date) }}</td>
                    <td><span :class="['badge', `status-${inquiry.status}`]">{{ statuses[inquiry.status] }}</span></td>
                </tr>
            </tbody>
        </table>

        <!-- Handy: Karten -->
        <div class="cards">
            <Link v-for="inquiry in inquiries" :key="inquiry.id" :href="`/anfragen/${inquiry.id}`"
                  :class="['card', { overdue: isOverdue(inquiry) }]">
                <div class="top">
                    <b>{{ inquiry.customer_name }}</b>
                    <span :class="dueClass(inquiry.due_date)">{{ dueLabel(inquiry.due_date) }}</span>
                </div>
                <div class="sub">{{ inquiry.subject }} · {{ channelIcons[inquiry.channel] }}
                    · <span :class="{ nobody: !inquiry.employee }">{{ inquiry.employee?.name ?? 'niemand' }}</span></div>
                <div>→ {{ inquiry.next_step }}</div>
            </Link>
        </div>
    </AppLayout>
</template>

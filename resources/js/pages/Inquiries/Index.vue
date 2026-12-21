<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Check, CircleHelp, Pencil, Trash2 } from 'lucide-vue-next';
import AppLayout from '../../layouts/AppLayout.vue';
import { channelIcons, dueLabel, dueClass, daysUntil, formatDateTime } from '../../helpers.js';

const props = defineProps({
    inquiries: Array,
    filter: String,
    search: String,
    counts: Object,
    channels: Object,
});

const tabs = [
    { key: 'offen', label: 'Alle offenen' },
    { key: 'meine', label: 'Meine' },
    { key: 'ueberfaellig', label: 'Überfällig', warn: true },
    { key: 'niemand', label: 'Niemand zuständig', warn: true },
    { key: 'erledigt', label: 'Vergangene Aufträge' },
    { key: 'geloescht', label: 'Gelöscht' },
];

const showDeleted = computed(() => props.filter === 'geloescht');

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

// Löschen: Dialog mit Pflicht-Begründung. Der Server merkt sich, wer gelöscht hat.
const helpDialog = ref(null);
const deleteDialog = ref(null);
const toDelete = ref(null);
const deleteForm = useForm({ reason: '' });

function askDelete(inquiry) {
    toDelete.value = inquiry;
    deleteForm.reset();
    deleteForm.clearErrors();
    deleteDialog.value.showModal();
}

// Erledigen: Dialog fragt, was genau gemacht wurde (landet im Verlauf und unter „Vergangene Aufträge“).
const completeDialog = ref(null);
const toComplete = ref(null);
const completeForm = useForm({ note: '' });

function complete(inquiry) {
    toComplete.value = inquiry;
    completeForm.reset();
    completeForm.clearErrors();
    completeDialog.value.showModal();
}

const confirmComplete = () => completeForm.patch(`/anfragen/${toComplete.value.id}/erledigt`, {
    preserveScroll: true,
    onSuccess: () => completeDialog.value.close(),
});

const open = (inquiry) => router.visit(`/anfragen/${inquiry.id}/bearbeiten`);
const confirmDelete = () => deleteForm.delete(`/anfragen/${toDelete.value.id}`, {
    preserveScroll: true,
    onSuccess: () => deleteDialog.value.close(),
});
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
            <button class="icon-btn help-btn" title="Kurzanleitung" aria-label="Kurzanleitung" @click="helpDialog.showModal()"><CircleHelp :size="20" /></button>
        </nav>

        <input v-model="searchText" class="search" placeholder="Suchen: Name, Telefon, Ort, Stichwort …">

        <div v-if="inquiries.length === 0" class="empty">Keine Anfragen in dieser Ansicht.</div>

        <!-- Gelöscht: wer, wann, warum -->
        <template v-else-if="showDeleted">
            <table>
                <thead>
                    <tr><th>Kunde</th><th>Anliegen</th><th>Gelöscht von</th><th>Wann</th><th>Begründung</th></tr>
                </thead>
                <tbody>
                    <tr v-for="inquiry in inquiries" :key="inquiry.id">
                        <td><b>{{ inquiry.customer_name }}</b><div class="sub">{{ inquiry.phone || inquiry.email }}</div></td>
                        <td>{{ inquiry.subject }}</td>
                        <td>{{ inquiry.deleted_by_user?.name }}</td>
                        <td>{{ formatDateTime(inquiry.deleted_at) }}</td>
                        <td>{{ inquiry.deletion_reason }}</td>
                    </tr>
                </tbody>
            </table>
            <div class="cards">
                <div v-for="inquiry in inquiries" :key="inquiry.id" class="card">
                    <div class="top"><b>{{ inquiry.customer_name }}</b><span class="sub">{{ formatDateTime(inquiry.deleted_at) }}</span></div>
                    <div class="sub">{{ inquiry.subject }} · gelöscht von {{ inquiry.deleted_by_user?.name }}</div>
                    <div>„{{ inquiry.deletion_reason }}“</div>
                </div>
            </div>
        </template>

        <!-- PC: Tabelle -->
        <table v-else>
            <thead>
                <tr>
                    <th>Kunde</th><th>Anliegen</th><th>Kanal</th><th>Zuständig</th>
                    <th>Nächster Schritt</th><th>Fällig</th><th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="inquiry in inquiries" :key="inquiry.id" :class="['openable', { overdue: isOverdue(inquiry) }]"
                    title="Doppelklick zum Öffnen" @dblclick="open(inquiry)">
                    <td>
                        <b>{{ inquiry.customer_name }}</b>
                        <a v-if="inquiry.phone" :href="`tel:${inquiry.phone.replace(/\s/g, '')}`" class="sub contact">{{ inquiry.phone }}</a>
                        <a v-if="inquiry.email" :href="`mailto:${inquiry.email}`" class="sub contact">{{ inquiry.email }}</a>
                    </td>
                    <td>{{ inquiry.subject }}</td>
                    <td class="sub"><span class="with-icon"><component :is="channelIcons[inquiry.channel]" :size="15" /> {{ channels[inquiry.channel] }}</span></td>
                    <td>
                        <span v-if="inquiry.employee">{{ inquiry.employee.name }}</span>
                        <span v-else class="nobody">– niemand –</span>
                    </td>
                    <td v-if="inquiry.status === 'erledigt'">{{ inquiry.completion_note ?? inquiry.next_step }}</td>
                    <td v-else>{{ inquiry.next_step }}</td>
                    <td v-if="inquiry.status === 'erledigt'" class="sub">erledigt {{ formatDateTime(inquiry.updated_at) }}</td>
                    <td v-else :class="dueClass(inquiry.due_date)">{{ dueLabel(inquiry.due_date) }}</td>
                    <td><span class="row-actions">
                        <button v-if="inquiry.status !== 'erledigt'" class="icon-btn done" title="Als erledigt markieren" @click="complete(inquiry)"><Check :size="16" :stroke-width="2.5" /></button>
                        <Link :href="`/anfragen/${inquiry.id}/bearbeiten`" class="icon-btn" title="Anfrage bearbeiten"><Pencil :size="16" /></Link>
                        <button class="icon-btn" title="Anfrage löschen" @click="askDelete(inquiry)"><Trash2 :size="16" /></button>
                    </span></td>
                </tr>
            </tbody>
        </table>

        <!-- Handy: Karten -->
        <div v-if="!showDeleted" class="cards">
            <div v-for="inquiry in inquiries" :key="inquiry.id" :class="['card', 'openable', { overdue: isOverdue(inquiry) }]"
                 @dblclick="open(inquiry)">
                <div class="top">
                    <b>{{ inquiry.customer_name }}</b>
                    <span v-if="inquiry.status === 'erledigt'" class="sub">erledigt {{ formatDateTime(inquiry.updated_at) }}</span>
                    <span v-else :class="dueClass(inquiry.due_date)">{{ dueLabel(inquiry.due_date) }}</span>
                </div>
                <div class="sub">{{ inquiry.subject }} · <component :is="channelIcons[inquiry.channel]" :size="14" class="inline-icon" />
                    · <span :class="{ nobody: !inquiry.employee }">{{ inquiry.employee?.name ?? 'niemand' }}</span></div>
                <div class="bottom">
                    <span v-if="inquiry.status === 'erledigt'">{{ inquiry.completion_note ?? inquiry.next_step }}</span>
                    <span v-else>→ {{ inquiry.next_step }}</span>
                    <span class="row-actions">
                        <button v-if="inquiry.status !== 'erledigt'" class="icon-btn done" title="Als erledigt markieren" @click="complete(inquiry)"><Check :size="16" :stroke-width="2.5" /></button>
                        <Link :href="`/anfragen/${inquiry.id}/bearbeiten`" class="icon-btn" title="Anfrage bearbeiten"><Pencil :size="16" /></Link>
                        <button class="icon-btn" title="Anfrage löschen" @click="askDelete(inquiry)"><Trash2 :size="16" /></button>
                    </span>
                </div>
            </div>
        </div>

        <!-- Kurzanleitung zum „?“ neben den Reitern -->
        <dialog ref="helpDialog" class="dialog help">
            <h2>Kurzanleitung</h2>
            <h3>Übersicht</h3>
            <p>Diese Ansicht enthält alle Kundenanfragen, unabhängig vom Eingangskanal (Telefon, E-Mail, Website,
                WhatsApp oder persönlich). Für jede Anfrage sind die zuständige Person, der nächste Arbeitsschritt
                und die Fälligkeit hinterlegt.</p>
            <h3>Zweck</h3>
            <p>Jede Anfrage wird nachverfolgt, bis sie abgeschlossen ist. Überfällige Anfragen sind rot hinterlegt;
                Anfragen ohne Zuständigkeit sind mit „niemand“ gekennzeichnet.</p>
            <h3>Ansichten</h3>
            <dl>
                <dt>Alle offenen</dt><dd>Sämtliche offenen Anfragen, sortiert nach Fälligkeit</dd>
                <dt>Meine</dt><dd>Anfragen, für die der angemeldete Benutzer zuständig ist</dd>
                <dt>Überfällig</dt><dd>Anfragen, deren Fälligkeit überschritten ist – vorrangig zu bearbeiten</dd>
                <dt>Niemand zuständig</dt><dd>Anfragen, die noch einer Person zugewiesen werden müssen</dd>
                <dt>Vergangene Aufträge</dt><dd>Abgeschlossene Anfragen mit Vermerk zur Erledigung</dd>
                <dt>Gelöscht</dt><dd>Entfernte Anfragen mit Angabe von Bearbeiter, Zeitpunkt und Begründung</dd>
            </dl>
            <h3>Funktionen</h3>
            <dl>
                <dt>+ Neue Anfrage</dt><dd>Erfasst eine neue Kundenanfrage</dd>
                <dt><span class="icon-btn done"><Check :size="14" :stroke-width="2.5" /></span> Erledigt</dt>
                <dd>Markiert eine Anfrage als erledigt; ein kurzer Vermerk zur durchgeführten Tätigkeit ist erforderlich</dd>
                <dt><span class="icon-btn"><Pencil :size="14" /></span> Bearbeiten / Doppelklick</dt>
                <dd>Öffnet die Anfrage zur Bearbeitung, z. B. um den nächsten Schritt festzulegen</dd>
                <dt><span class="icon-btn"><Trash2 :size="14" /></span> Löschen</dt><dd>Löscht eine Anfrage; eine Begründung ist erforderlich</dd>
                <dt>Telefon / E-Mail</dt><dd>Ein Klick startet den Anruf bzw. öffnet das E-Mail-Programm</dd>
                <dt>Suche</dt><dd>Filtert nach Name, Telefonnummer, Ort oder Stichwort</dd>
            </dl>
            <div class="actions">
                <button type="button" class="btn primary" @click="helpDialog.close()">Schließen</button>
            </div>
        </dialog>

        <dialog ref="completeDialog" class="dialog">
            <form v-if="toComplete" @submit.prevent="confirmComplete">
                <h2>Als erledigt markieren</h2>
                <p><b>{{ toComplete.customer_name }}</b> – {{ toComplete.subject }}</p>
                <p class="sub">Nächster Schritt war: <b>{{ toComplete.next_step }}</b></p>
                <div class="field">
                    <label for="note">Was wurde gemacht? <span class="req">*</span></label>
                    <textarea id="note" v-model="completeForm.note" rows="3"
                              placeholder="z. B. „Angebot geschrieben und per Mail an den Kunden geschickt“"></textarea>
                    <div v-if="completeForm.errors.note" class="error">{{ completeForm.errors.note }}</div>
                    <div class="hint">Wird mit deinem Namen gespeichert und ist unter „Vergangene Aufträge“ sichtbar.</div>
                </div>
                <div class="actions">
                    <button type="submit" class="btn success" :disabled="completeForm.processing">Erledigt</button>
                    <button type="button" class="btn" @click="completeDialog.close()">Abbrechen</button>
                </div>
            </form>
        </dialog>

        <dialog ref="deleteDialog" class="dialog">
            <form v-if="toDelete" @submit.prevent="confirmDelete">
                <h2>Anfrage löschen?</h2>
                <p><b>{{ toDelete.customer_name }}</b> – {{ toDelete.subject }}</p>
                <div class="field">
                    <label for="reason">Begründung <span class="req">*</span></label>
                    <textarea id="reason" v-model="deleteForm.reason" rows="3"
                              placeholder="z. B. „Doppelt erfasst“ oder „Kunde hat abgesagt“"></textarea>
                    <div v-if="deleteForm.errors.reason" class="error">{{ deleteForm.errors.reason }}</div>
                    <div class="hint">Wird mit deinem Namen gespeichert und ist unter „Gelöscht“ einsehbar.</div>
                </div>
                <div class="actions">
                    <button type="submit" class="btn danger" :disabled="deleteForm.processing">Löschen</button>
                    <button type="button" class="btn" @click="deleteDialog.close()">Abbrechen</button>
                </div>
            </form>
        </dialog>
    </AppLayout>
</template>

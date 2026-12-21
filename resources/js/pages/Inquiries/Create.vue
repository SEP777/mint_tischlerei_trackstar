<script setup>
import { Link, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';
import { channelIcons, dateInDays, formatDateTime } from '../../helpers.js';

const props = defineProps({
    inquiry: Object, // gesetzt = bearbeiten, leer = neue Anfrage
    channels: Object,
    recentTextTemplates: Array, // die 3 zuletzt von mir verwendeten, neueste zuerst
    textTemplates: Array,
});

const page = usePage();

const inquiry = props.inquiry;
const form = useForm({
    channel: inquiry?.channel ?? 'telefon',
    customer_name: inquiry?.customer_name ?? '',
    phone: inquiry?.phone ?? '',
    email: inquiry?.email ?? '',
    address: inquiry?.address ?? '',
    subject: inquiry?.subject ?? '',
    description: inquiry?.description ?? '',
    // neu: vorausgewählt ist, wer gerade am Gerät sitzt
    employee_id: (inquiry ? inquiry.employee_id : page.props.currentEmployeeId) ?? '',
    next_step: inquiry?.next_step ?? '',
    due_date: inquiry?.due_date ?? dateInDays(1),
});

const dueShortcuts = [
    { label: 'Heute', days: 0 },
    { label: 'Morgen', days: 1 },
    { label: 'In 3 Tagen', days: 3 },
    { label: 'Nächste Woche', days: 7 },
];

const submit = () => (inquiry ? form.put(`/anfragen/${inquiry.id}`) : form.post('/anfragen'));
</script>

<template>
    <AppLayout>
        <Link href="/" class="sub">← Zurück zur Übersicht</Link>
        <h1>{{ inquiry ? 'Anfrage bearbeiten' : 'Neue Anfrage' }}</h1>
        <p v-if="inquiry" class="sub">
            Zuletzt geändert: {{ formatDateTime(inquiry.updated_at) }}
            <template v-if="inquiry.updated_by_user"> von <b>{{ inquiry.updated_by_user.name }}</b></template>
        </p>

        <form class="columns" @submit.prevent="submit">
            <div class="panel">
                <h2>Wer fragt an?</h2>

                <div class="field">
                    <label>Wie kam die Anfrage rein? <span class="req">*</span></label>
                    <div class="choices">
                        <button v-for="(label, key) in channels" :key="key" type="button"
                                :class="['choice', 'with-icon', { on: form.channel === key }]" @click="form.channel = key">
                            <component :is="channelIcons[key]" :size="16" /> {{ label }}
                        </button>
                    </div>
                    <div v-if="form.errors.channel" class="error">{{ form.errors.channel }}</div>
                </div>

                <div class="field">
                    <label for="customer_name">Name <span class="req">*</span></label>
                    <input id="customer_name" v-model="form.customer_name" autofocus>
                    <div v-if="form.errors.customer_name" class="error">{{ form.errors.customer_name }}</div>
                </div>

                <div class="columns">
                    <div class="field">
                        <label for="phone">Telefon</label>
                        <input id="phone" v-model="form.phone" type="tel">
                        <div v-if="form.errors.phone" class="error">{{ form.errors.phone }}</div>
                    </div>
                    <div class="field">
                        <label for="email">E-Mail</label>
                        <input id="email" v-model="form.email" type="email">
                        <div v-if="form.errors.email" class="error">{{ form.errors.email }}</div>
                    </div>
                </div>

                <div class="field">
                    <label for="address">Ort / Adresse</label>
                    <input id="address" v-model="form.address">
                </div>

                <div class="field">
                    <label for="subject">Worum geht es? (kurz) <span class="req">*</span></label>
                    <input id="subject" v-model="form.subject" placeholder="z. B. Einbauschrank Dachschräge">
                    <div v-if="form.errors.subject" class="error">{{ form.errors.subject }}</div>
                </div>

                <div class="field">
                    <label for="description">Details</label>
                    <textarea id="description" v-model="form.description" rows="4"></textarea>
                </div>
            </div>

            <div class="panel">
                <h2>Wie geht es weiter?</h2>

                <div class="field">
                    <label for="employee_id">Wer kümmert sich? <span class="req">*</span></label>
                    <select id="employee_id" v-model="form.employee_id">
                        <option value="">Noch offen</option>
                        <option v-for="employee in page.props.employees" :key="employee.id" :value="employee.id">
                            {{ employee.name }} ({{ employee.role }})
                        </option>
                    </select>
                    <div class="hint">„Noch offen“ → die Anfrage steht rot unter „Niemand zuständig“.</div>
                </div>

                <div class="field">
                    <label for="next_step">Was ist der nächste Schritt? <span class="req">*</span></label>
                    <div v-if="recentTextTemplates.length" class="choices">
                        <span class="sub choices-label">Zuletzt verwendet:</span>
                        <button v-for="text in recentTextTemplates" :key="text" type="button"
                                :class="['choice', 'recent', { on: form.next_step === text }]" @click="form.next_step = text">
                            {{ text }}
                        </button>
                    </div>
                    <div class="choices">
                        <button v-for="text in textTemplates" :key="text" type="button"
                                :class="['choice', { on: form.next_step === text }]" @click="form.next_step = text">
                            {{ text }}
                        </button>
                    </div>
                    <input id="next_step" v-model="form.next_step" placeholder="Baustein antippen oder frei schreiben">
                    <div v-if="form.errors.next_step" class="error">{{ form.errors.next_step }}</div>
                </div>

                <div class="field">
                    <label for="due_date">Bis wann? <span class="req">*</span></label>
                    <div class="choices">
                        <button v-for="shortcut in dueShortcuts" :key="shortcut.days" type="button"
                                :class="['choice', { on: form.due_date === dateInDays(shortcut.days) }]"
                                @click="form.due_date = dateInDays(shortcut.days)">
                            {{ shortcut.label }}
                        </button>
                    </div>
                    <input id="due_date" v-model="form.due_date" type="date">
                    <div v-if="form.errors.due_date" class="error">{{ form.errors.due_date }}</div>
                </div>

                <div class="actions">
                    <button type="submit" class="btn primary" :disabled="form.processing">{{ inquiry ? 'Änderungen speichern' : 'Anfrage speichern' }}</button>
                    <Link href="/" class="btn">Abbrechen</Link>
                </div>
            </div>
        </form>
    </AppLayout>
</template>

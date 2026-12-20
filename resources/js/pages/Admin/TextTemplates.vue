<script setup>
import { ref } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../../layouts/AppLayout.vue';

defineProps({
    templates: Array,
});

// Neuer Baustein
const newForm = useForm({ text: '' });
const add = () => newForm.post('/admin/textbausteine', { preserveScroll: true, onSuccess: () => newForm.reset() });

// Bearbeiten: immer nur ein Baustein gleichzeitig
const editingId = ref(null);
const editForm = useForm({ text: '' });

function startEdit(template) {
    editingId.value = template.id;
    editForm.text = template.text;
    editForm.clearErrors();
}

const saveEdit = () => editForm.put(`/admin/textbausteine/${editingId.value}`, {
    preserveScroll: true,
    onSuccess: () => (editingId.value = null),
});

function remove(template) {
    if (confirm(`Textbaustein „${template.text}“ löschen?`)) {
        router.delete(`/admin/textbausteine/${template.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout>
        <Link href="/" class="sub">← Zurück zur Übersicht</Link>
        <h1>Textbausteine für den nächsten Schritt</h1>
        <p class="sub">Diese Bausteine erscheinen beim Erfassen einer Anfrage zum Antippen. Freitext ist dort immer möglich.</p>

        <div class="panel" style="max-width: 640px">
            <form class="list-row" @submit.prevent="add">
                <input v-model="newForm.text" class="grow" placeholder="Neuer Baustein, z. B. „Termin in der Werkstatt“">
                <button type="submit" class="btn primary" :disabled="newForm.processing">Hinzufügen</button>
            </form>
            <div v-if="newForm.errors.text" class="error">{{ newForm.errors.text }}</div>

            <div v-for="template in templates" :key="template.id" class="list-row">
                <template v-if="editingId === template.id">
                    <input v-model="editForm.text" class="grow" @keydown.enter.prevent="saveEdit">
                    <button class="btn primary" @click="saveEdit">Speichern</button>
                    <button class="btn" @click="editingId = null">Abbrechen</button>
                </template>
                <template v-else>
                    <span class="grow">{{ template.text }}</span>
                    <button class="btn" @click="startEdit(template)">Ändern</button>
                    <button class="btn" @click="remove(template)">Löschen</button>
                </template>
            </div>
            <div v-if="editForm.errors.text" class="error">{{ editForm.errors.text }}</div>
            <div v-if="templates.length === 0" class="empty">Noch keine Textbausteine.</div>
        </div>
    </AppLayout>
</template>

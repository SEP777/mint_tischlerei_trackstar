<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';

const page = usePage();

// „Ich bin …“ wechseln. Der Server merkt sich die Auswahl in der Sitzung.
function switchEmployee(event) {
    router.post('/ich-bin', { employee_id: event.target.value || null }, { preserveScroll: true });
}
</script>

<template>
    <header>
        <Link href="/" class="logo">Trackstar <small>Tischlerei Brinkmann</small></Link>
        <div class="spacer"></div>
        <label>
            Ich bin:
            <select :value="page.props.currentEmployeeId ?? ''" @change="switchEmployee">
                <option value="">– bitte wählen –</option>
                <option v-for="employee in page.props.employees" :key="employee.id" :value="employee.id">
                    {{ employee.name }} ({{ employee.role }})
                </option>
            </select>
        </label>
        <nav>
            <Link href="/admin/textbausteine" class="btn">⚙ Textbausteine</Link>
            <Link href="/anfragen/neu" class="btn primary">+ Neue Anfrage</Link>
        </nav>
    </header>
    <main>
        <div v-if="page.props.flash" class="flash">{{ page.props.flash }}</div>
        <slot />
    </main>
</template>

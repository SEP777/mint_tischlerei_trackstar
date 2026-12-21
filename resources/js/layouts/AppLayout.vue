<script setup>
import { ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Moon, Settings, Sun } from 'lucide-vue-next';
import Logo from '../components/Logo.vue';

const page = usePage();

// Hell/Dunkel umschalten und im Browser merken (Startwert setzt app.blade.php)
const theme = ref(document.documentElement.dataset.theme);
const toggleTheme = () => {
    theme.value = theme.value === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = theme.value;
    localStorage.setItem('theme', theme.value);
};
</script>

<template>
    <header>
        <Link href="/" class="logo"><Logo /><small>Tischlerei Brinkmann</small></Link>
        <div class="spacer"></div>
        <span class="who">
            Angemeldet: <b>{{ page.props.user.name }}</b>
            · <Link href="/logout" method="post" as="button" class="link">Abmelden</Link>
        </span>
        <nav>
            <Link v-if="page.props.canManageTextTemplates" href="/admin/textbausteine" class="btn"><Settings :size="16" /> Textbausteine</Link>
            <Link href="/anfragen/neu" class="btn primary">+ Neue Anfrage</Link>
        </nav>
        <button class="theme-toggle" :title="theme === 'dark' ? 'Heller Modus' : 'Dunkler Modus'" @click="toggleTheme">
            <Sun v-if="theme === 'dark'" :size="18" /><Moon v-else :size="18" />
        </button>
    </header>
    <main>
        <div v-if="page.props.flash" class="flash">{{ page.props.flash }}</div>
        <slot />
    </main>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
</script>

<template>
    <header>
        <Link href="/" class="logo">Trackstar <small>Tischlerei Brinkmann</small></Link>
        <div class="spacer"></div>
        <span class="who">
            Angemeldet: <b>{{ page.props.user.name }}</b>
            · <Link href="/logout" method="post" as="button" class="link">Abmelden</Link>
        </span>
        <nav>
            <Link v-if="page.props.canManageTextTemplates" href="/admin/textbausteine" class="btn">⚙ Textbausteine</Link>
            <Link href="/anfragen/neu" class="btn primary">+ Neue Anfrage</Link>
        </nav>
    </header>
    <main>
        <div v-if="page.props.flash" class="flash">{{ page.props.flash }}</div>
        <slot />
    </main>
</template>

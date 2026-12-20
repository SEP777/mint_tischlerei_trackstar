<script setup>
import { useForm } from '@inertiajs/vue3';
import Logo from '../../components/Logo.vue';

const form = useForm({
    email: '',
    password: '',
    remember: true, // auf dem Handy nicht jedes Mal neu anmelden müssen
});

const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <div class="login">
        <div class="logo"><Logo /><small>Tischlerei Brinkmann</small></div>

        <form class="panel" @submit.prevent="submit">
            <h1>Anmelden</h1>

            <div class="field">
                <label for="email">E-Mail</label>
                <input id="email" v-model="form.email" type="email" autocomplete="username" autofocus>
                <div v-if="form.errors.email" class="error">{{ form.errors.email }}</div>
            </div>

            <div class="field">
                <label for="password">Passwort</label>
                <input id="password" v-model="form.password" type="password" autocomplete="current-password">
                <div v-if="form.errors.password" class="error">{{ form.errors.password }}</div>
            </div>

            <label class="checkbox">
                <input v-model="form.remember" type="checkbox"> Angemeldet bleiben
            </label>

            <button type="submit" class="btn primary wide" :disabled="form.processing">Anmelden</button>
        </form>
    </div>
</template>

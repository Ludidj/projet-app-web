<script setup>
import { provide, ref } from 'vue';
import SessionStatus from './components/SessionStatus.vue';

const locale = ref(document.documentElement.lang === 'en' ? 'en' : 'fr');
const translations = window.spaTranslations ?? {};
const t = (key, values = {}) => {
    let message = translations[key] ?? key;
    for (const [name, value] of Object.entries(values)) {
        message = message.replaceAll(`:${name}`, String(value));
    }
    return message;
};
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

provide('spa-t', t);
</script>

<template>
    <nav class="spa-nav">
        <RouterLink :to="{ name: 'equipes' }">{{ t('teams') }}</RouterLink>
        <div class="spa-nav__actions">
            <SessionStatus />
            <form class="spa-language" method="post" action="/langue">
                <input type="hidden" name="_token" :value="csrfToken">
                <label class="sr-only" for="spa-locale">{{ t('language') }}</label>
                <select id="spa-locale" name="locale" :value="locale" @change="$event.target.form.requestSubmit()">
                    <option value="fr">{{ t('french') }}</option>
                    <option value="en">{{ t('english') }}</option>
                </select>
            </form>
        </div>
    </nav>

    <div class="spa-main">
        <RouterView />
    </div>
</template>

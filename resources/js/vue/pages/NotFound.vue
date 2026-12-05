<template>
    <main>
        <h1>{{ t('page_not_found') }}</h1>
        <RouterLink :to="{ name: 'equipes' }">
            {{ t('return_teams') }}
        </RouterLink>
    </main>
</template>

<script setup>
import { inject } from 'vue';

const t = inject('spa-t', (key) => key);
</script>

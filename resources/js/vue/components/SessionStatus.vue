<script setup>
import { inject, onMounted, ref } from 'vue';
import { api } from '../services/http';

const currentUser = ref(null);
const t = inject('spa-t', (key) => key);

onMounted(async () => {
    try {
        const response = await api.get('/me');
        currentUser.value = response.data.user;
    } catch (error) {
        if (error.response?.status !== 401) {
            console.error('Impossible de charger la session.');
        }
    }
});

</script>

<template>
    <div v-if="currentUser">
        <span>{{ t('spa_logged_in', { name: currentUser.name }) }}</span>
    </div>
    <a v-else href="/connexion">{{ t('login') }}</a>
</template>

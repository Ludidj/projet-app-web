<script setup>
import { inject, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { api } from '../services/http';

const route = useRoute();
const t = inject('spa-t', (key) => key);
const equipe = ref(null);
const loading = ref(true);
const notFound = ref(false);
const errorMessage = ref('');

watch(() => route.params.id, async (id) => {
    loading.value = true;
    equipe.value = null;
    notFound.value = false;
    errorMessage.value = '';

    try {
        const response = await api.get(`/equipes/${id}`);
        if (id !== route.params.id) return;
        equipe.value = response.data.data;
    } catch (error) {
        if (id !== route.params.id) return;
        notFound.value = error.response?.status === 404;
        if (notFound.value) return;
        errorMessage.value = t('spa_team_load_error');
    } finally {
        if (id === route.params.id) loading.value = false;
    }
}, { immediate: true });
</script>

<template>
    <main class="team-detail">
        <p v-if="loading" role="status">{{ t('spa_loading_team') }}</p>
        <p v-else-if="notFound">{{ t('spa_team_not_found') }}</p>
        <p v-else-if="errorMessage" role="alert">{{ errorMessage }}</p>

        <template v-else-if="equipe">
            <p><RouterLink :to="{ name: 'equipes' }">{{ t('spa_back_teams') }}</RouterLink></p>

            <article class="team-detail__header">
                <img
                    v-if="equipe.image_url"
                    class="team-detail__image"
                    :src="equipe.image_url"
                    :alt="`Équipe ${equipe.nom}`"
                >
                <div>
                    <p class="team-detail__eyebrow">{{ equipe.sport?.nom ?? t('team') }}</p>
                    <h1>{{ equipe.nom }}</h1>
                    <p v-if="equipe.division != null">{{ t('division') }} {{ equipe.division }}</p>
                </div>
            </article>

            <section class="team-detail__players" aria-labelledby="players-heading">
                <h2 id="players-heading">{{ t('players') }}</h2>
                <p v-if="!equipe.joueurs?.length">{{ t('spa_players_empty') }}</p>
                <ul v-else>
                    <li v-for="joueur in equipe.joueurs" :key="joueur.id">
                        <h3>{{ joueur.nom }} {{ joueur.prenom }}</h3>
                        <p v-if="joueur.numero != null">{{ t('number') }} : {{ joueur.numero }}</p>
                        <p v-if="joueur.age != null">{{ t('age_years', { age: joueur.age }) }}</p>
                        <p v-if="joueur.sexe">{{ joueur.sexe }}</p>
                    </li>
                </ul>
            </section>
        </template>
    </main>
</template>

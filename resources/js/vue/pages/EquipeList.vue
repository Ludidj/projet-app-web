<script setup>
import { computed, inject, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { api } from '../services/http';

const query = ref('');
const t = inject('spa-t', (key) => key);
const teams = ref([]);
const loading = ref(true);
const error = ref('');
const hasSearched = ref(false);
const page = ref(1);
const lastPage = ref(1);
const pageError = ref('');
let debounceTimer;
let activeRequest;
let activePageRequest;

const canSearch = computed(() => query.value.trim().length >= 2);

watch(query, (value) => {
    clearTimeout(debounceTimer);
    activeRequest?.abort();
    activePageRequest?.abort();
    teams.value = [];
    error.value = '';
    hasSearched.value = false;
    pageError.value = '';

    if (value.trim().length < 2) {
        loading.value = false;
        loadPage(1);
        return;
    }

    debounceTimer = setTimeout(searchTeams, 250);
});

async function searchTeams() {
    activeRequest = new AbortController();
    loading.value = true;

    try {
        const params = new URLSearchParams({ q: query.value.trim() });
        const response = await fetch(`/recherche/equipes?${params}`, {
            headers: { Accept: 'application/json' },
            signal: activeRequest.signal,
        });

        if (!response.ok) throw new Error(t('spa_search_error'));

        const result = await response.json();
        teams.value = (result.data ?? []).map((team) => ({
            id: team.id,
            nom: team.label,
        }));
        hasSearched.value = true;
    } catch (requestError) {
        if (requestError.name !== 'AbortError') error.value = requestError.message;
    } finally {
        if (!activeRequest.signal.aborted) loading.value = false;
    }
}

async function loadPage(nextPage = 1) {
    activePageRequest?.abort();
    const controller = new AbortController();
    activePageRequest = controller;
    loading.value = true;
    pageError.value = '';

    try {
        const response = await api.get('/equipes', {
            params: { page: nextPage },
            signal: controller.signal,
        });
        teams.value = response.data.data;
        page.value = response.data.meta.current_page;
        lastPage.value = response.data.meta.last_page;
    } catch {
        if (!controller.signal.aborted) pageError.value = t('spa_list_error');
    } finally {
        if (activePageRequest === controller) loading.value = false;
    }
}

onMounted(() => loadPage());

onBeforeUnmount(() => {
    clearTimeout(debounceTimer);
    activeRequest?.abort();
    activePageRequest?.abort();
});
</script>

<template>
    <main class="team-list">
        <header class="team-list__header">
            <p class="team-list__eyebrow">{{ t('spa_welcome') }}</p>
            <h1>{{ t('teams') }}</h1>
            <p>{{ t('search') }}</p>
        </header>

        <form class="team-search" @submit.prevent="searchTeams">
            <label for="team-query">{{ t('team_name') }}</label>
            <div class="team-search__controls">
                <input
                    id="team-query"
                    v-model="query"
                    type="search"
                    minlength="2"
                    maxlength="50"
                    :placeholder="t('spa_team_example')"
                    autocomplete="off"
                >
                <button type="submit" :disabled="!canSearch || loading">
                    {{ t('spa_search_button') }}
                </button>
            </div>
            <p class="team-list__hint">{{ t('spa_search_hint') }}</p>
        </form>

        <p v-if="loading" role="status" aria-live="polite">{{ t('spa_searching_teams') }}</p>
        <p v-else-if="error || pageError" class="team-list__error" role="alert">
            {{ error || pageError }}
        </p>
        <p v-else-if="hasSearched && teams.length === 0" role="status">
            {{ t('spa_no_team_matches', { query: query.trim() }) }}
        </p>
        <p v-else-if="!hasSearched && teams.length === 0" role="status">
            {{ t('spa_no_teams') }}
        </p>

        <ul v-if="teams.length" class="team-cards" :aria-label="t('search')">
            <li v-for="team in teams" :key="team.id" class="team-card">
                <RouterLink :to="{ name: 'equipe', params: { id: team.id } }">
                    <span class="team-card__name">{{ team.nom }}</span>
                    <span class="team-card__action" aria-hidden="true">→</span>
                    <span class="sr-only">Voir l’équipe {{ team.nom }}</span>
                </RouterLink>
            </li>
        </ul>

        <nav v-if="!hasSearched && lastPage > 1" :aria-label="t('pagination')">
            <button type="button" :disabled="page <= 1 || loading" @click="loadPage(page - 1)">
                {{ t('previous') }}
            </button>
            <span>{{ t('spa_page', { current: page, last: lastPage }) }}</span>
            <button type="button" :disabled="page >= lastPage || loading" @click="loadPage(page + 1)">
                {{ t('next') }}
            </button>
        </nav>
    </main>
</template>

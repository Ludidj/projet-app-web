import { createRouter, createWebHistory } from 'vue-router';
import EquipeList from './pages/EquipeList.vue';
import EquipeDetail from './pages/EquipeDetail.vue';
import NotFound from './pages/NotFound.vue';

export default createRouter({
    history: createWebHistory('/app/'),
    routes: [
        { path: '/', name: 'equipes', component: EquipeList },
        { path: '/equipes/:id', name: 'equipe', component: EquipeDetail },
        { path: '/:pathMatch(.*)*', component: NotFound },
    ],
});

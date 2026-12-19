import { createApp } from 'vue';
import { createRouter, createWebHistory } from 'vue-router';
import App from './App.vue';
import TravelPage from './TravelPage.vue';
import '../css/app.css';

const routes = [
    { path: '/', name: 'home' },
    { path: '/packages', name: 'packages', meta: { type: 'tour', title: 'Tour packages' } },
    { path: '/hotels', name: 'hotels', meta: { type: 'hotel', title: 'Hotels & resorts' } },
    { path: '/service/:slug', name: 'service' },
    { path: '/hotels/:slug', name: 'hotel' },
    { path: '/about', name: 'about' },
    { path: '/contact', name: 'contact' },
    { path: '/:pathMatch(.*)*', name: 'missing' },
].map(route => ({ ...route, component: TravelPage }));

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, savedPosition) {
        if (savedPosition) return savedPosition;
        if (to.hash) return { el: to.hash, top: 85 };
        return to.path !== from.path ? { top: 0 } : false;
    },
});

createApp(App).use(router).mount('#app');

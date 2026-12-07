import { createRouter, createWebHistory } from 'vue-router';
import { auth, loadAdmin, loadClient } from './lib/auth';

const routes = [
    { path: '/', name: 'home', component: () => import('./pages/Home.vue'), meta: { layout: 'public' } },
    { path: '/connexion', name: 'client.login', component: () => import('./pages/ClientLogin.vue'), meta: { layout: 'public', guestClient: true } },

    { path: '/espace', redirect: { name: 'client.planning' } },
    { path: '/espace/planning', name: 'client.planning', component: () => import('./pages/client/Planning.vue'), meta: { layout: 'client', client: true } },
    { path: '/espace/paiement', name: 'client.payment', component: () => import('./pages/client/Payment.vue'), meta: { layout: 'client', client: true } },
    { path: '/espace/contact', name: 'client.contact', component: () => import('./pages/client/Contact.vue'), meta: { layout: 'client', client: true } },

    { path: '/admin/connexion', name: 'admin.login', component: () => import('./pages/admin/Login.vue'), meta: { layout: 'public', guestAdmin: true } },
    { path: '/admin', name: 'admin.clients', component: () => import('./pages/admin/Clients.vue'), meta: { layout: 'admin', admin: true } },
    { path: '/admin/clients/:id', name: 'admin.client', component: () => import('./pages/admin/ClientDetail.vue'), meta: { layout: 'admin', admin: true }, props: true },
    { path: '/admin/planning', name: 'admin.planning', component: () => import('./pages/admin/Planning.vue'), meta: { layout: 'admin', admin: true } },
    { path: '/admin/messages', name: 'admin.messages', component: () => import('./pages/admin/Messages.vue'), meta: { layout: 'admin', admin: true } },

    { path: '/:pathMatch(.*)*', name: 'notfound', component: () => import('./pages/NotFound.vue'), meta: { layout: 'public' } },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to, from, saved) {
        if (saved) return saved;
        if (to.hash) return { el: to.hash, behavior: 'smooth', top: 80 };
        return { top: 0 };
    },
});

router.beforeEach(async (to) => {
    if (to.meta.client || to.meta.guestClient) {
        await loadClient().catch(() => null);
        if (to.meta.client && !auth.client) return { name: 'client.login', query: { redirect: to.fullPath } };
        if (to.meta.guestClient && auth.client) return { name: 'client.planning' };
    }
    if (to.meta.admin || to.meta.guestAdmin) {
        await loadAdmin().catch(() => null);
        if (to.meta.admin && !auth.admin) return { name: 'admin.login', query: { redirect: to.fullPath } };
        if (to.meta.guestAdmin && auth.admin) return { name: 'admin.clients' };
    }
});

export default router;

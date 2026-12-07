import { reactive } from 'vue';
import api from './api';

export const auth = reactive({
    client: null,
    admin: null,
    clientLoaded: false,
    adminLoaded: false,
});

export async function loadClient(force = false) {
    if (auth.clientLoaded && !force) return auth.client;
    const { data } = await api.get('/client/me');
    auth.client = data.client;
    auth.clientLoaded = true;
    return auth.client;
}

export async function loadAdmin(force = false) {
    if (auth.adminLoaded && !force) return auth.admin;
    const { data } = await api.get('/admin/me');
    auth.admin = data.admin;
    auth.adminLoaded = true;
    return auth.admin;
}

export async function logoutClient() {
    await api.post('/client/logout');
    auth.client = null;
}

export async function logoutAdmin() {
    await api.post('/admin/logout');
    auth.admin = null;
}

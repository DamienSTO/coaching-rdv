import axios from 'axios';

const api = axios.create({
    baseURL: '/api',
    withCredentials: true,
    withXSRFToken: true,
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
});

export function parseError(error) {
    const data = error.response ? error.response.data : {};
    const errors = {};

    if (data.errors) {
        for (const field in data.errors) {
            errors[field] = data.errors[field][0];
        }
    }

    return { message: data.message || 'Une erreur est survenue.', errors };
}

export default api;

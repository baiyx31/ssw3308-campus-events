// Lab 6 entry point: mount ONE Vue application on #event-explorer.
import { createApp } from 'vue';
import EventExplorer from './vue/EventExplorer.vue';
import { createEventsApi } from './vue/services/events-api.js';

const root = document.getElementById('event-explorer');

if (root) {
    const { apiBase, csrfToken, categories, user, loginUrl } = root.dataset;
    createApp(EventExplorer, {
        api: createEventsApi({ baseUrl: apiBase, csrfToken }),
        categories: JSON.parse(categories || '[]'),
        user: JSON.parse(user || 'null'), // Lab 7: who is logged in (name + role only)
        loginUrl,
    }).mount(root);
}

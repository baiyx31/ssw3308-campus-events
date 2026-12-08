// Lab 6 entry point: mount ONE Vue application on #event-explorer.
import { createApp } from 'vue';
import EventExplorer from './vue/EventExplorer.vue';
import { createEventsApi } from './vue/services/events-api.js';

const root = document.getElementById('event-explorer');

if (root) {
    const { apiBase, csrfToken, categories } = root.dataset;
    createApp(EventExplorer, {
        api: createEventsApi({ baseUrl: apiBase, csrfToken }),
        categories: JSON.parse(categories || '[]'),
    }).mount(root);
}

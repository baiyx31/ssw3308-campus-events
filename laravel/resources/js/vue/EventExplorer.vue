<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import EventCard from './components/EventCard.vue';
import FilterPanel from './components/FilterPanel.vue';
import RegistrationPanel from './components/RegistrationPanel.vue';
import { emptyFilters, filtersFromQuery, filtersToQuery } from './services/events-api.js';

// EventExplorer is the STATE OWNER. Children get data through props and
// report back through emitted events; only this component changes state.
const props = defineProps({
    api: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    debounceMs: { type: Number, default: 300 },
    user: { type: Object, default: null },
    loginUrl: { type: String, default: '/login' },
});

const events = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const filters = ref(emptyFilters());
const status = ref('loading'); // loading | ready | error
const errorMessage = ref('');
const selectedId = ref(null);
const announcement = ref('');
const panel = ref(null);
let controller = null;

const selectedEvent = computed(() => events.value.find((e) => e.id === selectedId.value) ?? null);

async function load() {
    controller?.abort();
    controller = new AbortController();
    const { signal } = controller;
    status.value = 'loading';
    announcement.value = 'Loading events…';

    try {
        const body = await props.api.listEvents(filters.value, signal);
        if (signal.aborted) return;
        events.value = body.data;
        meta.value = body.meta;
        status.value = 'ready';
        announcement.value = body.meta.total === 0
            ? 'No events match these filters.'
            : `Showing ${body.data.length} of ${body.meta.total} events, page ${body.meta.current_page} of ${body.meta.last_page}.`;
    } catch (error) {
        if (error?.name === 'AbortError' || signal.aborted) return;
        status.value = 'error';
        errorMessage.value = error?.message || 'Could not load events.';
        announcement.value = errorMessage.value;
    }
}

function writeUrl() {
    const query = filtersToQuery(filters.value);
    const url = `${window.location.pathname}${query ? `?${query}` : ''}`;
    if (url !== `${window.location.pathname}${window.location.search}`) {
        window.history.pushState({ explorer: true }, '', url);
    }
}

function applyFilters(next) {
    filters.value = { ...emptyFilters(), ...next };
    writeUrl();
    load();
}

function goToPage(page) {
    applyFilters({ ...filters.value, page });
}

function onPopState() {
    filters.value = filtersFromQuery(window.location.search, props.categories);
    load();
}

async function onSelect(id) {
    selectedId.value = id;
}

async function onRegister(id) {
    selectedId.value = id;
    await nextTick();
    panel.value?.focusHeading();
}

function onRegistered(data) {
    // Replace the changed event with a NEW object (no reload, no prop mutation).
    events.value = events.value.map((e) => (e.id === data.event.id ? { ...e, ...data.event } : e));
    announcement.value = `${data.event.title} now has ${data.event.remaining} seats left.`;
}

onMounted(() => {
    filters.value = filtersFromQuery(window.location.search, props.categories);
    window.addEventListener('popstate', onPopState);
    load();
});

onBeforeUnmount(() => {
    window.removeEventListener('popstate', onPopState);
    controller?.abort();
});
</script>

<template>
    <div>
        <FilterPanel :filters="filters" :categories="props.categories" :debounce-ms="props.debounceMs"
                     @apply="applyFilters" />

        <p class="visually-hidden" role="status" aria-live="polite" data-announcement>{{ announcement }}</p>

        <div v-if="status === 'loading'" class="d-flex align-items-center gap-2 my-4" data-loading>
            <div class="spinner-border spinner-border-sm" aria-hidden="true"></div>
            <span>Loading events…</span>
        </div>

        <div v-else-if="status === 'error'" class="alert alert-danger d-flex flex-wrap align-items-center gap-3" data-error>
            <span>{{ errorMessage }}</span>
            <button type="button" class="btn btn-outline-light btn-sm text-dark bg-white" data-action="retry" @click="load">Retry</button>
        </div>

        <p v-else-if="events.length === 0" class="alert alert-info" data-empty>
            No events match these filters. Try clearing the search.
        </p>

        <template v-else>
            <p class="fw-semibold" data-count>
                Showing {{ events.length }} of {{ meta.total }} events
                <span v-if="meta.last_page > 1">(page {{ meta.current_page }} of {{ meta.last_page }})</span>
            </p>
            <div class="row g-4">
                <div v-for="event in events" :key="event.id" class="col-12 col-md-6 col-lg-4" data-card>
                    <EventCard :event="event" :selected="event.id === selectedId"
                               @select="onSelect" @register="onRegister" />
                </div>
            </div>
            <nav v-if="meta.last_page > 1" class="mt-3" aria-label="Event pages">
                <ul class="pagination">
                    <li class="page-item" :class="{ disabled: meta.current_page <= 1 }">
                        <button type="button" class="page-link" :disabled="meta.current_page <= 1"
                                data-action="prev" @click="goToPage(meta.current_page - 1)">Previous</button>
                    </li>
                    <li class="page-item" :class="{ disabled: meta.current_page >= meta.last_page }">
                        <button type="button" class="page-link" :disabled="meta.current_page >= meta.last_page"
                                data-action="next" @click="goToPage(meta.current_page + 1)">Next</button>
                    </li>
                </ul>
            </nav>
        </template>

        <RegistrationPanel ref="panel" :event="selectedEvent" :api="props.api"
                           :user="props.user" :login-url="props.loginUrl" @registered="onRegistered" />
    </div>
</template>

<script setup>
import { onBeforeUnmount, reactive, watch } from 'vue';

// The parent owns the filters. This panel edits a LOCAL copy and emits
// "apply" with a new object, so the prop itself is never mutated.
const props = defineProps({
    filters: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    debounceMs: { type: Number, default: 300 },
});

const emit = defineEmits({
    apply: (filters) => typeof filters === 'object' && filters !== null,
});

const local = reactive({ q: '', category: '', availability: '' });

watch(() => props.filters, (value) => {
    local.q = value.q;
    local.category = value.category;
    local.availability = value.availability;
}, { immediate: true, deep: true });

let timer = null;

function applyNow() {
    clearTimeout(timer);
    emit('apply', { q: local.q, category: local.category, availability: local.availability, page: 1 });
}

function onSearchInput() {
    clearTimeout(timer);
    timer = setTimeout(applyNow, props.debounceMs);
}

function clear() {
    local.q = '';
    local.category = '';
    local.availability = '';
    applyNow();
}

onBeforeUnmount(() => clearTimeout(timer));
</script>

<template>
    <form class="row g-2 align-items-end mb-3" role="search" aria-label="Filter events" novalidate
          @submit.prevent="applyNow">
        <div class="col-12 col-md-5">
            <label for="explorer-q" class="form-label">Search</label>
            <input id="explorer-q" v-model="local.q" type="search" maxlength="100" class="form-control"
                   placeholder="Title, description or venue" @input="onSearchInput">
        </div>
        <div class="col-6 col-md-3">
            <label for="explorer-category" class="form-label">Category</label>
            <select id="explorer-category" v-model="local.category" class="form-select" @change="applyNow">
                <option value="">All categories</option>
                <option v-for="category in props.categories" :key="category" :value="category">{{ category }}</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="explorer-availability" class="form-label">Seats</label>
            <select id="explorer-availability" v-model="local.availability" class="form-select" @change="applyNow">
                <option value="">Any</option>
                <option value="open">Seats left</option>
                <option value="full">Full</option>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-outline-primary">Filter</button>
            <button type="button" class="btn btn-link" @click="clear">Clear</button>
        </div>
    </form>
</template>

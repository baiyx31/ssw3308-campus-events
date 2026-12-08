<script setup>
// Shows one event. It only READS its props and tells the parent what happened
// through events; it never changes the event object it was given.
const props = defineProps({
    event: {
        type: Object,
        required: true,
        validator: (e) => Number.isInteger(e.id) && typeof e.title === 'string'
            && Number.isInteger(e.remaining) && typeof e.starts_at === 'string',
    },
    selected: { type: Boolean, default: false },
});

const emit = defineEmits({
    select: (id) => Number.isInteger(id),
    register: (id) => Number.isInteger(id),
});

const dateFormat = new Intl.DateTimeFormat('en-GB', {
    weekday: 'short', day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
});

function formatDate(iso) {
    return dateFormat.format(new Date(iso));
}
</script>

<template>
    <article class="card h-100" :class="{ 'border-primary border-2': props.selected }"
             :aria-labelledby="`event-title-${props.event.id}`">
        <div class="card-body d-flex flex-column">
            <h3 :id="`event-title-${props.event.id}`" class="h5 card-title">
                {{ props.event.title }}
                <span class="badge text-bg-secondary">{{ props.event.category }}</span>
            </h3>
            <p class="card-text small mb-1"><time :datetime="props.event.starts_at">{{ formatDate(props.event.starts_at) }}</time></p>
            <p class="card-text small mb-2">{{ props.event.venue }}</p>
            <p class="card-text mb-3" data-seats>
                <span v-if="props.event.is_full" class="badge text-bg-danger">Full</span>
                <span v-else>{{ props.event.remaining }} of {{ props.event.capacity }} seats left</span>
            </p>
            <div class="mt-auto d-flex gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm" data-action="select"
                        :aria-pressed="props.selected ? 'true' : 'false'"
                        @click="emit('select', props.event.id)">
                    {{ props.selected ? 'Selected' : 'Select' }}
                    <span class="visually-hidden">{{ props.event.title }}</span>
                </button>
                <button type="button" class="btn btn-primary btn-sm" data-action="register"
                        @click="emit('register', props.event.id)">
                    Register<span class="visually-hidden"> for {{ props.event.title }}</span>
                </button>
            </div>
        </div>
    </article>
</template>

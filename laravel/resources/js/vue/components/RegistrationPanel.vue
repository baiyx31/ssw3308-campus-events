<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { ApiError } from '../services/events-api.js';

// Registration form with controlled fields (v-model). Client hints help the
// user, but the form is "novalidate" and always lets Laravel decide: the
// server's 422 errors are mapped back onto the fields.
const props = defineProps({
    event: { type: Object, default: null },
    api: { type: Object, required: true },
});

const emit = defineEmits({
    registered: (payload) => Number.isInteger(payload?.event?.id),
});

const NAME_MAX = 100;
const FIELDS = ['name', 'email', 'attendance_mode', 'accessibility_needs', 'terms', 'event_id'];
const LABELS = {
    name: 'Full name', email: 'Email', attendance_mode: 'Attendance', accessibility_needs: 'Accessibility needs',
    terms: 'Terms', event_id: 'Event',
};

function blankForm() {
    return { name: '', email: '', attendance_mode: 'online', accessibility_needs: '', terms: false };
}

const form = reactive(blankForm());
const fieldErrors = ref({});
const summary = ref('');
const success = ref('');
const submitting = ref(false);
const summaryEl = ref(null);
const headingEl = ref(null);

const nameLeft = computed(() => NAME_MAX - form.name.length);
const emailHint = computed(() => (form.email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)
    ? 'This does not look like an email address yet.' : ''));
const errorList = computed(() => FIELDS.filter((f) => fieldErrors.value[f])
    .map((f) => ({ field: f, label: LABELS[f], message: fieldErrors.value[f] })));

watch(() => props.event?.id, () => {
    fieldErrors.value = {};
    summary.value = '';
    success.value = '';
});

function describedBy(field, extra = '') {
    const ids = [extra, fieldErrors.value[field] ? `reg-${field}-error` : ''].filter(Boolean);
    return ids.length ? ids.join(' ') : undefined;
}

async function submit() {
    if (!props.event || submitting.value) return;
    submitting.value = true;
    fieldErrors.value = {};
    summary.value = '';
    success.value = '';

    try {
        const result = await props.api.register({
            event_id: props.event.id,
            name: form.name,
            email: form.email,
            attendance_mode: form.attendance_mode,
            accessibility_needs: form.attendance_mode === 'in_person' ? form.accessibility_needs : '',
            terms: form.terms,
        });
        success.value = result.message;
        Object.assign(form, blankForm());
        emit('registered', result.data);
    } catch (error) {
        if (error instanceof ApiError && error.status === 422) {
            const mapped = {};
            for (const [key, messages] of Object.entries(error.errors)) {
                mapped[key] = Array.isArray(messages) ? messages[0] : String(messages);
            }
            fieldErrors.value = mapped;
            const count = Object.keys(mapped).length;
            summary.value = `Please fix ${count} ${count === 1 ? 'problem' : 'problems'} below.`;
        } else {
            summary.value = error instanceof ApiError ? error.message : 'Something went wrong. Please try again.';
        }
        await nextTick();
        summaryEl.value?.focus();
    } finally {
        submitting.value = false;
    }
}

function focusHeading() {
    headingEl.value?.focus();
}

defineExpose({ focusHeading });
</script>

<template>
    <section class="card mt-4" aria-labelledby="registration-heading">
        <div class="card-body">
            <h2 id="registration-heading" ref="headingEl" class="h4" tabindex="-1">
                Register<span v-if="props.event">: {{ props.event.title }}</span>
            </h2>

            <p v-if="!props.event" class="mb-0">Select an event above to register.</p>

            <template v-else>
                <p class="small" data-panel-seats>
                    <template v-if="props.event.is_full">This event is full.</template>
                    <template v-else>{{ props.event.remaining }} seats left.</template>
                </p>

                <div v-if="success" class="alert alert-success" role="status" data-success>{{ success }}</div>

                <div v-if="summary" ref="summaryEl" class="alert alert-danger" role="alert" tabindex="-1" data-summary>
                    <p class="mb-1 fw-semibold">{{ summary }}</p>
                    <ul v-if="errorList.length" class="mb-0">
                        <li v-for="item in errorList" :key="item.field">
                            <a :href="`#reg-${item.field}`">{{ item.label }}: {{ item.message }}</a>
                        </li>
                    </ul>
                </div>

                <form novalidate @submit.prevent="submit">
                    <div class="mb-3">
                        <label for="reg-name" class="form-label">Full name</label>
                        <input id="reg-name" v-model="form.name" type="text" class="form-control"
                               :class="{ 'is-invalid': fieldErrors.name }" :maxlength="NAME_MAX" autocomplete="name"
                               :aria-invalid="fieldErrors.name ? 'true' : undefined"
                               :aria-describedby="describedBy('name', 'reg-name-hint')">
                        <div id="reg-name-hint" class="form-text">{{ nameLeft }} characters left.</div>
                        <div v-if="fieldErrors.name" id="reg-name-error" class="invalid-feedback">{{ fieldErrors.name }}</div>
                    </div>
                    <div class="mb-3">
                        <label for="reg-email" class="form-label">Email</label>
                        <input id="reg-email" v-model="form.email" type="email" class="form-control"
                               :class="{ 'is-invalid': fieldErrors.email }" autocomplete="email"
                               :aria-invalid="fieldErrors.email ? 'true' : undefined"
                               :aria-describedby="describedBy('email', emailHint ? 'reg-email-hint' : '')">
                        <div v-if="emailHint" id="reg-email-hint" class="form-text">{{ emailHint }}</div>
                        <div v-if="fieldErrors.email" id="reg-email-error" class="invalid-feedback">{{ fieldErrors.email }}</div>
                    </div>
                    <fieldset class="mb-3">
                        <legend id="reg-attendance_mode" class="form-label fs-6" tabindex="-1">Attendance</legend>
                        <div class="form-check form-check-inline">
                            <input id="reg-online" v-model="form.attendance_mode" class="form-check-input" type="radio" value="online">
                            <label class="form-check-label" for="reg-online">Online</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input id="reg-in-person" v-model="form.attendance_mode" class="form-check-input" type="radio" value="in_person">
                            <label class="form-check-label" for="reg-in-person">In person</label>
                        </div>
                        <div v-if="fieldErrors.attendance_mode" id="reg-attendance_mode-error" class="text-danger small">{{ fieldErrors.attendance_mode }}</div>
                    </fieldset>
                    <div v-if="form.attendance_mode === 'in_person'" class="mb-3">
                        <label for="reg-accessibility_needs" class="form-label">Accessibility needs (optional)</label>
                        <textarea id="reg-accessibility_needs" v-model="form.accessibility_needs" class="form-control"
                                  :class="{ 'is-invalid': fieldErrors.accessibility_needs }" maxlength="300" rows="2"
                                  :aria-describedby="describedBy('accessibility_needs')"></textarea>
                        <div v-if="fieldErrors.accessibility_needs" id="reg-accessibility_needs-error" class="invalid-feedback">{{ fieldErrors.accessibility_needs }}</div>
                    </div>
                    <div class="form-check mb-3">
                        <input id="reg-terms" v-model="form.terms" class="form-check-input" type="checkbox"
                               :class="{ 'is-invalid': fieldErrors.terms }"
                               :aria-describedby="describedBy('terms')">
                        <label class="form-check-label" for="reg-terms">I accept the event terms</label>
                        <div v-if="fieldErrors.terms" id="reg-terms-error" class="invalid-feedback">{{ fieldErrors.terms }}</div>
                    </div>
                    <p v-if="fieldErrors.event_id" id="reg-event_id" class="text-danger" tabindex="-1">{{ fieldErrors.event_id }}</p>
                    <button type="submit" class="btn btn-primary" :disabled="submitting">
                        {{ submitting ? 'Sending…' : 'Register' }}
                    </button>
                </form>
            </template>
        </div>
    </section>
</template>

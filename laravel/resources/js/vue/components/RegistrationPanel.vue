<script setup>
import { computed, nextTick, reactive, ref, watch } from 'vue';
import { ApiError } from '../services/events-api.js';

// Registration form with controlled fields (v-model). Client hints help the
// user, but the form is "novalidate" and always lets Laravel decide: the
// server's 422 errors are mapped back onto the fields.
// Lab 7: name and email come from the logged-in account, so the form only
// asks for attendance, needs and terms. 401/403/409 from /api/v1 are shown
// in the same summary.
const props = defineProps({
    event: { type: Object, default: null },
    api: { type: Object, required: true },
    user: {
        type: Object,
        default: null,
        validator: (u) => u === null || (typeof u.name === 'string' && ['student', 'organizer'].includes(u.role)),
    },
    loginUrl: { type: String, default: '/login' },
});

const emit = defineEmits({
    registered: (payload) => Number.isInteger(payload?.event?.id),
});

const NEEDS_MAX = 300;
const FIELDS = ['attendance_mode', 'accessibility_needs', 'terms'];
const LABELS = { attendance_mode: 'Attendance', accessibility_needs: 'Accessibility needs', terms: 'Terms' };

function blankForm() {
    return { attendance_mode: 'online', accessibility_needs: '', terms: false };
}

const form = reactive(blankForm());
const fieldErrors = ref({});
const summary = ref('');
const success = ref('');
const submitting = ref(false);
const needsLogin = ref(false);
const summaryEl = ref(null);
const headingEl = ref(null);

const needsLeft = computed(() => NEEDS_MAX - form.accessibility_needs.length);
const isStudent = computed(() => props.user?.role === 'student');
const errorList = computed(() => FIELDS.filter((f) => fieldErrors.value[f])
    .map((f) => ({ field: f, label: LABELS[f], message: fieldErrors.value[f] })));

watch(() => props.event?.id, () => {
    fieldErrors.value = {};
    summary.value = '';
    success.value = '';
    needsLogin.value = false;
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
    needsLogin.value = false;

    try {
        const result = await props.api.register(props.event.id, {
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
        } else if (error instanceof ApiError && error.status === 401) {
            needsLogin.value = true;
            summary.value = 'Please log in with your student account to register.';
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

                <p v-if="!props.user" class="alert alert-info" data-login-required>
                    <a :href="props.loginUrl">Log in with your student account</a> to register.
                </p>
                <p v-else-if="!isStudent" class="alert alert-secondary" data-organizer-note>
                    Organizer accounts cannot register for events.
                </p>

                <div v-if="summary" ref="summaryEl" class="alert alert-danger" role="alert" tabindex="-1" data-summary>
                    <p class="mb-1 fw-semibold">{{ summary }}</p>
                    <p v-if="needsLogin" class="mb-1"><a :href="props.loginUrl">Go to the login page</a></p>
                    <ul v-if="errorList.length" class="mb-0">
                        <li v-for="item in errorList" :key="item.field">
                            <a :href="`#reg-${item.field}`">{{ item.label }}: {{ item.message }}</a>
                        </li>
                    </ul>
                </div>

                <form v-if="isStudent" novalidate @submit.prevent="submit">
                    <p class="mb-3" data-registering-as>Registering as <strong>{{ props.user.name }}</strong>.</p>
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
                                  :class="{ 'is-invalid': fieldErrors.accessibility_needs }" :maxlength="NEEDS_MAX" rows="2"
                                  :aria-invalid="fieldErrors.accessibility_needs ? 'true' : undefined"
                                  :aria-describedby="describedBy('accessibility_needs', 'reg-needs-hint')"></textarea>
                        <div id="reg-needs-hint" class="form-text">{{ needsLeft }} characters left.</div>
                        <div v-if="fieldErrors.accessibility_needs" id="reg-accessibility_needs-error" class="invalid-feedback">{{ fieldErrors.accessibility_needs }}</div>
                    </div>
                    <div class="form-check mb-3">
                        <input id="reg-terms" v-model="form.terms" class="form-check-input" type="checkbox"
                               :class="{ 'is-invalid': fieldErrors.terms }"
                               :aria-describedby="describedBy('terms')">
                        <label class="form-check-label" for="reg-terms">I accept the event terms</label>
                        <div v-if="fieldErrors.terms" id="reg-terms-error" class="invalid-feedback">{{ fieldErrors.terms }}</div>
                    </div>
                    <button type="submit" class="btn btn-primary" :disabled="submitting">
                        {{ submitting ? 'Sending…' : 'Register' }}
                    </button>
                </form>
            </template>
        </div>
    </section>
</template>

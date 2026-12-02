// Progressive enhancement of the registration form. The form still posts to
// Laravel and keeps its HTML constraints; this module only adds feedback.
import { ApiError, fetchAvailability } from './api.js';

export function remainingText(length, max) {
    const left = max - length;
    return left === 1 ? '1 character left.' : `${left} characters left.`;
}

/** Text for each availability state. Pure, exported for node --test. */
export function availabilityMessage(state, data) {
    switch (state) {
        case 'idle':
            return '';
        case 'loading':
            return 'Checking seats...';
        case 'success':
            return `${data.remaining} of ${data.capacity} seats left.`;
        case 'empty':
            return 'This event is full. No seats left.';
        default:
            return data instanceof ApiError || data instanceof Error ? data.message : 'Could not check seats.';
    }
}

function setupCounters(form) {
    form.querySelectorAll('[data-char-count]').forEach((field) => {
        const output = form.querySelector(`#${field.dataset.charCount}`);
        const max = Number(field.getAttribute('maxlength'));
        if (!output || !max) {
            return;
        }
        const update = () => {
            output.textContent = remainingText(field.value.length, max);
        };
        field.addEventListener('input', update);
        update();
    });
}

function setupHints(form) {
    form.querySelectorAll('[data-hint]').forEach((field) => {
        const output = form.querySelector(`#${field.dataset.hint}`);
        if (!output) {
            return;
        }
        const update = () => {
            // Only hint after the person typed something, using the browser's own constraint check.
            output.textContent = field.value === '' || field.validity.valid ? '' : field.validationMessage;
        };
        field.addEventListener('input', update);
        field.addEventListener('blur', update);
    });
}

function setupAttendanceDetails(form) {
    const radios = Array.from(form.querySelectorAll('[data-attendance-mode]'));
    const sections = Array.from(form.querySelectorAll('[data-attendance-details]'));
    if (radios.length === 0 || sections.length === 0) {
        return;
    }
    const update = () => {
        const chosen = radios.find((radio) => radio.checked)?.value ?? '';
        sections.forEach((section) => {
            const show = section.dataset.attendanceDetails === chosen;
            section.hidden = !show;
            // Hidden fields are not submitted, so stale text cannot be sent by mistake.
            section.querySelectorAll('input, textarea, select').forEach((input) => {
                input.disabled = !show;
            });
        });
    };
    radios.forEach((radio) => radio.addEventListener('change', update));
    update();
}

function setupAvailability(form) {
    const select = form.querySelector('[data-availability-select]');
    const status = form.querySelector('[data-availability-status]');
    const template = form.dataset.availabilityUrl;
    if (!select || !status || !template) {
        return;
    }

    let controller = null;
    let latestRequest = 0;

    const render = (state, data) => {
        status.dataset.state = state;
        status.textContent = availabilityMessage(state, data);
    };

    const check = async () => {
        // Cancel the previous request; the sequence number also ignores any late reply.
        controller?.abort();
        const requestId = ++latestRequest;

        if (select.value === '') {
            controller = null;
            render('idle');
            return;
        }

        controller = new AbortController();
        const url = new URL(template.replace('__ID__', encodeURIComponent(select.value)), window.location.href);
        if (form.dataset.simulate) {
            url.searchParams.set('simulate', form.dataset.simulate);
        }

        render('loading');
        try {
            const data = await fetchAvailability(url.toString(), controller.signal);
            if (requestId !== latestRequest) {
                return;
            }
            render(data.remaining > 0 ? 'success' : 'empty', data);
        } catch (error) {
            if (error.name === 'AbortError' || requestId !== latestRequest) {
                return;
            }
            render('error', error instanceof ApiError ? error : new Error('Network problem. Please check your connection.'));
        }
    };

    select.addEventListener('change', check);
    if (select.value !== '') {
        check();
    }
}

function focusErrorSummary(root) {
    const summary = root.querySelector('[data-error-summary]');
    if (summary) {
        summary.focus();
    }
}

export function initRegistrationForm(root) {
    const form = root.querySelector('[data-registration-form]');
    if (!form) {
        return;
    }
    setupCounters(form);
    setupHints(form);
    setupAttendanceDetails(form);
    setupAvailability(form);
    focusErrorSummary(root);
    form.dataset.enhanced = 'true';
}

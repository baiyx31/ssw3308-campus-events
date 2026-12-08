// Lab 6 Task 5: component behaviour tests (Vitest + Vue Test Utils + happy-dom).
// Lab 7: the explorer now uses /api/v1 and the logged-in account.
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import { nextTick } from 'vue';
import EventExplorer from '../../../resources/js/vue/EventExplorer.vue';
import EventCard from '../../../resources/js/vue/components/EventCard.vue';
import { ApiError, createEventsApi, filtersFromQuery, filtersToApiQuery, filtersToQuery } from '../../../resources/js/vue/services/events-api.js';

const CATEGORIES = ['Coding', 'Music', 'Sports'];

function makeEvent(id, overrides = {}) {
    return {
        id, title: `Event ${id}`, description: 'Fictional', venue: 'Main University Hall', category: 'Coding',
        starts_at: '2027-01-15T09:00:00+08:00', capacity: 10, remaining: 5, is_full: false, ...overrides,
    };
}

function page(data, extra = {}) {
    return { data, meta: { current_page: 1, last_page: 1, per_page: 6, total: data.length, ...extra } };
}

function deferred() {
    let resolve; let reject;
    const promise = new Promise((res, rej) => { resolve = res; reject = rej; });
    return { promise, resolve, reject };
}

let warn;
let error;

beforeEach(() => {
    window.history.replaceState(null, '', '/explorer');
    warn = vi.spyOn(console, 'warn').mockImplementation(() => {});
    error = vi.spyOn(console, 'error').mockImplementation(() => {});
});

afterEach(() => {
    // Acceptance: no Vue warnings and no console errors in any test.
    expect(warn).not.toHaveBeenCalled();
    expect(error).not.toHaveBeenCalled();
    vi.restoreAllMocks();
});

const STUDENT = { name: 'Sara Student', role: 'student' };

function mountExplorer(api, user = STUDENT) {
    return mount(EventExplorer, {
        props: { api, categories: CATEGORIES, debounceMs: 0, user, loginUrl: '/login' },
        attachTo: document.body,
    });
}

describe('EventExplorer', () => {
    it('shows a loading state first, then one card per event with stable keys', async () => {
        const pending = deferred();
        const api = { listEvents: vi.fn(() => pending.promise), register: vi.fn() };
        const wrapper = mountExplorer(api);
        await nextTick();

        expect(wrapper.find('[data-loading]').exists()).toBe(true);
        expect(wrapper.find('[data-announcement]').text()).toBe('Loading events…');

        pending.resolve(page([makeEvent(1), makeEvent(2), makeEvent(3)]));
        await flushPromises();

        expect(wrapper.find('[data-loading]').exists()).toBe(false);
        expect(wrapper.findAll('[data-card]')).toHaveLength(3);
        expect(wrapper.find('[data-count]').text()).toContain('Showing 3 of 3 events');
        wrapper.unmount();
    });

    it('shows an error with a Retry button when the API fails, and retry loads again', async () => {
        const api = {
            listEvents: vi.fn()
                .mockRejectedValueOnce(new ApiError('The request failed (HTTP 500).', 500))
                .mockResolvedValueOnce(page([makeEvent(7)])),
            register: vi.fn(),
        };
        const wrapper = mountExplorer(api);
        await flushPromises();

        expect(wrapper.find('[data-error]').text()).toContain('HTTP 500');
        await wrapper.find('[data-action="retry"]').trigger('click');
        await flushPromises();

        expect(api.listEvents).toHaveBeenCalledTimes(2);
        expect(wrapper.find('[data-error]').exists()).toBe(false);
        expect(wrapper.findAll('[data-card]')).toHaveLength(1);
        wrapper.unmount();
    });

    it('shows the empty state when nothing matches', async () => {
        const api = { listEvents: vi.fn().mockResolvedValue(page([])), register: vi.fn() };
        const wrapper = mountExplorer(api);
        await flushPromises();

        expect(wrapper.find('[data-empty]').exists()).toBe(true);
        expect(wrapper.find('[data-announcement]').text()).toBe('No events match these filters.');
        wrapper.unmount();
    });

    it('reads filters from the URL on load and writes new filters back to the URL', async () => {
        window.history.replaceState(null, '', '/explorer?category=Coding&availability=open&page=2');
        const api = { listEvents: vi.fn().mockResolvedValue(page([makeEvent(1)])), register: vi.fn() };
        const wrapper = mountExplorer(api);
        await flushPromises();

        expect(api.listEvents.mock.calls[0][0]).toEqual({ q: '', category: 'Coding', availability: 'open', page: 2 });
        expect(wrapper.find('#explorer-category').element.value).toBe('Coding');

        await wrapper.find('#explorer-q').setValue('hall');
        await new Promise((r) => setTimeout(r, 5)); // debounce is 0 ms in tests
        await flushPromises();

        expect(window.location.search).toBe('?q=hall&category=Coding&availability=open');
        expect(api.listEvents.mock.calls.at(-1)[0]).toEqual({ q: 'hall', category: 'Coding', availability: 'open', page: 1 });
        wrapper.unmount();
    });

    it('restores the previous filters when the browser goes back (popstate)', async () => {
        const api = { listEvents: vi.fn().mockResolvedValue(page([makeEvent(1)])), register: vi.fn() };
        const wrapper = mountExplorer(api);
        await flushPromises();

        window.history.pushState(null, '', '/explorer?category=Music');
        window.dispatchEvent(new PopStateEvent('popstate'));
        await flushPromises();

        expect(api.listEvents.mock.calls.at(-1)[0].category).toBe('Music');
        expect(wrapper.find('#explorer-category').element.value).toBe('Music');
        wrapper.unmount();
    });

    it('selecting a card marks it pressed and opens it in the registration panel', async () => {
        const api = { listEvents: vi.fn().mockResolvedValue(page([makeEvent(1), makeEvent(2, { title: 'Jazz Night' })])), register: vi.fn() };
        const wrapper = mountExplorer(api);
        await flushPromises();

        expect(wrapper.find('#registration-heading').text()).toBe('Register');
        await wrapper.findAll('[data-action="select"]')[1].trigger('click');

        expect(wrapper.findAll('[data-action="select"]')[1].attributes('aria-pressed')).toBe('true');
        expect(wrapper.find('#registration-heading').text()).toBe('Register: Jazz Night');
        wrapper.unmount();
    });

    it('maps 422 errors to their fields, shows a summary and moves focus to it', async () => {
        const api = {
            listEvents: vi.fn().mockResolvedValue(page([makeEvent(1)])),
            register: vi.fn().mockRejectedValue(new ApiError('The given data was invalid.', 422, {
                accessibility_needs: ['The accessibility needs field must not be greater than 300 characters.'],
                terms: ['You must accept the terms to register.'],
            })),
        };
        const wrapper = mountExplorer(api);
        await flushPromises();
        await wrapper.find('[data-action="register"]').trigger('click');
        await wrapper.find('#reg-in-person').setValue(true);
        await wrapper.find('#reg-accessibility_needs').setValue('Ramp access');
        await wrapper.find('form[novalidate]:not([role])').trigger('submit');
        await flushPromises();

        const summary = wrapper.find('[data-summary]');
        expect(summary.attributes('role')).toBe('alert');
        expect(summary.text()).toContain('Please fix 2 problems below.');
        expect(wrapper.find('#reg-accessibility_needs-error').text()).toContain('300 characters');
        expect(wrapper.find('#reg-accessibility_needs').attributes('aria-invalid')).toBe('true');
        expect(wrapper.find('#reg-terms-error').text()).toBe('You must accept the terms to register.');
        expect(document.activeElement).toBe(summary.element);
        wrapper.unmount();
    });

    it('server validation stays authoritative: an empty form is still sent to Laravel', async () => {
        const api = {
            listEvents: vi.fn().mockResolvedValue(page([makeEvent(1)])),
            register: vi.fn().mockRejectedValue(new ApiError('Invalid', 422, { terms: ['You must accept the terms to register.'] })),
        };
        const wrapper = mountExplorer(api);
        await flushPromises();
        await wrapper.find('[data-action="select"]').trigger('click');
        await wrapper.find('form[novalidate]:not([role])').trigger('submit');
        await flushPromises();

        expect(api.register).toHaveBeenCalledWith(1, expect.objectContaining({ terms: false }));
        expect(wrapper.find('#reg-terms-error').text()).toBe('You must accept the terms to register.');
        wrapper.unmount();
    });

    it('a successful registration updates the seats without reloading the list', async () => {
        const api = {
            listEvents: vi.fn().mockResolvedValue(page([makeEvent(1, { remaining: 4 })])),
            register: vi.fn().mockResolvedValue({
                message: 'Registration confirmed for Event 1.',
                data: { id: 9, attendance_mode: 'online', event: makeEvent(1, { remaining: 3 }) },
            }),
        };
        const wrapper = mountExplorer(api);
        await flushPromises();
        expect(wrapper.find('[data-seats]').text()).toBe('4 of 10 seats left');

        await wrapper.find('[data-action="select"]').trigger('click');
        expect(wrapper.find('[data-registering-as]').text()).toBe('Registering as Sara Student.');
        await wrapper.find('#reg-terms').setValue(true);
        await wrapper.find('form[novalidate]:not([role])').trigger('submit');
        await flushPromises();

        expect(wrapper.find('[data-success]').text()).toBe('Registration confirmed for Event 1.');
        expect(wrapper.find('[data-seats]').text()).toBe('3 of 10 seats left');
        expect(api.listEvents).toHaveBeenCalledTimes(1); // no reload
        expect(wrapper.find('#reg-terms').element.checked).toBe(false);
        wrapper.unmount();
    });

    it('a guest sees a login link instead of the form', async () => {
        const api = { listEvents: vi.fn().mockResolvedValue(page([makeEvent(1)])), register: vi.fn() };
        const wrapper = mountExplorer(api, null);
        await flushPromises();
        await wrapper.find('[data-action="select"]').trigger('click');

        expect(wrapper.find('[data-login-required] a').attributes('href')).toBe('/login');
        expect(wrapper.find('form[novalidate]:not([role])').exists()).toBe(false);
        wrapper.unmount();
    });

    it('shows 401 (session ended) and 409 (full or duplicate) from the server in the summary', async () => {
        const api = {
            listEvents: vi.fn().mockResolvedValue(page([makeEvent(1)])),
            register: vi.fn()
                .mockRejectedValueOnce(new ApiError('Please log in first.', 401))
                .mockRejectedValueOnce(new ApiError('Sorry, this event is full.', 409)),
        };
        const wrapper = mountExplorer(api);
        await flushPromises();
        await wrapper.find('[data-action="select"]').trigger('click');
        await wrapper.find('#reg-terms').setValue(true);

        await wrapper.find('form[novalidate]:not([role])').trigger('submit');
        await flushPromises();
        expect(wrapper.find('[data-summary]').text()).toContain('Please log in with your student account');
        expect(wrapper.find('[data-summary] a').attributes('href')).toBe('/login');

        await wrapper.find('form[novalidate]:not([role])').trigger('submit');
        await flushPromises();
        expect(wrapper.find('[data-summary]').text()).toContain('Sorry, this event is full.');
        wrapper.unmount();
    });
});

describe('EventCard', () => {
    it('emits select and register with the id and never mutates its props', async () => {
        const event = Object.freeze(makeEvent(5));
        const wrapper = mount(EventCard, { props: { event, selected: false } });

        await wrapper.find('[data-action="select"]').trigger('click');
        await wrapper.find('[data-action="register"]').trigger('click');

        expect(wrapper.emitted('select')).toEqual([[5]]);
        expect(wrapper.emitted('register')).toEqual([[5]]);
        expect(event).toEqual(makeEvent(5));
    });
});

describe('events-api service', () => {
    it('round-trips filters through the URL and drops unknown values', () => {
        expect(filtersFromQuery('?q=hall&category=Hacking&availability=maybe&page=-3', CATEGORIES))
            .toEqual({ q: 'hall', category: '', availability: '', page: 1 });
        expect(filtersToQuery({ q: ' hall ', category: 'Music', availability: '', page: 1 })).toBe('q=hall&category=Music');
        expect(decodeURIComponent(filtersToApiQuery({ q: 'hall', category: 'Music', availability: 'open', page: 2 })))
            .toBe('filter[q]=hall&filter[category]=Music&filter[availability]=open&page=2');
    });

    it('turns HTTP errors and unreadable JSON into ApiError, and sends the CSRF token', async () => {
        const fetchImpl = vi.fn()
            .mockResolvedValueOnce({ ok: false, status: 422, json: async () => ({ message: 'Invalid', errors: { email: ['Bad'] } }) })
            .mockResolvedValueOnce({ ok: true, status: 200, json: async () => { throw new SyntaxError('bad'); } })
            .mockRejectedValueOnce(new TypeError('Failed to fetch'));
        const api = createEventsApi({ baseUrl: '/api/v1', csrfToken: 'token-123', fetchImpl });

        await expect(api.register(1, { terms: true })).rejects.toMatchObject({ status: 422, errors: { email: ['Bad'] } });
        expect(fetchImpl.mock.calls[0][0]).toBe('/api/v1/events/1/registrations');
        expect(fetchImpl.mock.calls[0][1].headers['X-CSRF-TOKEN']).toBe('token-123');
        await expect(api.listEvents({ q: '', category: '', availability: '', page: 1 })).rejects.toMatchObject({ status: 200 });
        await expect(api.listEvents({ q: '', category: '', availability: '', page: 1 })).rejects.toMatchObject({ status: 0 });
    });
});

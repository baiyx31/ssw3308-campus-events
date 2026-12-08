// Lab 6: the only place where the Vue explorer talks to Laravel.
// Lab 7: it now uses the versioned API /api/v1 (see README "API contract").
// Components never call fetch() themselves; they receive this API object.

export const AVAILABILITY = ['open', 'full'];

export class ApiError extends Error {
    /**
     * @param {string} message  text safe to show to the user
     * @param {number} status   HTTP status (0 = network error)
     * @param {Record<string, string[]>} errors  Laravel 422 field errors
     */
    constructor(message, status, errors = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
    }
}

/** Empty filter state. `page` is a number, everything else a string. */
export function emptyFilters() {
    return { q: '', category: '', availability: '', page: 1 };
}

/**
 * Read filters from a URL query string (for reload and browser back).
 * Unknown values are dropped so a hand-edited URL cannot break the page.
 */
export function filtersFromQuery(search, categories = []) {
    const params = new URLSearchParams(search);
    const filters = emptyFilters();
    filters.q = (params.get('q') ?? '').slice(0, 100);
    const category = params.get('category') ?? '';
    filters.category = categories.includes(category) ? category : '';
    const availability = params.get('availability') ?? '';
    filters.availability = AVAILABILITY.includes(availability) ? availability : '';
    const page = Number.parseInt(params.get('page') ?? '1', 10);
    filters.page = Number.isInteger(page) && page > 0 ? page : 1;
    return filters;
}

/** Turn filters into a query string, leaving out empty values and page 1. */
export function filtersToQuery(filters) {
    const params = new URLSearchParams();
    if (filters.q.trim() !== '') params.set('q', filters.q.trim());
    if (filters.category !== '') params.set('category', filters.category);
    if (filters.availability !== '') params.set('availability', filters.availability);
    if (filters.page > 1) params.set('page', String(filters.page));
    return params.toString();
}

/**
 * Lab 7: the API uses filter[...] parameters (allowlisted on the server).
 * The page URL keeps the short names (q, category, ...) for people.
 */
export function filtersToApiQuery(filters) {
    const params = new URLSearchParams();
    if (filters.q.trim() !== '') params.set('filter[q]', filters.q.trim());
    if (filters.category !== '') params.set('filter[category]', filters.category);
    if (filters.availability !== '') params.set('filter[availability]', filters.availability);
    if (filters.page > 1) params.set('page', String(filters.page));
    return params.toString();
}

/**
 * @param {{ baseUrl: string, csrfToken: string, fetchImpl?: typeof fetch }} options
 */
export function createEventsApi({ baseUrl, csrfToken, fetchImpl = (...args) => fetch(...args) }) {
    async function request(url, options = {}) {
        let response;
        try {
            response = await fetchImpl(url, {
                ...options,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(options.headers ?? {}),
                },
            });
        } catch (error) {
            if (error?.name === 'AbortError') throw error;
            throw new ApiError('Could not reach the server. Check your connection and try again.', 0);
        }

        let body = null;
        try {
            body = await response.json();
        } catch {
            throw new ApiError('The server sent a response that could not be read.', response.status);
        }

        if (!response.ok) {
            const fallback = {
                401: 'Please log in first.',
                403: 'You are not allowed to do this.',
                419: 'Your session expired. Reload the page and try again.',
            }[response.status] ?? `The request failed (HTTP ${response.status}).`;
            throw new ApiError(body?.message || fallback, response.status, body?.errors ?? {});
        }
        return body;
    }

    return {
        listEvents(filters, signal) {
            const query = filtersToApiQuery(filters);
            return request(`${baseUrl}/events${query ? `?${query}` : ''}`, { signal });
        },
        register(eventId, payload) {
            return request(`${baseUrl}/events/${encodeURIComponent(eventId)}/registrations`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify(payload),
            });
        },
    };
}

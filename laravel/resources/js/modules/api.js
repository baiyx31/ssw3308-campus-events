// All network access for Lab 5 lives here.

export class ApiError extends Error {
    constructor(message, status) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
    }
}

/**
 * GET /events/{id}/availability
 * Resolves with {id, title, capacity, remaining, is_full}.
 * Rejects with ApiError (HTTP error or invalid JSON) or the AbortError from fetch.
 *
 * @param {string} url
 * @param {AbortSignal} signal
 */
export async function fetchAvailability(url, signal) {
    const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        signal,
    });

    const text = await response.text();
    let body = null;
    try {
        body = text === '' ? null : JSON.parse(text);
    } catch {
        throw new ApiError('The server sent a reply we could not read. Please try again.', response.status);
    }

    if (!response.ok) {
        const message = body && typeof body.message === 'string' ? body.message : `Request failed (${response.status}).`;
        throw new ApiError(message, response.status);
    }

    if (!body || typeof body.remaining !== 'number' || typeof body.capacity !== 'number') {
        throw new ApiError('The server sent a reply we could not read. Please try again.', response.status);
    }

    return body;
}

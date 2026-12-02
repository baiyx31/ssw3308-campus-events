// Progressive filtering of the event cards on the home page.
// Without JavaScript the same <form> is submitted to the server (GET) instead.

/**
 * Pure rule shared with PortalController::matches(). Exported for node --test.
 *
 * @param {{search: string, category: string, available: string}} card
 * @param {{q: string, category: string, availability: string}} criteria
 * @returns {boolean}
 */
export function cardMatches(card, criteria) {
    const q = criteria.q.trim().toLowerCase();
    if (q !== '' && !card.search.includes(q)) {
        return false;
    }
    if (criteria.category !== '' && card.category !== criteria.category) {
        return false;
    }
    return criteria.availability === '' || card.available === criteria.availability;
}

/**
 * @param {Array<{search: string, category: string, available: string}>} cards
 * @param {{q: string, category: string, availability: string}} criteria
 * @returns {boolean[]} one flag per card: true = show
 */
export function filterEvents(cards, criteria) {
    return cards.map((card) => cardMatches(card, criteria));
}

export function describeCount(shown, total) {
    if (shown === 0) {
        return `No events match these filters (0 of ${total}).`;
    }
    return `Showing ${shown} of ${total} events`;
}

export function initEventFilter(root) {
    const form = root.querySelector('[data-event-filter-form]');
    const list = root.querySelector('[data-event-list]');
    if (!form || !list) {
        return;
    }

    const cards = Array.from(list.querySelectorAll('[data-event-card]'));
    const countEl = root.querySelector('[data-result-count]');
    const statusEl = root.querySelector('[data-filter-status]');
    const emptyEl = root.querySelector('[data-empty-message]');
    let statusTimer = 0;

    const readCriteria = () => ({
        q: form.elements.namedItem('q').value,
        category: form.elements.namedItem('category').value,
        availability: form.elements.namedItem('availability').value,
    });

    const apply = () => {
        const criteria = readCriteria();
        const flags = filterEvents(
            cards.map((card) => ({
                search: card.dataset.search ?? '',
                category: card.dataset.category ?? '',
                available: card.dataset.available ?? '',
            })),
            criteria,
        );

        let shown = 0;
        cards.forEach((card, index) => {
            card.hidden = !flags[index];
            if (flags[index]) {
                shown += 1;
            }
        });

        const message = describeCount(shown, cards.length);
        if (countEl) {
            countEl.textContent = message;
        }
        if (emptyEl) {
            emptyEl.hidden = shown !== 0;
        }

        // Keep the address bar in sync so reload / share gives the same result.
        const params = new URLSearchParams();
        Object.entries(criteria).forEach(([key, value]) => {
            if (value.trim() !== '') {
                params.set(key, value.trim());
            }
        });
        const query = params.toString();
        window.history.replaceState(null, '', query ? `?${query}` : window.location.pathname);

        // Polite announcement, slightly delayed so screen readers are not flooded while typing.
        window.clearTimeout(statusTimer);
        statusTimer = window.setTimeout(() => {
            if (statusEl) {
                statusEl.textContent = message;
            }
        }, 400);
    };

    form.addEventListener('input', apply);
    form.addEventListener('change', apply);
    form.addEventListener('submit', (event) => {
        // JavaScript already filtered the cards; no page reload needed.
        event.preventDefault();
        apply();
    });
    form.dataset.enhanced = 'true';
}

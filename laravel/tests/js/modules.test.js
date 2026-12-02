// Run with: npm run test:js   (Node's built-in test runner, no extra packages)
import test from 'node:test';
import assert from 'node:assert/strict';
import { cardMatches, describeCount, filterEvents } from '../../resources/js/modules/event-filter.js';
import { availabilityMessage, remainingText } from '../../resources/js/modules/registration-form.js';
import { ApiError, fetchAvailability } from '../../resources/js/modules/api.js';

const cards = [
    { search: 'jazz evening music hall', category: 'Music', available: 'open' },
    { search: 'python basics lab 3', category: 'Coding', available: 'open' },
    { search: 'tiny yoga field', category: 'Wellness', available: 'full' },
];
const none = { q: '', category: '', availability: '' };

test('no criteria shows every card', () => {
    assert.deepEqual(filterEvents(cards, none), [true, true, true]);
});

test('search is case-insensitive and trimmed', () => {
    assert.deepEqual(filterEvents(cards, { ...none, q: '  PYTHON ' }), [false, true, false]);
});

test('category and availability combine', () => {
    assert.deepEqual(filterEvents(cards, { ...none, availability: 'full' }), [false, false, true]);
    assert.equal(cardMatches(cards[0], { q: 'jazz', category: 'Coding', availability: '' }), false);
});

test('count text covers the empty state', () => {
    assert.equal(describeCount(2, 3), 'Showing 2 of 3 events');
    assert.match(describeCount(0, 3), /No events match/);
});

test('character counter text', () => {
    assert.equal(remainingText(98, 100), '2 characters left.');
    assert.equal(remainingText(99, 100), '1 character left.');
});

test('availability messages for each state', () => {
    assert.equal(availabilityMessage('loading'), 'Checking seats...');
    assert.equal(availabilityMessage('success', { remaining: 3, capacity: 10 }), '3 of 10 seats left.');
    assert.match(availabilityMessage('empty'), /full/);
    assert.equal(availabilityMessage('error', new ApiError('Closed', 422)), 'Closed');
});

const fakeFetch = (status, text) => async () => ({ ok: status >= 200 && status < 300, status, text: async () => text });

test('fetchAvailability: success, HTTP error and invalid JSON', async () => {
    const original = globalThis.fetch;
    try {
        globalThis.fetch = fakeFetch(200, '{"id":1,"capacity":10,"remaining":4,"is_full":false}');
        assert.equal((await fetchAvailability('/x')).remaining, 4);

        globalThis.fetch = fakeFetch(422, '{"message":"Registration is closed for this event."}');
        await assert.rejects(fetchAvailability('/x'), { name: 'ApiError', status: 422, message: 'Registration is closed for this event.' });

        globalThis.fetch = fakeFetch(500, '<html>oops</html>');
        await assert.rejects(fetchAvailability('/x'), { name: 'ApiError', status: 500 });

        globalThis.fetch = fakeFetch(200, '{"remaining": 5,');
        await assert.rejects(fetchAvailability('/x'), { name: 'ApiError' });
    } finally {
        globalThis.fetch = original;
    }
});

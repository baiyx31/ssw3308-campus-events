// Lab 5 entry point. Vite bundles this file as an ES module (deferred), so the
// DOM is ready when it runs. Each feature lives in its own module and nothing is
// put on `window`.
import '../css/app.css';
import { initEventFilter } from './modules/event-filter.js';
import { initRegistrationForm } from './modules/registration-form.js';

initEventFilter(document);
initRegistrationForm(document);

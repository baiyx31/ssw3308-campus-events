import { defineConfig } from 'vitest/config';
import vue from '@vitejs/plugin-vue';

// Component tests for the Lab 6 Vue explorer (no Laravel plugin needed here).
export default defineConfig({
    plugins: [vue()],
    test: {
        environment: 'happy-dom',
        include: ['tests/js/vue/**/*.test.js'],
    },
});

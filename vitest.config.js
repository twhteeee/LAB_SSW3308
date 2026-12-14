import { defineConfig } from "vitest/config";
import vue from "@vitejs/plugin-vue";

// Separate from vite.config.js so the Laravel plugin does not run during tests.
export default defineConfig({
    plugins: [vue()],
    test: {
        environment: "jsdom",
        include: ["tests/js/**/*.test.js"],
    },
});

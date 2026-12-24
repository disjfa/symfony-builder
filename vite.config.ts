import { defineConfig } from "vite-plus";
import Symfony from "@symfony/reprise/vite";

export default defineConfig({
    input: {
        app: "./assets/app.js",
    },
    staged: {
        "*": "vp check --fix",
    },
    fmt: {
        ignorePatterns: ["config/schema.json"],
    },
    lint: {
        jsPlugins: [{ name: "vite-plus", specifier: "vite-plus/oxlint-plugin" }],
        rules: { "vite-plus/prefer-vite-plus-imports": "error" },
        options: { typeAware: true, typeCheck: true },
    },
    plugins: [
        Symfony({
            stimulus: "./assets/controllers.json",
        }),
    ],
});

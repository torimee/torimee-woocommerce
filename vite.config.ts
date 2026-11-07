import { defineConfig, type UserConfig } from 'vite';

// WordPress loads classic scripts: one IIFE per entry, so each entry is a separate build (TORIMEE_ENTRY, see package.json).
const entries: Record<string, string> = {
    checkout: 'resources/js/checkout/index.tsx',
    settings: 'resources/js/settings/index.ts',
};

// Provided by WordPress/WooCommerce at runtime; script dependencies in PHP (BlocksIntegration, TorimeeGateway) must match.
const globals: Record<string, string> = {
    '@woocommerce/blocks-registry': 'wc.wcBlocksRegistry',
    '@woocommerce/settings': 'wc.wcSettings',
    '@wordpress/api-fetch': 'wp.apiFetch',
    '@wordpress/element': 'wp.element',
    '@wordpress/html-entities': 'wp.htmlEntities',
    '@wordpress/i18n': 'wp.i18n',
    react: 'React',
    'react/jsx-runtime': 'ReactJSXRuntime',
};

export default defineConfig((): UserConfig => {
    const name = process.env.TORIMEE_ENTRY ?? '';
    const entry = entries[name];

    if (entry === undefined) {
        throw new Error(`Set TORIMEE_ENTRY to one of: ${Object.keys(entries).join(', ')}`);
    }

    return {
        build: {
            outDir: 'assets/build',
            emptyOutDir: false,
            lib: {
                entry,
                name: `torimee_${name}`,
                formats: ['iife'],
                fileName: () => `${name}.js`,
            },
            rollupOptions: {
                external: Object.keys(globals),
                output: { globals },
            },
        },
    };
});

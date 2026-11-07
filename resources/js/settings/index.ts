import apiFetch from '@wordpress/api-fetch';
import { __ } from '@wordpress/i18n';

// "Test connection" in the gateway settings → RestApiRoutes\TestConnectionRoute.
interface TestConnectionResponse {
    message: string;
}

document.querySelectorAll<HTMLButtonElement>('[data-torimee-test-connection]').forEach((button) => {
    const result = button.parentElement?.querySelector<HTMLElement>('[data-torimee-test-connection-result]');

    button.addEventListener('click', async () => {
        button.disabled = true;

        if (result) {
            result.textContent = __('Testing…', 'torimee');
        }

        try {
            const response = await apiFetch<TestConnectionResponse>({ path: '/torimee/v1/test-connection', method: 'POST' });

            if (result) {
                result.textContent = `✓ ${response.message}`;
            }
        } catch (error) {
            const message = (error as { message?: string }).message ?? __('Connection failed.', 'torimee');

            if (result) {
                result.textContent = `✗ ${message}`;
            }
        } finally {
            button.disabled = false;
        }
    });
});

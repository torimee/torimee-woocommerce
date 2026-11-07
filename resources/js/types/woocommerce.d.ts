// WooCommerce Blocks globals (window.wc.*) used by the checkout integration; mapped as externals in vite.config.ts.

declare module '@woocommerce/blocks-registry' {
    import type { ReactNode } from 'react';

    export interface PaymentMethodConfiguration {
        name: string;
        label: ReactNode;
        content: ReactNode;
        edit: ReactNode;
        canMakePayment: () => boolean;
        ariaLabel: string;
        supports?: { features?: string[] };
    }

    export function registerPaymentMethod(configuration: PaymentMethodConfiguration): void;
}

declare module '@woocommerce/settings' {
    export function getSetting<T>(name: string, fallback?: T): T;
}

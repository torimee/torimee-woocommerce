import { registerPaymentMethod } from '@woocommerce/blocks-registry';
import { getSetting } from '@woocommerce/settings';
import { decodeEntities } from '@wordpress/html-entities';
import { __ } from '@wordpress/i18n';

// Gateway\BlocksIntegration::get_payment_method_data()
interface TorimeeData {
    title?: string;
    description?: string;
    supports?: string[];
}

const data = getSetting<TorimeeData>('torimee_data', {});
const title = decodeEntities(data.title ?? '') || __('Online payment', 'torimee');
const description = decodeEntities(data.description ?? '');

const Content = () => <>{description}</>;

registerPaymentMethod({
    name: 'torimee',
    label: <span>{title}</span>,
    content: <Content />,
    edit: <Content />,
    // Currency and configuration are checked on the server (TorimeeGateway::is_available()).
    canMakePayment: () => true,
    ariaLabel: title,
    supports: { features: data.supports ?? ['products'] },
});

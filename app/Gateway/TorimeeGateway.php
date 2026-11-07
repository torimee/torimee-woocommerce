<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Gateway;

use Torimee\WooCommerce\Api\ApiException;
use Torimee\WooCommerce\Api\Client;
use Torimee\WooCommerce\Api\ShopDomain;
use Torimee\WooCommerce\Api\ShopSignature;
use Torimee\WooCommerce\Payments\CreatePayment;
use Torimee\WooCommerce\Payments\Currencies;
use Torimee\WooCommerce\Payments\RequestRefund;
use Torimee\WooCommerce\Plugin;
use Torimee\WooCommerce\Support\Assets;
use Torimee\WooCommerce\Support\Logger;
use WC_Admin_Settings;
use WC_Order;
use WC_Payment_Gateway;
use WP_Error;

/**
 * Redirects the customer to the Torimee hosted checkout. The order is paid only by a Torimee webhook (or a status
 * check of the payment), never by the customer's return.
 */
final class TorimeeGateway extends WC_Payment_Gateway
{
    public const string ID = 'torimee';

    public const array SUPPORTS = ['products', 'refunds'];

    public function __construct()
    {
        $this->id = self::ID;
        $this->method_title = __('Torimee', 'torimee');
        $this->method_description = __('Customers pay on the Torimee hosted checkout, which routes the payment to the best payment gateway.', 'torimee');
        $this->icon = Plugin::url('assets/images/torimee.svg');
        $this->has_fields = false;
        $this->supports = self::SUPPORTS;

        $this->init_form_fields();
        $this->init_settings();

        $this->title = $this->get_option('title');
        $this->description = $this->get_option('description');

        // @phpstan-ignore return.void (the standard WooCommerce pattern; the return value is unused)
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
    }

    public function init_form_fields(): void
    {
        $this->form_fields = [
            'enabled' => [
                'title' => __('Enable/Disable', 'torimee'),
                'type' => 'checkbox',
                'label' => __('Enable Torimee', 'torimee'),
                'default' => 'no',
            ],
            'title' => [
                'title' => __('Title', 'torimee'),
                'type' => 'text',
                'description' => __('Payment method name shown to the customer at checkout.', 'torimee'),
                'default' => __('Online payment', 'torimee'),
                'desc_tip' => true,
            ],
            'description' => [
                'title' => __('Description', 'torimee'),
                'type' => 'textarea',
                'description' => __('Shown to the customer when the payment method is selected.', 'torimee'),
                'default' => __('You will be redirected to a secure payment page to complete the payment.', 'torimee'),
                'desc_tip' => true,
            ],
            'connection' => [
                'title' => __('Connection with Torimee', 'torimee'),
                'type' => 'title',
                'description' => sprintf(
                    /* translators: %s: shop domain */
                    __('In the Torimee panel, add a shop with the domain %s and copy its secret here.', 'torimee'),
                    '<code>' . esc_html(ShopDomain::current()) . '</code>',
                ),
            ],
            'api_url' => [
                'title' => __('API URL', 'torimee'),
                'type' => 'text',
                'description' => __('Change only for a staging or local Torimee.', 'torimee'),
                'default' => Settings::DEFAULT_API_URL,
                'desc_tip' => true,
            ],
            'secret' => [
                'title' => __('Shop secret', 'torimee'),
                'type' => 'torimee_secret',
                'description' => __(
                    'Shown once in the Torimee panel. tms_live_… = real payments, tms_test_… = a Torimee test account (free test payments).',
                    'torimee',
                ),
                'default' => '',
            ],
            'test_connection' => [
                'title' => __('Test connection', 'torimee'),
                'type' => 'torimee_test_connection',
                'description' => __('Save the settings first — the test uses the saved API URL and secret.', 'torimee'),
            ],
            'webhook_url' => [
                'title' => __('Webhook URL', 'torimee'),
                'type' => 'torimee_webhook_url',
                'description' => __(
                    'Sent to Torimee with every payment, nothing to set in the Torimee panel. The shop must be reachable at this address.',
                    'torimee',
                ),
            ],
            'debug' => [
                'title' => __('Debug log', 'torimee'),
                'type' => 'checkbox',
                'label' => __('Log Torimee API calls (WooCommerce → Status → Logs, source "torimee")', 'torimee'),
                'default' => 'no',
            ],
        ];
    }

    public function process_admin_options(): bool
    {
        $saved = parent::process_admin_options();
        Currencies::forget();

        return $saved;
    }

    public function is_available(): bool
    {
        if (!parent::is_available() || !Settings::load()->isConfigured()) {
            return false;
        }

        // Unknown (Torimee unreachable) keeps the method visible; creating the payment reports the problem.
        return (new Currencies(Client::fromSettings()))->supports(get_woocommerce_currency()) !== false;
    }

    /**
     * @param int $order_id
     * @return array{result: string, redirect?: string}
     */
    public function process_payment($order_id): array
    {
        $order = wc_get_order($order_id);

        if (!$order instanceof WC_Order) {
            return ['result' => 'failure'];
        }

        $client = Client::fromSettings();

        try {
            $payment = (new CreatePayment($client, new Currencies($client)))
                ->handle($order, $this->get_return_url($order), wc_get_cart_url(), rest_url('torimee/v1/webhook'));
        } catch (ApiException $exception) {
            if ($exception->isDecline()) {
                /* translators: %s: decline code */
                $order->add_order_note(sprintf(__('Torimee declined the payment (%s).', 'torimee'), $exception->declineCode() ?? '—'));
                wc_add_notice(__('This payment method cannot be used for this order. Please choose another one.', 'torimee'), 'error');
            } else {
                /* translators: %s: error code */
                $order->add_order_note(sprintf(__('Torimee payment could not be created (%s).', 'torimee'), $exception->errorCode));
                wc_add_notice(__('The payment could not be started. Please try again or choose another payment method.', 'torimee'), 'error');
            }

            return ['result' => 'failure'];
        }

        if ($payment->redirectUrl === null) {
            Logger::error("Payment {$payment->id} for order {$order->get_id()} has no redirect URL ({$payment->status->value}).");
            wc_add_notice(__('The payment could not be started. Please try again or choose another payment method.', 'torimee'), 'error');

            return ['result' => 'failure'];
        }

        /* translators: %s: Torimee payment id */
        $order->add_order_note(sprintf(__('Torimee payment %s created, customer redirected to Torimee.', 'torimee'), $payment->id));

        return ['result' => 'success', 'redirect' => $payment->redirectUrl];
    }

    /**
     * @param int $order_id
     * @param float|string|null $amount
     * @param string $reason
     */
    public function process_refund($order_id, $amount = null, $reason = ''): bool|WP_Error
    {
        $order = wc_get_order($order_id);

        if (!$order instanceof WC_Order || $amount === null || (float)$amount <= 0) {
            return new WP_Error('torimee_refund_invalid', __('Refund amount must be greater than zero.', 'torimee'));
        }

        $client = Client::fromSettings();

        try {
            $refund = (new RequestRefund($client, new Currencies($client)))->handle($order, $amount, (string)$reason);
        } catch (ApiException $exception) {
            return new WP_Error('torimee_refund_failed', sprintf(
                /* translators: %s: error message from Torimee */
                __('Torimee did not accept the refund: %s', 'torimee'),
                $exception->getMessage(),
            ));
        }

        /* translators: %s: Torimee refund id */
        $order->add_order_note(sprintf(__('Torimee refund %s requested — the result will arrive shortly.', 'torimee'), $refund->id));

        return true;
    }

    /**
     * Password field that never renders the saved secret; empty on save keeps it (validate_secret_field()).
     *
     * @param string $key
     * @param array<string, mixed> $data
     */
    public function generate_torimee_secret_html($key, $data): string
    {
        $field = $this->get_field_key($key);
        $saved = $this->get_option($key) !== '';
        // The key is the public part of the secret: shown to tell which shop and environment the plugin talks to.
        $shopKey = ShopSignature::keyOf((string)$this->get_option($key));
        $mode = $shopKey === null ? '' : sprintf(
            '<br><code>%s</code> · %s',
            esc_html($shopKey),
            ShopSignature::isTestKey($shopKey)
                ? esc_html__('Test mode: a shop of a Torimee test account, no real money is charged.', 'torimee')
                : esc_html__('Live: real payments.', 'torimee'),
        );

        return $this->row($field, $data, sprintf(
            '<input class="input-text regular-input" type="password" name="%1$s" id="%1$s" value="" autocomplete="new-password" placeholder="%2$s" />%3$s',
            esc_attr($field),
            esc_attr($saved ? __('Saved — leave empty to keep it', 'torimee') : ''),
            $mode,
        ));
    }

    /**
     * @param string $key
     * @param string|null $value
     */
    public function validate_secret_field($key, $value): string
    {
        $value = trim(stripslashes((string)$value));

        if ($value !== '' && ShopSignature::keyOf($value) === null) {
            WC_Admin_Settings::add_error(
                __('This is not a Torimee shop secret. Copy it from the shop in the Torimee panel (tms_live_… or tms_test_…).', 'torimee'),
            );

            return $this->get_option($key);
        }

        return $value === '' ? $this->get_option($key) : sanitize_text_field($value);
    }

    /**
     * @param string $key
     * @param array<string, mixed> $data
     */
    public function generate_torimee_test_connection_html($key, $data): string
    {
        Assets::registerScript('torimee-settings', 'settings', ['wp-api-fetch', 'wp-i18n']);
        wp_enqueue_script('torimee-settings');

        return $this->row($this->get_field_key($key), $data, sprintf(
            '<button type="button" class="button" data-torimee-test-connection>%s</button> <span data-torimee-test-connection-result></span>',
            esc_html__('Test connection', 'torimee'),
        ));
    }

    /**
     * @param string $key
     * @param array<string, mixed> $data
     */
    public function generate_torimee_webhook_url_html($key, $data): string
    {
        $field = $this->get_field_key($key);

        return $this->row($field, $data, sprintf(
            '<input class="input-text regular-input" type="text" id="%s" value="%s" readonly onfocus="this.select()" />',
            esc_attr($field),
            esc_url(rest_url('torimee/v1/webhook')),
        ));
    }

    /** Not stored: the button and the webhook URL are display-only fields. */
    public function validate_test_connection_field(): string
    {
        return '';
    }

    public function validate_webhook_url_field(): string
    {
        return '';
    }

    /**
     * Settings row in the WC_Settings_API markup. $control is already escaped.
     *
     * @param array<string, mixed> $data
     */
    private function row(string $field, array $data, string $control): string
    {
        $title = is_string($data['title'] ?? null) ? $data['title'] : '';
        $description = is_string($data['description'] ?? null) ? $data['description'] : '';

        return sprintf(
            '<tr valign="top"><th scope="row" class="titledesc"><label for="%1$s">%2$s</label></th>'
            . '<td class="forminp"><fieldset><legend class="screen-reader-text"><span>%2$s</span></legend>%3$s'
            . '<p class="description">%4$s</p></fieldset></td></tr>',
            esc_attr($field),
            esc_html($title),
            $control,
            wp_kses_post($description),
        );
    }
}

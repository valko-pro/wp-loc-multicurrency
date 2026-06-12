<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Payment currency persistence and helpers for refund/conversion math.
 *
 * _payment_currency       what the gateway actually charged
 * _payment_exchange_rate  rate between the display currency and the
 *                         payment currency at checkout time
 */
class WP_LOC_MC_Gateway_Order_Meta {

    public function __construct() {
        add_action( 'woocommerce_checkout_create_order', [ $this, 'persist_payment_meta' ], 20 );
        add_action( 'woocommerce_admin_order_data_after_billing_address', [ $this, 'render_charged_badge' ] );
        add_action( 'woocommerce_thankyou', [ $this, 'render_original_currency_note' ], 5 );
        add_action( 'woocommerce_email_order_meta', [ $this, 'email_original_currency_note' ] );
    }

    public function persist_payment_meta( $order ): void {
        $order->update_meta_data( '_payment_currency', $order->get_currency() );

        $original_rate = (string) $order->get_meta( '_wcml_original_exchange_rate' );
        $order->update_meta_data( '_payment_exchange_rate', $original_rate !== '' ? $original_rate : '1' );
    }

    public static function get_payment_currency( int $order_id ): string {
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            return WP_LOC_MC_Settings::base_currency();
        }

        return (string) ( $order->get_meta( '_payment_currency' ) ?: $order->get_currency() );
    }

    /**
     * Convert an amount from the checkout display currency to the payment
     * currency using the rate stored on the order (for refund API calls).
     */
    public static function convert_amount( float $amount, int $order_id ): float {
        $order = wc_get_order( $order_id );

        if ( ! $order ) {
            return $amount;
        }

        $rate = (float) $order->get_meta( '_payment_exchange_rate' );

        if ( $rate <= 0 || $rate == 1 ) {
            return $amount;
        }

        return WP_LOC_MC_Converter::round( $amount / $rate, self::get_payment_currency( $order_id ) );
    }

    public function render_charged_badge( $order ): void {
        $original = (string) $order->get_meta( '_wcml_original_currency' );

        if ( $original === '' ) {
            return;
        }

        $rate = (string) $order->get_meta( '_wcml_original_exchange_rate' );

        echo '<p><strong>' . esc_html__( 'Charged:', 'wp-loc-mc' ) . '</strong> '
            . wp_kses_post( wc_price( $order->get_total(), [ 'currency' => $order->get_currency() ] ) )
            . ' ' . sprintf(
                /* translators: 1: original currency, 2: exchange rate */
                esc_html__( '(customer saw %1$s, rate %2$s)', 'wp-loc-mc' ),
                esc_html( $original ),
                esc_html( $rate )
            ) . '</p>';
    }

    public function render_original_currency_note( $order_id ): void {
        $note = $this->original_currency_note( wc_get_order( $order_id ) );

        if ( $note !== '' ) {
            echo '<p class="wp-loc-mc-conversion-note">' . esc_html( $note ) . '</p>';
        }
    }

    public function email_original_currency_note( $order ): void {
        $note = $this->original_currency_note( $order );

        if ( $note !== '' ) {
            echo '<p>' . esc_html( $note ) . '</p>';
        }
    }

    private function original_currency_note( $order ): string {
        if ( ! $order ) {
            return '';
        }

        $original = (string) $order->get_meta( '_wcml_original_currency' );

        if ( $original === '' ) {
            return '';
        }

        return sprintf(
            /* translators: 1: charged currency, 2: original currency */
            __( 'Prices were shown in %2$s; the payment was charged in %1$s.', 'wp-loc-mc' ),
            $order->get_currency(),
            $original
        );
    }
}

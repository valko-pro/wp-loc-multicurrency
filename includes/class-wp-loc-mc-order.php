<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Locks the active currency on the order at checkout. Item prices are
 * already converted by the price filters when totals are calculated;
 * WC stores the currency natively (_order_currency) and the WPML-compatible
 * meta key is added for ecosystem interoperability.
 */
class WP_LOC_MC_Order {

    const META_KEY = '_wcml_order_currency';

    public function __construct() {
        add_action( 'woocommerce_checkout_create_order', [ $this, 'lock_currency' ] );
        add_action( 'woocommerce_admin_order_data_after_billing_address', [ $this, 'render_currency_badge' ] );
    }

    public function lock_currency( $order ): void {
        $active = WP_LOC_MC_Resolver::get_active_currency();

        // Gateway pre-charge conversion (priority 5) may have already moved the
        // order to the base currency — record the display currency, keep theirs.
        if ( ! $order->meta_exists( '_wcml_original_currency' ) ) {
            $order->set_currency( $active );
        }

        $order->update_meta_data( self::META_KEY, $active );
    }

    public function render_currency_badge( $order ): void {
        $currency = $order->get_currency();
        $base = WP_LOC_MC_Settings::base_currency();

        if ( $currency === $base ) {
            return;
        }

        echo '<p><strong>' . esc_html__( 'Order currency:', 'wp-loc-mc' ) . '</strong> '
            . esc_html( $currency ) . ' '
            . esc_html__( '(locked at checkout)', 'wp-loc-mc' ) . '</p>';
    }
}

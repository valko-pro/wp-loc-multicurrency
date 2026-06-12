<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Pre-charge conversion: when the chosen gateway does not support the active
 * currency but opted into conversion, the order is moved to the base currency
 * BEFORE the currency lock (priority 5 < 10). The order then lives in the
 * charged currency — consistent for the gateway, totals and refunds — and the
 * display currency at checkout is kept in meta:
 *   _wcml_original_currency      display currency the customer saw
 *   _wcml_original_exchange_rate rate used (1 base = <rate> original)
 */
class WP_LOC_MC_Gateway_Conversion {

    public function __construct() {
        add_action( 'woocommerce_checkout_create_order', [ $this, 'maybe_convert_order' ], 5 );
    }

    public function maybe_convert_order( $order ): void {
        $active = WP_LOC_MC_Resolver::get_active_currency();
        $base = WP_LOC_MC_Settings::base_currency();
        $gateway_id = (string) $order->get_payment_method();

        if ( $active === $base || $gateway_id === '' ) {
            return;
        }

        if ( WP_LOC_MC_Gateway_Registry::is_supported( $gateway_id, $active )
            || ! WP_LOC_MC_Gateway_Registry::wants_conversion( $gateway_id ) ) {
            return;
        }

        $rate = WP_LOC_MC_Settings::get_rate( $active );

        if ( $rate <= 0 ) {
            return;
        }

        $factor = 1 / $rate;

        foreach ( $order->get_items( [ 'line_item', 'shipping', 'fee' ] ) as $item ) {
            if ( is_callable( [ $item, 'get_subtotal' ] ) ) {
                $item->set_subtotal( (string) ( (float) $item->get_subtotal() * $factor ) );
            }

            $item->set_total( (string) ( (float) $item->get_total() * $factor ) );

            $taxes = $item->get_taxes();

            foreach ( $taxes as $key => $values ) {
                $taxes[ $key ] = array_map( fn( $v ) => (float) $v * $factor, (array) $values );
            }

            $item->set_taxes( $taxes );
        }

        $order->set_shipping_total( (string) ( (float) $order->get_shipping_total() * $factor ) );
        $order->set_discount_total( (string) ( (float) $order->get_discount_total() * $factor ) );
        $order->set_cart_tax( (string) ( (float) $order->get_cart_tax() * $factor ) );
        $order->set_shipping_tax( (string) ( (float) $order->get_shipping_tax() * $factor ) );
        $order->set_total( (string) WP_LOC_MC_Converter::round( (float) $order->get_total() * $factor, $base ) );

        $order->set_currency( $base );
        $order->update_meta_data( '_wcml_original_currency', $active );
        $order->update_meta_data( '_wcml_original_exchange_rate', (string) $rate );
    }
}

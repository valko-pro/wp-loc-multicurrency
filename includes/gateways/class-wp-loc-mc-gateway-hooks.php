<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Hides gateways that do not support the active currency at checkout —
 * unless the gateway opts into pre-charge conversion.
 */
class WP_LOC_MC_Gateway_Hooks {

    public function __construct() {
        add_filter( 'woocommerce_available_payment_gateways', [ $this, 'filter_gateways' ], 99 );
        add_filter( 'woocommerce_no_available_payment_methods_message', [ $this, 'no_methods_message' ] );
    }

    public function filter_gateways( array $gateways ): array {
        if ( is_admin() && ! wp_doing_ajax() ) {
            return $gateways;
        }

        $active = WP_LOC_MC_Resolver::get_active_currency();

        foreach ( $gateways as $id => $gateway ) {
            if ( WP_LOC_MC_Gateway_Registry::is_supported( $id, $active ) ) {
                continue;
            }

            if ( WP_LOC_MC_Gateway_Registry::wants_conversion( $id ) ) {
                $this->append_conversion_notice( $gateway, $active );
                continue;
            }

            unset( $gateways[ $id ] );
        }

        return $gateways;
    }

    public function no_methods_message( $message ) {
        $active = WP_LOC_MC_Resolver::get_active_currency();

        if ( $active === WP_LOC_MC_Settings::base_currency() ) {
            return $message;
        }

        return sprintf(
            /* translators: %s: currency code */
            __( 'No payment methods are available for %s. Try switching to another currency.', 'wp-loc-mc' ),
            $active
        );
    }

    private function append_conversion_notice( $gateway, string $active ): void {
        $base = WP_LOC_MC_Settings::base_currency();
        $rate = WP_LOC_MC_Settings::get_rate( $active );

        $notice = sprintf(
            /* translators: 1: base currency, 2: rate, 3: active currency */
            __( 'Payment will be charged in %1$s (1 %3$s = %2$s %1$s).', 'wp-loc-mc' ),
            $base,
            $rate > 0 ? wc_format_decimal( 1 / $rate, 4 ) : '?',
            $active
        );

        $gateway->description = trim( ( $gateway->description ? $gateway->description . ' ' : '' ) . $notice );
    }
}

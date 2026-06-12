<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Built-in currency-support registrations for WC core and popular gateways.
 * Disable individual entries via the wp_loc_mc_skip_builtin_gateways filter:
 *   add_filter( 'wp_loc_mc_skip_builtin_gateways', fn() => [ 'stripe' ] );
 */
class WP_LOC_MC_Gateway_Builtins {

    const PAYPAL_CURRENCIES = [
        'AUD', 'BRL', 'CAD', 'CHF', 'CZK', 'DKK', 'EUR', 'GBP', 'HKD', 'HUF',
        'ILS', 'JPY', 'MXN', 'MYR', 'NOK', 'NZD', 'PHP', 'PLN', 'SEK', 'SGD',
        'THB', 'TWD', 'USD',
    ];

    public function __construct() {
        add_action( 'init', [ $this, 'register_builtins' ], 15 );
    }

    public function register_builtins(): void {
        $skip = (array) apply_filters( 'wp_loc_mc_skip_builtin_gateways', [] );

        $builtins = [
            // Manual payment methods accept anything.
            'bacs'   => fn() => WP_LOC_MC_Gateway_Registry::register( 'bacs', [], [ 'universal' => true ] ),
            'cheque' => fn() => WP_LOC_MC_Gateway_Registry::register( 'cheque', [], [ 'universal' => true ] ),
            'cod'    => fn() => WP_LOC_MC_Gateway_Registry::register( 'cod', [], [ 'universal' => true ] ),

            'paypal-legacy' => function () {
                WP_LOC_MC_Gateway_Registry::register( 'paypal', self::PAYPAL_CURRENCIES, [ 'default_convert' => true ] );
            },

            'stripe' => function () {
                if ( class_exists( 'WC_Stripe' ) ) {
                    // Stripe supports 135+ currencies — treat as universal by default.
                    WP_LOC_MC_Gateway_Registry::register( 'stripe', [], [ 'universal' => true ] );
                }
            },

            'paypal-payments' => function () {
                if ( class_exists( 'WooCommerce\PayPalCommerce\PPCP' ) || class_exists( 'WC_PayPal_Payments' ) ) {
                    WP_LOC_MC_Gateway_Registry::register( 'ppcp-gateway', self::PAYPAL_CURRENCIES, [ 'default_convert' => true ] );
                }
            },
        ];

        foreach ( $builtins as $key => $register ) {
            if ( ! in_array( $key, $skip, true ) ) {
                $register();
            }
        }
    }
}

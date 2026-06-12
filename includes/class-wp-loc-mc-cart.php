<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Cart currency tracking. Item prices recalculate automatically through the
 * price filters; this module keeps the session currency in sync and tells
 * the customer when totals were re-rated after a currency change.
 */
class WP_LOC_MC_Cart {

    const SESSION_KEY = 'wp_loc_mc_cart_currency';

    public function __construct() {
        add_action( 'woocommerce_add_to_cart', [ $this, 'lock_currency' ] );
        add_action( 'woocommerce_before_calculate_totals', [ $this, 'sync_currency' ], 5 );
    }

    public function lock_currency(): void {
        if ( WC()->session ) {
            WC()->session->set( self::SESSION_KEY, WP_LOC_MC_Resolver::get_active_currency() );
        }
    }

    public function sync_currency( $cart ): void {
        if ( ! WC()->session || ! $cart instanceof WC_Cart || $cart->is_empty() ) {
            return;
        }

        $locked = (string) WC()->session->get( self::SESSION_KEY, '' );
        $active = WP_LOC_MC_Resolver::get_active_currency();

        if ( $locked === '' || $locked === $active ) {
            WC()->session->set( self::SESSION_KEY, $active );
            return;
        }

        // Currency changed mid-session: prices re-rate automatically, just
        // record the new currency and notify once on the storefront.
        WC()->session->set( self::SESSION_KEY, $active );

        if ( ! is_admin() && function_exists( 'wc_add_notice' ) ) {
            $message = __( 'The currency changed — cart totals were recalculated.', 'wp-loc-mc' );

            if ( ! wc_has_notice( $message, 'notice' ) ) {
                wc_add_notice( $message, 'notice' );
            }
        }
    }
}

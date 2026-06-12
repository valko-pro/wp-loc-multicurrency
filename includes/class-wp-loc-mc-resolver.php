<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Resolves the active display currency.
 *
 * mode=language: 1:1 map from the wp-loc language.
 * mode=switcher: customer's cookie choice, independent of language.
 */
class WP_LOC_MC_Resolver {

    const COOKIE = 'wp_loc_mc_currency';

    private static $active = null;

    const QUERY_VAR = 'wp_loc_mc_set_currency';

    public function __construct() {
        add_action( 'wp_loc_mc_switch_currency', [ $this, 'switch_currency' ] );
        add_action( 'init', [ $this, 'handle_switch_request' ] );
    }

    /**
     * No-JS/anchor entry point: ?wp_loc_mc_set_currency=USD → cookie + redirect.
     */
    public function handle_switch_request(): void {
        if ( is_admin() || empty( $_GET[ self::QUERY_VAR ] ) ) {
            return;
        }

        do_action( 'wp_loc_mc_switch_currency', (string) $_GET[ self::QUERY_VAR ] );

        wp_safe_redirect( remove_query_arg( self::QUERY_VAR ) );
        exit;
    }

    public static function get_active_currency(): string {
        if ( self::$active === null ) {
            self::$active = (string) apply_filters( 'wp_loc_mc_active_currency', self::resolve() );
        }

        return self::$active;
    }

    public static function is_base_active(): bool {
        return self::get_active_currency() === WP_LOC_MC_Settings::base_currency();
    }

    public static function reset(): void {
        self::$active = null;
    }

    private static function resolve(): string {
        if ( WP_LOC_MC_Settings::get_mode() === WP_LOC_MC_Settings::MODE_LANGUAGE ) {
            return WP_LOC_MC_Settings::get_language_currency( WP_LOC_Routing::get_current_lang() );
        }

        $cookie = isset( $_COOKIE[ self::COOKIE ] ) ? strtoupper( sanitize_key( $_COOKIE[ self::COOKIE ] ) ) : '';

        if ( $cookie !== '' && WP_LOC_MC_Settings::is_valid_currency( $cookie ) ) {
            return $cookie;
        }

        return WP_LOC_MC_Settings::get_switcher_default();
    }

    /**
     * Switcher-mode currency change (no-op in language mode).
     */
    public function switch_currency( string $code ): void {
        $code = strtoupper( sanitize_key( $code ) );

        if ( WP_LOC_MC_Settings::get_mode() !== WP_LOC_MC_Settings::MODE_SWITCHER || ! WP_LOC_MC_Settings::is_valid_currency( $code ) ) {
            return;
        }

        if ( ! headers_sent() ) {
            setcookie( self::COOKIE, $code, time() + MONTH_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
        }

        $_COOKIE[ self::COOKIE ] = $code;
        self::reset();
    }
}

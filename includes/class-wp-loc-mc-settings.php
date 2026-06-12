<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Programmatic access to the multi-currency configuration.
 *
 * Single option `wp_loc_mc_config`:
 * [
 *   'enabled'    => bool,
 *   'mode'       => 'language' | 'switcher',
 *   'currencies' => [ 'USD' => [ 'rate' => 0.027, 'rounding' => 0.01,
 *                                'symbol_position' => '', 'decimals' => null ], ... ],
 *   'language_currency_map' => [ 'ua' => 'UAH', 'ru' => 'USD' ],
 *   'default_currency'      => '',   // switcher-mode default; '' = base currency
 * ]
 *
 * Rates are expressed as: 1 unit of base currency = <rate> units of target.
 * The base currency is WooCommerce's own (option `woocommerce_currency`).
 */
class WP_LOC_MC_Settings {

    const OPTION = 'wp_loc_mc_config';

    const MODE_LANGUAGE = 'language';
    const MODE_SWITCHER = 'switcher';

    private static $config = null;

    public static function get_config(): array {
        if ( self::$config === null ) {
            $config = get_option( self::OPTION, [] );
            self::$config = is_array( $config ) ? $config : [];
        }

        return self::$config;
    }

    public static function flush(): void {
        self::$config = null;
    }

    public static function update( array $config ): void {
        update_option( self::OPTION, $config );
        self::flush();
    }

    public static function is_enabled(): bool {
        return ! empty( self::get_config()['enabled'] );
    }

    public static function get_mode(): string {
        $mode = self::get_config()['mode'] ?? self::MODE_LANGUAGE;

        return $mode === self::MODE_SWITCHER ? self::MODE_SWITCHER : self::MODE_LANGUAGE;
    }

    public static function base_currency(): string {
        return (string) get_option( 'woocommerce_currency', 'USD' );
    }

    /** @return array<string,array> currency code => settings (base currency included implicitly) */
    public static function get_currencies(): array {
        $currencies = self::get_config()['currencies'] ?? [];

        return is_array( $currencies ) ? $currencies : [];
    }

    /** All codes the shop can display: base + configured. */
    public static function get_currency_codes(): array {
        return array_values( array_unique( array_merge(
            [ self::base_currency() ],
            array_keys( self::get_currencies() )
        ) ) );
    }

    public static function is_valid_currency( string $code ): bool {
        return in_array( $code, self::get_currency_codes(), true );
    }

    public static function get_rate( string $code ): float {
        if ( $code === self::base_currency() ) {
            return 1.0;
        }

        return (float) ( self::get_currencies()[ $code ]['rate'] ?? 0 );
    }

    public static function get_currency_setting( string $code, string $key, $default = null ) {
        return self::get_currencies()[ $code ][ $key ] ?? $default;
    }

    public static function get_language_currency( string $lang ): string {
        $map = self::get_config()['language_currency_map'] ?? [];
        $code = (string) ( $map[ $lang ] ?? '' );

        return $code !== '' && self::is_valid_currency( $code ) ? $code : self::base_currency();
    }

    public static function get_switcher_default(): string {
        $code = (string) ( self::get_config()['default_currency'] ?? '' );

        return $code !== '' && self::is_valid_currency( $code ) ? $code : self::base_currency();
    }
}

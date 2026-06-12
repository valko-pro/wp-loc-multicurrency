<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Hooks the WC price pipeline: product/variation CRUD price getters,
 * the variable-product price cache hash, currency code/symbol and
 * wc_price formatting arguments.
 *
 * WC 10.x has no `wc_get_price_to_display` filter — display values come from
 * the CRUD getters, so converting there covers catalog, cart, totals and
 * structured data alike. The variation prices hash MUST include the active
 * currency, otherwise variable products serve cached prices from another
 * currency's transient.
 */
class WP_LOC_MC_Price_Display {

    private static $suspended = false;

    public function __construct() {
        foreach ( [ 'price', 'regular_price', 'sale_price' ] as $price_type ) {
            add_filter( "woocommerce_product_get_{$price_type}", $this->price_filter( $price_type ), 99, 2 );
            add_filter( "woocommerce_product_variation_get_{$price_type}", $this->price_filter( $price_type ), 99, 2 );
            add_filter( "woocommerce_variation_prices_{$price_type}", $this->variation_prices_filter( $price_type ), 99, 2 );
        }

        add_filter( 'woocommerce_get_variation_prices_hash', [ $this, 'add_currency_to_hash' ], 99 );
        add_filter( 'woocommerce_currency', [ $this, 'filter_currency' ], 99 );
        add_filter( 'woocommerce_currency_symbol', [ $this, 'filter_currency_symbol' ], 99, 2 );
        add_filter( 'wc_price_args', [ $this, 'filter_price_args' ], 99 );
    }

    /**
     * Raw base-currency access for code that must not see converted values
     * (order normalization, analytics, rate updates).
     */
    public static function suspend(): void {
        self::$suspended = true;
    }

    public static function resume(): void {
        self::$suspended = false;
    }

    private static function active(): ?string {
        if ( self::$suspended || ( is_admin() && ! wp_doing_ajax() ) ) {
            return null;
        }

        if ( WP_LOC_MC_Resolver::is_base_active() ) {
            return null;
        }

        return WP_LOC_MC_Resolver::get_active_currency();
    }

    private function price_filter( string $price_type ): callable {
        return function ( $price, $product ) use ( $price_type ) {
            $target = self::active();

            if ( $target === null || ! $product instanceof WC_Product ) {
                return $price;
            }

            return WP_LOC_MC_Converter::product_price( $price, $product, $price_type, $target );
        };
    }

    private function variation_prices_filter( string $price_type ): callable {
        return function ( $price, $variation ) use ( $price_type ) {
            $target = self::active();

            if ( $target === null || ! $variation instanceof WC_Product ) {
                return $price;
            }

            return WP_LOC_MC_Converter::product_price( $price, $variation, $price_type, $target );
        };
    }

    public function add_currency_to_hash( $hash ) {
        if ( is_array( $hash ) ) {
            $hash[] = 'wp_loc_mc_' . WP_LOC_MC_Resolver::get_active_currency();
        }

        return $hash;
    }

    public function filter_currency( $currency ) {
        return self::active() ?? $currency;
    }

    public function filter_currency_symbol( $symbol, $currency ) {
        $custom = (string) WP_LOC_MC_Settings::get_currency_setting( (string) $currency, 'symbol', '' );

        return $custom !== '' ? $custom : $symbol;
    }

    public function filter_price_args( $args ) {
        $target = self::active();

        if ( $target === null || ! is_array( $args ) ) {
            return $args;
        }

        $decimals = WP_LOC_MC_Settings::get_currency_setting( $target, 'decimals' );

        if ( $decimals !== null && $decimals !== '' ) {
            $args['decimals'] = (int) $decimals;
        }

        $position = (string) WP_LOC_MC_Settings::get_currency_setting( $target, 'symbol_position', '' );

        if ( $position !== '' && isset( $args['price_format'] ) ) {
            $args['price_format'] = $this->price_format( $position );
        }

        return $args;
    }

    private function price_format( string $position ): string {
        switch ( $position ) {
            case 'left':
                return '%1$s%2$s';
            case 'right':
                return '%2$s%1$s';
            case 'left_space':
                return '%1$s&nbsp;%2$s';
            case 'right_space':
                return '%2$s&nbsp;%1$s';
        }

        return '%1$s%2$s';
    }
}

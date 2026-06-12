<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Registry of currency support per payment gateway.
 *
 * Resolution order: per-gateway admin override (gateway settings) →
 * wp_loc_mc_gateway_supported_currencies filter → registered defaults →
 * unknown gateways are treated as universal (the admin can restrict them
 * in the gateway settings).
 *
 * Third-party gateways (LiqPay, WayForPay, …) register via:
 *   WP_LOC_MC_Gateway_Registry::register( 'liqpay', [ 'UAH' ], [ 'default_convert' => true ] );
 */
class WP_LOC_MC_Gateway_Registry {

    /** @var array<string,array{currencies:string[],universal:bool,default_convert:bool}> */
    private static $gateways = [];

    public static function register( string $gateway_id, array $supported_currencies, array $opts = [] ): void {
        self::$gateways[ $gateway_id ] = [
            'currencies'      => array_map( 'strtoupper', $supported_currencies ),
            'universal'       => ! empty( $opts['universal'] ) || empty( $supported_currencies ),
            'default_convert' => ! empty( $opts['default_convert'] ),
        ];
    }

    /** @return array<string,array> */
    public static function get_all_gateways(): array {
        return self::$gateways;
    }

    public static function is_supported( string $gateway_id, string $currency ): bool {
        $currencies = self::get_supported_currencies( $gateway_id );

        return $currencies === [] || in_array( strtoupper( $currency ), $currencies, true );
    }

    /** Empty array = universal. */
    public static function get_supported_currencies( string $gateway_id ): array {
        $override = self::admin_override( $gateway_id );

        if ( $override !== null ) {
            $currencies = $override;
        } else {
            $entry = self::$gateways[ $gateway_id ] ?? null;
            $currencies = ( $entry === null || $entry['universal'] ) ? [] : $entry['currencies'];
        }

        return (array) apply_filters( 'wp_loc_mc_gateway_supported_currencies', $currencies, $gateway_id );
    }

    public static function wants_conversion( string $gateway_id ): bool {
        $settings = self::gateway_settings( $gateway_id );

        if ( isset( $settings['wp_loc_mc_convert'] ) ) {
            return $settings['wp_loc_mc_convert'] === 'yes';
        }

        return ! empty( self::$gateways[ $gateway_id ]['default_convert'] );
    }

    /** @return string[]|null null = no admin override */
    private static function admin_override( string $gateway_id ): ?array {
        $settings = self::gateway_settings( $gateway_id );
        $value = $settings['wp_loc_mc_supported_currencies'] ?? null;

        if ( ! is_array( $value ) || $value === [] ) {
            return null;
        }

        return array_map( 'strtoupper', $value );
    }

    private static function gateway_settings( string $gateway_id ): array {
        $settings = get_option( "woocommerce_{$gateway_id}_settings", [] );

        return is_array( $settings ) ? $settings : [];
    }
}

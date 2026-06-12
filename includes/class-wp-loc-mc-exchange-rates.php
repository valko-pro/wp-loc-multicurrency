<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Exchange rate access and updates. Manual rates live in the config;
 * rate services (Tier 4b) register here and are pulled by the cron.
 */
class WP_LOC_MC_Exchange_Rates {

    /** @var array<string,WP_LOC_MC_Exchange_Rate_Service> */
    private static $services = [];

    public function __construct() {
        // Lets external plugins register their services once the engine is up.
        do_action( 'wp_loc_mc_register_rate_services', $this );
    }

    public static function register_service( string $key, WP_LOC_MC_Exchange_Rate_Service $service ): void {
        self::$services[ $key ] = $service;
    }

    /** @return array<string,WP_LOC_MC_Exchange_Rate_Service> */
    public static function get_services(): array {
        return self::$services;
    }

    public static function get( string $code ): float {
        return WP_LOC_MC_Settings::get_rate( $code );
    }

    public static function set( string $code, float $rate ): void {
        $config = WP_LOC_MC_Settings::get_config();

        if ( ! isset( $config['currencies'][ $code ] ) ) {
            $config['currencies'][ $code ] = [];
        }

        $config['currencies'][ $code ]['rate'] = $rate;
        $config['rates_updated_at'] = time();

        WP_LOC_MC_Settings::update( $config );
    }

    /**
     * Pull fresh rates from a registered service and store them.
     *
     * @return array<string,float>|WP_Error
     */
    public static function refresh_from_service( string $key ) {
        $service = self::$services[ $key ] ?? null;

        if ( ! $service ) {
            return new WP_Error( 'wp_loc_mc_unknown_service', "Unknown exchange rate service: {$key}" );
        }

        $base = WP_LOC_MC_Settings::base_currency();
        $codes = array_keys( WP_LOC_MC_Settings::get_currencies() );

        $rates = $service->fetch( $codes, $base );

        foreach ( $rates as $code => $rate ) {
            if ( in_array( $code, $codes, true ) && $rate > 0 ) {
                self::set( $code, (float) $rate );
            }
        }

        return $rates;
    }
}

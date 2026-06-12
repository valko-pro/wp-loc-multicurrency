<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * openexchangerates.org. The free plan only serves USD-based rates,
 * so cross-rates are derived for any shop base currency.
 */
class WP_LOC_MC_Service_Open_Exchange_Rates implements WP_LOC_MC_Exchange_Rate_Service {

    public function fetch( array $codes, string $base ): array {
        $key = (string) ( WP_LOC_MC_Settings::get_config()['rate_service_key'] ?? '' );

        if ( $key === '' ) {
            return [];
        }

        $url = add_query_arg( [
            'app_id'  => $key,
            'symbols' => implode( ',', array_unique( array_merge( $codes, [ $base ] ) ) ),
        ], 'https://openexchangerates.org/api/latest.json' );

        $response = wp_remote_get( $url, [ 'timeout' => 15 ] );

        if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
            return [];
        }

        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( empty( $data['rates'] ) || ! is_array( $data['rates'] ) ) {
            return [];
        }

        $anchor_rates = array_map( 'floatval', $data['rates'] );
        $anchor_rates[ (string) ( $data['base'] ?? 'USD' ) ] = 1.0;

        return wp_loc_mc_cross_rates( $anchor_rates, $codes, $base );
    }
}

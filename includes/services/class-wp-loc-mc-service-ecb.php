<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * European Central Bank daily reference rates — free, no API key.
 * Feed rates are relative to EUR; cross-rates are derived for any base.
 */
class WP_LOC_MC_Service_ECB implements WP_LOC_MC_Exchange_Rate_Service {

    const FEED = 'https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml';

    public function fetch( array $codes, string $base ): array {
        $response = wp_remote_get( self::FEED, [ 'timeout' => 15 ] );

        if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) {
            return [];
        }

        $xml = simplexml_load_string( wp_remote_retrieve_body( $response ) );

        if ( ! $xml ) {
            return [];
        }

        $eur_rates = [ 'EUR' => 1.0 ];

        foreach ( $xml->Cube->Cube->Cube as $cube ) {
            $eur_rates[ (string) $cube['currency'] ] = (float) $cube['rate'];
        }

        return wp_loc_mc_cross_rates( $eur_rates, $codes, $base );
    }
}

/**
 * Derive target-per-base rates from a provider's table that is relative to a
 * single anchor currency (EUR for ECB, USD for OpenExchangeRates free plan).
 *
 * @param array<string,float> $anchor_rates code => rate relative to the anchor
 * @return array<string,float> code => rate (1 base = <rate> target)
 */
function wp_loc_mc_cross_rates( array $anchor_rates, array $codes, string $base ): array {
    $base_rate = $anchor_rates[ $base ] ?? 0;

    if ( $base_rate <= 0 ) {
        return [];
    }

    $rates = [];

    foreach ( $codes as $code ) {
        if ( isset( $anchor_rates[ $code ] ) && $anchor_rates[ $code ] > 0 ) {
            $rates[ $code ] = $anchor_rates[ $code ] / $base_rate;
        }
    }

    return $rates;
}

<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Exchange rate provider contract. Implementations fetch how many units of
 * each target currency one unit of the base currency buys.
 */
interface WP_LOC_MC_Exchange_Rate_Service {

    /**
     * @param string[] $codes target currency codes
     * @param string   $base  base currency code
     * @return array<string,float> code => rate (1 base = <rate> target)
     */
    public function fetch( array $codes, string $base ): array;
}

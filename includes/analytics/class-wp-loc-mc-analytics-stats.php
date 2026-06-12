<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Normalizes the money fields WRITTEN into the wc_order_stats lookup table
 * (woocommerce_analytics_update_order_stats_data filter, WC 4.0+) — WC
 * Analytics (Overview/Revenue, REST, charts) then reports base-currency
 * numbers with no DDL and no query rewriting. Refund rows are converted with
 * the parent order's stored rate.
 *
 * Legacy WC → Reports: the report args are rewired to aggregate the
 * _order_total_normalized meta instead of _order_total.
 *
 * Known limitation: the product lookup table (wc_order_product_lookup) has no
 * write filter — per-product revenue mixes currencies until WC adds one.
 */
class WP_LOC_MC_Analytics_Stats {

    const MONEY_FIELDS = [ 'total_sales', 'tax_total', 'shipping_total', 'net_total' ];

    public function __construct() {
        add_filter( 'woocommerce_analytics_update_order_stats_data', [ $this, 'normalize_stats_data' ], 10, 2 );
        add_filter( 'woocommerce_reports_get_order_report_data_args', [ $this, 'normalize_legacy_report_args' ] );
    }

    public function normalize_stats_data( $data, $order ) {
        if ( ! is_array( $data ) ) {
            return $data;
        }

        $rate_source = $order;

        if ( $order->get_type() === 'shop_order_refund' ) {
            $parent = wc_get_order( $order->get_parent_id() );

            if ( $parent ) {
                $rate_source = $parent;
            }
        }

        $rate = WP_LOC_MC_Analytics_Normalizer::normalization_rate( $rate_source );

        if ( $rate == 1.0 ) {
            return $data;
        }

        foreach ( self::MONEY_FIELDS as $field ) {
            if ( isset( $data[ $field ] ) ) {
                $data[ $field ] = WP_LOC_MC_Analytics_Normalizer::normalize_amount( (float) $data[ $field ], $rate );
            }
        }

        return $data;
    }

    public function normalize_legacy_report_args( $args ) {
        if ( ! is_array( $args ) || empty( $args['data']['_order_total'] ) ) {
            return $args;
        }

        $args['data']['_order_total_normalized'] = $args['data']['_order_total'];
        unset( $args['data']['_order_total'] );

        return $args;
    }
}

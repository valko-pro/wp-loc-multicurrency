<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * WP Dashboard widget: 30-day per-currency breakdown + normalized grand total.
 */
class WP_LOC_MC_Analytics_Dashboard {

    const CACHE_KEY = 'wp_loc_mc_dashboard_overview';

    public function __construct() {
        add_action( 'wp_dashboard_setup', [ $this, 'register_widget' ] );
    }

    public function register_widget(): void {
        if ( current_user_can( 'manage_woocommerce' ) ) {
            wp_add_dashboard_widget( 'wp_loc_mc_overview', __( 'Multi-currency overview (30 days)', 'wp-loc-mc' ), [ $this, 'render' ] );
        }
    }

    public function render(): void {
        $rows = get_transient( self::CACHE_KEY );

        if ( ! is_array( $rows ) ) {
            $rows = $this->collect();
            set_transient( self::CACHE_KEY, $rows, HOUR_IN_SECONDS );
        }

        if ( ! $rows ) {
            echo '<p>' . esc_html__( 'No orders in the last 30 days.', 'wp-loc-mc' ) . '</p>';
            return;
        }

        $base = WP_LOC_MC_Settings::base_currency();
        $grand = 0.0;

        echo '<table class="widefat striped"><thead><tr>'
            . '<th>' . esc_html__( 'Currency', 'wp-loc-mc' ) . '</th>'
            . '<th>' . esc_html__( 'Orders', 'wp-loc-mc' ) . '</th>'
            . '<th>' . esc_html__( 'Total', 'wp-loc-mc' ) . '</th>'
            . '<th>' . sprintf( esc_html__( 'Normalized (%s)', 'wp-loc-mc' ), esc_html( $base ) ) . '</th>'
            . '</tr></thead><tbody>';

        foreach ( $rows as $currency => $row ) {
            $grand += $row['normalized'];

            echo '<tr><td>' . esc_html( $currency ) . '</td>'
                . '<td>' . (int) $row['count'] . '</td>'
                . '<td>' . wp_kses_post( wc_price( $row['total'], [ 'currency' => $currency ] ) ) . '</td>'
                . '<td>' . wp_kses_post( wc_price( $row['normalized'], [ 'currency' => $base ] ) ) . '</td></tr>';
        }

        echo '</tbody><tfoot><tr><th colspan="3">' . esc_html__( 'Grand total', 'wp-loc-mc' ) . '</th>'
            . '<th>' . wp_kses_post( wc_price( $grand, [ 'currency' => $base ] ) ) . '</th></tr></tfoot></table>';

        $updated_at = (int) ( WP_LOC_MC_Settings::get_config()['rates_updated_at'] ?? 0 );

        if ( $updated_at ) {
            echo '<p class="description">' . sprintf( esc_html__( 'Last exchange rate update: %s', 'wp-loc-mc' ), esc_html( wp_date( 'Y-m-d H:i', $updated_at ) ) ) . '</p>';
        }
    }

    /** @return array<string,array{count:int,total:float,normalized:float}> */
    private function collect(): array {
        $orders = wc_get_orders( [
            'limit'        => -1,
            'status'       => [ 'wc-processing', 'wc-completed', 'wc-on-hold' ],
            'date_created' => '>' . ( time() - 30 * DAY_IN_SECONDS ),
        ] );

        $rows = [];

        foreach ( $orders as $order ) {
            $currency = $order->get_currency();

            if ( ! isset( $rows[ $currency ] ) ) {
                $rows[ $currency ] = [ 'count' => 0, 'total' => 0.0, 'normalized' => 0.0 ];
            }

            $total = (float) $order->get_total();
            $normalized = (float) $order->get_meta( '_order_total_normalized' );

            if ( $normalized == 0 && $total != 0 ) {
                $normalized = WP_LOC_MC_Analytics_Normalizer::normalize_amount( $total, WP_LOC_MC_Analytics_Normalizer::normalization_rate( $order ) );
            }

            $rows[ $currency ]['count']++;
            $rows[ $currency ]['total'] += $total;
            $rows[ $currency ]['normalized'] += $normalized;
        }

        ksort( $rows );

        return $rows;
    }
}

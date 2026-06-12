<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * One-time normalization of historical orders: admin notice → minutely cron
 * crunches batches of 100, writes the normalization meta and re-syncs the
 * wc_order_stats row. Rate fallback for pre-plugin orders is the CURRENT
 * exchange rate (documented limitation).
 */
class WP_LOC_MC_Analytics_Backfill {

    const HOOK = 'wp_loc_mc_backfill';
    const STATE_OPTION = 'wp_loc_mc_backfill_state';
    const DISMISS_OPTION = 'wp_loc_mc_backfill_dismissed';
    const BATCH_SIZE = 100;

    public function __construct() {
        add_action( self::HOOK, [ $this, 'process_batch' ] );
        add_action( 'admin_notices', [ $this, 'render_notice' ] );
        add_action( 'admin_post_wp_loc_mc_backfill_start', [ $this, 'handle_start' ] );
        add_action( 'admin_post_wp_loc_mc_backfill_dismiss', [ $this, 'handle_dismiss' ] );

        if ( ! wp_next_scheduled( self::HOOK ) && get_option( self::STATE_OPTION ) ) {
            wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::HOOK );
        }
    }

    public static function trigger_manual(): void {
        delete_option( self::DISMISS_OPTION );
        update_option( self::STATE_OPTION, [ 'processed' => 0, 'started_at' => time() ] );

        if ( ! wp_next_scheduled( self::HOOK ) ) {
            wp_schedule_single_event( time(), self::HOOK );
        }
    }

    public static function pending_count(): int {
        return count( self::pending_ids( 1000 ) );
    }

    /** @return int[] */
    private static function pending_ids( int $limit ): array {
        return wc_get_orders( [
            'limit'      => $limit,
            'return'     => 'ids',
            'type'       => 'shop_order',
            'meta_query' => [
                [ 'key' => '_order_total_normalized', 'compare' => 'NOT EXISTS' ],
            ],
        ] );
    }

    public function process_batch(): void {
        $ids = self::pending_ids( self::BATCH_SIZE );
        $state = (array) get_option( self::STATE_OPTION, [ 'processed' => 0 ] );

        foreach ( $ids as $order_id ) {
            $order = wc_get_order( $order_id );

            if ( ! $order ) {
                continue;
            }

            WP_LOC_MC::instance()->analytics_normalizer->normalize_order( $order );
            $order->save_meta_data();

            if ( class_exists( '\Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\DataStore' ) ) {
                \Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\DataStore::sync_order( $order_id );
            }

            $state['processed'] = (int) ( $state['processed'] ?? 0 ) + 1;
        }

        if ( count( $ids ) === self::BATCH_SIZE ) {
            update_option( self::STATE_OPTION, $state );
            wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::HOOK );
        } else {
            delete_option( self::STATE_OPTION );
        }
    }

    public function render_notice(): void {
        if ( ! current_user_can( 'manage_woocommerce' ) || get_option( self::DISMISS_OPTION ) ) {
            return;
        }

        $state = get_option( self::STATE_OPTION );

        if ( $state ) {
            echo '<div class="notice notice-info"><p>'
                . sprintf(
                    /* translators: %d: processed count */
                    esc_html__( 'Multi-currency backfill is running — %d orders normalized so far.', 'wp-loc-mc' ),
                    (int) ( $state['processed'] ?? 0 )
                ) . '</p></div>';
            return;
        }

        $pending = self::pending_count();

        if ( $pending < 1 ) {
            return;
        }

        $start = wp_nonce_url( admin_url( 'admin-post.php?action=wp_loc_mc_backfill_start' ), 'wp_loc_mc_backfill' );
        $dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=wp_loc_mc_backfill_dismiss' ), 'wp_loc_mc_backfill' );

        echo '<div class="notice notice-warning"><p>'
            . sprintf(
                /* translators: %s: order count (1000+ shows as 1000+) */
                esc_html__( '%s orders need multi-currency normalization for accurate analytics.', 'wp-loc-mc' ),
                esc_html( $pending >= 1000 ? '1000+' : (string) $pending )
            )
            . ' <a href="' . esc_url( $start ) . '" class="button button-small">' . esc_html__( 'Start backfill', 'wp-loc-mc' ) . '</a>'
            . ' <a href="' . esc_url( $dismiss ) . '">' . esc_html__( 'Dismiss', 'wp-loc-mc' ) . '</a>'
            . '</p></div>';
    }

    public function handle_start(): void {
        check_admin_referer( 'wp_loc_mc_backfill' );

        if ( current_user_can( 'manage_woocommerce' ) ) {
            self::trigger_manual();
        }

        wp_safe_redirect( wp_get_referer() ?: admin_url() );
        exit;
    }

    public function handle_dismiss(): void {
        check_admin_referer( 'wp_loc_mc_backfill' );

        if ( current_user_can( 'manage_woocommerce' ) ) {
            update_option( self::DISMISS_OPTION, 'yes' );
        }

        wp_safe_redirect( wp_get_referer() ?: admin_url() );
        exit;
    }
}

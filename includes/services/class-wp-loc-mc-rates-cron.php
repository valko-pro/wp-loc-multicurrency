<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Scheduled exchange rate refresh from the configured service.
 */
class WP_LOC_MC_Rates_Cron {

    const HOOK = 'wp_loc_mc_refresh_rates';

    public function __construct() {
        add_action( self::HOOK, [ $this, 'refresh' ] );
        add_action( 'init', [ self::class, 'reschedule' ], 30 );
    }

    public function refresh(): void {
        $service = (string) ( WP_LOC_MC_Settings::get_config()['rate_service'] ?? 'manual' );

        if ( $service !== 'manual' ) {
            WP_LOC_MC_Exchange_Rates::refresh_from_service( $service );
        }
    }

    /**
     * Keep the schedule in sync with the settings (idempotent).
     */
    public static function reschedule(): void {
        $config = WP_LOC_MC_Settings::get_config();
        $frequency = (string) ( $config['rate_refresh'] ?? 'off' );
        $service = (string) ( $config['rate_service'] ?? 'manual' );
        $wanted = ( $service !== 'manual' && in_array( $frequency, [ 'daily', 'hourly' ], true ) ) ? $frequency : '';

        $scheduled = wp_get_scheduled_event( self::HOOK );

        if ( ! $wanted ) {
            if ( $scheduled ) {
                wp_clear_scheduled_hook( self::HOOK );
            }
            return;
        }

        if ( $scheduled && $scheduled->schedule === $wanted ) {
            return;
        }

        wp_clear_scheduled_hook( self::HOOK );
        wp_schedule_event( time() + MINUTE_IN_SECONDS, $wanted, self::HOOK );
    }
}

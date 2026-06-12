<?php

/**
 * WP-LOC Multi-currency Uninstall
 *
 * Removes plugin options and scheduled events.
 * Order meta (_wcml_order_currency, _payment_*, _order_total_normalized*)
 * and per-product price overrides are kept on purpose — they are commerce
 * data referenced by historical orders.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) exit;

global $wpdb;

$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'wp\_loc\_mc\_%'" );

wp_clear_scheduled_hook( 'wp_loc_mc_refresh_rates' );
wp_clear_scheduled_hook( 'wp_loc_mc_backfill' );

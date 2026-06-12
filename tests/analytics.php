<?php
/**
 * E2E: normalized analytics (Tier 4d).
 * Запуск: wp eval-file tests/analytics.php (multi-currency enabled, rate USD=0.027)
 */

global $wpdb;

$checks = [];

// 1. Normalizer: order у USD
WP_LOC_Routing::switch_language( 'ru' );
WP_LOC_MC_Resolver::reset();

$order = wc_create_order();
$order->set_currency( 'USD' );
$order->set_total( 27.0 );
WP_LOC_MC::instance()->analytics_normalizer->normalize_order( $order );
$order->save();

$checks['normalized 27 USD -> 1000 UAH'] = abs( (float) $order->get_meta( '_order_total_normalized' ) - 1000 ) < 0.01;
$checks['normalized currency = UAH'] = $order->get_meta( '_order_total_normalized_currency' ) === 'UAH';
$checks['normalized rate = 0.027'] = abs( (float) $order->get_meta( '_order_total_normalized_rate' ) - 0.027 ) < 0.0001;

// 2. Base-currency order: rate 1
$order_base = wc_create_order();
$order_base->set_currency( 'UAH' );
$order_base->set_total( 500 );
WP_LOC_MC::instance()->analytics_normalizer->normalize_order( $order_base );
$order_base->save();
$checks['base order normalized = total'] = abs( (float) $order_base->get_meta( '_order_total_normalized' ) - 500 ) < 0.01;

// 3. Stats data normalization (фільтр)
$data = apply_filters( 'woocommerce_analytics_update_order_stats_data', [
    'total_sales'    => 27.0,
    'tax_total'      => 2.7,
    'shipping_total' => 1.35,
    'net_total'      => 22.95,
], $order );
$checks['stats total_sales -> 1000'] = abs( $data['total_sales'] - 1000 ) < 0.01;
$checks['stats net_total -> 850'] = abs( $data['net_total'] - 850 ) < 0.01;

// 4. Stats row у wc_order_stats (через sync)
if ( class_exists( '\Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\DataStore' ) ) {
    \Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\DataStore::sync_order( $order->get_id() );
    $row_total = $wpdb->get_var( $wpdb->prepare( "SELECT total_sales FROM {$wpdb->prefix}wc_order_stats WHERE order_id = %d", $order->get_id() ) );
    $checks['wc_order_stats row normalized'] = $row_total !== null && abs( (float) $row_total - 1000 ) < 0.01;
} else {
    $checks['wc_order_stats row normalized'] = false;
}

// 5. Legacy reports args swap
$args = apply_filters( 'woocommerce_reports_get_order_report_data_args', [
    'data' => [ '_order_total' => [ 'type' => 'meta', 'function' => 'SUM', 'name' => 'total_sales' ] ],
] );
$checks['legacy args use normalized meta'] = isset( $args['data']['_order_total_normalized'] ) && ! isset( $args['data']['_order_total'] );

// 6. Backfill: замовлення без meta → pending → batch → meta з'являється
$legacy_order = wc_create_order();
$legacy_order->set_currency( 'USD' );
$legacy_order->set_total( 54 );
$legacy_order->save();

// нові замовлення нормалізуються при save — імітуємо historical: зносимо meta SQL-ем
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->prefix}wc_orders_meta WHERE order_id = %d AND meta_key LIKE %s", $legacy_order->get_id(), '_order_total_normalized%' ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key LIKE %s", $legacy_order->get_id(), '_order_total_normalized%' ) );
wp_cache_flush();

$pending_before = WP_LOC_MC_Analytics_Backfill::pending_count();
$checks['pending містить legacy order'] = $pending_before >= 1;

WP_LOC_MC::instance()->analytics_backfill->process_batch();
wp_cache_flush();
$legacy_order = wc_get_order( $legacy_order->get_id() );
$checks['backfill нормалізував legacy order'] = abs( (float) $legacy_order->get_meta( '_order_total_normalized' ) - 2000 ) < 0.01;
$checks['pending після backfill = 0'] = WP_LOC_MC_Analytics_Backfill::pending_count() === 0;

// cleanup
$order->delete( true );
$order_base->delete( true );
$legacy_order->delete( true );
WP_LOC_Routing::switch_language( 'ua' );
WP_LOC_MC_Resolver::reset();

$fail = 0;

foreach ( $checks as $label => $ok ) {
    echo ( $ok ? 'PASS' : 'FAIL' ) . " — {$label}\n";
    if ( ! $ok ) $fail++;
}

echo $fail ? "\n{$fail} FAILED\n" : "\nALL PASS\n";

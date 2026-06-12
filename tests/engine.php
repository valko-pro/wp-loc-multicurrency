<?php
/**
 * E2E: multicurrency engine (Tier 4a).
 * Передумова: wp_loc_mc_config з enabled=true вже збережений (движок вантажиться на plugins_loaded).
 * Запуск:
 *   wp eval 'WP_LOC_MC_Settings::update(["enabled"=>true,"mode"=>"language","currencies"=>["USD"=>["rate"=>0.027,"rounding"=>0.01],"EUR"=>["rate"=>0.024,"rounding"=>0.05]],"language_currency_map"=>["ua"=>"UAH","ru"=>"USD"]]);'
 *   wp eval-file tests/engine.php
 */

$checks = [];

$checks['engine loaded'] = (bool) WP_LOC_MC::instance()->resolver;
$checks['rate USD'] = WP_LOC_MC_Settings::get_rate( 'USD' ) === 0.027;
$checks['rate base = 1'] = WP_LOC_MC_Settings::get_rate( 'UAH' ) === 1.0;
$checks['codes list'] = WP_LOC_MC_Settings::get_currency_codes() === [ 'UAH', 'USD', 'EUR' ];

// Resolver: mode=language
$checks['UA -> UAH'] = WP_LOC_MC_Resolver::get_active_currency() === 'UAH';
WP_LOC_Routing::switch_language( 'ru' );
WP_LOC_MC_Resolver::reset();
$checks['RU -> USD'] = WP_LOC_MC_Resolver::get_active_currency() === 'USD';

// Converter
$checks['convert 1000 UAH -> 27 USD'] = WP_LOC_MC_Converter::convert( 1000, 'USD' ) === 27.0;
$checks['rounding 0.05 EUR'] = WP_LOC_MC_Converter::convert( 1000, 'EUR' ) === 24.0 && WP_LOC_MC_Converter::convert( 1001, 'EUR' ) === 24.0;

// Price display: товар 36 (357 UAH) у RU-контексті
wp_cache_flush();
$product = wc_get_product( 36 );
$price_ru = (float) $product->get_price();
$checks['product price converted (357 -> 9.64)'] = abs( $price_ru - 9.64 ) < 0.001;
$checks['currency code is USD'] = get_woocommerce_currency() === 'USD';

// Per-product override
update_post_meta( 36, '_wcml_custom_prices_status', 'yes' );
update_post_meta( 36, '_price_USD', '29.99' );
wp_cache_flush();
$product = wc_get_product( 36 );
$checks['override price 29.99'] = (float) $product->get_price() === 29.99;

// Override через translation-пару: RU-товар 79 без власної meta
wp_cache_flush();
$product_ru = wc_get_product( 79 );
$checks['override via translation pair'] = (float) $product_ru->get_price() === 29.99;

delete_post_meta( 36, '_wcml_custom_prices_status' );
delete_post_meta( 36, '_price_USD' );

// suspend/resume — сирі базові ціни
WP_LOC_MC_Price_Display::suspend();
wp_cache_flush();
$checks['suspended -> base price'] = (float) wc_get_product( 36 )->get_price() === 357.0;
WP_LOC_MC_Price_Display::resume();

// Order lock
$order = wc_create_order();
WP_LOC_MC::instance()->order->lock_currency( $order );
$checks['order currency locked USD'] = $order->get_currency() === 'USD' && $order->get_meta( '_wcml_order_currency' ) === 'USD';
$order->delete( true );

// Назад в UA
WP_LOC_Routing::switch_language( 'ua' );
WP_LOC_MC_Resolver::reset();
wp_cache_flush();
$checks['back UA -> UAH price 357'] = (float) wc_get_product( 36 )->get_price() === 357.0;
$checks['currency back UAH'] = get_woocommerce_currency() === 'UAH';

// Exchange rates API
WP_LOC_MC_Exchange_Rates::set( 'USD', 0.028 );
$checks['rate update'] = WP_LOC_MC_Settings::get_rate( 'USD' ) === 0.028;
$checks['conversion uses new rate'] = WP_LOC_MC_Converter::convert( 1000, 'USD' ) === 28.0;
WP_LOC_MC_Exchange_Rates::set( 'USD', 0.027 );

// Variation prices hash містить валюту
$hash = apply_filters( 'woocommerce_get_variation_prices_hash', [ 'x' ] );
$checks['variation hash has currency'] = in_array( 'wp_loc_mc_UAH', $hash, true );

$fail = 0;

foreach ( $checks as $label => $ok ) {
    echo ( $ok ? 'PASS' : 'FAIL' ) . " — {$label}\n";
    if ( ! $ok ) $fail++;
}

echo $fail ? "\n{$fail} FAILED\n" : "\nALL PASS\n";

<?php
/**
 * E2E: gateway compatibility (Tier 4c).
 * Запуск: wp eval-file tests/gateways.php (multi-currency має бути enabled)
 */

$checks = [];

// 1. Registry: builtins
$all = WP_LOC_MC_Gateway_Registry::get_all_gateways();
$checks['builtins registered'] = isset( $all['bacs'], $all['cod'], $all['paypal'] );
$checks['cod universal -> UAH ok'] = WP_LOC_MC_Gateway_Registry::is_supported( 'cod', 'UAH' );
$checks['paypal supports USD'] = WP_LOC_MC_Gateway_Registry::is_supported( 'paypal', 'USD' );
$checks['paypal does not support UAH'] = ! WP_LOC_MC_Gateway_Registry::is_supported( 'paypal', 'UAH' );
$checks['paypal default_convert'] = WP_LOC_MC_Gateway_Registry::wants_conversion( 'paypal' );

// 2. Third-party реєстрація
WP_LOC_MC_Gateway_Registry::register( 'mock_liqpay', [ 'UAH' ], [ 'default_convert' => false ] );
$checks['3rd-party registered'] = WP_LOC_MC_Gateway_Registry::is_supported( 'mock_liqpay', 'UAH' )
    && ! WP_LOC_MC_Gateway_Registry::is_supported( 'mock_liqpay', 'USD' );

// 3. Unknown gateway = universal
$checks['unknown gateway universal'] = WP_LOC_MC_Gateway_Registry::is_supported( 'totally_unknown', 'EUR' );

// 4. Hide-логіка: RU-контекст (USD активна), mock-гейтвеї
WP_LOC_Routing::switch_language( 'ru' );
WP_LOC_MC_Resolver::reset();

$make_gw = function ( $id ) {
    $gw = new WC_Gateway_COD();
    $gw->id = $id;
    $gw->description = 'desc';
    return $gw;
};

$gateways = [ 'cod' => $make_gw( 'cod' ), 'mock_liqpay' => $make_gw( 'mock_liqpay' ), 'paypal' => $make_gw( 'paypal' ) ];
$filtered = WP_LOC_MC::instance()->gateway_hooks->filter_gateways( $gateways );

$checks['cod visible in USD'] = isset( $filtered['cod'] );
$checks['liqpay hidden in USD (UAH-only, no convert)'] = ! isset( $filtered['mock_liqpay'] );
$checks['paypal visible in USD (supports natively)'] = isset( $filtered['paypal'] );

// 5. Конвертація: гейтвей UAH-only з convert=yes у USD-контексті
WP_LOC_MC_Gateway_Registry::register( 'mock_uah_convert', [ 'UAH' ], [ 'default_convert' => true ] );
$gateways2 = [ 'mock_uah_convert' => $make_gw( 'mock_uah_convert' ) ];
$filtered2 = WP_LOC_MC::instance()->gateway_hooks->filter_gateways( $gateways2 );
$checks['convert-гейтвей лишився видимим'] = isset( $filtered2['mock_uah_convert'] );
$checks['conversion notice у description'] = strpos( $filtered2['mock_uah_convert']->description, 'UAH' ) !== false;

// 6. Order conversion: замовлення у USD через mock_uah_convert → конвертація у базу (UAH)
$order = wc_create_order();
$order->add_product( wc_get_product( 36 ), 2 ); // у RU-контексті ціна вже USD: 9.64
$order->set_payment_method( 'mock_uah_convert' );
$order->calculate_totals();
$usd_total = (float) $order->get_total();
$checks['order total у USD до конвертації'] = abs( $usd_total - 19.28 ) < 0.01;

WP_LOC_MC::instance()->gateway_conversion->maybe_convert_order( $order );
WP_LOC_MC::instance()->order->lock_currency( $order );
WP_LOC_MC::instance()->gateway_order_meta->persist_payment_meta( $order );
$order->save();

$checks['order currency = UAH (charged)'] = $order->get_currency() === 'UAH';
$checks['total переконвертовано (~714 UAH)'] = abs( (float) $order->get_total() - 714.07 ) < 1;
$checks['_wcml_original_currency = USD'] = $order->get_meta( '_wcml_original_currency' ) === 'USD';
$checks['_wcml_order_currency = USD (display)'] = $order->get_meta( '_wcml_order_currency' ) === 'USD';
$checks['_payment_currency = UAH'] = $order->get_meta( '_payment_currency' ) === 'UAH';
$checks['_payment_exchange_rate = 0.027'] = abs( (float) $order->get_meta( '_payment_exchange_rate' ) - 0.027 ) < 0.0001;

// 7. convert_amount для рефанду: 10 USD → ~370 UAH
$refund_amount = WP_LOC_MC_Gateway_Order_Meta::convert_amount( 10, $order->get_id() );
$checks['refund conversion 10 USD -> ~370 UAH'] = abs( $refund_amount - 370.37 ) < 0.5;

// 8. Замовлення БЕЗ конвертації (підтримуваний гейтвей): валюта = USD
$order2 = wc_create_order();
$order2->add_product( wc_get_product( 36 ), 1 );
$order2->set_payment_method( 'cod' );
$order2->calculate_totals();
WP_LOC_MC::instance()->gateway_conversion->maybe_convert_order( $order2 );
WP_LOC_MC::instance()->order->lock_currency( $order2 );
WP_LOC_MC::instance()->gateway_order_meta->persist_payment_meta( $order2 );
$checks['no-conversion order у USD'] = $order2->get_currency() === 'USD';
$checks['no-conversion _payment_currency = USD'] = $order2->get_meta( '_payment_currency' ) === 'USD';

// cleanup
$order->delete( true );
$order2->delete( true );
WP_LOC_Routing::switch_language( 'ua' );
WP_LOC_MC_Resolver::reset();

$fail = 0;

foreach ( $checks as $label => $ok ) {
    echo ( $ok ? 'PASS' : 'FAIL' ) . " — {$label}\n";
    if ( ! $ok ) $fail++;
}

echo $fail ? "\n{$fail} FAILED\n" : "\nALL PASS\n";

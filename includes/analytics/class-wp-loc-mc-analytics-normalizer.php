<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Writes the base-currency normalization meta on every order:
 *   _order_total_normalized          order total in the base currency
 *   _order_total_normalized_currency base currency code
 *   _order_total_normalized_rate     1 base = <rate> order-currency, fixed at
 *                                    creation time (historical reports must
 *                                    not drift with current rates)
 */
class WP_LOC_MC_Analytics_Normalizer {

    private static $saving = false;

    public function __construct() {
        add_action( 'woocommerce_checkout_create_order', [ $this, 'normalize_order' ], 30 );

        // Programmatic orders (REST/CLI) get their totals AFTER creation, so
        // woocommerce_new_order fires too early — recompute after every save
        // instead (idempotent, fixed rate once stored).
        add_action( 'woocommerce_after_order_object_save', [ $this, 'maybe_normalize_saved_order' ] );
    }

    public function maybe_normalize_saved_order( $order ): void {
        if ( self::$saving || ! $order instanceof WC_Order ) {
            return;
        }

        $rate = self::normalization_rate( $order );
        $expected = (string) self::normalize_amount( (float) $order->get_total(), $rate );

        if ( (string) $order->get_meta( '_order_total_normalized' ) === $expected ) {
            return;
        }

        $this->normalize_order( $order );

        self::$saving = true;
        $order->save_meta_data();
        self::$saving = false;
    }

    public function normalize_order( $order ): void {
        $rate = self::normalization_rate( $order );

        $order->update_meta_data( '_order_total_normalized', (string) self::normalize_amount( (float) $order->get_total(), $rate ) );
        $order->update_meta_data( '_order_total_normalized_currency', WP_LOC_MC_Settings::base_currency() );
        $order->update_meta_data( '_order_total_normalized_rate', (string) $rate );
    }

    /**
     * Rate for converting this order's currency to base. The stored rate wins
     * (historical); current settings are the fallback for orders that predate
     * normalization (documented backfill limitation).
     */
    public static function normalization_rate( $order ): float {
        $currency = $order->get_currency();

        if ( $currency === WP_LOC_MC_Settings::base_currency() ) {
            return 1.0;
        }

        $stored = (float) $order->get_meta( '_order_total_normalized_rate' );

        if ( $stored > 0 ) {
            return $stored;
        }

        $rate = WP_LOC_MC_Settings::get_rate( $currency );

        return $rate > 0 ? $rate : 1.0;
    }

    public static function normalize_amount( float $amount, float $rate ): float {
        return $rate > 0 ? round( $amount / $rate, 8 ) : $amount;
    }
}

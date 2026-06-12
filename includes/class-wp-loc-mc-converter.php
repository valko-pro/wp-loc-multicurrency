<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Converts base-currency amounts to a target currency, honouring per-product
 * price overrides (WPML-compatible meta: _wcml_custom_prices_status +
 * _price_<CODE> / _regular_price_<CODE> / _sale_price_<CODE>).
 */
class WP_LOC_MC_Converter {

    const OVERRIDE_STATUS_META = '_wcml_custom_prices_status';

    public static function convert( float $amount, string $target ): float {
        $base = WP_LOC_MC_Settings::base_currency();

        if ( $target === $base || $amount == 0 ) {
            return $amount;
        }

        $rate = WP_LOC_MC_Settings::get_rate( $target );

        if ( $rate <= 0 ) {
            return $amount;
        }

        return self::round( $amount * $rate, $target );
    }

    public static function round( float $amount, string $currency ): float {
        $rounding = (float) WP_LOC_MC_Settings::get_currency_setting( $currency, 'rounding', 0.01 );

        if ( $rounding <= 0 ) {
            return $amount;
        }

        return round( $amount / $rounding ) * $rounding;
    }

    /**
     * Product price in the target currency: per-product override when present,
     * conversion otherwise. $price_type is 'price', 'regular_price' or 'sale_price'.
     */
    public static function product_price( $price, WC_Product $product, string $price_type, string $target ) {
        if ( $price === '' || $price === null ) {
            return $price;
        }

        $override = self::override_price( $product->get_id(), $price_type, $target );

        if ( $override !== null ) {
            return $override;
        }

        return self::convert( (float) $price, $target );
    }

    /**
     * Per-product override lookup with translation-pair fallback: translated
     * products created by wp-loc-woocommerce may not carry the override meta —
     * the default-language original is the source of truth (via the wp-loc
     * wpml_object_id shim, present with or without the WC addon).
     */
    public static function override_price( int $product_id, string $price_type, string $target ): ?float {
        $meta_key = ( $price_type === 'price' ? '_price' : "_{$price_type}" ) . "_{$target}";
        $value = self::override_meta( $product_id, $meta_key );

        if ( $value === null ) {
            $post_type = get_post_type( $product_id ) ?: 'product';
            $default_lang = WP_LOC_Languages::get_default_language();
            $original_id = (int) apply_filters( 'wpml_object_id', $product_id, $post_type, true, $default_lang );

            if ( $original_id && $original_id !== $product_id ) {
                $value = self::override_meta( $original_id, $meta_key );
            }
        }

        return $value;
    }

    private static function override_meta( int $product_id, string $meta_key ): ?float {
        if ( get_post_meta( $product_id, self::OVERRIDE_STATUS_META, true ) !== 'yes' ) {
            return null;
        }

        $value = get_post_meta( $product_id, $meta_key, true );

        return $value === '' || $value === false ? null : (float) $value;
    }
}

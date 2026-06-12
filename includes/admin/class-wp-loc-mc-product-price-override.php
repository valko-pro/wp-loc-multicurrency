<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Per-product per-currency price fields in the product General tab.
 * Stores WPML-compatible meta read by WP_LOC_MC_Converter.
 */
class WP_LOC_MC_Product_Price_Override {

    public function __construct() {
        add_action( 'woocommerce_product_options_pricing', [ $this, 'render_fields' ] );
        add_action( 'woocommerce_process_product_meta', [ $this, 'save_fields' ] );
    }

    public function render_fields(): void {
        global $post;

        $currencies = array_keys( WP_LOC_MC_Settings::get_currencies() );

        if ( ! $currencies ) {
            return;
        }

        $status = get_post_meta( $post->ID, WP_LOC_MC_Converter::OVERRIDE_STATUS_META, true );

        echo '<div class="options_group wp-loc-mc-overrides">';

        woocommerce_wp_checkbox( [
            'id'          => 'wp_loc_mc_custom_prices',
            'value'       => $status === 'yes' ? 'yes' : 'no',
            'label'       => __( 'Custom prices per currency', 'wp-loc-mc' ),
            'description' => __( 'Set prices manually instead of converting by exchange rate.', 'wp-loc-mc' ),
        ] );

        $style = $status === 'yes' ? '' : 'style="display:none"';
        echo '<div class="wp-loc-mc-override-fields" ' . $style . '>';

        foreach ( $currencies as $code ) {
            woocommerce_wp_text_input( [
                'id'        => "wp_loc_mc_regular_price_{$code}",
                'value'     => get_post_meta( $post->ID, "_regular_price_{$code}", true ),
                'label'     => sprintf( __( 'Regular price (%s)', 'wp-loc-mc' ), $code ),
                'data_type' => 'price',
            ] );

            woocommerce_wp_text_input( [
                'id'        => "wp_loc_mc_sale_price_{$code}",
                'value'     => get_post_meta( $post->ID, "_sale_price_{$code}", true ),
                'label'     => sprintf( __( 'Sale price (%s)', 'wp-loc-mc' ), $code ),
                'data_type' => 'price',
            ] );
        }

        echo '</div></div>';
        echo '<script>jQuery("#wp_loc_mc_custom_prices").on("change",function(){jQuery(".wp-loc-mc-override-fields").toggle(this.checked);});</script>';
    }

    public function save_fields( int $product_id ): void {
        $enabled = isset( $_POST['wp_loc_mc_custom_prices'] ) ? 'yes' : 'no';
        update_post_meta( $product_id, WP_LOC_MC_Converter::OVERRIDE_STATUS_META, $enabled );

        foreach ( array_keys( WP_LOC_MC_Settings::get_currencies() ) as $code ) {
            $regular = wc_format_decimal( wp_unslash( $_POST[ "wp_loc_mc_regular_price_{$code}" ] ?? '' ) );
            $sale = wc_format_decimal( wp_unslash( $_POST[ "wp_loc_mc_sale_price_{$code}" ] ?? '' ) );

            $this->update_or_delete( $product_id, "_regular_price_{$code}", $regular );
            $this->update_or_delete( $product_id, "_sale_price_{$code}", $sale );

            // Effective price mirrors WC semantics: sale wins when set.
            $price = $sale !== '' ? $sale : $regular;
            $this->update_or_delete( $product_id, "_price_{$code}", $price );
        }
    }

    private function update_or_delete( int $product_id, string $meta_key, $value ): void {
        if ( $value === '' || $value === null ) {
            delete_post_meta( $product_id, $meta_key );
        } else {
            update_post_meta( $product_id, $meta_key, $value );
        }
    }
}

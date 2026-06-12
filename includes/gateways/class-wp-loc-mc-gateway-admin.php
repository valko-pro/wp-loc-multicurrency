<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Per-gateway currency settings in WC → Settings → Payments → [gateway]:
 * supported-currency override (multiselect) + convert-before-charge toggle.
 */
class WP_LOC_MC_Gateway_Admin {

    public function __construct() {
        add_action( 'init', [ $this, 'register_form_field_filters' ], 20 );
    }

    public function register_form_field_filters(): void {
        if ( ! function_exists( 'WC' ) || ! WC()->payment_gateways() ) {
            return;
        }

        foreach ( WC()->payment_gateways()->payment_gateways() as $gateway ) {
            add_filter( "woocommerce_settings_api_form_fields_{$gateway->id}", function ( $fields ) use ( $gateway ) {
                return $this->add_fields( $fields, $gateway->id );
            } );
        }
    }

    private function add_fields( array $fields, string $gateway_id ): array {
        $registered = WP_LOC_MC_Gateway_Registry::get_all_gateways()[ $gateway_id ] ?? null;
        $defaults = $registered && ! $registered['universal']
            ? implode( ', ', $registered['currencies'] )
            : __( 'any currency', 'wp-loc-mc' );

        $options = [];

        foreach ( WP_LOC_MC_Settings::get_currency_codes() as $code ) {
            $options[ $code ] = $code;
        }

        $fields['wp_loc_mc_supported_currencies'] = [
            'title'       => __( 'Supported currencies (multi-currency)', 'wp-loc-mc' ),
            'type'        => 'multiselect',
            'class'       => 'wc-enhanced-select',
            'options'     => $options,
            'default'     => [],
            'description' => sprintf(
                /* translators: %s: list of currencies */
                __( 'Override which shop currencies this gateway accepts. Empty = default (%s).', 'wp-loc-mc' ),
                $defaults
            ),
            'desc_tip'    => false,
        ];

        $fields['wp_loc_mc_convert'] = [
            'title'       => __( 'Convert before charge (multi-currency)', 'wp-loc-mc' ),
            'type'        => 'checkbox',
            'label'       => __( 'When the active currency is unsupported, charge in the base currency instead of hiding this gateway', 'wp-loc-mc' ),
            'default'     => $registered && $registered['default_convert'] ? 'yes' : 'no',
        ];

        return $fields;
    }
}

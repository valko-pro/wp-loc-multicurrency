<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * [wp_loc_currency_switcher template="dropdown" show_symbol="yes" show_name="no"]
 */
class WP_LOC_MC_Shortcode {

    public function __construct() {
        add_shortcode( 'wp_loc_currency_switcher', [ $this, 'render' ] );
    }

    public function render( $atts ): string {
        $atts = shortcode_atts( [
            'template'    => '',
            'show_symbol' => '',
            'show_name'   => '',
        ], $atts, 'wp_loc_currency_switcher' );

        $args = [];

        if ( $atts['template'] !== '' ) {
            $args['template'] = $atts['template'];
        }

        foreach ( [ 'show_symbol', 'show_name' ] as $flag ) {
            if ( $atts[ $flag ] !== '' ) {
                $args[ $flag ] = in_array( strtolower( $atts[ $flag ] ), [ 'yes', '1', 'true' ], true );
            }
        }

        return WP_LOC_MC_Switcher::render( $args );
    }
}

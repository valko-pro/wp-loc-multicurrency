<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Currency switcher renderer (dropdown / list templates).
 * Renders nothing in language mode — currency follows the language there.
 */
class WP_LOC_MC_Switcher {

    public static function render( array $args = [] ): string {
        if ( WP_LOC_MC_Settings::get_mode() !== WP_LOC_MC_Settings::MODE_SWITCHER ) {
            return '';
        }

        $defaults = WP_LOC_MC_Settings::get_config()['switcher'] ?? [];

        $args = apply_filters( 'wp_loc_mc_switcher_args', wp_parse_args( $args, [
            'template'    => $defaults['template'] ?? 'dropdown',
            'show_symbol' => ! empty( $defaults['show_symbol'] ),
            'show_name'   => ! empty( $defaults['show_name'] ),
        ] ) );

        $active = WP_LOC_MC_Resolver::get_active_currency();
        $codes = WP_LOC_MC_Settings::get_currency_codes();
        $names = get_woocommerce_currencies();

        $label = function ( string $code ) use ( $args, $names ): string {
            $parts = [ $code ];

            if ( $args['show_symbol'] ) {
                $parts[] = html_entity_decode( get_woocommerce_currency_symbol( $code ) );
            }

            if ( $args['show_name'] && isset( $names[ $code ] ) ) {
                $parts[] = $names[ $code ];
            }

            return implode( ' ', array_unique( $parts ) );
        };

        if ( $args['template'] === 'list' ) {
            $html = '<ul class="wp-loc-mc-switcher wp-loc-mc-switcher--list">';

            foreach ( $codes as $code ) {
                $url = add_query_arg( WP_LOC_MC_Resolver::QUERY_VAR, $code );
                $html .= '<li' . ( $code === $active ? ' class="is-active"' : '' ) . '>'
                    . '<a href="' . esc_url( $url ) . '" rel="nofollow">' . esc_html( $label( $code ) ) . '</a></li>';
            }

            return $html . '</ul>';
        }

        $html = '<form class="wp-loc-mc-switcher wp-loc-mc-switcher--dropdown" method="get" action="">'
            . '<select name="' . esc_attr( WP_LOC_MC_Resolver::QUERY_VAR ) . '" data-wp-loc-mc-switcher>';

        foreach ( $codes as $code ) {
            $html .= '<option value="' . esc_attr( $code ) . '"' . selected( $code, $active, false ) . '>'
                . esc_html( $label( $code ) ) . '</option>';
        }

        $html .= '</select><noscript><button type="submit">' . esc_html__( 'Go', 'wp-loc-mc' ) . '</button></noscript></form>';

        return $html;
    }
}

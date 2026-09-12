<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * "Multi-currency" tab on the Multilingual → Settings screen:
 * Currencies / Language map / Exchange rates / Switcher sections, one Save.
 * Rendered and saved through the wp-loc settings extension hooks (the form,
 * nonce and redirect belong to wp-loc).
 */
class WP_LOC_MC_Admin_Page {

    const TAB = 'multicurrency';

    public function __construct() {
        add_filter( 'wp_loc_settings_tabs', [ $this, 'register_tab' ] );
        add_action( 'wp_loc_settings_render_' . self::TAB, [ $this, 'render_tab' ] );
        add_action( 'wp_loc_settings_save_' . self::TAB, [ $this, 'handle_save' ] );
    }

    public function register_tab( array $tabs ): array {
        $tabs[ self::TAB ] = __( 'Multi-currency', 'wp-loc-mc' );

        return $tabs;
    }

    public function handle_save(): void {
        $config = WP_LOC_MC_Settings::get_config();
        $config = $this->save_currencies( $config );
        $config = $this->save_language_map( $config );
        $config = $this->save_exchange_rates( $config );
        $config = $this->save_switcher( $config );

        WP_LOC_MC_Settings::update( $config );

        if ( class_exists( 'WP_LOC_MC_Rates_Cron' ) ) {
            WP_LOC_MC_Rates_Cron::reschedule();
        }
    }

    private function save_currencies( array $config ): array {
        $config['enabled'] = ! empty( $_POST['wp_loc_mc_enabled'] );

        $currencies = [];
        $raw = isset( $_POST['currencies'] ) && is_array( $_POST['currencies'] ) ? $_POST['currencies'] : [];
        $base = WP_LOC_MC_Settings::base_currency();
        $known = array_keys( get_woocommerce_currencies() );
        $map = $config['language_currency_map'] ?? [];

        foreach ( $raw as $code => $fields ) {
            $code = strtoupper( sanitize_key( $code ) );

            if ( $code === $base || ! in_array( $code, $known, true ) ) {
                continue;
            }

            if ( ! empty( $fields['remove'] ) && ! in_array( $code, $map, true ) ) {
                continue;
            }

            $currencies[ $code ] = [
                'rate'            => (float) ( $config['currencies'][ $code ]['rate'] ?? 0 ),
                'symbol'          => sanitize_text_field( $fields['symbol'] ?? '' ),
                'rounding'        => (float) ( $fields['rounding'] ?? 0.01 ),
                'symbol_position' => sanitize_key( $fields['symbol_position'] ?? '' ),
                'decimals'        => $fields['decimals'] === '' ? null : (int) $fields['decimals'],
            ];
        }

        $new_code = strtoupper( sanitize_key( $_POST['wp_loc_mc_add_currency'] ?? '' ) );

        if ( $new_code && $new_code !== $base && in_array( $new_code, $known, true ) && ! isset( $currencies[ $new_code ] ) ) {
            $currencies[ $new_code ] = [ 'rate' => 0, 'symbol' => '', 'rounding' => 0.01, 'symbol_position' => '', 'decimals' => null ];
        }

        $config['currencies'] = $currencies;

        return $config;
    }

    private function save_language_map( array $config ): array {
        $mode = sanitize_key( $_POST['wp_loc_mc_mode'] ?? WP_LOC_MC_Settings::MODE_LANGUAGE );
        $config['mode'] = $mode === WP_LOC_MC_Settings::MODE_SWITCHER ? WP_LOC_MC_Settings::MODE_SWITCHER : WP_LOC_MC_Settings::MODE_LANGUAGE;

        $map = [];
        $raw = isset( $_POST['language_currency_map'] ) && is_array( $_POST['language_currency_map'] ) ? $_POST['language_currency_map'] : [];

        foreach ( array_keys( WP_LOC_Languages::get_active_languages() ) as $lang ) {
            $code = strtoupper( sanitize_key( $raw[ $lang ] ?? '' ) );

            if ( $code !== '' && WP_LOC_MC_Settings::is_valid_currency( $code ) ) {
                $map[ $lang ] = $code;
            }
        }

        $config['language_currency_map'] = $map;

        $default = strtoupper( sanitize_key( $_POST['wp_loc_mc_default_currency'] ?? '' ) );
        $config['default_currency'] = WP_LOC_MC_Settings::is_valid_currency( $default ) ? $default : '';

        return $config;
    }

    private function save_exchange_rates( array $config ): array {
        $raw = isset( $_POST['rates'] ) && is_array( $_POST['rates'] ) ? $_POST['rates'] : [];

        foreach ( $raw as $code => $rate ) {
            $code = strtoupper( sanitize_key( $code ) );

            if ( isset( $config['currencies'][ $code ] ) ) {
                $config['currencies'][ $code ]['rate'] = (float) $rate;
            }
        }

        $config['rate_service'] = sanitize_key( $_POST['wp_loc_mc_rate_service'] ?? 'manual' );
        $config['rate_service_key'] = sanitize_text_field( $_POST['wp_loc_mc_rate_service_key'] ?? '' );

        $refresh = sanitize_key( $_POST['wp_loc_mc_rate_refresh'] ?? 'off' );
        $config['rate_refresh'] = in_array( $refresh, [ 'off', 'daily', 'hourly' ], true ) ? $refresh : 'off';

        if ( ! empty( $raw ) ) {
            $config['rates_updated_at'] = time();
        }

        return $config;
    }

    private function save_switcher( array $config ): array {
        $template = sanitize_key( $_POST['wp_loc_mc_switcher_template'] ?? 'dropdown' );

        $config['switcher'] = [
            'template'    => in_array( $template, [ 'dropdown', 'list' ], true ) ? $template : 'dropdown',
            'show_symbol' => ! empty( $_POST['wp_loc_mc_show_symbol'] ),
            'show_name'   => ! empty( $_POST['wp_loc_mc_show_name'] ),
        ];

        return $config;
    }

    public function render_tab(): void {
        echo '<div class="wp-loc-settings-section">';

        if ( ! WP_LOC_MC_Settings::is_enabled() ) {
            echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Multi-currency is disabled — enable it in the Currencies section below.', 'wp-loc-mc' ) . '</p></div>';
        }

        $this->render_currencies();
        $this->render_language_map();
        $this->render_exchange_rates();
        $this->render_switcher();

        echo '<p class="description">' . esc_html__( 'Prices are converted on the fly using the exchange rates below; the base currency is set in WooCommerce → Settings → General and is never touched by this plugin. At checkout the active currency is locked onto the order (_order_currency), so orders are stored in the customer\'s display currency.', 'wp-loc-mc' ) . '</p>';
        echo '</div>';
    }

    private function render_currencies(): void {
        $base = WP_LOC_MC_Settings::base_currency();
        $currencies = WP_LOC_MC_Settings::get_currencies();
        $map = WP_LOC_MC_Settings::get_config()['language_currency_map'] ?? [];

        echo '<table class="form-table"><tr><th scope="row">' . esc_html__( 'Multi-currency', 'wp-loc-mc' ) . '</th><td><label>';
        echo '<input type="checkbox" name="wp_loc_mc_enabled" value="1"' . checked( WP_LOC_MC_Settings::is_enabled(), true, false ) . '> ';
        echo esc_html__( 'Enable multi-currency', 'wp-loc-mc' ) . '</label></td></tr></table>';

        echo '<h2>' . esc_html__( 'Currencies', 'wp-loc-mc' ) . '</h2>';
        echo '<table class="widefat striped" style="max-width:900px"><thead><tr>'
            . '<th>' . esc_html__( 'Code', 'wp-loc-mc' ) . '</th>'
            . '<th>' . esc_html__( 'Symbol override', 'wp-loc-mc' ) . '</th>'
            . '<th>' . esc_html__( 'Rounding', 'wp-loc-mc' ) . '</th>'
            . '<th>' . esc_html__( 'Symbol position', 'wp-loc-mc' ) . '</th>'
            . '<th>' . esc_html__( 'Decimals', 'wp-loc-mc' ) . '</th>'
            . '<th>' . esc_html__( 'Remove', 'wp-loc-mc' ) . '</th>'
            . '</tr></thead><tbody>';

        echo '<tr><td><strong>' . esc_html( $base ) . '</strong> <em>(' . esc_html__( 'base', 'wp-loc-mc' ) . ')</em></td><td colspan="5">'
            . esc_html__( 'Configured in WooCommerce → Settings → General.', 'wp-loc-mc' ) . '</td></tr>';

        foreach ( $currencies as $code => $settings ) {
            $locked = in_array( $code, $map, true );

            echo '<tr><td><strong>' . esc_html( $code ) . '</strong></td>';
            echo '<td><input type="text" name="currencies[' . esc_attr( $code ) . '][symbol]" value="' . esc_attr( $settings['symbol'] ?? '' ) . '" size="4" placeholder="' . esc_attr( get_woocommerce_currency_symbol( $code ) ) . '"></td>';
            echo '<td><select name="currencies[' . esc_attr( $code ) . '][rounding]">';

            foreach ( [ '0.01', '0.05', '0.1', '0.5', '1' ] as $step ) {
                echo '<option value="' . esc_attr( $step ) . '"' . selected( (string) ( $settings['rounding'] ?? '0.01' ), $step, false ) . '>' . esc_html( $step ) . '</option>';
            }

            echo '</select></td><td><select name="currencies[' . esc_attr( $code ) . '][symbol_position]">';

            foreach ( [ '' => __( 'WC default', 'wp-loc-mc' ), 'left' => 'left', 'right' => 'right', 'left_space' => 'left + space', 'right_space' => 'right + space' ] as $val => $label ) {
                echo '<option value="' . esc_attr( $val ) . '"' . selected( (string) ( $settings['symbol_position'] ?? '' ), $val, false ) . '>' . esc_html( $label ) . '</option>';
            }

            echo '</select></td>';
            echo '<td><input type="number" name="currencies[' . esc_attr( $code ) . '][decimals]" value="' . esc_attr( $settings['decimals'] ?? '' ) . '" min="0" max="4" style="width:60px" placeholder="WC"></td>';
            echo '<td>' . ( $locked
                ? '<em title="' . esc_attr__( 'Used in the language map', 'wp-loc-mc' ) . '">' . esc_html__( 'in use', 'wp-loc-mc' ) . '</em>'
                : '<input type="checkbox" name="currencies[' . esc_attr( $code ) . '][remove]" value="1">' ) . '</td></tr>';
        }

        echo '</tbody></table>';

        echo '<p style="margin-top:12px"><label>' . esc_html__( 'Add currency:', 'wp-loc-mc' ) . ' <select name="wp_loc_mc_add_currency"><option value="">—</option>';

        foreach ( get_woocommerce_currencies() as $code => $name ) {
            if ( $code === $base || isset( $currencies[ $code ] ) ) {
                continue;
            }

            echo '<option value="' . esc_attr( $code ) . '">' . esc_html( "{$code} — {$name}" ) . '</option>';
        }

        echo '</select></label></p>';
    }

    private function render_language_map(): void {
        $mode = WP_LOC_MC_Settings::get_mode();
        $codes = WP_LOC_MC_Settings::get_currency_codes();

        echo '<table class="form-table">';
        echo '<tr><th scope="row">' . esc_html__( 'Mode', 'wp-loc-mc' ) . '</th><td>';
        echo '<label><input type="radio" name="wp_loc_mc_mode" value="language"' . checked( $mode, 'language', false ) . '> ' . esc_html__( 'Currency follows the language', 'wp-loc-mc' ) . '</label><br>';
        echo '<label><input type="radio" name="wp_loc_mc_mode" value="switcher"' . checked( $mode, 'switcher', false ) . '> ' . esc_html__( 'Customer chooses the currency', 'wp-loc-mc' ) . '</label>';
        echo '</td></tr></table>';

        echo '<h2>' . esc_html__( 'Language → currency', 'wp-loc-mc' ) . '</h2>';
        echo '<table class="widefat striped" style="max-width:480px"><thead><tr><th>' . esc_html__( 'Language', 'wp-loc-mc' ) . '</th><th>' . esc_html__( 'Currency', 'wp-loc-mc' ) . '</th></tr></thead><tbody>';

        foreach ( WP_LOC_Languages::get_active_languages() as $lang => $data ) {
            $current = WP_LOC_MC_Settings::get_language_currency( $lang );

            echo '<tr><td>' . esc_html( strtoupper( $lang ) ) . '</td><td><select name="language_currency_map[' . esc_attr( $lang ) . ']">';

            foreach ( $codes as $code ) {
                echo '<option value="' . esc_attr( $code ) . '"' . selected( $current, $code, false ) . '>' . esc_html( $code ) . '</option>';
            }

            echo '</select></td></tr>';
        }

        echo '</tbody></table>';

        echo '<h2>' . esc_html__( 'Switcher-mode default', 'wp-loc-mc' ) . '</h2><select name="wp_loc_mc_default_currency">';

        foreach ( $codes as $code ) {
            echo '<option value="' . esc_attr( $code ) . '"' . selected( WP_LOC_MC_Settings::get_switcher_default(), $code, false ) . '>' . esc_html( $code ) . '</option>';
        }

        echo '</select>';
    }

    private function render_exchange_rates(): void {
        $config = WP_LOC_MC_Settings::get_config();
        $base = WP_LOC_MC_Settings::base_currency();
        $updated_at = (int) ( $config['rates_updated_at'] ?? 0 );

        echo '<h2>' . esc_html__( 'Exchange rates', 'wp-loc-mc' ) . '</h2>';
        echo '<p>' . sprintf( esc_html__( '1 %s equals:', 'wp-loc-mc' ), esc_html( $base ) ) . '</p>';
        echo '<table class="widefat striped" style="max-width:420px"><tbody>';

        foreach ( WP_LOC_MC_Settings::get_currencies() as $code => $settings ) {
            echo '<tr><td><strong>' . esc_html( $code ) . '</strong></td>'
                . '<td><input type="number" step="0.000001" min="0" name="rates[' . esc_attr( $code ) . ']" value="' . esc_attr( $settings['rate'] ?? 0 ) . '"></td></tr>';
        }

        echo '</tbody></table>';

        if ( $updated_at ) {
            echo '<p><em>' . sprintf( esc_html__( 'Last updated: %s', 'wp-loc-mc' ), esc_html( wp_date( 'Y-m-d H:i', $updated_at ) ) ) . '</em></p>';
        }

        // --- Auto-update via external rate API: feature disabled, code kept for re-enable ---
        // $service = $config['rate_service'] ?? 'manual';
        // $services = [ 'manual' => __( 'Manual', 'wp-loc-mc' ) ];
        //
        // if ( class_exists( 'WP_LOC_MC_Exchange_Rates' ) ) {
        //     foreach ( array_keys( WP_LOC_MC_Exchange_Rates::get_services() ) as $key ) {
        //         $services[ $key ] = $key;
        //     }
        // }
        //
        // echo '<h2>' . esc_html__( 'Auto-update', 'wp-loc-mc' ) . '</h2><table class="form-table">';
        // echo '<tr><th scope="row">' . esc_html__( 'Service', 'wp-loc-mc' ) . '</th><td><select name="wp_loc_mc_rate_service">';
        //
        // foreach ( $services as $key => $label ) {
        //     echo '<option value="' . esc_attr( $key ) . '"' . selected( $service, $key, false ) . '>' . esc_html( $label ) . '</option>';
        // }
        //
        // echo '</select></td></tr>';
        // echo '<tr><th scope="row">' . esc_html__( 'API key', 'wp-loc-mc' ) . '</th><td><input type="text" name="wp_loc_mc_rate_service_key" value="' . esc_attr( $config['rate_service_key'] ?? '' ) . '" class="regular-text"> <span class="description">' . esc_html__( 'Not needed for ECB.', 'wp-loc-mc' ) . '</span></td></tr>';
        // echo '<tr><th scope="row">' . esc_html__( 'Frequency', 'wp-loc-mc' ) . '</th><td><select name="wp_loc_mc_rate_refresh">';
        //
        // foreach ( [ 'off' => __( 'Off', 'wp-loc-mc' ), 'daily' => __( 'Daily', 'wp-loc-mc' ), 'hourly' => __( 'Hourly', 'wp-loc-mc' ) ] as $val => $label ) {
        //     echo '<option value="' . esc_attr( $val ) . '"' . selected( $config['rate_refresh'] ?? 'off', $val, false ) . '>' . esc_html( $label ) . '</option>';
        // }
        //
        // echo '</select></td></tr></table>';
        // echo '<p><button type="submit" name="wp_loc_mc_fetch_now" value="1" class="button">' . esc_html__( 'Fetch now', 'wp-loc-mc' ) . '</button></p>';
        // --- end disabled ---
    }

    private function render_switcher(): void {
        $switcher = WP_LOC_MC_Settings::get_config()['switcher'] ?? [];
        $template = $switcher['template'] ?? 'dropdown';

        echo '<table class="form-table">';
        echo '<tr><th scope="row">' . esc_html__( 'Template', 'wp-loc-mc' ) . '</th><td><select name="wp_loc_mc_switcher_template">';

        foreach ( [ 'dropdown' => __( 'Dropdown', 'wp-loc-mc' ), 'list' => __( 'List', 'wp-loc-mc' ) ] as $val => $label ) {
            echo '<option value="' . esc_attr( $val ) . '"' . selected( $template, $val, false ) . '>' . esc_html( $label ) . '</option>';
        }

        echo '</select></td></tr>';
        echo '<tr><th scope="row">' . esc_html__( 'Display', 'wp-loc-mc' ) . '</th><td>';
        echo '<label><input type="checkbox" name="wp_loc_mc_show_symbol" value="1"' . checked( ! empty( $switcher['show_symbol'] ), true, false ) . '> ' . esc_html__( 'Show currency symbol', 'wp-loc-mc' ) . '</label><br>';
        echo '<label><input type="checkbox" name="wp_loc_mc_show_name" value="1"' . checked( ! empty( $switcher['show_name'] ), true, false ) . '> ' . esc_html__( 'Show currency name', 'wp-loc-mc' ) . '</label>';
        echo '</td></tr></table>';

        if ( WP_LOC_MC_Settings::get_mode() !== WP_LOC_MC_Settings::MODE_SWITCHER ) {
            echo '<p><em>' . esc_html__( 'The switcher renders nothing in language mode — currency follows the language switcher.', 'wp-loc-mc' ) . '</em></p>';
        } elseif ( class_exists( 'WP_LOC_MC_Switcher' ) ) {
            echo '<h2>' . esc_html__( 'Preview', 'wp-loc-mc' ) . '</h2><div style="max-width:300px">' . WP_LOC_MC_Switcher::render() . '</div>';
        }
    }
}

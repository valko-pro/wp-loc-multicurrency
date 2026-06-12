<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WP_LOC_MC {

    private static $instance = null;

    public $resolver;
    public $exchange_rates;
    public $price_display;
    public $cart;
    public $order;

    public static function instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Settings always loads (the admin page needs it to enable the feature);
        // the engine loads only when multi-currency is switched on.
        require_once WP_LOC_MC_PATH . 'includes/class-wp-loc-mc-settings.php';

        if ( ! WP_LOC_MC_Settings::is_enabled() ) {
            return;
        }

        $this->load_engine();
    }

    private function load_engine() {
        $includes = [
            'interface-wp-loc-mc-exchange-rate-service',
            'class-wp-loc-mc-exchange-rates',
            'class-wp-loc-mc-resolver',
            'class-wp-loc-mc-converter',
            'class-wp-loc-mc-price-display',
            'class-wp-loc-mc-cart',
            'class-wp-loc-mc-order',
        ];

        foreach ( $includes as $file ) {
            require_once WP_LOC_MC_PATH . "includes/{$file}.php";
        }

        $this->exchange_rates = new WP_LOC_MC_Exchange_Rates();
        $this->resolver       = new WP_LOC_MC_Resolver();
        $this->price_display  = new WP_LOC_MC_Price_Display();
        $this->cart           = new WP_LOC_MC_Cart();
        $this->order          = new WP_LOC_MC_Order();
    }
}

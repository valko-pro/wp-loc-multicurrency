<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WP_LOC_MC {

    private static $instance = null;

    public $resolver;
    public $exchange_rates;
    public $price_display;
    public $cart;
    public $order;
    public $admin_page;
    public $product_price_override;
    public $widget;
    public $shortcode;
    public $block;
    public $rates_cron;
    public $gateway_hooks;
    public $gateway_conversion;
    public $gateway_order_meta;
    public $gateway_admin;
    public $gateway_builtins;
    public $analytics_normalizer;
    public $analytics_stats;
    public $analytics_dashboard;
    public $analytics_backfill;

    public static function instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Settings and the admin page always load — the feature is enabled there.
        require_once WP_LOC_MC_PATH . 'includes/class-wp-loc-mc-settings.php';

        if ( is_admin() ) {
            require_once WP_LOC_MC_PATH . 'includes/admin/class-wp-loc-mc-admin-page.php';
            $this->admin_page = new WP_LOC_MC_Admin_Page();
        }

        if ( ! WP_LOC_MC_Settings::is_enabled() ) {
            return;
        }

        $this->load_engine();
        $this->load_ui();
        $this->load_gateways();
        $this->load_analytics();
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

    private function load_ui() {
        require_once WP_LOC_MC_PATH . 'includes/switcher/class-wp-loc-mc-switcher.php';
        require_once WP_LOC_MC_PATH . 'includes/switcher/class-wp-loc-mc-widget.php';
        require_once WP_LOC_MC_PATH . 'includes/switcher/class-wp-loc-mc-shortcode.php';
        require_once WP_LOC_MC_PATH . 'includes/switcher/class-wp-loc-mc-block.php';

        add_action( 'widgets_init', function () {
            register_widget( 'WP_LOC_MC_Widget' );
        } );

        $this->shortcode = new WP_LOC_MC_Shortcode();
        $this->block     = new WP_LOC_MC_Block();

        // --- External rate-service auto-update: feature disabled, code kept for re-enable ---
        // require_once WP_LOC_MC_PATH . 'includes/services/class-wp-loc-mc-service-ecb.php';
        // require_once WP_LOC_MC_PATH . 'includes/services/class-wp-loc-mc-service-open-exchange-rates.php';
        // require_once WP_LOC_MC_PATH . 'includes/services/class-wp-loc-mc-service-fixer.php';
        // require_once WP_LOC_MC_PATH . 'includes/services/class-wp-loc-mc-rates-cron.php';
        //
        // WP_LOC_MC_Exchange_Rates::register_service( 'ecb', new WP_LOC_MC_Service_ECB() );
        // WP_LOC_MC_Exchange_Rates::register_service( 'openexchangerates', new WP_LOC_MC_Service_Open_Exchange_Rates() );
        // WP_LOC_MC_Exchange_Rates::register_service( 'fixer', new WP_LOC_MC_Service_Fixer() );
        //
        // $this->rates_cron = new WP_LOC_MC_Rates_Cron();
        // --- end disabled ---

        if ( is_admin() ) {
            require_once WP_LOC_MC_PATH . 'includes/admin/class-wp-loc-mc-product-price-override.php';
            $this->product_price_override = new WP_LOC_MC_Product_Price_Override();
        }

        add_action( 'wp_enqueue_scripts', function () {
            if ( WP_LOC_MC_Settings::get_mode() === WP_LOC_MC_Settings::MODE_SWITCHER ) {
                wp_enqueue_script( 'wp-loc-mc-switcher', WP_LOC_MC_URL . 'assets/mc-switcher.js', [], WP_LOC_MC_VERSION, true );
            }
        } );
    }

    private function load_gateways() {
        $includes = [
            'class-wp-loc-mc-gateway-registry',
            'class-wp-loc-mc-gateway-hooks',
            'class-wp-loc-mc-gateway-conversion',
            'class-wp-loc-mc-gateway-order-meta',
            'class-wp-loc-mc-gateway-builtins',
        ];

        foreach ( $includes as $file ) {
            require_once WP_LOC_MC_PATH . "includes/gateways/{$file}.php";
        }

        $this->gateway_hooks      = new WP_LOC_MC_Gateway_Hooks();
        $this->gateway_conversion = new WP_LOC_MC_Gateway_Conversion();
        $this->gateway_order_meta = new WP_LOC_MC_Gateway_Order_Meta();
        $this->gateway_builtins   = new WP_LOC_MC_Gateway_Builtins();

        if ( is_admin() ) {
            require_once WP_LOC_MC_PATH . 'includes/gateways/class-wp-loc-mc-gateway-admin.php';
            $this->gateway_admin = new WP_LOC_MC_Gateway_Admin();
        }
    }

    private function load_analytics() {
        $includes = [
            'class-wp-loc-mc-analytics-normalizer',
            'class-wp-loc-mc-analytics-stats',
            'class-wp-loc-mc-analytics-dashboard',
            'class-wp-loc-mc-analytics-backfill',
        ];

        foreach ( $includes as $file ) {
            require_once WP_LOC_MC_PATH . "includes/analytics/{$file}.php";
        }

        $this->analytics_normalizer = new WP_LOC_MC_Analytics_Normalizer();
        $this->analytics_stats      = new WP_LOC_MC_Analytics_Stats();

        // The backfill listens for its cron event — must load outside admin too.
        $this->analytics_backfill = new WP_LOC_MC_Analytics_Backfill();

        if ( is_admin() ) {
            $this->analytics_dashboard = new WP_LOC_MC_Analytics_Dashboard();
        }
    }
}

<?php

/*
Plugin Name: WP-LOC Multi-currency
Plugin URI: https://wp-loc.com/
Description: Multi-currency for WooCommerce, language-aware via WP-LOC
Version: 0.2.0
Requires Plugins: wp-loc, woocommerce
Author: VALKO.PRO
Author URI: https://valko.pro
License: GPLv2 or later
Text Domain: wp-loc-mc
*/

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'WP_LOC_MC_VERSION', '0.2.0' );
define( 'WP_LOC_MC_PATH', plugin_dir_path( __FILE__ ) );
define( 'WP_LOC_MC_URL', plugin_dir_url( __FILE__ ) );
define( 'WP_LOC_MC_BASENAME', plugin_basename( __FILE__ ) );

add_action( 'plugins_loaded', function () {
    load_plugin_textdomain( 'wp-loc-mc', false, dirname( WP_LOC_MC_BASENAME ) . '/languages' );

    if ( ! class_exists( 'WP_LOC' ) || ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-error"><p>'
                . esc_html__( 'WP-LOC Multi-currency requires both WP-LOC and WooCommerce to be active.', 'wp-loc-mc' )
                . '</p></div>';
        } );
        return;
    }

    require_once WP_LOC_MC_PATH . 'includes/class-wp-loc-mc.php';
    WP_LOC_MC::instance();
}, 20 );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
    $url = admin_url( 'admin.php?page=wp-loc-settings&tab=multicurrency' );
    array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'wp-loc-mc' ) . '</a>' );
    return $links;
} );

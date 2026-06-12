<?php

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Server-side rendered Gutenberg block. The editor script registers the
 * block client-side with core ServerSideRender — no build step.
 */
class WP_LOC_MC_Block {

    public function __construct() {
        add_action( 'init', [ $this, 'register_block' ] );
    }

    public function register_block(): void {
        wp_register_script(
            'wp-loc-mc-block',
            WP_LOC_MC_URL . 'assets/mc-block.js',
            [ 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-i18n' ],
            WP_LOC_MC_VERSION,
            true
        );

        register_block_type( 'wp-loc-mc/currency-switcher', [
            'api_version'     => 2,
            'editor_script'   => 'wp-loc-mc-block',
            'render_callback' => [ $this, 'render' ],
            'attributes'      => [
                'template' => [ 'type' => 'string', 'default' => 'dropdown' ],
            ],
        ] );
    }

    public function render( $attributes ): string {
        return WP_LOC_MC_Switcher::render( [
            'template' => $attributes['template'] ?? 'dropdown',
        ] );
    }
}

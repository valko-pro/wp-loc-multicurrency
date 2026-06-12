<?php

if ( ! defined( 'ABSPATH' ) ) exit;

class WP_LOC_MC_Widget extends WP_Widget {

    public function __construct() {
        parent::__construct(
            'wp_loc_mc_switcher',
            __( 'Currency Switcher (WP-LOC)', 'wp-loc-mc' ),
            [ 'description' => __( 'Lets the customer pick the shop currency.', 'wp-loc-mc' ) ]
        );

        add_action( 'widgets_init', function () {
            register_widget( $this );
        } );
    }

    public function widget( $args, $instance ) {
        $html = WP_LOC_MC_Switcher::render( [
            'template' => $instance['template'] ?? 'dropdown',
        ] );

        if ( $html === '' ) {
            return;
        }

        echo $args['before_widget'];

        if ( ! empty( $instance['title'] ) ) {
            echo $args['before_title'] . esc_html( $instance['title'] ) . $args['after_title'];
        }

        echo $html . $args['after_widget'];
    }

    public function form( $instance ) {
        $title = $instance['title'] ?? '';
        $template = $instance['template'] ?? 'dropdown';

        echo '<p><label for="' . esc_attr( $this->get_field_id( 'title' ) ) . '">' . esc_html__( 'Title:', 'wp-loc-mc' ) . '</label>'
            . '<input class="widefat" id="' . esc_attr( $this->get_field_id( 'title' ) ) . '" name="' . esc_attr( $this->get_field_name( 'title' ) ) . '" type="text" value="' . esc_attr( $title ) . '"></p>';

        echo '<p><label for="' . esc_attr( $this->get_field_id( 'template' ) ) . '">' . esc_html__( 'Template:', 'wp-loc-mc' ) . '</label> '
            . '<select id="' . esc_attr( $this->get_field_id( 'template' ) ) . '" name="' . esc_attr( $this->get_field_name( 'template' ) ) . '">';

        foreach ( [ 'dropdown' => __( 'Dropdown', 'wp-loc-mc' ), 'list' => __( 'List', 'wp-loc-mc' ) ] as $val => $label ) {
            echo '<option value="' . esc_attr( $val ) . '"' . selected( $template, $val, false ) . '>' . esc_html( $label ) . '</option>';
        }

        echo '</select></p>';
    }

    public function update( $new_instance, $old_instance ) {
        return [
            'title'    => sanitize_text_field( $new_instance['title'] ?? '' ),
            'template' => in_array( $new_instance['template'] ?? '', [ 'dropdown', 'list' ], true ) ? $new_instance['template'] : 'dropdown',
        ];
    }
}

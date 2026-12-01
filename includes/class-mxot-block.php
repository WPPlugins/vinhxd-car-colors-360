<?php
/**
 * Gutenberg block.
 *
 * @package MauXeOTo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the "Màu Xe Ô Tô" block (server-side rendered).
 */
class MXOT_Block {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register block type from block.json.
	 */
	public static function register() {
		register_block_type(
			MXOT_DIR . 'blocks/xe',
			array(
				'render_callback' => array( __CLASS__, 'render' ),
			)
		);
		wp_set_script_translations( 'mau-xe-o-to-xe-editor-script', 'vinhxd-car-colors-360' );
	}

	/**
	 * Render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render( $attributes ) {
		$a    = wp_parse_args(
			$attributes,
			array(
				'carId'     => 0,
				'shape'     => '',
				'size'      => 0,
				'showLabel' => '',
				'autoplay'  => '',
				'align'     => '',
			)
		);
		$html = MXOT_Render::render(
			absint( $a['carId'] ),
			array(
				'shape'      => sanitize_key( $a['shape'] ),
				'size'       => $a['size'] ? absint( $a['size'] ) : '',
				'show_label' => sanitize_key( $a['showLabel'] ),
				'autoplay'   => sanitize_key( $a['autoplay'] ),
			)
		);
		if ( '' === $html ) {
			return '';
		}
		$wrapper = get_block_wrapper_attributes( array( 'class' => 'mxot-block' ) );
		return '<div ' . $wrapper . '>' . $html . '</div>';
	}
}

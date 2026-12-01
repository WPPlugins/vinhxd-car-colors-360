<?php
/**
 * Car post type and data helpers.
 *
 * @package MauXeOTo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the "Xe" post type and reads/sanitizes its color data.
 */
class MXOT_Post_Type {

	const POST_TYPE   = 'mxot_xe';
	const META_COLORS = '_mxot_colors';
	const META_OPTS   = '_mxot_options';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Register the post type. Not public: cars are shown through shortcode, block or widget.
	 */
	public static function register() {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Màu Xe Ô Tô', 'vinhxd-car-colors-360' ),
					'singular_name'      => __( 'Xe', 'vinhxd-car-colors-360' ),
					'menu_name'          => __( 'Màu Xe Ô Tô', 'vinhxd-car-colors-360' ),
					'all_items'          => __( 'Tất cả xe', 'vinhxd-car-colors-360' ),
					'add_new'            => __( 'Thêm xe', 'vinhxd-car-colors-360' ),
					'add_new_item'       => __( 'Thêm xe mới', 'vinhxd-car-colors-360' ),
					'edit_item'          => __( 'Sửa xe', 'vinhxd-car-colors-360' ),
					'new_item'           => __( 'Xe mới', 'vinhxd-car-colors-360' ),
					'search_items'       => __( 'Tìm xe', 'vinhxd-car-colors-360' ),
					'not_found'          => __( 'Chưa có xe nào.', 'vinhxd-car-colors-360' ),
					'not_found_in_trash' => __( 'Thùng rác trống.', 'vinhxd-car-colors-360' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => true,
				'show_in_rest'    => true,
				'menu_icon'       => 'dashicons-car',
				'menu_position'   => 26,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
				'rewrite'         => false,
				'query_var'       => false,
			)
		);
	}

	/**
	 * Default display options.
	 *
	 * @return array
	 */
	public static function default_options() {
		return array(
			'shape'      => 'circle',
			'size'       => 36,
			'show_label' => 'yes',
			'autoplay'   => 'no',
			'speed'      => 8,
			'reverse'    => 'no',
			'zoom'       => 'yes',
			'fullscreen' => 'yes',
			'image_size' => 'large',
			'default'    => 0,
		);
	}

	/**
	 * Sanitize one set of display options (used for saved meta and shortcode attributes).
	 *
	 * @param array $raw     Raw values.
	 * @param array $base    Values to fall back to.
	 * @return array
	 */
	public static function sanitize_options( $raw, $base = null ) {
		$base = is_array( $base ) ? $base : self::default_options();
		$raw  = is_array( $raw ) ? $raw : array();
		$out  = $base;

		if ( isset( $raw['shape'] ) && in_array( $raw['shape'], array( 'circle', 'square', 'rounded' ), true ) ) {
			$out['shape'] = $raw['shape'];
		}
		if ( isset( $raw['size'] ) && '' !== $raw['size'] ) {
			$out['size'] = max( 20, min( 80, absint( $raw['size'] ) ) );
		}
		if ( isset( $raw['speed'] ) && '' !== $raw['speed'] ) {
			$out['speed'] = max( 1, min( 30, absint( $raw['speed'] ) ) );
		}
		foreach ( array( 'show_label', 'autoplay', 'reverse', 'zoom', 'fullscreen' ) as $key ) {
			if ( isset( $raw[ $key ] ) && in_array( $raw[ $key ], array( 'yes', 'no' ), true ) ) {
				$out[ $key ] = $raw[ $key ];
			}
		}
		if ( isset( $raw['image_size'] ) && in_array( $raw['image_size'], self::image_sizes(), true ) ) {
			$out['image_size'] = $raw['image_size'];
		}
		if ( isset( $raw['default'] ) && '' !== $raw['default'] ) {
			$out['default'] = absint( $raw['default'] );
		}
		return $out;
	}

	/**
	 * Image sizes allowed for frames.
	 *
	 * @return string[]
	 */
	public static function image_sizes() {
		return array_values( array_unique( array_merge( array( 'medium_large', 'large', 'full' ), get_intermediate_image_sizes() ) ) );
	}

	/**
	 * Sanitize the list of colors.
	 *
	 * @param mixed $raw Raw colors (array of arrays).
	 * @return array
	 */
	public static function sanitize_colors( $raw ) {
		$colors = array();
		if ( ! is_array( $raw ) ) {
			return $colors;
		}
		foreach ( $raw as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$name = isset( $item['name'] ) ? sanitize_text_field( (string) $item['name'] ) : '';
			$hex  = isset( $item['hex'] ) ? sanitize_hex_color( (string) $item['hex'] ) : '';
			$hex2 = isset( $item['hex2'] ) ? sanitize_hex_color( (string) $item['hex2'] ) : '';
			$img  = isset( $item['image'] ) ? absint( $item['image'] ) : 0;
			$note = isset( $item['note'] ) ? sanitize_text_field( (string) $item['note'] ) : '';

			$frames = array();
			if ( isset( $item['frames'] ) ) {
				$list = is_array( $item['frames'] ) ? $item['frames'] : explode( ',', (string) $item['frames'] );
				foreach ( $list as $fid ) {
					$fid = absint( $fid );
					if ( $fid && ! in_array( $fid, $frames, true ) && wp_attachment_is_image( $fid ) ) {
						$frames[] = $fid;
					}
					if ( count( $frames ) >= MXOT_MAX_FRAMES ) {
						break;
					}
				}
			}
			if ( $img && ! wp_attachment_is_image( $img ) ) {
				$img = 0;
			}
			if ( '' === $name && ! $img && ! $frames ) {
				continue;
			}
			$colors[] = array(
				'name'   => $name,
				'hex'    => $hex ? $hex : '#cccccc',
				'hex2'   => $hex2 ? $hex2 : '',
				'image'  => $img,
				'frames' => $frames,
				'note'   => $note,
			);
		}
		return $colors;
	}

	/**
	 * Saved colors for a car.
	 *
	 * @param int $post_id Car ID.
	 * @return array
	 */
	public static function get_colors( $post_id ) {
		$colors = get_post_meta( $post_id, self::META_COLORS, true );
		return is_array( $colors ) ? $colors : array();
	}

	/**
	 * Saved display options for a car.
	 *
	 * @param int $post_id Car ID.
	 * @return array
	 */
	public static function get_options( $post_id ) {
		return self::sanitize_options( get_post_meta( $post_id, self::META_OPTS, true ) );
	}

	/**
	 * Published cars as id => title, for block and widget pickers.
	 *
	 * @return array
	 */
	public static function car_choices() {
		$out   = array();
		$posts = get_posts(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		);
		foreach ( $posts as $p ) {
			/* translators: %d: car ID. */
			$out[ $p->ID ] = $p->post_title ? $p->post_title : sprintf( __( 'Xe #%d', 'vinhxd-car-colors-360' ), $p->ID );
		}
		return $out;
	}
}

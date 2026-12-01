<?php
/**
 * Front-end output: shortcode and asset loading.
 *
 * @package MauXeOTo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders a car viewer.
 */
class MXOT_Render {

	/**
	 * Hook in.
	 */
	public static function init() {
		add_shortcode( 'mau_xe_o_to', array( __CLASS__, 'shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'maybe_enqueue_early' ), 20 );
	}

	/**
	 * Register (not enqueue) front-end assets.
	 */
	public static function register_assets() {
		wp_register_style( 'mxot-viewer', MXOT_URL . 'assets/css/viewer.css', array(), MXOT_VERSION );
		wp_register_script(
			'mxot-viewer',
			MXOT_URL . 'assets/js/viewer.js',
			array(),
			MXOT_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_localize_script(
			'mxot-viewer',
			'mxotI18n',
			array(
				'drag'       => __( 'Kéo để xoay 360°', 'vinhxd-car-colors-360' ),
				'loading'    => __( 'Đang tải ảnh 360…', 'vinhxd-car-colors-360' ),
				'fullscreen' => __( 'Toàn màn hình', 'vinhxd-car-colors-360' ),
				'exitFs'     => __( 'Thoát toàn màn hình', 'vinhxd-car-colors-360' ),
				'zoomIn'     => __( 'Phóng to', 'vinhxd-car-colors-360' ),
				'zoomOut'    => __( 'Thu nhỏ', 'vinhxd-car-colors-360' ),
				'play'       => __( 'Tự xoay', 'vinhxd-car-colors-360' ),
				'pause'      => __( 'Dừng xoay', 'vinhxd-car-colors-360' ),
			)
		);
	}

	/**
	 * Load the stylesheet in <head> when the current post clearly uses the viewer (avoids a flash of unstyled content).
	 */
	public static function maybe_enqueue_early() {
		if ( ! is_singular() ) {
			return;
		}
		$post = get_post();
		if ( $post && ( has_shortcode( $post->post_content, 'mau_xe_o_to' ) || has_block( 'mau-xe-o-to/xe', $post ) ) ) {
			wp_enqueue_style( 'mxot-viewer' );
		}
	}

	/**
	 * Shortcode handler.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'       => 0,
				'shape'    => '',
				'size'     => '',
				'label'    => '',
				'autoplay' => '',
			),
			$atts,
			'mau_xe_o_to'
		);
		return self::render(
			absint( $atts['id'] ),
			array(
				'shape'      => sanitize_key( $atts['shape'] ),
				'size'       => $atts['size'],
				'show_label' => sanitize_key( $atts['label'] ),
				'autoplay'   => sanitize_key( $atts['autoplay'] ),
			)
		);
	}

	/**
	 * Build viewer HTML.
	 *
	 * @param int   $car_id    Car post ID.
	 * @param array $overrides Option overrides (empty values are ignored).
	 * @return string
	 */
	public static function render( $car_id, $overrides = array() ) {
		$car = $car_id ? get_post( $car_id ) : null;
		if ( ! $car || MXOT_Post_Type::POST_TYPE !== $car->post_type || 'publish' !== $car->post_status ) {
			if ( current_user_can( 'edit_posts' ) ) {
				return '<p class="mxot-notice">' . esc_html__( 'Màu Xe Ô Tô: chưa chọn xe hoặc xe chưa được đăng.', 'vinhxd-car-colors-360' ) . '</p>';
			}
			return '';
		}

		$colors = MXOT_Post_Type::get_colors( $car->ID );
		if ( ! $colors ) {
			return current_user_can( 'edit_posts' ) ? '<p class="mxot-notice">' . esc_html__( 'Màu Xe Ô Tô: xe này chưa có màu nào.', 'vinhxd-car-colors-360' ) . '</p>' : '';
		}

		$overrides = array_filter(
			(array) $overrides,
			static function ( $v ) {
				return '' !== $v && null !== $v;
			}
		);
		$o         = MXOT_Post_Type::sanitize_options( $overrides, MXOT_Post_Type::get_options( $car->ID ) );
		$active    = isset( $colors[ $o['default'] ] ) ? (int) $o['default'] : 0;
		$size      = $o['image_size'];

		$data = array();
		foreach ( $colors as $c ) {
			$frames = array();
			foreach ( $c['frames'] as $fid ) {
				$url = wp_get_attachment_image_url( $fid, $size );
				if ( $url ) {
					$frames[] = $url;
				}
			}
			$main = $c['image'] ? wp_get_attachment_image_url( $c['image'], $size ) : '';
			if ( ! $main && $frames ) {
				$main = $frames[0];
			}
			$data[] = array(
				'name'   => $c['name'],
				'note'   => $c['note'],
				'image'  => $main ? $main : '',
				'frames' => $frames,
			);
		}

		$first     = $colors[ $active ];
		$first_id  = $first['frames'] ? $first['frames'][0] : $first['image'];
		$first_src = $data[ $active ]['frames'] ? $data[ $active ]['frames'][0] : $data[ $active ]['image'];
		$alt       = trim( get_the_title( $car ) . ' ' . $first['name'] );
		$dims      = $first_id ? wp_get_attachment_image_src( $first_id, $size ) : false;

		$config = array(
			'colors'     => $data,
			'active'     => $active,
			'autoplay'   => 'yes' === $o['autoplay'],
			'speed'      => (int) $o['speed'],
			'reverse'    => 'yes' === $o['reverse'],
			'zoom'       => 'yes' === $o['zoom'],
			'fullscreen' => 'yes' === $o['fullscreen'],
			'title'      => get_the_title( $car ),
		);

		wp_enqueue_style( 'mxot-viewer' );
		wp_enqueue_script( 'mxot-viewer' );

		$classes = array(
			'mxot',
			'mxot--' . $o['shape'],
			'yes' === $o['show_label'] ? 'mxot--labels' : 'mxot--nolabels',
		);
		$ratio   = ( $dims && $dims[1] && $dims[2] ) ? $dims[1] . ' / ' . $dims[2] : '16 / 9';

		ob_start();
		?>
		<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( '--mxot-size:' . (int) $o['size'] . 'px;--mxot-ratio:' . $ratio ); ?>" data-mxot="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
			<div class="mxot__stage">
				<?php if ( $first_src ) : ?>
					<img class="mxot__img" src="<?php echo esc_url( $first_src ); ?>" alt="<?php echo esc_attr( $alt ); ?>" draggable="false" decoding="async"<?php echo $dims ? ' width="' . (int) $dims[1] . '" height="' . (int) $dims[2] . '"' : ''; ?>>
				<?php endif; ?>
			</div>
			<div class="mxot__info">
				<span class="mxot__name"><?php echo esc_html( $first['name'] ); ?></span>
				<span class="mxot__note"><?php echo esc_html( $first['note'] ); ?></span>
			</div>
			<div class="mxot__swatches" role="radiogroup" aria-label="<?php esc_attr_e( 'Chọn màu xe', 'vinhxd-car-colors-360' ); ?>">
				<?php
				foreach ( $colors as $i => $c ) :
					$bg = $c['hex2'] ? 'linear-gradient(135deg,' . $c['hex'] . ' 50%,' . $c['hex2'] . ' 50%)' : $c['hex'];
					?>
					<button type="button" class="mxot__swatch<?php echo $i === $active ? ' is-active' : ''; ?>" role="radio" aria-checked="<?php echo $i === $active ? 'true' : 'false'; ?>" data-index="<?php echo (int) $i; ?>" title="<?php echo esc_attr( $c['name'] ); ?>">
						<span class="mxot__dot" style="<?php echo esc_attr( 'background:' . $bg ); ?>"></span>
						<span class="mxot__label"><?php echo esc_html( $c['name'] ); ?></span>
						<?php if ( $c['frames'] ) : ?>
							<span class="mxot__badge" aria-hidden="true">360°</span>
						<?php endif; ?>
					</button>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return trim( ob_get_clean() );
	}
}

<?php
/**
 * Admin screens: color editor, display options and shortcode helper.
 *
 * @package MauXeOTo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI for the car post type.
 */
class MXOT_Admin {

	const NONCE = 'mxot_save_car';

	/**
	 * Hook in.
	 */
	public static function init() {
		add_action( 'add_meta_boxes_' . MXOT_Post_Type::POST_TYPE, array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post_' . MXOT_Post_Type::POST_TYPE, array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'manage_' . MXOT_Post_Type::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . MXOT_Post_Type::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( MXOT_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * "Thêm xe" link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'post-new.php?post_type=' . MXOT_Post_Type::POST_TYPE );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Thêm xe', 'vinhxd-car-colors-360' ) . '</a>' );
		return $links;
	}

	/**
	 * Register meta boxes.
	 */
	public static function meta_boxes() {
		add_meta_box( 'mxot-colors', __( 'Các màu xe', 'vinhxd-car-colors-360' ), array( __CLASS__, 'box_colors' ), null, 'normal', 'high' );
		add_meta_box( 'mxot-options', __( 'Hiển thị', 'vinhxd-car-colors-360' ), array( __CLASS__, 'box_options' ), null, 'side' );
		add_meta_box( 'mxot-usage', __( 'Cách chèn vào trang', 'vinhxd-car-colors-360' ), array( __CLASS__, 'box_usage' ), null, 'side', 'high' );
	}

	/**
	 * Admin assets, only on the car edit screen.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function assets( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || MXOT_Post_Type::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'mxot-admin', MXOT_URL . 'assets/css/admin.css', array( 'wp-color-picker' ), MXOT_VERSION );
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'mxot-admin', MXOT_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable', 'wp-color-picker' ), MXOT_VERSION, true );
		wp_localize_script(
			'mxot-admin',
			'mxotAdmin',
			array(
				'maxFrames' => MXOT_MAX_FRAMES,
				'i18n'      => array(
					'pickImage'  => __( 'Chọn ảnh chính của màu', 'vinhxd-car-colors-360' ),
					'pickFrames' => __( 'Chọn bộ ảnh xoay 360 (chọn nhiều ảnh cùng lúc)', 'vinhxd-car-colors-360' ),
					'use'        => __( 'Dùng ảnh này', 'vinhxd-car-colors-360' ),
					'useFrames'  => __( 'Dùng các ảnh đã chọn', 'vinhxd-car-colors-360' ),
					'confirmDel' => __( 'Xóa màu này?', 'vinhxd-car-colors-360' ),
					/* translators: %d: number of frames. */
					'frames'     => __( '%d ảnh', 'vinhxd-car-colors-360' ),
					/* translators: %d: maximum number of frames. */
					'tooMany'    => __( 'Tối đa %d ảnh cho mỗi màu, các ảnh dư đã bị bỏ.', 'vinhxd-car-colors-360' ),
					'confirmClr' => __( 'Xóa toàn bộ ảnh 360 của màu này?', 'vinhxd-car-colors-360' ),
				),
			)
		);
	}

	/**
	 * Colors meta box.
	 *
	 * @param WP_Post $post Car.
	 */
	public static function box_colors( $post ) {
		wp_nonce_field( self::NONCE, 'mxot_nonce' );
		$colors = MXOT_Post_Type::get_colors( $post->ID );
		?>
		<p class="description">
			<?php esc_html_e( 'Mỗi màu gồm tên, mã màu (có thể 2 tông), ảnh chính và bộ ảnh xoay 360 (nên 24 đến 36 ảnh chụp đều quanh xe). Màu nào không có bộ 360 sẽ hiện ảnh chính. Kéo thả để đổi thứ tự màu.', 'vinhxd-car-colors-360' ); ?>
		</p>
		<div id="mxot-colors-list" class="mxot-colors-list">
			<?php
			foreach ( $colors as $i => $color ) {
				self::color_row( $i, $color );
			}
			?>
		</div>
		<p>
			<button type="button" class="button button-primary" id="mxot-add-color"><?php esc_html_e( '+ Thêm màu', 'vinhxd-car-colors-360' ); ?></button>
		</p>
		<script type="text/html" id="tmpl-mxot-color-row">
			<?php self::color_row( '__i__', array() ); ?>
		</script>
		<?php
	}

	/**
	 * One color row.
	 *
	 * @param int|string $i     Index.
	 * @param array      $color Color data.
	 */
	private static function color_row( $i, $color ) {
		$color  = wp_parse_args(
			$color,
			array(
				'name'   => '',
				'hex'    => '#ffffff',
				'hex2'   => '',
				'image'  => 0,
				'frames' => array(),
				'note'   => '',
			)
		);
		$base   = 'mxot_colors[' . $i . ']';
		$frames = array_map( 'absint', (array) $color['frames'] );
		$img    = $color['image'] ? wp_get_attachment_image_url( $color['image'], 'thumbnail' ) : '';
		$bg     = $color['hex2'] ? 'linear-gradient(135deg,' . $color['hex'] . ' 50%,' . $color['hex2'] . ' 50%)' : $color['hex'];
		?>
		<div class="mxot-color" data-index="<?php echo esc_attr( $i ); ?>">
			<div class="mxot-color__head">
				<span class="mxot-color__handle dashicons dashicons-menu" title="<?php esc_attr_e( 'Kéo để đổi thứ tự', 'vinhxd-car-colors-360' ); ?>"></span>
				<span class="mxot-color__dot" style="background:<?php echo esc_attr( $bg ); ?>"></span>
				<strong class="mxot-color__title"><?php echo $color['name'] ? esc_html( $color['name'] ) : esc_html__( 'Màu mới', 'vinhxd-car-colors-360' ); ?></strong>
				<span class="mxot-color__count"></span>
				<button type="button" class="button-link mxot-color__toggle" aria-expanded="true"><?php esc_html_e( 'Thu gọn', 'vinhxd-car-colors-360' ); ?></button>
				<button type="button" class="button-link button-link-delete mxot-color__remove"><?php esc_html_e( 'Xóa', 'vinhxd-car-colors-360' ); ?></button>
			</div>
			<div class="mxot-color__body">
				<div class="mxot-grid">
					<p>
						<label><?php esc_html_e( 'Tên màu', 'vinhxd-car-colors-360' ); ?><br>
						<input type="text" class="widefat mxot-f-name" data-field="name" name="<?php echo esc_attr( $base ); ?>[name]" value="<?php echo esc_attr( $color['name'] ); ?>" placeholder="<?php esc_attr_e( 'VD: Trắng Ngọc Trai', 'vinhxd-car-colors-360' ); ?>"></label>
					</p>
					<p>
						<label><?php esc_html_e( 'Ghi chú giá (tùy chọn)', 'vinhxd-car-colors-360' ); ?><br>
						<input type="text" class="widefat" data-field="note" name="<?php echo esc_attr( $base ); ?>[note]" value="<?php echo esc_attr( $color['note'] ); ?>" placeholder="<?php esc_attr_e( 'VD: +8 triệu', 'vinhxd-car-colors-360' ); ?>"></label>
					</p>
					<p class="mxot-hex">
						<span><?php esc_html_e( 'Mã màu', 'vinhxd-car-colors-360' ); ?></span><br>
						<input type="text" class="mxot-picker mxot-f-hex" data-field="hex" name="<?php echo esc_attr( $base ); ?>[hex]" value="<?php echo esc_attr( $color['hex'] ); ?>">
					</p>
					<p class="mxot-hex">
						<span><?php esc_html_e( 'Màu thứ 2 (xe 2 tông, để trống nếu 1 màu)', 'vinhxd-car-colors-360' ); ?></span><br>
						<input type="text" class="mxot-picker mxot-f-hex2" data-field="hex2" name="<?php echo esc_attr( $base ); ?>[hex2]" value="<?php echo esc_attr( $color['hex2'] ); ?>">
					</p>
				</div>
				<div class="mxot-media">
					<div class="mxot-media__main">
						<span class="mxot-label"><?php esc_html_e( 'Ảnh chính', 'vinhxd-car-colors-360' ); ?></span>
						<div class="mxot-thumb">
							<?php if ( $img ) : ?>
								<img src="<?php echo esc_url( $img ); ?>" alt="">
							<?php endif; ?>
						</div>
						<input type="hidden" class="mxot-f-image" data-field="image" name="<?php echo esc_attr( $base ); ?>[image]" value="<?php echo esc_attr( $color['image'] ? $color['image'] : '' ); ?>">
						<button type="button" class="button mxot-pick-image"><?php esc_html_e( 'Chọn ảnh', 'vinhxd-car-colors-360' ); ?></button>
						<button type="button" class="button-link button-link-delete mxot-clear-image"><?php esc_html_e( 'Bỏ', 'vinhxd-car-colors-360' ); ?></button>
						<p class="description"><?php esc_html_e( 'Để trống thì dùng ảnh 360 đầu tiên.', 'vinhxd-car-colors-360' ); ?></p>
					</div>
					<div class="mxot-media__frames">
						<span class="mxot-label"><?php esc_html_e( 'Bộ ảnh xoay 360', 'vinhxd-car-colors-360' ); ?> <em class="mxot-frames-count"></em></span>
						<ul class="mxot-frames">
							<?php
							foreach ( $frames as $fid ) {
								$thumb = wp_get_attachment_image_url( $fid, 'thumbnail' );
								$file  = basename( (string) get_attached_file( $fid ) );
								if ( ! $thumb ) {
									continue;
								}
								echo '<li data-id="' . esc_attr( $fid ) . '" data-file="' . esc_attr( $file ) . '"><img src="' . esc_url( $thumb ) . '" alt=""><button type="button" class="mxot-frame-x" aria-label="' . esc_attr__( 'Bỏ ảnh', 'vinhxd-car-colors-360' ) . '">&times;</button></li>';
							}
							?>
						</ul>
						<input type="hidden" class="mxot-f-frames" data-field="frames" name="<?php echo esc_attr( $base ); ?>[frames]" value="<?php echo esc_attr( implode( ',', $frames ) ); ?>">
						<button type="button" class="button mxot-pick-frames"><?php esc_html_e( 'Tải lên / chọn nhiều ảnh', 'vinhxd-car-colors-360' ); ?></button>
						<button type="button" class="button mxot-sort-frames"><?php esc_html_e( 'Xếp theo tên file', 'vinhxd-car-colors-360' ); ?></button>
						<button type="button" class="button mxot-reverse-frames"><?php esc_html_e( 'Đảo chiều', 'vinhxd-car-colors-360' ); ?></button>
						<button type="button" class="button-link button-link-delete mxot-clear-frames"><?php esc_html_e( 'Xóa hết', 'vinhxd-car-colors-360' ); ?></button>
						<p class="description"><?php esc_html_e( 'Ảnh tự xếp theo tên file khi chọn (01.jpg, 02.jpg...). Kéo thả để chỉnh tay.', 'vinhxd-car-colors-360' ); ?></p>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Display options meta box.
	 *
	 * @param WP_Post $post Car.
	 */
	public static function box_options( $post ) {
		$o      = MXOT_Post_Type::get_options( $post->ID );
		$yes_no = array(
			'yes' => __( 'Có', 'vinhxd-car-colors-360' ),
			'no'  => __( 'Không', 'vinhxd-car-colors-360' ),
		);
		$fields = array(
			'shape'      => array(
				'label'   => __( 'Kiểu ô màu', 'vinhxd-car-colors-360' ),
				'choices' => array(
					'circle'  => __( 'Tròn', 'vinhxd-car-colors-360' ),
					'rounded' => __( 'Vuông bo góc', 'vinhxd-car-colors-360' ),
					'square'  => __( 'Vuông', 'vinhxd-car-colors-360' ),
				),
			),
			'show_label' => array(
				'label'   => __( 'Hiện tên màu', 'vinhxd-car-colors-360' ),
				'choices' => $yes_no,
			),
			'autoplay'   => array(
				'label'   => __( 'Tự xoay khi tải xong', 'vinhxd-car-colors-360' ),
				'choices' => $yes_no,
			),
			'reverse'    => array(
				'label'   => __( 'Đảo chiều kéo', 'vinhxd-car-colors-360' ),
				'choices' => $yes_no,
			),
			'zoom'       => array(
				'label'   => __( 'Nút phóng to', 'vinhxd-car-colors-360' ),
				'choices' => $yes_no,
			),
			'fullscreen' => array(
				'label'   => __( 'Nút toàn màn hình', 'vinhxd-car-colors-360' ),
				'choices' => $yes_no,
			),
		);
		echo '<div class="mxot-options">';
		foreach ( $fields as $key => $f ) {
			echo '<p><label for="mxot-opt-' . esc_attr( $key ) . '">' . esc_html( $f['label'] ) . '</label><br><select id="mxot-opt-' . esc_attr( $key ) . '" name="mxot_options[' . esc_attr( $key ) . ']">';
			foreach ( $f['choices'] as $val => $text ) {
				echo '<option value="' . esc_attr( $val ) . '"' . selected( $o[ $key ], $val, false ) . '>' . esc_html( $text ) . '</option>';
			}
			echo '</select></p>';
		}
		?>
		<p><label for="mxot-opt-size"><?php esc_html_e( 'Cỡ ô màu (px)', 'vinhxd-car-colors-360' ); ?></label><br>
			<input type="number" min="20" max="80" id="mxot-opt-size" name="mxot_options[size]" value="<?php echo esc_attr( $o['size'] ); ?>" class="small-text"></p>
		<p><label for="mxot-opt-speed"><?php esc_html_e( 'Tốc độ tự xoay (ảnh/giây)', 'vinhxd-car-colors-360' ); ?></label><br>
			<input type="number" min="1" max="30" id="mxot-opt-speed" name="mxot_options[speed]" value="<?php echo esc_attr( $o['speed'] ); ?>" class="small-text"></p>
		<p><label for="mxot-opt-default"><?php esc_html_e( 'Màu hiện đầu tiên (số thứ tự, 1 là màu đầu)', 'vinhxd-car-colors-360' ); ?></label><br>
			<input type="number" min="1" id="mxot-opt-default" name="mxot_options[default]" value="<?php echo esc_attr( $o['default'] + 1 ); ?>" class="small-text"></p>
		<p><label for="mxot-opt-image_size"><?php esc_html_e( 'Cỡ ảnh dùng để hiển thị', 'vinhxd-car-colors-360' ); ?></label><br>
			<select id="mxot-opt-image_size" name="mxot_options[image_size]">
				<?php foreach ( MXOT_Post_Type::image_sizes() as $size ) : ?>
					<option value="<?php echo esc_attr( $size ); ?>" <?php selected( $o['image_size'], $size ); ?>><?php echo esc_html( $size ); ?></option>
				<?php endforeach; ?>
			</select></p>
		<?php
		echo '</div>';
	}

	/**
	 * Usage meta box.
	 *
	 * @param WP_Post $post Car.
	 */
	public static function box_usage( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Lưu xe trước, shortcode sẽ hiện ở đây.', 'vinhxd-car-colors-360' ) . '</p>';
			return;
		}
		$code = '[mau_xe_o_to id="' . absint( $post->ID ) . '"]';
		?>
		<p><input type="text" readonly class="widefat code mxot-code" value="<?php echo esc_attr( $code ); ?>" onfocus="this.select()"></p>
		<p class="description"><?php esc_html_e( 'Dán shortcode vào trang, hoặc dùng block "Màu Xe Ô Tô" trong Gutenberg, hoặc widget "Màu Xe Ô Tô" trong Elementor.', 'vinhxd-car-colors-360' ); ?></p>
		<p class="description"><?php esc_html_e( 'Shortcode nhận thêm: shape="circle|rounded|square", size="40", label="yes|no", autoplay="yes|no".', 'vinhxd-car-colors-360' ); ?></p>
		<?php
	}

	/**
	 * Save colors and options.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function save( $post_id ) {
		if ( ! isset( $_POST['mxot_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mxot_nonce'] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$colors_raw = isset( $_POST['mxot_colors'] ) && is_array( $_POST['mxot_colors'] ) ? map_deep( wp_unslash( $_POST['mxot_colors'] ), 'sanitize_text_field' ) : array();
		$colors     = MXOT_Post_Type::sanitize_colors( array_values( $colors_raw ) );
		update_post_meta( $post_id, MXOT_Post_Type::META_COLORS, $colors );

		$opts_raw = isset( $_POST['mxot_options'] ) && is_array( $_POST['mxot_options'] ) ? map_deep( wp_unslash( $_POST['mxot_options'] ), 'sanitize_text_field' ) : array();
		if ( isset( $opts_raw['default'] ) ) {
			$opts_raw['default'] = max( 0, absint( $opts_raw['default'] ) - 1 );
		}
		$opts = MXOT_Post_Type::sanitize_options( $opts_raw );
		if ( $opts['default'] >= count( $colors ) ) {
			$opts['default'] = 0;
		}
		update_post_meta( $post_id, MXOT_Post_Type::META_OPTS, $opts );
	}

	/**
	 * List table columns.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['mxot_colors']    = __( 'Màu', 'vinhxd-car-colors-360' );
				$new['mxot_shortcode'] = __( 'Shortcode', 'vinhxd-car-colors-360' );
			}
		}
		return $new;
	}

	/**
	 * List table column content.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Post ID.
	 */
	public static function column_content( $col, $post_id ) {
		if ( 'mxot_shortcode' === $col ) {
			echo '<input type="text" readonly class="code mxot-code" onfocus="this.select()" value="' . esc_attr( '[mau_xe_o_to id="' . absint( $post_id ) . '"]' ) . '">';
		} elseif ( 'mxot_colors' === $col ) {
			foreach ( MXOT_Post_Type::get_colors( $post_id ) as $c ) {
				$bg = $c['hex2'] ? 'linear-gradient(135deg,' . $c['hex'] . ' 50%,' . $c['hex2'] . ' 50%)' : $c['hex'];
				$t  = $c['name'] . ( $c['frames'] ? ' (360)' : '' );
				echo '<span class="mxot-color__dot" title="' . esc_attr( $t ) . '" style="background:' . esc_attr( $bg ) . '"></span>';
			}
		}
	}
}

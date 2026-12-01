<?php
/**
 * Elementor widget (loaded only when Elementor is active).
 *
 * @package MauXeOTo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Màu Xe Ô Tô" Elementor widget.
 */
class MXOT_Elementor_Widget extends \Elementor\Widget_Base {

	/**
	 * Widget slug.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'mau_xe_o_to';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Màu Xe Ô Tô', 'vinhxd-car-colors-360' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-image-rollover';
	}

	/**
	 * Widget categories.
	 *
	 * @return string[]
	 */
	public function get_categories() {
		return array( 'general' );
	}

	/**
	 * Search keywords.
	 *
	 * @return string[]
	 */
	public function get_keywords() {
		return array( 'màu xe', 'mau xe', '360', 'car', 'color', 'ô tô' );
	}

	/**
	 * Scripts this widget needs.
	 *
	 * @return string[]
	 */
	public function get_script_depends() {
		return array( 'mxot-viewer' );
	}

	/**
	 * Styles this widget needs.
	 *
	 * @return string[]
	 */
	public function get_style_depends() {
		return array( 'mxot-viewer' );
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$inherit = array( '' => __( 'Theo cài đặt của xe', 'vinhxd-car-colors-360' ) );
		$yes_no  = $inherit + array(
			'yes' => __( 'Có', 'vinhxd-car-colors-360' ),
			'no'  => __( 'Không', 'vinhxd-car-colors-360' ),
		);

		$this->start_controls_section( 'mxot_section', array( 'label' => __( 'Màu Xe Ô Tô', 'vinhxd-car-colors-360' ) ) );
		$this->add_control(
			'car_id',
			array(
				'label'   => __( 'Xe', 'vinhxd-car-colors-360' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array( '' => __( '— Chọn xe —', 'vinhxd-car-colors-360' ) ) + MXOT_Post_Type::car_choices(),
				'default' => '',
			)
		);
		$this->add_control(
			'shape',
			array(
				'label'   => __( 'Kiểu ô màu', 'vinhxd-car-colors-360' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $inherit + array(
					'circle'  => __( 'Tròn', 'vinhxd-car-colors-360' ),
					'rounded' => __( 'Vuông bo góc', 'vinhxd-car-colors-360' ),
					'square'  => __( 'Vuông', 'vinhxd-car-colors-360' ),
				),
				'default' => '',
			)
		);
		$this->add_control(
			'size',
			array(
				'label'       => __( 'Cỡ ô màu (px)', 'vinhxd-car-colors-360' ),
				'type'        => \Elementor\Controls_Manager::NUMBER,
				'min'         => 20,
				'max'         => 80,
				'description' => __( 'Để trống để theo cài đặt của xe.', 'vinhxd-car-colors-360' ),
			)
		);
		$this->add_control(
			'show_label',
			array(
				'label'   => __( 'Hiện tên màu', 'vinhxd-car-colors-360' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $yes_no,
				'default' => '',
			)
		);
		$this->add_control(
			'autoplay',
			array(
				'label'   => __( 'Tự xoay', 'vinhxd-car-colors-360' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $yes_no,
				'default' => '',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Output. MXOT_Render::render() escapes everything it prints.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		echo MXOT_Render::render( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside MXOT_Render::render().
			isset( $s['car_id'] ) ? absint( $s['car_id'] ) : 0,
			array(
				'shape'      => isset( $s['shape'] ) ? sanitize_key( $s['shape'] ) : '',
				'size'       => ! empty( $s['size'] ) ? absint( $s['size'] ) : '',
				'show_label' => isset( $s['show_label'] ) ? sanitize_key( $s['show_label'] ) : '',
				'autoplay'   => isset( $s['autoplay'] ) ? sanitize_key( $s['autoplay'] ) : '',
			)
		);
	}
}

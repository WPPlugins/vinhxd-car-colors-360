<?php
/**
 * Plugin Name:       VinhXD Car Colors 360
 * Plugin URI:        https://vinhxd.com/plugin
 * Description:       Bảng chọn màu xe ô tô kèm xoay 360 độ cho từng màu. Dùng bằng shortcode, block Gutenberg hoặc widget Elementor. Không cần WooCommerce.
 * Version:           1.0.2
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Vĩnh XD
 * Author URI:        https://vinhxd.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       vinhxd-car-colors-360
 *
 * @package MauXeOTo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MXOT_VERSION', '1.0.2' );
define( 'MXOT_FILE', __FILE__ );
define( 'MXOT_DIR', plugin_dir_path( __FILE__ ) );
define( 'MXOT_URL', plugin_dir_url( __FILE__ ) );
define( 'MXOT_MAX_FRAMES', 72 );

require_once MXOT_DIR . 'includes/class-mxot-post-type.php';
require_once MXOT_DIR . 'includes/class-mxot-admin.php';
require_once MXOT_DIR . 'includes/class-mxot-render.php';
require_once MXOT_DIR . 'includes/class-mxot-block.php';

MXOT_Post_Type::init();
MXOT_Admin::init();
MXOT_Render::init();
MXOT_Block::init();

/**
 * Load the Elementor widget only when Elementor is active.
 *
 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
 */
function mxot_register_elementor_widget( $widgets_manager ) {
	require_once MXOT_DIR . 'includes/class-mxot-elementor-widget.php';
	$widgets_manager->register( new MXOT_Elementor_Widget() );
}
add_action( 'elementor/widgets/register', 'mxot_register_elementor_widget' );

/**
 * Flush rewrite rules on activation so the car post type works right away.
 */
function mxot_activate() {
	MXOT_Post_Type::register();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'mxot_activate' );

/**
 * Clean rewrite rules on deactivation.
 */
function mxot_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'mxot_deactivate' );

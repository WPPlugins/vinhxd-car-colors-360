<?php
/**
 * Block editor script dependencies.
 *
 * @package MauXeOTo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-data', 'wp-core-data', 'wp-i18n' ),
	'version'      => '1.0.2',
);

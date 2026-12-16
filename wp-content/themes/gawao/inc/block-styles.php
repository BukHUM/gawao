<?php
/**
 * Custom Block Styles for Gawao Theme
 *
 * @package Gawao
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register curated block styles for core Gutenberg blocks.
 */
function gawao_register_block_styles() {
	if ( ! function_exists( 'register_block_style' ) ) {
		return;
	}

	register_block_style(
		'core/quote',
		array(
			'name'  => 'gawao-callout',
			'label' => esc_html__( 'Accent Callout', 'gawao' ),
		)
	);

	register_block_style(
		'core/code',
		array(
			'name'  => 'gawao-light-code',
			'label' => esc_html__( 'Clean Light', 'gawao' ),
		)
	);

	register_block_style(
		'core/button',
		array(
			'name'  => 'gawao-pill-outline',
			'label' => esc_html__( 'Pill Outline', 'gawao' ),
		)
	);
}
add_action( 'init', 'gawao_register_block_styles' );

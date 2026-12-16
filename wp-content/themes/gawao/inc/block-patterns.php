<?php
/**
 * Custom Block Patterns for Gawao Theme
 *
 * @package Gawao
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Gawao block pattern category and editorial patterns.
 */
function gawao_register_block_patterns() {
	if ( function_exists( 'register_block_pattern_category' ) ) {
		register_block_pattern_category(
			'gawao',
			array(
				'label' => esc_html__( 'Gawao Editorial', 'gawao' ),
			)
		);
	}

	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern(
		'gawao/key-takeaways',
		array(
			'title'       => esc_html__( 'Key Takeaways Box', 'gawao' ),
			'description' => esc_html__( 'A clean summary callout box for highlighting main article points.', 'gawao' ),
			'categories'  => array( 'gawao', 'text' ),
			'content'     => '<!-- wp:group {"className":"gawao-pattern-callout","layout":{"type":"constrained"}} -->
<div class="wp-block-group gawao-pattern-callout"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__( 'Key Takeaways', 'gawao' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>' . esc_html__( 'Summarize the most important insight from your article here.', 'gawao' ) . '</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>' . esc_html__( 'Highlight practical steps or key takeaways for busy readers.', 'gawao' ) . '</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>' . esc_html__( 'Keep each bullet concise and scannable.', 'gawao' ) . '</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group -->',
		)
	);

	register_block_pattern(
		'gawao/pros-cons',
		array(
			'title'       => esc_html__( 'Pros and Cons Comparison', 'gawao' ),
			'description' => esc_html__( 'Two-column comparison layout ideal for product reviews and guides.', 'gawao' ),
			'categories'  => array( 'gawao', 'columns' ),
			'content'     => '<!-- wp:columns {"className":"gawao-pattern-pros-cons"} -->
<div class="wp-block-columns gawao-pattern-pros-cons"><!-- wp:column {"className":"gawao-pros-col"} -->
<div class="wp-block-column gawao-pros-col"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__( 'Pros', 'gawao' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>' . esc_html__( 'Fast performance and clean layout', 'gawao' ) . '</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>' . esc_html__( 'Easy to configure and customize', 'gawao' ) . '</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column -->

<!-- wp:column {"className":"gawao-cons-col"} -->
<div class="wp-block-column gawao-cons-col"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__( 'Cons', 'gawao' ) . '</h3>
<!-- /wp:heading -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>' . esc_html__( 'Note any trade-offs or limitations here', 'gawao' ) . '</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>' . esc_html__( 'Mention who might need an alternative', 'gawao' ) . '</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:column --></div>
<!-- /wp:columns -->',
		)
	);
}
add_action( 'init', 'gawao_register_block_patterns' );

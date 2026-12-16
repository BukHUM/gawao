<?php
/**
 * Article Options – Carbon Fields meta box for single posts
 * Tabs: Product Review Box, Pros & Cons, Comparison Table, Newsletter
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Carbon Fields container ID for Article Options.
 * Carbon adds prefix 'carbon_fields_container_' so the actual id used for get/set is this.
 */
define( 'CHRYSOBERYL_ARTICLE_OPTIONS_CONTAINER_ID', 'carbon_fields_container_article_options' );

add_action( 'carbon_fields_register_fields', 'chrysoberyl_register_article_options' );

/**
 * Register Article Options container with Carbon Fields (post meta, tabbed).
 */
function chrysoberyl_register_article_options() {
	if ( ! class_exists( 'Carbon_Fields\Container\Container' ) || ! class_exists( 'Carbon_Fields\Field\Field' ) ) {
		return;
	}

	$container = \Carbon_Fields\Container::make( 'post_meta', 'article_options', __( 'Article Options', 'gawao' ) )
		->where( 'post_type', '=', 'post' )
		->set_context( 'normal' )
		->set_priority( 'high' );

	// Tab: Product Review Box
	$container->add_tab( __( 'Product Review Box', 'gawao' ), array(
		\Carbon_Fields\Field::make( 'checkbox', 'show_product_review', __( 'Show Product Review Box', 'gawao' ) )
			->set_help_text( __( 'Display the product review block in this article. Shortcode: [chrysoberyl_product_review] — วางในเนื้อหาโพสต์ที่ต้องการแสดงบล็อก (ไม่ต้องใส่ attribute ข้อมูลดึงจากฟิลด์ด้านล่าง)', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'image', 'product_review_image', __( 'Product Image', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'text', 'product_review_badge', __( 'Badge Text', 'gawao' ) )
			->set_default_value( __( 'Our Top Pick', 'gawao' ) )
			->set_help_text( __( 'e.g. "Our Top Pick", "Best Value"', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'text', 'product_review_title', __( 'Product Title', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'text', 'product_review_rating', __( 'Rating', 'gawao' ) )
			->set_attribute( 'placeholder', '4.8' )
			->set_help_text( __( 'e.g. 4.8 (out of 5)', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'textarea', 'product_review_description', __( 'Short Description', 'gawao' ) )
			->set_rows( 3 ),
		\Carbon_Fields\Field::make( 'text', 'product_review_cta_url', __( 'Button URL', 'gawao' ) )
			->set_attribute( 'placeholder', 'https://...' ),
		\Carbon_Fields\Field::make( 'text', 'product_review_cta_text', __( 'Button Text', 'gawao' ) )
			->set_default_value( __( 'View on Amazon', 'gawao' ) ),
	) );

	// Tab: Pros & Cons
	$container->add_tab( __( 'Pros & Cons', 'gawao' ), array(
		\Carbon_Fields\Field::make( 'checkbox', 'show_pros_cons', __( 'Show Pros & Cons', 'gawao' ) )
			->set_help_text( __( 'Display the pros and cons block. Shortcode: [chrysoberyl_pros_cons] — วางในเนื้อหาโพสต์ (ไม่ต้องใส่ attribute ใส่รายการ Pros/Cons ด้านล่าง แยกบรรทัด)', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'textarea', 'article_pros', __( 'Pros', 'gawao' ) )
			->set_rows( 5 )
			->set_help_text( __( 'One item per line.', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'textarea', 'article_cons', __( 'Cons', 'gawao' ) )
			->set_rows( 5 )
			->set_help_text( __( 'One item per line.', 'gawao' ) ),
	) );

	// Tab: Comparison Table
	$container->add_tab( __( 'Comparison Table', 'gawao' ), array(
		\Carbon_Fields\Field::make( 'checkbox', 'show_comparison_table', __( 'Show Comparison Table', 'gawao' ) )
			->set_help_text( __( 'Shortcode: [chrysoberyl_comparison_table] — วางในเนื้อหาโพสต์ (ไม่ต้องใส่ attribute กรอก Table Heading และเพิ่ม Rows ด้านล่าง)', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'text', 'comparison_heading', __( 'Table Heading', 'gawao' ) )
			->set_default_value( __( 'Compared', 'gawao' ) )
			->set_help_text( __( 'e.g. "10x Loupes Compared"', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'complex', 'comparison_rows', __( 'Rows', 'gawao' ) )
			->set_layout( 'tabbed-horizontal' )
			->add_fields( 'row', __( 'Product row', 'gawao' ), array(
				\Carbon_Fields\Field::make( 'checkbox', 'is_top_pick', __( 'Our Pick', 'gawao' ) ),
				\Carbon_Fields\Field::make( 'text', 'product_name', __( 'Product Name', 'gawao' ) ),
				\Carbon_Fields\Field::make( 'text', 'rating', __( 'Rating', 'gawao' ) )
					->set_attribute( 'placeholder', '4.8' ),
				\Carbon_Fields\Field::make( 'text', 'key_feature', __( 'Key Feature', 'gawao' ) ),
				\Carbon_Fields\Field::make( 'text', 'price', __( 'Price', 'gawao' ) )
					->set_attribute( 'placeholder', '$ or $$' ),
				\Carbon_Fields\Field::make( 'text', 'link_url', __( 'Link URL', 'gawao' ) )
					->set_attribute( 'placeholder', 'https://...' ),
				\Carbon_Fields\Field::make( 'text', 'link_text', __( 'Link Text', 'gawao' ) )
					->set_default_value( __( 'View on Amazon', 'gawao' ) ),
			) ),
	) );

	// Tab: Newsletter
	$container->add_tab( __( 'Newsletter', 'gawao' ), array(
		\Carbon_Fields\Field::make( 'checkbox', 'show_newsletter', __( 'Show Newsletter Block', 'gawao' ) )
			->set_help_text( __( 'Shortcode: [chrysoberyl_newsletter] — วางในเนื้อหาโพสต์ (ไม่ต้องใส่ attribute กำหนด Heading / Subtext / ปุ่มด้านล่าง)', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'text', 'newsletter_heading', __( 'Heading', 'gawao' ) )
			->set_default_value( __( 'Like this guide?', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'text', 'newsletter_subtext', __( 'Subtext', 'gawao' ) )
			->set_default_value( __( 'Get our free Gem ID Checklist.', 'gawao' ) ),
		\Carbon_Fields\Field::make( 'text', 'newsletter_button_text', __( 'Button Text', 'gawao' ) )
			->set_default_value( __( 'Get checklist', 'gawao' ) )
			->set_help_text( __( 'Form action can be set in Theme Settings or use a plugin.', 'gawao' ) ),
	) );
}

/**
 * Whether the current post has Article Options data (any block enabled).
 *
 * @param int|null $post_id Post ID. Default current post.
 * @return bool
 */
function chrysoberyl_has_article_options( $post_id = null ) {
	if ( ! function_exists( 'carbon_get_post_meta' ) || ! defined( 'CHRYSOBERYL_ARTICLE_OPTIONS_CONTAINER_ID' ) ) {
		return false;
	}
	$post_id = $post_id ? (int) $post_id : get_the_ID();
	if ( ! $post_id ) {
		return false;
	}
	$cid = CHRYSOBERYL_ARTICLE_OPTIONS_CONTAINER_ID;
	if ( carbon_get_post_meta( $post_id, 'show_product_review', $cid ) ) {
		return true;
	}
	if ( carbon_get_post_meta( $post_id, 'show_pros_cons', $cid ) ) {
		return true;
	}
	if ( carbon_get_post_meta( $post_id, 'show_comparison_table', $cid ) ) {
		return true;
	}
	if ( carbon_get_post_meta( $post_id, 'show_newsletter', $cid ) ) {
		return true;
	}
	return false;
}

/**
 * Get Article Options post meta (uses correct Carbon container id).
 *
 * @param int    $post_id Post ID.
 * @param string $name    Field name.
 * @return mixed
 */
function chrysoberyl_get_article_option( $post_id, $name ) {
	if ( ! function_exists( 'carbon_get_post_meta' ) || ! defined( 'CHRYSOBERYL_ARTICLE_OPTIONS_CONTAINER_ID' ) ) {
		return null;
	}
	return carbon_get_post_meta( (int) $post_id, $name, CHRYSOBERYL_ARTICLE_OPTIONS_CONTAINER_ID );
}

<?php
/**
 * Shortcodes for Chrysoberyl theme
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode [code lang="html"]...[/code] – แสดง code block พร้อมภาษา (สำหรับ Classic Editor)
 * ใช้ในโหมด Visual หรือ Text: ใส่ shortcode แล้ววางโค้ดระหว่างเปิด-ปิด
 *
 * ตัวอย่าง:
 * [code lang="html"]
 * <!DOCTYPE html>
 * <html>...</html>
 * [/code]
 *
 * ค่า lang ที่ใช้ได้: html, javascript, js, css, php, python, ruby, etc. (ตามที่ Prism รองรับ)
 */
function chrysoberyl_code_shortcode( $atts, $content = '' ) {
	$atts = shortcode_atts(
		array(
			'lang' => 'html',
		),
		$atts,
		'code'
	);
	$lang = sanitize_key( $atts['lang'] );
	// แปลง js → javascript สำหรับ Prism
	if ( 'js' === $lang ) {
		$lang = 'javascript';
	}
	// ลบ tag ที่ TinyMCE อาจใส่ (โหมด Visual) และ decode entities ที่ shortcode สร้าง
	$content = trim( strip_tags( $content ) );
	$content = preg_replace( '/<br\s*\/?>\s*/i', "\n", $content );
	if ( '' === $content ) {
		return '';
	}
	return '<pre class="language-' . esc_attr( $lang ) . '"><code class="language-' . esc_attr( $lang ) . '">' . esc_html( $content ) . '</code></pre>';
}
add_shortcode( 'code', 'chrysoberyl_code_shortcode' );

/**
 * Article Options blocks (Carbon Fields) — use in post content to place blocks.
 * [chrysoberyl_product_review] [chrysoberyl_pros_cons] [chrysoberyl_comparison_table] [chrysoberyl_newsletter]
 * Pass post ID so template parts work even when shortcode runs outside main loop (e.g. Shortcode block).
 */
function chrysoberyl_shortcode_article_block_post_id() {
	$pid = get_the_ID();
	if ( ! $pid ) {
		global $post;
		$pid = ( $post && ! empty( $post->ID ) ) ? (int) $post->ID : 0;
	}
	return $pid;
}

function chrysoberyl_shortcode_product_review( $atts ) {
	$pid = chrysoberyl_shortcode_article_block_post_id();
	if ( $pid ) {
		$GLOBALS['chrysoberyl_article_options_post_id'] = $pid;
		$GLOBALS['chrysoberyl_article_block_from_shortcode']['product_review'] = true;
	}
	ob_start();
	get_template_part( 'template-parts/article-product-review' );
	$out = ob_get_clean();
	if ( isset( $GLOBALS['chrysoberyl_article_block_from_shortcode']['product_review'] ) ) {
		unset( $GLOBALS['chrysoberyl_article_block_from_shortcode']['product_review'] );
	}
	if ( isset( $GLOBALS['chrysoberyl_article_options_post_id'] ) ) {
		unset( $GLOBALS['chrysoberyl_article_options_post_id'] );
	}
	if ( trim( $out ) === '' ) {
		if ( ! $pid ) {
			$out = '<p class="chrysoberyl-article-block-hint text-sm text-gray-500 italic">' . esc_html__( 'Shortcode นี้ใช้ได้ในหน้าโพสต์เท่านั้น', 'gawao' ) . '</p>';
		} else {
			$out = '<p class="chrysoberyl-article-block-hint text-sm text-gray-500 italic">' . esc_html__( 'กรอกข้อมูล Product Review (รูป, ชื่อสินค้า, รีวิว ฯลฯ) ใน Article Options > Product Review Box แล้วอัปเดตโพสต์', 'gawao' ) . '</p>';
		}
	}
	return $out;
}
function chrysoberyl_shortcode_pros_cons( $atts ) {
	$pid = chrysoberyl_shortcode_article_block_post_id();
	if ( $pid ) {
		$GLOBALS['chrysoberyl_article_options_post_id'] = $pid;
		$GLOBALS['chrysoberyl_article_block_from_shortcode']['pros_cons'] = true;
	}
	ob_start();
	get_template_part( 'template-parts/article-pros-cons' );
	if ( isset( $GLOBALS['chrysoberyl_article_block_from_shortcode']['pros_cons'] ) ) {
		unset( $GLOBALS['chrysoberyl_article_block_from_shortcode']['pros_cons'] );
	}
	if ( isset( $GLOBALS['chrysoberyl_article_options_post_id'] ) ) {
		unset( $GLOBALS['chrysoberyl_article_options_post_id'] );
	}
	return ob_get_clean();
}
function chrysoberyl_shortcode_comparison_table( $atts ) {
	$pid = chrysoberyl_shortcode_article_block_post_id();
	if ( $pid ) {
		$GLOBALS['chrysoberyl_article_options_post_id'] = $pid;
		$GLOBALS['chrysoberyl_article_block_from_shortcode']['comparison_table'] = true;
	}
	ob_start();
	get_template_part( 'template-parts/article-comparison-table' );
	if ( isset( $GLOBALS['chrysoberyl_article_block_from_shortcode']['comparison_table'] ) ) {
		unset( $GLOBALS['chrysoberyl_article_block_from_shortcode']['comparison_table'] );
	}
	if ( isset( $GLOBALS['chrysoberyl_article_options_post_id'] ) ) {
		unset( $GLOBALS['chrysoberyl_article_options_post_id'] );
	}
	return ob_get_clean();
}
function chrysoberyl_shortcode_newsletter( $atts ) {
	$pid = chrysoberyl_shortcode_article_block_post_id();
	if ( $pid ) {
		$GLOBALS['chrysoberyl_article_options_post_id'] = $pid;
		$GLOBALS['chrysoberyl_article_block_from_shortcode']['newsletter'] = true;
	}
	ob_start();
	get_template_part( 'template-parts/article-newsletter-inline' );
	if ( isset( $GLOBALS['chrysoberyl_article_block_from_shortcode']['newsletter'] ) ) {
		unset( $GLOBALS['chrysoberyl_article_block_from_shortcode']['newsletter'] );
	}
	if ( isset( $GLOBALS['chrysoberyl_article_options_post_id'] ) ) {
		unset( $GLOBALS['chrysoberyl_article_options_post_id'] );
	}
	return ob_get_clean();
}
add_shortcode( 'chrysoberyl_product_review', 'chrysoberyl_shortcode_product_review' );
add_shortcode( 'chrysoberyl_pros_cons', 'chrysoberyl_shortcode_pros_cons' );
add_shortcode( 'chrysoberyl_comparison_table', 'chrysoberyl_shortcode_comparison_table' );
add_shortcode( 'chrysoberyl_newsletter', 'chrysoberyl_shortcode_newsletter' );

/**
 * Shortcode [chrysoberyl_buy_amazon url="..." title="..."] — ลิงค์ affiliate ไปซื้อของที่ Amazon
 * ใช้แทรกในเนื้อหาได้ทุกที่ แสดงเป็นปุ่ม/ลิงค์ CTA น่าคลิก
 */
function chrysoberyl_shortcode_buy_amazon( $atts ) {
	$atts = shortcode_atts(
		array(
			'url'   => '',
			'title' => __( 'ซื้อที่ Amazon', 'gawao' ),
		),
		$atts,
		'chrysoberyl_buy_amazon'
	);
	$url   = esc_url_raw( $atts['url'] );
	$title = sanitize_text_field( html_entity_decode( $atts['title'], ENT_QUOTES, 'UTF-8' ) ) ?: __( 'ซื้อที่ Amazon', 'gawao' );
	if ( ! $url ) {
		return '<p class="chrysoberyl-article-block-hint text-sm text-gray-500 italic">' . esc_html__( 'กรุณาระบุ url ใน shortcode [chrysoberyl_buy_amazon]', 'gawao' ) . '</p>';
	}
	return sprintf(
		'<div class="chrysoberyl-buy-amazon-wrap my-6"><a href="%1$s" target="_blank" rel="noopener sponsored nofollow" class="chrysoberyl-buy-amazon-cta">%2$s <i class="fas fa-external-link-alt opacity-80 text-sm ml-1" aria-hidden="true"></i></a></div>',
		esc_url( $url ),
		esc_html( $title )
	);
}
add_shortcode( 'chrysoberyl_buy_amazon', 'chrysoberyl_shortcode_buy_amazon' );

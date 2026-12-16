<?php
/**
 * Template part: Article inline Newsletter block (from Article Options)
 *
 * @package Chrysoberyl
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'chrysoberyl_get_article_option' ) ) {
	return;
}

$post_id = isset( $GLOBALS['chrysoberyl_article_options_post_id'] ) ? (int) $GLOBALS['chrysoberyl_article_options_post_id'] : get_the_ID();
if ( ! $post_id ) {
	return;
}

$from_shortcode = ! empty( $GLOBALS['chrysoberyl_article_block_from_shortcode']['newsletter'] );
if ( ! $from_shortcode && ! chrysoberyl_get_article_option( $post_id, 'show_newsletter' ) ) {
	return;
}
if ( ! empty( $GLOBALS['chrysoberyl_article_block_shown']['newsletter'] ) ) {
	return;
}
$GLOBALS['chrysoberyl_article_block_shown']['newsletter'] = true;

$heading = chrysoberyl_get_article_option( $post_id, 'newsletter_heading' ) ?: __( 'Like this guide?', 'gawao' );
$subtext = chrysoberyl_get_article_option( $post_id, 'newsletter_subtext' ) ?: __( 'Get our free Gem ID Checklist.', 'gawao' );
$button_text = chrysoberyl_get_article_option( $post_id, 'newsletter_button_text' ) ?: __( 'Get checklist', 'gawao' );

// Form action: allow theme option or use # (handled by JS/newsletter plugin)
$form_action = get_option( 'chrysoberyl_newsletter_form_action', '#' );
?>

<aside class="chrysoberyl-newsletter-inline my-8 p-6 rounded-r-xl bg-slate-50 border-l-4 border-accent" aria-labelledby="newsletter-inline-heading">
	<h3 id="newsletter-inline-heading" class="font-serif font-bold text-lg text-gray-900 mb-2"><?php echo esc_html( $heading ); ?></h3>
	<p class="text-sm text-slate-600 mb-4"><?php echo esc_html( $subtext ); ?></p>
	<form class="flex flex-col sm:flex-row gap-2 chrysoberyl-newsletter-inline-form" action="<?php echo esc_url( $form_action ); ?>" method="post" aria-label="<?php esc_attr_e( 'Newsletter signup', 'gawao' ); ?>">
		<label for="newsletter-inline-email-<?php echo esc_attr( (string) $post_id ); ?>" class="sr-only"><?php esc_html_e( 'Email', 'gawao' ); ?></label>
		<input type="email" id="newsletter-inline-email-<?php echo esc_attr( (string) $post_id ); ?>" name="email" placeholder="<?php esc_attr_e( 'Your email', 'gawao' ); ?>" required class="flex-1 min-w-0 px-3 py-2.5 rounded-lg border border-slate-200 bg-white text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent text-sm">
		<button type="submit" class="px-4 py-2.5 rounded-lg bg-accent text-white font-bold text-sm hover:opacity-90 transition shrink-0"><?php echo esc_html( $button_text ); ?></button>
	</form>
</aside>

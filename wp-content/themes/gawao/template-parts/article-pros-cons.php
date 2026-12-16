<?php
/**
 * Template part: Article Pros & Cons (from Article Options)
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

$from_shortcode = ! empty( $GLOBALS['chrysoberyl_article_block_from_shortcode']['pros_cons'] );
if ( ! $from_shortcode && ! chrysoberyl_get_article_option( $post_id, 'show_pros_cons' ) ) {
	return;
}
if ( ! empty( $GLOBALS['chrysoberyl_article_block_shown']['pros_cons'] ) ) {
	return;
}
$GLOBALS['chrysoberyl_article_block_shown']['pros_cons'] = true;

$pros_raw = chrysoberyl_get_article_option( $post_id, 'article_pros' );
$cons_raw = chrysoberyl_get_article_option( $post_id, 'article_cons' );

$pros = array_filter( array_map( 'trim', explode( "\n", (string) $pros_raw ) ) );
$cons = array_filter( array_map( 'trim', explode( "\n", (string) $cons_raw ) ) );

if ( empty( $pros ) && empty( $cons ) ) {
	return;
}
?>

<section class="chrysoberyl-pros-cons-box my-8 rounded-xl border border-slate-200 overflow-hidden" aria-labelledby="pros-cons-heading">
	<h2 id="pros-cons-heading" class="sr-only"><?php esc_html_e( 'Pros and cons', 'gawao' ); ?></h2>
	<div class="grid grid-cols-1 md:grid-cols-2 divide-y md:divide-y-0 md:divide-x divide-slate-200">
		<div class="p-6 bg-green-50/70 border-b md:border-b-0 border-green-100">
			<h3 class="font-serif font-bold text-lg text-slate-800 mb-4 flex items-center gap-2">
				<i class="fas fa-check-circle text-green-600 shrink-0 w-5 h-5" aria-hidden="true"></i> <?php esc_html_e( 'Pros', 'gawao' ); ?>
			</h3>
			<ul class="space-y-2 text-sm text-slate-700">
				<?php foreach ( $pros as $item ) : ?>
					<li class="flex items-start gap-2"><i class="fas fa-check text-green-600 mt-0.5 shrink-0 w-4 h-4"></i> <?php echo esc_html( $item ); ?></li>
				<?php endforeach; ?>
				<?php if ( empty( $pros ) ) : ?>
					<li class="text-slate-500">—</li>
				<?php endif; ?>
			</ul>
		</div>
		<div class="p-6 bg-red-50/70 border-t md:border-t-0 border-red-100">
			<h3 class="font-serif font-bold text-lg text-slate-800 mb-4 flex items-center gap-2">
				<i class="fas fa-times-circle text-red-600 shrink-0 w-5 h-5" aria-hidden="true"></i> <?php esc_html_e( 'Cons', 'gawao' ); ?>
			</h3>
			<ul class="space-y-2 text-sm text-slate-700">
				<?php foreach ( $cons as $item ) : ?>
					<li class="flex items-start gap-2"><i class="fas fa-times text-red-600 mt-0.5 shrink-0 w-4 h-4"></i> <?php echo esc_html( $item ); ?></li>
				<?php endforeach; ?>
				<?php if ( empty( $cons ) ) : ?>
					<li class="text-slate-500">—</li>
				<?php endif; ?>
			</ul>
		</div>
	</div>
</section>

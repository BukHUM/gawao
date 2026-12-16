<?php
/**
 * Template part: Article Product Review Box (from Article Options)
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

$from_shortcode = ! empty( $GLOBALS['chrysoberyl_article_block_from_shortcode']['product_review'] );
// เมื่อเรียกจาก shortcode ไม่บังคับติ๊ก "Show" แสดงตามข้อมูลที่มี; เมื่อเรียกจาก theme ต้องติ๊ก Show
if ( ! $from_shortcode && ! chrysoberyl_get_article_option( $post_id, 'show_product_review' ) ) {
	return;
}
if ( ! empty( $GLOBALS['chrysoberyl_article_block_shown']['product_review'] ) ) {
	return;
}
$GLOBALS['chrysoberyl_article_block_shown']['product_review'] = true;

$image_id = chrysoberyl_get_article_option( $post_id, 'product_review_image' );
$badge   = chrysoberyl_get_article_option( $post_id, 'product_review_badge' ) ?: __( 'Our Top Pick', 'gawao' );
$title   = chrysoberyl_get_article_option( $post_id, 'product_review_title' );
$rating  = chrysoberyl_get_article_option( $post_id, 'product_review_rating' );
$desc    = chrysoberyl_get_article_option( $post_id, 'product_review_description' );
$cta_url = chrysoberyl_get_article_option( $post_id, 'product_review_cta_url' );
$cta_text = chrysoberyl_get_article_option( $post_id, 'product_review_cta_text' ) ?: __( 'View on Amazon', 'gawao' );

$rating_num = is_numeric( $rating ) ? floatval( $rating ) : 0;
$rating_int = (int) round( $rating_num );

// เมื่อเรียกจาก shortcode: ถ้าไม่มีข้อมูลอะไรเลย ไม่ต้องแสดง
if ( $from_shortcode && ! $image_id && ! $title && ! $desc && ! $rating && ! ( $cta_url && $cta_text ) ) {
	return;
}
?>

<section class="chrysoberyl-product-review-box rounded-xl border border-slate-200 bg-white overflow-hidden shadow-card transition-shadow duration-300 hover:shadow-card-hover" aria-labelledby="product-review-heading">
	<h2 id="product-review-heading" class="sr-only"><?php esc_html_e( 'Our top pick', 'gawao' ); ?></h2>
	<div class="flex flex-col sm:flex-row sm:items-stretch">
		<div class="chrysoberyl-product-review-image-wrap sm:w-2/5 flex-shrink-0 bg-slate-100 overflow-hidden aspect-video sm:aspect-auto sm:min-h-0 min-h-[200px] relative">
			<?php if ( $image_id ) : ?>
				<?php if ( $cta_url ) : ?>
					<a href="<?php echo esc_url( $cta_url ); ?>" target="_blank" rel="noopener sponsored nofollow" class="chrysoberyl-product-review-image-link block w-full h-full cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-inset">
						<?php echo wp_get_attachment_image( $image_id, 'medium_large', false, array( 'class' => 'chrysoberyl-product-review-image w-full h-full object-cover transition-transform duration-300', 'loading' => 'lazy' ) ); ?>
					</a>
				<?php else : ?>
					<?php echo wp_get_attachment_image( $image_id, 'medium_large', false, array( 'class' => 'chrysoberyl-product-review-image w-full h-full object-cover', 'loading' => 'lazy' ) ); ?>
				<?php endif; ?>
			<?php else : ?>
				<span class="flex items-center justify-center w-full h-full text-slate-400 text-4xl min-h-[200px]" aria-hidden="true"><i class="fas fa-image"></i></span>
			<?php endif; ?>
			<?php if ( $badge ) : ?>
				<span class="chrysoberyl-product-review-badge absolute left-2 top-2 z-10 inline-block text-xs font-bold uppercase tracking-wider px-3 py-1.5 rounded bg-accent text-white shadow-sm"><?php echo esc_html( $badge ); ?></span>
			<?php endif; ?>
		</div>
		<div class="chrysoberyl-product-review-content p-4 sm:p-6 pt-3 sm:pt-4 flex flex-col justify-start">
			<?php if ( $title ) : ?>
				<h3 class="font-sans text-xl sm:text-2xl font-bold text-google-gray mb-2 leading-tight"><?php echo esc_html( $title ); ?></h3>
			<?php endif; ?>
			<?php if ( $rating ) : ?>
				<div class="flex items-center gap-2 mb-3" aria-label="<?php echo esc_attr( sprintf( __( 'Rating %s out of 5', 'gawao' ), $rating ) ); ?>">
					<span class="flex text-amber-400">
						<?php for ( $i = 0; $i < 5; $i++ ) : ?>
							<i class="fas fa-star <?php echo $i < $rating_int ? 'fill-current' : 'opacity-30'; ?> w-4 h-4"></i>
						<?php endfor; ?>
					</span>
					<span class="text-sm text-slate-500"><?php echo esc_html( $rating ); ?>/5</span>
				</div>
			<?php endif; ?>
			<?php if ( $desc ) : ?>
				<p class="text-google-gray-500 text-sm sm:text-base mb-5 leading-relaxed"><?php echo nl2br( esc_html( $desc ) ); ?></p>
			<?php endif; ?>
			<?php if ( $cta_url && $cta_text ) : ?>
				<a href="<?php echo esc_url( $cta_url ); ?>" target="_blank" rel="noopener sponsored nofollow" class="chrysoberyl-product-review-cta chrysoberyl-amazon-button inline-flex items-center justify-center gap-2 w-full sm:w-auto px-6 py-3 rounded-lg font-bold text-sm shadow-md transition-all duration-200 hover:scale-[1.02] active:scale-[0.98]">
					<?php echo esc_html( $cta_text ); ?> <i class="fas fa-shopping-cart opacity-80"></i>
				</a>
			<?php endif; ?>
		</div>
	</div>
</section>

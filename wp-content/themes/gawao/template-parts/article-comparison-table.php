<?php
/**
 * Template part: Article Comparison Table (from Article Options)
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

$from_shortcode = ! empty( $GLOBALS['chrysoberyl_article_block_from_shortcode']['comparison_table'] );
if ( ! $from_shortcode && ! chrysoberyl_get_article_option( $post_id, 'show_comparison_table' ) ) {
	return;
}
if ( ! empty( $GLOBALS['chrysoberyl_article_block_shown']['comparison_table'] ) ) {
	return;
}
$GLOBALS['chrysoberyl_article_block_shown']['comparison_table'] = true;

$heading = chrysoberyl_get_article_option( $post_id, 'comparison_heading' ) ?: __( 'Compared', 'gawao' );
$rows    = chrysoberyl_get_article_option( $post_id, 'comparison_rows' );

if ( ! is_array( $rows ) || empty( $rows ) ) {
	return;
}
?>

<section class="chrysoberyl-comparison-table my-10 rounded-xl border border-slate-200 bg-white overflow-hidden shadow-sm" aria-labelledby="comparison-heading">
	<div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
		<h2 id="comparison-heading" class="font-serif font-bold text-lg text-gray-900 flex items-center gap-2">
			<i class="fas fa-th-large text-accent w-5 h-5" aria-hidden="true"></i> <?php echo esc_html( $heading ); ?>
		</h2>
	</div>
	<div class="hidden md:block overflow-x-auto">
		<table class="w-full text-sm">
			<thead>
				<tr class="bg-slate-100 text-left text-slate-600 font-bold">
					<th class="py-3 px-4"><?php esc_html_e( 'Product', 'gawao' ); ?></th>
					<th class="py-3 px-4"><?php esc_html_e( 'Rating', 'gawao' ); ?></th>
					<th class="py-3 px-4"><?php esc_html_e( 'Key feature', 'gawao' ); ?></th>
					<th class="py-3 px-4"><?php esc_html_e( 'Price', 'gawao' ); ?></th>
					<th class="py-3 px-4 w-36"><?php esc_html_e( 'Link', 'gawao' ); ?></th>
				</tr>
			</thead>
			<tbody class="divide-y divide-slate-200">
				<?php foreach ( $rows as $row ) : ?>
					<?php
					$name   = isset( $row['product_name'] ) ? $row['product_name'] : '';
					$rating = isset( $row['rating'] ) ? $row['rating'] : '';
					$feature = isset( $row['key_feature'] ) ? $row['key_feature'] : '';
					$price   = isset( $row['price'] ) ? $row['price'] : '';
					$link_url = isset( $row['link_url'] ) ? $row['link_url'] : '';
					$link_text = isset( $row['link_text'] ) ? $row['link_text'] : __( 'View on Amazon', 'gawao' );
					$is_top  = ! empty( $row['is_top_pick'] );
					if ( ! $name ) {
						continue;
					}
					?>
					<tr class="<?php echo $is_top ? 'bg-amber-50/50 border-l-4 border-accent' : 'hover:bg-slate-50'; ?>">
						<td class="py-3 px-4 font-semibold text-gray-900"><?php echo esc_html( $name ); ?></td>
						<td class="py-3 px-4"><span class="text-amber-500">★</span> <?php echo esc_html( $rating ); ?></td>
						<td class="py-3 px-4 text-slate-600"><?php echo esc_html( $feature ); ?></td>
						<td class="py-3 px-4"><?php echo esc_html( $price ); ?></td>
						<td class="py-3 px-4">
							<?php if ( $link_url ) : ?>
								<a href="<?php echo esc_url( $link_url ); ?>" target="_blank" rel="noopener sponsored nofollow" class="chrysoberyl-amazon-button inline-flex items-center justify-center gap-1 w-full py-2 rounded font-bold text-xs"><?php echo esc_html( $link_text ); ?> <i class="fas fa-external-link-alt w-3 h-3" aria-hidden="true"></i></a>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<div class="md:hidden divide-y divide-slate-200">
		<?php foreach ( $rows as $row ) : ?>
			<?php
			$name   = isset( $row['product_name'] ) ? $row['product_name'] : '';
			$rating = isset( $row['rating'] ) ? $row['rating'] : '';
			$feature = isset( $row['key_feature'] ) ? $row['key_feature'] : '';
			$price   = isset( $row['price'] ) ? $row['price'] : '';
			$link_url = isset( $row['link_url'] ) ? $row['link_url'] : '';
			$link_text = isset( $row['link_text'] ) ? $row['link_text'] : __( 'View on Amazon', 'gawao' );
			$is_top  = ! empty( $row['is_top_pick'] );
			if ( ! $name ) {
				continue;
			}
			?>
			<div class="p-4 <?php echo $is_top ? 'bg-amber-50/50 border-l-4 border-accent' : ''; ?>">
				<div class="flex justify-between items-start gap-2 mb-2">
					<span class="font-semibold text-gray-900"><?php echo esc_html( $name ); ?></span>
					<?php if ( $is_top ) : ?>
						<span class="text-xs font-bold text-accent uppercase"><?php esc_html_e( 'Our Pick', 'gawao' ); ?></span>
					<?php endif; ?>
				</div>
				<p class="text-xs text-slate-600 mb-2"><?php echo esc_html( $feature ); ?> · <span class="text-amber-600">★</span> <?php echo esc_html( $rating ); ?> · <?php echo esc_html( $price ); ?></p>
				<?php if ( $link_url ) : ?>
					<a href="<?php echo esc_url( $link_url ); ?>" target="_blank" rel="noopener sponsored nofollow" class="chrysoberyl-amazon-button inline-flex items-center justify-center gap-1 w-full py-2.5 rounded font-bold text-sm"><?php echo esc_html( $link_text ); ?> <i class="fas fa-external-link-alt w-4 h-4" aria-hidden="true"></i></a>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</section>

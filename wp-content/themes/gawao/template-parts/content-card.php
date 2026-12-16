<?php
/**
 * Standard Post Card for Homepage, Archive, and Search grids
 *
 * @package Gawao
 * @since 1.0.0
 */

?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'gawao-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a href="<?php the_permalink(); ?>" class="gawao-card-media" tabindex="-1" aria-hidden="true">
			<?php
			the_post_thumbnail(
				'gawao-card',
				array(
					'class'    => 'gawao-card-img',
					'loading'  => 'lazy',
					'decoding' => 'async',
				)
			);
			?>
		</a>
	<?php endif; ?>

	<div class="gawao-card-body">
		<div class="gawao-card-top">
			<?php gawao_render_category_badge(); ?>
			<?php if ( is_sticky() && is_home() && ! is_paged() ) : ?>
				<span class="gawao-sticky-pill"><?php esc_html_e( 'Pinned', 'gawao' ); ?></span>
			<?php endif; ?>
		</div>

		<h2 class="gawao-card-title">
			<a href="<?php the_permalink(); ?>">
				<?php
				if ( get_the_title() ) {
					the_title();
				} else {
					echo esc_html( get_the_date() );
				}
				?>
			</a>
		</h2>

		<div class="gawao-card-excerpt">
			<?php the_excerpt(); ?>
		</div>

		<div class="gawao-meta-row gawao-card-meta">
			<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
			<?php if ( get_theme_mod( 'gawao_show_reading_time', true ) ) : ?>
				<span class="gawao-meta-dot" aria-hidden="true">&middot;</span>
				<span>
					<?php
					$gawao_rt = gawao_get_reading_time();
					printf(
						/* translators: %d: Estimated reading time in minutes. */
						esc_html( _n( '%d min read', '%d min read', $gawao_rt, 'gawao' ) ),
						absint( $gawao_rt )
					);
					?>
				</span>
			<?php endif; ?>
		</div>
	</div>
</article>

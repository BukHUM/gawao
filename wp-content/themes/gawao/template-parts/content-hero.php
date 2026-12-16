<?php
/**
 * Featured Hero Post Card
 *
 * @package Gawao
 * @since 1.0.0
 */

?>
<article id="post-<?php the_ID(); ?>" <?php post_class( 'gawao-hero-card' ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<div class="gawao-hero-media">
			<a href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php
				the_post_thumbnail(
					'gawao-hero',
					array(
						'class'         => 'gawao-hero-img',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'decoding'      => 'async',
					)
				);
				?>
			</a>
		</div>
	<?php endif; ?>

	<div class="gawao-hero-body">
		<div class="gawao-hero-kicker">
			<?php gawao_render_category_badge(); ?>
			<?php if ( is_sticky() ) : ?>
				<span class="gawao-sticky-pill"><?php esc_html_e( 'Featured', 'gawao' ); ?></span>
			<?php endif; ?>
		</div>

		<h2 class="gawao-hero-title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h2>

		<div class="gawao-hero-excerpt">
			<?php the_excerpt(); ?>
		</div>

		<div class="gawao-meta-row">
			<span class="gawao-meta-author"><?php echo esc_html( get_the_author() ); ?></span>
			<span class="gawao-meta-dot" aria-hidden="true">&middot;</span>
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

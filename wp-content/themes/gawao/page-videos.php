<?php
/**
 * Template Name: Video Hub
 * Dedicated Video Tutorials Hub page: clean hero header (no publish date),
 * automatic [gawao_video_hub] grid with category filters & Theater Lightbox.
 *
 * @package Gawao
 * @since 1.1.3
 */

get_header();
?>

<main id="main-content" class="flex-grow w-full">
	<div class="container mx-auto px-4 md:px-6 lg:px-8 max-w-[1248px] pb-20">
		<?php
		while ( have_posts() ) :
			the_post();
			$labels = function_exists( 'gawao_video_get_labels' )
				? gawao_video_get_labels()
				: array( 'heading' => 'Video Tutorials' );

			// Extract clean intro text from Excerpt or page content (stripping [gawao_video_hub] shortcode if present)
			$intro_text = '';
			if ( has_excerpt() ) {
				$intro_text = trim( wp_strip_all_tags( get_the_excerpt() ) );
			} else {
				$raw_body   = (string) get_post_field( 'post_content', get_the_ID() );
				$raw_body   = preg_replace( '/\[gawao_video_hub[^\]]*\]/i', '', $raw_body );
				$raw_body   = preg_replace( '/<!--\s*\/?wp:[^\->]*-->/', '', $raw_body );
				$intro_text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $raw_body ) ) );
			}
			?>

			<header class="gawao-vhub-hero">
				<div class="gawao-vhub-hero-kicker">
					<span class="gawao-video-yt-badge" aria-hidden="true">
						<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
					</span>
					<span><?php echo esc_html( $labels['heading'] ); ?></span>
				</div>
				<h1 class="gawao-vhub-hero-title"><?php the_title(); ?></h1>
				<?php if ( '' !== $intro_text ) : ?>
					<p class="gawao-vhub-hero-desc"><?php echo esc_html( $intro_text ); ?></p>
				<?php endif; ?>
			</header>

			<?php
			if ( function_exists( 'gawao_video_hub_shortcode' ) ) {
				echo gawao_video_hub_shortcode( array( 'per_page' => 36 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>

		<?php endwhile; ?>
	</div>
</main>

<?php
get_footer();

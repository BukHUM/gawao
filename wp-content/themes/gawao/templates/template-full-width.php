<?php
/**
 * Template Name: Full Width (No Sidebar)
 * Template Post Type: page, post
 *
 * @package Gawao
 * @since 1.0.0
 */

get_header();
?>

<main id="main-content" class="gawao-main" role="main">
	<div class="gawao-container">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'gawao-page-article gawao-full-width' ); ?>>
				<header class="gawao-single-header">
					<h1 class="gawao-single-title"><?php the_title(); ?></h1>
				</header>

				<div class="entry-content gawao-prose">
					<?php
					the_content();

					wp_link_pages(
						array(
							'before' => '<nav class="page-links" aria-label="' . esc_attr__( 'Page links', 'gawao' ) . '"><span>' . esc_html__( 'Pages:', 'gawao' ) . '</span>',
							'after'  => '</nav>',
						)
					);
					?>
				</div>
			</article>

			<?php
			if ( comments_open() || get_comments_number() ) :
				comments_template();
			endif;
			?>
		<?php endwhile; ?>
	</div>
</main>

<?php
get_footer();

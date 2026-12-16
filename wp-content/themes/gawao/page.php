<?php
/**
 * Static Page template
 *
 * @package Gawao
 * @since 1.0.0
 */

get_header();

$gawao_has_sidebar = gawao_has_active_sidebar();
?>

<main id="main-content" class="gawao-main" role="main">
	<div class="gawao-container">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<?php if ( get_theme_mod( 'gawao_show_breadcrumbs', true ) && ! is_front_page() ) : ?>
				<?php gawao_render_breadcrumbs(); ?>
			<?php endif; ?>

			<div class="gawao-layout <?php echo $gawao_has_sidebar ? 'gawao-layout--with-sidebar' : 'gawao-layout--full'; ?>">
				<div class="gawao-content-col">
					<article id="post-<?php the_ID(); ?>" <?php post_class( 'gawao-page-article' ); ?>>
						<header class="gawao-single-header">
							<h1 class="gawao-single-title"><?php the_title(); ?></h1>
						</header>

						<?php if ( has_post_thumbnail() ) : ?>
							<figure class="gawao-featured-figure">
								<?php
								the_post_thumbnail(
									'gawao-hero',
									array(
										'class'         => 'gawao-featured-img',
										'fetchpriority' => 'high',
										'loading'       => 'eager',
									)
								);
								?>
							</figure>
						<?php endif; ?>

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
				</div>

				<?php get_sidebar(); ?>
			</div>
		<?php endwhile; ?>
	</div>
</main>

<?php
get_footer();

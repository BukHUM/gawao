<?php
/**
 * Search results template
 *
 * @package Gawao
 * @since 1.0.0
 */

get_header();

$gawao_cols        = absint( get_theme_mod( 'gawao_grid_columns', 2 ) );
$gawao_has_sidebar = gawao_has_active_sidebar();
?>

<main id="main-content" class="gawao-main" role="main">
	<div class="gawao-container">
		<?php if ( get_theme_mod( 'gawao_show_breadcrumbs', true ) ) : ?>
			<?php gawao_render_breadcrumbs(); ?>
		<?php endif; ?>

		<header class="gawao-archive-header">
			<h1 class="gawao-archive-title">
				<?php
				printf(
					/* translators: %s: Search query string. */
					esc_html__( 'Search Results for: %s', 'gawao' ),
					'<span>' . esc_html( get_search_query() ) . '</span>'
				);
				?>
			</h1>
			<div class="gawao-search-page-form">
				<?php get_search_form(); ?>
			</div>
		</header>

		<div class="gawao-layout <?php echo $gawao_has_sidebar ? 'gawao-layout--with-sidebar' : 'gawao-layout--full'; ?>">
			<div class="gawao-content-col">
				<?php if ( have_posts() ) : ?>
					<div class="gawao-posts-grid gawao-grid-cols-<?php echo esc_attr( $gawao_cols ); ?>">
						<?php
						while ( have_posts() ) :
							the_post();
							get_template_part( 'template-parts/content', 'card' );
						endwhile;
						?>
					</div>

					<?php
					the_posts_pagination(
						array(
							'mid_size'  => 2,
							'prev_text' => esc_html__( 'Previous', 'gawao' ),
							'next_text' => esc_html__( 'Next', 'gawao' ),
						)
					);
					?>
				<?php else : ?>
					<?php get_template_part( 'template-parts/content', 'none' ); ?>
				<?php endif; ?>
			</div>

			<?php get_sidebar(); ?>
		</div>
	</div>
</main>

<?php
get_footer();

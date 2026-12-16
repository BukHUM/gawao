<?php
/**
 * Main fallback template (and Blog Posts Index)
 *
 * @package Gawao
 * @since 1.0.0
 */

get_header();

$gawao_cols        = absint( get_theme_mod( 'gawao_grid_columns', 2 ) );
$gawao_has_sidebar = gawao_has_active_sidebar();
$gawao_show_hero   = is_home() && ! is_paged() && (bool) get_theme_mod( 'gawao_show_hero', true );
?>

<main id="main-content" class="gawao-main" role="main">
	<div class="gawao-container">
		<?php if ( have_posts() ) : ?>
			<?php
			$gawao_post_index = 0;
			if ( $gawao_show_hero ) :
				the_post();
				$gawao_post_index++;
				get_template_part( 'template-parts/content', 'hero' );
			endif;
			?>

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
					<?php endif; ?>
				</div>

				<?php get_sidebar(); ?>
			</div>
		<?php else : ?>
			<?php get_template_part( 'template-parts/content', 'none' ); ?>
		<?php endif; ?>
	</div>
</main>

<?php
get_footer();

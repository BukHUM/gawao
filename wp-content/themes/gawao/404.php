<?php
/**
 * 404 Not Found template
 *
 * @package Gawao
 * @since 1.0.0
 */

get_header();
?>

<main id="main-content" class="gawao-main" role="main">
	<div class="gawao-container">
		<section class="gawao-404">
			<p class="gawao-404-code" aria-hidden="true">404</p>
			<h1 class="gawao-404-title"><?php esc_html_e( 'Page Not Found', 'gawao' ); ?></h1>
			<p class="gawao-404-desc"><?php esc_html_e( 'The page you are looking for may have been moved, deleted, or never existed.', 'gawao' ); ?></p>
			<div class="gawao-404-search">
				<?php get_search_form(); ?>
			</div>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="gawao-btn-primary">
				<?php esc_html_e( 'Back to Homepage', 'gawao' ); ?>
			</a>
		</section>
	</div>
</main>

<?php
get_footer();

<?php
/**
 * Template part when no posts are found
 *
 * @package Gawao
 * @since 1.0.0
 */

?>
<section class="gawao-empty-state">
	<h2><?php esc_html_e( 'Nothing Found', 'gawao' ); ?></h2>
	<?php if ( is_search() ) : ?>
		<p><?php esc_html_e( 'Sorry, no articles matched your search keywords. Please try again with different terms.', 'gawao' ); ?></p>
		<?php get_search_form(); ?>
	<?php else : ?>
		<p><?php esc_html_e( 'It looks like nothing was found at this location. Try searching for what you need.', 'gawao' ); ?></p>
		<?php get_search_form(); ?>
	<?php endif; ?>
</section>

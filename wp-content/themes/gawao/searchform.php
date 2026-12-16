<?php
/**
 * Accessible search form template
 *
 * @package Gawao
 * @since 1.0.0
 */

$gawao_unique_id = wp_unique_id( 'gawao-search-' );
?>
<form role="search" method="get" class="gawao-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $gawao_unique_id ); ?>" class="screen-reader-text">
		<?php esc_html_e( 'Search for:', 'gawao' ); ?>
	</label>
	<input
		type="search"
		id="<?php echo esc_attr( $gawao_unique_id ); ?>"
		class="gawao-search-input"
		placeholder="<?php esc_attr_e( 'Search articles&hellip;', 'gawao' ); ?>"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		name="s"
		required
	/>
	<button type="submit" class="gawao-search-submit">
		<?php echo gawao_get_icon( 'search', 'gawao-icon gawao-icon-sm' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<span><?php esc_html_e( 'Search', 'gawao' ); ?></span>
	</button>
</form>

<?php
/**
 * The sidebar containing the primary widget area
 *
 * @package Gawao
 * @since 1.0.0
 */

if ( ! gawao_has_active_sidebar() ) {
	return;
}
?>
<aside id="secondary" class="gawao-sidebar" role="complementary" aria-label="<?php esc_attr_e( 'Primary Sidebar', 'gawao' ); ?>">
	<div class="gawao-sidebar-sticky">
		<?php dynamic_sidebar( 'sidebar-1' ); ?>
	</div>
</aside>

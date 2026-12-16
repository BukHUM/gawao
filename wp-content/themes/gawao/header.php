<?php
/**
 * The header template for Gawao Theme
 *
 * @package Gawao
 * @since 1.0.0
 */

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="profile" href="https://gmpg.org/xfn/11">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link screen-reader-text" href="#main-content"><?php esc_html_e( 'Skip to content', 'gawao' ); ?></a>

<header id="masthead" class="gawao-header" role="banner">
	<div class="gawao-container gawao-header-inner">
		<div class="gawao-brand">
			<?php if ( has_custom_logo() ) : ?>
				<div class="gawao-brand-logo"><?php the_custom_logo(); ?></div>
			<?php endif; ?>

			<?php if ( ! has_custom_logo() || get_theme_mod( 'gawao_show_site_title', true ) ) : ?>
				<?php if ( is_front_page() && is_home() ) : ?>
					<h1 class="gawao-site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></h1>
				<?php else : ?>
					<p class="gawao-site-title"><a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php bloginfo( 'name' ); ?></a></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>

		<nav id="site-navigation" class="gawao-primary-nav" aria-label="<?php esc_attr_e( 'Primary Navigation', 'gawao' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'gawao-nav-list',
					'fallback_cb'    => 'gawao_primary_menu_fallback',
					'depth'          => 3,
				)
			);
			?>
		</nav>

		<div class="gawao-header-actions">
			<?php if ( get_theme_mod( 'gawao_header_search', true ) ) : ?>
				<button type="button" class="gawao-icon-btn" id="gawao-search-open" aria-label="<?php esc_attr_e( 'Open search', 'gawao' ); ?>" aria-expanded="false" aria-controls="gawao-search-modal">
					<?php echo gawao_get_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
			<?php endif; ?>

			<?php if ( get_theme_mod( 'gawao_dark_mode_enabled', true ) ) : ?>
				<button type="button" class="gawao-icon-btn" id="gawao-dark-toggle" aria-label="<?php esc_attr_e( 'Switch to dark mode', 'gawao' ); ?>" aria-pressed="false">
					<span class="gawao-icon-moon"><?php echo gawao_get_icon( 'moon' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span class="gawao-icon-sun"><?php echo gawao_get_icon( 'sun' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				</button>
			<?php endif; ?>

			<button type="button" class="gawao-icon-btn gawao-mobile-menu-btn" id="gawao-drawer-open" aria-label="<?php esc_attr_e( 'Open menu', 'gawao' ); ?>" aria-expanded="false" aria-controls="gawao-mobile-drawer">
				<?php echo gawao_get_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
	</div>
</header>

<?php if ( has_header_image() ) : ?>
	<div class="gawao-header-banner">
		<div class="gawao-container">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
				<?php the_header_image_tag( array( 'class' => 'gawao-header-banner-img' ) ); ?>
			</a>
		</div>
	</div>
<?php endif; ?>

<!-- Slide-out Mobile Navigation Drawer -->
<div id="gawao-mobile-drawer" class="gawao-drawer" aria-hidden="true" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Mobile Navigation', 'gawao' ); ?>">
	<div class="gawao-drawer-backdrop" data-drawer-close></div>
	<div class="gawao-drawer-panel">
		<div class="gawao-drawer-head">
			<span class="gawao-drawer-title"><?php bloginfo( 'name' ); ?></span>
			<button type="button" class="gawao-icon-btn" id="gawao-drawer-close" data-drawer-close aria-label="<?php esc_attr_e( 'Close menu', 'gawao' ); ?>">
				<?php echo gawao_get_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
		<nav class="gawao-drawer-nav" aria-label="<?php esc_attr_e( 'Mobile Navigation Menu', 'gawao' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'gawao-drawer-list',
					'fallback_cb'    => 'gawao_primary_menu_fallback',
					'depth'          => 3,
				)
			);
			?>
		</nav>
	</div>
</div>

<?php if ( get_theme_mod( 'gawao_header_search', true ) ) : ?>
<!-- Centered Search Modal -->
<div id="gawao-search-modal" class="gawao-search-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Search site', 'gawao' ); ?>">
	<div class="gawao-search-backdrop" data-search-close></div>
	<div class="gawao-search-box">
		<div class="gawao-search-box-head">
			<span class="gawao-search-box-title"><?php esc_html_e( 'Search Articles', 'gawao' ); ?></span>
			<button type="button" class="gawao-icon-btn" id="gawao-search-close" data-search-close aria-label="<?php esc_attr_e( 'Close search', 'gawao' ); ?>">
				<?php echo gawao_get_icon( 'close' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
		<?php get_search_form(); ?>
	</div>
</div>
<?php endif; ?>

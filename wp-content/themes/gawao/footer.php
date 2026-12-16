<?php
/**
 * The footer template for Gawao Theme
 *
 * @package Gawao
 * @since 1.0.0
 */

$has_footer_widgets = is_active_sidebar( 'footer-1' )
	|| is_active_sidebar( 'footer-2' )
	|| is_active_sidebar( 'footer-3' )
	|| is_active_sidebar( 'footer-4' );

$custom_copyright = trim( (string) get_theme_mod( 'gawao_footer_copyright', '' ) );
$logo_id          = get_theme_mod( 'custom_logo' );
$logo_url         = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
?>

<footer id="colophon" class="gawao-footer" role="contentinfo">
	<?php if ( $has_footer_widgets ) : ?>
		<div class="gawao-footer-widgets">
			<div class="gawao-container">
				<div class="gawao-footer-grid">
					<?php for ( $i = 1; $i <= 4; $i++ ) : ?>
						<?php if ( is_active_sidebar( 'footer-' . $i ) ) : ?>
							<div class="gawao-footer-col">
								<?php dynamic_sidebar( 'footer-' . $i ); ?>
							</div>
						<?php endif; ?>
					<?php endfor; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<div class="gawao-footer-bottom">
		<div class="gawao-container">
			<div class="gawao-footer-top-row">
				<div class="gawao-footer-brand">
					<?php if ( $logo_url ) : ?>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="gawao-footer-logo-link" rel="home" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
							<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" class="gawao-footer-logo-img" loading="lazy">
						</a>
					<?php else : ?>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="gawao-footer-site-name" rel="home"><?php bloginfo( 'name' ); ?></a>
					<?php endif; ?>
				</div>

				<div class="gawao-footer-copy">
					<?php
					if ( '' !== $custom_copyright ) {
						$formatted = str_replace(
							array( '{year}', '{sitename}' ),
							array( wp_date( 'Y' ), get_bloginfo( 'name' ) ),
							$custom_copyright
						);
						echo wp_kses_post( $formatted );
					} else {
						printf(
							/* translators: 1: Current year, 2: Site name. */
							esc_html__( '&copy; %1$s %2$s. All rights reserved.', 'gawao' ),
							esc_html( wp_date( 'Y' ) ),
							esc_html( get_bloginfo( 'name' ) )
						);
					}
					?>
				</div>

				<?php if ( has_nav_menu( 'footer-menu' ) ) : ?>
					<nav class="gawao-footer-nav" aria-label="<?php esc_attr_e( 'Footer Menu', 'gawao' ); ?>">
						<?php
						wp_nav_menu(
							array(
								'theme_location' => 'footer-menu',
								'container'      => false,
								'menu_class'     => 'gawao-footer-inline-menu',
								'depth'          => 1,
							)
						);
						?>
					</nav>
				<?php endif; ?>
			</div>
		</div>

		<div class="gawao-footer-divider"></div>

		<div class="gawao-container">
			<div class="gawao-footer-legal-row">
				<div class="gawao-footer-legal-left">
					<?php if ( has_nav_menu( 'footer-legal' ) ) : ?>
						<nav aria-label="<?php esc_attr_e( 'Footer Copyright Menu', 'gawao' ); ?>">
							<?php
							wp_nav_menu(
								array(
									'theme_location' => 'footer-legal',
									'container'      => false,
									'menu_class'     => 'gawao-footer-inline-menu',
									'depth'          => 1,
								)
							);
							?>
						</nav>
					<?php elseif ( get_privacy_policy_url() ) : ?>
						<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Privacy Policy', 'gawao' ); ?></a>
					<?php endif; ?>
				</div>

				<div class="gawao-footer-credit">
					<?php
					printf(
						/* translators: %s: Theme author link. */
						esc_html__( 'Theme: Gawao by %s', 'gawao' ),
						'<a href="https://gawao.com" target="_blank" rel="noopener">Gawao</a>'
					);
					?>
				</div>
			</div>
		</div>
	</div>
</footer>

<button type="button" id="gawao-back-to-top" class="gawao-back-to-top" aria-label="<?php esc_attr_e( 'Back to top', 'gawao' ); ?>">
	<?php echo gawao_get_icon( 'chevron-up' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</button>

<?php wp_footer(); ?>
</body>
</html>

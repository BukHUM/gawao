<?php
/**
 * Custom template tags and helpers for Gawao Theme
 *
 * @package Gawao
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Determine whether the primary sidebar should render on the current view.
 *
 * @return bool
 */
function gawao_has_active_sidebar() {
	if ( ! is_active_sidebar( 'sidebar-1' ) ) {
		return false;
	}
	if ( is_page_template( 'templates/template-full-width.php' ) || is_404() ) {
		return false;
	}
	if ( is_singular( 'post' ) ) {
		return (bool) get_theme_mod( 'gawao_sidebar_single', true );
	}
	if ( is_page() ) {
		return (bool) get_theme_mod( 'gawao_sidebar_page', false );
	}
	return (bool) get_theme_mod( 'gawao_sidebar_archive', true );
}

/**
 * Multi-script accurate reading time calculation (handles Latin, Thai, Lao, Khmer, CJK).
 *
 * @param int|null $post_id Optional post ID.
 * @return int Estimated minutes (minimum 1).
 */
function gawao_get_reading_time( $post_id = null ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return 1;
	}

	$text = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$text = trim( preg_replace( '/\s+/u', ' ', $text ) );
	if ( '' === $text ) {
		return 1;
	}

	// Count CJK characters (~500 chars/min)
	$cjk_count = preg_match_all( '/[\x{3040}-\x{30FF}\x{3400}-\x{4DBF}\x{4E00}-\x{9FFF}\x{AC00}-\x{D7AF}]/u', $text );
	// Count Thai/Lao/Khmer/Myanmar non-spaced script characters (~900 chars/min)
	$sea_count = preg_match_all( '/[\x{0E00}-\x{0E7F}\x{0E80}-\x{0EFF}\x{1000}-\x{109F}\x{1780}-\x{17FF}]/u', $text );
	// Remaining space-delimited words (~220 words/min)
	$latin_text = preg_replace( '/[\x{0E00}-\x{0EFF}\x{1000}-\x{109F}\x{1780}-\x{17FF}\x{3040}-\x{30FF}\x{3400}-\x{4DBF}\x{4E00}-\x{9FFF}\x{AC00}-\x{D7AF}]+/u', ' ', $text );
	$latin_text = trim( preg_replace( '/\s+/u', ' ', (string) $latin_text ) );
	$word_count = '' === $latin_text ? 0 : count( explode( ' ', $latin_text ) );

	$minutes = ( $cjk_count / 500 ) + ( $sea_count / 900 ) + ( $word_count / 220 );
	return max( 1, (int) ceil( $minutes ) );
}

/**
 * Render accessible breadcrumbs for single posts and archives.
 */
function gawao_render_breadcrumbs() {
	if ( is_front_page() || is_home() ) {
		return;
	}
	?>
	<nav class="gawao-breadcrumbs" aria-label="<?php esc_attr_e( 'Breadcrumb', 'gawao' ); ?>">
		<ol>
			<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'gawao' ); ?></a></li>
			<?php
			if ( is_single() ) {
				$cats = get_the_category();
				if ( ! empty( $cats ) ) {
					$cat = $cats[0];
					echo '<li aria-hidden="true" class="gawao-bc-sep">/</li>';
					echo '<li><a href="' . esc_url( get_category_link( $cat->term_id ) ) . '">' . esc_html( $cat->name ) . '</a></li>';
				}
				echo '<li aria-hidden="true" class="gawao-bc-sep">/</li>';
				echo '<li aria-current="page" class="gawao-bc-current">' . esc_html( get_the_title() ) . '</li>';
			} elseif ( is_category() ) {
				echo '<li aria-hidden="true" class="gawao-bc-sep">/</li>';
				echo '<li aria-current="page" class="gawao-bc-current">' . esc_html( single_cat_title( '', false ) ) . '</li>';
			} elseif ( is_tag() ) {
				echo '<li aria-hidden="true" class="gawao-bc-sep">/</li>';
				echo '<li aria-current="page" class="gawao-bc-current">#' . esc_html( single_tag_title( '', false ) ) . '</li>';
			} elseif ( is_search() ) {
				echo '<li aria-hidden="true" class="gawao-bc-sep">/</li>';
				echo '<li aria-current="page" class="gawao-bc-current">' . esc_html__( 'Search Results', 'gawao' ) . '</li>';
			} elseif ( is_archive() ) {
				echo '<li aria-hidden="true" class="gawao-bc-sep">/</li>';
				echo '<li aria-current="page" class="gawao-bc-current">' . wp_kses_post( get_the_archive_title() ) . '</li>';
			} elseif ( is_page() ) {
				$ancestors = array_reverse( get_post_ancestors( get_the_ID() ) );
				foreach ( $ancestors as $anc_id ) {
					echo '<li aria-hidden="true" class="gawao-bc-sep">/</li>';
					echo '<li><a href="' . esc_url( get_permalink( $anc_id ) ) . '">' . esc_html( get_the_title( $anc_id ) ) . '</a></li>';
				}
				echo '<li aria-hidden="true" class="gawao-bc-sep">/</li>';
				echo '<li aria-current="page" class="gawao-bc-current">' . esc_html( get_the_title() ) . '</li>';
			}
			?>
		</ol>
	</nav>
	<?php
}

/**
 * Render primary post category badge.
 *
 * @param int|null $post_id Optional post ID.
 */
function gawao_render_category_badge( $post_id = null ) {
	$cats = get_the_category( $post_id );
	if ( empty( $cats ) ) {
		return;
	}
	$cat = $cats[0];
	printf(
		'<a href="%1$s" class="gawao-cat-badge">%2$s</a>',
		esc_url( get_category_link( $cat->term_id ) ),
		esc_html( $cat->name )
	);
}

/**
 * Fallback menu when no Primary Navigation menu is assigned.
 */
function gawao_primary_menu_fallback() {
	echo '<ul class="gawao-nav-list">';
	echo '<li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'gawao' ) . '</a></li>';
	wp_list_pages(
		array(
			'title_li' => '',
			'number'   => 5,
			'depth'    => 1,
		)
	);
	echo '</ul>';
}

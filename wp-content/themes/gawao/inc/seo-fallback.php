<?php
/**
 * Lightweight SEO, OpenGraph, Twitter Card & JSON-LD Schema Fallback.
 * Automatically yields when Rank Math, Yoast SEO, or AIOSEO is active.
 *
 * @package Chrysoberyl
 * @since 1.1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check whether a dedicated SEO plugin is active.
 *
 * @return bool
 */
function chrysoberyl_has_seo_plugin() {
	return defined( 'RANK_MATH_VERSION' ) || defined( 'WPSEO_VERSION' ) || defined( 'AIOSEO_VERSION' ) || class_exists( 'The_SEO_Framework\Load' );
}

/**
 * Build a clean meta description for the current view.
 *
 * @return string
 */
function chrysoberyl_seo_get_description() {
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$raw = has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
			return wp_trim_words( preg_replace( '/\s+/', ' ', trim( $raw ) ), 28, '...' );
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$desc = term_description();
		if ( $desc ) {
			return wp_trim_words( wp_strip_all_tags( $desc ), 28, '...' );
		}
	}
	return wp_strip_all_tags( get_bloginfo( 'description' ) );
}

/**
 * Output meta description, OpenGraph, and Twitter Card tags when no SEO plugin is active.
 */
function chrysoberyl_seo_meta_tags() {
	if ( chrysoberyl_has_seo_plugin() || is_admin() ) {
		return;
	}

	$site_name = get_bloginfo( 'name' );
	$title     = wp_get_document_title();
	$desc      = chrysoberyl_seo_get_description();
	$og_type   = is_singular( 'post' ) ? 'article' : 'website';
	$url       = is_singular() ? get_permalink() : home_url( add_query_arg( array(), $GLOBALS['wp']->request ?? '' ) );
	$image_url = '';

	if ( is_singular() && has_post_thumbnail() ) {
		$image_url = get_the_post_thumbnail_url( get_queried_object_id(), 'chrysoberyl-hero' ) ?: get_the_post_thumbnail_url( get_queried_object_id(), 'large' );
	}
	if ( ! $image_url ) {
		$logo_id = get_option( 'chrysoberyl_logo', '' ) ?: get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$image_url = wp_get_attachment_image_url( $logo_id, 'large' ) ?: '';
		}
	}

	if ( $desc ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}

	echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( $url ) {
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	}
	if ( $image_url ) {
		echo '<meta property="og:image" content="' . esc_url( $image_url ) . '">' . "\n";
	}

	if ( is_singular( 'post' ) ) {
		echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( 'c' ) ) . '">' . "\n";
		echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( 'c' ) ) . '">' . "\n";
	}

	echo '<meta name="twitter:card" content="' . ( $image_url ? 'summary_large_image' : 'summary' ) . '">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( $desc ) {
		echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( $image_url ) {
		echo '<meta name="twitter:image" content="' . esc_url( $image_url ) . '">' . "\n";
	}
}
add_action( 'wp_head', 'chrysoberyl_seo_meta_tags', 2 );

/**
 * Output JSON-LD structured data (WebSite, NewsArticle, BreadcrumbList, FAQPage).
 */
function chrysoberyl_seo_json_ld() {
	if ( chrysoberyl_has_seo_plugin() || is_admin() ) {
		return;
	}

	$graph     = array();
	$site_url  = home_url( '/' );
	$site_name = get_bloginfo( 'name' );

	// 1. WebSite + SearchAction
	$graph[] = array(
		'@type'           => 'WebSite',
		'@id'             => $site_url . '#website',
		'url'             => $site_url,
		'name'            => $site_name,
		'description'     => get_bloginfo( 'description' ),
		'inLanguage'      => get_bloginfo( 'language' ),
		'potentialAction' => array(
			'@type'       => 'SearchAction',
			'target'      => $site_url . '?s={search_term_string}',
			'query-input' => 'required name=search_term_string',
		),
	);

	// 2. Single Post: NewsArticle + BreadcrumbList
	if ( is_singular( 'post' ) ) {
		$post_id    = get_queried_object_id();
		$permalink  = get_permalink( $post_id );
		$author_id  = (int) get_post_field( 'post_author', $post_id );
		$image_url  = get_the_post_thumbnail_url( $post_id, 'chrysoberyl-hero' ) ?: get_the_post_thumbnail_url( $post_id, 'large' );
		$categories = get_the_category( $post_id );
		$first_cat  = ! empty( $categories ) ? $categories[0] : null;

		$article = array(
			'@type'            => 'NewsArticle',
			'@id'              => $permalink . '#article',
			'headline'         => get_the_title( $post_id ),
			'description'      => chrysoberyl_seo_get_description(),
			'url'              => $permalink,
			'datePublished'    => get_the_date( 'c', $post_id ),
			'dateModified'     => get_the_modified_date( 'c', $post_id ),
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => $permalink,
			),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author_meta( 'display_name', $author_id ),
				'url'   => get_author_posts_url( $author_id ),
			),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => $site_name,
				'url'   => $site_url,
			),
			'inLanguage'       => get_bloginfo( 'language' ),
		);
		if ( $image_url ) {
			$article['image'] = array( $image_url );
		}
		if ( $first_cat ) {
			$article['articleSection'] = $first_cat->name;
		}
		$graph[] = $article;

		// BreadcrumbList
		$crumbs = array(
			array(
				'@type'    => 'ListItem',
				'position' => 1,
				'name'     => __( 'Home', 'gawao' ),
				'item'     => $site_url,
			),
		);
		$pos = 2;
		if ( $first_cat ) {
			$crumbs[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'name'     => $first_cat->name,
				'item'     => get_category_link( $first_cat->term_id ),
			);
		}
		$crumbs[] = array(
			'@type'    => 'ListItem',
			'position' => $pos,
			'name'     => get_the_title( $post_id ),
			'item'     => $permalink,
		);
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $crumbs,
		);
	}

	// 3. FAQPage schema on FAQ template
	if ( is_page_template( 'page-faq.php' ) ) {
		$faqs = get_posts( array(
			'post_type'      => 'chrysoberyl_faq',
			'posts_per_page' => 50,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'post_status'    => 'publish',
			'no_found_rows'  => true,
		) );
		if ( ! empty( $faqs ) ) {
			$entities = array();
			foreach ( $faqs as $faq ) {
				$entities[] = array(
					'@type'          => 'Question',
					'name'           => wp_strip_all_tags( $faq->post_title ),
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => wp_strip_all_tags( strip_shortcodes( $faq->post_content ) ),
					),
				);
			}
			$graph[] = array(
				'@type'      => 'FAQPage',
				'mainEntity' => $entities,
			);
		}
	}

	$payload = array(
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}
add_action( 'wp_head', 'chrysoberyl_seo_json_ld', 3 );

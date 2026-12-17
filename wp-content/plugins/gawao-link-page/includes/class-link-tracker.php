<?php
/**
 * Gawao Link Page — Privacy-First Cookie-Free Click Analytics & Pretty Redirects (`/go/<slug>`).
 *
 * Stores total clicks in `_gawao_link_clicks_total` (int) and rolling 30-day counts in
 * `_gawao_link_clicks_daily` (`YYYY-MM-DD => int`) with zero cookies, zero IP storage, and zero PII.
 *
 * @package Gawao_Link_Page
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Link_Tracker {

	const QUERY_VAR = 'gawao_go';

	/**
	 * Initialize hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_rewrite_rules' ), 9 );
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'init', array( __CLASS__, 'maybe_handle_early_query_redirect' ), 20 );
		add_action( 'template_redirect', array( __CLASS__, 'handle_pretty_redirect' ), 1 );

		add_action( 'wp_ajax_gawao_link_click', array( __CLASS__, 'ajax_record_click' ) );
		add_action( 'wp_ajax_nopriv_gawao_link_click', array( __CLASS__, 'ajax_record_click' ) );
	}

	/**
	 * Register `/go/<slug>` rewrite rule.
	 */
	public static function register_rewrite_rules() {
		add_rewrite_rule( '^go/([^/]+)/?$', 'index.php?' . self::QUERY_VAR . '=$matches[1]', 'top' );
	}

	/**
	 * Register `gawao_go` public query variable.
	 *
	 * @param string[] $vars Query vars.
	 * @return string[]
	 */
	public static function register_query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Build the public redirect URL for a slug or post ID.
	 * Uses `/go/<slug>` when pretty permalinks are active, or `?gawao_go=<slug>` otherwise.
	 *
	 * @param string|int $slug_or_id Slug or post ID.
	 * @return string
	 */
	public static function get_shortlink_url( $slug_or_id ) {
		$token = sanitize_title( (string) $slug_or_id );
		if ( '' === $token ) {
			return home_url( '/' );
		}

		if ( '' !== (string) get_option( 'permalink_structure' ) ) {
			return home_url( '/go/' . $token . '/' );
		}

		return add_query_arg( self::QUERY_VAR, $token, home_url( '/' ) );
	}

	/**
	 * Handle `?gawao_go=<slug_or_id>` early on `init` so it always works before permalink flush.
	 */
	public static function maybe_handle_early_query_redirect() {
		if ( is_admin() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! empty( $_GET[ self::QUERY_VAR ] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$token = sanitize_text_field( wp_unslash( $_GET[ self::QUERY_VAR ] ) );
			self::perform_redirect_for_token( $token );
		}
	}

	/**
	 * Handle `/go/<slug>` on `template_redirect` (including un-flushed `/go/<slug>` path fallback).
	 */
	public static function handle_pretty_redirect() {
		$token = (string) get_query_var( self::QUERY_VAR );

		if ( '' === $token && isset( $_SERVER['REQUEST_URI'] ) ) {
			$req_path = (string) wp_parse_url( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
			$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
			if ( '' !== $home_path && '/' !== $home_path && 0 === strpos( $req_path, $home_path ) ) {
				$req_path = '/' . ltrim( substr( $req_path, strlen( $home_path ) ), '/' );
			}
			if ( 0 === strncasecmp( $req_path, '/go/', 4 ) && preg_match( '~^/go/([^/?#]+)/?$~i', $req_path, $m ) ) {
				$token = sanitize_text_field( rawurldecode( $m[1] ) );
			}
		}

		if ( '' !== $token ) {
			self::perform_redirect_for_token( $token );
		}
	}

	/**
	 * Resolve `$token` (slug or post ID) to a published `gawao_link`, increment click count,
	 * and issue an HTTP 302 external redirect.
	 *
	 * @param string $token Slug or numeric post ID.
	 */
	private static function perform_redirect_for_token( $token ) {
		$post_id = self::resolve_link_id( $token );
		if ( ! $post_id ) {
			return;
		}

		$raw_url    = (string) get_post_meta( $post_id, '_gawao_link_url', true );
		$target_url = esc_url_raw( trim( $raw_url ), array( 'http', 'https' ) );
		if ( '' === $target_url ) {
			return;
		}

		self::record_click( $post_id );

		if ( ! headers_sent() ) {
			nocache_headers();
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}

		// External destination redirect (validated strictly for http/https scheme via esc_url_raw).
		// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
		wp_redirect( $target_url, 302, 'Gawao Link Page' );
		exit;
	}

	/**
	 * Resolve a pretty slug or numeric ID to a published `gawao_link` post ID.
	 *
	 * @param string $token Slug or ID.
	 * @return int Post ID or 0.
	 */
	public static function resolve_link_id( $token ) {
		$clean_slug = sanitize_title( $token );
		if ( '' !== $clean_slug ) {
			$by_meta = get_posts(
				array(
					'post_type'      => Gawao_Link_CPT::POST_TYPE,
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'meta_key'       => '_gawao_link_slug',
					'meta_value'     => $clean_slug,
				)
			);
			if ( ! empty( $by_meta[0] ) ) {
				return (int) $by_meta[0];
			}
		}

		if ( ctype_digit( (string) $token ) ) {
			$pid  = absint( $token );
			$post = $pid ? get_post( $pid ) : null;
			if ( $post instanceof WP_Post && Gawao_Link_CPT::POST_TYPE === $post->post_type && 'publish' === $post->post_status ) {
				return (int) $post->ID;
			}
		}

		if ( '' !== $clean_slug ) {
			$by_name = get_posts(
				array(
					'post_type'      => Gawao_Link_CPT::POST_TYPE,
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					'name'           => $clean_slug,
				)
			);
			if ( ! empty( $by_name[0] ) ) {
				return (int) $by_name[0];
			}
		}

		return 0;
	}

	/**
	 * Generate a cache-safe HMAC signature for client-side click beacons on a specific link ID.
	 *
	 * @param int $post_id Link post ID.
	 * @return string
	 */
	public static function get_click_signature( $post_id ) {
		return substr( hash_hmac( 'sha256', 'gawao_link_click:' . (int) $post_id, wp_salt( 'nonce' ) ), 0, 20 );
	}

	/**
	 * AJAX handler: `wp_ajax_gawao_link_click` / `wp_ajax_nopriv_gawao_link_click`.
	 */
	public static function ajax_record_click() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$sig     = isset( $_POST['sig'] ) ? sanitize_text_field( wp_unslash( $_POST['sig'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$nonce   = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';

		if ( $post_id <= 0 ) {
			wp_send_json_error( array( 'message' => 'Invalid link ID.' ), 400 );
		}

		$valid_sig   = '' !== $sig && hash_equals( self::get_click_signature( $post_id ), $sig );
		$valid_nonce = '' !== $nonce && wp_verify_nonce( $nonce, 'gawao_link_click' );

		if ( ! $valid_sig && ! $valid_nonce ) {
			wp_send_json_error( array( 'message' => 'Invalid click token.' ), 403 );
		}

		$post = get_post( $post_id );
		if ( ! ( $post instanceof WP_Post ) || Gawao_Link_CPT::POST_TYPE !== $post->post_type || 'publish' !== $post->post_status ) {
			wp_send_json_error( array( 'message' => 'Link not found.' ), 404 );
		}

		$total = self::record_click( $post_id );
		wp_send_json_success( array( 'clicks' => $total ) );
	}

	/**
	 * Increment `_gawao_link_clicks_total` and rolling 30-day `_gawao_link_clicks_daily`.
	 * Skips obvious automated crawlers/bots based on User-Agent header (never stores UA or IP).
	 *
	 * @param int $post_id Link post ID.
	 * @return int Updated total click count.
	 */
	public static function record_click( $post_id ) {
		$post_id = (int) $post_id;
		if ( $post_id <= 0 ) {
			return 0;
		}

		if ( isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
			$ua = strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) );
			if ( preg_match( '/(bot|crawl|spider|slurp|headless|lighthouse|gtmetrix|pingdom|uptime)/i', $ua ) ) {
				return (int) get_post_meta( $post_id, '_gawao_link_clicks_total', true );
			}
		}

		$total = (int) get_post_meta( $post_id, '_gawao_link_clicks_total', true ) + 1;
		update_post_meta( $post_id, '_gawao_link_clicks_total', $total );

		$daily = get_post_meta( $post_id, '_gawao_link_clicks_daily', true );
		if ( ! is_array( $daily ) ) {
			$daily = array();
		}

		$today           = current_time( 'Y-m-d' );
		$daily[ $today ] = isset( $daily[ $today ] ) ? ( (int) $daily[ $today ] + 1 ) : 1;

		// Prune entries older than 32 days so post meta never bloats.
		$cutoff_ts = current_time( 'timestamp' ) - ( 32 * DAY_IN_SECONDS );
		$cutoff    = gmdate( 'Y-m-d', $cutoff_ts );
		foreach ( array_keys( $daily ) as $day_key ) {
			if ( strcmp( (string) $day_key, $cutoff ) < 0 ) {
				unset( $daily[ $day_key ] );
			}
		}
		ksort( $daily );

		update_post_meta( $post_id, '_gawao_link_clicks_daily', $daily );

		return $total;
	}

	/**
	 * Compute 7-day, 30-day, and all-time total click statistics for a single link.
	 *
	 * @param int $post_id Link post ID.
	 * @return array{total:int,d7:int,d30:int}
	 */
	public static function get_click_stats( $post_id ) {
		$total = (int) get_post_meta( $post_id, '_gawao_link_clicks_total', true );
		$daily = get_post_meta( $post_id, '_gawao_link_clicks_daily', true );

		$d7  = 0;
		$d30 = 0;

		if ( is_array( $daily ) && ! empty( $daily ) ) {
			$now_ts = current_time( 'timestamp' );
			$cut_7  = gmdate( 'Y-m-d', $now_ts - ( 6 * DAY_IN_SECONDS ) );
			$cut_30 = gmdate( 'Y-m-d', $now_ts - ( 29 * DAY_IN_SECONDS ) );

			foreach ( $daily as $day_key => $count ) {
				$c = (int) $count;
				if ( strcmp( (string) $day_key, $cut_30 ) >= 0 ) {
					$d30 += $c;
				}
				if ( strcmp( (string) $day_key, $cut_7 ) >= 0 ) {
					$d7 += $c;
				}
			}
		}

		return array(
			'total' => $total,
			'd7'    => $d7,
			'd30'   => $d30,
		);
	}

	/**
	 * Aggregate global dashboard KPIs and top/broken links table data.
	 *
	 * @param int $top_limit Number of rows to return for overview table.
	 * @return array<string, mixed>
	 */
	public static function get_dashboard_overview( $top_limit = 25 ) {
		$posts = get_posts(
			array(
				'post_type'      => Gawao_Link_CPT::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'no_found_rows'  => true,
			)
		);

		$total_links  = count( $posts );
		$clicks_7d    = 0;
		$clicks_30d   = 0;
		$clicks_total = 0;
		$broken_count = 0;
		$rows         = array();

		foreach ( $posts as $post ) {
			$pid   = (int) $post->ID;
			$stats = self::get_click_stats( $pid );
			$meta  = Gawao_Link_CPT::get_link_meta( $pid );

			$clicks_7d    += $stats['d7'];
			$clicks_30d   += $stats['d30'];
			$clicks_total += $stats['total'];

			$http_code = isset( $meta['http_status']['code'] ) ? (int) $meta['http_status']['code'] : 0;
			$is_broken = ! empty( $meta['http_status']['broken'] ) || $http_code >= 400;
			if ( $is_broken ) {
				$broken_count++;
			}

			$terms     = get_the_terms( $pid, Gawao_Link_CPT::TAXONOMY );
			$cat_names = array();
			if ( is_array( $terms ) ) {
				foreach ( $terms as $term ) {
					$cat_names[] = $term->name;
				}
			}

			$rows[] = array(
				'id'         => $pid,
				'title'      => '' !== $post->post_title ? $post->post_title : $meta['url'],
				'url'        => $meta['url'],
				'slug'       => $meta['slug'],
				'shortlink'  => '' !== $meta['slug'] ? self::get_shortlink_url( $meta['slug'] ) : '',
				'image'      => $meta['image'],
				'favicon'    => $meta['favicon'],
				'badge'      => $meta['badge'],
				'featured'   => '1' === $meta['featured'],
				'categories' => $cat_names,
				'd7'         => $stats['d7'],
				'd30'        => $stats['d30'],
				'total'      => $stats['total'],
				'http_code'  => $http_code,
				'is_broken'  => $is_broken,
				'edit_url'   => get_edit_post_link( $pid, 'raw' ),
			);
		}

		// Sort broken links & top-clicked links to the top of the overview table.
		usort(
			$rows,
			function ( $a, $b ) {
				if ( $a['is_broken'] !== $b['is_broken'] ) {
					return $a['is_broken'] ? -1 : 1;
				}
				if ( $b['d30'] !== $a['d30'] ) {
					return $b['d30'] - $a['d30'];
				}
				if ( $b['total'] !== $a['total'] ) {
					return $b['total'] - $a['total'];
				}
				return $b['id'] - $a['id'];
			}
		);

		return array(
			'total_links'       => $total_links,
			'clicks_7d'         => $clicks_7d,
			'clicks_30d'        => $clicks_30d,
			'clicks_total'      => $clicks_total,
			'broken_links'      => $broken_count,
			'last_health_check' => (int) get_option( 'gawao_links_last_health_check', 0 ),
			'rows'              => array_slice( $rows, 0, max( 1, (int) $top_limit ) ),
		);
	}
}

<?php
/**
 * Gawao Suite — Native WordPress GitHub Updater
 *
 * Zero-dependency updater that reads the central catalog.json from GitHub
 * and enables native 1-click updates in wp-admin (Dashboard -> Updates,
 * Themes, and Plugins) plus the "View version details" changelog modal.
 *
 * Usage (Plugin):
 *   require_once __DIR__ . '/includes/class-gawao-github-updater.php';
 *   Gawao_GitHub_Updater::register_plugin( array(
 *       'slug'        => 'gawao-content-audit',
 *       'plugin_file' => plugin_basename( __FILE__ ),
 *       'version'     => GAWAO_AUDIT_VERSION,
 *   ) );
 *
 * Usage (Theme — direct/GitHub builds only; omit for WordPress.org builds):
 *   require_once get_template_directory() . '/inc/class-gawao-github-updater.php';
 *   Gawao_GitHub_Updater::register_theme( array(
 *       'slug'    => 'gawao',
 *       'version' => wp_get_theme( 'gawao' )->get( 'Version' ),
 *   ) );
 *
 * @package Gawao_Suite
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Gawao_GitHub_Updater' ) ) {

	class Gawao_GitHub_Updater {

		/**
		 * Central catalog JSON URL on GitHub.
		 */
		const CATALOG_URL = 'https://raw.githubusercontent.com/BukHUM/gawao/main/catalog.json';

		/**
		 * WordPress transient key for caching catalog.json.
		 */
		const TRANSIENT_KEY = 'gawao_suite_github_catalog';

		/**
		 * Cache duration in seconds (12 hours).
		 */
		const CACHE_TTL = 43200;

		/**
		 * Registered plugins: [ slug => [ 'slug', 'plugin_file', 'version' ] ]
		 *
		 * @var array
		 */
		private static $plugins = array();

		/**
		 * Registered themes: [ slug => [ 'slug', 'version' ] ]
		 *
		 * @var array
		 */
		private static $themes = array();

		/**
		 * Whether WordPress hooks have been attached.
		 *
		 * @var bool
		 */
		private static $booted = false;

		/**
		 * Register a Gawao plugin for automatic updates.
		 *
		 * @param array $args {
		 *     @type string $slug        Product slug in catalog.json (e.g. 'gawao-content-audit').
		 *     @type string $plugin_file Plugin basename (e.g. 'gawao-content-audit/gawao-content-audit.php').
		 *     @type string $version     Currently installed version.
		 * }
		 */
		public static function register_plugin( array $args ) {
			if ( empty( $args['slug'] ) || empty( $args['plugin_file'] ) || empty( $args['version'] ) ) {
				return;
			}
			self::$plugins[ $args['slug'] ] = array(
				'slug'        => sanitize_key( $args['slug'] ),
				'plugin_file' => $args['plugin_file'],
				'version'     => (string) $args['version'],
			);
			self::boot();
		}

		/**
		 * Register a Gawao theme for automatic updates.
		 *
		 * @param array $args {
		 *     @type string $slug    Theme directory/slug in catalog.json (e.g. 'gawao').
		 *     @type string $version Currently installed version.
		 * }
		 */
		public static function register_theme( array $args ) {
			if ( empty( $args['slug'] ) || empty( $args['version'] ) ) {
				return;
			}
			self::$themes[ $args['slug'] ] = array(
				'slug'    => sanitize_key( $args['slug'] ),
				'version' => (string) $args['version'],
			);
			self::boot();
		}

		/**
		 * Attach WordPress update hooks once.
		 */
		private static function boot() {
			if ( self::$booted ) {
				return;
			}
			self::$booted = true;

			add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'check_plugin_updates' ) );
			add_filter( 'pre_set_site_transient_update_themes', array( __CLASS__, 'check_theme_updates' ) );
			add_filter( 'plugins_api', array( __CLASS__, 'plugin_info_modal' ), 20, 3 );
			add_action( 'upgrader_process_complete', array( __CLASS__, 'purge_cache_after_upgrade' ), 10, 2 );
		}

		/**
		 * Fetch and cache catalog.json from GitHub.
		 *
		 * @param bool $force_refresh Bypass transient cache.
		 * @return array|null
		 */
		public static function get_catalog( $force_refresh = false ) {
			if ( ! $force_refresh && isset( $_GET['force-check'] ) && '1' === (string) $_GET['force-check'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$force_refresh = true;
			}

			if ( ! $force_refresh ) {
				$cached = get_site_transient( self::TRANSIENT_KEY );
				if ( is_array( $cached ) && isset( $cached['products'] ) ) {
					return $cached;
				}
			}

			$catalog_url = apply_filters( 'gawao_suite_catalog_url', self::CATALOG_URL );
			$response    = wp_remote_get(
				$catalog_url,
				array(
					'timeout' => 10,
					'headers' => array(
						'Accept' => 'application/json',
					),
				)
			);

			if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
				return null;
			}

			$data = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( ! is_array( $data ) || empty( $data['products'] ) ) {
				return null;
			}

			set_site_transient( self::TRANSIENT_KEY, $data, self::CACHE_TTL );
			return $data;
		}

		/**
		 * Inject available plugin updates into WordPress's native update transient.
		 *
		 * @param object $transient Update plugins transient.
		 * @return object
		 */
		public static function check_plugin_updates( $transient ) {
			if ( empty( $transient->checked ) || empty( self::$plugins ) ) {
				return $transient;
			}

			$catalog = self::get_catalog();
			if ( empty( $catalog['products'] ) ) {
				return $transient;
			}

			foreach ( self::$plugins as $slug => $plugin ) {
				if ( empty( $catalog['products'][ $slug ] ) ) {
					continue;
				}
				$remote = $catalog['products'][ $slug ];
				if ( empty( $remote['version'] ) || empty( $remote['download_url'] ) ) {
					continue;
				}

				$item = (object) array(
					'id'           => 'gawao-suite/' . $slug,
					'slug'         => $slug,
					'plugin'       => $plugin['plugin_file'],
					'new_version'  => $remote['version'],
					'url'          => ! empty( $remote['homepage'] ) ? $remote['homepage'] : 'https://github.com/BukHUM/gawao',
					'package'      => $remote['download_url'],
					'requires'     => ! empty( $remote['requires_wp'] ) ? $remote['requires_wp'] : '6.0',
					'tested'       => ! empty( $remote['tested_up_to'] ) ? $remote['tested_up_to'] : '',
					'requires_php' => ! empty( $remote['requires_php'] ) ? $remote['requires_php'] : '7.4',
				);

				if ( version_compare( $remote['version'], $plugin['version'], '>' ) ) {
					$transient->response[ $plugin['plugin_file'] ] = $item;
					unset( $transient->no_update[ $plugin['plugin_file'] ] );
				} else {
					unset( $transient->response[ $plugin['plugin_file'] ] );
					$transient->no_update[ $plugin['plugin_file'] ] = $item;
				}
			}

			return $transient;
		}

		/**
		 * Inject available theme updates into WordPress's native update transient.
		 *
		 * @param object $transient Update themes transient.
		 * @return object
		 */
		public static function check_theme_updates( $transient ) {
			if ( empty( $transient->checked ) || empty( self::$themes ) ) {
				return $transient;
			}

			$catalog = self::get_catalog();
			if ( empty( $catalog['products'] ) ) {
				return $transient;
			}

			foreach ( self::$themes as $slug => $theme ) {
				if ( empty( $catalog['products'][ $slug ] ) ) {
					continue;
				}
				$remote = $catalog['products'][ $slug ];
				if ( empty( $remote['version'] ) || empty( $remote['download_url'] ) ) {
					continue;
				}

				$item = array(
					'theme'        => $slug,
					'new_version'  => $remote['version'],
					'url'          => ! empty( $remote['homepage'] ) ? $remote['homepage'] : 'https://github.com/BukHUM/gawao',
					'package'      => $remote['download_url'],
					'requires'     => ! empty( $remote['requires_wp'] ) ? $remote['requires_wp'] : '6.0',
					'requires_php' => ! empty( $remote['requires_php'] ) ? $remote['requires_php'] : '7.4',
				);

				if ( version_compare( $remote['version'], $theme['version'], '>' ) ) {
					$transient->response[ $slug ] = $item;
					unset( $transient->no_update[ $slug ] );
				} else {
					unset( $transient->response[ $slug ] );
					$transient->no_update[ $slug ] = $item;
				}
			}

			return $transient;
		}

		/**
		 * Populate the "View version X.Y.Z details" modal for Gawao plugins.
		 *
		 * @param false|object|array $result Current result.
		 * @param string             $action API action.
		 * @param object             $args   Request args.
		 * @return false|object|array
		 */
		public static function plugin_info_modal( $result, $action, $args ) {
			if ( 'plugin_information' !== $action || empty( $args->slug ) || ! isset( self::$plugins[ $args->slug ] ) ) {
				return $result;
			}

			$catalog = self::get_catalog();
			if ( empty( $catalog['products'][ $args->slug ] ) ) {
				return $result;
			}

			$remote = $catalog['products'][ $args->slug ];

			return (object) array(
				'name'          => ! empty( $remote['name'] ) ? $remote['name'] : $args->slug,
				'slug'          => $args->slug,
				'version'       => ! empty( $remote['version'] ) ? $remote['version'] : '1.0.0',
				'author'        => sprintf(
					'<a href="%s">%s</a>',
					esc_url( ! empty( $remote['author_url'] ) ? $remote['author_url'] : 'https://gawao.com' ),
					esc_html( ! empty( $remote['author'] ) ? $remote['author'] : 'Gawao' )
				),
				'homepage'      => ! empty( $remote['homepage'] ) ? $remote['homepage'] : 'https://github.com/BukHUM/gawao',
				'requires'      => ! empty( $remote['requires_wp'] ) ? $remote['requires_wp'] : '6.0',
				'tested'        => ! empty( $remote['tested_up_to'] ) ? $remote['tested_up_to'] : '',
				'requires_php'  => ! empty( $remote['requires_php'] ) ? $remote['requires_php'] : '7.4',
				'last_updated'  => ! empty( $remote['released_at'] ) ? $remote['released_at'] : '',
				'download_link' => ! empty( $remote['download_url'] ) ? $remote['download_url'] : '',
				'sections'      => array(
					'description' => ! empty( $remote['sections']['description'] ) ? wp_kses_post( $remote['sections']['description'] ) : '',
					'changelog'   => ! empty( $remote['sections']['changelog'] ) ? wp_kses_post( $remote['sections']['changelog'] ) : '',
				),
			);
		}

		/**
		 * Clear cached catalog after any plugin/theme upgrade completes.
		 *
		 * @param WP_Upgrader $upgrader Upgrader instance.
		 * @param array       $options  Upgrade options.
		 */
		public static function purge_cache_after_upgrade( $upgrader, $options ) {
			if ( ! empty( $options['action'] ) && 'update' === $options['action'] ) {
				delete_site_transient( self::TRANSIENT_KEY );
			}
		}
	}
}

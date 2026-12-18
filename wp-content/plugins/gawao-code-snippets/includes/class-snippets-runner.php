<?php
/**
 * Gawao Code Snippets & Safe Header/Footer — Execution Engine & Auto Panic Safe-Mode Shield
 *
 * Executes active PHP, HTML, CSS & JS snippets across hooks/shortcodes with:
 * - Zero-lockout Safe-Mode (`GAWAO_SNIPPETS_SAFE_MODE` constant or `?gawao_safe_mode=1`)
 * - Pre-save native Zend parser syntax validation (`token_get_all` + `TOKEN_PARSE`)
 * - Dual-layer runtime protection (`try/catch Throwable` + `register_shutdown_function` fatal trap)
 *   that auto-pauses any crashing snippet (`is_active = 0`) and records exact `last_error`
 * - Global `<head>`, `wp_body_open`, and `wp_footer` script output with 1-click Admin exclusion
 *
 * @package Gawao_Code_Snippets
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Snippets_Runner {

	/**
	 * ID of the PHP snippet currently inside `eval()` (used by shutdown fatal trap).
	 *
	 * @var int
	 */
	private static $currently_executing_snippet_id = 0;

	/**
	 * Whether `register_shutdown_function` has been registered.
	 *
	 * @var bool
	 */
	private static $shutdown_registered = false;

	/**
	 * Map of snippet IDs auto-paused during the current request.
	 *
	 * @var array<int,bool>
	 */
	private static $paused_in_request = array();

	/**
	 * Cached active snippets indexed by ID for O(1) shortcode lookup.
	 *
	 * @var array<int,array<string,mixed>>
	 */
	private static $active_by_id = array();

	/**
	 * Deferred PHP snippets that have `post_types` targeting (evaluated on `wp` hook).
	 *
	 * @var array<int,array<string,mixed>>
	 */
	private static $deferred_wp_php = array();

	/**
	 * Boot execution hooks.
	 */
	public static function init() {
		add_action( 'plugins_loaded', array( __CLASS__, 'bootstrap_snippets' ), 15 );
		add_action( 'init', array( __CLASS__, 'register_shortcodes' ), 10 );
		add_action( 'wp', array( __CLASS__, 'run_deferred_wp_php_snippets' ), 10 );

		// Global Header, Body & Footer Scripts.
		add_action( 'wp_head', array( __CLASS__, 'output_global_header_scripts' ), 10 );
		add_action( 'wp_body_open', array( __CLASS__, 'output_global_body_scripts' ), 10 );
		add_action( 'wp_footer', array( __CLASS__, 'output_global_footer_scripts' ), 20 );
	}

	/**
	 * Determine whether Safe-Mode is currently active.
	 *
	 * Returns true if:
	 * 1. `GAWAO_SNIPPETS_SAFE_MODE` is defined and truthy in `wp-config.php`, OR
	 * 2. `?gawao_safe_mode=1` is present in the URL while on `wp-login.php`, inside `wp-admin`,
	 *    or logged in as an Administrator (`manage_options`).
	 *
	 * @return bool
	 */
	public static function is_safe_mode() {
		return '' !== self::get_safe_mode_source();
	}

	/**
	 * Return how Safe-Mode was triggered: `'constant'`, `'url'`, or `''` (inactive).
	 *
	 * @return string
	 */
	public static function get_safe_mode_source() {
		if ( defined( 'GAWAO_SNIPPETS_SAFE_MODE' ) && GAWAO_SNIPPETS_SAFE_MODE ) {
			return 'constant';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['gawao_safe_mode'] ) && '1' === (string) wp_unslash( $_GET['gawao_safe_mode'] ) ) {
			if ( is_admin() || self::is_login_screen() ) {
				return 'url';
			}
			if ( function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) {
				return 'url';
			}
		}

		return '';
	}

	/**
	 * Detect whether current request is `wp-login.php`.
	 *
	 * @return bool
	 */
	private static function is_login_screen() {
		global $pagenow;
		if ( isset( $pagenow ) && 'wp-login.php' === $pagenow ) {
			return true;
		}
		$script = isset( $_SERVER['SCRIPT_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) : '';
		return false !== strpos( $script, 'wp-login.php' );
	}

	/**
	 * Detect whether current request is one of our emergency snippet-management AJAX endpoints
	 * (toggling off, deleting, clearing error, or checking syntax) so a broken active snippet
	 * can never block the admin from turning it off.
	 *
	 * @return bool
	 */
	private static function is_emergency_admin_action() {
		if ( ! defined( 'DOING_AJAX' ) || ! DOING_AJAX ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		return in_array(
			$action,
			array(
				'gawao_snippets_toggle',
				'gawao_snippets_delete',
				'gawao_snippets_clear_error',
				'gawao_snippets_check_syntax',
			),
			true
		);
	}

	/**
	 * Validate PHP code syntax without executing it using PHP's Zend parser (`TOKEN_PARSE`).
	 *
	 * @param string $code Raw PHP code (with or without `<?php`).
	 * @return array{valid:bool,line:int,message:string}
	 */
	public static function validate_php_syntax( $code ) {
		$clean = Gawao_Snippets_DB::normalize_php_code( $code );
		if ( '' === $clean ) {
			return array(
				'valid'   => true,
				'line'    => 0,
				'message' => '',
			);
		}

		if ( defined( 'TOKEN_PARSE' ) ) {
			try {
				token_get_all( "<?php\n" . $clean, TOKEN_PARSE );
			} catch ( \ParseError $e ) {
				$line = max( 1, (int) $e->getLine() - 1 );
				return array(
					'valid'   => false,
					'line'    => $line,
					'message' => sprintf( 'ParseError on line %d: %s', $line, $e->getMessage() ),
				);
			}
		}

		return array(
			'valid'   => true,
			'line'    => 0,
			'message' => '',
		);
	}

	/**
	 * Load active snippets on `plugins_loaded` (priority 15), execute early PHP snippets,
	 * and schedule hook-based HTML/CSS/JS/PHP snippets.
	 */
	public static function bootstrap_snippets() {
		$snippets = Gawao_Snippets_DB::get_active_snippets();
		if ( empty( $snippets ) ) {
			return;
		}

		$safe_mode_or_emergency = self::is_safe_mode() || self::is_emergency_admin_action();

		foreach ( $snippets as $snippet ) {
			$id = isset( $snippet['id'] ) ? (int) $snippet['id'] : 0;
			if ( $id <= 0 ) {
				continue;
			}

			self::$active_by_id[ $id ] = $snippet;

			$type     = $snippet['code_type'];
			$location = $snippet['location'];
			$priority = isset( $snippet['priority'] ) ? (int) $snippet['priority'] : 10;

			if ( 'shortcode_only' === $location ) {
				continue;
			}

			if ( 'php' === $type ) {
				if ( $safe_mode_or_emergency ) {
					continue;
				}
				self::schedule_php_snippet( $snippet, $location, $priority );
			} else {
				self::schedule_markup_snippet( $snippet, $location, $priority );
			}
		}
	}

	/**
	 * Route an active PHP snippet to immediate `plugins_loaded` execution or target WP hook.
	 *
	 * @param array<string,mixed> $snippet  Normalized snippet row.
	 * @param string              $location Execution location.
	 * @param int                 $priority Hook priority.
	 */
	private static function schedule_php_snippet( array $snippet, $location, $priority ) {
		$conds          = isset( $snippet['conditions'] ) && is_array( $snippet['conditions'] ) ? $snippet['conditions'] : Gawao_Snippets_DB::default_conditions();
		$has_post_types = ! empty( $conds['post_types'] );

		switch ( $location ) {
			case 'everywhere':
				if ( $has_post_types ) {
					if ( ! is_admin() ) {
						self::$deferred_wp_php[] = $snippet;
					}
				} elseif ( self::passes_early_conditions( $conds ) ) {
					self::execute_php_snippet( $snippet, false );
				}
				break;

			case 'frontend_only':
				if ( is_admin() ) {
					return;
				}
				if ( $has_post_types ) {
					self::$deferred_wp_php[] = $snippet;
				} elseif ( self::passes_early_conditions( $conds ) ) {
					self::execute_php_snippet( $snippet, false );
				}
				break;

			case 'admin_only':
				if ( is_admin() && self::passes_early_conditions( $conds ) ) {
					self::execute_php_snippet( $snippet, false );
				}
				break;

			case 'site_head':
				if ( ! is_admin() ) {
					add_action(
						'wp_head',
						function () use ( $snippet ) {
							if ( ! Gawao_Snippets_Runner::is_safe_mode() && Gawao_Snippets_Runner::passes_all_conditions( $snippet ) ) {
								Gawao_Snippets_Runner::execute_php_snippet( $snippet, false );
							}
						},
						$priority
					);
				}
				break;

			case 'body_open':
				if ( ! is_admin() ) {
					add_action(
						'wp_body_open',
						function () use ( $snippet ) {
							if ( ! Gawao_Snippets_Runner::is_safe_mode() && Gawao_Snippets_Runner::passes_all_conditions( $snippet ) ) {
								Gawao_Snippets_Runner::execute_php_snippet( $snippet, false );
							}
						},
						$priority
					);
				}
				break;

			case 'site_footer':
				if ( ! is_admin() ) {
					add_action(
						'wp_footer',
						function () use ( $snippet ) {
							if ( ! Gawao_Snippets_Runner::is_safe_mode() && Gawao_Snippets_Runner::passes_all_conditions( $snippet ) ) {
								Gawao_Snippets_Runner::execute_php_snippet( $snippet, false );
							}
						},
						$priority
					);
				}
				break;

			case 'before_content':
			case 'after_content':
				if ( ! is_admin() ) {
					add_filter(
						'the_content',
						function ( $content ) use ( $snippet, $location ) {
							if ( Gawao_Snippets_Runner::is_safe_mode() ) {
								return $content;
							}
							if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
								return $content;
							}
							if ( ! Gawao_Snippets_Runner::passes_all_conditions( $snippet ) ) {
								return $content;
							}
							$out = Gawao_Snippets_Runner::execute_php_snippet( $snippet, true );
							return 'before_content' === $location ? ( $out . $content ) : ( $content . $out );
						},
						$priority
					);
				}
				break;
		}
	}

	/**
	 * Execute PHP snippets deferred until `wp` action (when singular post type is known).
	 */
	public static function run_deferred_wp_php_snippets() {
		if ( empty( self::$deferred_wp_php ) || self::is_safe_mode() ) {
			return;
		}
		foreach ( self::$deferred_wp_php as $snippet ) {
			if ( self::passes_all_conditions( $snippet ) ) {
				self::execute_php_snippet( $snippet, false );
			}
		}
	}

	/**
	 * Route an active HTML / CSS / JS snippet to the proper WordPress hook.
	 *
	 * @param array<string,mixed> $snippet  Normalized snippet row.
	 * @param string              $location Execution location.
	 * @param int                 $priority Hook priority.
	 */
	private static function schedule_markup_snippet( array $snippet, $location, $priority ) {
		$type = $snippet['code_type'];

		$printer = function () use ( $snippet ) {
			if ( Gawao_Snippets_Runner::passes_all_conditions( $snippet ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentionally rendering admin-authored CSS/JS/HTML snippet.
				echo Gawao_Snippets_Runner::format_markup_output( $snippet );
			}
		};

		switch ( $location ) {
			case 'everywhere':
				if ( 'js' === $type ) {
					add_action( 'wp_footer', $printer, $priority );
					add_action( 'admin_footer', $printer, $priority );
				} else {
					add_action( 'wp_head', $printer, $priority );
					add_action( 'admin_head', $printer, $priority );
				}
				break;

			case 'frontend_only':
				if ( ! is_admin() ) {
					if ( 'js' === $type ) {
						add_action( 'wp_footer', $printer, $priority );
					} else {
						add_action( 'wp_head', $printer, $priority );
					}
				}
				break;

			case 'admin_only':
				if ( is_admin() ) {
					if ( 'js' === $type ) {
						add_action( 'admin_footer', $printer, $priority );
					} else {
						add_action( 'admin_head', $printer, $priority );
					}
				}
				break;

			case 'site_head':
				if ( ! is_admin() ) {
					add_action( 'wp_head', $printer, $priority );
				}
				break;

			case 'body_open':
				if ( ! is_admin() ) {
					add_action( 'wp_body_open', $printer, $priority );
				}
				break;

			case 'site_footer':
				if ( ! is_admin() ) {
					add_action( 'wp_footer', $printer, $priority );
				}
				break;

			case 'before_content':
			case 'after_content':
				if ( ! is_admin() ) {
					add_filter(
						'the_content',
						function ( $content ) use ( $snippet, $location ) {
							if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
								return $content;
							}
							if ( ! Gawao_Snippets_Runner::passes_all_conditions( $snippet ) ) {
								return $content;
							}
							$markup = Gawao_Snippets_Runner::format_markup_output( $snippet );
							return 'before_content' === $location ? ( $markup . $content ) : ( $content . $markup );
						},
						$priority
					);
				}
				break;
		}
	}

	/**
	 * Format CSS, JS, or HTML snippet output cleanly.
	 *
	 * @param array<string,mixed> $snippet Normalized snippet row.
	 * @return string
	 */
	public static function format_markup_output( array $snippet ) {
		$id   = isset( $snippet['id'] ) ? (int) $snippet['id'] : 0;
		$type = isset( $snippet['code_type'] ) ? $snippet['code_type'] : 'html';
		$code = isset( $snippet['code'] ) ? trim( (string) $snippet['code'] ) : '';

		if ( '' === $code ) {
			return '';
		}

		if ( 'css' === $type ) {
			if ( 0 === stripos( $code, '<style' ) ) {
				return "\n" . $code . "\n";
			}
			return sprintf( "\n<style id=\"gawao-snippet-css-%d\">\n%s\n</style>\n", $id, $code );
		}

		if ( 'js' === $type ) {
			if ( 0 === stripos( $code, '<script' ) ) {
				return "\n" . $code . "\n";
			}
			return sprintf( "\n<script id=\"gawao-snippet-js-%d\">\n%s\n</script>\n", $id, $code );
		}

		return "\n" . do_shortcode( $code ) . "\n";
	}

	/**
	 * Execute a single PHP snippet inside the dual-layer Auto Panic Safe-Mode Shield.
	 *
	 * @param array<string,mixed> $snippet        Normalized snippet row.
	 * @param bool                $capture_output Capture buffered output & string return value.
	 * @return string Captured output when `$capture_output` is true, empty string otherwise.
	 */
	public static function execute_php_snippet( array $snippet, $capture_output = false ) {
		$id = isset( $snippet['id'] ) ? (int) $snippet['id'] : 0;
		if ( $id <= 0 || ! empty( self::$paused_in_request[ $id ] ) ) {
			return '';
		}

		$clean_code = Gawao_Snippets_DB::normalize_php_code( isset( $snippet['code'] ) ? (string) $snippet['code'] : '' );
		if ( '' === $clean_code ) {
			return '';
		}

		if ( ! self::$shutdown_registered ) {
			register_shutdown_function( array( __CLASS__, 'handle_shutdown_fatal' ) );
			self::$shutdown_registered = true;
		}

		self::$currently_executing_snippet_id = $id;
		$output                               = '';

		if ( $capture_output ) {
			ob_start();
		}

		try {
			$ret = self::eval_isolated( $clean_code );
			if ( $capture_output ) {
				$output = (string) ob_get_clean();
				if ( is_string( $ret ) || is_numeric( $ret ) ) {
					$output .= (string) $ret;
				}
			}
		} catch ( \Throwable $e ) {
			if ( $capture_output && ob_get_level() > 0 ) {
				ob_end_clean();
			}
			self::$paused_in_request[ $id ] = true;
			$line                           = max( 1, (int) $e->getLine() );
			$clean_msg                      = self::clean_eval_error_message( $e->getMessage() );
			$error_summary                  = sprintf( '[%s on line %d] %s', get_class( $e ), $line, $clean_msg );
			Gawao_Snippets_DB::record_fatal_pause( $id, $error_summary );
		} finally {
			self::$currently_executing_snippet_id = 0;
		}

		return $output;
	}

	/**
	 * Evaluate PHP snippet code in an isolated scope so local variables cannot collide.
	 *
	 * @param string $__gawao_snippet_source Normalized PHP source without `<?php`.
	 * @return mixed
	 */
	private static function eval_isolated( $__gawao_snippet_source ) {
		// phpcs:ignore Squiz.PHP.Eval.Discouraged -- Core snippet execution sandbox protected by admin capability & Panic Safe-Mode.
		return eval( $__gawao_snippet_source );
	}

	/**
	 * Shutdown handler that traps uncatchable engine fatals (`E_ERROR`, `E_PARSE`, `E_COMPILE_ERROR`)
	 * occurring inside `$currently_executing_snippet_id` and automatically deactivates that snippet.
	 */
	public static function handle_shutdown_fatal() {
		$snippet_id = (int) self::$currently_executing_snippet_id;
		if ( $snippet_id <= 0 ) {
			return;
		}

		$err = error_get_last();
		if ( ! is_array( $err ) || ! isset( $err['type'] ) ) {
			return;
		}

		$fatal_types = array(
			E_ERROR,
			E_PARSE,
			E_CORE_ERROR,
			E_COMPILE_ERROR,
			E_USER_ERROR,
			E_RECOVERABLE_ERROR,
		);

		if ( ! in_array( (int) $err['type'], $fatal_types, true ) ) {
			return;
		}

		$line      = isset( $err['line'] ) ? max( 1, (int) $err['line'] ) : 1;
		$raw_msg   = isset( $err['message'] ) ? (string) $err['message'] : 'Fatal PHP error';
		$clean_msg = self::clean_eval_error_message( $raw_msg );
		$summary   = sprintf( '[Fatal Error on line %d] %s', $line, $clean_msg );

		self::$currently_executing_snippet_id   = 0;
		self::$paused_in_request[ $snippet_id ] = true;
		Gawao_Snippets_DB::record_fatal_pause( $snippet_id, $summary );
	}

	/**
	 * Strip noisy internal `eval()'d code` file paths from PHP error strings.
	 *
	 * @param string $message Raw PHP error message.
	 * @return string
	 */
	private static function clean_eval_error_message( $message ) {
		$msg   = trim( (string) $message );
		$lines = explode( "\n", $msg );
		$first = trim( $lines[0] );
		$first = preg_replace( '/\s+in\s+.*eval\(\)\'d code.*$/i', '', $first );
		return trim( (string) $first );
	}

	/**
	 * Evaluate early conditions available at `plugins_loaded` (`exclude_admins` and `url_pattern`).
	 *
	 * @param array<string,mixed> $conds Normalized conditions array.
	 * @return bool
	 */
	public static function passes_early_conditions( array $conds ) {
		if ( ! empty( $conds['exclude_admins'] ) && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) {
			return false;
		}

		if ( ! empty( $conds['url_pattern'] ) ) {
			if ( ! self::matches_url_pattern( (string) $conds['url_pattern'] ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Evaluate full conditions (including singular `post_types`) during template/hook execution.
	 *
	 * @param array<string,mixed> $snippet Normalized snippet row.
	 * @return bool
	 */
	public static function passes_all_conditions( array $snippet ) {
		$conds = isset( $snippet['conditions'] ) && is_array( $snippet['conditions'] )
			? $snippet['conditions']
			: Gawao_Snippets_DB::default_conditions();

		if ( ! self::passes_early_conditions( $conds ) ) {
			return false;
		}

		if ( ! empty( $conds['post_types'] ) && is_array( $conds['post_types'] ) ) {
			if ( is_admin() || ! function_exists( 'is_singular' ) || ! is_singular( $conds['post_types'] ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Match current request URI path against user wildcard pattern (e.g. `/blog/*` or `/pricing`).
	 *
	 * @param string $pattern Wildcard or substring URL path pattern.
	 * @return bool
	 */
	private static function matches_url_pattern( $pattern ) {
		$pattern = trim( $pattern );
		if ( '' === $pattern ) {
			return true;
		}

		$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path    = (string) wp_parse_url( $req_uri, PHP_URL_PATH );
		if ( '' === $path ) {
			$path = '/';
		}

		if ( false === strpos( $pattern, '*' ) ) {
			return false !== stripos( $path, $pattern );
		}

		$quoted = preg_quote( $pattern, '#' );
		$regex  = '#^' . str_replace( '\*', '.*', $quoted ) . '$#i';
		return 1 === preg_match( $regex, $path );
	}

	/**
	 * Register `[gawao_snippet id="123"]` shortcode.
	 */
	public static function register_shortcodes() {
		add_shortcode( 'gawao_snippet', array( __CLASS__, 'render_shortcode' ) );
	}

	/**
	 * Render `[gawao_snippet id="123"]` shortcode for active snippets.
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'gawao_snippet'
		);

		$id = absint( $atts['id'] );
		if ( $id <= 0 ) {
			return '';
		}

		$snippet = isset( self::$active_by_id[ $id ] ) ? self::$active_by_id[ $id ] : null;
		if ( null === $snippet ) {
			return '';
		}

		if ( empty( $snippet['is_active'] ) ) {
			return '';
		}

		$conds = isset( $snippet['conditions'] ) && is_array( $snippet['conditions'] )
			? $snippet['conditions']
			: Gawao_Snippets_DB::default_conditions();

		if ( ! self::passes_early_conditions( $conds ) ) {
			return '';
		}

		if ( 'php' === $snippet['code_type'] ) {
			if ( self::is_safe_mode() ) {
				return '';
			}
			return self::execute_php_snippet( $snippet, true );
		}

		return self::format_markup_output( $snippet );
	}

	/**
	 * Whether Global Header/Body/Footer scripts should be output on this frontend request.
	 *
	 * @param array<string,string> $hf Global Header/Footer settings.
	 * @return bool
	 */
	private static function should_output_global_hf( array $hf ) {
		if ( is_admin() ) {
			return false;
		}
		if ( '1' === $hf['exclude_admins'] && function_exists( 'current_user_can' ) && current_user_can( 'manage_options' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Output Global `<head>` scripts (`wp_head`).
	 */
	public static function output_global_header_scripts() {
		$hf = Gawao_Snippets_DB::get_hf_settings();
		if ( '' === $hf['header_scripts'] || ! self::should_output_global_hf( $hf ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentionally rendering admin-configured global <head> scripts.
		echo "\n" . $hf['header_scripts'] . "\n";
	}

	/**
	 * Output Global `wp_body_open` scripts (e.g. GTM `<noscript>`).
	 */
	public static function output_global_body_scripts() {
		$hf = Gawao_Snippets_DB::get_hf_settings();
		if ( '' === $hf['body_scripts'] || ! self::should_output_global_hf( $hf ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentionally rendering admin-configured global wp_body_open scripts.
		echo "\n" . $hf['body_scripts'] . "\n";
	}

	/**
	 * Output Global `wp_footer` scripts.
	 */
	public static function output_global_footer_scripts() {
		$hf = Gawao_Snippets_DB::get_hf_settings();
		if ( '' === $hf['footer_scripts'] || ! self::should_output_global_hf( $hf ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Intentionally rendering admin-configured global wp_footer scripts.
		echo "\n" . $hf['footer_scripts'] . "\n";
	}
}

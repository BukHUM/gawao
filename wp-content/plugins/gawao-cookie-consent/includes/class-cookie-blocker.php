<?php
/**
 * Google Consent Mode v2, Microsoft UET Consent Mode, WP Consent API Bridge,
 * Prior-Consent `<script>` & `<iframe>` Blocker, and Zero-CLS Banner Renderer.
 *
 * Zero PHP `Set-Cookie` headers are ever emitted — 100% Cloudflare Edge Cache HIT safe.
 *
 * @package Gawao_Cookie_Consent
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Cookie_Blocker {

	/**
	 * Boot frontend hooks.
	 *
	 * @return void
	 */
	public static function init() {
		if ( Gawao_Cookie_Consent::is_bypassed() ) {
			return;
		}

		// Google Consent Mode v2 + UET Default Signal MUST fire at wp_head priority 1 before GTM/GA4/AdSense!
		add_action( 'wp_head', array( __CLASS__, 'render_consent_mode_v2_bootstrap' ), 1 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_frontend_assets' ), 20 );
		add_filter( 'script_loader_tag', array( __CLASS__, 'filter_enqueued_script_tag' ), 999, 3 );
		add_filter( 'the_content', array( __CLASS__, 'filter_content_iframes' ), 99 );
		add_action( 'wp_footer', array( __CLASS__, 'render_banner_and_modal' ), 99 );
	}

	/**
	 * Whether banner & blocker should run on the current request.
	 *
	 * @return bool
	 */
	public static function should_run_on_request() {
		if ( is_admin() || is_feed() || is_robots() || is_trackback() ) {
			return false;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}
		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return false;
		}
		if ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) {
			return false;
		}
		// Page builder live editor iframes (Elementor / Bricks / Gutenberg iframe)
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['bricks'] ) || isset( $_GET['fl_builder'] ) ) {
			return false;
		}

		$settings = Gawao_Cookie_Consent::get_settings();
		if ( '1' !== (string) $settings['banner_enabled'] ) {
			return false;
		}
		if ( '1' === (string) $settings['hide_for_admins'] && current_user_can( 'manage_options' ) ) {
			return false;
		}
		return true;
	}

	/**
	 * Output synchronous `<head>` Google Consent Mode v2 & Microsoft UET bootstrap.
	 *
	 * Reads `localStorage.getItem('gawao_consent_v1')` synchronously before any tag
	 * executes so returning opted-in visitors suffer 0 ms signal delay, while first-time
	 * visitors default to strict `denied` (under GDPR/PDPA mode) or honor GPC.
	 *
	 * @return void
	 */
	public static function render_consent_mode_v2_bootstrap() {
		if ( ! self::should_run_on_request() ) {
			return;
		}
		$settings = Gawao_Cookie_Consent::get_settings();
		if ( '1' !== (string) $settings['gcm_enabled'] && '1' !== (string) $settings['uet_consent_enabled'] ) {
			return;
		}

		$mode       = (string) $settings['compliance_mode'];
		$def_optin  = ( 'ccpa_optout' === $mode || 'notice_only' === $mode ) ? 'granted' : 'denied';
		$wait_ms    = max( 0, min( 3000, absint( $settings['gcm_wait_for_update'] ) ) );
		$redaction  = ( '1' === (string) $settings['gcm_ads_data_redaction'] ) ? 'true' : 'false';
		$passthru   = ( '1' === (string) $settings['gcm_url_passthrough'] ) ? 'true' : 'false';
		$gpc_on     = ( '1' === (string) $settings['respect_gpc'] ) ? 'true' : 'false';
		$dnt_on     = ( '1' === (string) $settings['respect_dnt'] ) ? 'true' : 'false';
		$policy_ver = esc_js( (string) $settings['policy_version'] );
		$gcm_on     = ( '1' === (string) $settings['gcm_enabled'] );
		$uet_on     = ( '1' === (string) $settings['uet_consent_enabled'] );
		?>
<script id="gawao-consent-mode-v2">
(function(){
	var defState = <?php echo wp_json_encode( $def_optin ); ?>;
	var policyVer = '<?php echo $policy_ver; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>';
	var gpcForced = (<?php echo $gpc_on; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> && navigator.globalPrivacyControl === true) || (<?php echo $dnt_on; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> && (navigator.doNotTrack === '1' || window.doNotTrack === '1'));
	var cats = null;
	try {
		var raw = window.localStorage ? window.localStorage.getItem('gawao_consent_v1') : null;
		if (raw) {
			var parsed = JSON.parse(raw);
			if (parsed && parsed.policy_version === policyVer && (!parsed.expires_at || parsed.expires_at > Date.now()) && parsed.categories) {
				cats = parsed.categories;
			}
		}
	} catch (e) {}
	var fnState  = cats ? (cats.functional ? 'granted' : 'denied') : (gpcForced ? 'denied' : defState);
	var anState  = cats ? (cats.analytics  ? 'granted' : 'denied') : (gpcForced ? 'denied' : defState);
	var mktState = cats ? (cats.marketing  ? 'granted' : 'denied') : (gpcForced ? 'denied' : defState);
	<?php if ( $gcm_on ) : ?>
	window.dataLayer = window.dataLayer || [];
	function gtag(){dataLayer.push(arguments);}
	window.gtag = window.gtag || gtag;
	gtag('consent', 'default', {
		'ad_storage': mktState,
		'ad_user_data': mktState,
		'ad_personalization': mktState,
		'analytics_storage': anState,
		'functionality_storage': fnState,
		'personalization_storage': fnState,
		'security_storage': 'granted',
		'wait_for_update': <?php echo (int) $wait_ms; ?>
	});
	gtag('set', 'ads_data_redaction', <?php echo $redaction; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>);
	gtag('set', 'url_passthrough', <?php echo $passthru; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>);
	<?php endif; ?>
	<?php if ( $uet_on ) : ?>
	window.uetq = window.uetq || [];
	window.uetq.push('consent', 'default', { 'ad_storage': mktState });
	<?php endif; ?>
})();
</script>
		<?php
	}

	/**
	 * Build compiled list of active Script & Iframe blocking rules.
	 *
	 * @return array<int,array{pattern:string,category:string,label:string,target:string}>
	 */
	public static function get_active_blocking_rules() {
		$settings = Gawao_Cookie_Consent::get_settings();
		$catalog  = Gawao_Cookie_Scanner::get_service_catalog();
		$enabled  = isset( $settings['blocked_services'] ) && is_array( $settings['blocked_services'] )
			? $settings['blocked_services']
			: array();

		$rules = array();
		foreach ( $enabled as $svc_id ) {
			if ( ! isset( $catalog[ $svc_id ] ) ) {
				continue;
			}
			$svc = $catalog[ $svc_id ];
			foreach ( $svc['patterns'] as $pat ) {
				$rules[] = array(
					'pattern'  => $pat,
					'category' => $svc['category'],
					'label'    => $svc['label'],
					'target'   => $svc['target'],
				);
			}
		}

		// Custom admin rules: pattern|category|label
		$custom_raw = isset( $settings['custom_block_rules'] ) ? trim( (string) $settings['custom_block_rules'] ) : '';
		if ( '' !== $custom_raw ) {
			$lines = preg_split( '/\r\n|\r|\n/', $custom_raw );
			if ( is_array( $lines ) ) {
				foreach ( $lines as $line ) {
					$line = trim( $line );
					if ( '' === $line || 0 === strpos( $line, '#' ) ) {
						continue;
					}
					$parts = array_map( 'trim', explode( '|', $line ) );
					$pat   = isset( $parts[0] ) ? $parts[0] : '';
					$cat   = isset( $parts[1] ) && in_array( $parts[1], array( 'functional', 'analytics', 'marketing' ), true ) ? $parts[1] : 'marketing';
					$lbl   = isset( $parts[2] ) && '' !== $parts[2] ? $parts[2] : $pat;
					$tgt   = isset( $parts[3] ) && 'iframe' === $parts[3] ? 'iframe' : 'script';
					if ( strlen( $pat ) >= 3 ) {
						$rules[] = array(
							'pattern'  => $pat,
							'category' => $cat,
							'label'    => $lbl,
							'target'   => $tgt,
						);
					}
				}
			}
		}

		return $rules;
	}

	/**
	 * Hold back non-essential enqueued `<script>` tags prior to consent (`type="text/plain"`).
	 *
	 * @param string $tag    HTML `<script>` tag.
	 * @param string $handle WP script handle.
	 * @param string $src    Script URL.
	 * @return string
	 */
	public static function filter_enqueued_script_tag( $tag, $handle, $src ) {
		if ( ! self::should_run_on_request() ) {
			return $tag;
		}
		$settings = Gawao_Cookie_Consent::get_settings();
		if ( '1' !== (string) $settings['script_blocker_enabled'] ) {
			return $tag;
		}
		if ( 'notice_only' === (string) $settings['compliance_mode'] ) {
			return $tag;
		}

		// Never block core/essential handles or our own consent script
		$safe_prefixes = array( 'jquery', 'wp-', 'gawao-cookie', 'cf-turnstile' );
		foreach ( $safe_prefixes as $pfx ) {
			if ( 0 === strpos( (string) $handle, $pfx ) ) {
				return $tag;
			}
		}
		if ( false !== strpos( $tag, 'data-gawao-consent' ) || false !== strpos( $tag, 'data-cookieconsent="ignore"' ) ) {
			return $tag;
		}

		$rules   = self::get_active_blocking_rules();
		$haystack = $src . ' ' . $tag;

		foreach ( $rules as $rule ) {
			if ( 'script' !== $rule['target'] ) {
				continue;
			}
			if ( false !== stripos( $haystack, $rule['pattern'] ) ) {
				$cat = esc_attr( $rule['category'] );
				$lbl = esc_attr( $rule['label'] );

				if ( preg_match( '/\btype\s*=\s*["\'][^"\']*["\']/i', $tag ) ) {
					$modified = preg_replace(
						'/\btype\s*=\s*["\'][^"\']*["\']/i',
						'type="text/plain" data-gawao-consent="' . $cat . '" data-gawao-service="' . $lbl . '"',
						$tag,
						1
					);
				} else {
					$modified = preg_replace(
						'/<script\b/i',
						'<script type="text/plain" data-gawao-consent="' . $cat . '" data-gawao-service="' . $lbl . '"',
						$tag,
						1
					);
				}
				return is_string( $modified ) ? $modified : $tag;
			}
		}

		return $tag;
	}

	/**
	 * Transform matching third-party `<iframe>` embeds in post content into accessible privacy placeholders.
	 *
	 * @param string $content Post HTML content.
	 * @return string
	 */
	public static function filter_content_iframes( $content ) {
		if ( '' === $content || false === stripos( $content, '<iframe' ) ) {
			return $content;
		}
		if ( ! self::should_run_on_request() ) {
			return $content;
		}
		$settings = Gawao_Cookie_Consent::get_settings();
		if ( '1' !== (string) $settings['iframe_blocker_enabled'] || 'notice_only' === (string) $settings['compliance_mode'] ) {
			return $content;
		}

		$rules        = self::get_active_blocking_rules();
		$iframe_rules = array_values(
			array_filter(
				$rules,
				function ( $r ) {
					return 'iframe' === $r['target'];
				}
			)
		);
		if ( empty( $iframe_rules ) ) {
			return $content;
		}

		$lang    = Gawao_Cookie_I18n::detect_frontend_lang();
		$strings = Gawao_Cookie_I18n::get_frontend_strings( $lang );

		$cat_labels = array(
			'functional' => $strings['cat_functional_title'],
			'analytics'  => $strings['cat_analytics_title'],
			'marketing'  => $strings['cat_marketing_title'],
		);

		$updated = preg_replace_callback(
			'/<iframe\b[^>]*\bsrc\s*=\s*["\']([^"\']+)["\'][^>]*>.*?<\/iframe>/is',
			function ( $m ) use ( $iframe_rules, $strings, $cat_labels ) {
				$full_iframe = $m[0];
				$iframe_src  = $m[1];

				if ( false !== strpos( $full_iframe, 'data-gawao-ignore' ) ) {
					return $full_iframe;
				}

				$matched_rule = null;
				foreach ( $iframe_rules as $rule ) {
					if ( false !== stripos( $iframe_src, $rule['pattern'] ) ) {
						$matched_rule = $rule;
						break;
					}
				}
				if ( ! $matched_rule ) {
					return $full_iframe;
				}

				$cat       = $matched_rule['category'];
				$cat_title = isset( $cat_labels[ $cat ] ) ? $cat_labels[ $cat ] : ucfirst( $cat );
				$svc_label = $matched_rule['label'];

				$title = str_replace(
					array( '{service}', '{category}' ),
					array( $svc_label, $cat_title ),
					$strings['embed_blocked_title']
				);
				$desc  = str_replace(
					array( '{service}', '{category}' ),
					array( $svc_label, $cat_title ),
					$strings['embed_blocked_desc']
				);
				$btn_always = str_replace( '{category}', $cat_title, $strings['embed_btn_always'] );

				// Base64 encode exact original iframe so restoration preserves width/height/allowfullscreen/title 100%
				$b64 = base64_encode( $full_iframe );

				return sprintf(
					'<div class="gawao-cc-embed-placeholder" data-gawao-embed-cat="%1$s" data-gawao-iframe-b64="%2$s">' .
						'<div class="gawao-cc-embed-inner">' .
							'<span class="gawao-cc-embed-icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M12 8v4"/><circle cx="12" cy="16" r="1"/></svg></span>' .
							'<strong class="gawao-cc-embed-title">%3$s</strong>' .
							'<p class="gawao-cc-embed-desc">%4$s</p>' .
							'<div class="gawao-cc-embed-actions">' .
								'<button type="button" class="gawao-cc-btn gawao-cc-btn-outline gawao-cc-embed-once">%5$s</button>' .
								'<button type="button" class="gawao-cc-btn gawao-cc-btn-primary gawao-cc-embed-always" data-allow-cat="%1$s">%6$s</button>' .
							'</div>' .
						'</div>' .
					'</div>',
					esc_attr( $cat ),
					esc_attr( $b64 ),
					esc_html( $title ),
					esc_html( $desc ),
					esc_html( $strings['embed_btn_once'] ),
					esc_html( $btn_always )
				);
			},
			$content
		);

		return is_string( $updated ) ? $updated : $content;
	}

	/**
	 * Enqueue lightweight zero-jQuery CSS & JS on public pages.
	 *
	 * @return void
	 */
	public static function enqueue_frontend_assets() {
		if ( ! self::should_run_on_request() ) {
			return;
		}

		$settings = Gawao_Cookie_Consent::get_settings();
		$lang     = Gawao_Cookie_I18n::detect_frontend_lang();
		$strings  = Gawao_Cookie_I18n::get_frontend_strings( $lang );

		wp_enqueue_style(
			'gawao-cookie-consent',
			GAWAO_COOKIE_URL . 'assets/css/cookie-frontend.css',
			array(),
			GAWAO_COOKIE_VERSION
		);

		$brand = sanitize_hex_color( (string) $settings['primary_color'] );
		if ( ! $brand ) {
			$brand = '#1a73e8';
		}
		wp_add_inline_style(
			'gawao-cookie-consent',
			':root{--gawao-cc-primary:' . $brand . ';}'
		);

		wp_enqueue_script(
			'gawao-cookie-consent',
			GAWAO_COOKIE_URL . 'assets/js/cookie-frontend.js',
			array(),
			GAWAO_COOKIE_VERSION,
			true
		);

		// Build active client-side script pattern list for dynamic JS blocking / cookie shredding
		$rules          = self::get_active_blocking_rules();
		$script_rules   = array();
		foreach ( $rules as $r ) {
			if ( 'script' === $r['target'] ) {
				$script_rules[] = array(
					'pattern'  => $r['pattern'],
					'category' => $r['category'],
				);
			}
		}

		$config = array(
			'complianceMode'    => (string) $settings['compliance_mode'],
			'policyVersion'     => (string) $settings['policy_version'],
			'expiryDays'        => max( 1, min( 730, absint( $settings['consent_expiry_days'] ) ) ),
			'respectGpc'        => ( '1' === (string) $settings['respect_gpc'] ),
			'respectDnt'        => ( '1' === (string) $settings['respect_dnt'] ),
			'hideForBots'       => ( '1' === (string) $settings['hide_for_bots'] ),
			'mirrorJsCookie'    => ( '1' === (string) $settings['mirror_js_cookie'] ),
			'shredOnRevoke'     => ( '1' === (string) $settings['shred_cookies_on_revoke'] ),
			'reloadOnRevoke'    => ( '1' === (string) $settings['reload_on_revoke'] ),
			'gcmEnabled'        => ( '1' === (string) $settings['gcm_enabled'] ),
			'uetEnabled'        => ( '1' === (string) $settings['uet_consent_enabled'] ),
			'wpConsentBridge'   => ( '1' === (string) $settings['wp_consent_api_bridge'] ),
			'logEnabled'        => ( '1' === (string) $settings['consent_log_enabled'] ),
			'logEndpoint'       => esc_url_raw( rest_url( 'gawao-consent/v1/log' ) ),
			'dsarEndpoint'      => esc_url_raw( rest_url( 'gawao-consent/v1/dsar' ) ),
			'lang'              => $lang,
			'scriptRules'       => $script_rules,
			'i18n'              => array(
				'receiptNone'     => $strings['receipt_none'],
				'gpcHonored'      => $strings['gpc_honored'],
				'ccpaSaved'       => $strings['ccpa_dns_saved'],
				'dsarSuccessTpl'  => $strings['dsar_success'],
				'statusAccepted'  => $strings['btn_accept_all'],
				'statusRejected'  => $strings['btn_reject_all'],
				'statusCustom'    => $strings['btn_customize'],
			),
		);

		wp_add_inline_script(
			'gawao-cookie-consent',
			'window.gawaoCookieConfig = ' . wp_json_encode( $config ) . ';',
			'before'
		);
	}

	/**
	 * Render Zero-CLS Cookie Banner, 2nd-Layer Granular Preferences Modal, and Floating Revisit Pill.
	 *
	 * Hidden via `[hidden]` attribute until `cookie-frontend.js` verifies no current consent exists,
	 * ensuring 0.000 Cumulative Layout Shift (CLS) and zero flash for returning visitors!
	 *
	 * @return void
	 */
	public static function render_banner_and_modal() {
		if ( ! self::should_run_on_request() ) {
			return;
		}

		$settings    = Gawao_Cookie_Consent::get_settings();
		$lang        = Gawao_Cookie_I18n::detect_frontend_lang();
		$s           = Gawao_Cookie_I18n::get_frontend_strings( $lang );
		$privacy_url = Gawao_Cookie_Consent::get_privacy_policy_url( $lang );
		$cookie_url  = trim( (string) $settings['cookie_policy_url'] );

		$layout      = in_array( $settings['layout_type'], array( 'card', 'bar', 'modal' ), true ) ? $settings['layout_type'] : 'card';
		$pos         = (string) $settings['banner_position'];
		$theme       = in_array( $settings['theme_mode'], array( 'auto', 'light', 'dark' ), true ) ? $settings['theme_mode'] : 'auto';
		$equal_rej   = ( '1' === (string) $settings['equal_reject_button'] );
		$show_pills  = ( '1' === (string) $settings['show_category_pills'] );
		$revisit_on  = ( '1' === (string) $settings['revisit_pill_enabled'] );
		$revisit_pos = ( 'bottom-right' === (string) $settings['revisit_pill_position'] ) ? 'is-right' : 'is-left';
		$revisit_txt = ( '1' === (string) $settings['revisit_pill_text_on'] );
		?>
		<div id="gawao-cc-root"
			class="gawao-cc-root is-theme-<?php echo esc_attr( $theme ); ?>"
			data-layout="<?php echo esc_attr( $layout ); ?>"
			data-position="<?php echo esc_attr( $pos ); ?>">

			<?php if ( 'modal' === $layout ) : ?>
				<div id="gawao-cc-banner-backdrop" class="gawao-cc-backdrop" hidden></div>
			<?php endif; ?>

			<!-- LAYER 1: COOKIE CONSENT BANNER -->
			<section id="gawao-cc-banner"
				class="gawao-cc-banner is-layout-<?php echo esc_attr( $layout ); ?> is-pos-<?php echo esc_attr( $pos ); ?>"
				role="dialog"
				aria-modal="<?php echo 'modal' === $layout ? 'true' : 'false'; ?>"
				aria-labelledby="gawao-cc-banner-title"
				aria-describedby="gawao-cc-banner-desc"
				hidden>
				<div class="gawao-cc-banner-body">
					<div class="gawao-cc-banner-text">
						<div class="gawao-cc-title-row">
							<span class="gawao-cc-shield-ic" aria-hidden="true">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
							</span>
							<h2 id="gawao-cc-banner-title" class="gawao-cc-title"><?php echo esc_html( $s['banner_title'] ); ?></h2>
						</div>
						<p id="gawao-cc-banner-desc" class="gawao-cc-desc">
							<?php echo esc_html( $s['banner_desc'] ); ?>
							<?php if ( '' !== $privacy_url ) : ?>
								<a href="<?php echo esc_url( $privacy_url ); ?>" class="gawao-cc-link"><?php echo esc_html( $s['privacy_link_label'] ); ?></a>
							<?php endif; ?>
							<?php if ( '' !== $cookie_url ) : ?>
								<?php if ( '' !== $privacy_url ) : ?> &middot; <?php endif; ?>
								<a href="<?php echo esc_url( $cookie_url ); ?>" class="gawao-cc-link"><?php echo esc_html( $s['cookie_link_label'] ); ?></a>
							<?php endif; ?>
						</p>

						<?php if ( $show_pills ) : ?>
							<div class="gawao-cc-quick-cats">
								<span class="gawao-cc-chip is-locked">
									<input type="checkbox" checked disabled aria-label="<?php echo esc_attr( $s['cat_necessary_title'] ); ?>" />
									<span><?php echo esc_html( preg_replace( '/\s*\(.*?\)\s*/', '', $s['cat_necessary_title'] ) ); ?></span>
								</span>
								<label class="gawao-cc-chip">
									<input type="checkbox" data-gawao-quick-cat="functional" />
									<span><?php echo esc_html( preg_replace( '/\s*\(.*?\)\s*/', '', $s['cat_functional_title'] ) ); ?></span>
								</label>
								<label class="gawao-cc-chip">
									<input type="checkbox" data-gawao-quick-cat="analytics" />
									<span><?php echo esc_html( preg_replace( '/\s*\(.*?\)\s*/', '', $s['cat_analytics_title'] ) ); ?></span>
								</label>
								<label class="gawao-cc-chip">
									<input type="checkbox" data-gawao-quick-cat="marketing" />
									<span><?php echo esc_html( preg_replace( '/\s*\(.*?\)\s*/', '', $s['cat_marketing_title'] ) ); ?></span>
								</label>
							</div>
						<?php endif; ?>
					</div>

					<div class="gawao-cc-banner-actions">
						<button type="button" class="gawao-cc-btn gawao-cc-btn-ghost" data-gawao-action="open-modal">
							<?php echo esc_html( $s['btn_customize'] ); ?>
						</button>
						<button type="button" class="gawao-cc-btn <?php echo $equal_rej ? 'gawao-cc-btn-equal-reject' : 'gawao-cc-btn-outline'; ?>" data-gawao-action="reject-all">
							<?php echo esc_html( $s['btn_reject_all'] ); ?>
						</button>
						<button type="button" class="gawao-cc-btn gawao-cc-btn-primary" data-gawao-action="accept-all">
							<?php echo esc_html( $s['btn_accept_all'] ); ?>
						</button>
					</div>
				</div>
			</section>

			<!-- LAYER 2: GRANULAR PREFERENCES CENTER MODAL -->
			<div id="gawao-cc-modal-wrap" class="gawao-cc-modal-wrap" hidden>
				<div class="gawao-cc-backdrop" data-gawao-action="close-modal"></div>
				<div class="gawao-cc-modal" role="dialog" aria-modal="true" aria-labelledby="gawao-cc-modal-title">
					<div class="gawao-cc-modal-head">
						<div class="gawao-cc-title-row">
							<span class="gawao-cc-shield-ic" aria-hidden="true">
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
							</span>
							<h2 id="gawao-cc-modal-title" class="gawao-cc-modal-title"><?php echo esc_html( $s['modal_title'] ); ?></h2>
						</div>
						<button type="button" class="gawao-cc-close" data-gawao-action="close-modal" aria-label="Close">&times;</button>
					</div>

					<div class="gawao-cc-modal-body">
						<p class="gawao-cc-modal-intro"><?php echo esc_html( $s['modal_intro'] ); ?></p>

						<div id="gawao-cc-gpc-banner" class="gawao-cc-gpc-notice" hidden>
							<span aria-hidden="true">&#128737;</span>
							<span><?php echo esc_html( $s['gpc_honored'] ); ?></span>
						</div>

						<!-- Category 1: Strictly Necessary -->
						<div class="gawao-cc-cat-card">
							<div class="gawao-cc-cat-top">
								<strong><?php echo esc_html( $s['cat_necessary_title'] ); ?></strong>
								<span class="gawao-cc-badge-always"><?php echo esc_html( $s['always_active'] ); ?></span>
							</div>
							<p><?php echo esc_html( $s['cat_necessary_desc'] ); ?></p>
						</div>

						<!-- Category 2: Functional -->
						<div class="gawao-cc-cat-card">
							<div class="gawao-cc-cat-top">
								<label for="gawao-cc-toggle-functional"><strong><?php echo esc_html( $s['cat_functional_title'] ); ?></strong></label>
								<label class="gawao-cc-switch">
									<input type="checkbox" id="gawao-cc-toggle-functional" data-gawao-cat="functional" />
									<span class="gawao-cc-slider"></span>
								</label>
							</div>
							<p><?php echo esc_html( $s['cat_functional_desc'] ); ?></p>
						</div>

						<!-- Category 3: Analytics -->
						<div class="gawao-cc-cat-card">
							<div class="gawao-cc-cat-top">
								<label for="gawao-cc-toggle-analytics"><strong><?php echo esc_html( $s['cat_analytics_title'] ); ?></strong></label>
								<label class="gawao-cc-switch">
									<input type="checkbox" id="gawao-cc-toggle-analytics" data-gawao-cat="analytics" />
									<span class="gawao-cc-slider"></span>
								</label>
							</div>
							<p><?php echo esc_html( $s['cat_analytics_desc'] ); ?></p>
						</div>

						<!-- Category 4: Marketing -->
						<div class="gawao-cc-cat-card">
							<div class="gawao-cc-cat-top">
								<label for="gawao-cc-toggle-marketing"><strong><?php echo esc_html( $s['cat_marketing_title'] ); ?></strong></label>
								<label class="gawao-cc-switch">
									<input type="checkbox" id="gawao-cc-toggle-marketing" data-gawao-cat="marketing" />
									<span class="gawao-cc-slider"></span>
								</label>
							</div>
							<p><?php echo esc_html( $s['cat_marketing_desc'] ); ?></p>
						</div>

						<!-- Live Consent Receipt Box inside Modal -->
						<div id="gawao-cc-modal-receipt" class="gawao-cc-receipt-mini" hidden>
							<div><span><?php echo esc_html( $s['receipt_id_label'] ); ?>:</span> <code id="gawao-cc-receipt-uuid">--</code></div>
							<div><span><?php echo esc_html( $s['receipt_version'] ); ?>:</span> <strong id="gawao-cc-receipt-ver">--</strong> &middot; <span id="gawao-cc-receipt-date">--</span></div>
						</div>
					</div>

					<div class="gawao-cc-modal-foot">
						<button type="button" class="gawao-cc-btn gawao-cc-btn-outline" data-gawao-action="reject-all">
							<?php echo esc_html( $s['btn_reject_all'] ); ?>
						</button>
						<div class="gawao-cc-modal-foot-right">
							<button type="button" class="gawao-cc-btn gawao-cc-btn-outline" data-gawao-action="save-custom">
								<?php echo esc_html( $s['btn_save_prefs'] ); ?>
							</button>
							<button type="button" class="gawao-cc-btn gawao-cc-btn-primary" data-gawao-action="accept-all">
								<?php echo esc_html( $s['btn_accept_all'] ); ?>
							</button>
						</div>
					</div>
				</div>
			</div>

			<?php if ( $revisit_on ) : ?>
				<!-- FLOATING RE-CONSENT / WITHDRAW CONSENT PILL -->
				<button type="button"
					id="gawao-cc-revisit"
					class="gawao-cc-revisit <?php echo esc_attr( $revisit_pos ); ?> <?php echo $revisit_txt ? 'has-label' : ''; ?>"
					data-gawao-action="open-modal"
					title="<?php echo esc_attr( $s['revisit_label'] ); ?>"
					aria-label="<?php echo esc_attr( $s['revisit_label'] ); ?>"
					hidden>
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
					<?php if ( $revisit_txt ) : ?>
						<span><?php echo esc_html( $s['revisit_label'] ); ?></span>
					<?php endif; ?>
				</button>
			<?php endif; ?>
		</div>
		<?php
	}
}

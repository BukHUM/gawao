<?php
/**
 * Shortcodes for Privacy / Cookie Policy Pages & Data Subject Self-Service:
 *   - `[gawao_cookie_audit_table]`       Live categorized Cookie & Storage Declaration Table (9 languages)
 *   - `[gawao_cookie_settings_button]`   Button/Link to reopen Cookie Preferences Modal
 *   - `[gawao_consent_receipt]`          Live Visitor Consent Receipt UUID, Status & 1-Click Withdraw Card
 *   - `[gawao_dsar_form]`                7-Right Thailand PDPA & EU GDPR DSAR Request Form + DPO Card
 *   - `[gawao_do_not_sell]`              CCPA / CPRA "Do Not Sell or Share My Personal Information" Opt-Out
 *
 * @package Gawao_Cookie_Consent
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Cookie_Shortcodes {

	/**
	 * Register shortcodes and optional legacy aliases.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'gawao_cookie_audit_table', array( __CLASS__, 'render_cookie_audit_table' ) );
		add_shortcode( 'gawao_cookie_settings_button', array( __CLASS__, 'render_settings_button' ) );
		add_shortcode( 'gawao_consent_receipt', array( __CLASS__, 'render_consent_receipt' ) );
		add_shortcode( 'gawao_dsar_form', array( __CLASS__, 'render_dsar_form' ) );
		add_shortcode( 'gawao_do_not_sell', array( __CLASS__, 'render_do_not_sell' ) );

		$settings = Gawao_Cookie_Consent::get_settings();
		if ( '1' === (string) $settings['legacy_shortcodes'] ) {
			$aliases = array(
				'cookie_audit'          => 'render_cookie_audit_table',
				'cmplz-cookies'         => 'render_cookie_audit_table',
				'wt_cli_manage_consent' => 'render_settings_button',
				'cmplz-manage-consent'  => 'render_settings_button',
			);
			foreach ( $aliases as $tag => $method ) {
				if ( ! shortcode_exists( $tag ) ) {
					add_shortcode( $tag, array( __CLASS__, $method ) );
				}
			}
		}
	}

	/**
	 * Ensure frontend CSS/JS are loaded even if banner is hidden for admins on a policy preview page.
	 *
	 * @return void
	 */
	private static function ensure_styles() {
		if ( ! wp_style_is( 'gawao-cookie-consent', 'enqueued' ) ) {
			wp_enqueue_style(
				'gawao-cookie-consent',
				GAWAO_COOKIE_URL . 'assets/css/cookie-frontend.css',
				array(),
				GAWAO_COOKIE_VERSION
			);
		}
	}

	/**
	 * `[gawao_cookie_audit_table category="all"]`
	 *
	 * @param array<string,string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_cookie_audit_table( $atts = array() ) {
		self::ensure_styles();
		$atts = shortcode_atts(
			array(
				'category' => 'all',
			),
			$atts,
			'gawao_cookie_audit_table'
		);

		$filter_cat = sanitize_key( $atts['category'] );
		$lang       = Gawao_Cookie_I18n::detect_frontend_lang();
		$s          = Gawao_Cookie_I18n::get_frontend_strings( $lang );
		$inventory  = Gawao_Cookie_Consent::get_cookie_inventory();

		$cat_titles = array(
			'necessary'  => $s['cat_necessary_title'],
			'functional' => $s['cat_functional_title'],
			'analytics'  => $s['cat_analytics_title'],
			'marketing'  => $s['cat_marketing_title'],
		);

		$grouped = array(
			'necessary'  => array(),
			'functional' => array(),
			'analytics'  => array(),
			'marketing'  => array(),
		);

		foreach ( $inventory as $row ) {
			$c = isset( $row['category'] ) && isset( $grouped[ $row['category'] ] ) ? $row['category'] : 'functional';
			if ( 'all' !== $filter_cat && $filter_cat !== $c ) {
				continue;
			}
			$grouped[ $c ][] = $row;
		}

		ob_start();
		?>
		<div class="gawao-cc-audit-wrap">
			<?php foreach ( $grouped as $cat_slug => $rows ) : ?>
				<?php
				if ( empty( $rows ) ) {
					continue;
				}
				?>
				<div class="gawao-cc-audit-group">
					<h3 class="gawao-cc-audit-heading"><?php echo esc_html( $cat_titles[ $cat_slug ] ); ?></h3>
					<div class="gawao-cc-table-scroll">
						<table class="gawao-cc-audit-table">
							<thead>
								<tr>
									<th><?php echo esc_html( $s['audit_col_name'] ); ?></th>
									<th><?php echo esc_html( $s['audit_col_provider'] ); ?></th>
									<th><?php echo esc_html( $s['audit_col_type'] ); ?></th>
									<th><?php echo esc_html( $s['audit_col_duration'] ); ?></th>
									<th><?php echo esc_html( $s['audit_col_purpose'] ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $rows as $item ) : ?>
									<?php
									$purpose = ( 'th' === $lang && ! empty( $item['purpose_th'] ) )
										? $item['purpose_th']
										: ( ! empty( $item['purpose_en'] ) ? $item['purpose_en'] : ( $item['purpose_th'] ?? '' ) );
									?>
									<tr>
										<td><code><?php echo esc_html( (string) ( $item['name'] ?? '' ) ); ?></code></td>
										<td><?php echo esc_html( (string) ( $item['provider'] ?? '' ) ); ?></td>
										<td><span class="gawao-cc-type-pill"><?php echo esc_html( (string) ( $item['type'] ?? 'HTTP Cookie' ) ); ?></span></td>
										<td><?php echo esc_html( (string) ( $item['duration'] ?? '' ) ); ?></td>
										<td><?php echo esc_html( (string) $purpose ); ?></td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * `[gawao_cookie_settings_button label="..."]`
	 *
	 * @param array<string,string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_settings_button( $atts = array() ) {
		self::ensure_styles();
		$lang = Gawao_Cookie_I18n::detect_frontend_lang();
		$s    = Gawao_Cookie_I18n::get_frontend_strings( $lang );

		$atts = shortcode_atts(
			array(
				'label' => $s['btn_customize'],
				'style' => 'button', // button | link
			),
			$atts,
			'gawao_cookie_settings_button'
		);

		if ( 'link' === $atts['style'] ) {
			return sprintf(
				'<a href="#cookie-settings" class="gawao-open-cookie-settings gawao-cc-inline-link" data-gawao-action="open-modal">%s</a>',
				esc_html( $atts['label'] )
			);
		}

		return sprintf(
			'<button type="button" class="gawao-cc-btn gawao-cc-btn-outline gawao-open-cookie-settings" data-gawao-action="open-modal">%s</button>',
			esc_html( $atts['label'] )
		);
	}

	/**
	 * `[gawao_consent_receipt]` — Interactive Proof-of-Consent Receipt & 1-Click Withdraw Card.
	 *
	 * @return string
	 */
	public static function render_consent_receipt() {
		self::ensure_styles();
		$lang = Gawao_Cookie_I18n::detect_frontend_lang();
		$s    = Gawao_Cookie_I18n::get_frontend_strings( $lang );

		ob_start();
		?>
		<div class="gawao-cc-receipt-card" data-gawao-receipt-box="1">
			<div class="gawao-cc-receipt-hd">
				<span class="gawao-cc-shield-ic" aria-hidden="true">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
				</span>
				<strong><?php echo esc_html( $s['receipt_heading'] ); ?></strong>
			</div>
			<dl class="gawao-cc-receipt-grid">
				<div>
					<dt><?php echo esc_html( $s['receipt_status'] ); ?></dt>
					<dd data-gawao-rc-status><?php echo esc_html( $s['receipt_none'] ); ?></dd>
				</div>
				<div>
					<dt><?php echo esc_html( $s['receipt_id_label'] ); ?></dt>
					<dd><code data-gawao-rc-id>--</code></dd>
				</div>
				<div>
					<dt><?php echo esc_html( $s['receipt_version'] ); ?></dt>
					<dd data-gawao-rc-ver>--</dd>
				</div>
				<div>
					<dt><?php echo esc_html( $s['receipt_updated'] ); ?></dt>
					<dd data-gawao-rc-date>--</dd>
				</div>
			</dl>
			<div class="gawao-cc-receipt-actions">
				<button type="button" class="gawao-cc-btn gawao-cc-btn-primary gawao-open-cookie-settings" data-gawao-action="open-modal">
					<?php echo esc_html( $s['btn_customize'] ); ?>
				</button>
				<button type="button" class="gawao-cc-btn gawao-cc-btn-outline" data-gawao-action="withdraw-consent">
					<?php echo esc_html( $s['btn_withdraw'] ); ?>
				</button>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * `[gawao_dsar_form]` — Thailand PDPA (ม.19, 30-36) & EU GDPR (Art. 7, 15-21) Self-Service Request Portal.
	 *
	 * @return string
	 */
	public static function render_dsar_form() {
		self::ensure_styles();
		$settings = Gawao_Cookie_Consent::get_settings();
		if ( '1' !== (string) $settings['dsar_enabled'] ) {
			return '';
		}

		$lang  = Gawao_Cookie_I18n::detect_frontend_lang();
		$s     = Gawao_Cookie_I18n::get_frontend_strings( $lang );
		$types = Gawao_Cookie_I18n::get_dsar_request_types( $lang );

		$controller = trim( (string) $settings['controller_name'] );
		$dpo_name   = trim( (string) $settings['dpo_name'] );
		$dpo_email  = trim( (string) $settings['dpo_email'] );
		$dpo_phone  = trim( (string) $settings['dpo_phone'] );
		$address    = trim( (string) $settings['controller_address'] );

		ob_start();
		?>
		<div class="gawao-cc-dsar-card">
			<h3 class="gawao-cc-dsar-title"><?php echo esc_html( $s['dsar_title'] ); ?></h3>
			<p class="gawao-cc-dsar-intro"><?php echo esc_html( $s['dsar_intro'] ); ?></p>

			<?php if ( '' !== $controller || '' !== $dpo_email ) : ?>
				<div class="gawao-cc-dpo-box">
					<?php if ( '' !== $controller ) : ?>
						<div><strong><?php echo esc_html( 'th' === $lang ? 'ผู้ควบคุมข้อมูลส่วนบุคคล (Data Controller):' : 'Data Controller:' ); ?></strong> <?php echo esc_html( $controller ); ?></div>
					<?php endif; ?>
					<?php if ( '' !== $dpo_name || '' !== $dpo_email ) : ?>
						<div>
							<strong><?php echo esc_html( 'th' === $lang ? 'เจ้าหน้าที่คุ้มครองข้อมูลส่วนบุคคล (DPO):' : 'Data Protection Officer (DPO):' ); ?></strong>
							<?php if ( '' !== $dpo_name ) : ?>
								<?php echo esc_html( $dpo_name ); ?>
							<?php endif; ?>
							<?php if ( '' !== $dpo_email ) : ?>
								(<a href="mailto:<?php echo esc_attr( $dpo_email ); ?>"><?php echo esc_html( $dpo_email ); ?></a>)
							<?php endif; ?>
							<?php if ( '' !== $dpo_phone ) : ?>
								&middot; <?php echo esc_html( $dpo_phone ); ?>
							<?php endif; ?>
						</div>
					<?php endif; ?>
					<?php if ( '' !== $address ) : ?>
						<div><strong><?php echo esc_html( 'th' === $lang ? 'สถานที่ติดต่อ:' : 'Address:' ); ?></strong> <?php echo esc_html( $address ); ?></div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<form class="gawao-cc-dsar-form" data-gawao-dsar-form="1" data-lang="<?php echo esc_attr( $lang ); ?>">
				<!-- Anti-bot honeypot -->
				<div style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">
					<label>Website <input type="text" name="website_hp" tabindex="-1" autocomplete="off" /></label>
				</div>

				<div class="gawao-cc-dsar-row">
					<div class="gawao-cc-dsar-field">
						<label><?php echo esc_html( $s['dsar_field_name'] ); ?> <span aria-hidden="true">*</span></label>
						<input type="text" name="name" required maxlength="180" />
					</div>
					<div class="gawao-cc-dsar-field">
						<label><?php echo esc_html( $s['dsar_field_email'] ); ?> <span aria-hidden="true">*</span></label>
						<input type="email" name="email" required maxlength="180" />
					</div>
				</div>

				<div class="gawao-cc-dsar-field">
					<label><?php echo esc_html( $s['dsar_field_type'] ); ?> <span aria-hidden="true">*</span></label>
					<select name="request_type" required>
						<?php foreach ( $types as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="gawao-cc-dsar-field">
					<label><?php echo esc_html( $s['dsar_field_details'] ); ?></label>
					<textarea name="details" rows="3" maxlength="2000"></textarea>
				</div>

				<input type="hidden" name="consent_receipt_id" data-gawao-dsar-receipt="" value="" />

				<label class="gawao-cc-dsar-check">
					<input type="checkbox" name="verify_confirm" value="1" required />
					<span><?php echo esc_html( $s['dsar_verify_check'] ); ?></span>
				</label>

				<div class="gawao-cc-dsar-submit-row">
					<button type="submit" class="gawao-cc-btn gawao-cc-btn-primary">
						<?php echo esc_html( $s['dsar_btn_submit'] ); ?>
					</button>
					<div class="gawao-cc-dsar-feedback" data-gawao-dsar-msg hidden></div>
				</div>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * `[gawao_do_not_sell]` — CCPA / CPRA Opt-Out Toggle Box.
	 *
	 * @return string
	 */
	public static function render_do_not_sell() {
		self::ensure_styles();
		$lang = Gawao_Cookie_I18n::detect_frontend_lang();
		$s    = Gawao_Cookie_I18n::get_frontend_strings( $lang );

		ob_start();
		?>
		<div class="gawao-cc-dns-box">
			<button type="button" class="gawao-cc-btn gawao-cc-btn-outline" data-gawao-action="ccpa-opt-out">
				<?php echo esc_html( $s['ccpa_dns_label'] ); ?>
			</button>
			<span class="gawao-cc-dns-msg" data-gawao-dns-msg hidden><?php echo esc_html( $s['ccpa_dns_saved'] ); ?></span>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}

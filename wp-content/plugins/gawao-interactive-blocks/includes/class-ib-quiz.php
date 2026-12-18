<?php
/**
 * Module 3: Visual Product / Tool Finder Quiz Engine (CPT-Free Option Repository)
 *
 * @package Gawao_Interactive_Blocks
 * @version 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_IB_Quiz {

	/**
	 * Option key storing all Finder Quizzes (`array<string,array>`).
	 */
	const OPTION_KEY = 'gawao_ib_quizzes';

	/**
	 * Monotonic instance counter per page.
	 *
	 * @var int
	 */
	private static $instance_id = 0;

	/**
	 * Ensure the repository option exists and is seeded with the sample Finder Quiz on first install.
	 */
	public static function ensure_seeded() {
		$existing = get_option( self::OPTION_KEY, false );
		if ( false === $existing ) {
			$sample = self::get_sample_quiz();
			update_option(
				self::OPTION_KEY,
				array(
					$sample['id'] => $sample,
				),
				false
			);
		}
	}

	/**
	 * Return all saved Finder Quizzes keyed by quiz slug.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function get_all_quizzes() {
		self::ensure_seeded();
		$raw = get_option( self::OPTION_KEY, array() );
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * Retrieve a single Finder Quiz by slug.
	 *
	 * @param string $quiz_id Quiz slug.
	 * @return array<string,mixed>|null
	 */
	public static function get_quiz( $quiz_id ) {
		$slug    = sanitize_title( (string) $quiz_id );
		$quizzes = self::get_all_quizzes();
		if ( '' !== $slug && isset( $quizzes[ $slug ] ) && is_array( $quizzes[ $slug ] ) ) {
			return $quizzes[ $slug ];
		}
		return null;
	}

	/**
	 * Sanitize and persist a Finder Quiz (enforcing 2–6 questions and 2–4 outcomes).
	 *
	 * @param array<string,mixed> $raw_quiz Unsanitized quiz payload.
	 * @return array{ok:bool,id:string,error:string}
	 */
	public static function save_quiz( array $raw_quiz ) {
		$title = isset( $raw_quiz['title'] ) ? sanitize_text_field( trim( (string) $raw_quiz['title'] ) ) : '';
		if ( '' === $title ) {
			$title = 'Untitled Finder Quiz';
		}

		$raw_id = isset( $raw_quiz['id'] ) ? sanitize_title( (string) $raw_quiz['id'] ) : '';
		if ( '' === $raw_id ) {
			$raw_id = sanitize_title( $title );
		}
		if ( '' === $raw_id ) {
			$raw_id = 'quiz-' . strtolower( wp_generate_password( 6, false, false ) );
		}

		$subtitle        = isset( $raw_quiz['subtitle'] ) ? sanitize_text_field( trim( (string) $raw_quiz['subtitle'] ) ) : '';
		$ymyl_disclaimer = ! empty( $raw_quiz['ymyl_disclaimer'] ) && '1' === (string) $raw_quiz['ymyl_disclaimer'] ? '1' : '0';
		$disclaimer_text = isset( $raw_quiz['disclaimer_text'] ) ? sanitize_textarea_field( trim( (string) $raw_quiz['disclaimer_text'] ) ) : '';

		// Sanitize 2–4 Result Outcomes.
		$raw_outcomes = isset( $raw_quiz['outcomes'] ) && is_array( $raw_quiz['outcomes'] ) ? array_values( $raw_quiz['outcomes'] ) : array();
		$outcomes     = array();
		$outcome_ids  = array();

		foreach ( array_slice( $raw_outcomes, 0, 4 ) as $idx => $ro ) {
			if ( ! is_array( $ro ) ) {
				continue;
			}
			$o_title = isset( $ro['title'] ) ? sanitize_text_field( trim( (string) $ro['title'] ) ) : '';
			if ( '' === $o_title ) {
				continue;
			}
			$o_id = isset( $ro['id'] ) ? sanitize_key( (string) $ro['id'] ) : '';
			if ( '' === $o_id || in_array( $o_id, $outcome_ids, true ) ) {
				$o_id = 'outcome_' . ( $idx + 1 );
			}
			$outcome_ids[] = $o_id;

			$outcomes[] = array(
				'id'        => $o_id,
				'title'     => $o_title,
				'badge'     => isset( $ro['badge'] ) ? sanitize_text_field( trim( (string) $ro['badge'] ) ) : '',
				'desc'      => isset( $ro['desc'] ) ? sanitize_textarea_field( trim( (string) $ro['desc'] ) ) : '',
				'cta_label' => isset( $ro['cta_label'] ) ? sanitize_text_field( trim( (string) $ro['cta_label'] ) ) : '',
				'cta_url'   => isset( $ro['cta_url'] ) ? esc_url_raw( trim( (string) $ro['cta_url'] ) ) : '',
			);
		}

		if ( count( $outcomes ) < 2 ) {
			return array(
				'ok'    => false,
				'id'    => $raw_id,
				'error' => 'Please configure between 2 and 4 Result Outcomes.',
			);
		}

		// Sanitize 2–6 Questions & Option Weights.
		$raw_questions = isset( $raw_quiz['questions'] ) && is_array( $raw_quiz['questions'] ) ? array_values( $raw_quiz['questions'] ) : array();
		$questions     = array();

		foreach ( array_slice( $raw_questions, 0, 6 ) as $rq ) {
			if ( ! is_array( $rq ) ) {
				continue;
			}
			$q_text = isset( $rq['q'] ) ? sanitize_text_field( trim( (string) $rq['q'] ) ) : '';
			if ( '' === $q_text ) {
				continue;
			}

			$raw_opts = isset( $rq['options'] ) && is_array( $rq['options'] ) ? array_values( $rq['options'] ) : array();
			$options  = array();

			foreach ( array_slice( $raw_opts, 0, 5 ) as $opt ) {
				if ( ! is_array( $opt ) ) {
					continue;
				}
				$opt_label = isset( $opt['label'] ) ? sanitize_text_field( trim( (string) $opt['label'] ) ) : '';
				if ( '' === $opt_label ) {
					continue;
				}
				$raw_weights = isset( $opt['weights'] ) && is_array( $opt['weights'] ) ? $opt['weights'] : array();
				$weights     = array();
				foreach ( $outcome_ids as $oid ) {
					$pts             = isset( $raw_weights[ $oid ] ) ? intval( $raw_weights[ $oid ] ) : 0;
					$weights[ $oid ] = max( 0, min( 10, $pts ) );
				}
				$options[] = array(
					'label'   => $opt_label,
					'weights' => $weights,
				);
			}

			if ( count( $options ) >= 2 ) {
				$questions[] = array(
					'q'       => $q_text,
					'options' => $options,
				);
			}
		}

		if ( count( $questions ) < 2 ) {
			return array(
				'ok'    => false,
				'id'    => $raw_id,
				'error' => 'Please configure between 2 and 6 questions (each with at least 2 options).',
			);
		}

		$quizzes             = self::get_all_quizzes();
		$quizzes[ $raw_id ]  = array(
			'id'              => $raw_id,
			'title'           => $title,
			'subtitle'        => $subtitle,
			'ymyl_disclaimer' => $ymyl_disclaimer,
			'disclaimer_text' => $disclaimer_text,
			'outcomes'        => $outcomes,
			'questions'       => $questions,
			'updated_at'      => current_time( 'mysql' ),
		);

		update_option( self::OPTION_KEY, $quizzes, false );

		return array(
			'ok'    => true,
			'id'    => $raw_id,
			'error' => '',
		);
	}

	/**
	 * Duplicate an existing Finder Quiz with a unique `-copy` slug.
	 *
	 * @param string $quiz_id Source quiz slug.
	 * @return string|false New quiz slug or false on failure.
	 */
	public static function duplicate_quiz( $quiz_id ) {
		$source = self::get_quiz( $quiz_id );
		if ( null === $source ) {
			return false;
		}
		$quizzes = self::get_all_quizzes();
		$base    = $source['id'] . '-copy';
		$new_id  = $base;
		$n       = 2;
		while ( isset( $quizzes[ $new_id ] ) ) {
			$new_id = $base . '-' . $n;
			++$n;
		}

		$source['id']         = $new_id;
		$source['title']      = $source['title'] . ' (Copy)';
		$source['updated_at'] = current_time( 'mysql' );
		$quizzes[ $new_id ]   = $source;

		update_option( self::OPTION_KEY, $quizzes, false );
		return $new_id;
	}

	/**
	 * Delete a Finder Quiz by slug.
	 *
	 * @param string $quiz_id Quiz slug.
	 * @return bool
	 */
	public static function delete_quiz( $quiz_id ) {
		$slug    = sanitize_title( (string) $quiz_id );
		$quizzes = self::get_all_quizzes();
		if ( '' === $slug || ! isset( $quizzes[ $slug ] ) ) {
			return false;
		}
		unset( $quizzes[ $slug ] );
		update_option( self::OPTION_KEY, $quizzes, false );
		return true;
	}

	/**
	 * Shortcode callback for `[gawao_quiz id="..."]` and `[gawao_ib_quiz id="..."]`.
	 *
	 * @param array<string,mixed>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'   => 'sample-finder',
				'quiz' => '',
			),
			$atts,
			'gawao_ib_quiz'
		);

		$quiz_id = '' !== trim( (string) $atts['id'] ) ? (string) $atts['id'] : (string) $atts['quiz'];
		return self::render_quiz_markup( $quiz_id );
	}

	/**
	 * Dynamic Gutenberg block callback for `gawao/finder-quiz`.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$quiz_id = isset( $attributes['quizId'] ) && '' !== trim( (string) $attributes['quizId'] )
			? sanitize_title( (string) $attributes['quizId'] )
			: 'sample-finder';
		return self::render_quiz_markup( $quiz_id );
	}

	/**
	 * Render visual interactive Finder Quiz card HTML.
	 *
	 * @param string $quiz_id Target quiz slug.
	 * @return string
	 */
	public static function render_quiz_markup( $quiz_id ) {
		$quiz = self::get_quiz( $quiz_id );
		if ( null === $quiz || empty( $quiz['questions'] ) || empty( $quiz['outcomes'] ) ) {
			return '';
		}

		Gawao_Interactive_Blocks::enqueue_frontend_assets();

		++self::$instance_id;
		$uid        = 'gib-qz-' . self::$instance_id;
		$settings   = Gawao_Interactive_Blocks::get_settings();
		$theme_mode = isset( $settings['dark_mode'] ) ? $settings['dark_mode'] : 'auto';
		$total_q    = count( $quiz['questions'] );
		$first_q    = $quiz['questions'][0];

		$disclaimer = '';
		if ( ! empty( $quiz['ymyl_disclaimer'] ) && '1' === (string) $quiz['ymyl_disclaimer'] ) {
			$disclaimer = ! empty( $quiz['disclaimer_text'] )
				? (string) $quiz['disclaimer_text']
				: Gawao_IB_I18n::front( 'ymyl_disclaimer' );
		}

		$payload = array(
			'id'         => $quiz['id'],
			'outcomes'   => array_values( $quiz['outcomes'] ),
			'questions'  => array_values( $quiz['questions'] ),
			'disclaimer' => $disclaimer,
		);

		$step_text = Gawao_IB_I18n::front( 'step' ) . ' 1 ' . Gawao_IB_I18n::front( 'of' ) . ' ' . $total_q;
		$init_pct  = (int) round( 100 / max( 1, $total_q ) );

		ob_start();
		?>
		<section class="gib-box gib-qz gib-theme--<?php echo esc_attr( $theme_mode ); ?>" id="<?php echo esc_attr( $uid ); ?>" data-quiz-id="<?php echo esc_attr( $quiz['id'] ); ?>">
			<div class="gib-qz-head">
				<h3 class="gib-title"><?php echo esc_html( $quiz['title'] ); ?></h3>
				<?php if ( ! empty( $quiz['subtitle'] ) ) : ?>
					<p class="gib-qz-sub"><?php echo esc_html( $quiz['subtitle'] ); ?></p>
				<?php endif; ?>
			</div>

			<div class="gib-qz-stage">
				<div class="gib-qz-top">
					<span class="gib-qz-step"><?php echo esc_html( $step_text ); ?></span>
				</div>
				<div class="gib-prog" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) $init_pct ); ?>">
					<div class="gib-prog-bar" style="width:<?php echo esc_attr( (string) $init_pct ); ?>%"></div>
				</div>

				<div class="gib-qz-body">
					<h4 class="gib-qz-q"><?php echo esc_html( $first_q['q'] ); ?></h4>
					<div class="gib-qz-opts" role="radiogroup" aria-label="<?php echo esc_attr( $first_q['q'] ); ?>">
						<?php foreach ( $first_q['options'] as $oi => $opt ) : ?>
							<button type="button" class="gib-qz-opt" data-opt="<?php echo esc_attr( (string) $oi ); ?>" role="radio" aria-checked="false">
								<span class="gib-qz-dot" aria-hidden="true"></span>
								<span class="gib-qz-olbl"><?php echo esc_html( $opt['label'] ); ?></span>
							</button>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="gib-qz-nav">
					<button type="button" class="gib-btn-ghost gib-qz-prev" hidden><?php echo esc_html( Gawao_IB_I18n::front( 'prev_question' ) ); ?></button>
					<button type="button" class="gib-btn-pri gib-qz-next" disabled><?php echo esc_html( $total_q > 1 ? Gawao_IB_I18n::front( 'next_question' ) : Gawao_IB_I18n::front( 'see_result' ) ); ?></button>
				</div>
			</div>

			<div class="gib-qz-res" hidden></div>

			<script type="application/json" class="gib-qz-data"><?php echo wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Pre-seeded sample Finder Quiz ("WordPress Caching & Hosting Finder") for immediate 1-click testing.
	 *
	 * @return array<string,mixed>
	 */
	public static function get_sample_quiz() {
		return array(
			'id'              => 'sample-finder',
			'title'           => 'WordPress Caching & Hosting Finder',
			'subtitle'        => 'Answer 3 quick questions to find the best edge-cache & hosting stack for your WordPress site.',
			'ymyl_disclaimer' => '0',
			'disclaimer_text' => '',
			'outcomes'        => array(
				array(
					'id'        => 'edge_vps',
					'title'     => 'Cloudflare Full-Page Edge Cache + Cloud VPS',
					'badge'     => 'Maximum Speed (CF=HIT)',
					'desc'      => 'Ideal for high-traffic editorial portals and zero-cookie WordPress builds aiming for < 40 ms global TTFB at minimal cost.',
					'cta_label' => 'Explore Edge Cache Setup',
					'cta_url'   => '#cloudflare-edge-cache',
				),
				array(
					'id'        => 'litespeed',
					'title'     => 'LiteSpeed Web Server + LSCache Hosting',
					'badge'     => 'Best Price / Performance',
					'desc'      => 'Great balance of fast server-level page caching, familiar control panels, and easy WooCommerce ESI compatibility.',
					'cta_label' => 'Compare LiteSpeed Hosts',
					'cta_url'   => '#litespeed-hosting',
				),
				array(
					'id'        => 'managed_wp',
					'title'     => 'Turnkey Managed WordPress Cloud',
					'badge'     => 'Hands-Off SLA',
					'desc'      => 'Built for teams that want automated staging, daily backups, WAF security, and 24/7 WordPress engineer support.',
					'cta_label' => 'View Managed Plans',
					'cta_url'   => '#managed-wordpress',
				),
			),
			'questions'       => array(
				array(
					'q'       => 'What kind of WordPress site are you running?',
					'options' => array(
						array(
							'label'   => 'Content / News / Affiliate Editorial Site (99% guest readers)',
							'weights' => array(
								'edge_vps'   => 3,
								'litespeed'  => 2,
								'managed_wp' => 1,
							),
						),
						array(
							'label'   => 'WooCommerce Store or Logged-In Membership Portal',
							'weights' => array(
								'edge_vps'   => 1,
								'litespeed'  => 3,
								'managed_wp' => 3,
							),
						),
						array(
							'label'   => 'Company Website, Agency Client Site, or SaaS Landing Page',
							'weights' => array(
								'edge_vps'   => 1,
								'litespeed'  => 2,
								'managed_wp' => 3,
							),
						),
					),
				),
				array(
					'q'       => 'How comfortable are you managing server & Cloudflare DNS rules?',
					'options' => array(
						array(
							'label'   => 'Comfortable with SSH, Nginx/OpenLiteSpeed & Cloudflare Cache Rules',
							'weights' => array(
								'edge_vps'   => 3,
								'litespeed'  => 1,
								'managed_wp' => 0,
							),
						),
						array(
							'label'   => 'Prefer a visual control panel (cPanel / DirectAdmin) with 1-click tools',
							'weights' => array(
								'edge_vps'   => 0,
								'litespeed'  => 3,
								'managed_wp' => 1,
							),
						),
						array(
							'label'   => 'Want 100% hands-off maintenance with 24/7 managed support',
							'weights' => array(
								'edge_vps'   => 0,
								'litespeed'  => 1,
								'managed_wp' => 3,
							),
						),
					),
				),
				array(
					'q'       => 'What is your target monthly hosting budget?',
					'options' => array(
						array(
							'label'   => 'Under $10 / month (lean & cost-optimized)',
							'weights' => array(
								'edge_vps'   => 2,
								'litespeed'  => 3,
								'managed_wp' => 0,
							),
						),
						array(
							'label'   => '$12 – $25 / month (dedicated cloud resources)',
							'weights' => array(
								'edge_vps'   => 3,
								'litespeed'  => 2,
								'managed_wp' => 1,
							),
						),
						array(
							'label'   => '$30+ / month (SLA uptime & managed engineer support)',
							'weights' => array(
								'edge_vps'   => 1,
								'litespeed'  => 1,
								'managed_wp' => 3,
							),
						),
					),
				),
			),
			'updated_at'      => '2026-12-18 00:00:00',
		);
	}
}

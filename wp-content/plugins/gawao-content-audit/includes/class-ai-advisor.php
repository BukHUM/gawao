<?php
/**
 * Gemini AI SEO Content Advisor for Gawao SEO Content Audit.
 *
 * @package Gawao_Content_Audit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_Audit_AI_Advisor {

	/**
	 * Check whether Gemini API Key is configured.
	 *
	 * @return bool
	 */
	public function is_configured() {
		return '' !== trim( (string) get_option( 'gawao_audit_gemini_api_key', '' ) );
	}

	/**
	 * Get selected Gemini model ID.
	 *
	 * @return string
	 */
	public function get_model() {
		$model = trim( (string) get_option( 'gawao_audit_gemini_model', 'gemini-2.5-flash' ) );
		if ( '' !== $model && preg_match( '/^[a-zA-Z0-9._-]+$/', $model ) ) {
			return $model;
		}
		return 'gemini-2.5-flash';
	}

	/**
	 * Get cached list of models fetched after a successful API connection.
	 *
	 * @return array<int, array{id: string, label: string}>
	 */
	public function get_cached_models() {
		$cached = get_option( 'gawao_audit_gemini_models_cache', array() );
		return is_array( $cached ) ? $cached : array();
	}

	/**
	 * Detect whether API key starts with "AQ." (used by both newer AI Studio keys and Vertex AI Express keys).
	 *
	 * @param string $api_key API key.
	 * @return bool
	 */
	public function is_aq_key( $api_key ) {
		return 0 === strpos( trim( (string) $api_key ), 'AQ.' );
	}

	/**
	 * Get resolved provider mode ('ai_studio' or 'vertex_express').
	 *
	 * @return string
	 */
	public function get_provider_mode() {
		$mode = (string) get_option( 'gawao_audit_gemini_provider_mode', 'ai_studio' );
		return ( 'vertex_express' === $mode ) ? 'vertex_express' : 'ai_studio';
	}

	/**
	 * Build the generateContent endpoint for the given provider mode.
	 *
	 * @param string $model         Model ID.
	 * @param string $provider_mode 'ai_studio' or 'vertex_express'.
	 * @return string
	 */
	private function build_endpoint_url( $model, $provider_mode = 'ai_studio' ) {
		if ( 'vertex_express' === $provider_mode ) {
			return 'https://aiplatform.googleapis.com/v1/publishers/google/models/' . rawurlencode( $model ) . ':generateContent';
		}
		return 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $model ) . ':generateContent';
	}

	/**
	 * Fetch live available Gemini models from Google API for a specific provider mode.
	 *
	 * @param string $api_key       API key.
	 * @param string $provider_mode 'ai_studio' or 'vertex_express'.
	 * @return array<int, array{id: string, label: string}>
	 */
	public function fetch_available_models( $api_key, $provider_mode = 'ai_studio' ) {
		$api_key   = trim( (string) $api_key );
		$is_vertex = ( 'vertex_express' === $provider_mode );
		$models    = array();

		$list_url = $is_vertex
			? 'https://aiplatform.googleapis.com/v1beta1/publishers/google/models?pageSize=100'
			: 'https://generativelanguage.googleapis.com/v1beta/models?pageSize=100';

		$resp = wp_remote_get(
			$list_url,
			array(
				'timeout' => 15,
				'headers' => array(
					'x-goog-api-key' => $api_key,
				),
			)
		);

		if ( ! is_wp_error( $resp ) && 200 === wp_remote_retrieve_response_code( $resp ) ) {
			$body = json_decode( wp_remote_retrieve_body( $resp ), true );
			$raw  = array();
			if ( isset( $body['models'] ) && is_array( $body['models'] ) ) {
				$raw = $body['models'];
			} elseif ( isset( $body['publisherModels'] ) && is_array( $body['publisherModels'] ) ) {
				$raw = $body['publisherModels'];
			}

			$exclude_pattern = '/(embedding|imagen|veo|tts|audio|robotics|computer-use|live|aqa|tuning|vision|learnlm)/i';
			foreach ( $raw as $item ) {
				if ( ! is_array( $item ) || empty( $item['name'] ) ) {
					continue;
				}
				if ( ! $is_vertex ) {
					$methods = isset( $item['supportedGenerationMethods'] ) && is_array( $item['supportedGenerationMethods'] )
						? $item['supportedGenerationMethods']
						: array();
					if ( ! in_array( 'generateContent', $methods, true ) ) {
						continue;
					}
				}

				$id = (string) $item['name'];
				$id = preg_replace( '#^(?:publishers/google/)?models/#', '', $id );
				if ( 0 !== strpos( $id, 'gemini-' ) || preg_match( $exclude_pattern, $id ) ) {
					continue;
				}

				$display  = ! empty( $item['displayName'] ) ? (string) $item['displayName'] : $id;
				$label    = ( $display !== $id ) ? $display . ' (' . $id . ')' : $id;
				$models[] = array(
					'id'    => $id,
					'label' => $label,
				);
			}
		}

		// Sort newest Gemini versions first (stable flash/flash-lite/pro before previews & older versions)
		if ( ! empty( $models ) ) {
			usort(
				$models,
				function( $a, $b ) {
					$score = function( $id ) {
						$ver = 0.0;
						if ( preg_match( '/^gemini-(\d+(?:\.\d+)?)/', $id, $m ) ) {
							$ver = (float) $m[1];
						} elseif ( false !== strpos( $id, 'latest' ) ) {
							$ver = 99.0;
						}
						$is_snapshot = (bool) preg_match( '/(-\d{3,4}|-exp|-preview)/i', $id );
						$tier        = 2;
						if ( false !== strpos( $id, 'flash-lite' ) ) {
							$tier = 1;
						} elseif ( false !== strpos( $id, 'flash' ) ) {
							$tier = 0;
						} elseif ( false !== strpos( $id, 'pro' ) ) {
							$tier = 2;
						}
						return array( $ver, $is_snapshot ? 1 : 0, $tier );
					};

					$sa = $score( $a['id'] );
					$sb = $score( $b['id'] );

					// Latest alias or highest version number first
					if ( $sa[0] !== $sb[0] ) {
						return ( $sb[0] > $sa[0] ) ? 1 : -1;
					}
					// Stable before preview/dated snapshots
					if ( $sa[1] !== $sb[1] ) {
						return $sa[1] - $sb[1];
					}
					// Flash / Flash-Lite before Pro
					if ( $sa[2] !== $sb[2] ) {
						return $sa[2] - $sb[2];
					}
					return strnatcasecmp( $a['id'], $b['id'] );
				}
			);
		} elseif ( $is_vertex ) {
			$models = array(
				array( 'id' => 'gemini-2.5-flash', 'label' => 'Gemini 2.5 Flash (gemini-2.5-flash)' ),
				array( 'id' => 'gemini-2.5-pro', 'label' => 'Gemini 2.5 Pro (gemini-2.5-pro)' ),
				array( 'id' => 'gemini-2.5-flash-lite', 'label' => 'Gemini 2.5 Flash-Lite (gemini-2.5-flash-lite)' ),
			);
		}

		return $models;
	}

	/**
	 * Send a lightweight generateContent ping against a specific provider mode.
	 *
	 * @param string $api_key       API key.
	 * @param string $model         Model ID.
	 * @param string $provider_mode 'ai_studio' or 'vertex_express'.
	 * @return array{ok: bool, code: int, message: string}
	 */
	private function ping_provider( $api_key, $model, $provider_mode ) {
		$url  = $this->build_endpoint_url( $model, $provider_mode );
		$resp = wp_remote_post(
			$url,
			array(
				'timeout' => 25,
				'headers' => array(
					'Content-Type'   => 'application/json',
					'x-goog-api-key' => $api_key,
				),
				'body'    => wp_json_encode(
					array(
						'contents' => array(
							array(
								'role'  => 'user',
								'parts' => array( array( 'text' => 'Reply with the single word: OK' ) ),
							),
						),
					)
				),
			)
		);

		if ( is_wp_error( $resp ) ) {
			return array( 'ok' => false, 'code' => 0, 'message' => $resp->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $resp );
		if ( 200 === $code ) {
			return array( 'ok' => true, 'code' => 200, 'message' => 'OK' );
		}

		$body = json_decode( wp_remote_retrieve_body( $resp ), true );
		$msg  = isset( $body['error']['message'] ) ? (string) $body['error']['message'] : 'HTTP ' . $code;
		return array( 'ok' => false, 'code' => $code, 'message' => $msg );
	}

	/**
	 * Extract final text output from Gemini response (skipping internal thought parts if present).
	 *
	 * @param array $body Decoded JSON response body.
	 * @return string
	 */
	private function extract_response_text( $body ) {
		if ( empty( $body['candidates'][0]['content']['parts'] ) || ! is_array( $body['candidates'][0]['content']['parts'] ) ) {
			return '';
		}
		$chunks = array();
		foreach ( $body['candidates'][0]['content']['parts'] as $part ) {
			if ( ! is_array( $part ) || ! empty( $part['thought'] ) ) {
				continue;
			}
			if ( isset( $part['text'] ) && is_string( $part['text'] ) ) {
				$chunks[] = $part['text'];
			}
		}
		return trim( implode( "\n", $chunks ) );
	}

	/**
	 * Test Gemini API key connectivity and refresh available models list.
	 * Automatically tries Google AI Studio (generativelanguage) first and falls back to Vertex AI Express
	 * for AQ. keys if AI Studio rejects the key.
	 *
	 * @param string $override_api_key Optional unsaved API key from form.
	 * @param string $override_model   Optional selected model ID from form.
	 * @return array<string, mixed>
	 */
	public function test_connection( $override_api_key = '', $override_model = '' ) {
		$api_key = '' !== trim( (string) $override_api_key )
			? trim( (string) $override_api_key )
			: trim( (string) get_option( 'gawao_audit_gemini_api_key', '' ) );

		if ( '' === $api_key ) {
			return array( 'ok' => false, 'message' => 'Please enter your Gemini API Key first.' );
		}

		$explicit_model = '' !== trim( (string) $override_model ) && preg_match( '/^[a-zA-Z0-9._-]+$/', trim( (string) $override_model ) )
			? trim( (string) $override_model )
			: '';

		// Always try AI Studio (generativelanguage.googleapis.com) first — supports both AIza... and newer AQ.... keys.
		$modes_to_try = $this->is_aq_key( $api_key )
			? array( 'ai_studio', 'vertex_express' )
			: array( 'ai_studio' );

		$errors = array();
		foreach ( $modes_to_try as $mode ) {
			$models    = $this->fetch_available_models( $api_key, $mode );
			$model_ids = wp_list_pluck( $models, 'id' );

			// Build ordered probe queue: explicit user selection -> newest live models -> saved default
			$candidates = array();
			if ( '' !== $explicit_model ) {
				$candidates[] = $explicit_model;
			}
			foreach ( array_slice( $model_ids, 0, 5 ) as $mid ) {
				if ( ! in_array( $mid, $candidates, true ) ) {
					$candidates[] = $mid;
				}
			}
			$saved_model = $this->get_model();
			if ( ! in_array( $saved_model, $candidates, true ) ) {
				$candidates[] = $saved_model;
			}

			$mode_error = 'Connection failed.';
			$tested     = array();
			while ( ! empty( $candidates ) && count( $tested ) < 6 ) {
				$candidate = array_shift( $candidates );
				if ( in_array( $candidate, $tested, true ) ) {
					continue;
				}
				$tested[] = $candidate;

				$ping = $this->ping_provider( $api_key, $candidate, $mode );
				if ( $ping['ok'] ) {
					// Make sure the working model is present in the dropdown list
					if ( ! in_array( $candidate, $model_ids, true ) ) {
						array_unshift( $models, array( 'id' => $candidate, 'label' => $candidate ) );
					}
					update_option( 'gawao_audit_gemini_provider_mode', $mode, false );
					update_option( 'gawao_audit_gemini_models_cache', $models, false );

					// Auto-heal saved model if none was working yet or user hasn't picked one
					if ( '' === $explicit_model ) {
						update_option( 'gawao_audit_gemini_model', $candidate, false );
					}

					$provider_label = ( 'vertex_express' === $mode ) ? 'Vertex AI Express' : 'Gemini AI Studio';
					return array(
						'ok'             => true,
						'message'        => 'Connected to ' . $provider_label . ' (' . $candidate . ') — ' . count( $models ) . ' models loaded!',
						'models'         => $models,
						'selected_model' => $candidate,
					);
				}

				$mode_error = $ping['message'];

				// If Google explicitly suggests a replacement model in the error message, probe it next!
				$found_suggestion = false;
				if ( preg_match_all( '/models\/(gemini-[a-zA-Z0-9._-]+)/', $ping['message'], $sm ) ) {
					foreach ( array_reverse( $sm[1] ) as $suggested ) {
						$suggested = rtrim( $suggested, '.,;:' );
						if ( ! in_array( $suggested, $tested, true ) ) {
							array_unshift( $candidates, $suggested );
							$found_suggestion = true;
						}
					}
				}

				// Stop probing further models on this provider only if auth/endpoint itself failed (not a deprecated model error)
				$is_model_deprecated = (bool) preg_match( '/no longer available|deprecated|not found/i', $ping['message'] );
				if ( in_array( $ping['code'], array( 401, 403 ), true ) && ! $found_suggestion && ! $is_model_deprecated ) {
					break;
				}
			}

			$errors[] = ( 'vertex_express' === $mode ? '[Vertex AI] ' : '[AI Studio] ' ) . $mode_error;
		}

		return array( 'ok' => false, 'message' => 'Gemini API error: ' . implode( ' | ', $errors ) );
	}

	/**
	 * Analyze a post using Gemini AI and store structured recommendation in DB.
	 *
	 * @param int $post_id Post ID.
	 * @return array|WP_Error
	 */
	public function analyze_post( $post_id ) {
		$post_id = absint( $post_id );
		$post    = get_post( $post_id );
		if ( ! $post || ! in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
			return new WP_Error( 'invalid_post', 'Post or Page not found.' );
		}

		$api_key = trim( (string) get_option( 'gawao_audit_gemini_api_key', '' ) );
		if ( '' === $api_key ) {
			return new WP_Error( 'no_api_key', 'Gemini API Key is not configured in Content Audit → Settings.' );
		}

		$audit        = Gawao_Audit_Repository::get_row( $post_id );
		$lang         = function_exists( 'pll_get_post_language' ) ? (string) pll_get_post_language( $post_id, 'slug' ) : 'en';
		$out_lang_opt = (string) get_option( 'gawao_audit_ai_lang', 'auto' );
		if ( 'auto' === $out_lang_opt ) {
			$out_lang_opt = class_exists( 'Gawao_Audit_I18n' ) ? Gawao_Audit_I18n::current_lang() : 'en';
		}
		$lang_names = array(
			'th' => 'Thai',
			'en' => 'English',
			'vi' => 'Vietnamese',
			'zh' => 'Chinese',
			'ja' => 'Japanese',
			'ko' => 'Korean',
			'de' => 'German',
			'fr' => 'French',
			'es' => 'Spanish',
		);
		$reply_lang = isset( $lang_names[ $out_lang_opt ] ) ? $lang_names[ $out_lang_opt ] : 'English';

		// Extract headings (H2/H3) & clean body excerpt
		$raw_html = (string) $post->post_content;
		$headings = array();
		if ( preg_match_all( '/<h[23][^>]*>(.*?)<\/h[23]>/is', $raw_html, $hm ) ) {
			foreach ( array_slice( $hm[1], 0, 15 ) as $h ) {
				$headings[] = trim( wp_strip_all_tags( $h ) );
			}
		}

		$plain_text = preg_replace( '/\s+/u', ' ', trim( wp_strip_all_tags( strip_shortcodes( $raw_html ) ) ) );
		$word_count = str_word_count( $plain_text );
		$char_count = mb_strlen( $plain_text, 'UTF-8' );
		$snippet    = mb_substr( $plain_text, 0, 2400, 'UTF-8' );

		// Find up to 5 indexed related posts as real internal link candidates
		$candidates = $this->get_internal_link_candidates( $post_id, $lang );

		$verdict     = $audit ? $audit->index_verdict : 'UNCHECKED';
		$coverage    = $audit ? $audit->coverage_state : 'Not inspected yet';
		$clicks      = $audit ? (int) $audit->clicks_28d : 0;
		$impressions = $audit ? (int) $audit->impressions_28d : 0;
		$ctr         = $audit ? round( (float) $audit->ctr_28d * 100, 2 ) : 0;
		$position    = $audit ? round( (float) $audit->position_28d, 1 ) : 0;
		$age_days    = max( 0, (int) floor( ( time() - strtotime( $post->post_date_gmt ) ) / DAY_IN_SECONDS ) );

		$prompt = "You are a Senior Technical SEO Strategist auditing a WordPress Tech News & IT Tips article.\n"
			. "Respond ONLY in valid JSON matching the exact schema below. Write all explanatory text in {$reply_lang} (keep suggested_titles in the article's own language: '{$lang}').\n\n"
			. "=== ARTICLE DATA ===\n"
			. "Title: {$post->post_title}\n"
			. "URL: " . get_permalink( $post_id ) . "\n"
			. "Article Language: {$lang}\n"
			. "Age: {$age_days} days (Published: {$post->post_date}, Modified: {$post->post_modified})\n"
			. "Length: {$char_count} chars (~{$word_count} Latin words)\n"
			. "Headings (H2/H3): " . ( empty( $headings ) ? '(none)' : implode( ' | ', $headings ) ) . "\n"
			. "GSC Index Verdict: {$verdict}\n"
			. "GSC Coverage State: {$coverage}\n"
			. "GSC 28-Day Traffic: {$clicks} clicks, {$impressions} impressions, {$ctr}% CTR, Avg Position {$position}\n"
			. "Indexed Related Posts on Site (for internal linking): " . ( empty( $candidates ) ? '(none found)' : implode( '; ', $candidates ) ) . "\n"
			. "Content Excerpt:\n{$snippet}\n\n"
			. "=== REQUIRED JSON SCHEMA ===\n"
			. "{\n"
			. "  \"action\": \"one of: keep_refresh | fix_ctr | boost_index | merge | noindex_or_prune\",\n"
			. "  \"priority\": \"one of: high | medium | low\",\n"
			. "  \"summary\": \"2-3 sentence diagnosis explaining why this article is performing this way and the clearest next step\",\n"
			. "  \"reasons\": [\"concrete issue 1\", \"concrete issue 2\", \"concrete issue 3\"],\n"
			. "  \"suggested_titles\": [\"better SEO/CTR title 1\", \"better SEO/CTR title 2\", \"better SEO/CTR title 3\"],\n"
			. "  \"content_improvements\": [\"specific H2/section/FAQ/example to add 1\", \"improvement 2\", \"improvement 3\"],\n"
			. "  \"internal_link_tips\": [\"specific internal link suggestion using the related posts above or topical hub\"]\n"
			. "}";

		$model = $this->get_model();
		$url   = $this->build_endpoint_url( $model, $this->get_provider_mode() );

		$resp = wp_remote_post(
			$url,
			array(
				'timeout' => 45,
				'headers' => array(
					'Content-Type'   => 'application/json',
					'x-goog-api-key' => $api_key,
				),
				'body'    => wp_json_encode(
					array(
						'contents'         => array(
							array(
								'role'  => 'user',
								'parts' => array( array( 'text' => $prompt ) ),
							),
						),
						'generationConfig' => array(
							'temperature'      => 0.35,
							'responseMimeType' => 'application/json',
						),
					)
				),
			)
		);

		if ( is_wp_error( $resp ) ) {
			return $resp;
		}

		$code = wp_remote_retrieve_response_code( $resp );
		$body = json_decode( wp_remote_retrieve_body( $resp ), true );
		if ( 200 !== $code ) {
			$msg = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . $code;
			return new WP_Error( 'gemini_error', 'Gemini API error: ' . $msg );
		}

		$text = $this->extract_response_text( $body );

		// Strip markdown code fence if model wrapped JSON
		$text   = preg_replace( '/^```(?:json)?\s*|\s*```$/i', '', $text );
		$parsed = json_decode( $text, true );
		if ( ! is_array( $parsed ) || empty( $parsed['action'] ) ) {
			return new WP_Error( 'invalid_ai_json', 'Gemini returned an unexpected response format. Please retry.' );
		}

		$allowed_actions    = array( 'keep_refresh', 'fix_ctr', 'boost_index', 'merge', 'noindex_or_prune' );
		$allowed_priorities = array( 'high', 'medium', 'low' );

		$clean = array(
			'action'               => in_array( $parsed['action'], $allowed_actions, true ) ? $parsed['action'] : 'keep_refresh',
			'priority'             => isset( $parsed['priority'] ) && in_array( $parsed['priority'], $allowed_priorities, true ) ? $parsed['priority'] : 'medium',
			'summary'              => sanitize_textarea_field( (string) ( $parsed['summary'] ?? '' ) ),
			'reasons'              => array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $parsed['reasons'] ?? array() ) ) ) ),
			'suggested_titles'     => array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $parsed['suggested_titles'] ?? array() ) ) ) ),
			'content_improvements' => array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $parsed['content_improvements'] ?? array() ) ) ) ),
			'internal_link_tips'   => array_values( array_filter( array_map( 'sanitize_text_field', (array) ( $parsed['internal_link_tips'] ?? array() ) ) ) ),
			'analyzed_at'          => current_time( 'mysql' ),
		);

		Gawao_Audit_Repository::upsert(
			$post_id,
			array(
				'ai_action'         => $clean['action'],
				'ai_priority'       => $clean['priority'],
				'ai_recommendation' => wp_json_encode( $clean, JSON_UNESCAPED_UNICODE ),
				'ai_analyzed_at'    => $clean['analyzed_at'],
			)
		);

		return $clean;
	}

	/**
	 * Get up to 5 indexed posts in the same category/language for internal linking tips.
	 *
	 * @param int    $post_id Current post ID.
	 * @param string $lang    Language slug.
	 * @return string[]
	 */
	private function get_internal_link_candidates( $post_id, $lang ) {
		global $wpdb;
		$table   = Gawao_Audit_Repository::table_name();
		$cat_ids = wp_get_post_categories( $post_id );

		$args = array(
			'post_type'      => array( 'post', 'page' ),
			'post_status'    => 'publish',
			'posts_per_page' => 5,
			'post__not_in'   => array( $post_id ),
			'no_found_rows'  => true,
			'fields'         => 'ids',
		);
		if ( ! empty( $cat_ids ) ) {
			$args['category__in'] = $cat_ids;
		}
		if ( '' !== $lang && function_exists( 'pll_current_language' ) ) {
			$args['lang'] = $lang;
		}

		// Prefer posts with GSC clicks if available
		$top_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM {$table} WHERE index_verdict = 'PASS' AND post_id != %d AND (lang = %s OR %s = '') ORDER BY clicks_28d DESC, impressions_28d DESC LIMIT 5",
				$post_id,
				$lang,
				$lang
			)
		);

		$ids = ! empty( $top_ids ) ? array_map( 'intval', $top_ids ) : get_posts( $args );
		$out = array();
		foreach ( $ids as $id ) {
			$out[] = get_the_title( $id ) . ' (' . get_permalink( $id ) . ')';
		}
		return $out;
	}
}

<?php
/**
 * Gawao Web Tools — Google WebApplication & ItemList JSON-LD Schema
 *
 * @package Gawao_Web_Tools
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gawao_WT_Schema {

	/**
	 * Output WebApplication or ItemList JSON-LD inside <head> on tool / hub pages.
	 */
	public static function output_json_ld() {
		if ( ! is_singular() ) {
			return;
		}

		$detected = gawao_wt_detect_page_features();
		if ( ! $detected['has_any'] ) {
			return;
		}

		$lang    = Gawao_WT_I18n::get_active_lang();
		$bcp47   = Gawao_WT_I18n::get_bcp47_locale( $lang );
		$catalog = Gawao_WT_I18n::get_tools_catalog( $lang );
		$post_id = get_queried_object_id();
		$page_url = $post_id ? get_permalink( $post_id ) : home_url( '/' );

		$graphs = array();

		if ( $detected['has_hub'] ) {
			$items = array();
			$pos   = 1;
			foreach ( $catalog as $tool ) {
				$items[] = array(
					'@type'    => 'ListItem',
					'position' => $pos++,
					'name'     => $tool['name'],
					'url'      => $tool['url'],
				);
			}
			$graphs[] = array(
				'@context'        => 'https://schema.org',
				'@type'           => 'CollectionPage',
				'name'            => get_the_title( $post_id ),
				'url'             => $page_url,
				'inLanguage'      => $bcp47,
				'mainEntity'      => array(
					'@type'           => 'ItemList',
					'numberOfItems'   => count( $items ),
					'itemListElement' => $items,
				),
			);
		}

		if ( ! empty( $detected['tools'] ) ) {
			$app_cat_map = array(
				'hardware' => 'UtilitiesApplication',
				'ai'       => 'DeveloperApplication',
				'office'   => 'BusinessApplication',
				'linux'    => 'DeveloperApplication',
			);
			foreach ( $detected['tools'] as $tid ) {
				if ( ! isset( $catalog[ $tid ] ) ) {
					continue;
				}
				$t       = $catalog[ $tid ];
				$app_cat = isset( $app_cat_map[ $t['category'] ] ) ? $app_cat_map[ $t['category'] ] : 'UtilitiesApplication';

				$graphs[] = array(
					'@context'            => 'https://schema.org',
					'@type'               => 'WebApplication',
					'name'                => get_the_title( $post_id ) ? get_the_title( $post_id ) : $t['name'],
					'description'         => has_excerpt( $post_id ) ? wp_strip_all_tags( get_the_excerpt( $post_id ) ) : $t['desc'],
					'url'                 => $page_url,
					'inLanguage'          => $bcp47,
					'applicationCategory' => $app_cat,
					'operatingSystem'     => 'Windows, macOS, Linux, Android, iOS',
					'browserRequirements' => 'Requires HTML5 and JavaScript (100% client-side execution)',
					'isAccessibleForFree' => true,
					'offers'              => array(
						'@type'         => 'Offer',
						'price'         => '0',
						'priceCurrency' => 'USD',
					),
					'author'              => array(
						'@type' => 'Organization',
						'name'  => get_bloginfo( 'name' ),
						'url'   => home_url( '/' ),
					),
				);
			}

			// Emit FAQPage JSON-LD Schema for Q&A pairs on the tool page (unless Rank Math FAQ block already exists)
			if ( class_exists( 'Gawao_WT_FAQ' ) && $post_id ) {
				$post_obj = get_post( $post_id );
				if ( $post_obj instanceof WP_Post && false === strpos( $post_obj->post_content, 'wp-block-rank-math-faq-block' ) ) {
					$faq_pairs = Gawao_WT_FAQ::extract_faqs_from_post( $post_obj );
					if ( ! empty( $faq_pairs ) ) {
						$faq_entities = array();
						foreach ( $faq_pairs as $fp ) {
							$faq_entities[] = array(
								'@type'          => 'Question',
								'name'           => $fp['q'],
								'acceptedAnswer' => array(
									'@type' => 'Answer',
									'text'  => $fp['a'],
								),
							);
						}
						$graphs[] = array(
							'@context'   => 'https://schema.org',
							'@type'      => 'FAQPage',
							'inLanguage' => $bcp47,
							'mainEntity' => $faq_entities,
						);
					}
				}
			}
		}

		foreach ( $graphs as $schema ) {
			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
		}
	}
}

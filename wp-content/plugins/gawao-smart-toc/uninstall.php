<?php
/**
 * Uninstall handler for Gawao Smart TOC & Reading Progress.
 *
 * Removes plugin options and post meta only if the administrator explicitly enabled
 * "Delete plugin settings & post meta if plugin is uninstalled".
 *
 * @package Gawao_Smart_TOC
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$gawao_stoc_settings = get_option( 'gawao_smart_toc_settings', array() );

if ( is_array( $gawao_stoc_settings ) && ! empty( $gawao_stoc_settings['delete_on_uninstall'] ) && '1' === (string) $gawao_stoc_settings['delete_on_uninstall'] ) {
	delete_option( 'gawao_smart_toc_settings' );
	delete_post_meta_by_key( '_gawao_smart_toc_meta' );
}

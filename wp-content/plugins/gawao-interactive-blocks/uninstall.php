<?php
/**
 * Uninstall handler for Gawao Interactive FAQ, Checklist & Quiz.
 *
 * Removes plugin options only when WP_UNINSTALL_PLUGIN is defined and clean uninstall is enabled.
 *
 * @package Gawao_Interactive_Blocks
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$gawao_ib_settings = get_option( 'gawao_ib_settings', array() );

if ( is_array( $gawao_ib_settings ) && ! empty( $gawao_ib_settings['delete_on_uninstall'] ) && '1' === (string) $gawao_ib_settings['delete_on_uninstall'] ) {
	delete_option( 'gawao_ib_settings' );
	delete_option( 'gawao_ib_quizzes' );
}

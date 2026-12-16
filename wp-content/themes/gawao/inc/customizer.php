<?php
/**
 * Native WordPress Customizer settings for Gawao Theme
 *
 * @package Gawao
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sanitize checkbox value for Customizer.
 *
 * @param mixed $checked Input value.
 * @return bool
 */
function gawao_sanitize_checkbox( $checked ) {
	return ( isset( $checked ) && true === (bool) $checked );
}

/**
 * Sanitize color scheme choice.
 *
 * @param string $value Selected option.
 * @return string
 */
function gawao_sanitize_color_scheme( $value ) {
	return in_array( $value, array( 'light', 'dark', 'system' ), true ) ? $value : 'light';
}

/**
 * Sanitize homepage grid columns.
 *
 * @param mixed $value Selected column count.
 * @return int
 */
function gawao_sanitize_grid_columns( $value ) {
	$cols = absint( $value );
	return in_array( $cols, array( 1, 2, 3 ), true ) ? $cols : 2;
}

/**
 * Register Gawao Theme Customizer panel, sections, and controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer instance.
 */
function gawao_customize_register( $wp_customize ) {
	// Main Panel
	$wp_customize->add_panel(
		'gawao_theme_options',
		array(
			'title'    => esc_html__( 'Gawao Theme Options', 'gawao' ),
			'priority' => 30,
		)
	);

	// 1. Colors & Appearance
	$wp_customize->add_section(
		'gawao_appearance_section',
		array(
			'title' => esc_html__( 'Colors & Dark Mode', 'gawao' ),
			'panel' => 'gawao_theme_options',
		)
	);

	$wp_customize->add_setting(
		'gawao_accent_color',
		array(
			'default'           => '#1a73e8',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			'gawao_accent_color',
			array(
				'label'   => esc_html__( 'Primary Accent Color', 'gawao' ),
				'section' => 'gawao_appearance_section',
			)
		)
	);

	$wp_customize->add_setting(
		'gawao_dark_mode_enabled',
		array(
			'default'           => true,
			'sanitize_callback' => 'gawao_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'gawao_dark_mode_enabled',
		array(
			'label'   => esc_html__( 'Show Dark Mode Toggle in Header', 'gawao' ),
			'section' => 'gawao_appearance_section',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'gawao_default_color_scheme',
		array(
			'default'           => 'light',
			'sanitize_callback' => 'gawao_sanitize_color_scheme',
		)
	);
	$wp_customize->add_control(
		'gawao_default_color_scheme',
		array(
			'label'   => esc_html__( 'Default Color Scheme', 'gawao' ),
			'section' => 'gawao_appearance_section',
			'type'    => 'select',
			'choices' => array(
				'light'  => esc_html__( 'Light Mode', 'gawao' ),
				'dark'   => esc_html__( 'Dark Mode', 'gawao' ),
				'system' => esc_html__( 'Follow Visitor System Preference', 'gawao' ),
			),
		)
	);

	// 2. Header
	$wp_customize->add_section(
		'gawao_header_section',
		array(
			'title' => esc_html__( 'Header & Navigation', 'gawao' ),
			'panel' => 'gawao_theme_options',
		)
	);

	$wp_customize->add_setting(
		'gawao_show_site_title',
		array(
			'default'           => true,
			'sanitize_callback' => 'gawao_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'gawao_show_site_title',
		array(
			'label'   => esc_html__( 'Display Site Title beside Logo', 'gawao' ),
			'section' => 'gawao_header_section',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'gawao_header_search',
		array(
			'default'           => true,
			'sanitize_callback' => 'gawao_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'gawao_header_search',
		array(
			'label'   => esc_html__( 'Show Search Button in Header', 'gawao' ),
			'section' => 'gawao_header_section',
			'type'    => 'checkbox',
		)
	);

	// 3. Homepage & Archives
	$wp_customize->add_section(
		'gawao_layout_section',
		array(
			'title' => esc_html__( 'Homepage & Archive Layout', 'gawao' ),
			'panel' => 'gawao_theme_options',
		)
	);

	$wp_customize->add_setting(
		'gawao_show_hero',
		array(
			'default'           => true,
			'sanitize_callback' => 'gawao_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'gawao_show_hero',
		array(
			'label'   => esc_html__( 'Show Featured Hero Post on Homepage', 'gawao' ),
			'section' => 'gawao_layout_section',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'gawao_grid_columns',
		array(
			'default'           => 2,
			'sanitize_callback' => 'gawao_sanitize_grid_columns',
		)
	);
	$wp_customize->add_control(
		'gawao_grid_columns',
		array(
			'label'   => esc_html__( 'Post Grid Columns (Desktop)', 'gawao' ),
			'section' => 'gawao_layout_section',
			'type'    => 'select',
			'choices' => array(
				1 => esc_html__( '1 Column (List)', 'gawao' ),
				2 => esc_html__( '2 Columns', 'gawao' ),
				3 => esc_html__( '3 Columns', 'gawao' ),
			),
		)
	);

	$wp_customize->add_setting(
		'gawao_sidebar_archive',
		array(
			'default'           => true,
			'sanitize_callback' => 'gawao_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'gawao_sidebar_archive',
		array(
			'label'   => esc_html__( 'Show Sidebar on Homepage & Archives', 'gawao' ),
			'section' => 'gawao_layout_section',
			'type'    => 'checkbox',
		)
	);

	$wp_customize->add_setting(
		'gawao_excerpt_length',
		array(
			'default'           => 24,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'gawao_excerpt_length',
		array(
			'label'       => esc_html__( 'Excerpt Length (words)', 'gawao' ),
			'section'     => 'gawao_layout_section',
			'type'        => 'number',
			'input_attrs' => array(
				'min' => 10,
				'max' => 60,
			),
		)
	);

	// 4. Single Post & Page
	$wp_customize->add_section(
		'gawao_single_section',
		array(
			'title' => esc_html__( 'Single Post & Page', 'gawao' ),
			'panel' => 'gawao_theme_options',
		)
	);

	$single_toggles = array(
		'gawao_reading_progress' => array( __( 'Show Reading Progress Bar', 'gawao' ), true ),
		'gawao_show_breadcrumbs' => array( __( 'Show Breadcrumbs', 'gawao' ), true ),
		'gawao_show_toc'         => array( __( 'Show Automatic Table of Contents', 'gawao' ), true ),
		'gawao_show_reading_time'=> array( __( 'Show Estimated Reading Time', 'gawao' ), true ),
		'gawao_show_author_box'  => array( __( 'Show Author Bio Box', 'gawao' ), true ),
		'gawao_show_related'     => array( __( 'Show Related Posts', 'gawao' ), true ),
		'gawao_sidebar_single'   => array( __( 'Show Sidebar on Single Posts', 'gawao' ), true ),
		'gawao_sidebar_page'     => array( __( 'Show Sidebar on Static Pages', 'gawao' ), false ),
	);

	foreach ( $single_toggles as $key => $meta ) {
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $meta[1],
				'sanitize_callback' => 'gawao_sanitize_checkbox',
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'   => esc_html( $meta[0] ),
				'section' => 'gawao_single_section',
				'type'    => 'checkbox',
			)
		);
	}

	// 5. Footer
	$wp_customize->add_section(
		'gawao_footer_section',
		array(
			'title' => esc_html__( 'Footer', 'gawao' ),
			'panel' => 'gawao_theme_options',
		)
	);

	$wp_customize->add_setting(
		'gawao_footer_copyright',
		array(
			'default'           => '',
			'sanitize_callback' => 'wp_kses_post',
		)
	);
	$wp_customize->add_control(
		'gawao_footer_copyright',
		array(
			'label'       => esc_html__( 'Copyright Text', 'gawao' ),
			'description' => esc_html__( 'Optional custom copyright text. Supports {year} and {sitename}.', 'gawao' ),
			'section'     => 'gawao_footer_section',
			'type'        => 'textarea',
		)
	);
}
add_action( 'customize_register', 'gawao_customize_register' );

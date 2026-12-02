<?php
/**
 * AKTIF SPOR Customizer: visually edit colors, fonts, header CTA, contact
 * details, footer columns, social links and the promo video from wp-admin.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Disable optional controls by returning an empty choice list safely.
 *
 * @return array<string,string>
 */
function as_custom_font_choices() {
	return array(
		'default'   => 'Theme default',
		'Inter'     => 'Inter',
		'Roboto'    => 'Roboto',
		'Montserrat' => 'Montserrat',
		'Poppins'   => 'Poppins',
		'Open Sans' => 'Open Sans',
		'Lora'      => 'Lora',
		'Georgia'   => 'Georgia',
	);
}

/**
 * Register Customizer panel, sections, settings and controls.
 *
 * @param WP_Customize_Manager $wp_customize Customizer manager.
 */
function as_customize_register( $wp_customize ) {
	$wp_customize->add_panel(
		'as_site_panel',
		array(
			'title'       => __( 'AKTIF SPOR Site', 'aktif-spor-core' ),
			'description' => __( 'Edit all site-wide content and styling visually.', 'aktif-spor-core' ),
			'priority'    => 20,
		)
	);

	$sections = array(
		'as_branding'  => __( 'Logo & Header CTA', 'aktif-spor-core' ),
		'as_contact'   => __( 'Contact & Hours', 'aktif-spor-core' ),
		'as_footer'    => __( 'Footer Columns', 'aktif-spor-core' ),
		'as_social'    => __( 'Social Links', 'aktif-spor-core' ),
		'as_colors'    => __( 'Colors', 'aktif-spor-core' ),
		'as_typography' => __( 'Fonts', 'aktif-spor-core' ),
		'as_video'     => __( 'Promo Video', 'aktif-spor-core' ),
	);
	foreach ( $sections as $id => $title ) {
		$wp_customize->add_section(
			$id,
			array(
				'title'    => $title,
				'panel'    => 'as_site_panel',
				'priority' => 10,
			)
		);
	}

	$text_fields = array(
		'as_header_cta1_label' => array( 'as_branding', __( 'Header button 1 label', 'aktif-spor-core' ), '' ),
		'as_header_cta1_url'   => array( 'as_branding', __( 'Header button 1 URL', 'aktif-spor-core' ), '' ),
		'as_header_cta2_label' => array( 'as_branding', __( 'Header button 2 label', 'aktif-spor-core' ), '' ),
		'as_header_cta2_url'   => array( 'as_branding', __( 'Header button 2 URL', 'aktif-spor-core' ), '' ),
		'as_contact_phone'     => array( 'as_contact', __( 'Phone', 'aktif-spor-core' ), '0224 544 07 07' ),
		'as_contact_email'     => array( 'as_contact', __( 'Email', 'aktif-spor-core' ), 'info@aktifspor.example.com.tr' ),
		'as_contact_address'   => array( 'as_contact', __( 'Address', 'aktif-spor-core' ), '' ),
		'as_hours_weekdays'    => array( 'as_contact', __( 'Weekdays hours', 'aktif-spor-core' ), '07:00 - 23:00' ),
		'as_hours_saturday'    => array( 'as_contact', __( 'Saturday hours', 'aktif-spor-core' ), '08:00 - 22:00' ),
		'as_hours_sunday'      => array( 'as_contact', __( 'Sunday hours', 'aktif-spor-core' ), '09:00 - 20:00' ),
		'as_footer_about'      => array( 'as_footer', __( 'Footer about text', 'aktif-spor-core' ), '' ),
		'as_footer_col1_title' => array( 'as_footer', __( 'Footer column 1 title', 'aktif-spor-core' ), '' ),
		'as_footer_col2_title' => array( 'as_footer', __( 'Footer column 2 title', 'aktif-spor-core' ), '' ),
		'as_footer_col3_title' => array( 'as_footer', __( 'Footer column 3 title', 'aktif-spor-core' ), '' ),
		'as_social_facebook'   => array( 'as_social', __( 'Facebook URL', 'aktif-spor-core' ), '' ),
		'as_social_instagram'  => array( 'as_social', __( 'Instagram URL', 'aktif-spor-core' ), '' ),
		'as_social_x'          => array( 'as_social', __( 'X / Twitter URL', 'aktif-spor-core' ), '' ),
		'as_social_youtube'    => array( 'as_social', __( 'YouTube URL', 'aktif-spor-core' ), '' ),
		'as_video_url'         => array( 'as_video', __( 'Promo video URL (mp4)', 'aktif-spor-core' ), '' ),
		'as_video_poster'      => array( 'as_video', __( 'Promo video poster URL', 'aktif-spor-core' ), '' ),
	);

	foreach ( $text_fields as $id => $def ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $def[2],
				'sanitize_callback' => 'esc_url_raw',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $def[1],
				'section' => $def[0],
				'type'    => 'text',
			)
		);
	}

	// Logo image.
	$wp_customize->add_setting(
		'as_header_logo',
		array(
			'sanitize_callback' => 'absint',
			'transport'         => 'refresh',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'as_header_logo',
			array(
				'label'   => __( 'Site logo', 'aktif-spor-core' ),
				'section' => 'as_branding',
			)
		)
	);

	// Colors.
	$colors = array(
		'as_color_primary' => array( __( 'Primary orange', 'aktif-spor-core' ), '#ff5722' ),
		'as_color_orange2' => array( __( 'Secondary orange', 'aktif-spor-core' ), '#f97316' ),
		'as_color_cyan'    => array( __( 'Cyan', 'aktif-spor-core' ), '#0ea5e9' ),
		'as_color_lime'    => array( __( 'Lime', 'aktif-spor-core' ), '#84cc16' ),
		'as_color_navy'    => array( __( 'Navy', 'aktif-spor-core' ), '#0f172a' ),
	);
	foreach ( $colors as $id => $def ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => $def[1],
				'sanitize_callback' => 'sanitize_hex_color',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			new WP_Customize_Color_Control(
				$wp_customize,
				$id,
				array(
					'label'   => $def[0],
					'section' => 'as_colors',
				)
			)
		);
	}

	// Fonts.
	foreach ( array( 'as_font_heading' => __( 'Heading font', 'aktif-spor-core' ), 'as_font_body' => __( 'Body font', 'aktif-spor-core' ) ) as $id => $label ) {
		$wp_customize->add_setting(
			$id,
			array(
				'default'           => 'default',
				'sanitize_callback' => 'sanitize_text_field',
				'transport'         => 'refresh',
			)
		);
		$wp_customize->add_control(
			$id,
			array(
				'label'   => $label,
				'section' => 'as_typography',
				'type'    => 'select',
				'choices' => as_custom_font_choices(),
			)
		);
	}
}
add_action( 'customize_register', 'as_customize_register' );

/**
 * Output Customizer colors/fonts as CSS variables in the frontend head.
 */
function as_customizer_css() {
	if ( is_admin() ) {
		return;
	}
	$primary = get_theme_mod( 'as_color_primary', '#ff5722' );
	$orange2 = get_theme_mod( 'as_color_orange2', '#f97316' );
	$cyan    = get_theme_mod( 'as_color_cyan', '#0ea5e9' );
	$lime    = get_theme_mod( 'as_color_lime', '#84cc16' );
	$navy    = get_theme_mod( 'as_color_navy', '#0f172a' );
	$hf      = get_theme_mod( 'as_font_heading', 'default' );
	$bf      = get_theme_mod( 'as_font_body', 'default' );

	$css = ':root{';
	$css .= '--as-orange:' . esc_attr( $primary ) . ';';
	$css .= '--as-orange-2:' . esc_attr( $orange2 ) . ';';
	$css .= '--as-cyan:' . esc_attr( $cyan ) . ';';
	$css .= '--as-lime:' . esc_attr( $lime ) . ';';
	$css .= '--as-slate:' . esc_attr( $navy ) . ';';
	$css .= '}';
	if ( 'default' !== $hf && '' !== $hf ) {
		$css .= 'h1,h2,h3,h4,h5,h6,.as-section-title{font-family:"' . esc_attr( $hf ) . '",sans-serif;}';
	}
	if ( 'default' !== $bf && '' !== $bf ) {
		$css .= 'body{font-family:"' . esc_attr( $bf ) . '",sans-serif;}';
	}
	echo '<style id="as-customizer-css">' . $css . '</style>' . "\n";
}
add_action( 'wp_head', 'as_customizer_css', 5 );

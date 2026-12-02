<?php
/**
 * Site Settings: makes site-wide strings editable from wp-admin.
 *
 * Settings -> AKTIF SPOR provides ACF-style fields for contact details,
 * opening hours, promo video URL, language labels and section copy.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AKTIF_SPOR_SITE_SETTINGS_KEY', 'aktif_spor_site_settings' );

/**
 * Editable field definitions. Labels use UTF-8 byte escapes so this file
 * stays pure ASCII and can never be corrupted by tool/console encoding.
 *
 * @return array<string,array{label:string,type:string}>
 */
function aktif_spor_site_settings_fields() {
	$tr = "\xC4\xB0leti\xC5\x9Fim";
	return array(
		'contact_address'   => array( 'label' => 'Adres / Address', 'type' => 'text' ),
		'contact_phone'     => array( 'label' => 'Telefon / Phone', 'type' => 'text' ),
		'contact_email'     => array( 'label' => 'E-posta / Email', 'type' => 'text' ),
		'promo_video_url'   => array( 'label' => 'Promo video URL', 'type' => 'url' ),
		'hours_weekdays'    => array( 'label' => 'Hafta içi / Weekdays', 'type' => 'text' ),
		'hours_saturday'    => array( 'label' => 'Cumartesi / Saturday', 'type' => 'text' ),
		'hours_sunday'      => array( 'label' => 'Pazar / Sunday', 'type' => 'text' ),
		'lang_tr'           => array( 'label' => 'TR language label (' . $tr . ')', 'type' => 'text' ),
		'lang_en'           => array( 'label' => 'EN language label (English)', 'type' => 'text' ),
		'lang_ar'           => array( 'label' => 'AR language label (Arabic)', 'type' => 'text' ),
		'hero_title_tr'     => array( 'label' => 'Hero title (TR)', 'type' => 'text' ),
		'hero_lead_tr'      => array( 'label' => 'Hero subtitle (TR)', 'type' => 'textarea' ),
		'hero_title_en'     => array( 'label' => 'Hero title (EN)', 'type' => 'text' ),
		'hero_lead_en'      => array( 'label' => 'Hero subtitle (EN)', 'type' => 'textarea' ),
		'hero_title_ar'     => array( 'label' => 'Hero title (AR)', 'type' => 'text' ),
		'hero_lead_ar'      => array( 'label' => 'Hero subtitle (AR)', 'type' => 'textarea' ),
		'about_tr'          => array( 'label' => 'Footer about (TR)', 'type' => 'textarea' ),
		'about_en'          => array( 'label' => 'Footer about (EN)', 'type' => 'textarea' ),
		'about_ar'          => array( 'label' => 'Footer about (AR)', 'type' => 'textarea' ),
	);
}

/**
 * Read one site setting.
 *
 * @param string $key     Field key.
 * @param string $default Fallback.
 * @return string
 */
function aktif_spor_site_setting( $key, $default = '' ) {
	$settings = get_option( AKTIF_SPOR_SITE_SETTINGS_KEY, array() );
	if ( ! is_array( $settings ) || ! isset( $settings[ $key ] ) || '' === $settings[ $key ] ) {
		return $default;
	}
	return (string) $settings[ $key ];
}

/**
 * Render the settings page.
 */
function aktif_spor_site_settings_page() {
	$settings = get_option( AKTIF_SPOR_SITE_SETTINGS_KEY, array() );
	if ( ! is_array( $settings ) ) {
		$settings = array();
	}
	echo '<div class="wrap"><h1>AKTİF SPOR - ' . esc_html__( 'Site Ayarlari', 'aktif-spor-core' ) . '</h1>';
	echo '<p>' . esc_html__( 'Site genelindeki metinleri ve iletisim bilgilerini buradan duzenleyebilirsiniz.', 'aktif-spor-core' ) . '</p>';
	echo '<form method="post" action="options.php">';
	settings_fields( 'aktif_spor_site_settings_group' );
	do_settings_sections( 'aktif-spor-site-settings' );
	submit_button();
	echo '</form></div>';
}

/**
 * Register settings, section and fields.
 */
function aktif_spor_site_settings_init() {
	register_setting(
		'aktif_spor_site_settings_group',
		AKTIF_SPOR_SITE_SETTINGS_KEY,
		array( 'sanitize_callback' => 'aktif_spor_site_settings_sanitize' )
	);

	add_settings_section(
		'aktif_spor_site_settings_section',
		esc_html__( 'Site Icerigi', 'aktif-spor-core' ),
		'__return_empty_string',
		'aktif-spor-site-settings'
	);

	foreach ( aktif_spor_site_settings_fields() as $key => $field ) {
		add_settings_field(
			$key,
			esc_html( $field['label'] ),
			'aktif_spor_site_settings_render_field',
			'aktif-spor-site-settings',
			'aktif_spor_site_settings_section',
			array( 'key' => $key, 'field' => $field )
		);
	}
}
add_action( 'admin_init', 'aktif_spor_site_settings_init' );

/**
 * Add the settings page to the admin menu.
 */
function aktif_spor_site_settings_menu() {
	add_options_page(
		esc_html__( 'AKTIF SPOR Site Ayarlari', 'aktif-spor-core' ),
		esc_html__( 'AKTIF SPOR Ayarlari', 'aktif-spor-core' ),
		'manage_options',
		'aktif-spor-site-settings',
		'aktif_spor_site_settings_page'
	);
}
add_action( 'admin_menu', 'aktif_spor_site_settings_menu' );

/**
 * Render a single field.
 *
 * @param array<string,mixed> $args Field args.
 */
function aktif_spor_site_settings_render_field( $args ) {
	$key     = $args['key'];
	$field   = $args['field'];
	$value   = aktif_spor_site_setting( $key );
	$name    = AKTIF_SPOR_SITE_SETTINGS_KEY . '[' . $key . ']';

	if ( 'textarea' === $field['type'] ) {
		printf(
			'<textarea name="%1$s" id="%1$s" rows="3" class="large-text">%2$s</textarea>',
			esc_attr( $name ),
			esc_textarea( $value )
		);
		return;
	}

	$type = 'url' === $field['type'] ? 'url' : 'text';
	printf(
		'<input type="%1$s" name="%2$s" id="%2$s" value="%3$s" class="regular-text" />',
		esc_attr( $type ),
		esc_attr( $name ),
		esc_attr( $value )
	);
}

/**
 * Sanitize all settings. Textarea content keeps Unicode; no ASCII stripping.
 *
 * @param mixed $input Raw input.
 * @return array<string,string>
 */
function aktif_spor_site_settings_sanitize( $input ) {
	$clean = array();
	$fields = aktif_spor_site_settings_fields();

	foreach ( $fields as $key => $field ) {
		if ( ! isset( $input[ $key ] ) ) {
			continue;
		}
		$value = wp_unslash( $input[ $key ] );
		if ( 'textarea' === $field['type'] ) {
			$clean[ $key ] = sanitize_textarea_field( $value );
		} elseif ( 'url' === $field['type'] ) {
			$clean[ $key ] = esc_url_raw( $value );
		} else {
			$clean[ $key ] = sanitize_text_field( $value );
		}
	}

	return $clean;
}

/**
 * Shortcode: [aktif_spor_setting key="contact_phone"].
 *
 * @param array<string,mixed> $atts Shortcode attributes.
 * @return string
 */
function aktif_spor_setting_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'key' => '' ), $atts, 'aktif_spor_setting' );
	if ( '' === $atts['key'] ) {
		return '';
	}
	return esc_html( aktif_spor_site_setting( $atts['key'] ) );
}
add_shortcode( 'aktif_spor_setting', 'aktif_spor_setting_shortcode' );

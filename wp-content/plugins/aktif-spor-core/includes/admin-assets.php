<?php
/**
 * Yönetim paneli varlıkları (medya kitaplığı seçici betiği ve stilleri).
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Meta kutusu betik ve stillerini yükler.
 *
 * @param string $hook_suffix Mevcut sayfa kancası.
 */
function aktif_spor_core_enqueue_admin_assets( $hook_suffix ) {
	if ( ! in_array( $hook_suffix, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}

	$post_type = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : '';

	if ( '' === $post_type && isset( $_GET['post'] ) ) {
		$post_type = get_post_type( absint( $_GET['post'] ) );
	}

	if ( ! array_key_exists( $post_type, aktif_spor_core_meta_fields() ) ) {
		return;
	}

	wp_enqueue_media();

	// Betik ve stil adresleri mutlaka URL olmalıdır; dosya sistemi yolu
	// (plugin_dir_path) tarayıcıda geçersiz bir adres üretir.
	wp_enqueue_style(
		'aktif-spor-admin',
		plugins_url( 'assets/css/admin-meta.css', AKTIF_SPOR_CORE_PLUGIN_FILE ),
		array(),
		aktif_spor_core_asset_version( 'assets/css/admin-meta.css' )
	);

	wp_enqueue_script(
		'aktif-spor-admin',
		plugins_url( 'assets/js/admin-meta.js', AKTIF_SPOR_CORE_PLUGIN_FILE ),
		array( 'jquery', 'media-views' ),
		aktif_spor_core_asset_version( 'assets/js/admin-meta.js' ),
		true
	);

	wp_localize_script(
		'aktif-spor-admin',
		'aktifSporMeta',
		array(
			'frameTitle'  => __( 'Görsel Seç', 'aktif-spor-core' ),
			'frameButton' => __( 'Bu görseli kullan', 'aktif-spor-core' ),
			/* translators: %s: Görsel kimliği. */
			'removeLabel' => __( 'Görseli kaldır (ID: %s)', 'aktif-spor-core' ),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'aktif_spor_core_enqueue_admin_assets' );

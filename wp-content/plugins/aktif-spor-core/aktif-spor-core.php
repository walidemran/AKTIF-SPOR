<?php
/**
 * Plugin Name: AKTİF SPOR Çekirdek
 * Plugin URI: http://localhost/wordpress/
 * Description: AKTİF SPOR spor kompleksi için özel işlevler: içerik türleri (antrenör, salon, paket), üyelik, salon/antrenör rezervasyonu, kredi sistemi ve bildirimler. Bildirimler hem site içi hem e-posta (SMTP) ile gönderilir.
 * Version: 1.7.0
 * Author: AKTİF SPOR
 * Author URI: http://localhost/wordpress/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: aktif-spor-core
 * Domain Path: /languages
 * Requires at least: 6.4
 * Requires PHP: 8.0
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

define( 'AKTIF_SPOR_CORE_VERSION', '1.7.0' );
define( 'AKTIF_SPOR_CORE_PLUGIN_FILE', __FILE__ );
define( 'AKTIF_SPOR_CORE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

/**
 * Cache-busting asset version based on file modification time.
 *
 * Editing a CSS/JS file immediately changes its ?ver= parameter, so
 * browsers and proxies cannot keep serving a stale cached copy.
 */
function aktif_spor_core_asset_version( $relative_path ) {
	$path = AKTIF_SPOR_CORE_PLUGIN_DIR . ltrim( $relative_path, '/' );
	return file_exists( $path ) ? (string) filemtime( $path ) : AKTIF_SPOR_CORE_VERSION;
}

require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/site-settings.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/customizer.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/post-types.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/meta-fields.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/meta-boxes.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/admin-assets.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/tables.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/members.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/membership-forms.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/bookings.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/booking-forms.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/booking-actions.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/purchases.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/notifications.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/admin-notifications.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/admin-management.php';
require_once AKTIF_SPOR_CORE_PLUGIN_DIR . 'includes/challenges.php';

/**
 * Eklenti etkinleştirildiğinde çalışır.
 *
 * Üyelik tablolarını ve üye rolünü kurar; sürüm bilgisini kaydeder ve
 * yeniden yazma kurallarını yeniler.
 */
function aktif_spor_core_activate() {
	aktif_spor_core_install_member_role();
	aktif_spor_core_install_tables();
	aktif_spor_core_install_notifications_table();
	aktif_spor_core_install_purchases_table();
	asam_install_log_table();
	ascl_install();
	update_option( 'aktif_spor_core_version', AKTIF_SPOR_CORE_VERSION );
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'aktif_spor_core_activate' );

/**
 * Eklenti devre dışı bırakıldığında çalışır.
 */
function aktif_spor_core_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'aktif_spor_core_deactivate' );

/**
 * Sürüm değiştiyse yeniden yazma kurallarını yeniler.
 *
 * Yeni içerik türü eklendiğinde arşiv ve tekil sayfa adreslerinin çalışması
 * için kuralların yeniden oluşturulması gerekir.
 */
function aktif_spor_core_maybe_flush_rewrite_rules() {
	if ( get_option( 'aktif_spor_core_version' ) === AKTIF_SPOR_CORE_VERSION ) {
		return;
	}

	update_option( 'aktif_spor_core_version', AKTIF_SPOR_CORE_VERSION );
	flush_rewrite_rules();
}
add_action( 'init', 'aktif_spor_core_maybe_flush_rewrite_rules', 99 );

/**
 * Üye rolünü (yoksa) oluşturur.
 */
function aktif_spor_core_ensure_member_role() {
	aktif_spor_core_install_member_role();
}
add_action( 'init', 'aktif_spor_core_ensure_member_role', 1 );

/**
 * Bildirim ve satın alma tablolarının var olmasını sağlar.
 *
 * Eklenti önceden etkinleştirilmiş kurulumlarda yeni tablolar aktivasyon
 * olmadan oluşturulur; böylece özellikler sessizce kırılmaz.
 */
function aktif_spor_core_maybe_install_runtime_tables() {
	if ( get_option( 'aktif_spor_core_runtime_db_version' ) === '1.4.0' ) {
		return;
	}

	aktif_spor_core_install_notifications_table();
	aktif_spor_core_install_purchases_table();
	update_option( 'aktif_spor_core_runtime_db_version', '1.4.0' );
}
add_action( 'init', 'aktif_spor_core_maybe_install_runtime_tables', 5 );

/**
 * Eklenti metin alanını yükler.
 */
function aktif_spor_core_load_textdomain() {
	load_plugin_textdomain(
		'aktif-spor-core',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
}
add_action( 'init', 'aktif_spor_core_load_textdomain' );

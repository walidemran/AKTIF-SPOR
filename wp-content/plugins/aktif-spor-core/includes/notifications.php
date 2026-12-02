<?php
/**
 * Bildirim tablolarının tanımı ve CRUD yardımcıları.
 *
 * Tablolar:
 *   - {prefix}aktif_spor_notifications : bildirim kayıtları
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Bildirim tablosunun tam adını döndürür.
 *
 * @return string Tablo adı (ön ek dahil).
 */
function aktif_spor_core_notifications_table() {
	global $wpdb;

	return $wpdb->prefix . 'aktif_spor_notifications';
}

/**
 * Bildirim tablosunu eklentinin etkinleştirildiğinde oluşturur
 * (dbDelta ile, Task 4 tablolarının yanında).
 */
function aktif_spor_core_install_notifications_table() {
	global $wpdb;

	$table_name = aktif_spor_core_notifications_table();

	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS $table_name (
		id mediumint(9) NOT NULL AUTO_INCREMENT,
		user_id bigint(20) UNSIGNED NOT NULL DEFAULT '0',
		type varchar(50) NOT NULL DEFAULT '',
		related_id bigint(20) UNSIGNED NOT NULL DEFAULT '0',
		message text NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'unread',
		created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,

		 PRIMARY KEY (id),
	 KEY user_id (user_id),
	 KEY type (type),
	 KEY status (status)
	) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}

/**
 * Yeni bir bildirim kaydı oluşturur.
 *
 * @param int    $user_id    ilişkili kullanıcı ID'si (admin uyarısı için 0).
 * @param string $type       bildirim tipi ('member_registered', 'booking_confirmed' vb.).
 * @param int    $related_id ilgili kaydın ID'si (booking_id, member_id vb.).
 * @param string $message    Türkçe mesaj (HTML içermemeli, esc_html kullanılacak).
 * @return int|bool Yeni oluşturulan bildirim ID'si, hata durumunda false.
 */
function aktif_spor_core_create_notification( $user_id, $type, $related_id, $message ) {
	global $wpdb;

	$table = aktif_spor_core_notifications_table();

	$type   = sanitize_text_field( $type );
	$message = esc_textarea( $message );

	$wpdb->insert(
		$table,
		[
			'user_id'      => $user_id,
			'type'         => $type,
			'related_id'   => $related_id,
			'message'      => $message,
			'status'       => 'unread',
			'created_at'   => current_time( 'mysql' ),
		]
	);

	if ( $wpdb->errno ) {
		return false;
	}

	return $wpdb->insert_id;
}

/**
 * Kullanıcının (ya da adminin) okunmamış bildirim sayısını döndürür.
 *
 * @param int $user_id Kullanıcı ID'si (0 = admin/uç tüm kullanıcılar).
 * @return int Okunmamış bildirim sayısı.
 */
function aktif_spor_core_unread_notifications_count( $user_id = 0 ) {
	global $wpdb;

	$table = aktif_spor_core_notifications_table();

	return (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COUNT(*) FROM $table WHERE user_id = %d AND status = 'unread'",
			$user_id
		)
	);
}

/**
 * Kullanıcının bildirimlerini 'okunmuş' olarak işaretler.
 *
 * @param int $user_id Kullanıcı ID'si.
 * @return bool Başarılıysa true.
 */
function aktif_spor_core_mark_notifications_read( $user_id ) {
	global $wpdb;

	$table = aktif_spor_core_notifications_table();

	return $wpdb->update(
		$table,
		[ 'status' => 'read' ],
		[ 'user_id' => $user_id, 'status' => 'unread' ]
	);
}

/**
 * Kullanıcının belirli bir ilgili kayda sahip bildirimleri getirir.
 *
 * @param int $user_id     Kullanıcı ID'si.
 * @param int $related_id  İlgili kaydın ID'si (ör. booking_id).
 * @param string $type     İsteğe bağlı tür filtresi.
 * @return array Bildirim dizisi (id, type, related_id, message, status, created_at).
 */
function aktif_spor_core_get_notifications_by_related( $user_id, $related_id, $type = '' ) {
	global $wpdb;

	$table = aktif_spor_core_notifications_table();

	$where = [ 'user_id' => $user_id, 'related_id' => $related_id ];

	if ( $type ) {
		$where['type'] = $type;
	}

	$sql = "SELECT id, type, related_id, message, status, created_at FROM $table WHERE " . implode( ' AND ', array_map( function ( $k ) { return "$k = %s"; }, array_keys( $where ) ) );

	$results = $wpdb->get_results( $wpdb->prepare( $sql, array_values( $where ) ) );

	return $results;
}

/**
 * Belirtilen ID'li bir bildirimi siler.
 *
 * @param int $notification_id Silinecek bildirim ID'si.
 * @return bool Başarılıysa true.
 */
function aktif_spor_core_delete_notification( $notification_id ) {
	global $wpdb;

	$table = aktif_spor_core_notifications_table();

	return $wpdb->delete(
		$table,
		[ 'id' => $notification_id ]
	);
}
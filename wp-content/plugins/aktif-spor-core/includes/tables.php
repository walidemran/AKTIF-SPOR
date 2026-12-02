<?php
/**
 * Üyelik tablolarının adları, kurulumu ve tablo yardımcıları.
 *
 * Tablolar:
 *   - `{prefix}aktif_spor_members`  : üye kayıtları (WordPress kullanıcısıyla eşleşir)
 *   - `{prefix}aktif_spor_credits`  : kredi hareketleri (bakiye değişim dökümü)
 *   - `{prefix}aktif_spor_bookings` : antrenör/salon rezervasyonları
 *   - `{prefix}aktif_spor_purchases` : paket satın alma kayıtları
 *
 * Rezervasyon tablosunun "unique_slot" anahtarı, aynı kaynak için aynı
 * başlangıç saatinde ikinci bir etkin kaydı veritabanı düzeyinde engeller.
 * İptal edilen rezervasyonlarda `active_slot` NULL yapılır; böylece iptal
 * edilen saat yeniden rezerve edilebilir (benzersiz indekslerde birden çok
 * NULL değer bulunabilir). Çakışan (örtüşen) aralıklar ise rezervasyon işlemi
 * sırasında kilitli sorguyla denetlenir (bkz. includes/bookings.php).
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Üye tablosunun tam adını döndürür.
 *
 * @return string Tablo adı (ön ek dahil).
 */
function aktif_spor_core_members_table() {
	global $wpdb;

	return $wpdb->prefix . 'aktif_spor_members';
}

/**
 * Kredi hareketleri tablosunun tam adını döndürür.
 *
 * @return string Tablo adı (ön ek dahil).
 */
function aktif_spor_core_credits_table() {
	global $wpdb;

	return $wpdb->prefix . 'aktif_spor_credits';
}

/**
 * Rezervasyon tablosunun tam adını döndürür.
 *
 * Buradaki ad, hem tabloları kuran hem de üye rezervasyon listesi için tek
 * kaynaktır.
 *
 * @return string Tablo adı (ön ek dahil).
 */
function aktif_spor_core_bookings_table() {
	global $wpdb;

	return $wpdb->prefix . 'aktif_spor_bookings';
}

/**
 * Tablo adını güvenli biçimde tırnak içine alır.
 *
 * Tablo adı WordPress ön ekinden gelir; yine de SQL'e girmeden önce
 * tırnak karakterleri temizlenir.
 *
 * @param string $table Tablo adı.
 * @return string Tırnak içine alınmış tablo adı.
 */
function aktif_spor_core_quote_identifier( $table ) {
	return '`' . str_replace( '`', '', (string) $table ) . '`';
}

/**
 * Tablo ve sütun önbelleğini temizler.
 *
 * Tablolar kurulduktan sonra "tablo var mı" ve "sütunlar neler" sorularının
 * önbelleklenmiş yanıtları geçersiz kalır; bu yüzden önbellek boşaltılır.
 */
function aktif_spor_core_flush_table_cache() {
	$GLOBALS['aktif_spor_core_table_exists_cache'] = array();
	$GLOBALS['aktif_spor_core_table_columns_cache'] = array();
}

/**
 * Bir tablonun var olup olmadığını denetler.
 *
 * @param string $table Tablo adı.
 * @return bool Tablo varsa true.
 */
function aktif_spor_core_table_exists( $table ) {
	global $wpdb;

	if ( ! isset( $GLOBALS['aktif_spor_core_table_exists_cache'] ) || ! is_array( $GLOBALS['aktif_spor_core_table_exists_cache'] ) ) {
		$GLOBALS['aktif_spor_core_table_exists_cache'] = array();
	}

	if ( isset( $GLOBALS['aktif_spor_core_table_exists_cache'][ $table ] ) ) {
		return (bool) $GLOBALS['aktif_spor_core_table_exists_cache'][ $table ];
	}

	$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) );

	$exists                        = ( (string) $found === (string) $table );
	$GLOBALS['aktif_spor_core_table_exists_cache'][ $table ] = $exists;

	return $exists;
}

/**
 * Bir tablonun sütun adlarını döndürür.
 *
 * Tablo yoksa boş dizi döner. Sonuçlar önbelleklenir.
 *
 * @param string $table Tablo adı.
 * @return string[] Sütun adları.
 */
function aktif_spor_core_get_table_columns( $table ) {
	global $wpdb;

	if ( ! isset( $GLOBALS['aktif_spor_core_table_columns_cache'] ) || ! is_array( $GLOBALS['aktif_spor_core_table_columns_cache'] ) ) {
		$GLOBALS['aktif_spor_core_table_columns_cache'] = array();
	}

	if ( isset( $GLOBALS['aktif_spor_core_table_columns_cache'][ $table ] ) ) {
		return $GLOBALS['aktif_spor_core_table_columns_cache'][ $table ];
	}

	$columns = array();

	if ( aktif_spor_core_table_exists( $table ) ) {
		$fields = $wpdb->get_results( 'SHOW COLUMNS FROM ' . aktif_spor_core_quote_identifier( $table ), ARRAY_A );

		foreach ( (array) $fields as $field ) {
			if ( isset( $field['Field'] ) ) {
				$columns[] = (string) $field['Field'];
			}
		}
	}

	$GLOBALS['aktif_spor_core_table_columns_cache'][ $table ] = $columns;

	return $columns;
}

/**
 * Rezervasyon tablosunun benzersiz saat indeksini doğrular.
 *
 * `dbDelta()` mevcut bir indeksin sütunlarını değiştirmek yerine yenisini
 * eklemeye çalıştığı için (ve aynı adlı indeks varsa hata verdiği için)
 * indeks tanımı burada açıkça düzeltilir.
 *
 * @param string $table Rezervasyon tablosu adı.
 * @return bool İndeks doğruysa true.
 */
function aktif_spor_core_ensure_booking_unique_index( $table ) {
	global $wpdb;

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return false;
	}

	$expected = array( 'booking_type', 'trainer_id', 'hall_id', 'active_slot' );
	$rows     = $wpdb->get_results( "SHOW INDEX FROM " . aktif_spor_core_quote_identifier( $table ) . " WHERE Key_name = 'unique_slot'", ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- şema denetimi.

	$columns = array();

	foreach ( (array) $rows as $row ) {
		if ( isset( $row['Column_name'] ) ) {
			$columns[ (int) $row['Seq_in_index'] ] = (string) $row['Column_name'];
		}
	}

	ksort( $columns );
	$columns = array_values( $columns );

	if ( $columns === $expected ) {
		return true;
	}

	$previous_suppress = $wpdb->suppress_errors( true );

	if ( ! empty( $columns ) ) {
		$wpdb->query( 'ALTER TABLE ' . aktif_spor_core_quote_identifier( $table ) . ' DROP INDEX unique_slot' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- indeks düzeltmesi.
	}

	$added = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- indeks düzeltmesi.
		'ALTER TABLE ' . aktif_spor_core_quote_identifier( $table ) . ' ADD UNIQUE KEY unique_slot (booking_type,trainer_id,hall_id,active_slot)'
	);

	$wpdb->suppress_errors( $previous_suppress );

	if ( false === $added ) {
		error_log( 'aktif-spor-core: rezervasyon benzersiz saat indeksi oluşturulamadı; çakışma denetimi transaction kilidiyle sürüyor.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- şema sorunu izlenebilir olmalı.

		return false;
	}

	return true;
}

/**
 * Üyelik tablolarını oluşturur (yoksa) veya günceller.
 *
 * İşlem "idempotenttir": tablo zaten varsa şema karşılaştırılır ve gerekirse
 * düzeltilir. Eklenti etkinleştirildiğinde ve sürüm değiştiğinde çağrılır.
 *
 * @return bool Tablolar hazırsa true.
 */
function aktif_spor_core_install_tables() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset_collate = $wpdb->get_charset_collate();

	$members = aktif_spor_core_members_table();
	$credits = aktif_spor_core_credits_table();
	$bookings = aktif_spor_core_bookings_table();

	$members_sql = "CREATE TABLE {$members} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		membership_no varchar(32) NOT NULL DEFAULT '',
		full_name varchar(120) NOT NULL DEFAULT '',
		phone varchar(30) NOT NULL DEFAULT '',
		birth_date varchar(10) NOT NULL DEFAULT '',
		gender varchar(32) NOT NULL DEFAULT '',
		emergency_contact varchar(120) NOT NULL DEFAULT '',
		address varchar(255) NOT NULL DEFAULT '',
		credit_balance int(11) NOT NULL DEFAULT 0,
		status varchar(20) NOT NULL DEFAULT 'active',
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		UNIQUE KEY user_id (user_id),
		UNIQUE KEY membership_no (membership_no),
		KEY status (status)
	) {$charset_collate};";

	$credits_sql = "CREATE TABLE {$credits} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		member_id bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		amount int(11) NOT NULL DEFAULT 0,
		balance_after int(11) NOT NULL DEFAULT 0,
		reason varchar(120) NOT NULL DEFAULT '',
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		KEY member_id (member_id),
		KEY user_id (user_id)
	) {$charset_collate};";

	$bookings_sql = "CREATE TABLE {$bookings} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		member_id bigint(20) unsigned NOT NULL DEFAULT 0,
		booking_type varchar(20) NOT NULL DEFAULT 'pt',
		trainer_id bigint(20) unsigned NOT NULL DEFAULT 0,
		hall_id bigint(20) unsigned NOT NULL DEFAULT 0,
		start_datetime datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		end_datetime datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		active_slot datetime NULL DEFAULT NULL,
		status varchar(20) NOT NULL DEFAULT 'confirmed',
		credits_used int(11) NOT NULL DEFAULT 0,
		referee_count tinyint(3) unsigned NOT NULL DEFAULT 0,
		note varchar(500) NOT NULL DEFAULT '',
		created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		UNIQUE KEY unique_slot (booking_type,trainer_id,hall_id,active_slot),
		KEY user_id (user_id),
		KEY status (status),
		KEY referee_time (referee_count,start_datetime,end_datetime)
	) {$charset_collate};";

	dbDelta( $members_sql );
	dbDelta( $credits_sql );

	// dbDelta, mevcut bir indeksin tanımını değiştirirken aynı adlı indeksi
	// yeniden eklemeye çalışıp hata üretebilir. İndeks, aşağıdaki açık
	// denetimle düzeltildiği için bu adımdaki hata çıktısı bastırılır.
	$previous_suppress = $wpdb->suppress_errors( true );
	dbDelta( $bookings_sql );
	$wpdb->suppress_errors( $previous_suppress );

	aktif_spor_core_ensure_booking_unique_index( $bookings );

	aktif_spor_core_flush_table_cache();

	update_option( 'aktif_spor_core_db_version', AKTIF_SPOR_CORE_VERSION );

	return aktif_spor_core_table_exists( $members )
		&& aktif_spor_core_table_exists( $credits )
		&& aktif_spor_core_table_exists( $bookings );
}

/**
 * Üyelik tabloları eksikse kurar.
 *
 * Eklenti dosyaları yeni eklenmişse (aktivasyon kancası çalışmadan) tablolar
 * eksik kalabilir; bu fonksiyon "init" aşamasında güvenlik ağıdır.
 */
function aktif_spor_core_maybe_install_tables() {
	if ( get_option( 'aktif_spor_core_db_version' ) === AKTIF_SPOR_CORE_VERSION
		&& aktif_spor_core_table_exists( aktif_spor_core_members_table() )
		&& aktif_spor_core_table_exists( aktif_spor_core_credits_table() )
		&& aktif_spor_core_table_exists( aktif_spor_core_bookings_table() )
		&& aktif_spor_core_table_exists( aktif_spor_core_purchases_table() ) ) {
		return;
	}

	aktif_spor_core_install_tables();
	aktif_spor_core_install_purchases_table();
}
add_action( 'init', 'aktif_spor_core_maybe_install_tables', 5 );

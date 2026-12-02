<?php
/**
 * Üye kayıtlarının (üyelik) yönetimi: profil, kredi bakiyesi ve
 * rezervasyon listesi.
 *
 * Üye kayıtları WordPress kullanıcılarıyla birebir eşleşir; tablonun
 * "user_id" sütunu benzersizdir.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Üye durumlarını döndürür.
 *
 * @return array<string,string> Durum anahtarı => Türkçe etiket.
 */
function aktif_spor_core_member_statuses() {
	$statuses = array(
		'active'    => __( 'Aktif', 'aktif-spor-core' ),
		'suspended' => __( 'Askıda', 'aktif-spor-core' ),
		'pending'   => __( 'Onay Bekliyor', 'aktif-spor-core' ),
		'passive'   => __( 'Pasif', 'aktif-spor-core' ),
		'cancelled' => __( 'İptal Edildi', 'aktif-spor-core' ),
	);

	/**
	 * Üye durumlarını filtreler.
	 *
	 * @param array<string,string> $statuses Durum anahtarı => Türkçe etiket.
	 */
	return apply_filters( 'aktif_spor_core_member_statuses', $statuses );
}

/**
 * Cinsiyet seçeneklerini döndürür.
 *
 * @return array<string,string> Seçenek anahtarı => Türkçe etiket.
 */
function aktif_spor_core_member_genders() {
	$genders = array(
		'kadin'                  => __( 'Kadın', 'aktif-spor-core' ),
		'erkek'                  => __( 'Erkek', 'aktif-spor-core' ),
		'belirtmek_istemiyorum'  => __( 'Belirtmek İstemiyorum', 'aktif-spor-core' ),
	);

	/**
	 * Cinsiyet seçeneklerini filtreler.
	 *
	 * @param array<string,string> $genders Seçenek anahtarı => Türkçe etiket.
	 */
	return apply_filters( 'aktif_spor_core_member_genders', $genders );
}

/**
 * Üye durumunun Türkçe etiketini döndürür.
 *
 * @param string $status Durum anahtarı.
 * @return string Türkçe etiket.
 */
function aktif_spor_core_get_member_status_label( $status ) {
	$statuses = aktif_spor_core_member_statuses();
	$status   = (string) $status;

	return isset( $statuses[ $status ] ) ? $statuses[ $status ] : $statuses['active'];
}

/**
 * Cinsiyet seçeneğinin Türkçe etiketini döndürür.
 *
 * @param string $gender Seçenek anahtarı.
 * @return string Türkçe etiket.
 */
function aktif_spor_core_get_member_gender_label( $gender ) {
	$genders = aktif_spor_core_member_genders();
	$gender  = (string) $gender;

	return isset( $genders[ $gender ] ) ? $genders[ $gender ] : '';
}

/**
 * Üyenin durumunun geçerli olup olmadığını denetler.
 *
 * @param string $status Durum anahtarı.
 * @return bool Geçerliyse true.
 */
function aktif_spor_core_is_valid_member_status( $status ) {
	return array_key_exists( (string) $status, aktif_spor_core_member_statuses() );
}

/**
 * Telefon numarasını sadeleştirir (yalnızca rakam ve baştaki "+").
 *
 * @param string $phone Telefon numarası.
 * @return string Sadeleştirilmiş numara.
 */
function aktif_spor_core_normalize_phone( $phone ) {
	$phone = (string) $phone;
	$plus  = ( 0 === strpos( trim( $phone ), '+' ) ) ? '+' : '';
	$digits = preg_replace( '/\D+/', '', $phone );

	return $plus . $digits;
}

/**
 * Doğum tarihini "Y-m-d" biçimine getirir.
 *
 * @param string $date Tarih (serbest biçimli).
 * @return string "Y-m-d" biçiminde tarih ya da boş dize.
 */
function aktif_spor_core_sanitize_birth_date( $date ) {
	$date = trim( (string) $date );

	if ( '' === $date ) {
		return '';
	}

	$parsed = DateTime::createFromFormat( '!Y-m-d', $date );

	if ( $parsed && $parsed->format( 'Y-m-d' ) === $date ) {
		return $date;
	}

	$parsed = DateTime::createFromFormat( 'd.m.Y', $date );

	if ( $parsed ) {
		return $parsed->format( 'Y-m-d' );
	}

	return '';
}

/**
 * Üye numarası üretir (ör. "AS-2026-0007").
 *
 * Numara benzersizdir; çakışma olursa sıradaki numara denenir.
 *
 * @return string Üye numarası.
 */
function aktif_spor_core_generate_membership_no() {
	global $wpdb;

	$table = aktif_spor_core_members_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return 'AS-' . gmdate( 'Y' ) . '-' . wp_generate_password( 6, false, false );
	}

	$count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tablo sayımı.

	$prefix = 'AS-' . gmdate( 'Y' ) . '-';

	for ( $attempt = 0; $attempt < 20; $attempt++ ) {
		$candidate = $prefix . str_pad( (string) ( $count + 1 + $attempt ), 4, '0', STR_PAD_LEFT );

		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE membership_no = %s", $candidate ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- benzersizlik denetimi.

		if ( ! $exists ) {
			return $candidate;
		}
	}

	return $prefix . str_pad( (string) ( $count + 1 ), 4, '0', STR_PAD_LEFT ) . '-' . wp_generate_password( 3, false, false );
}

/**
 * Kullanıcıya ait üye kaydını döndürür.
 *
 * @param int $user_id WordPress kullanıcı kimliği.
 * @return object|null Üye kaydı ya da null.
 */
function aktif_spor_core_get_member( $user_id ) {
	global $wpdb;

	$user_id = absint( $user_id );

	if ( ! $user_id ) {
		return null;
	}

	$table = aktif_spor_core_members_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return null;
	}

	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d", $user_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tekil kayıt okuma.
}

/**
 * Üye kimliğine göre üye kaydını döndürür.
 *
 * @param int $member_id Üye kayıt kimliği.
 * @return object|null Üye kaydı ya da null.
 */
function aktif_spor_core_get_member_by_id( $member_id ) {
	global $wpdb;

	$member_id = absint( $member_id );

	if ( ! $member_id ) {
		return null;
	}

	$table = aktif_spor_core_members_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return null;
	}

	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $member_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tekil kayıt okuma.
}

/**
 * Üye numarasına göre üye kaydını döndürür.
 *
 * @param string $membership_no Üye numarası.
 * @return object|null Üye kaydı ya da null.
 */
function aktif_spor_core_get_member_by_membership_no( $membership_no ) {
	global $wpdb;

	$membership_no = sanitize_text_field( (string) $membership_no );

	if ( '' === $membership_no ) {
		return null;
	}

	$table = aktif_spor_core_members_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return null;
	}

	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE membership_no = %s", $membership_no ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tekil kayıt okuma.
}

/**
 * Kullanıcının üye kaydı yoksa oluşturur.
 *
 * @param int $user_id WordPress kullanıcı kimliği.
 * @return object Üye kaydı.
 */
function aktif_spor_core_ensure_member( $user_id ) {
	$user_id = absint( $user_id );
	$member  = aktif_spor_core_get_member( $user_id );

	if ( $member ) {
		return $member;
	}

	$user = get_userdata( $user_id );

	if ( ! $user ) {
		return null;
	}

	$member_id = aktif_spor_core_create_member(
		array(
			'user_id'   => $user_id,
			'full_name' => $user->display_name ? $user->display_name : $user->user_login,
			'email'     => $user->user_email,
		)
	);

	if ( is_wp_error( $member_id ) ) {
		return null;
	}

	return aktif_spor_core_get_member_by_id( $member_id );
}

/**
 * Yeni bir üye kaydı oluşturur.
 *
 * @param array<string,mixed> $args Alan değerleri.
 * @return int|WP_Error Üye kayıt kimliği ya da hata.
 */
function aktif_spor_core_create_member( $args ) {
	global $wpdb;

	$args = wp_parse_args(
		$args,
		array(
			'user_id'            => 0,
			'full_name'          => '',
			'email'              => '',
			'phone'              => '',
			'birth_date'         => '',
			'gender'             => '',
			'emergency_contact'  => '',
			'address'            => '',
			'credit_balance'     => 0,
			'status'             => 'active',
		)
	);

	$user_id = absint( $args['user_id'] );

	if ( ! $user_id ) {
		return new WP_Error( 'aktif_spor_uye_kullanici_eksik', __( 'Üye kaydı için kullanıcı kimliği gerekli.', 'aktif-spor-core' ) );
	}

	if ( ! get_userdata( $user_id ) ) {
		return new WP_Error( 'aktif_spor_uye_kullanici_yok', __( 'Böyle bir kullanıcı bulunamadı.', 'aktif-spor-core' ) );
	}

	$table = aktif_spor_core_members_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return new WP_Error( 'aktif_spor_uye_tablosu_yok', __( 'Üye tablosu bulunamadı. Eklenti etkinleştirilmeli.', 'aktif-spor-core' ) );
	}

	if ( aktif_spor_core_get_member( $user_id ) ) {
		return new WP_Error( 'aktif_spor_uye_zaten_var', __( 'Bu kullanıcı için zaten bir üye kaydı var.', 'aktif-spor-core' ) );
	}

	$status = (string) $args['status'];

	if ( ! aktif_spor_core_is_valid_member_status( $status ) ) {
		$status = 'active';
	}

	$gender = (string) $args['gender'];

	if ( ! array_key_exists( $gender, aktif_spor_core_member_genders() ) ) {
		$gender = '';
	}

	$now       = current_time( 'mysql' );
	$membership_no = (string) aktif_spor_core_generate_membership_no();

	$inserted = $wpdb->insert(
		$table,
		array(
			'user_id'           => $user_id,
			'membership_no'     => $membership_no,
			'full_name'         => sanitize_text_field( (string) $args['full_name'] ),
			'phone'             => sanitize_text_field( (string) $args['phone'] ),
			'birth_date'        => aktif_spor_core_sanitize_birth_date( $args['birth_date'] ),
			'gender'            => $gender,
			'emergency_contact' => sanitize_text_field( (string) $args['emergency_contact'] ),
			'address'           => sanitize_text_field( (string) $args['address'] ),
			'credit_balance'    => (int) $args['credit_balance'],
			'status'            => $status,
			'created_at'        => $now,
			'updated_at'        => $now,
		),
		array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
	);

	if ( false === $inserted ) {
		return new WP_Error( 'aktif_spor_uye_eklenemedi', __( 'Üye kaydı eklenemedi.', 'aktif-spor-core' ) );
	}

	$member_id = (int) $wpdb->insert_id;

	/**
	 * Yeni bir üye kaydı oluşturulduğunda tetiklenir.
	 *
	 * 6. görevdeki bildirimler (yeni üyelik bildirimi) bu kancaya bağlanır.
	 *
	 * @param int $member_id Üye kayıt kimliği.
	 * @param int $user_id   WordPress kullanıcı kimliği.
	 */
	do_action( 'aktif_spor_core_member_created', $member_id, $user_id );

	return $member_id;
}

/**
 * Üye kaydını günceller.
 *
 * Yalnızca verilen alanlar güncellenir; kredi bakiyesi bu yolla değiştirilemez
 * (bkz. aktif_spor_core_adjust_member_credits()).
 *
 * @param int                $member_id Üye kayıt kimliği.
 * @param array<string,mixed> $args     Alan değerleri.
 * @return bool|WP_Error Başarılıysa true, aksi hâlde hata.
 */
function aktif_spor_core_update_member( $member_id, $args ) {
	global $wpdb;

	$member_id = absint( $member_id );

	if ( ! $member_id ) {
		return new WP_Error( 'aktif_spor_uye_kimligi_eksik', __( 'Üye kayıt kimliği gerekli.', 'aktif-spor-core' ) );
	}

	$table = aktif_spor_core_members_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return new WP_Error( 'aktif_spor_uye_tablosu_yok', __( 'Üye tablosu bulunamadı. Eklenti etkinleştirilmeli.', 'aktif-spor-core' ) );
	}

	if ( ! aktif_spor_core_get_member_by_id( $member_id ) ) {
		return new WP_Error( 'aktif_spor_uye_yok', __( 'Üye kaydı bulunamadı.', 'aktif-spor-core' ) );
	}

	$data = array();

	if ( array_key_exists( 'full_name', $args ) ) {
		$data['full_name'] = sanitize_text_field( (string) $args['full_name'] );
	}

	if ( array_key_exists( 'phone', $args ) ) {
		$data['phone'] = sanitize_text_field( (string) $args['phone'] );
	}

	if ( array_key_exists( 'birth_date', $args ) ) {
		$data['birth_date'] = aktif_spor_core_sanitize_birth_date( $args['birth_date'] );
	}

	if ( array_key_exists( 'gender', $args ) ) {
		$gender = (string) $args['gender'];
		$data['gender'] = array_key_exists( $gender, aktif_spor_core_member_genders() ) ? $gender : '';
	}

	if ( array_key_exists( 'emergency_contact', $args ) ) {
		$data['emergency_contact'] = sanitize_text_field( (string) $args['emergency_contact'] );
	}

	if ( array_key_exists( 'address', $args ) ) {
		$data['address'] = sanitize_text_field( (string) $args['address'] );
	}

	if ( array_key_exists( 'status', $args ) ) {
		$status = (string) $args['status'];
		$data['status'] = aktif_spor_core_is_valid_member_status( $status ) ? $status : 'active';
	}

	if ( empty( $data ) ) {
		return true;
	}

	$data['updated_at'] = current_time( 'mysql' );

	$updated = $wpdb->update( $table, $data, array( 'id' => $member_id ) );

	if ( false === $updated ) {
		return new WP_Error( 'aktif_spor_uye_guncellenemedi', __( 'Üye kaydı güncellenemedi.', 'aktif-spor-core' ) );
	}

	return true;
}

/**
 * Üye profilini (WordPress kullanıcı bilgileriyle birlikte) döndürür.
 *
 * @param int $user_id WordPress kullanıcı kimliği.
 * @return array<string,mixed> Profil bilgileri.
 */
function aktif_spor_core_get_member_profile( $user_id ) {
	$user_id = absint( $user_id );
	$member  = $user_id ? aktif_spor_core_get_member( $user_id ) : null;
	$user    = $user_id ? get_userdata( $user_id ) : false;

	$profile = array(
		'id'                 => $member ? (int) $member->id : 0,
		'user_id'            => $user_id,
		'membership_no'      => $member ? (string) $member->membership_no : '',
		'full_name'          => $member ? (string) $member->full_name : ( $user ? (string) $user->display_name : '' ),
		'email'              => $user ? (string) $user->user_email : '',
		'phone'              => $member ? (string) $member->phone : '',
		'birth_date'         => $member ? (string) $member->birth_date : '',
		'gender'             => $member ? (string) $member->gender : '',
		'emergency_contact'  => $member ? (string) $member->emergency_contact : '',
		'address'            => $member ? (string) $member->address : '',
		'credit_balance'     => $member ? (int) $member->credit_balance : 0,
		'status'             => $member ? (string) $member->status : '',
		'status_label'       => $member ? aktif_spor_core_get_member_status_label( $member->status ) : '',
		'gender_label'       => $member ? aktif_spor_core_get_member_gender_label( $member->gender ) : '',
		'birth_date_label'   => $member ? aktif_spor_core_format_date_turkish( $member->birth_date ) : '',
		'created_at'         => $member ? (string) $member->created_at : '',
		'created_at_label'   => $member ? aktif_spor_core_format_datetime_turkish( $member->created_at ) : '',
		'updated_at'         => $member ? (string) $member->updated_at : '',
		'is_member'          => (bool) $member,
	);

	/**
	 * Üye profil bilgilerini filtreler.
	 *
	 * @param array<string,mixed> $profile Profil bilgileri.
	 * @param int                  $user_id WordPress kullanıcı kimliği.
	 */
	return apply_filters( 'aktif_spor_core_member_profile', $profile, $user_id );
}

/**
 * Üye profilini günceller (profil formu).
 *
 * Kredi bakiyesi ve üye durumu üye tarafından değiştirilemez.
 *
 * @param int                $user_id WordPress kullanıcı kimliği.
 * @param array<string,mixed> $args    Alan değerleri.
 * @return true|WP_Error Başarılıysa true, aksi hâlde hata.
 */
function aktif_spor_core_update_member_profile( $user_id, $args ) {
	$user_id = absint( $user_id );

	if ( ! $user_id || ! get_userdata( $user_id ) ) {
		return new WP_Error( 'aktif_spor_uye_kullanici_yok', __( 'Üye bulunamadı.', 'aktif-spor-core' ) );
	}

	$member = aktif_spor_core_get_member( $user_id );

	if ( ! $member ) {
		$member_id = aktif_spor_core_create_member(
			array(
				'user_id'   => $user_id,
				'full_name' => isset( $args['full_name'] ) ? $args['full_name'] : '',
			)
		);

		if ( is_wp_error( $member_id ) ) {
			return $member_id;
		}
	} else {
		$member_id = (int) $member->id;
	}

	$updated = aktif_spor_core_update_member( $member_id, $args );

	if ( is_wp_error( $updated ) ) {
		return $updated;
	}

	// WordPress kullanıcı kaydındaki görünen ad da güncellenir.
	if ( isset( $args['full_name'] ) ) {
		$full_name = sanitize_text_field( (string) $args['full_name'] );

		if ( '' !== $full_name ) {
			wp_update_user(
				array(
					'ID'           => $user_id,
					'display_name' => $full_name,
				)
			);
		}
	}

	/**
	 * Üye profili güncellendiğinde tetiklenir.
	 *
	 * @param int $user_id   WordPress kullanıcı kimliği.
	 * @param int $member_id Üye kayıt kimliği.
	 */
	do_action( 'aktif_spor_core_member_profile_updated', $user_id, $member_id );

	return true;
}

/**
 * Üyenin kredi bakiyesini döndürür.
 *
 * @param int $user_id WordPress kullanıcı kimliği.
 * @return int Kredi bakiyesi.
 */
function aktif_spor_core_get_member_credit_balance( $user_id ) {
	$member = aktif_spor_core_get_member( $user_id );

	return $member ? (int) $member->credit_balance : 0;
}

/**
 * Üyenin kredi bakiyesini değiştirir ve hareketi kaydeder.
 *
 * Bakiye eksiye düşürülemez; yetersiz kredi durumunda hata döner.
 *
 * @param int    $user_id WordPress kullanıcı kimliği.
 * @param int    $amount  Değişim miktarı (pozitif ekleme, negatif düşme).
 * @param string $reason  Hareket açıklaması.
 * @return int|WP_Error Yeni bakiye ya da hata.
 */
function aktif_spor_core_adjust_member_credits( $user_id, $amount, $reason = '' ) {
	global $wpdb;

	$user_id = absint( $user_id );
	$amount  = (int) $amount;

	$member = aktif_spor_core_get_member( $user_id );

	if ( ! $member ) {
		return new WP_Error( 'aktif_spor_uye_yok', __( 'Kredi işlemi için üye kaydı bulunamadı.', 'aktif-spor-core' ) );
	}

	if ( 0 === $amount ) {
		return (int) $member->credit_balance;
	}

	$table         = aktif_spor_core_members_table();
	$credits_table = aktif_spor_core_credits_table();

	// Bakiye değişikliği ve hareket kaydı tek bir transaction içinde yapılır.
	// Guard'lı UPDATE, satır kilidini COMMIT/ROLLBACK'e kadar tuttuğu için
	// eşzamanlı harcamalar araya giremez; hareket kaydı yazılamazsa ROLLBACK
	// bakiye değişikliğini de geri alır (telafi edici UPDATE gerekmez).
	$started = $wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- kredi işlemi transaction'ı.

	if ( false === $started ) {
		return new WP_Error( 'aktif_spor_kredi_guncellenemedi', __( 'Kredi bakiyesi güncellenemedi.', 'aktif-spor-core' ) );
	}

	// Bakiye tek bir atomik UPDATE ile değiştirilir. "credit_balance + %d >= 0"
	// koşulu, eşzamanlı harcamaların bakiyeyi eksiye düşürmesini engeller.
	$updated = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- atomik bakiye güncellemesi.
		$wpdb->prepare(
			"UPDATE {$table} SET credit_balance = credit_balance + %d, updated_at = %s WHERE id = %d AND credit_balance + %d >= 0",
			$amount,
			current_time( 'mysql' ),
			(int) $member->id,
			$amount
		)
	);

	if ( false === $updated ) {
		$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- başarısız işlemi geri alma.

		return new WP_Error( 'aktif_spor_kredi_guncellenemedi', __( 'Kredi bakiyesi güncellenemedi.', 'aktif-spor-core' ) );
	}

	if ( 0 === (int) $updated ) {
		$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- güncellenecek satır yok.

		$current = aktif_spor_core_get_member_by_id( (int) $member->id );

		if ( ! $current ) {
			return new WP_Error( 'aktif_spor_uye_yok', __( 'Kredi işlemi için üye kaydı bulunamadı.', 'aktif-spor-core' ) );
		}

		return new WP_Error(
			'aktif_spor_yetersiz_kredi',
			sprintf(
				/* translators: %d: Üyenin mevcut kredi bakiyesi. */
				__( 'Yetersiz kredi. Mevcut bakiyeniz: %d kredi.', 'aktif-spor-core' ),
				(int) $current->credit_balance
			)
		);
	}

	// Bakiye transaction içinde okunur; kilit hâlâ bizde olduğu için
	// "balance_after" değeri bu işlemin sonucunu yansıtır.
	$balance = (int) $wpdb->get_var( $wpdb->prepare( "SELECT credit_balance FROM {$table} WHERE id = %d", (int) $member->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- atomik güncelleme sonrası bakiye.

	$recorded = false;

	if ( aktif_spor_core_table_exists( $credits_table ) ) {
		$recorded = $wpdb->insert(
			$credits_table,
			array(
				'member_id'     => (int) $member->id,
				'user_id'       => $user_id,
				'amount'        => $amount,
				'balance_after' => $balance,
				'reason'        => sanitize_text_field( (string) $reason ),
				'created_at'    => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%d', '%d', '%s', '%s' )
		);
	}

	if ( ! $recorded ) {
		// Hareket kaydı yazılamazsa transaction geri alınır; böylece ne
		// denetim kaydı olmayan bir bakiye değişikliği ne de eksi bakiye kalır.
		$rolled_back = $wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- başarısız hareket kaydını geri alma.

		if ( false === $rolled_back ) {
			error_log( 'aktif-spor-core: kredi hareketi kaydedilemedi ve transaction geri alınamadı (member_id: ' . (int) $member->id . ').' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- geri alma hatası izlenebilir olmalı.
		}

		return new WP_Error(
			'aktif_spor_kredi_kaydedilemedi',
			__( 'Kredi hareketi kaydedilemedi; işlem geri alındı.', 'aktif-spor-core' )
		);
	}

	if ( false === $wpdb->query( 'COMMIT' ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- kredi işlemini kalıcılaştırma.
		$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- başarısız COMMIT sonrası geri alma.

		return new WP_Error(
			'aktif_spor_kredi_kaydedilemedi',
			__( 'Kredi hareketi kaydedilemedi; işlem geri alındı.', 'aktif-spor-core' )
		);
	}

	/**
	 * Üyenin kredi bakiyesi değiştiğinde tetiklenir.
	 *
	 * 6. görevdeki "kredi ekleme" bildirimi ve 7. görevdeki satın alma
	 * akışı bu kancaya bağlanır.
	 *
	 * @param int    $user_id WordPress kullanıcı kimliği.
	 * @param int    $amount  Değişim miktarı.
	 * @param int    $balance Yeni bakiye.
	 * @param string $reason  Hareket açıklaması.
	 */
	do_action( 'aktif_spor_core_member_credits_changed', $user_id, $amount, $balance, (string) $reason );

	return $balance;
}

/**
 * Üyenin kredi bakiyesinden harcar.
 *
 * @param int    $user_id WordPress kullanıcı kimliği.
 * @param int    $amount  Harcanacak kredi miktarı.
 * @param string $reason  Hareket açıklaması.
 * @return int|WP_Error Yeni bakiye ya da hata.
 */
function aktif_spor_core_deduct_member_credits( $user_id, $amount, $reason = '' ) {
	$amount = absint( $amount );

	if ( ! $amount ) {
		return new WP_Error( 'aktif_spor_kredi_miktari_gecersiz', __( 'Geçerli bir kredi miktarı girilmedi.', 'aktif-spor-core' ) );
	}

	return aktif_spor_core_adjust_member_credits( $user_id, -$amount, $reason );
}

/**
 * Üyenin kredi hareketlerini döndürür.
 *
 * @param int $user_id WordPress kullanıcı kimliği.
 * @param int $limit   En fazla kaç kayıt.
 * @return array<int,object> Hareket kayıtları.
 */
function aktif_spor_core_get_member_credit_transactions( $user_id, $limit = 20 ) {
	global $wpdb;

	$user_id = absint( $user_id );
	$limit   = max( 1, min( 100, (int) $limit ) );

	$table = aktif_spor_core_credits_table();

	if ( ! $user_id || ! aktif_spor_core_table_exists( $table ) ) {
		return array();
	}

	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table} WHERE user_id = %d ORDER BY id DESC LIMIT %d", $user_id, $limit ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- hareket listesi.

	return is_array( $rows ) ? $rows : array();
}

/**
 * Telefon numarasının başka bir üyede kullanılıp kullanılmadığını denetler.
 *
 * Numara biçimleri farklı olabileceği için karşılaştırma sadeleştirilmiş
 * hâliyle yapılır.
 *
 * @param string $phone           Telefon numarası.
 * @param int    $exclude_user_id Karşılaştırmaya dahil edilmeyecek kullanıcı.
 * @return bool Başka bir üyede kullanılıyorsa true.
 */
function aktif_spor_core_phone_in_use( $phone, $exclude_user_id = 0 ) {
	global $wpdb;

	$normalized = aktif_spor_core_normalize_phone( $phone );

	if ( '' === $normalized ) {
		return false;
	}

	$table = aktif_spor_core_members_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return false;
	}

	$rows = $wpdb->get_results( "SELECT user_id, phone FROM {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- küçük üye tablosu.

	foreach ( (array) $rows as $row ) {
		if ( (int) $row->user_id === (int) $exclude_user_id ) {
			continue;
		}

		if ( aktif_spor_core_normalize_phone( $row->phone ) === $normalized ) {
			return true;
		}
	}

	return false;
}

/**
 * Üyelerin atanacağı "member" rolünü oluşturur (yoksa).
 */
function aktif_spor_core_install_member_role() {
	if ( get_role( 'member' ) ) {
		return;
	}

	add_role(
		'member',
		__( 'Üye', 'aktif-spor-core' ),
		array(
			'read' => true,
		)
	);
}

/**
 * Üyenin rezervasyonlarını döndürür.
 *
 * Rezervasyon tablosu 5. görevde oluşturulur; tablo henüz yoksa liste boş
 * döner. Tablonun sütun adları farklı olsa bile liste yine çalışır: mevcut
 * sütunlar denetlenir ve uygun karşılıklar kullanılır.
 *
 * @param int                $user_id WordPress kullanıcı kimliği.
 * @param array<string,mixed> $args    Sorgu seçenekleri (durum, sınır).
 * @return array<int,array<string,mixed>> Rezervasyon listesi.
 */
function aktif_spor_core_get_member_bookings( $user_id, $args = array() ) {
	global $wpdb;

	$user_id = absint( $user_id );

	$args = wp_parse_args(
		$args,
		array(
			'status' => 'all',
			'limit'  => 50,
		)
	);

	if ( ! $user_id ) {
		return array();
	}

	$table   = aktif_spor_core_bookings_table();
	$columns = aktif_spor_core_get_table_columns( $table );

	if ( empty( $columns ) ) {
		return array();
	}

	$member  = aktif_spor_core_get_member( $user_id );
	$user_column = '';

	foreach ( array( 'user_id', 'member_user_id' ) as $candidate ) {
		if ( in_array( $candidate, $columns, true ) ) {
			$user_column = $candidate;
			break;
		}
	}

	$member_column = '';

	if ( '' === $user_column && in_array( 'member_id', $columns, true ) ) {
		$member_column = 'member_id';
	}

	if ( '' === $user_column && '' === $member_column ) {
		return array();
	}

	$where  = '';
	$params = array();

	if ( '' !== $user_column ) {
		$where    = "{$user_column} = %d";
		$params[] = $user_id;
	} else {
		$where    = 'member_id = %d';
		$params[] = $member ? (int) $member->id : 0;
	}

	$status = (string) $args['status'];

	if ( 'all' !== $status && in_array( 'status', $columns, true ) ) {
		$where   .= ' AND status = %s';
		$params[] = $status;
	}

	$order_column = 'id';

	foreach ( array( 'start_datetime', 'start_date', 'booking_date', 'created_at' ) as $candidate ) {
		if ( in_array( $candidate, $columns, true ) ) {
			$order_column = $candidate;
			break;
		}
	}

	$limit = max( 1, min( 200, (int) $args['limit'] ) );

	$sql = "SELECT * FROM {$table} WHERE {$where} ORDER BY {$order_column} DESC LIMIT %d"; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- üye rezervasyon listesi.

	$params[] = $limit;

	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- üye rezervasyon listesi.

	$bookings = array();

	foreach ( (array) $rows as $row ) {
		$bookings[] = aktif_spor_core_format_booking( $row );
	}

	/**
	 * Üyenin rezervasyon listesini filtreler.
	 *
	 * @param array<int,array<string,mixed>> $bookings Rezervasyon listesi.
	 * @param int                           $user_id  WordPress kullanıcı kimliği.
	 * @param array<string,mixed>           $args     Sorgu seçenekleri.
	 */
	return apply_filters( 'aktif_spor_core_member_bookings', $bookings, $user_id, $args );
}

/**
 * Ham bir rezervasyon satırını okunabilir biçime dönüştürür.
 *
 * @param object $row Ham veritabanı satırı.
 * @return array<string,mixed> Biçimlendirilmiş rezervasyon.
 */
function aktif_spor_core_format_booking( $row ) {
	$row = (array) $row;

	/**
	 * Satırdaki ilk bulunan sütunun değerini döndürür.
	 *
	 * @param array<string,mixed> $row       Satır.
	 * @param string[]            $candidates Aranan sütun adları.
	 * @return mixed Bulunan değer ya da boş dize.
	 */
	$pick = static function ( $row, $candidates ) {
		foreach ( $candidates as $candidate ) {
			if ( isset( $row[ $candidate ] ) && '' !== $row[ $candidate ] ) {
				return $row[ $candidate ];
			}
		}

		return '';
	};

	$status = (string) $pick( $row, array( 'status' ) );
	$type   = (string) $pick( $row, array( 'booking_type', 'type' ) );
	$start  = (string) $pick( $row, array( 'start_datetime', 'start_date', 'booking_date' ) );
	$end    = (string) $pick( $row, array( 'end_datetime', 'end_date' ) );
	$title  = (string) $pick( $row, array( 'title', 'subject', 'post_title' ) );

	return array(
		'id'              => (int) $pick( $row, array( 'id' ) ),
		'status'          => $status,
		'status_label'    => aktif_spor_core_get_booking_status_label( $status ),
		'type'            => $type,
		'type_label'      => aktif_spor_core_get_booking_type_label( $type ),
		'title'           => $title,
		'start'           => $start,
		'end'             => $end,
		'start_label'     => aktif_spor_core_format_datetime_turkish( $start ),
		'end_label'       => aktif_spor_core_format_datetime_turkish( $end ),
		'credits_used'    => (int) $pick( $row, array( 'credits_used', 'credit_cost', 'credits' ) ),
		'trainer_id'      => (int) $pick( $row, array( 'trainer_id' ) ),
		'hall_id'         => (int) $pick( $row, array( 'hall_id' ) ),
		'resource_id'     => (int) $pick( $row, array( 'trainer_id', 'hall_id' ) ),
		'note'            => (string) $pick( $row, array( 'note' ) ),
		'referee_count'   => (int) $pick( $row, array( 'referee_count' ) ),
	);
}

/**
 * Rezervasyon durumlarının Türkçe etiketlerini döndürür.
 *
 * @return array<string,string> Durum anahtarı => Türkçe etiket.
 */
function aktif_spor_core_get_booking_statuses() {
	$statuses = array(
		'pending'   => __( 'Onay Bekliyor', 'aktif-spor-core' ),
		'confirmed' => __( 'Onaylandı', 'aktif-spor-core' ),
		'completed' => __( 'Tamamlandı', 'aktif-spor-core' ),
		'cancelled' => __( 'İptal Edildi', 'aktif-spor-core' ),
	);

	/**
	 * Rezervasyon durumlarını filtreler.
	 *
	 * @param array<string,string> $statuses Durum anahtarı => Türkçe etiket.
	 */
	return apply_filters( 'aktif_spor_core_booking_statuses', $statuses );
}

/**
 * Rezervasyon türlerinin Türkçe etiketlerini döndürür.
 *
 * @return array<string,string> Tür anahtarı => Türkçe etiket.
 */
function aktif_spor_core_get_booking_types() {
	$types = array(
		'pt'      => __( 'Kişisel Antrenörlük Seansı', 'aktif-spor-core' ),
		'hall'    => __( 'Salon Kiralama', 'aktif-spor-core' ),
		'referee' => __( 'Hakem Hizmeti', 'aktif-spor-core' ),
	);

	/**
	 * Rezervasyon türlerini filtreler.
	 *
	 * @param array<string,string> $types Tür anahtarı => Türkçe etiket.
	 */
	return apply_filters( 'aktif_spor_core_booking_types', $types );
}

/**
 * Rezervasyon durumunun Türkçe etiketini döndürür.
 *
 * @param string $status Durum anahtarı.
 * @return string Türkçe etiket.
 */
function aktif_spor_core_get_booking_status_label( $status ) {
	$statuses = aktif_spor_core_get_booking_statuses();
	$status   = (string) $status;

	return isset( $statuses[ $status ] ) ? $statuses[ $status ] : ( '' === $status ? '' : $status );
}

/**
 * Rezervasyon türünün Türkçe etiketini döndürür.
 *
 * @param string $type Tür anahtarı.
 * @return string Türkçe etiket.
 */
function aktif_spor_core_get_booking_type_label( $type ) {
	$types = aktif_spor_core_get_booking_types();

	return isset( $types[ $type ] ) ? $types[ $type ] : ( '' === $type ? '' : $type );
}

/**
 * Türkçe ay adlarını döndürür.
 *
 * @return string[] Ay adları (Ocak = 1).
 */
function aktif_spor_core_turkish_months() {
	return array(
		1  => __( 'Ocak', 'aktif-spor-core' ),
		2  => __( 'Şubat', 'aktif-spor-core' ),
		3  => __( 'Mart', 'aktif-spor-core' ),
		4  => __( 'Nisan', 'aktif-spor-core' ),
		5  => __( 'Mayıs', 'aktif-spor-core' ),
		6  => __( 'Haziran', 'aktif-spor-core' ),
		7  => __( 'Temmuz', 'aktif-spor-core' ),
		8  => __( 'Ağustos', 'aktif-spor-core' ),
		9  => __( 'Eylül', 'aktif-spor-core' ),
		10 => __( 'Ekim', 'aktif-spor-core' ),
		11 => __( 'Kasım', 'aktif-spor-core' ),
		12 => __( 'Aralık', 'aktif-spor-core' ),
	);
}

/**
 * Tarihi Türkçe biçimde yazar (ör. "12 Mart 2026").
 *
 * @param string $date "Y-m-d" biçiminde tarih.
 * @return string Türkçe tarih metni.
 */
function aktif_spor_core_format_date_turkish( $date ) {
	$date = trim( (string) $date );

	if ( '' === $date ) {
		return '';
	}

	$parsed = DateTime::createFromFormat( '!Y-m-d', substr( $date, 0, 10 ) );

	if ( ! $parsed ) {
		return $date;
	}

	$months = aktif_spor_core_turkish_months();

	return sprintf(
		/* translators: 1: Gün, 2: Ay adı, 3: Yıl. */
		__( '%1$d %2$s %3$d', 'aktif-spor-core' ),
		(int) $parsed->format( 'j' ),
		$months[ (int) $parsed->format( 'n' ) ],
		(int) $parsed->format( 'Y' )
	);
}

/**
 * Tarih ve saati Türkçe biçimde yazar (ör. "12 Mart 2026, 14:30").
 *
 * @param string $datetime "Y-m-d H:i:s" biçiminde tarih.
 * @return string Türkçe tarih-saat metni.
 */
function aktif_spor_core_format_datetime_turkish( $datetime ) {
	$datetime = trim( (string) $datetime );

	if ( '' === $datetime ) {
		return '';
	}

	$parsed = DateTime::createFromFormat( '!Y-m-d H:i:s', $datetime );

	if ( ! $parsed ) {
		$parsed = DateTime::createFromFormat( '!Y-m-d H:i', $datetime );
	}

	if ( ! $parsed ) {
		$parsed = DateTime::createFromFormat( '!Y-m-d', substr( $datetime, 0, 10 ) );
	}

	if ( ! $parsed ) {
		return $datetime;
	}

	$date_label = aktif_spor_core_format_date_turkish( $parsed->format( 'Y-m-d' ) );

	if ( '' === $date_label ) {
		return '';
	}

	return sprintf(
		/* translators: 1: Tarih, 2: Saat. */
		__( '%1$s, %2$s', 'aktif-spor-core' ),
		$date_label,
		$parsed->format( 'H:i' )
	);
}

/**
 * Kullanıcının üye olup olmadığını denetler.
 *
 * @param int $user_id WordPress kullanıcı kimliği.
 * @return bool Üye ise true.
 */
function aktif_spor_core_is_member( $user_id ) {
	return (bool) aktif_spor_core_get_member( $user_id );
}

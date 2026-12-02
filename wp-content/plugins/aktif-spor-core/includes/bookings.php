<?php
/**
 * Rezervasyon çekirdeği: müsaitlik takvimi, antrenör/salon seçimi, hakem
 * hizmeti, çakışma denetimi ve rezervasyon kaydı.
 *
 * Rezervasyonlar `{prefix}aktif_spor_bookings` tablosunda tutulur. Aynı
 * kaynağın (antrenör ya da salon) aynı saatte iki kez rezerve edilmesi iki
 * katmanda engellenir:
 *
 *   1. Veritabanı düzeyinde `unique_slot` benzersiz anahtarı (aynı başlangıç
 *      saati ikinci kez yazılamaz),
 *   2. Rezervasyon işlemi içinde `SELECT ... FOR UPDATE` ile kilitlenen
 *      çakışma sorgusu (kısmi örtüşen aralıklar).
 *
 * Kredi harcaması `aktif_spor_core_adjust_member_credits()` ile yapılır. Bu
 * yardımcı kendi transaction'ını yönetir; bu nedenle rezervasyon kaydı ile
 * kredi çağrısı **ayrı adımlardır** ve kredi çağrısı rezervasyon
 * transaction'ı COMMIT edildikten sonra yapılır.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Rezervasyon sisteminin desteklediği türleri döndürür.
 *
 * @return string[] Tür anahtarları.
 */
function aktif_spor_core_booking_supported_types() {
	return array( 'pt', 'hall' );
}

/**
 * Rezervasyon yapılabilen antrenörleri döndürür.
 *
 * @return WP_Post[] Antrenör listesi.
 */
function aktif_spor_core_get_booking_trainers() {
	$trainers = get_posts(
		array(
			'post_type'      => 'trainer',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	/**
	 * Rezervasyon formundaki antrenör listesini filtreler.
	 *
	 * @param WP_Post[] $trainers Antrenör listesi.
	 */
	return apply_filters( 'aktif_spor_core_booking_trainers', is_array( $trainers ) ? $trainers : array() );
}

/**
 * Rezervasyon yapılamayan salonların slug listesini döndürür.
 *
 * "Hakem Hizmeti" demo içeriği bir salon kaydı olarak tutulur; ancak salon
 * kiralama listesinde yer almamalıdır. Liste filtreyle genişletilebilir.
 *
 * @return string[] Salon slug listesi.
 */
function aktif_spor_core_booking_non_reservable_hall_slugs() {
	$slugs = array( 'hakem-hizmeti' );

	/**
	 * Rezervasyon listesinden çıkarılacak salon slug'larını filtreler.
	 *
	 * @param string[] $slugs Salon slug listesi.
	 */
	return (array) apply_filters( 'aktif_spor_core_booking_non_reservable_hall_slugs', $slugs );
}

/**
 * Rezervasyon yapılabilen salonları döndürür.
 *
 * @return WP_Post[] Salon listesi.
 */
function aktif_spor_core_get_booking_halls() {
	$excluded = aktif_spor_core_booking_non_reservable_hall_slugs();

	$halls = get_posts(
		array(
			'post_type'      => 'hall',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	$halls = is_array( $halls ) ? $halls : array();

	if ( ! empty( $excluded ) ) {
		$halls = array_values(
			array_filter(
				$halls,
				static function ( $hall ) use ( $excluded ) {
					return ! in_array( (string) $hall->post_name, $excluded, true );
				}
			)
		);
	}

	/**
	 * Rezervasyon formundaki salon listesini filtreler.
	 *
	 * @param WP_Post[] $halls Salon listesi.
	 */
	return apply_filters( 'aktif_spor_core_booking_halls', $halls );
}

/**
 * Türüne göre rezervasyon kaynaklarını döndürür.
 *
 * @param string $type Rezervasyon türü ('pt' ya da 'hall').
 * @return WP_Post[] Kaynak listesi.
 */
function aktif_spor_core_get_booking_resources( $type ) {
	if ( 'pt' === $type ) {
		return aktif_spor_core_get_booking_trainers();
	}

	if ( 'hall' === $type ) {
		return aktif_spor_core_get_booking_halls();
	}

	return array();
}

/**
 * Rezervasyon kaynağını (antrenör/salon) doğrular ve döndürür.
 *
 * Yalnızca yayımlanmış kayıtlar kabul edilir; hakem hizmeti kaydı salon
 * olarak rezerve edilemez.
 *
 * @param string $type        Rezervasyon türü.
 * @param int    $resource_id Kaynak (içerik) kimliği.
 * @return WP_Post|null Kaynak kaydı ya da null.
 */
function aktif_spor_core_get_booking_resource( $type, $resource_id ) {
	$resource_id = absint( $resource_id );

	if ( ! $resource_id ) {
		return null;
	}

	if ( 'pt' === $type ) {
		$post_type = 'trainer';
	} elseif ( 'hall' === $type ) {
		$post_type = 'hall';
	} else {
		return null;
	}

	$post = get_post( $resource_id );

	if ( ! $post || $post_type !== $post->post_type || 'publish' !== $post->post_status ) {
		return null;
	}

	if ( 'hall' === $type && in_array( (string) $post->post_name, aktif_spor_core_booking_non_reservable_hall_slugs(), true ) ) {
		return null;
	}

	return $post;
}

/**
 * Tesisin haftanın günlerine göre çalışma saatlerini döndürür.
 *
 * Anahtar: ISO hafta günü (1 = Pazartesi ... 7 = Pazar). Değer: [başlangıç,
 * bitiş] çiftlerinden oluşan dizi. Rezervasyon saatleri bu aralıklara göre
 * üretilir.
 *
 * @return array<int,array<int,array{0:string,1:string}>> Çalışma saatleri.
 */
function aktif_spor_core_booking_opening_hours() {
	$hours = array(
		1 => array( array( '09:00', '21:00' ) ),
		2 => array( array( '09:00', '21:00' ) ),
		3 => array( array( '09:00', '21:00' ) ),
		4 => array( array( '09:00', '21:00' ) ),
		5 => array( array( '09:00', '21:00' ) ),
		6 => array( array( '09:00', '18:00' ) ),
		7 => array( array( '10:00', '16:00' ) ),
	);

	/**
	 * Rezervasyon çalışma saatlerini filtreler.
	 *
	 * @param array<int,array<int,array{0:string,1:string}>> $hours Çalışma saatleri.
	 */
	return apply_filters( 'aktif_spor_core_booking_opening_hours', $hours );
}

/**
 * Takvimdeki saat adımını (dakika) döndürür.
 *
 * @return int Saat adımı (dakika).
 */
function aktif_spor_core_booking_slot_step() {
	$step = (int) apply_filters( 'aktif_spor_core_booking_slot_step', 60 );

	if ( $step < 15 || $step > 240 ) {
		$step = 60;
	}

	return $step;
}

/**
 * PT seans süresini (dakika) döndürür.
 *
 * @return int Süre (dakika).
 */
function aktif_spor_core_booking_pt_duration() {
	$duration = (int) apply_filters( 'aktif_spor_core_booking_pt_duration', 60 );

	return $duration > 0 ? $duration : 60;
}

/**
 * Salon rezervasyonunda seçilebilecek en uzun süreyi (saat) döndürür.
 *
 * @return int En uzun süre (saat).
 */
function aktif_spor_core_booking_max_hours() {
	$hours = (int) apply_filters( 'aktif_spor_core_booking_max_hours', 4 );

	return $hours > 0 ? $hours : 4;
}

/**
 * Rezervasyonun en fazla kaç gün sonrası için yapılabileceğini döndürür.
 *
 * @return int Gün sayısı.
 */
function aktif_spor_core_booking_max_advance_days() {
	$days = (int) apply_filters( 'aktif_spor_core_booking_max_advance_days', 90 );

	return $days > 0 ? $days : 90;
}

/**
 * Aynı anda görevlendirilebilecek en fazla hakem sayısını döndürür.
 *
 * @return int Hakem kapasitesi.
 */
function aktif_spor_core_booking_referee_capacity() {
	$capacity = (int) apply_filters( 'aktif_spor_core_booking_referee_capacity', 2 );

	return max( 0, $capacity );
}

/**
 * Türkçe hafta günü adlarını döndürür.
 *
 * @return array<int,string> ISO gün numarası => Türkçe ad.
 */
function aktif_spor_core_booking_weekdays() {
	return array(
		1 => __( 'Pazartesi', 'aktif-spor-core' ),
		2 => __( 'Salı', 'aktif-spor-core' ),
		3 => __( 'Çarşamba', 'aktif-spor-core' ),
		4 => __( 'Perşembe', 'aktif-spor-core' ),
		5 => __( 'Cuma', 'aktif-spor-core' ),
		6 => __( 'Cumartesi', 'aktif-spor-core' ),
		7 => __( 'Pazar', 'aktif-spor-core' ),
	);
}

/**
 * Tarihi "12 Mart 2026 Cuma" biçiminde yazar.
 *
 * @param string $date "Y-m-d" biçiminde tarih.
 * @return string Türkçe tarih metni.
 */
function aktif_spor_core_format_booking_date_turkish( $date ) {
	$date = trim( (string) $date );

	if ( '' === $date ) {
		return '';
	}

	$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', substr( $date, 0, 10 ) );

	if ( ! $parsed ) {
		return $date;
	}

	$weekdays = aktif_spor_core_booking_weekdays();
	$weekday  = $weekdays[ (int) $parsed->format( 'N' ) ];

	return sprintf(
		/* translators: 1: Türkçe tarih, 2: Hafta günü. */
		__( '%1$s %2$s', 'aktif-spor-core' ),
		aktif_spor_core_format_date_turkish( $date ),
		$weekday
	);
}

/**
 * "Y-m-d" biçimindeki tarihin geçerli olup olmadığını denetler.
 *
 * @param string $date Tarih.
 * @return bool Geçerliyse true.
 */
function aktif_spor_core_is_valid_booking_date( $date ) {
	$date = trim( (string) $date );

	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		return false;
	}

	$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );

	return $parsed && $parsed->format( 'Y-m-d' ) === $date;
}

/**
 * Tarihin rezervasyona açık aralıkta olup olmadığını denetler.
 *
 * @param string $date "Y-m-d" biçiminde tarih.
 * @return bool Kabul edilebilir tarihse true.
 */
function aktif_spor_core_booking_date_is_allowed( $date ) {
	if ( ! aktif_spor_core_is_valid_booking_date( $date ) ) {
		return false;
	}

	$today    = new DateTimeImmutable( current_time( 'Y-m-d' ) );
	$selected = new DateTimeImmutable( $date );
	$last     = $today->modify( '+' . aktif_spor_core_booking_max_advance_days() . ' days' );

	return $selected >= $today && $selected <= $last;
}

/**
 * Süreyi dakika cinsinden normalize eder.
 *
 * @param string $type             Rezervasyon türü.
 * @param mixed  $duration_minutes İstenen süre (dakika).
 * @return int Geçerli süre (dakika) ya da 0.
 */
function aktif_spor_core_normalize_booking_duration( $type, $duration_minutes ) {
	if ( 'pt' === $type ) {
		return aktif_spor_core_booking_pt_duration();
	}

	if ( 'hall' === $type ) {
		$minutes = absint( $duration_minutes );

		if ( $minutes < 60 ) {
			return 0;
		}

		return min( $minutes, aktif_spor_core_booking_max_hours() * 60 );
	}

	return 0;
}

/**
 * Hafta gününe ait çalışma aralıklarını döndürür.
 *
 * @param string $date "Y-m-d" biçiminde tarih.
 * @return array<int,array{start:DateTimeImmutable,end:DateTimeImmutable}> Aralıklar.
 */
function aktif_spor_core_booking_windows_for_date( $date ) {
	if ( ! aktif_spor_core_is_valid_booking_date( $date ) ) {
		return array();
	}

	$day     = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
	$hours   = aktif_spor_core_booking_opening_hours();
	$weekday = (int) $day->format( 'N' );

	if ( empty( $hours[ $weekday ] ) ) {
		return array();
	}

	$windows = array();

	foreach ( (array) $hours[ $weekday ] as $window ) {
		if ( ! is_array( $window ) || count( $window ) < 2 ) {
			continue;
		}

		$start = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . (string) $window[0] );
		$end   = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . (string) $window[1] );

		if ( ! $start || ! $end || $end <= $start ) {
			continue;
		}

		$windows[] = array(
			'start' => $start,
			'end'   => $end,
		);
	}

	return $windows;
}

/**
 * Bir gün için olası rezervasyon saatlerini üretir.
 *
 * @param string $date     "Y-m-d" biçiminde tarih.
 * @param int    $duration Süre (dakika).
 * @return array<int,array{time:string,start:string,end:string}> Saat listesi.
 */
function aktif_spor_core_booking_slots_for_date( $date, $duration ) {
	$duration = absint( $duration );

	if ( ! $duration ) {
		return array();
	}

	$windows = aktif_spor_core_booking_windows_for_date( $date );
	$step    = aktif_spor_core_booking_slot_step();
	$slots   = array();

	foreach ( $windows as $window ) {
		$cursor = $window['start'];

		while ( $cursor->getTimestamp() + ( $duration * 60 ) <= $window['end']->getTimestamp() ) {
			$slots[] = array(
				'time'  => $cursor->format( 'H:i' ),
				'start' => $cursor->format( 'Y-m-d H:i:s' ),
				'end'   => $cursor->modify( '+' . $duration . ' minutes' )->format( 'Y-m-d H:i:s' ),
			);

			$cursor = $cursor->modify( '+' . $step . ' minutes' );
		}
	}

	return $slots;
}

/**
 * Seçilen tarih/saatin çalışma saatleri içinde olup olmadığını denetler.
 *
 * Saat, çalışma aralığının başlangıcından itibaren "saat adımı"na uygun
 * olmalı ve rezervasyonun tamamı aralık içinde bitmelidir.
 *
 * @param string $date       "Y-m-d" biçiminde tarih.
 * @param string $start_time "H:i" biçiminde başlangıç saati.
 * @param int    $duration   Süre (dakika).
 * @return bool Uygunsa true.
 */
function aktif_spor_core_booking_interval_within_opening_hours( $date, $start_time, $duration ) {
	$start = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $start_time );

	if ( ! $start || ! absint( $duration ) ) {
		return false;
	}

	$start_minutes = ( (int) $start->format( 'H' ) * 60 ) + (int) $start->format( 'i' );
	$end_minutes   = $start_minutes + absint( $duration );
	$step          = aktif_spor_core_booking_slot_step();

	foreach ( aktif_spor_core_booking_windows_for_date( $date ) as $window ) {
		$window_start = ( (int) $window['start']->format( 'H' ) * 60 ) + (int) $window['start']->format( 'i' );
		$window_end   = ( (int) $window['end']->format( 'H' ) * 60 ) + (int) $window['end']->format( 'i' );

		if ( $start_minutes < $window_start || $end_minutes > $window_end ) {
			continue;
		}

		if ( 0 !== ( ( $start_minutes - $window_start ) % $step ) ) {
			continue;
		}

		return true;
	}

	return false;
}

/**
 * Rezervasyon başlangıcının gelecekte olup olmadığını denetler.
 *
 * @param string $start_datetime "Y-m-d H:i:s" biçiminde başlangıç.
 * @return bool Gelecekteyse true.
 */
function aktif_spor_core_booking_is_future( $start_datetime ) {
	return (string) $start_datetime > (string) current_time( 'mysql' );
}

/**
 * Belirtilen aralıkta bir kaynağın çakışan rezervasyonunu arar.
 *
 * `$lock` true olduğunda sorgu `FOR UPDATE` ile çalışır. Çağıran taraf bunu
 * açık bir transaction içinde kullanmalıdır; böylece aynı kaynak için eşzamanlı
 * iki rezervasyon birbirinin arasına giremez.
 *
 * @param string $type        Rezervasyon türü ('pt' ya da 'hall').
 * @param int    $resource_id Kaynak kimliği.
 * @param string $start       Aralık başlangıcı ("Y-m-d H:i:s").
 * @param string $end         Aralık bitişi ("Y-m-d H:i:s").
 * @param bool   $lock        Satırları kilitle.
 * @return int Çakışan rezervasyon kimliği (0 = çakışma yok).
 */
function aktif_spor_core_find_booking_conflict( $type, $resource_id, $start, $end, $lock = false ) {
	global $wpdb;

	if ( ! in_array( $type, aktif_spor_core_booking_supported_types(), true ) ) {
		return 0;
	}

	$table = aktif_spor_core_bookings_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return 0;
	}

	$is_pt = 'pt' === $type;

	$sql = $wpdb->prepare(
		"SELECT id FROM {$table} WHERE booking_type = %s AND trainer_id = %d AND hall_id = %d AND status <> %s AND start_datetime < %s AND end_datetime > %s ORDER BY id ASC LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tablo adı ön ekten gelir.
		$type,
		$is_pt ? absint( $resource_id ) : 0,
		$is_pt ? 0 : absint( $resource_id ),
		'cancelled',
		$end,
		$start
	);

	if ( $lock ) {
		$sql .= ' FOR UPDATE';
	}

	return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- sorgu yukarıda hazırlandı.
}

/**
 * Belirtilen aralıkta bir kaynağın rezervasyonlarını döndürür.
 *
 * @param string $type        Rezervasyon türü.
 * @param int    $resource_id Kaynak kimliği.
 * @param string $start       Aralık başlangıcı.
 * @param string $end         Aralık bitişi.
 * @return array<int,object> Rezervasyon satırları.
 */
function aktif_spor_core_get_booking_rows_between( $type, $resource_id, $start, $end ) {
	global $wpdb;

	if ( ! in_array( $type, aktif_spor_core_booking_supported_types(), true ) ) {
		return array();
	}

	$table = aktif_spor_core_bookings_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return array();
	}

	$is_pt = 'pt' === $type;

	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- müsaitlik hesabı.
		$wpdb->prepare(
			"SELECT id, user_id, start_datetime, end_datetime, status, referee_count FROM {$table} WHERE booking_type = %s AND trainer_id = %d AND hall_id = %d AND status <> %s AND start_datetime < %s AND end_datetime > %s ORDER BY start_datetime ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tablo adı ön ekten gelir.
			$type,
			$is_pt ? absint( $resource_id ) : 0,
			$is_pt ? 0 : absint( $resource_id ),
			'cancelled',
			$end,
			$start
		)
	);

	return is_array( $rows ) ? $rows : array();
}

/**
 * Belirtilen aralıkta hakem talep eden rezervasyonları döndürür.
 *
 * @param string $start Aralık başlangıcı.
 * @param string $end   Aralık bitişi.
 * @return array<int,object> Rezervasyon satırları.
 */
function aktif_spor_core_get_referee_booking_rows_between( $start, $end ) {
	global $wpdb;

	$table = aktif_spor_core_bookings_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return array();
	}

	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- hakem kapasitesi hesabı.
		$wpdb->prepare(
			"SELECT id, referee_count, start_datetime, end_datetime FROM {$table} WHERE booking_type = %s AND status <> %s AND referee_count > 0 AND start_datetime < %s AND end_datetime > %s ORDER BY start_datetime ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tablo adı ön ekten gelir.
			'hall',
			'cancelled',
			$end,
			$start
		)
	);

	return is_array( $rows ) ? $rows : array();
}

/**
 * Belirtilen aralıkta görevlendirilmiş hakem sayısını döndürür.
 *
 * @param string $start Aralık başlangıcı.
 * @param string $end   Aralık bitişi.
 * @param bool   $lock  Satırları kilitle (transaction içinde kullanılmalı).
 * @return int Görevlendirilmiş hakem sayısı.
 */
function aktif_spor_core_count_referees_between( $start, $end, $lock = false ) {
	global $wpdb;

	$table = aktif_spor_core_bookings_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return 0;
	}

	$sql = $wpdb->prepare(
		"SELECT referee_count FROM {$table} WHERE booking_type = %s AND status <> %s AND referee_count > 0 AND start_datetime < %s AND end_datetime > %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tablo adı ön ekten gelir.
		'hall',
		'cancelled',
		$end,
		$start
	);

	if ( $lock ) {
		$sql .= ' FOR UPDATE';
	}

	$counts = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- sorgu yukarıda hazırlandı.

	return is_array( $counts ) ? array_sum( array_map( 'intval', $counts ) ) : 0;
}

/**
 * Bir kaynağın haftalık müsaitlik takvimini üretir.
 *
 * @param string $type            Rezervasyon türü.
 * @param int    $resource_id     Kaynak kimliği.
 * @param string $start_date      Takvimin başladığı tarih ("Y-m-d").
 * @param int    $days            Gün sayısı (1-14).
 * @param int    $duration        Süre (dakika).
 * @param int    $referee_count   Talep edilen hakem sayısı.
 * @return array<string,mixed> Müsaitlik verisi.
 */
function aktif_spor_core_get_booking_availability( $type, $resource_id, $start_date, $days = 7, $duration = 0, $referee_count = 0 ) {
	$resource = aktif_spor_core_get_booking_resource( $type, $resource_id );

	if ( ! $resource ) {
		return array(
			'resource' => null,
			'days'     => array(),
		);
	}

	$days = max( 1, min( 14, absint( $days ) ) );

	$start_date = aktif_spor_core_is_valid_booking_date( $start_date )
		? $start_date
		: current_time( 'Y-m-d' );

	$duration = aktif_spor_core_normalize_booking_duration( $type, $duration );

	if ( ! $duration ) {
		$duration = 'pt' === $type ? aktif_spor_core_booking_pt_duration() : 60;
	}

	$referee_count = 'hall' === $type
		? min( max( 0, absint( $referee_count ) ), aktif_spor_core_booking_referee_capacity() )
		: 0;

	$first = DateTimeImmutable::createFromFormat( '!Y-m-d', $start_date );
	$last  = $first->modify( '+' . $days . ' days' );

	$range_start = $first->format( 'Y-m-d H:i:s' );
	$range_end   = $last->format( 'Y-m-d H:i:s' );

	$bookings      = aktif_spor_core_get_booking_rows_between( $type, $resource_id, $range_start, $range_end );
	$referee_rows  = ( 'hall' === $type && $referee_count > 0 )
		? aktif_spor_core_get_referee_booking_rows_between( $range_start, $range_end )
		: array();
	$referee_limit = aktif_spor_core_booking_referee_capacity();
	$now           = current_time( 'mysql' );
	$result_days   = array();

	for ( $index = 0; $index < $days; $index++ ) {
		$day_date = $first->modify( '+' . $index . ' days' )->format( 'Y-m-d' );
		$slots    = aktif_spor_core_booking_slots_for_date( $day_date, $duration );
		$day_slots = array();

		foreach ( $slots as $slot ) {
			$available = true;
			$reason    = '';

			if ( $slot['start'] <= $now ) {
				$available = false;
				$reason    = 'past';
			} else {
				foreach ( $bookings as $booking ) {
					if ( $booking->start_datetime < $slot['end'] && $booking->end_datetime > $slot['start'] ) {
						$available = false;
						$reason    = 'booked';
						break;
					}
				}

				if ( $available && ! empty( $referee_rows ) ) {
					$used = 0;

					foreach ( $referee_rows as $referee_booking ) {
						if ( $referee_booking->start_datetime < $slot['end'] && $referee_booking->end_datetime > $slot['start'] ) {
							$used += (int) $referee_booking->referee_count;
						}
					}

					if ( $used + $referee_count > $referee_limit ) {
						$available = false;
						$reason    = 'referee';
					}
				}
			}

			$day_slots[] = array(
				'time'      => $slot['time'],
				'start'     => $slot['start'],
				'end'       => $slot['end'],
				'available' => $available,
				'reason'    => $reason,
			);
		}

		$result_days[] = array(
			'date'    => $day_date,
			'label'   => aktif_spor_core_format_booking_date_turkish( $day_date ),
			'weekday' => (int) $first->modify( '+' . $index . ' days' )->format( 'N' ),
			'slots'   => $day_slots,
		);
	}

	return array(
		'resource'      => $resource,
		'type'          => $type,
		'duration'      => $duration,
		'referee_count' => $referee_count,
		'days'          => $result_days,
	);
}

/**
 * Bir rezervasyonun kredi maliyetini hesaplar.
 *
 * Varsayılan: PT seansı 1 kredi; salon kiralama saat başına 1 kredi; talep
 * edilen her hakem 1 kredi. Tüm değerler filtreyle değiştirilebilir.
 *
 * @param string $type          Rezervasyon türü.
 * @param int    $duration      Süre (dakika).
 * @param int    $referee_count Hakem sayısı.
 * @return int Kredi maliyeti.
 */
function aktif_spor_core_booking_credit_cost( $type, $duration, $referee_count = 0 ) {
	$duration      = absint( $duration );
	$referee_count = max( 0, absint( $referee_count ) );

	if ( 'pt' === $type ) {
		$cost = (int) apply_filters( 'aktif_spor_core_booking_pt_credit_cost', 1 );

		return max( 0, $cost );
	}

	if ( 'hall' !== $type ) {
		return 0;
	}

	$hours          = max( 1, (int) ceil( $duration / 60 ) );
	$per_hour       = (int) apply_filters( 'aktif_spor_core_booking_hall_hour_credit_cost', 1 );
	$per_referee    = (int) apply_filters( 'aktif_spor_core_booking_referee_credit_cost', 1 );
	$cost           = ( $hours * $per_hour ) + ( $referee_count * $per_referee );

	/**
	 * Rezervasyonun toplam kredi maliyetini filtreler.
	 *
	 * @param int    $cost          Hesaplanan maliyet.
	 * @param string $type          Rezervasyon türü.
	 * @param int    $duration      Süre (dakika).
	 * @param int    $referee_count Hakem sayısı.
	 */
	$cost = (int) apply_filters( 'aktif_spor_core_booking_credit_cost', $cost, $type, $duration, $referee_count );

	return max( 0, $cost );
}

/**
 * Yeni bir rezervasyon oluşturur.
 *
 * Akış:
 *   1. Girdi, kaynak, tarih/saat, çalışma saatleri ve kredi bakiyesi doğrulanır.
 *   2. Kısa bir DB transaction'ında hakem kapasitesi ve kaynak çakışması
 *      kilitli sorguyla denetlenir, rezervasyon yazılır ve COMMIT edilir.
 *   3. Kredi kullanılacaksa (transaction kapandıktan sonra) kredi düşülür;
 *      düşme başarısız olursa yazılan rezervasyon geri alınır.
 *
 * @param array<string,mixed> $args Rezervasyon alanları.
 * @return int|WP_Error Rezervasyon kimliği ya da hata.
 */
function aktif_spor_core_create_booking( $args ) {
	global $wpdb;

	$args = wp_parse_args(
		$args,
		array(
			'user_id'         => 0,
			'booking_type'    => 'pt',
			'resource_id'     => 0,
			'date'            => '',
			'start_time'      => '',
			'duration_minutes' => 0,
			'referee_count'   => 0,
			'note'            => '',
			'pay_with_credits' => false,
		)
	);

	$user_id = absint( $args['user_id'] );

	if ( ! $user_id || ! get_userdata( $user_id ) ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_kullanici_yok',
			__( 'Rezervasyon yapmak için giriş yapmalısınız.', 'aktif-spor-core' )
		);
	}

	$type = sanitize_key( (string) $args['booking_type'] );

	if ( ! in_array( $type, aktif_spor_core_booking_supported_types(), true ) ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_turu_gecersiz',
			__( 'Geçersiz rezervasyon türü.', 'aktif-spor-core' )
		);
	}

	$resource = aktif_spor_core_get_booking_resource( $type, $args['resource_id'] );

	if ( ! $resource ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_kaynak_yok',
			__( 'Seçilen antrenör veya salon bulunamadı.', 'aktif-spor-core' )
		);
	}

	$date = trim( (string) $args['date'] );

	if ( ! aktif_spor_core_is_valid_booking_date( $date ) ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_gecersiz_slot',
			__( 'Geçersiz rezervasyon tarihi.', 'aktif-spor-core' )
		);
	}

	if ( $date < current_time( 'Y-m-d' ) ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_gecmis',
			__( 'Geçmiş bir tarih veya saat için rezervasyon yapılamaz.', 'aktif-spor-core' )
		);
	}

	if ( ! aktif_spor_core_booking_date_is_allowed( $date ) ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_tarih_gecersiz',
			__( 'Seçilen tarih çok ileride. Rezervasyonlar en fazla 90 gün sonrası için yapılabilir.', 'aktif-spor-core' )
		);
	}

	$start_time = trim( (string) $args['start_time'] );

	if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $start_time ) ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_gecersiz_slot',
			__( 'Geçersiz rezervasyon saati.', 'aktif-spor-core' )
		);
	}

	$duration = aktif_spor_core_normalize_booking_duration( $type, $args['duration_minutes'] );

	if ( ! $duration ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_gecersiz_slot',
			__( 'Geçersiz rezervasyon süresi.', 'aktif-spor-core' )
		);
	}

	$referee_capacity = aktif_spor_core_booking_referee_capacity();
	$referee_count    = 'hall' === $type
		? min( max( 0, absint( $args['referee_count'] ) ), $referee_capacity )
		: 0;

	if ( ! aktif_spor_core_booking_interval_within_opening_hours( $date, $start_time, $duration ) ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_kapali',
			__( 'Seçilen gün ve saat tesisin çalışma saatleri dışında.', 'aktif-spor-core' )
		);
	}

	$start_dt = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $start_time );

	if ( ! $start_dt ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_gecersiz_slot',
			__( 'Geçersiz rezervasyon saati.', 'aktif-spor-core' )
		);
	}

	$start = $start_dt->format( 'Y-m-d H:i:s' );
	$end   = $start_dt->modify( '+' . $duration . ' minutes' )->format( 'Y-m-d H:i:s' );

	if ( ! aktif_spor_core_booking_is_future( $start ) ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_gecmis',
			__( 'Geçmiş bir tarih veya saat için rezervasyon yapılamaz.', 'aktif-spor-core' )
		);
	}

	$member = aktif_spor_core_ensure_member( $user_id );

	if ( ! $member ) {
		return new WP_Error(
			'aktif_spor_uye_yok',
			__( 'Üye kaydınız bulunamadı. Lütfen yöneticiyle iletişime geçin.', 'aktif-spor-core' )
		);
	}

	// Askıda (veya pasif/iptal) üyeler yeni rezervasyon yapamaz.
	if ( ! in_array( (string) $member->status, array( 'active' ), true ) ) {
		return new WP_Error(
			'aktif_spor_uye_askida',
			__( 'Üyeliğiniz askıda olduğu için yeni rezervasyon yapamazsınız. Lütfen yöneticiyle iletişime geçin.', 'aktif-spor-core' )
		);
	}

	$table = aktif_spor_core_bookings_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_tablosu_yok',
			__( 'Rezervasyon tablosu bulunamadı. Eklenti etkinleştirilmelidir.', 'aktif-spor-core' )
		);
	}

	$pay_with_credits = (bool) $args['pay_with_credits'];
	$credit_cost      = aktif_spor_core_booking_credit_cost( $type, $duration, $referee_count );
	$credits_used     = ( $pay_with_credits && $credit_cost > 0 ) ? $credit_cost : 0;

	if ( $credits_used > 0 ) {
		$balance = aktif_spor_core_get_member_credit_balance( $user_id );

		if ( $balance < $credits_used ) {
			return new WP_Error(
				'aktif_spor_yetersiz_kredi',
				sprintf(
					/* translators: 1: Gerekli kredi, 2: Mevcut bakiye. */
					__( 'Yetersiz kredi. Bu rezervasyon için %1$d kredi gerekli; bakiyeniz %2$d kredi.', 'aktif-spor-core' ),
					$credits_used,
					$balance
				)
			);
		}
	}

	$note = sanitize_textarea_field( (string) $args['note'] );
	$note = function_exists( 'mb_substr' ) ? mb_substr( $note, 0, 500 ) : substr( $note, 0, 500 );

	$now       = current_time( 'mysql' );
	$trainer_id = 'pt' === $type ? (int) $resource->ID : 0;
	$hall_id    = 'hall' === $type ? (int) $resource->ID : 0;

	// Rezervasyon kaydı kısa bir transaction içinde yazılır. Kredi yardımcısı
	// kendi transaction'ını yönettiği için bu blok COMMIT ile kapatılmalıdır.
	$started = $wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- rezervasyon transaction'ı.

	if ( false === $started ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_kaydedilemedi',
			__( 'Rezervasyon kaydedilemedi. Lütfen tekrar deneyin.', 'aktif-spor-core' )
		);
	}

	// Kilit sırası her zaman aynıdır: önce hakem havuzu, sonra kaynak.
	// Bu sıra, farklı salonların aynı hakem havuzunu kilitlemesi hâlinde
	// oluşabilecek kilit döngülerini önler.
	if ( 'hall' === $type && $referee_count > 0 ) {
		$used_referees = aktif_spor_core_count_referees_between( $start, $end, true );

		if ( $used_referees + $referee_count > $referee_capacity ) {
			$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- rezervasyon iptali.

			return new WP_Error(
				'aktif_spor_rezervasyon_hakem_dolu',
				__( 'Seçtiğiniz saatte yeterli hakem bulunmuyor. Lütfen hakem sayısını azaltın veya başka bir saat seçin.', 'aktif-spor-core' )
			);
		}
	}

	$conflict = aktif_spor_core_find_booking_conflict( $type, $resource->ID, $start, $end, true );

	if ( $conflict ) {
		$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- çakışan rezervasyon.

		return new WP_Error(
			'aktif_spor_rezervasyon_cakismasi',
			__( 'Seçtiğiniz saat aralığı dolu. Lütfen başka bir saat seçin.', 'aktif-spor-core' )
		);
	}

	$previous_suppress = $wpdb->suppress_errors( true );

	$inserted = $wpdb->insert(
		$table,
		array(
			'user_id'        => $user_id,
			'member_id'      => (int) $member->id,
			'booking_type'   => $type,
			'trainer_id'     => $trainer_id,
			'hall_id'        => $hall_id,
			'start_datetime' => $start,
			'end_datetime'   => $end,
			'active_slot'    => $start,
			'status'         => 'confirmed',
			'credits_used'   => $credits_used,
			'referee_count'  => $referee_count,
			'note'           => $note,
			'created_at'     => $now,
			'updated_at'     => $now,
		),
		array( '%d', '%d', '%s', '%d', '%d', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s', '%s' )
	);

	$wpdb->suppress_errors( $previous_suppress );

	if ( false === $inserted ) {
		$last_error = (string) $wpdb->last_error;

		$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- başarısız ekleme.

		if ( false !== stripos( $last_error, 'duplicate' ) ) {
			return new WP_Error(
				'aktif_spor_rezervasyon_cakismasi',
				__( 'Seçtiğiniz saat aralığı dolu. Lütfen başka bir saat seçin.', 'aktif-spor-core' )
			);
		}

		return new WP_Error(
			'aktif_spor_rezervasyon_kaydedilemedi',
			__( 'Rezervasyon kaydedilemedi. Lütfen tekrar deneyin.', 'aktif-spor-core' )
		);
	}

	$booking_id = (int) $wpdb->insert_id;

	if ( false === $wpdb->query( 'COMMIT' ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- rezervasyonu kalıcılaştırma.
		$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- başarısız COMMIT sonrası geri alma.

		return new WP_Error(
			'aktif_spor_rezervasyon_kaydedilemedi',
			__( 'Rezervasyon kaydedilemedi. Lütfen tekrar deneyin.', 'aktif-spor-core' )
		);
	}

	// Kredi düşümü, rezervasyon transaction'ı kapandıktan sonra yapılır;
	// aktif_spor_core_adjust_member_credits() kendi transaction'ını yönetir.
	if ( $credits_used > 0 ) {
		$reason = sprintf(
			/* translators: 1: Rezervasyon türü, 2: Başlangıç tarihi/saati. */
			__( 'Rezervasyon kredisi: %1$s (%2$s)', 'aktif-spor-core' ),
			aktif_spor_core_get_booking_type_label( $type ),
			$start
		);

		$deducted = aktif_spor_core_adjust_member_credits( $user_id, -$credits_used, $reason );

		if ( is_wp_error( $deducted ) ) {
			$deleted = $wpdb->delete( $table, array( 'id' => $booking_id ), array( '%d' ) );

			if ( false === $deleted || 0 === (int) $deleted ) {
				error_log( 'aktif-spor-core: kredi düşülemedi ve rezervasyon geri alınamadı (booking_id: ' . $booking_id . ').' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- geri alma hatası izlenebilir olmalı.
			}

			return $deducted;
		}
	}

	/**
	 * Yeni bir rezervasyon oluşturulduğunda tetiklenir.
	 *
	 * 6. görevdeki rezervasyon bildirimleri bu kancaya bağlanır.
	 *
	 * @param int    $booking_id  Rezervasyon kimliği.
	 * @param int    $user_id     WordPress kullanıcı kimliği.
	 * @param string $type        Rezervasyon türü.
	 * @param int    $resource_id Kaynak kimliği.
	 * @param string $start       Başlangıç ("Y-m-d H:i:s").
	 * @param string $end         Bitiş ("Y-m-d H:i:s").
	 */
	do_action( 'aktif_spor_core_booking_created', $booking_id, $user_id, $type, (int) $resource->ID, $start, $end );

	return $booking_id;
}

/**
 * Rezervasyon durumunu günceller.
 *
 * İptal edilen rezervasyonun `active_slot` değeri NULL yapılır; böylece
 * benzersiz saat anahtarı o saati yeniden rezervasyona açar. Durum
 * değişiklikleri 6. görevdeki bildirimler için kanca yayınlar.
 *
 * @param int    $booking_id Rezervasyon kimliği.
 * @param string $status     Yeni durum anahtarı.
 * @return true|WP_Error Başarılıysa true, aksi hâlde hata.
 */
function aktif_spor_core_update_booking_status( $booking_id, $status ) {
	global $wpdb;

	$booking_id = absint( $booking_id );
	$status     = sanitize_key( (string) $status );
	$statuses   = aktif_spor_core_get_booking_statuses();

	if ( ! $booking_id || ! isset( $statuses[ $status ] ) ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_durumu_gecersiz',
			__( 'Geçersiz rezervasyon durumu.', 'aktif-spor-core' )
		);
	}

	$booking = aktif_spor_core_get_booking( $booking_id );

	if ( ! $booking ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_yok',
			__( 'Rezervasyon bulunamadı.', 'aktif-spor-core' )
		);
	}

	$previous = (string) $booking->status;
	$table    = aktif_spor_core_bookings_table();
	$data     = array(
		'status'     => $status,
		'updated_at' => current_time( 'mysql' ),
	);

	// İptalde saat serbest bırakılır; diğer durumlarda etkin saat korunur.
	$data['active_slot'] = 'cancelled' === $status ? null : (string) $booking->start_datetime;

	$previous_suppress = $wpdb->suppress_errors( true );
	$updated           = $wpdb->update( $table, $data, array( 'id' => $booking_id ) );
	$wpdb->suppress_errors( $previous_suppress );

	if ( false === $updated ) {
		return new WP_Error(
			'aktif_spor_rezervasyon_guncellenemedi',
			__( 'Rezervasyon durumu güncellenemedi.', 'aktif-spor-core' )
		);
	}

	if ( $previous !== $status ) {
		/**
		 * Rezervasyon durumu değiştiğinde tetiklenir.
		 *
		 * @param int    $booking_id Rezervasyon kimliği.
		 * @param string $status     Yeni durum.
		 * @param string $previous   Önceki durum.
		 */
		do_action( 'aktif_spor_core_booking_status_changed', $booking_id, $status, $previous );
	}

	return true;
}

/**
 * Tek bir rezervasyon kaydını döndürür.
 *
 * @param int $booking_id Rezervasyon kimliği.
 * @return object|null Rezervasyon satırı ya da null.
 */
function aktif_spor_core_get_booking( $booking_id ) {
	global $wpdb;

	$booking_id = absint( $booking_id );
	$table      = aktif_spor_core_bookings_table();

	if ( ! $booking_id || ! aktif_spor_core_table_exists( $table ) ) {
		return null;
	}

	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $booking_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tekil kayıt okuma.
}

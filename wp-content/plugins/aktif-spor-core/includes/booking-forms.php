<?php
/**
 * Rezervasyon formları: antrenör (PT) seansı ve salon kiralama.
 *
 * Formlar "admin-post.php" üzerinden işlenir; sonuç Türkçe mesajla aynı
 * sayfaya yönlendirilerek bildirilir. Müsaitlik takvimi sunucu tarafında
 * üretilir; JavaScript gerekmez.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Rezervasyon mesajlarını döndürür.
 *
 * @return array<string,string> Mesaj anahtarı => Türkçe mesaj.
 */
function aktif_spor_core_booking_messages() {
	$messages = array(
		'rezervasyon_basarili'        => __( 'Rezervasyonunuz oluşturuldu.', 'aktif-spor-core' ),
		'rezervasyon_hatasi'          => __( 'Rezervasyon oluşturulamadı. Lütfen tekrar deneyin.', 'aktif-spor-core' ),
		'rezervasyon_giris_yapin'     => __( 'Rezervasyon yapmak için giriş yapmalısınız.', 'aktif-spor-core' ),
		'rezervasyon_kaynak_yok'      => __( 'Seçilen antrenör veya salon bulunamadı.', 'aktif-spor-core' ),
		'rezervasyon_alan_eksik'      => __( 'Lütfen antrenör/salon, tarih ve saat seçin.', 'aktif-spor-core' ),
		'rezervasyon_gecersiz_slot'   => __( 'Seçilen saat geçersiz. Lütfen takvimden bir saat seçin.', 'aktif-spor-core' ),
		'rezervasyon_tarih_gecersiz'  => __( 'Seçilen tarih geçersiz. Rezervasyonlar en fazla 90 gün sonrası için yapılabilir.', 'aktif-spor-core' ),
		'rezervasyon_gecmis'          => __( 'Geçmiş bir tarih veya saat için rezervasyon yapılamaz.', 'aktif-spor-core' ),
		'rezervasyon_kapali'          => __( 'Seçilen gün ve saat tesisin çalışma saatleri dışında.', 'aktif-spor-core' ),
		'rezervasyon_cakismasi'       => __( 'Seçtiğiniz saat aralığı dolu. Lütfen başka bir saat seçin.', 'aktif-spor-core' ),
		'rezervasyon_hakem_dolu'      => __( 'Seçtiğiniz saatte yeterli hakem bulunmuyor. Lütfen hakem sayısını azaltın veya başka bir saat seçin.', 'aktif-spor-core' ),
		'rezervasyon_yetersiz_kredi'  => __( 'Yetersiz kredi. Lütfen kredi bakiyenizi kontrol edin.', 'aktif-spor-core' ),
		'rezervasyon_uye_yok'         => __( 'Üye kaydınız bulunamadı. Lütfen yöneticiyle iletişime geçin.', 'aktif-spor-core' ),
		'rezervasyon_kaydedilemedi'   => __( 'Rezervasyon kaydedilemedi. Lütfen tekrar deneyin.', 'aktif-spor-core' ),
	);

	/**
	 * Rezervasyon mesajlarını filtreler.
	 *
	 * @param array<string,string> $messages Mesaj anahtarı => Türkçe mesaj.
	 */
	return apply_filters( 'aktif_spor_core_booking_messages', $messages );
}

/**
 * Başarı sayılan rezervasyon mesajlarını döndürür.
 *
 * @return string[] Mesaj anahtarları.
 */
function aktif_spor_core_booking_success_messages() {
	return array( 'rezervasyon_basarili' );
}

/**
 * Rezervasyon hata mesajının saklandığı transient anahtarını döndürür.
 *
 * @param int $user_id WordPress kullanıcı kimliği.
 * @return string Transient anahtarı.
 */
function aktif_spor_core_booking_error_transient_key( $user_id ) {
	return 'aktif_spor_rezervasyon_hata_' . absint( $user_id );
}

/**
 * Rezervasyon hata mesajını kısa süreliğine saklar.
 *
 * Yönlendirme sonrasında ayrıntılı hata (ör. güncel kredi bakiyesi) bu yolla
 * gösterilir.
 *
 * @param int    $user_id WordPress kullanıcı kimliği.
 * @param string $message Türkçe hata mesajı.
 */
function aktif_spor_core_store_booking_error( $user_id, $message ) {
	$message = trim( (string) $message );

	if ( '' === $message || ! absint( $user_id ) ) {
		return;
	}

	set_transient( aktif_spor_core_booking_error_transient_key( $user_id ), $message, 120 );
}

/**
 * İstekte taşınan rezervasyon bildirimini döndürür.
 *
 * @return array{message:string,type:string} Mesaj ve tür ('basari'/'hata').
 */
function aktif_spor_core_get_booking_request_notice() {
	$user_id = get_current_user_id();

	if ( $user_id ) {
		$transient_key = aktif_spor_core_booking_error_transient_key( $user_id );
		$dynamic       = get_transient( $transient_key );

		if ( is_string( $dynamic ) && '' !== trim( $dynamic ) ) {
			delete_transient( $transient_key );

			return array(
				'message' => $dynamic,
				'type'    => 'hata',
			);
		}
	}

	if ( ! isset( $_GET['as_mesaj'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- salt okunur bildirim parametresi.
		return array(
			'message' => '',
			'type'    => 'hata',
		);
	}

	$key = sanitize_key( wp_unslash( $_GET['as_mesaj'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- salt okunur bildirim parametresi.

	$messages = aktif_spor_core_booking_messages();

	if ( ! isset( $messages[ $key ] ) ) {
		return array(
			'message' => '',
			'type'    => 'hata',
		);
	}

	return array(
		'message' => $messages[ $key ],
		'type'    => in_array( $key, aktif_spor_core_booking_success_messages(), true ) ? 'basari' : 'hata',
	);
}

/**
 * Rezervasyon bildirimini yazdırır.
 */
function aktif_spor_core_render_booking_request_message() {
	$notice = aktif_spor_core_get_booking_request_notice();

	aktif_spor_core_render_message( $notice['message'], $notice['type'] );
}

/**
 * Rezervasyon alanında kullanılan kısa kodları döndürür.
 *
 * @return string[] Kısa kod adları.
 */
function aktif_spor_core_booking_shortcodes() {
	return array(
		'aktif_spor_pt_booking',
		'aktif_spor_hall_booking',
		'aktif_spor_booking_area',
	);
}

/**
 * Rezervasyon formu için stilleri yükler.
 */
function aktif_spor_core_enqueue_booking_assets() {
	if ( ! is_singular() ) {
		return;
	}

	$post = get_post();

	if ( ! $post ) {
		return;
	}

	$content = (string) $post->post_content;

	foreach ( aktif_spor_core_booking_shortcodes() as $shortcode ) {
		if ( has_shortcode( $content, (string) $shortcode ) ) {
			wp_enqueue_style(
				'aktif-spor-membership',
				plugins_url( 'assets/css/membership.css', AKTIF_SPOR_CORE_PLUGIN_FILE ),
				array(),
				aktif_spor_core_asset_version( 'assets/css/membership.css' )
			);

			wp_enqueue_style(
				'aktif-spor-booking',
				plugins_url( 'assets/css/booking.css', AKTIF_SPOR_CORE_PLUGIN_FILE ),
				array( 'aktif-spor-membership' ),
				aktif_spor_core_asset_version( 'assets/css/booking.css' )
			);

			wp_enqueue_script(
				'aktif-spor-booking-schedule',
				plugins_url( 'assets/js/booking-schedule.js', AKTIF_SPOR_CORE_PLUGIN_FILE ),
				array(),
				aktif_spor_core_asset_version( 'assets/js/booking-schedule.js' ),
				true
			);

			return;
		}
	}
}
add_action( 'wp_enqueue_scripts', 'aktif_spor_core_enqueue_booking_assets' );

/**
 * Rezervasyon formu gönderimini işler.
 */
function aktif_spor_core_handle_booking_submission() {
	$redirect = aktif_spor_core_get_redirect_target( aktif_spor_core_get_current_url() );

	if ( ! is_user_logged_in() ) {
		aktif_spor_core_redirect_with_message( $redirect, 'rezervasyon_giris_yapin' );
	}

	$nonce = isset( $_POST['as_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['as_nonce'] ) ) : '';

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'aktif_spor_booking' ) ) {
		aktif_spor_core_store_booking_error(
			get_current_user_id(),
			__( 'İsteğiniz doğrulanamadı. Lütfen formu yeniden gönderin.', 'aktif-spor-core' )
		);
		aktif_spor_core_redirect_with_message( $redirect, 'rezervasyon_hatasi' );
	}

	$type        = isset( $_POST['as_tur'] ) ? sanitize_key( wp_unslash( $_POST['as_tur'] ) ) : '';
	$resource_id = isset( $_POST['as_kaynak'] ) ? absint( wp_unslash( $_POST['as_kaynak'] ) ) : 0;
	$slot        = isset( $_POST['as_slot'] ) ? sanitize_text_field( wp_unslash( $_POST['as_slot'] ) ) : '';
	$duration_h  = isset( $_POST['as_sure'] ) ? absint( wp_unslash( $_POST['as_sure'] ) ) : 1;
	$referees    = isset( $_POST['as_hakem'] ) ? absint( wp_unslash( $_POST['as_hakem'] ) ) : 0;
	$note        = isset( $_POST['as_not'] ) ? sanitize_textarea_field( wp_unslash( $_POST['as_not'] ) ) : '';
	$pay_credits = isset( $_POST['as_kredi'] ) && '1' === (string) wp_unslash( $_POST['as_kredi'] );

	if ( ! in_array( $type, aktif_spor_core_booking_supported_types(), true )
		|| ! $resource_id
		|| ! preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $slot ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'rezervasyon_alan_eksik' );
	}

	$slot_parts = explode( ' ', $slot, 2 );
	$date       = $slot_parts[0];
	$start_time = $slot_parts[1];
	$duration   = 'hall' === $type ? max( 1, $duration_h ) * 60 : aktif_spor_core_booking_pt_duration();

	$result = aktif_spor_core_create_booking(
		array(
			'user_id'          => get_current_user_id(),
			'booking_type'     => $type,
			'resource_id'      => $resource_id,
			'date'             => $date,
			'start_time'       => $start_time,
			'duration_minutes' => $duration,
			'referee_count'    => 'hall' === $type ? $referees : 0,
			'note'             => $note,
			'pay_with_credits' => $pay_credits,
		)
	);

	if ( is_wp_error( $result ) ) {
		$message_keys = array(
			'aktif_spor_rezervasyon_kullanici_yok'   => 'rezervasyon_giris_yapin',
			'aktif_spor_rezervasyon_kaynak_yok'      => 'rezervasyon_kaynak_yok',
			'aktif_spor_rezervasyon_tarih_gecersiz'  => 'rezervasyon_tarih_gecersiz',
			'aktif_spor_rezervasyon_gecersiz_slot'   => 'rezervasyon_gecersiz_slot',
			'aktif_spor_rezervasyon_kapali'          => 'rezervasyon_kapali',
			'aktif_spor_rezervasyon_gecmis'          => 'rezervasyon_gecmis',
			'aktif_spor_rezervasyon_cakismasi'       => 'rezervasyon_cakismasi',
			'aktif_spor_rezervasyon_hakem_dolu'      => 'rezervasyon_hakem_dolu',
			'aktif_spor_yetersiz_kredi'              => 'rezervasyon_yetersiz_kredi',
			'aktif_spor_uye_yok'                     => 'rezervasyon_uye_yok',
			'aktif_spor_rezervasyon_kaydedilemedi'   => 'rezervasyon_kaydedilemedi',
			'aktif_spor_rezervasyon_tablosu_yok'     => 'rezervasyon_kaydedilemedi',
			'aktif_spor_rezervasyon_turu_gecersiz'   => 'rezervasyon_gecersiz_slot',
		);

		$code        = $result->get_error_code();
		$message_key = isset( $message_keys[ $code ] ) ? $message_keys[ $code ] : 'rezervasyon_hatasi';

		aktif_spor_core_store_booking_error( get_current_user_id(), $result->get_error_message() );
		aktif_spor_core_redirect_with_message( $redirect, $message_key );
	}

	aktif_spor_core_redirect_with_message( $redirect, 'rezervasyon_basarili' );
}
add_action( 'admin_post_aktif_spor_booking', 'aktif_spor_core_handle_booking_submission' );
add_action( 'admin_post_nopriv_aktif_spor_booking', 'aktif_spor_core_handle_booking_submission' );

/**
 * Rezervasyon formundan gelen GET parametresini okur.
 *
 * @param string $key Parametre adı.
 * @return string Temizlenmiş değer.
 */
function aktif_spor_core_booking_get_param( $key ) {
	if ( ! isset( $_GET[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- salt okunur takvim filtresi.
		return '';
	}

	return sanitize_text_field( wp_unslash( $_GET[ $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- salt okunur takvim filtresi.
}

/**
 * Takvim gezinme bağlantısı üretir.
 *
 * @param string              $base_url Sayfa adresi (as_* parametrelerinden arındırılmış).
 * @param string              $type     Rezervasyon türü.
 * @param int                 $resource_id Kaynak kimliği.
 * @param string              $date     Hafta başlangıcı.
 * @param int                 $hours    Salon süresi (saat).
 * @param int                 $referees Hakem sayısı.
 * @return string Bağlantı adresi.
 */
function aktif_spor_core_booking_calendar_url( $base_url, $type, $resource_id, $date, $hours = 1, $referees = 0 ) {
	$resource_key = 'pt' === $type ? 'as_antrenor' : 'as_salon';

	$args = array(
		$resource_key     => absint( $resource_id ),
		'as_hafta'        => $date,
	);

	if ( 'hall' === $type ) {
		$args['as_sure']  = max( 1, absint( $hours ) );
		$args['as_hakem'] = max( 0, absint( $referees ) );
	}

	return add_query_arg( $args, $base_url );
}

/**
 * Rezervasyon formunu (PT ya da salon) oluşturur.
 *
 * @param string              $type       Rezervasyon türü.
 * @param array<string,mixed> $atts       Kısa kod ayarları.
 * @param string              $shortcode  Kısa kod adı.
 * @return string Form HTML'i.
 */
/**
 * Short translated weekday labels (1 = Monday, 7 = Sunday).
 */
function aktif_spor_core_booking_weekday_short( $weekday ) {
	$labels = array(
		1 => __( 'Pzt', 'aktif-spor-core' ),
		2 => __( 'Sal', 'aktif-spor-core' ),
		3 => __( 'Çar', 'aktif-spor-core' ),
		4 => __( 'Per', 'aktif-spor-core' ),
		5 => __( 'Cum', 'aktif-spor-core' ),
		6 => __( 'Cmt', 'aktif-spor-core' ),
		7 => __( 'Paz', 'aktif-spor-core' ),
	);

	return isset( $labels[ (int) $weekday ] ) ? $labels[ (int) $weekday ] : '';
}

/**
 * Short translated month label for a Y-m-d date.
 */
function aktif_spor_core_booking_month_short( $date ) {
	$months = array(
		'01' => __( 'Oca', 'aktif-spor-core' ),
		'02' => __( 'Şub', 'aktif-spor-core' ),
		'03' => __( 'Mar', 'aktif-spor-core' ),
		'04' => __( 'Nis', 'aktif-spor-core' ),
		'05' => __( 'May', 'aktif-spor-core' ),
		'06' => __( 'Haz', 'aktif-spor-core' ),
		'07' => __( 'Tem', 'aktif-spor-core' ),
		'08' => __( 'Ağu', 'aktif-spor-core' ),
		'09' => __( 'Eyl', 'aktif-spor-core' ),
		'10' => __( 'Eki', 'aktif-spor-core' ),
		'11' => __( 'Kas', 'aktif-spor-core' ),
		'12' => __( 'Ara', 'aktif-spor-core' ),
	);
	$key    = substr( (string) $date, 5, 2 );

	return isset( $months[ $key ] ) ? $months[ $key ] : '';
}

/**
 * Plain heading for the early-return states (logged out / no member / no resource).
 */
function aktif_spor_core_booking_plain_heading( $title ) {
	printf( '<h2 class="as-form-baslik as-form-baslik-sade">%s</h2>', esc_html( $title ) );
}

function aktif_spor_core_render_booking_form( $type, $atts, $shortcode ) {
	$atts = shortcode_atts(
		array(
			'title'         => '',
			'resource_id'   => 0,
			'date'          => '',
			'days'          => 7,
			'redirect_to'   => '',
			'show_messages' => 1,
		),
		$atts,
		$shortcode
	);

	$is_hall = 'hall' === $type;
	$title   = $atts['title'] ? $atts['title'] : ( $is_hall
		? __( 'Salon Rezervasyonu', 'aktif-spor-core' )
		: __( 'Kişisel Antrenörlük Seansı Rezervasyonu', 'aktif-spor-core' ) );

	$redirect = $atts['redirect_to'] ? $atts['redirect_to'] : aktif_spor_core_get_current_url();

	ob_start();

	echo '<div class="as-uyelik-form as-rezervasyon-form as-rezervasyon-' . esc_attr( $type ) . '">';

	if ( (bool) $atts['show_messages'] ) {
		aktif_spor_core_render_booking_request_message();
	}

	if ( ! is_user_logged_in() ) {
		aktif_spor_core_booking_plain_heading( $title );
		printf(
			'<p class="as-bilgi">%s</p>',
			esc_html__( 'Rezervasyon yapmak için giriş yapmalısınız.', 'aktif-spor-core' )
		);
		printf(
			'<p><a class="as-dugme as-dugme-birincil" href="%1$s">%2$s</a></p>',
			esc_url( wp_login_url( aktif_spor_core_get_current_url() ) ),
			esc_html__( 'Giriş Yap', 'aktif-spor-core' )
		);
		echo '</div>';

		return (string) ob_get_clean();
	}

	$user_id = get_current_user_id();
	$member  = aktif_spor_core_ensure_member( $user_id );

	if ( ! $member ) {
		aktif_spor_core_booking_plain_heading( $title );
		printf(
			'<p class="as-bilgi">%s</p>',
			esc_html__( 'Rezervasyon için üye kaydınız bulunamadı. Lütfen yöneticiyle iletişime geçin.', 'aktif-spor-core' )
		);
		echo '</div>';

		return (string) ob_get_clean();
	}

	$resources = aktif_spor_core_get_booking_resources( $type );

	if ( empty( $resources ) ) {
		aktif_spor_core_booking_plain_heading( $title );
		printf(
			'<p class="as-bilgi">%s</p>',
			esc_html( $is_hall
				? __( 'Rezervasyona açık salon bulunamadı.', 'aktif-spor-core' )
				: __( 'Rezervasyona açık antrenör bulunamadı.', 'aktif-spor-core' ) )
		);
		echo '</div>';

		return (string) ob_get_clean();
	}

	$resource_param = $is_hall ? 'as_salon' : 'as_antrenor';
	$requested_id   = absint( aktif_spor_core_booking_get_param( $resource_param ) );
	$resource_id    = 0;

	foreach ( $resources as $resource ) {
		if ( $requested_id && (int) $resource->ID === $requested_id ) {
			$resource_id = (int) $resource->ID;
			break;
		}
	}

	if ( ! $resource_id && $atts['resource_id'] ) {
		foreach ( $resources as $resource ) {
			if ( (int) $resource->ID === absint( $atts['resource_id'] ) ) {
				$resource_id = (int) $resource->ID;
				break;
			}
		}
	}

	if ( ! $resource_id ) {
		$resource_id = (int) $resources[0]->ID;
	}

	$today    = current_time( 'Y-m-d' );
	$max_date = ( new DateTimeImmutable( $today ) )->modify( '+' . aktif_spor_core_booking_max_advance_days() . ' days' )->format( 'Y-m-d' );

	$date = aktif_spor_core_booking_get_param( 'as_hafta' );

	if ( ! aktif_spor_core_booking_date_is_allowed( $date ) ) {
		$date = $atts['date'];

		if ( ! aktif_spor_core_booking_date_is_allowed( $date ) ) {
			$date = $today;
		}
	}

	$max_hours     = aktif_spor_core_booking_max_hours();
	$duration_h    = $is_hall ? max( 1, min( $max_hours, absint( aktif_spor_core_booking_get_param( 'as_sure' ) ) ) ) : 1;
	$duration      = $is_hall ? $duration_h * 60 : aktif_spor_core_booking_pt_duration();
	$referee_limit = aktif_spor_core_booking_referee_capacity();
	$referees      = $is_hall ? min( $referee_limit, absint( aktif_spor_core_booking_get_param( 'as_hakem' ) ) ) : 0;
	$days          = max( 1, min( 14, absint( $atts['days'] ) ) );

	$availability = aktif_spor_core_get_booking_availability( $type, $resource_id, $date, $days, $duration, $referees );
	$resource     = $availability['resource'];
	$balance      = aktif_spor_core_get_member_credit_balance( $user_id );
	$credit_cost  = aktif_spor_core_booking_credit_cost( $type, $duration, $referees );

	$base_url = remove_query_arg(
		array( 'as_mesaj', 'as_antrenor', 'as_salon', 'as_hafta', 'as_sure', 'as_hakem' ),
		aktif_spor_core_get_current_url()
	);

	$first_date = DateTimeImmutable::createFromFormat( '!Y-m-d', $date );
	$last_date  = $first_date->modify( '+' . ( $days - 1 ) . ' days' )->format( 'Y-m-d' );

	$time_rows  = array();
	$day_maps   = array();
	$has_slot   = false;

	foreach ( $availability['days'] as $day_index => $day ) {
		$day_maps[ $day_index ] = array();

		foreach ( $day['slots'] as $slot ) {
			$day_maps[ $day_index ][ $slot['time'] ] = $slot;
			$time_rows[ $slot['time'] ]              = true;

			if ( $slot['available'] ) {
				$has_slot = true;
			}
		}
	}

	$time_rows = array_keys( $time_rows );
	sort( $time_rows );

	// Koyu lacivert atletik kart başlığı + cam görünümlü özet çipleri.
	echo '<div class="as-rezervasyon-banner">';
	echo '<div class="as-rezervasyon-banner-baslik">';
	printf(
		'<span class="as-rezervasyon-eyebrow">%s</span>',
		esc_html( $is_hall ? __( 'Salon Kiralama', 'aktif-spor-core' ) : __( 'Bireysel Antrenman', 'aktif-spor-core' ) )
	);
	printf( '<h2 class="as-form-baslik">%s</h2>', esc_html( $title ) );
	echo '</div>';

	echo '<div class="as-rezervasyon-chipset">';
	printf(
		'<span class="as-rezervasyon-cip"><span class="as-chip-ikon" aria-hidden="true">%1$s</span><strong>%2$s:</strong> %3$s</span>',
		$is_hall ? '🏟' : '👤',
		esc_html( $is_hall ? __( 'Salon', 'aktif-spor-core' ) : __( 'Antrenör', 'aktif-spor-core' ) ),
		esc_html( $resource ? $resource->post_title : '' )
	);
	printf(
		'<span class="as-rezervasyon-cip"><span class="as-chip-ikon" aria-hidden="true">⏱</span><strong>%1$s:</strong> %2$s</span>',
		esc_html__( 'Süre', 'aktif-spor-core' ),
		esc_html( $is_hall
			? sprintf(
				/* translators: %d: Saat. */
				__( '%d saat', 'aktif-spor-core' ),
				$duration_h
			)
			: sprintf(
				/* translators: %d: Dakika. */
				__( '%d dakika', 'aktif-spor-core' ),
				$duration
			) )
	);
	if ( $is_hall ) {
		printf(
			'<span class="as-rezervasyon-cip"><span class="as-chip-ikon" aria-hidden="true">⚖</span><strong>%1$s:</strong> %2$s</span>',
			esc_html__( 'Hakem hizmeti', 'aktif-spor-core' ),
			esc_html( $referees > 0
				? sprintf(
					/* translators: %d: Hakem sayısı. */
					__( '%d hakem', 'aktif-spor-core' ),
					$referees
				)
				: __( 'İstenmiyor', 'aktif-spor-core' ) )
		);
	}
	echo '</div></div>';

	// Hafta ve kaynak seçimi (GET; sayfa yeniden yüklenir ve takvim güncellenir).
	?>
	<form method="get" action="<?php echo esc_url( $base_url ); ?>" class="as-form as-takvim-filtre">
		<div class="as-filtre-izgara">
		<p class="as-form-satir">
			<label for="as-<?php echo esc_attr( $type ); ?>-kaynak"><?php echo esc_html( $is_hall ? __( 'Salon Seçimi', 'aktif-spor-core' ) : __( 'Antrenör Seçimi', 'aktif-spor-core' ) ); ?></label>
			<select id="as-<?php echo esc_attr( $type ); ?>-kaynak" name="<?php echo esc_attr( $resource_param ); ?>">
				<?php foreach ( $resources as $resource_option ) : ?>
					<option value="<?php echo esc_attr( (string) $resource_option->ID ); ?>" <?php selected( $resource_id, (int) $resource_option->ID ); ?>>
						<?php echo esc_html( $resource_option->post_title ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="as-form-satir">
			<label for="as-<?php echo esc_attr( $type ); ?>-hafta"><?php esc_html_e( 'Hafta Başlangıcı', 'aktif-spor-core' ); ?></label>
			<input type="date" id="as-<?php echo esc_attr( $type ); ?>-hafta" name="as_hafta" value="<?php echo esc_attr( $date ); ?>" min="<?php echo esc_attr( $today ); ?>" max="<?php echo esc_attr( $max_date ); ?>" />
		</p>

		<?php if ( $is_hall ) : ?>
			<p class="as-form-satir">
				<label for="as-hall-sure"><?php esc_html_e( 'Kiralama Süresi', 'aktif-spor-core' ); ?></label>
				<select id="as-hall-sure" name="as_sure">
					<?php for ( $hour = 1; $hour <= $max_hours; $hour++ ) : ?>
						<option value="<?php echo esc_attr( (string) $hour ); ?>" <?php selected( $duration_h, $hour ); ?>>
							<?php
							printf(
								/* translators: %d: Saat. */
								esc_html__( '%d saat', 'aktif-spor-core' ),
								(int) $hour
							);
							?>
						</option>
					<?php endfor; ?>
				</select>
			</p>

			<?php if ( $referee_limit > 0 ) : ?>
				<p class="as-form-satir">
					<label for="as-hall-hakem"><?php esc_html_e( 'Hakem Hizmeti', 'aktif-spor-core' ); ?></label>
					<select id="as-hall-hakem" name="as_hakem">
						<option value="0" <?php selected( $referees, 0 ); ?>><?php esc_html_e( 'Hakem hizmeti istemiyorum', 'aktif-spor-core' ); ?></option>
						<?php for ( $referee = 1; $referee <= $referee_limit; $referee++ ) : ?>
							<option value="<?php echo esc_attr( (string) $referee ); ?>" <?php selected( $referees, $referee ); ?>>
								<?php
								printf(
									/* translators: %d: Hakem sayısı. */
									esc_html__( '%d hakem', 'aktif-spor-core' ),
									(int) $referee
								);
								?>
							</option>
						<?php endfor; ?>
					</select>
				</p>
			<?php endif; ?>
		<?php endif; ?>
		</div>

		<p class="as-form-satir">
			<button type="submit" class="as-dugme as-dugme-ikincil"><span class="as-dugme-ikon" aria-hidden="true">🗓</span> <?php esc_html_e( 'Takvimi Görüntüle', 'aktif-spor-core' ); ?></button>
		</p>
	</form>
	<?php

	// Hafta gezinme bağlantıları ve yeni gün / saat seçici.
	$prev_date = $first_date->modify( '-7 days' )->format( 'Y-m-d' );
	$next_date = $first_date->modify( '+7 days' )->format( 'Y-m-d' );

	$day_cards = array();

	foreach ( $availability['days'] as $day ) {
		$open = 0;

		foreach ( $day['slots'] as $slot ) {
			if ( $slot['available'] ) {
				$open++;
			}
		}

		$day_cards[] = array(
			'day'  => $day,
			'open' => $open,
		);
	}

	// Rezervasyon gönderim formu (takvim ve seçim aynı formda).
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="as-form as-rezervasyon-gonder">
		<input type="hidden" name="action" value="aktif_spor_booking" />
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( $redirect ); ?>" />
		<input type="hidden" name="as_tur" value="<?php echo esc_attr( $type ); ?>" />
		<input type="hidden" name="as_kaynak" value="<?php echo esc_attr( (string) $resource_id ); ?>" />
		<input type="hidden" name="as_sure" value="<?php echo esc_attr( (string) ( $is_hall ? $duration_h : 0 ) ); ?>" />
		<input type="hidden" name="as_hakem" value="<?php echo esc_attr( (string) $referees ); ?>" />
		<?php wp_nonce_field( 'aktif_spor_booking', 'as_nonce' ); ?>

		<div class="as-takvim-giris">
			<div class="as-takvim-kimlik">
				<span class="as-takvim-kimlik-etiket"><?php echo esc_html( $is_hall ? __( 'Salon', 'aktif-spor-core' ) : __( 'Antrenör', 'aktif-spor-core' ) ); ?></span>
				<strong><?php echo esc_html( $resource ? $resource->post_title : '' ); ?></strong>
			</div>

			<nav class="as-takvim-gezinme" aria-label="<?php echo esc_attr__( 'Takvim haftaları', 'aktif-spor-core' ); ?>">
				<?php if ( $prev_date >= $today ) : ?>
					<a class="as-hafta-dugme" href="<?php echo esc_url( aktif_spor_core_booking_calendar_url( $base_url, $type, $resource_id, $prev_date, $duration_h, $referees ) ); ?>">&lsaquo; <?php esc_html_e( 'Önceki Hafta', 'aktif-spor-core' ); ?></a>
				<?php else : ?>
					<span class="as-hafta-bos"></span>
				<?php endif; ?>

				<span class="as-takvim-aralik"><?php echo esc_html( sprintf( /* translators: 1: start date, 2: end date. */ __( '%1$s – %2$s', 'aktif-spor-core' ), aktif_spor_core_format_booking_date_turkish( $date ), aktif_spor_core_format_booking_date_turkish( $last_date ) ) ); ?></span>

				<?php if ( $next_date <= $max_date ) : ?>
					<a class="as-hafta-dugme" href="<?php echo esc_url( aktif_spor_core_booking_calendar_url( $base_url, $type, $resource_id, $next_date, $duration_h, $referees ) ); ?>"><?php esc_html_e( 'Sonraki Hafta', 'aktif-spor-core' ); ?> &rsaquo;</a>
				<?php else : ?>
					<span class="as-hafta-bos"></span>
				<?php endif; ?>
			</nav>
		</div>

		<fieldset class="as-takvim-alan as-yeni-takvim" data-as-takvim>
			<legend><?php esc_html_e( 'Uygun Saatler', 'aktif-spor-core' ); ?></legend>

			<div class="as-gunler" role="tablist" aria-label="<?php echo esc_attr__( 'Günler', 'aktif-spor-core' ); ?>">
				<?php foreach ( $day_cards as $entry ) : ?>
					<?php $day = $entry['day']; ?>
					<button type="button" class="as-gun-kart" role="tab" aria-selected="false"
						data-date="<?php echo esc_attr( $day['date'] ); ?>"
						data-date-label="<?php echo esc_attr( $day['label'] ); ?>"
						data-open="<?php echo esc_attr( (string) $entry['open'] ); ?>"
						data-has-slots="<?php echo empty( $day['slots'] ) ? '0' : '1'; ?>">
						<span class="as-gun-ad"><?php echo esc_html( aktif_spor_core_booking_weekday_short( $day['weekday'] ) ); ?></span>
						<span class="as-gun-sayi"><?php echo esc_html( substr( $day['date'], 8, 2 ) ); ?></span>
						<span class="as-gun-ay"><?php echo esc_html( aktif_spor_core_booking_month_short( $day['date'] ) ); ?></span>
						<span class="as-gun-rozet <?php echo $entry['open'] > 0 ? 'acik' : 'kapali'; ?>">
							<?php echo $entry['open'] > 0 ? esc_html( sprintf( /* translators: %d: count. */ __( '%d Müsait', 'aktif-spor-core' ), $entry['open'] ) ) : esc_html__( 'Kapalı', 'aktif-spor-core' ); ?>
						</span>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="as-slot-paneller">
				<?php foreach ( $availability['days'] as $day ) : ?>
					<div class="as-slot-panel" role="tabpanel" data-date="<?php echo esc_attr( $day['date'] ); ?>" hidden>
						<?php if ( empty( $day['slots'] ) ) : ?>
							<div class="as-bos-durum">
								<span class="as-bos-simge" aria-hidden="true">◷</span>
								<p><?php esc_html_e( 'Bu tarihte uygun seans bulunmamaktadır', 'aktif-spor-core' ); ?></p>
							</div>
						<?php else : ?>
							<div class="as-slot-izgara">
								<?php foreach ( $day['slots'] as $slot ) : ?>
									<?php if ( $slot['available'] ) : ?>
										<?php
										$slot_value = substr( $slot['start'], 0, 16 );
										$slot_id    = 'as-slot-' . $type . '-' . $day['date'] . '-' . str_replace( ':', '-', $slot['time'] );
										$slot_label = sprintf( '%s – %s', $slot['time'], substr( $slot['end'], 11, 5 ) );
										?>
										<label class="as-slot-pill as-slot--müsait" for="<?php echo esc_attr( $slot_id ); ?>">
											<input type="radio" id="<?php echo esc_attr( $slot_id ); ?>" name="as_slot" value="<?php echo esc_attr( $slot_value ); ?>" required />
											<span class="as-slot-zaman"><?php echo esc_html( $slot_label ); ?></span>
											<span class="as-slot-nokta" aria-hidden="true"></span>
											<span class="as-slot-isaret" aria-hidden="true">✓</span>
										</label>
									<?php else : ?>
										<?php
										$reason_labels = array(
											'past'    => __( 'Geçti', 'aktif-spor-core' ),
											'booked'  => __( 'Dolu', 'aktif-spor-core' ),
											'referee' => __( 'Hakem dolu', 'aktif-spor-core' ),
										);
										$reason = isset( $reason_labels[ $slot['reason'] ] ) ? $reason_labels[ $slot['reason'] ] : __( 'Kapalı', 'aktif-spor-core' );
										$state  = $slot['reason'] ? sanitize_html_class( $slot['reason'] ) : 'kapali';
										?>
										<span class="as-slot-pill as-slot--dolu as-slot--<?php echo esc_attr( $state ); ?>" aria-disabled="true">
											<span class="as-slot-zaman"><?php echo esc_html( sprintf( '%s – %s', $slot['time'], substr( $slot['end'], 11, 5 ) ) ); ?></span>
											<span class="as-slot-etiket"><?php echo esc_html( $reason ); ?></span>
										</span>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<div class="as-secilen-ozet" data-as-secilen data-label="<?php echo esc_attr__( 'Seçilen Zaman', 'aktif-spor-core' ); ?>" aria-live="polite" hidden></div>

		<p class="as-form-satir">

			<label for="as-rezervasyon-not-<?php echo esc_attr( $type ); ?>"><?php esc_html_e( 'Not (isteğe bağlı)', 'aktif-spor-core' ); ?></label>
			<textarea id="as-rezervasyon-not-<?php echo esc_attr( $type ); ?>" name="as_not" rows="3" maxlength="500"></textarea>
		</p>

		<?php if ( $credit_cost > 0 ) : ?>
			<div class="as-rezervasyon-kredi">
				<p>
					<?php
					printf(
						/* translators: 1: Kredi maliyeti, 2: Mevcut bakiye. */
						esc_html__( 'Bu rezervasyonun kredi maliyeti: %1$d kredi. Mevcut bakiyeniz: %2$d kredi.', 'aktif-spor-core' ),
						(int) $credit_cost,
						(int) $balance
					);
					?>
				</p>

				<?php if ( $balance >= $credit_cost ) : ?>
					<p class="as-form-onay">
						<input type="checkbox" id="as-kredi-<?php echo esc_attr( $type ); ?>" name="as_kredi" value="1" checked />
						<label for="as-kredi-<?php echo esc_attr( $type ); ?>"><?php esc_html_e( 'Rezervasyon bedelini kredi ile öde', 'aktif-spor-core' ); ?></label>
					</p>
				<?php else : ?>
					<p class="as-bilgi">
						<?php esc_html_e( 'Kredi bakiyeniz yetersiz. Rezervasyonunuz resepsiyonda ödeme ile oluşturulacak.', 'aktif-spor-core' ); ?>
					</p>
				<?php endif; ?>
			</div>
		<?php else : ?>
			<p class="as-bilgi"><?php esc_html_e( 'Bu rezervasyon kredi gerektirmiyor.', 'aktif-spor-core' ); ?></p>
		<?php endif; ?>

		<p class="as-form-satir">
			<button type="submit" class="as-dugme as-dugme-birincil" <?php disabled( ! $has_slot ); ?>><?php esc_html_e( 'Rezervasyonu Tamamla', 'aktif-spor-core' ); ?></button>
			<?php if ( ! $has_slot ) : ?>
				<span class="as-bilgi"><?php esc_html_e( 'Bu hafta için uygun saat bulunmuyor; lütfen başka bir hafta seçin.', 'aktif-spor-core' ); ?></span>
			<?php endif; ?>
		</p>
	</form>
	<?php

	echo '</div>';

	return (string) ob_get_clean();
}

/**
 * PT (kişisel antrenörlük) rezervasyon formu.
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string Form HTML'i.
 */
function aktif_spor_core_pt_booking_shortcode( $atts = array() ) {
	return aktif_spor_core_render_booking_form( 'pt', $atts, 'aktif_spor_pt_booking' );
}
add_shortcode( 'aktif_spor_pt_booking', 'aktif_spor_core_pt_booking_shortcode' );

/**
 * Salon rezervasyon formu (hakem hizmeti seçeneğiyle).
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string Form HTML'i.
 */
function aktif_spor_core_hall_booking_shortcode( $atts = array() ) {
	return aktif_spor_core_render_booking_form( 'hall', $atts, 'aktif_spor_hall_booking' );
}
add_shortcode( 'aktif_spor_hall_booking', 'aktif_spor_core_hall_booking_shortcode' );

/**
 * PT ve salon rezervasyon formlarını birlikte oluşturur.
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string HTML.
 */
function aktif_spor_core_booking_area_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'pt_title'   => '',
			'hall_title' => '',
		),
		$atts,
		'aktif_spor_booking_area'
	);

	ob_start();

	echo '<div class="as-rezervasyon-alani">';
	aktif_spor_core_render_booking_request_message();

	echo aktif_spor_core_render_booking_form(
		'pt',
		array(
			'title'         => $atts['pt_title'],
			'show_messages' => 0,
		),
		'aktif_spor_pt_booking'
	);

	echo aktif_spor_core_render_booking_form(
		'hall',
		array(
			'title'         => $atts['hall_title'],
			'show_messages' => 0,
		),
		'aktif_spor_hall_booking'
	);

	echo '</div>';

	return (string) ob_get_clean();
}
add_shortcode( 'aktif_spor_booking_area', 'aktif_spor_core_booking_area_shortcode' );

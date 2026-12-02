<?php
/**
 * Satın alma (paket) yönetimi: satın alma kayıtları ve kredi entegrasyonu.
 *
 * Paket satın alınırken akış:
 *   1. `wp_aktif_spor_purchases` tablosuna satın alma kaydı "pending" olarak yazılır,
 *   2. Paketin seans sayısı kadar kredi `aktif_spor_core_adjust_member_credits()`
 *      ile hesaba eklenir,
 *   3. Kredi ekleme başarılıysa kayıt "completed" yapılır ve eklenen kredi yazılır;
 *      başarısızsa kayıt "failed" yapılır ve üyeye başarısız mesajı döner.
 *
 * Böylece "tamamlandı" görünen ama kredi eklenmemiş bir satın alma kaydı
 * oluşmaz. Kredi ekleme, `aktif_spor_core_adjust_member_credits()` kendi transaction'ını
 * yönetir ve `aktif_spor_core_member_credits_changed` hook'unu tetikler; bildirim
 * ve e-posta iletileri bu hook'tan otomatik olarak yapılır (Task 6). Bu yüzden
 * satın alma akışında ayrı bir bildirim mantığı yoktur.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Satın alma tablosunun tam adını döndürür.
 *
 * @return string Tablo adı (ön ek dahil).
 */
function aktif_spor_core_purchases_table() {
	global $wpdb;

	return $wpdb->prefix . 'aktif_spor_purchases';
}

/**
 * Satın alma tablosunu eklentinin etkinleştirildiğinde oluşturur (dbDelta ile).
 */
function aktif_spor_core_install_purchases_table() {
	global $wpdb;

	$table_name = aktif_spor_core_purchases_table();

	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE $table_name (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		member_id bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) unsigned NOT NULL DEFAULT 0,
		package_id bigint(20) unsigned NOT NULL DEFAULT 0,
		package_name varchar(120) NOT NULL DEFAULT '',
		price decimal(10,2) NOT NULL DEFAULT 0,
		sessions int(11) NOT NULL DEFAULT 0,
		credits_added int(11) NOT NULL DEFAULT 0,
		status varchar(20) NOT NULL DEFAULT 'completed',
		created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY  (id),
		KEY member_id (member_id),
		KEY user_id (user_id),
		KEY package_id (package_id)
	) {$charset_collate};";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}

/**
 * Yeni bir satın alma kaydı oluşturur.
 *
 * @param array<string,mixed> $args Satın alma alanları.
 * @return int|WP_Error Satın alma kaydı kimliği ya da hata.
 */
function aktif_spor_core_create_purchase( $args ) {
	global $wpdb;

	$args = wp_parse_args(
		$args,
		array(
			'user_id'       => 0,
			'member_id'     => 0,
			'package_id'    => 0,
			'package_name'  => '',
			'price'         => 0,
			'sessions'      => 0,
			'credits_added' => 0,
			'status'        => 'completed',
		)
	);

	$table = aktif_spor_core_purchases_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return new WP_Error( 'aktif_spor_satin_al_tablosu_yok', __( 'Satın alma tablosu bulunamadı. Eklenti etkinleştirilmeli.', 'aktif-spor-core' ) );
	}

	$now = current_time( 'mysql' );

	$inserted = $wpdb->insert(
		$table,
		array(
			'user_id'       => absint( $args['user_id'] ),
			'member_id'     => absint( $args['member_id'] ),
			'package_id'    => absint( $args['package_id'] ),
			'package_name'  => sanitize_text_field( (string) $args['package_name'] ),
			'price'         => round( (float) $args['price'], 2 ),
			'sessions'      => absint( $args['sessions'] ),
			'credits_added' => absint( $args['credits_added'] ),
			'status'        => sanitize_key( (string) $args['status'] ),
			'created_at'    => $now,
		),
		array( '%d', '%d', '%d', '%s', '%f', '%d', '%d', '%s', '%s' )
	);

	if ( false === $inserted ) {
		return new WP_Error( 'aktif_spor_satin_al_eklenemedi', __( 'Satın alma kaydı eklenemedi.', 'aktif-spor-core' ) );
	}

	return (int) $wpdb->insert_id;
}

/**
 * Satın alma durumunu günceller (isteğe bağlı olarak eklenen krediyi de yazar).
 *
 * @param int      $purchase_id   Satın alma kaydı kimliği.
 * @param string   $status        Yeni durum ('pending'|'completed'|'failed').
 * @param int|null $credits_added Gerçek eklenen kredi (null = değiştirme).
 * @return bool Başarılıysa true.
 */
function aktif_spor_core_update_purchase_status( $purchase_id, $status, $credits_added = null ) {
	global $wpdb;

	$table  = aktif_spor_core_purchases_table();
	$status = sanitize_key( (string) $status );

	$data   = array( 'status' => $status );
	$format = array( '%s' );

	if ( null !== $credits_added ) {
		$data['credits_added'] = absint( $credits_added );
		$format[]              = '%d';
	}

	$updated = $wpdb->update( $table, $data, array( 'id' => absint( $purchase_id ) ), $format, array( '%d' ) );

	if ( false === $updated ) {
		error_log( 'aktif-spor-core: satın alma (ID: ' . absint( $purchase_id ) . ') durumu güncellenemedi (' . $wpdb->last_error . ').' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- kritik kayıt hatası izlenebilir olmalı.
		return false;
	}

	if ( 0 === $updated ) {
		error_log( 'aktif-spor-core: satın alma (ID: ' . absint( $purchase_id ) . ') bulunamadı veya zaten bu durumda (güncelleme 0 satır).' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- izlenebilirlik.
	}

	return true;
}

/**
 * Üyenin satın alma kayıtlarını döndürür.
 *
 * @param int                $user_id WordPress kullanıcı kimliği.
 * @param array<string,mixed> $args   Sorgu seçenekleri (durum, sınır).
 * @return array<int,object> Satın alma listesi.
 */
function aktif_spor_core_get_member_purchases( $user_id, $args = array() ) {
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

	$table = aktif_spor_core_purchases_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return array();
	}

	$where  = 'user_id = %d';
	$params = array( $user_id );

	$status = (string) $args['status'];

	if ( 'all' !== $status ) {
		$where   .= ' AND status = %s';
		$params[] = $status;
	}

	$order_column = 'created_at';
	$order        = ' DESC';
	$limit        = max( 1, min( 100, (int) $args['limit'] ) );

	$sql = "SELECT * FROM {$table} WHERE {$where} ORDER BY {$order_column} {$order} LIMIT %d"; // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- üye satın alma listesi.

	$params[] = $limit;

	$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- sorgu yukarıda hazırlandı.

	return is_array( $rows ) ? $rows : array();
}

/**
 * Satın alma formunu (admin-post) işler.
 *
 * Güvenlik: nonce doğrulaması, oturum açıksa üye kaydı zorunluluğu ve paketin
 * `package` post türü olması kontrol edilir. Başarılı satın alma sonrasında kredi
 * ekleme `aktif_spor_core_adjust_member_credits()` ile yapılır; kredi eklendiğinde
 * tetiklenen bildirim/e-posta (Task 6) otomatik çalışır.
 */
function aktif_spor_core_handle_purchase() {
	$redirect = aktif_spor_core_get_redirect_target( aktif_spor_core_get_current_url() );

	if ( ! is_user_logged_in() ) {
		aktif_spor_core_redirect_with_message( $redirect, 'giris_yapin' );
	}

	$nonce = isset( $_POST['as_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['as_nonce'] ) ) : '';

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'aktif_spor_purchase' ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'guvenlik_hatasi' );
	}

	$package_id = isset( $_POST['as_package'] ) ? absint( wp_unslash( $_POST['as_package'] ) ) : 0;

	$package = $package_id ? get_post( $package_id ) : null;

	if ( ! $package || 'package' !== $package->post_type || 'publish' !== $package->post_status ) {
		aktif_spor_core_redirect_with_message( $redirect, 'paket_yok' );
	}

	$user_id = get_current_user_id();
	$member  = aktif_spor_core_get_member( $user_id );

	if ( ! $member ) {
		aktif_spor_core_redirect_with_message( $redirect, 'uye_bulunamadi' );
	}

	$package_name = (string) $package->post_title;
	$price        = (float) aktif_spor_core_get_package_price( (int) $package->ID );
	$sessions     = (int) aktif_spor_core_get_package_sessions( (int) $package->ID );

	$purchase_id = aktif_spor_core_create_purchase(
		array(
			'user_id'       => $user_id,
			'member_id'     => (int) $member->id,
			'package_id'    => (int) $package->ID,
			'package_name'  => $package_name,
			'price'         => $price,
			'sessions'      => $sessions,
			'credits_added' => 0,
			'status'        => 'pending',
		)
	);

	if ( is_wp_error( $purchase_id ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'satinalma_hatasi' );
	}

	$reason = sprintf(
		/* translators: %s: Paket adı. */
		__( 'Paket Satın Alma: %s', 'aktif-spor-core' ),
		$package_name
	);

	$result = aktif_spor_core_adjust_member_credits( $user_id, $sessions, $reason );

	if ( is_wp_error( $result ) ) {
		// Kredi eklenemedi: kayıt 'failed' olarak işaretlenir, üyeye başarısız
		// mesajı döner ve "tamamlandı" gibi görünen bir satın alma kaydı kalmaz.
		if ( ! aktif_spor_core_update_purchase_status( $purchase_id, 'failed', 0 ) ) {
			error_log( 'aktif-spor-core: başarısız satın alma (ID: ' . $purchase_id . ') failed olarak işaretlenemedi.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- kritik kayıt hatası izlenebilir olmalı.
		}
		aktif_spor_core_redirect_with_message( $redirect, 'satinalma_hatasi' );
	}

	// Kredi eklendi: kayıt 'completed' yapılır ve eklenen gerçek kredi yazılır.
	if ( ! aktif_spor_core_update_purchase_status( $purchase_id, 'completed', $sessions ) ) {
		// Kredi hesaba eklendi ama kayıt tamamlanamadı: sessiz başarı göstermek yerine
		// ayrı bir hata mesajı döner ve iz bırakılır (kayıtta 'pending' kalır).
		error_log( 'aktif-spor-core: satın alma (ID: ' . $purchase_id . ') completed olarak işaretlenemedi; krediler hesaba eklendi ancak satın alma kaydı güncellenemedi.' ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- kritik kayıt hatası izlenebilir olmalı.
		aktif_spor_core_redirect_with_message( $redirect, 'satinalma_kayit_hatasi' );
	}

	aktif_spor_core_redirect_with_message( $redirect, 'satinalma_basarili' );
}
add_action( 'admin_post_aktif_spor_purchase', 'aktif_spor_core_handle_purchase' );
add_action( 'admin_post_nopriv_aktif_spor_purchase', 'aktif_spor_core_handle_purchase' );

/**
 * Paket satın alma kısayolu: `[aktif_spor_package_buy package_id="{id}"]`.
 *
 * Fiyat/seans bilgisi gösterilir ve "Satın Al" butonu (nonce'li POST) çıkar.
 * Sadece giriş yapan üyeler satın alma yapabilir; misafirler giriş uyarısı görür.
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string HTML.
 */
function aktif_spor_core_package_buy_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'package_id' => 0,
			'title'      => '',
		),
		$atts,
		'aktif_spor_package_buy'
	);

	ob_start();

	if ( ! is_user_logged_in() ) {
		echo '<p class="as-bilgi">' . esc_html__( 'Bu paketi satın almak için giriş yapmanız gerekmektedir.', 'aktif-spor-core' ) . '</p>';

		return (string) ob_get_clean();
	}

	$user_id = get_current_user_id();
	$member  = aktif_spor_core_get_member( $user_id );

	if ( ! $member ) {
		echo '<p class="as-bilgi">' . esc_html__( 'Satın alma işlemi için üye kaydınız bulunamadı. Lütfen yöneticiyle iletişime geçin.', 'aktif-spor-core' ) . '</p>';

		return (string) ob_get_clean();
	}

	$package_id = absint( $atts['package_id'] );
	$package    = $package_id ? get_post( $package_id ) : null;

	if ( ! $package || 'package' !== $package->post_type || 'publish' !== $package->post_status ) {
		echo '<p class="as-bilgi">' . esc_html__( 'Paket bulunamadı.', 'aktif-spor-core' ) . '</p>';

		return (string) ob_get_clean();
	}

	$title    = $atts['title'] ? $atts['title'] : (string) $package->post_title;
	$price    = (float) aktif_spor_core_get_package_price( (int) $package->ID );
	$sessions = (int) aktif_spor_core_get_package_sessions( (int) $package->ID );
	$balance  = (int) aktif_spor_core_get_member_credit_balance( $user_id );

	echo '<div class="as-uyelik-form as-paket">';

	if ( '' !== $atts['title'] ) {
		printf( '<h2 class="as-form-baslik">%s</h2>', esc_html( $title ) );
	}

	printf(
		'<p class="as-paket-fiyat">%s</p>',
		sprintf(
			/* translators: %1$d: Seans sayısı, 2: Fiyat. */
			__( 'Bu paket %1$d seans içerir. Fiyat: %2$s TL.', 'aktif-spor-core' ),
			$sessions,
			number_format( $price, 2, '.', '' )
		)
	);

	printf(
		'<p class="as-bilgi">%s</p>',
		sprintf(
			/* translators: %d: Mevcut kredi bakiyesi. */
			esc_html__( 'Mevcut kredi bakiyeniz: %d kredi.', 'aktif-spor-core' ),
			$balance
		)
	);

	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="as-form">
		<input type="hidden" name="action" value="aktif_spor_purchase" />
		<input type="hidden" name="as_package" value="<?php echo esc_attr( (string) $package_id ); ?>" />
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( aktif_spor_core_get_current_url() ); ?>" />
		<?php wp_nonce_field( 'aktif_spor_purchase', 'as_nonce' ); ?>

		<p class="as-form-satir">
			<button type="submit" class="as-dugme as-dugme-birincil"><?php echo esc_html__( 'Satın Al', 'aktif-spor-core' ); ?></button>
		</p>
	</form>
	<?php

	echo '</div>';

	return (string) ob_get_clean();
}
add_shortcode( 'aktif_spor_package_buy', 'aktif_spor_core_package_buy_shortcode' );

/**
 * Üyenin satın alma kayıtlarını listeler.
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string HTML.
 */
function aktif_spor_core_purchases_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'title' => '',
		),
		$atts,
		'aktif_spor_purchases'
	);

	if ( ! is_user_logged_in() ) {
		return '<p class="as-bilgi">' . esc_html__( 'Satın alınan paketlerinizi görmek için giriş yapın.', 'aktif-spor-core' ) . '</p>';
	}

	$user_id    = get_current_user_id();
	$purchases  = aktif_spor_core_get_member_purchases( $user_id );
	$title      = $atts['title'] ? $atts['title'] : __( 'Satın Alımlarım', 'aktif-spor-core' );

	ob_start();

	echo '<div class="as-uyelik-form as-satin-alinirlar">';

	printf( '<h2 class="as-form-baslik">%s</h2>', esc_html( $title ) );

	if ( empty( $purchases ) ) {
		printf( '<p class="as-bilgi">%s</p>', esc_html__( 'Henüz satın alımınız bulunmuyor.', 'aktif-spor-core' ) );
		echo '</div>';

		return (string) ob_get_clean();
	}

	echo '<table class="as-tablo">';
	printf( '<caption class="as-tablo-baslik">%s</caption>', esc_html__( 'Satın Alım Listesi', 'aktif-spor-core' ) );
	echo '<thead><tr>';
	printf( '<th scope="col">%s</th>', esc_html__( 'Paket', 'aktif-spor-core' ) );
	printf( '<th scope="col">%s</th>', esc_html__( 'Tarih', 'aktif-spor-core' ) );
	printf( '<th scope="col">%s</th>', esc_html__( 'Seans', 'aktif-spor-core' ) );
	printf( '<th scope="col">%s</th>', esc_html__( 'Kredi', 'aktif-spor-core' ) );
	printf( '<th scope="col">%s</th>', esc_html__( 'Fiyat', 'aktif-spor-core' ) );
	printf( '<th scope="col">%s</th>', esc_html__( 'Durum', 'aktif-spor-core' ) );
	echo '</tr></thead><tbody>';

	foreach ( $purchases as $purchase ) {
		$status_labels = array(
			'completed' => __( 'Tamamlandı', 'aktif-spor-core' ),
			'pending'   => __( 'Beklemede', 'aktif-spor-core' ),
			'failed'    => __( 'Başarısız', 'aktif-spor-core' ),
		);
		$status_label  = isset( $status_labels[ $purchase->status ] ) ? $status_labels[ $purchase->status ] : $purchase->status;

		printf( '<tr>' );
		printf( '<td>%s</td>', esc_html( (string) $purchase->package_name ) );
		printf( '<td>%s</td>', esc_html( aktif_spor_core_format_datetime_turkish( $purchase->created_at ) ) );
		printf( '<td>%s</td>', esc_html( (string) (int) $purchase->sessions ) );
		printf( '<td>%s</td>', esc_html( (string) (int) $purchase->credits_added ) );
		printf( '<td>%s</td>', esc_html( sprintf( __( '%1$s TL', 'aktif-spor-core' ), number_format( (float) $purchase->price, 2, '.', '' ) ) ) );
		printf( '<td>%s</td>', esc_html( $status_label ) );
		echo '</tr>';
	}

	echo '</tbody></table>';
	echo '</div>';

	return (string) ob_get_clean();
}
add_shortcode( 'aktif_spor_purchases', 'aktif_spor_core_purchases_shortcode' );

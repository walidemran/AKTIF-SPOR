<?php
/**
 * Üyelik formları: kayıt (üyelik), giriş, çıkış ve profil güncelleme.
 *
 * Formlar "admin-post.php" üzerinden işlenir; sonuç Türkçe mesajla aynı
 * sayfaya yönlendirilerek bildirilir.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Üyelik mesajlarını döndürür.
 *
 * @return array<string,string> Mesaj anahtarı => Türkçe mesaj.
 */
function aktif_spor_core_membership_messages() {
	$messages = array(
		'kayit_basarili'      => __( 'Üyeliğiniz oluşturuldu. Hoş geldiniz!', 'aktif-spor-core' ),
		'giris_basarili'      => __( 'Girişiniz başarıyla tamamlandı.', 'aktif-spor-core' ),
		'giris_basarisiz'     => __( 'E-posta adresi veya şifre hatalı.', 'aktif-spor-core' ),
		'cikis_yapildi'       => __( 'Girişiniz kapatıldı.', 'aktif-spor-core' ),
		'profil_guncellendi'  => __( 'Profil bilgileriniz güncellendi.', 'aktif-spor-core' ),
		'email_kullaniliyor'  => __( 'Bu e-posta adresiyle daha önce kayıt olunmuş.', 'aktif-spor-core' ),
		'telefon_kullaniliyor' => __( 'Bu telefon numarasıyla daha önce kayıt olunmuş.', 'aktif-spor-core' ),
		'eposta_gecersiz'     => __( 'Geçerli bir e-posta adresi giriniz.', 'aktif-spor-core' ),
		'sifre_kisa'          => __( 'Şifreniz en az 8 karakter olmalıdır.', 'aktif-spor-core' ),
		'sifreler_ayni_degil' => __( 'Şifre alanları birbiriyle eşleşmiyor.', 'aktif-spor-core' ),
		'kvkk_kabul_edilmedi' => __( 'Devam etmek için Kişisel Verilerin Korunması metnini onaylamanız gerekmektedir.', 'aktif-spor-core' ),
		'alanlar_eksik'       => __( 'Lütfen işaretli alanları doldurun.', 'aktif-spor-core' ),
		'guvenlik_hatasi'     => __( 'İsteğiniz doğrulanamadı. Lütfen formu yeniden gönderin.', 'aktif-spor-core' ),
		'giris_yapin'         => __( 'Bu işlemi gerçekleştirmek için giriş yapmalısınız.', 'aktif-spor-core' ),
		'zaten_giris_yapilmis' => __( 'Bu işlemi gerçekleştirmek için oturumu kapatın.', 'aktif-spor-core' ),
		'uye_bulunamadi'      => __( 'Üye kaydınız bulunamadı. Lütfen yöneticiyle iletişime geçin.', 'aktif-spor-core' ),
		'profil_hatasi'       => __( 'Profil bilgileri kaydedilemedi.', 'aktif-spor-core' ),
		'satinalma_basarili'  => __( 'Paket satın alma başarılı. Krediler hesabınıza eklendi.', 'aktif-spor-core' ),
		'satinalma_hatasi'    => __( 'Paket satın alınamadı. Lütfen tekrar deneyin.', 'aktif-spor-core' ),
		'satinalma_kayit_hatasi' => __( 'Paket satın alma kredileriniz hesabınıza eklendi; ancak kayıt güncellenemedi. Lütfen yöneticiyle iletişime geçin.', 'aktif-spor-core' ),
		'paket_yok'           => __( 'Seçilen paket bulunamadı.', 'aktif-spor-core' ),
	);

	/**
	 * Üyelik mesajlarını filtreler.
	 *
	 * @param array<string,string> $messages Mesaj anahtarı => Türkçe mesaj.
	 */
	return apply_filters( 'aktif_spor_core_membership_messages', $messages );
}

/**
 * İstekte taşınan üyelik mesajını döndürür.
 *
 * @return string Türkçe mesaj ya da boş dize.
 */
function aktif_spor_core_get_request_message() {
	if ( ! isset( $_GET['as_mesaj'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- salt okunur bildirim parametresi.
		return '';
	}

	$key = sanitize_key( wp_unslash( $_GET['as_mesaj'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- salt okunur bildirim parametresi.

	$messages = aktif_spor_core_membership_messages();

	return isset( $messages[ $key ] ) ? $messages[ $key ] : '';
}

/**
 * Başarı sayılan üyelik mesajlarını döndürür.
 *
 * @return string[] Mesaj anahtarları.
 */
function aktif_spor_core_membership_success_messages() {
	return array( 'kayit_basarili', 'giris_basarili', 'cikis_yapildi', 'profil_guncellendi', 'satinalma_basarili' );
}

/**
 * İstekte taşınan üyelik mesajının türünü belirler.
 *
 * @return string 'basari' ya da 'hata'.
 */
function aktif_spor_core_get_request_message_type() {
	if ( ! isset( $_GET['as_mesaj'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- salt okunur bildirim parametresi.
		return 'hata';
	}

	$key      = sanitize_key( wp_unslash( $_GET['as_mesaj'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- salt okunur bildirim parametresi.
	$success  = aktif_spor_core_membership_success_messages();

	return in_array( $key, $success, true ) ? 'basari' : 'hata';
}

/**
 * İstekte taşınan üyelik mesajını yazdırır.
 */
function aktif_spor_core_render_request_message() {
	aktif_spor_core_render_message( aktif_spor_core_get_request_message(), aktif_spor_core_get_request_message_type() );
}

/**
 * Geçerli sayfanın adresini döndürür.
 *
 * REQUEST_URI site kök yolunu içerdiğinde (örn. "/aktif-spor/uyelik/")
 * home_url() tabanına göre göreli hâle getirilir; aksi hâlde iki kez
 * "aktif-spor" öneki oluşur.
 *
 * @return string Sayfa adresi.
 */
function aktif_spor_core_get_current_url() {
	$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- adres wp_validate_redirect ile denetlenir.

	if ( ! is_string( $uri ) || '' === $uri ) {
		$uri = '/';
	}

	$base_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH ); // Örn. "/aktif-spor/".

	if ( is_string( $base_path ) && strlen( $base_path ) > 1 && 0 === strpos( $uri, $base_path ) ) {
		$uri = substr( $uri, strlen( $base_path ) - 1 ); // Baz yolunu göreli hâle getir.
	}

	return home_url( $uri );
}

/**
 * Formun dönüş adresini belirler.
 *
 * @param string $default Varsayılan adres.
 * @return string Güvenli adres.
 */
function aktif_spor_core_get_redirect_target( $default = '' ) {
	$default = $default ? $default : home_url( '/' );
	$target  = $default;

	if ( isset( $_POST['redirect_to'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce doğrulaması işleyicide yapılır.
		$target = wp_unslash( $_POST['redirect_to'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wp_validate_redirect ile denetlenir.
	} elseif ( isset( $_GET['redirect_to'] ) ) { // phpcs:ignore WordWordPress.Security.NonceVerification.Recommended -- salt okunur yönlendirme parametresi.
		$target = wp_unslash( $_GET['redirect_to'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wp_validate_redirect ile denetlenir.
	}

	$target = wp_validate_redirect( $target, $default );

	return $target ? $target : $default;
}

/**
 * Mesaj ekleyerek adrese yönlendirir.
 *
 * @param string $url         Hedef adres.
 * @param string $message_key Mesaj anahtarı.
 */
function aktif_spor_core_redirect_with_message( $url, $message_key ) {
	$url = add_query_arg( 'as_mesaj', rawurlencode( (string) $message_key ), $url );

	wp_safe_redirect( $url );
	exit;
}

/**
 * Üyelerin atanacağı kullanıcı rolünü döndürür.
 *
 * "member" rolü eklenti etkinleştirildiğinde oluşturulur; yoksa "subscriber"
 * rolü kullanılır.
 *
 * @return string Rol anahtarı.
 */
function aktif_spor_core_get_member_role() {
	$role = get_role( 'member' );

	return $role ? 'member' : 'subscriber';
}

/**
 * Yeni WordPress kullanıcısı için üye kaydı oluşturur.
 *
 * @param int $user_id WordPress kullanıcı kimliği.
 */
function aktif_spor_core_create_member_for_user( $user_id ) {
	$user_id = absint( $user_id );

	if ( ! $user_id || aktif_spor_core_get_member( $user_id ) ) {
		return;
	}

	aktif_spor_core_create_member(
		array(
			'user_id'   => $user_id,
			'full_name' => isset( $GLOBALS['aktif_spor_pending_user_names'][ $user_id ] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing -- dahili önbellek.
				? $GLOBALS['aktif_spor_pending_user_names'][ $user_id ]
				: '',
		)
	);
}
add_action( 'user_register', 'aktif_spor_core_create_member_for_user' );

/**
 * Kullanıcı silindiğinde üye kaydını da siler.
 *
 * @param int $user_id WordPress kullanıcı kimliği.
 */
function aktif_spor_core_delete_member_for_user( $user_id ) {
	global $wpdb;

	$user_id = absint( $user_id );

	if ( ! $user_id ) {
		return;
	}

	$table = aktif_spor_core_members_table();

	if ( ! aktif_spor_core_table_exists( $table ) ) {
		return;
	}

	$wpdb->delete( $table, array( 'user_id' => $user_id ), array( '%d' ) );
}
add_action( 'deleted_user', 'aktif_spor_core_delete_member_for_user' );

/**
 * Üye kayıt formunu işler.
 */
function aktif_spor_core_handle_register() {
	$redirect = aktif_spor_core_get_redirect_target( aktif_spor_core_get_current_url() );

	if ( is_user_logged_in() ) {
		aktif_spor_core_redirect_with_message( $redirect, 'zaten_giris_yapilmis' );
	}

	$nonce = isset( $_POST['as_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['as_nonce'] ) ) : '';

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'aktif_spor_register' ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'guvenlik_hatasi' );
	}

	$full_name = isset( $_POST['as_ad'] ) ? sanitize_text_field( wp_unslash( $_POST['as_ad'] ) ) : '';
	$email     = isset( $_POST['as_eposta'] ) ? sanitize_email( wp_unslash( $_POST['as_eposta'] ) ) : '';
	$phone     = isset( $_POST['as_telefon'] ) ? sanitize_text_field( wp_unslash( $_POST['as_telefon'] ) ) : '';
	$password  = isset( $_POST['as_sifre'] ) ? (string) wp_unslash( $_POST['as_sifre'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- şifre olduğu gibi korunur.
	$confirm   = isset( $_POST['as_sifre_tekrar'] ) ? (string) wp_unslash( $_POST['as_sifre_tekrar'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- şifre olduğu gibi korunur.
	$birth     = isset( $_POST['as_dogum_tarihi'] ) ? sanitize_text_field( wp_unslash( $_POST['as_dogum_tarihi'] ) ) : '';
	$gender    = isset( $_POST['as_cinsiyet'] ) ? sanitize_key( wp_unslash( $_POST['as_cinsiyet'] ) ) : '';
	$emergency = isset( $_POST['as_acil_kisi'] ) ? sanitize_text_field( wp_unslash( $_POST['as_acil_kisi'] ) ) : '';
	$kvkk      = isset( $_POST['as_kvkk'] ) && '1' === (string) wp_unslash( $_POST['as_kvkk'] );

	if ( '' === $full_name || '' === $email || '' === $phone || '' === $password ) {
		aktif_spor_core_redirect_with_message( $redirect, 'alanlar_eksik' );
	}

	if ( ! is_email( $email ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'eposta_gecersiz' );
	}

	if ( email_exists( $email ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'email_kullaniliyor' );
	}

	if ( aktif_spor_core_phone_in_use( $phone ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'telefon_kullaniliyor' );
	}

	if ( strlen( $password ) < 8 ) {
		aktif_spor_core_redirect_with_message( $redirect, 'sifre_kisa' );
	}

	if ( $password !== $confirm ) {
		aktif_spor_core_redirect_with_message( $redirect, 'sifreler_ayni_degil' );
	}

	if ( ! $kvkk ) {
		aktif_spor_core_redirect_with_message( $redirect, 'kvkk_kabul_edilmedi' );
	}

	$name_parts = explode( ' ', $full_name, 2 );
	$first_name = $name_parts[0];
	$last_name  = isset( $name_parts[1] ) ? $name_parts[1] : '';

	// Üye kaydı oluşturulurken kullanılacak ad, "user_register" kancasına
	// aktarılır (kanca, kullanıcı eklendikten hemen sonra çalışır).
	$GLOBALS['aktif_spor_pending_user_names'] = isset( $GLOBALS['aktif_spor_pending_user_names'] ) && is_array( $GLOBALS['aktif_spor_pending_user_names'] )
		? $GLOBALS['aktif_spor_pending_user_names']
		: array();

	$user_id = wp_insert_user(
		array(
			'user_login'   => $email,
			'user_email'   => $email,
			'user_pass'    => $password,
			'display_name' => $full_name,
			'first_name'   => $first_name,
			'last_name'    => $last_name,
			'role'         => aktif_spor_core_get_member_role(),
		)
	);

	if ( is_wp_error( $user_id ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'email_kullaniliyor' );
	}

	$GLOBALS['aktif_spor_pending_user_names'][ $user_id ] = $full_name;

	// "user_register" kancası, kullanıcı eklendikten sonra çalışır ve üye
	// kaydını oluşturur; bu yüzden kayıt burada tamamlanır.
	aktif_spor_core_ensure_member( $user_id );

	aktif_spor_core_update_member_profile(
		$user_id,
		array(
			'full_name'         => $full_name,
			'phone'             => $phone,
			'birth_date'        => $birth,
			'gender'            => $gender,
			'emergency_contact' => $emergency,
		)
	);

	// Kullanıcı hemen giriş yapar; böylece üye alanına erişebilir.
	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true, is_ssl() );

	/**
	 * Yeni üyelik oluşturulduğunda tetiklenir.
	 *
	 * 6. görevdeki "yeni üye bildirimi" (e-posta ve site içi bildirim) bu
	 * kancaya bağlanır.
	 *
	 * @param int $user_id WordPress kullanıcı kimliği.
	 */
	do_action( 'aktif_spor_core_member_registered', $user_id );

	aktif_spor_core_redirect_with_message( $redirect, 'kayit_basarili' );
}
add_action( 'admin_post_aktif_spor_register', 'aktif_spor_core_handle_register' );
add_action( 'admin_post_nopriv_aktif_spor_register', 'aktif_spor_core_handle_register' );

/**
 * Üye giriş formunu işler.
 */
function aktif_spor_core_handle_login() {
	$redirect = aktif_spor_core_get_redirect_target( aktif_spor_core_get_current_url() );

	$nonce = isset( $_POST['as_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['as_nonce'] ) ) : '';

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'aktif_spor_login' ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'guvenlik_hatasi' );
	}

	$email    = isset( $_POST['as_eposta'] ) ? sanitize_email( wp_unslash( $_POST['as_eposta'] ) ) : '';
	$password = isset( $_POST['as_sifre'] ) ? (string) wp_unslash( $_POST['as_sifre'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- şifre olduğu gibi korunur.
	$remember = isset( $_POST['as_hatirla'] ) && '1' === (string) wp_unslash( $_POST['as_hatirla'] );

	if ( '' === $email || '' === $password ) {
		aktif_spor_core_redirect_with_message( $redirect, 'alanlar_eksik' );
	}

	$user = wp_signon(
		array(
			'user_login'    => $email,
			'user_password' => $password,
			'remember'      => $remember,
		),
		is_ssl()
	);

	if ( is_wp_error( $user ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'giris_basarisiz' );
	}

	/**
	 * Üye giriş yaptığında tetiklenir.
	 *
	 * @param int $user_id WordPress kullanıcı kimliği.
	 */
	do_action( 'aktif_spor_core_member_logged_in', (int) $user->ID );

	aktif_spor_core_redirect_with_message( $redirect, 'giris_basarili' );
}
add_action( 'admin_post_aktif_spor_login', 'aktif_spor_core_handle_login' );
add_action( 'admin_post_nopriv_aktif_spor_login', 'aktif_spor_core_handle_login' );

/**
 * Üye çıkışını işler.
 */
function aktif_spor_core_handle_logout() {
	$redirect = aktif_spor_core_get_redirect_target( home_url( '/' ) );

	$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'aktif_spor_logout' ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'guvenlik_hatasi' );
	}

	wp_logout();

	/**
	 * Üye çıkış yaptığında tetiklenir.
	 *
	 * @param int $user_id WordPress kullanıcı kimliği.
	 */
	do_action( 'aktif_spor_core_member_logged_out', get_current_user_id() );

	aktif_spor_core_redirect_with_message( $redirect, 'cikis_yapildi' );
}
add_action( 'admin_post_aktif_spor_logout', 'aktif_spor_core_handle_logout' );
add_action( 'admin_post_nopriv_aktif_spor_logout', 'aktif_spor_core_handle_logout' );

/**
 * Üye profil güncelleme isteğini işler.
 */
function aktif_spor_core_handle_profile_update() {
	$redirect = aktif_spor_core_get_redirect_target( aktif_spor_core_get_current_url() );

	if ( ! is_user_logged_in() ) {
		aktif_spor_core_redirect_with_message( $redirect, 'giris_yapin' );
	}

	$nonce = isset( $_POST['as_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['as_nonce'] ) ) : '';

	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'aktif_spor_profile' ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'guvenlik_hatasi' );
	}

	$user_id   = get_current_user_id();
	$full_name = isset( $_POST['as_ad'] ) ? sanitize_text_field( wp_unslash( $_POST['as_ad'] ) ) : '';
	$phone     = isset( $_POST['as_telefon'] ) ? sanitize_text_field( wp_unslash( $_POST['as_telefon'] ) ) : '';
	$birth     = isset( $_POST['as_dogum_tarihi'] ) ? sanitize_text_field( wp_unslash( $_POST['as_dogum_tarihi'] ) ) : '';
	$gender    = isset( $_POST['as_cinsiyet'] ) ? sanitize_key( wp_unslash( $_POST['as_cinsiyet'] ) ) : '';
	$emergency = isset( $_POST['as_acil_kisi'] ) ? sanitize_text_field( wp_unslash( $_POST['as_acil_kisi'] ) ) : '';
	$address   = isset( $_POST['as_adres'] ) ? sanitize_text_field( wp_unslash( $_POST['as_adres'] ) ) : '';

	if ( '' === $full_name ) {
		aktif_spor_core_redirect_with_message( $redirect, 'alanlar_eksik' );
	}

	if ( '' !== $phone && aktif_spor_core_phone_in_use( $phone, $user_id ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'telefon_kullaniliyor' );
	}

	$updated = aktif_spor_core_update_member_profile(
		$user_id,
		array(
			'full_name'         => $full_name,
			'phone'             => $phone,
			'birth_date'        => $birth,
			'gender'            => $gender,
			'emergency_contact' => $emergency,
			'address'           => $address,
		)
	);

	if ( is_wp_error( $updated ) ) {
		aktif_spor_core_redirect_with_message( $redirect, 'profil_hatasi' );
	}

	aktif_spor_core_redirect_with_message( $redirect, 'profil_guncellendi' );
}
add_action( 'admin_post_aktif_spor_profile', 'aktif_spor_core_handle_profile_update' );

/**
 * Üye alanı mesajını (başarı/hata) yazdırır.
 *
 * @param string $message Mesaj metni.
 * @param string $type    'basari' ya da 'hata'.
 */
function aktif_spor_core_render_message( $message, $type = 'basari' ) {
	if ( '' === (string) $message ) {
		return;
	}

	$class = 'hata' === $type ? 'as-mesaj-hata' : 'as-mesaj-basari';

	printf(
		'<div class="as-mesaj %1$s" role="%2$s"><p>%3$s</p></div>',
		esc_attr( $class ),
		'hata' === $type ? 'alert' : 'status',
		esc_html( $message )
	);
}

/**
 * Üye alanı için gereken betik ve stilleri yükler.
 */
function aktif_spor_core_enqueue_membership_assets() {
	$shortcodes = aktif_spor_core_membership_shortcodes();

	if ( ! is_singular() ) {
		return;
	}

	$post = get_post();

	if ( ! $post ) {
		return;
	}

	$content = (string) $post->post_content;

	foreach ( (array) $shortcodes as $shortcode ) {
		if ( has_shortcode( $content, (string) $shortcode ) ) {
			wp_enqueue_style(
				'aktif-spor-membership',
				plugins_url( 'assets/css/membership.css', AKTIF_SPOR_CORE_PLUGIN_FILE ),
				array(),
				aktif_spor_core_asset_version( 'assets/css/membership.css' )
			);

			return;
		}
	}
}
add_action( 'wp_enqueue_scripts', 'aktif_spor_core_enqueue_membership_assets' );

/**
 * Üyelik alanında kullanılan kısa kodları döndürür.
 *
 * @return string[] Kısa kod adları.
 */
function aktif_spor_core_membership_shortcodes() {
	return array(
		'aktif_spor_register_form',
		'aktif_spor_login_form',
		'aktif_spor_logout_link',
		'aktif_spor_member_profile',
		'aktif_spor_member_bookings',
		'aktif_spor_member_credits',
		'aktif_spor_membership_area',
		'aktif_spor_package_buy',
		'aktif_spor_purchases',
	);
}

/**
 * Üye kayıt (kaydolma) formunu oluşturur.
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string Form HTML'i.
 */
function aktif_spor_core_register_form_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'redirect_to' => '',
			'title'       => '',
		),
		$atts,
		'aktif_spor_register_form'
	);

	$redirect = $atts['redirect_to'] ? $atts['redirect_to'] : aktif_spor_core_get_current_url();
	$title    = $atts['title'] ? $atts['title'] : __( 'Üyelik Kaydı', 'aktif-spor-core' );

	ob_start();

	echo '<div class="as-uyelik-form as-kayit-form">';

	printf( '<h2 class="as-form-baslik">%s</h2>', esc_html( $title ) );

	aktif_spor_core_render_request_message();

	if ( is_user_logged_in() ) {
		printf(
			'<p class="as-bilgi">%s</p>',
			esc_html__( 'Üyelik kaydı için önce oturumu kapatın.', 'aktif-spor-core' )
		);		echo '</div>';

		return (string) ob_get_clean();
	}

	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="as-form">
		<input type="hidden" name="action" value="aktif_spor_register" />
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( $redirect ); ?>" />
		<?php wp_nonce_field( 'aktif_spor_register', 'as_nonce' ); ?>

		<p class="as-form-satir">
			<label for="as-kayit-ad"><?php esc_html_e( 'Ad Soyad', 'aktif-spor-core' ); ?> <span class="as-zorunlu" aria-hidden="true">*</span></label>
			<input type="text" id="as-kayit-ad" name="as_ad" required autocomplete="name" maxlength="120" />
		</p>

		<p class="as-form-satir">
			<label for="as-kayit-eposta"><?php esc_html_e( 'E-posta Adresi', 'aktif-spor-core' ); ?> <span class="as-zorunlu" aria-hidden="true">*</span></label>
			<input type="email" id="as-kayit-eposta" name="as_eposta" required autocomplete="email" maxlength="100" />
		</p>

		<p class="as-form-satir">
			<label for="as-kayit-telefon"><?php esc_html_e( 'Telefon Numarası', 'aktif-spor-core' ); ?> <span class="as-zorunlu" aria-hidden="true">*</span></label>
			<input type="tel" id="as-kayit-telefon" name="as_telefon" required autocomplete="tel" maxlength="30" />
		</p>

		<p class="as-form-satir">
			<label for="as-kayit-dogum"><?php esc_html_e( 'Doğum Tarihi', 'aktif-spor-core' ); ?></label>
			<input type="date" id="as-kayit-dogum" name="as_dogum_tarihi" max="2099-12-31" />
		</p>

		<p class="as-form-satir">
			<label for="as-kayit-cinsiyet"><?php esc_html_e( 'Cinsiyet', 'aktif-spor-core' ); ?></label>
			<select id="as-kayit-cinsiyet" name="as_cinsiyet">
				<option value=""><?php esc_html_e( 'Seçiniz', 'aktif-spor-core' ); ?></option>
				<?php foreach ( aktif_spor_core_member_genders() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="as-form-satir">
			<label for="as-kayit-sifre"><?php esc_html_e( 'Şifre', 'aktif-spor-core' ); ?> <span class="as-zorunlu" aria-hidden="true">*</span></label>
			<input type="password" id="as-kayit-sifre" name="as_sifre" required minlength="8" autocomplete="new-password" aria-describedby="as-kayit-sifre-ipucu" />
			<span class="description" id="as-kayit-sifre-ipucu"><?php esc_html_e( 'En az 8 karakter olmalıdır.', 'aktif-spor-core' ); ?></span>
		</p>

		<p class="as-form-satir">
			<label for="as-kayit-sifre-tekrar"><?php esc_html_e( 'Şifre (Tekrar)', 'aktif-spor-core' ); ?> <span class="as-zorunlu" aria-hidden="true">*</span></label>
			<input type="password" id="as-kayit-sifre-tekrar" name="as_sifre_tekrar" required minlength="8" autocomplete="new-password" />
		</p>

		<p class="as-form-satir">
			<label for="as-kayit-acil-kisi"><?php esc_html_e( 'Acil Durum İletişim Kişisi', 'aktif-spor-core' ); ?></label>
			<input type="text" id="as-kayit-acil-kisi" name="as_acil_kisi" maxlength="120" />
		</p>

		<p class="as-form-satir as-form-onay">
			<input type="checkbox" id="as-kayit-kvkk" name="as_kvkk" value="1" required />
			<label for="as-kayit-kvkk">
				<?php
				printf(
					/* translators: %s: Kişisel Verilerin Korunması metninin bağlantısı. */
					esc_html__( 'Kişisel Verilerin Korunması metnini okudum, onaylıyorum. (%s)', 'aktif-spor-core' ),
					'<a href="' . esc_url( home_url( '/kvkk/' ) ) . '">' . esc_html__( 'KVKK Aydınlatma Metni', 'aktif-spor-core' ) . '</a>'
				);
				?>
			</label>
		</p>

		<p class="as-form-satir">
			<button type="submit" class="as-dugme as-dugme-birincil"><?php esc_html_e( 'Üye Ol', 'aktif-spor-core' ); ?></button>
		</p>
	</form>
	<?php

	echo '</div>';

	return (string) ob_get_clean();
}
add_shortcode( 'aktif_spor_register_form', 'aktif_spor_core_register_form_shortcode' );

/**
 * Üye giriş formunu oluşturur.
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string Form HTML'i.
 */
function aktif_spor_core_login_form_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'redirect_to' => '',
			'title'       => '',
		),
		$atts,
		'aktif_spor_login_form'
	);

	$redirect = $atts['redirect_to'] ? $atts['redirect_to'] : aktif_spor_core_get_current_url();
	$title    = $atts['title'] ? $atts['title'] : __( 'Üye Girişi', 'aktif-spor-core' );

	ob_start();

	echo '<div class="as-uyelik-form as-giris-form">';

	printf( '<h2 class="as-form-baslik">%s</h2>', esc_html( $title ) );

	aktif_spor_core_render_request_message();

	if ( is_user_logged_in() ) {
		printf(
			'<p class="as-bilgi">%s</p>',
			esc_html__( 'Oturumunuz açık. Üye alanına erişmek için aşağıdaki bağlantıyı kullanabilirsiniz.', 'aktif-spor-core' )
		);
		echo '<p>';
		printf(
			'<a class="as-dugme as-dugme-birincil" href="%1$s">%2$s</a>',
			esc_url( $redirect ),
			esc_html__( 'Üye Alanı', 'aktif-spor-core' )
		);
		echo '</p>';
		echo '</div>';

		return (string) ob_get_clean();
	}

	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="as-form">
		<input type="hidden" name="action" value="aktif_spor_login" />
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( $redirect ); ?>" />
		<?php wp_nonce_field( 'aktif_spor_login', 'as_nonce' ); ?>

		<p class="as-form-satir">
			<label for="as-giris-eposta"><?php esc_html_e( 'E-posta Adresi', 'aktif-spor-core' ); ?></label>
			<input type="email" id="as-giris-eposta" name="as_eposta" required autocomplete="email" maxlength="100" />
		</p>

		<p class="as-form-satir">
			<label for="as-giris-sifre"><?php esc_html_e( 'Şifre', 'aktif-spor-core' ); ?></label>
			<input type="password" id="as-giris-sifre" name="as_sifre" required autocomplete="current-password" />
		</p>

		<p class="as-form-satir as-form-onay">
			<input type="checkbox" id="as-giris-hatirla" name="as_hatirla" value="1" />
			<label for="as-giris-hatirla"><?php esc_html_e( 'Beni hatırla', 'aktif-spor-core' ); ?></label>
		</p>

		<p class="as-form-satir">
			<button type="submit" class="as-dugme as-dugme-birincil"><?php esc_html_e( 'Giriş Yap', 'aktif-spor-core' ); ?></button>
		</p>

		<p class="as-form-satir as-form-baglantilar">
			<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Şifremi Unuttum', 'aktif-spor-core' ); ?></a>
		</p>
	</form>
	<?php

	echo '</div>';

	return (string) ob_get_clean();
}
add_shortcode( 'aktif_spor_login_form', 'aktif_spor_core_login_form_shortcode' );

/**
 * Oturumu kapatan bağlantıyı oluşturur.
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string HTML.
 */
function aktif_spor_core_logout_link_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'redirect_to' => '',
			'label'       => '',
		),
		$atts,
		'aktif_spor_logout_link'
	);

	if ( ! is_user_logged_in() ) {
		return '';
	}

	$redirect = $atts['redirect_to'] ? $atts['redirect_to'] : home_url( '/' );
	$label    = $atts['label'] ? $atts['label'] : __( 'Oturumu Kapat', 'aktif-spor-core' );

	$url = wp_nonce_url(
		add_query_arg(
			array(
				'action'      => 'aktif_spor_logout',
				'redirect_to' => rawurlencode( $redirect ),
			),
			admin_url( 'admin-post.php' )
		),
		'aktif_spor_logout'
	);

	return sprintf(
		'<a class="as-cikis-baglantisi" href="%1$s">%2$s</a>',
		esc_url( $url ),
		esc_html( $label )
	);
}
add_shortcode( 'aktif_spor_logout_link', 'aktif_spor_core_logout_link_shortcode' );

/**
 * Üye profilini (bilgiler, kredi bakiyesi ve profil güncelleme formu) oluşturur.
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string HTML.
 */
function aktif_spor_core_member_profile_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'title' => '',
		),
		$atts,
		'aktif_spor_member_profile'
	);

	if ( ! is_user_logged_in() ) {
		return '<p class="as-bilgi">' . esc_html__( 'Üye alanını görmek için giriş yapın.', 'aktif-spor-core' ) . '</p>';
	}

	$user_id = get_current_user_id();
	$profile = aktif_spor_core_get_member_profile( $user_id );
	$title   = $atts['title'] ? $atts['title'] : __( 'Üye Profilim', 'aktif-spor-core' );

	ob_start();

	echo '<div class="as-uyelik-form as-profil">';

	printf( '<h2 class="as-form-baslik">%s</h2>', esc_html( $title ) );

	aktif_spor_core_render_request_message();

	echo '<dl class="as-profil-liste">';

	$rows = array(
		__( 'Üye No', 'aktif-spor-core' )            => $profile['membership_no'],
		__( 'Ad Soyad', 'aktif-spor-core' )          => $profile['full_name'],
		__( 'E-posta Adresi', 'aktif-spor-core' )    => $profile['email'],
		__( 'Telefon Numarası', 'aktif-spor-core' )  => $profile['phone'],
		__( 'Doğum Tarihi', 'aktif-spor-core' )      => $profile['birth_date_label'],
		__( 'Cinsiyet', 'aktif-spor-core' )          => $profile['gender_label'],
		__( 'Acil Durum İletişim Kişisi', 'aktif-spor-core' ) => $profile['emergency_contact'],
		__( 'Üyelik Durumu', 'aktif-spor-core' )     => $profile['status_label'],
		__( 'Kredi Bakiyesi', 'aktif-spor-core' )    => sprintf( '%d kredi', (int) $profile['credit_balance'] ),
		__( 'Kayıt Tarihi', 'aktif-spor-core' )      => $profile['created_at_label'],
	);

	foreach ( $rows as $label => $value ) {
		printf(
			'<div class="as-profil-satir"><dt>%1$s</dt><dd>%2$s</dd></div>',
			esc_html( $label ),
			esc_html( '' === (string) $value ? '—' : $value )
		);
	}

	echo '</dl>';

	?>
	<h3 class="as-form-alt-baslik"><?php esc_html_e( 'Profil Bilgilerimi Güncelle', 'aktif-spor-core' ); ?></h3>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="as-form">
		<input type="hidden" name="action" value="aktif_spor_profile" />
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( aktif_spor_core_get_current_url() ); ?>" />
		<?php wp_nonce_field( 'aktif_spor_profile', 'as_nonce' ); ?>

		<p class="as-form-satir">
			<label for="as-profil-ad"><?php esc_html_e( 'Ad Soyad', 'aktif-spor-core' ); ?> <span class="as-zorunlu" aria-hidden="true">*</span></label>
			<input type="text" id="as-profil-ad" name="as_ad" required maxlength="120" value="<?php echo esc_attr( $profile['full_name'] ); ?>" />
		</p>

		<p class="as-form-satir">
			<label for="as-profil-telefon"><?php esc_html_e( 'Telefon Numarası', 'aktif-spor-core' ); ?></label>
			<input type="tel" id="as-profil-telefon" name="as_telefon" maxlength="30" value="<?php echo esc_attr( $profile['phone'] ); ?>" />
		</p>

		<p class="as-form-satir">
			<label for="as-profil-dogum"><?php esc_html_e( 'Doğum Tarihi', 'aktif-spor-core' ); ?></label>
			<input type="date" id="as-profil-dogum" name="as_dogum_tarihi" value="<?php echo esc_attr( $profile['birth_date'] ); ?>" />
		</p>

		<p class="as-form-satir">
			<label for="as-profil-cinsiyet"><?php esc_html_e( 'Cinsiyet', 'aktif-spor-core' ); ?></label>
			<select id="as-profil-cinsiyet" name="as_cinsiyet">
				<option value=""><?php esc_html_e( 'Seçiniz', 'aktif-spor-core' ); ?></option>
				<?php foreach ( aktif_spor_core_member_genders() as $value => $label ) : ?>
					<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $profile['gender'], $value ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<p class="as-form-satir">
			<label for="as-profil-acil-kisi"><?php esc_html_e( 'Acil Durum İletişim Kişisi', 'aktif-spor-core' ); ?></label>
			<input type="text" id="as-profil-acil-kisi" name="as_acil_kisi" maxlength="120" value="<?php echo esc_attr( $profile['emergency_contact'] ); ?>" />
		</p>

		<p class="as-form-satir">
			<label for="as-profil-adres"><?php esc_html_e( 'Adres', 'aktif-spor-core' ); ?></label>
			<input type="text" id="as-profil-adres" name="as_adres" maxlength="255" value="<?php echo esc_attr( $profile['address'] ); ?>" />
		</p>

		<p class="as-form-satir">
			<button type="submit" class="as-dugme as-dugme-birincil"><?php esc_html_e( 'Bilgileri Kaydet', 'aktif-spor-core' ); ?></button>
		</p>
	</form>
	<?php

	echo '</div>';

	return (string) ob_get_clean();
}
add_shortcode( 'aktif_spor_member_profile', 'aktif_spor_core_member_profile_shortcode' );

/**
 * Üyenin rezervasyon listesini oluşturur.
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string HTML.
 */
function aktif_spor_core_member_bookings_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'title' => '',
		),
		$atts,
		'aktif_spor_member_bookings'
	);

	if ( ! is_user_logged_in() ) {
		return '<p class="as-bilgi">' . esc_html__( 'Rezervasyonlarınızı görmek için giriş yapın.', 'aktif-spor-core' ) . '</p>';
	}

	$user_id  = get_current_user_id();
	$bookings = aktif_spor_core_get_member_bookings( $user_id );
	$title    = $atts['title'] ? $atts['title'] : __( 'Rezervasyonlarım', 'aktif-spor-core' );

	ob_start();

	echo '<div class="as-uyelik-form as-rezervasyonlar">';

	printf( '<h2 class="as-form-baslik">%s</h2>', esc_html( $title ) );

	if ( empty( $bookings ) ) {
		printf(
			'<p class="as-bilgi">%s</p>',
			esc_html__( 'Henüz rezervasyonunuz bulunmuyor.', 'aktif-spor-core' )
		);
		echo '</div>';

		return (string) ob_get_clean();
	}

	echo '<table class="as-tablo">';
	printf(
		'<caption class="as-tablo-baslik">%s</caption>',
		esc_html__( 'Rezervasyon Listesi', 'aktif-spor-core' )
	);
	echo '<thead><tr>';
	printf( '<th scope="col">%s</th>', esc_html__( 'Tür', 'aktif-spor-core' ) );
	printf( '<th scope="col">%s</th>', esc_html__( 'Başlangıç', 'aktif-spor-core' ) );
	printf( '<th scope="col">%s</th>', esc_html__( 'Bitiş', 'aktif-spor-core' ) );
	printf( '<th scope="col">%s</th>', esc_html__( 'Durum', 'aktif-spor-core' ) );
	printf( '<th scope="col">%s</th>', esc_html__( 'Kredi', 'aktif-spor-core' ) );
	printf( '<th scope="col">%s</th>', esc_html( function_exists( 'asba_label' ) ? asba_label( 'actions' ) : __( 'İşlemler', 'aktif-spor-core' ) ) );
	echo '</tr></thead><tbody>';

	foreach ( $bookings as $booking ) {
		$editable = in_array( (string) $booking['status'], array( 'pending', 'confirmed' ), true );
		echo '<tr' . ( $editable ? '' : ' class="asba-row-cancelled"' ) . '>';
		printf( '<td>%s</td>', esc_html( '' === $booking['type_label'] ? $booking['title'] : $booking['type_label'] ) );
		printf( '<td data-role="start">%s</td>', esc_html( $booking['start_label'] ) );
		printf( '<td data-role="end">%s</td>', esc_html( $booking['end_label'] ) );
		printf( '<td data-role="status">%s</td>', esc_html( $booking['status_label'] ) );
		printf( '<td>%s</td>', esc_html( (string) $booking['credits_used'] ) );

		echo '<td data-role="actions">';
		if ( $editable && function_exists( 'asba_label' ) ) {
			printf(
				'<button type="button" class="asba-btn asba-btn-edit asba-edit" data-id="%d" data-date="%s" data-time="%s" data-title="%s" data-current="%s">%s</button>',
				(int) $booking['id'],
				esc_attr( substr( (string) $booking['start'], 0, 10 ) ),
				esc_attr( substr( (string) $booking['start'], 11, 5 ) ),
				esc_attr( $booking['title'] ? $booking['title'] : $booking['type_label'] ),
				esc_attr( $booking['start_label'] ),
				esc_html( asba_label( 'edit' ) )
			);
			printf(
				'<button type="button" class="asba-btn asba-btn-cancel asba-cancel" data-id="%d">%s</button>',
				(int) $booking['id'],
				esc_html( asba_label( 'cancel' ) )
			);
		} else {
			echo '<span class="asba-no-action">—</span>';
		}
		echo '</td>';
		echo '</tr>';
	}

	echo '</tbody></table>';
	if ( function_exists( 'asba_render_ui' ) ) {
		asba_render_ui();
	}
	echo '</div>';

	return (string) ob_get_clean();
}
add_shortcode( 'aktif_spor_member_bookings', 'aktif_spor_core_member_bookings_shortcode' );

/**
 * Üyenin kredi bakiyesini ve hareketlerini oluşturur.
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string HTML.
 */
function aktif_spor_core_member_credits_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'title' => '',
		),
		$atts,
		'aktif_spor_member_credits'
	);

	if ( ! is_user_logged_in() ) {
		return '<p class="as-bilgi">' . esc_html__( 'Kredi bakiyenizi görmek için giriş yapın.', 'aktif-spor-core' ) . '</p>';
	}

	$user_id     = get_current_user_id();
	$balance     = aktif_spor_core_get_member_credit_balance( $user_id );
	$transactions = aktif_spor_core_get_member_credit_transactions( $user_id );
	$title       = $atts['title'] ? $atts['title'] : __( 'Kredi Bakiyem', 'aktif-spor-core' );

	ob_start();

	echo '<div class="as-uyelik-form as-kredi">';

	printf( '<h2 class="as-form-baslik">%s</h2>', esc_html( $title ) );

	printf(
		'<p class="as-kredi-bakiye"><strong>%s</strong></p>',
		sprintf(
			/* translators: %d: Kredi bakiyesi. */
			esc_html__( 'Kredi Bakiyeniz: %d kredi', 'aktif-spor-core' ),
			(int) $balance
		)
	);

	if ( ! empty( $transactions ) ) {
		echo '<table class="as-tablo">';
		printf(
			'<caption class="as-tablo-baslik">%s</caption>',
			esc_html__( 'Kredi Hareketleri', 'aktif-spor-core' )
		);
		echo '<thead><tr>';
		printf( '<th scope="col">%s</th>', esc_html__( 'Tarih', 'aktif-spor-core' ) );
		printf( '<th scope="col">%s</th>', esc_html__( 'İşlem', 'aktif-spor-core' ) );
		printf( '<th scope="col">%s</th>', esc_html__( 'Miktar', 'aktif-spor-core' ) );
		printf( '<th scope="col">%s</th>', esc_html__( 'Bakiye', 'aktif-spor-core' ) );
		echo '</tr></thead><tbody>';

		foreach ( $transactions as $transaction ) {
			$amount = (int) $transaction->amount;

			echo '<tr>';
			printf( '<td>%s</td>', esc_html( aktif_spor_core_format_datetime_turkish( $transaction->created_at ) ) );
			printf( '<td>%s</td>', esc_html( '' === (string) $transaction->reason ? '—' : $transaction->reason ) );
			printf(
				'<td class="%1$s">%2$s</td>',
				esc_attr( $amount >= 0 ? 'as-kredi-arti' : 'as-kredi-eksi' ),
				esc_html( ( $amount >= 0 ? '+' : '-' ) . abs( $amount ) )
			);
			printf( '<td>%s</td>', esc_html( (string) (int) $transaction->balance_after ) );
			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	echo '</div>';

	return (string) ob_get_clean();
}
add_shortcode( 'aktif_spor_member_credits', 'aktif_spor_core_member_credits_shortcode' );

/**
 * Tüm üyelik alanını oluşturur (giriş yapılmamışsa kayıt ve giriş formu,
 * giriş yapılmışsa profil, rezervasyon listesi ve kredi bakiyesi).
 *
 * @param array<string,mixed> $atts Kısa kod ayarları.
 * @return string HTML.
 */
function aktif_spor_core_membership_area_shortcode( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'redirect_to' => '',
		),
		$atts,
		'aktif_spor_membership_area'
	);

	$redirect = $atts['redirect_to'] ? $atts['redirect_to'] : aktif_spor_core_get_current_url();

	ob_start();

	if ( is_user_logged_in() ) {
		// Yönetici paneli: yalnızca manage_options yetkisi olan kullanıcılar görür.
		$is_site_admin = current_user_can( 'manage_options' );
		$panel_url     = get_permalink() ? get_permalink() : $redirect;
		$asam_view     = ( $is_site_admin && isset( $_GET['asam_view'] ) ) ? sanitize_key( wp_unslash( $_GET['asam_view'] ) ) : 'account'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $is_site_admin ) {
			echo '<nav class="as-top-tabs" aria-label="' . esc_attr( function_exists( 'asam_label' ) ? asam_label( 'admin_panel' ) : __( 'Yönetici Yönetim Paneli', 'aktif-spor-core' ) ) . '">';
			echo '<a class="as-top-tab' . ( 'panel' === $asam_view ? ' is-active' : '' ) . '" href="' . esc_url( add_query_arg( 'asam_view', 'panel', $panel_url ) . '#yonetici-paneli' ) . '">' . esc_html( function_exists( 'asam_label' ) ? asam_label( 'panel' ) : __( 'Yönetici Paneli', 'aktif-spor-core' ) ) . '</a>';
			echo '<a class="as-top-tab' . ( 'account' === $asam_view ? ' is-active' : '' ) . '" href="' . esc_url( add_query_arg( 'asam_view', 'account', $panel_url ) . '#account' ) . '">' . esc_html( function_exists( 'asam_label' ) ? asam_label( 'account' ) : __( 'Kişisel Hesabım', 'aktif-spor-core' ) ) . '</a>';
			echo '</nav>';
		}

		if ( $is_site_admin && 'panel' === $asam_view ) {
			if ( function_exists( 'asam_render_front_panel' ) ) {
				echo asam_render_front_panel( $panel_url ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- metot çıktısı kaçırılmış HTML döndürür.
			}

			echo '<p class="as-cikis">';
			echo aktif_spor_core_logout_link_shortcode( array( 'redirect_to' => $redirect ) );
			echo '</p>';

			return (string) ob_get_clean();
		}

		$user_id  = get_current_user_id();
		$profile  = aktif_spor_core_get_member_profile( $user_id );
		$bookings = aktif_spor_core_get_member_bookings( $user_id );
		$active   = 0;

		foreach ( $bookings as $booking ) {
			if ( in_array( (string) $booking['status'], array( 'pending', 'confirmed' ), true ) ) {
				$active++;
			}
		}

		$unread = function_exists( 'aktif_spor_core_unread_notifications_count' )
			? (int) aktif_spor_core_unread_notifications_count( $user_id )
			: 0;

		echo '<div class="as-dash" id="account">';

		// Yönetici kısayolu: yalnızca manage_options yetkisine sahip kullanıcılar görür.
		if ( current_user_can( 'manage_options' ) ) {
			$panel_label = function_exists( 'asam_label' ) ? asam_label( 'admin_panel' ) : __( 'Yönetici Yönetim Paneli', 'aktif-spor-core' );
			echo '<p class="as-admin-panel-link"><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=aktif-spor' ) ) . '">' . esc_html( $panel_label ) . '</a></p>';
		}

		// Top summary bar.
		echo '<div class="as-dash-stats">';

		$stats = array(
			array(
				'icon'  => 'users',
				'label' => __( 'Üye No', 'aktif-spor-core' ),
				'value' => '' === (string) $profile['membership_no'] ? '—' : $profile['membership_no'],
			),
			array(
				'icon'  => 'shield',
				'label' => __( 'Üyelik Durumu', 'aktif-spor-core' ),
				'value' => '' === (string) $profile['status_label'] ? '—' : $profile['status_label'],
			),
			array(
				'icon'  => 'credit-card',
				'label' => __( 'Kredi Bakiyem', 'aktif-spor-core' ),
				'value' => sprintf( '%d', (int) $profile['credit_balance'] ),
			),
			array(
				'icon'  => 'calendar',
				'label' => __( 'Rezervasyonlarım', 'aktif-spor-core' ),
				'value' => (string) $active,
			),
		);

		foreach ( $stats as $stat ) {
			printf(
				'<div class="as-dash-stat as-dash-stat--%1$s"><span class="as-dash-stat-icon as-icon as-icon--%1$s" aria-hidden="true"></span><span class="as-dash-stat-label">%2$s</span><strong class="as-dash-stat-value">%3$s</strong></div>',
				esc_attr( $stat['icon'] ),
				esc_html( $stat['label'] ),
				esc_html( $stat['value'] )
			);
		}

		echo '</div>';

		// Two-column dashboard grid: profile/bookings/credits + notifications.
		echo '<div class="as-dash-grid">';
		echo '<div class="as-dash-main">';
		if ( function_exists( 'ascl_my_challenges_card' ) ) {
			echo ascl_my_challenges_card( $user_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo aktif_spor_core_member_profile_shortcode( array( 'redirect_to' => $redirect ) );
		echo aktif_spor_core_member_bookings_shortcode();
		echo aktif_spor_core_member_credits_shortcode();
		echo '</div>';
		echo '<div class="as-dash-side">';
		if ( function_exists( 'aktif_spor_core_member_notifications_shortcode' ) ) {
			echo aktif_spor_core_member_notifications_shortcode();
		}
		echo '</div>';
		echo '</div>';

		echo '<p class="as-cikis">';
		echo aktif_spor_core_logout_link_shortcode( array( 'redirect_to' => $redirect ) );
		echo '</p>';
		echo '</div>';

		return (string) ob_get_clean();
	}

	echo '<div class="as-uyelik-alani">';
	echo aktif_spor_core_login_form_shortcode( array( 'redirect_to' => $redirect ) );
	echo aktif_spor_core_register_form_shortcode( array( 'redirect_to' => $redirect ) );
	echo '</div>';

	return (string) ob_get_clean();
}
add_shortcode( 'aktif_spor_membership_area', 'aktif_spor_core_membership_area_shortcode' );

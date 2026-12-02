<?php
/**
 * Administrator management system: booking and member dashboards.
 *
 * All views and endpoints are protected by manage_options and WordPress
 * nonces. Data lives in the existing custom tables; no original records are
 * deleted by member removal (they are anonymised instead).
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve the active UI language (tr / en / ar).
 *
 * Polylang is the first source; the WordPress locale is the fallback so the
 * same labels also work in wp-admin and in CLI tests.
 *
 * @return string Language slug.
 */
function asam_language() {
	$lang = 'tr';

	if ( function_exists( 'pll_current_language' ) ) {
		$current = (string) pll_current_language( 'slug' );
		if ( in_array( $current, array( 'tr', 'en', 'ar' ), true ) ) {
			$lang = $current;
		}
	}

	$locale = (string) get_locale();
	if ( 0 === stripos( $locale, 'ar' ) ) {
		$lang = 'ar';
	} elseif ( 0 === stripos( $locale, 'en' ) ) {
		$lang = 'en';
	}

	/**
	 * Allow the active admin language to be overridden (tests / custom setups).
	 *
	 * @param string $lang Language slug.
	 */
	return apply_filters( 'asam_language', $lang );
}

/**
 * Localised admin strings (TR / EN / AR), independent of compiled .mo files.
 *
 * @param string $key Label key.
 * @return string Translated label.
 */
function asam_label( $key ) {
	static $labels = null;

	if ( null === $labels ) {
		$labels = array(
			'tr' => array(
				'menu_root'          => 'AKTİF SPOR',
				'panel'              => 'Yönetici Paneli',
				'account'            => 'Kişisel Hesabım',
				'all_bookings'       => 'Tüm Rezervasyonlar',
				'saved_members'      => 'Kayıtlı Üyeler',
				'manage'             => 'Yönetim',
				'challenges'         => 'Meydan Okumalar',
				'bookings'           => 'Rezervasyon Yönetimi',
				'members'            => 'Üye Yönetimi',
				'notifications'      => 'Bildirimler',
				'admin_panel'        => 'Yönetici Yönetim Paneli',
				'total'              => 'Toplam',
				'confirmed'          => 'Onaylandı',
				'pending'            => 'Beklemede',
				'completed'          => 'Tamamlandı',
				'cancelled'          => 'İptal Edildi',
				'active'             => 'Aktif',
				'suspended'          => 'Askıda',
				'passive'            => 'Pasif',
				'registration_pending' => 'Onay Bekliyor',
				'pt'                 => 'PT Seansı',
				'hall'               => 'Salon Rezervasyonu',
				'member'             => 'Üye',
				'email'              => 'E-posta',
				'phone'              => 'Telefon',
				'address'            => 'Adres',
				'emergency'          => 'Acil Kişi',
				'registered'         => 'Kayıt Tarihi',
				'bookings_count'     => 'Rezervasyon',
				'credit_balance'     => 'Kredi Bakiyesi',
				'status'             => 'Durum',
				'type'               => 'Tür',
				'resource'           => 'Salon / Antrenör',
				'trainer'            => 'Antrenör',
				'start'              => 'Başlangıç',
				'end'                => 'Bitiş',
				'credits'            => 'Kredi',
				'date_from'          => 'Başlangıç tarihi',
				'date_to'            => 'Bitiş tarihi',
				'search'             => 'Ara (ad / e-posta / üye no)',
				'all'                => 'Tümü',
				'filter'             => 'Filtrele',
				'reset'              => 'Sıfırla',
				'actions'            => 'İşlemler',
				'edit'               => 'Düzenle',
				'cancel'             => 'İptal Et',
				'delete'             => 'Sil',
				'view_bookings'      => 'Rezervasyonlarını Gör',
				'new_booking'        => 'Yeni Rezervasyon Oluştur',
				'save'               => 'Değişiklikleri Kaydet',
				'create'             => 'Rezervasyon Oluştur',
				'close'              => 'Kapat',
				'date'               => 'Tarih',
				'start_time'         => 'Başlangıç saati',
				'end_time'           => 'Bitiş saati',
				'credit_cost'        => 'Kredi maliyeti',
				'admin_note'         => 'Yönetici notu',
				'note'               => 'Not',
				'duration'           => 'Süre (dakika)',
				'pay_with_credits'   => 'Kredilerle öde',
				'refund'             => 'Kredileri iade et',
				'credit_adjust'      => 'Kredi değişimi (+ / -)',
				'credit_reason'      => 'Kredi işlem nedeni',
				'full_name'          => 'Ad Soyad',
				'birth_date'         => 'Doğum tarihi',
				'gender'             => 'Cinsiyet',
				'confirm_cancel'     => 'Bu rezervasyon iptal edilecek ve saati serbest bırakılacak. Devam edilsin mi?',
				'confirm_delete_booking' => 'Bu rezervasyon kalıcı olarak silinecek. Devam edilsin mi?',
				'confirm_delete_member' => 'Bu üye silinecek. Gelecek aktif rezervasyonları iptal edilecek, geçmiş kayıtlar anonimleştirilecek. Devam edilsin mi?',
				'conflict'           => 'Dikkat: seçilen aralıkta bu kaynak için çakışma var!',
				'no_conflict'        => 'Seçilen aralık uygun.',
				'checking'           => 'Kontrol ediliyor…',
				'booking_updated'    => 'Rezervasyon güncellendi ve üyeye bildirildi.',
				'booking_cancelled'  => 'Rezervasyon iptal edildi, saat serbest bırakıldı.',
				'booking_deleted'    => 'Rezervasyon silindi.',
				'booking_created'    => 'Rezervasyon oluşturuldu.',
				'member_updated'     => 'Üye bilgileri güncellendi.',
				'member_deleted'     => 'Üye silindi; geçmiş kayıtlar anonimleştirildi.',
				'forbidden'          => 'Bu işlem için yönetici yetkisi gerekiyor.',
				'invalid'            => 'Geçersiz istek. Lütfen alanları kontrol edin.',
				'no_items'           => 'Kayıt bulunamadı.',
				'deleted_member'     => 'Silinmiş Üye',
			),
			'en' => array(
				'menu_root'          => 'AKTİF SPOR',
				'panel'              => 'Admin Panel',
				'account'            => 'My Account',
				'all_bookings'       => 'All Bookings & Places',
				'saved_members'      => 'Registered Members',
				'manage'             => 'Manage',
				'challenges'         => 'Challenges',
				'bookings'           => 'Booking Manager',
				'members'            => 'Member Manager',
				'notifications'      => 'Notifications',
				'admin_panel'        => 'Administrator Control Panel',
				'total'              => 'Total',
				'confirmed'          => 'Confirmed',
				'pending'            => 'Pending',
				'completed'          => 'Completed',
				'cancelled'          => 'Cancelled',
				'active'             => 'Active',
				'suspended'          => 'Suspended',
				'passive'            => 'Inactive',
				'registration_pending' => 'Awaiting approval',
				'pt'                 => 'PT Session',
				'hall'               => 'Hall Booking',
				'member'             => 'Member',
				'email'              => 'Email',
				'phone'              => 'Phone',
				'address'            => 'Address',
				'emergency'          => 'Emergency contact',
				'registered'         => 'Registered',
				'bookings_count'     => 'Bookings',
				'credit_balance'     => 'Credit balance',
				'status'             => 'Status',
				'type'               => 'Type',
				'resource'           => 'Hall / Trainer',
				'trainer'            => 'Trainer',
				'start'              => 'Start',
				'end'                => 'End',
				'credits'            => 'Credits',
				'date_from'          => 'From date',
				'date_to'            => 'To date',
				'search'             => 'Search (name / email / member no)',
				'all'                => 'All',
				'filter'             => 'Filter',
				'reset'              => 'Reset',
				'actions'            => 'Actions',
				'edit'               => 'Edit',
				'cancel'             => 'Cancel',
				'delete'             => 'Delete',
				'view_bookings'      => 'View bookings',
				'new_booking'        => 'Create new booking',
				'save'               => 'Save Changes',
				'create'             => 'Create Booking',
				'close'              => 'Close',
				'date'               => 'Date',
				'start_time'         => 'Start time',
				'end_time'           => 'End time',
				'credit_cost'        => 'Credit cost',
				'admin_note'         => 'Admin note',
				'note'               => 'Note',
				'duration'           => 'Duration (minutes)',
				'pay_with_credits'   => 'Pay with credits',
				'refund'             => 'Refund credits',
				'credit_adjust'      => 'Credit change (+ / -)',
				'credit_reason'      => 'Credit reason',
				'full_name'          => 'Full name',
				'birth_date'         => 'Birth date',
				'gender'             => 'Gender',
				'confirm_cancel'     => 'This booking will be cancelled and its slot released. Continue?',
				'confirm_delete_booking' => 'This booking will be permanently deleted. Continue?',
				'confirm_delete_member' => 'This member will be deleted. Upcoming active bookings will be cancelled and past records anonymised. Continue?',
				'conflict'           => 'Warning: this resource is already booked in the selected range!',
				'no_conflict'        => 'The selected range is available.',
				'checking'           => 'Checking…',
				'booking_updated'    => 'Booking updated and member notified.',
				'booking_cancelled'  => 'Booking cancelled and slot released.',
				'booking_deleted'    => 'Booking deleted.',
				'booking_created'    => 'Booking created.',
				'member_updated'     => 'Member details updated.',
				'member_deleted'     => 'Member deleted; past records anonymised.',
				'forbidden'          => 'Administrator permission is required.',
				'invalid'            => 'Invalid request. Please check the fields.',
				'no_items'           => 'No records found.',
				'deleted_member'     => 'Deleted Member',
			),
			'ar' => array(
				'menu_root'          => 'AKTİF SPOR',
				'panel'              => 'لوحة المدير',
				'account'            => 'حسابي الشخصي',
				'all_bookings'       => 'كل الحجوزات والأماكن',
				'saved_members'      => 'الأعضاء المسجلون',
				'manage'             => 'الإدارة',
				'challenges'         => 'التحديات',
				'bookings'           => 'إدارة الحجوزات',
				'members'            => 'إدارة الأعضاء',
				'notifications'      => 'الإشعارات',
				'admin_panel'        => 'لوحة تحكم المدير',
				'total'              => 'الإجمالي',
				'confirmed'          => 'مؤكد',
				'pending'            => 'قيد الانتظار',
				'completed'          => 'مكتمل',
				'cancelled'          => 'ملغي',
				'active'             => 'نشط',
				'suspended'          => 'معلّق',
				'passive'            => 'غير نشط',
				'registration_pending' => 'بانتظار الموافقة',
				'pt'                 => 'جلسة تدريب شخصي',
				'hall'               => 'حجز صالة',
				'member'             => 'عضو',
				'email'              => 'البريد الإلكتروني',
				'phone'              => 'الهاتف',
				'address'            => 'العنوان',
				'emergency'          => 'اتصال الطوارئ',
				'registered'         => 'تاريخ التسجيل',
				'bookings_count'     => 'الحجوزات',
				'credit_balance'     => 'الرصيد',
				'status'             => 'الحالة',
				'type'               => 'النوع',
				'resource'           => 'الصالة / المدرب',
				'trainer'            => 'المدرب',
				'start'              => 'البداية',
				'end'                => 'النهاية',
				'credits'            => 'الرصيد',
				'date_from'          => 'من تاريخ',
				'date_to'            => 'إلى تاريخ',
				'search'             => 'بحث (الاسم / البريد / رقم العضو)',
				'all'                => 'الكل',
				'filter'             => 'تصفية',
				'reset'              => 'إعادة تعيين',
				'actions'            => 'الإجراءات',
				'edit'               => 'تعديل',
				'cancel'             => 'إلغاء',
				'delete'             => 'حذف',
				'view_bookings'      => 'عرض حجوزاته',
				'new_booking'        => 'إنشاء حجز جديد',
				'save'               => 'حفظ التغييرات',
				'create'             => 'إنشاء حجز',
				'close'              => 'إغلاق',
				'date'               => 'التاريخ',
				'start_time'         => 'وقت البداية',
				'end_time'           => 'وقت النهاية',
				'credit_cost'        => 'تكلفة الرصيد',
				'admin_note'         => 'ملاحظة المدير',
				'note'               => 'ملاحظة',
				'duration'           => 'المدة (بالدقائق)',
				'pay_with_credits'   => 'الدفع بالرصيد',
				'refund'             => 'إعادة الرصيد',
				'credit_adjust'      => 'تعديل الرصيد (+ / -)',
				'credit_reason'      => 'سبب تعديل الرصيد',
				'full_name'          => 'الاسم الكامل',
				'birth_date'         => 'تاريخ الميلاد',
				'gender'             => 'الجنس',
				'confirm_cancel'     => 'سيتم إلغاء هذا الحجز وتحرير الوقت. هل تتابع؟',
				'confirm_delete_booking' => 'سيتم حذف هذا الحجز نهائيًا. هل تتابع؟',
				'confirm_delete_member' => 'سيتم حذف هذا العضو؛ ستُلغى حجوزاته القادمة وتُخفى سجلاته السابقة. هل تتابع؟',
				'conflict'           => 'تحذير: يوجد تعارض في هذا الوقت لهذا المورد!',
				'no_conflict'        => 'الوقت المختار متاح.',
				'checking'           => 'جارٍ التحقق…',
				'booking_updated'    => 'تم تحديث الحجز وإشعار العضو.',
				'booking_cancelled'  => 'تم إلغاء الحجز وتحرير الوقت.',
				'booking_deleted'    => 'تم حذف الحجز.',
				'booking_created'    => 'تم إنشاء الحجز.',
				'member_updated'     => 'تم تحديث بيانات العضو.',
				'member_deleted'     => 'تم حذف العضو وإخفاء سجلاته السابقة.',
				'forbidden'          => 'صلاحية المدير مطلوبة لهذا الإجراء.',
				'invalid'            => 'طلب غير صالح. يرجى التحقق من الحقول.',
				'no_items'           => 'لا توجد سجلات.',
				'deleted_member'     => 'عضو محذوف',
			),
		);
	}

	$lang = asam_language();

	return isset( $labels[ $lang ][ $key ] ) ? $labels[ $lang ][ $key ] : ( isset( $labels['tr'][ $key ] ) ? $labels['tr'][ $key ] : $key );
}

/**
 * Capability helper.
 *
 * @return bool
 */
function asam_can_manage() {
	return current_user_can( 'manage_options' );
}

/**
 * Hard guard for page rendering.
 */
function asam_require_manage() {
	if ( ! asam_can_manage() ) {
		wp_die( esc_html( asam_label( 'forbidden' ) ), '', array( 'response' => 403 ) );
	}
}

/**
 * Admin activity log table name.
 *
 * @return string
 */
function asam_log_table() {
	global $wpdb;

	return $wpdb->prefix . 'aktif_spor_admin_logs';
}

/**
 * Create the admin activity log table if missing (idempotent).
 */
function asam_install_log_table() {
	global $wpdb;

	$table = asam_log_table();

	if ( aktif_spor_core_table_exists( $table ) ) {
		return;
	}

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$sql = 'CREATE TABLE IF NOT EXISTS ' . $table . ' (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		actor_id bigint(20) unsigned NOT NULL DEFAULT 0,
		action varchar(60) NOT NULL DEFAULT "",
		object_type varchar(30) NOT NULL DEFAULT "",
		object_id bigint(20) unsigned NOT NULL DEFAULT 0,
		details text NOT NULL,
		created_at datetime NOT NULL DEFAULT "0000-00-00 00:00:00",
		PRIMARY KEY  (id),
		KEY actor_id (actor_id),
		KEY object_type (object_type, object_id)
	) ' . $wpdb->get_charset_collate() . ';';

	dbDelta( $sql );
	aktif_spor_core_flush_table_cache();
}
add_action( 'init', 'asam_install_log_table', 6 );

/**
 * Write an admin activity log row.
 *
 * @param string $action      Action key.
 * @param string $object_type booking|member.
 * @param int    $object_id   Object ID.
 * @param string $details     Human readable details.
 */
function asam_log( $action, $object_type, $object_id, $details = '' ) {
	global $wpdb;

	$wpdb->insert(
		asam_log_table(),
		array(
			'actor_id'    => get_current_user_id(),
			'action'      => sanitize_key( $action ),
			'object_type' => sanitize_key( $object_type ),
			'object_id'   => absint( $object_id ),
			'details'     => sanitize_text_field( (string) $details ),
			'created_at'  => current_time( 'mysql' ),
		),
		array( '%d', '%s', '%s', '%d', '%s', '%s' )
	);
}

/**
 * Register the AKTİF SPOR parent menu and its three subpages.
 */
function asam_register_admin_menu() {
	if ( ! asam_can_manage() ) {
		return;
	}

	add_menu_page(
		asam_label( 'menu_root' ),
		asam_label( 'menu_root' ),
		'manage_options',
		'aktif-spor',
		'asam_render_bookings_page',
		'dashicons-groups',
		30
	);

	add_submenu_page(
		'aktif-spor',
		asam_label( 'bookings' ),
		asam_label( 'bookings' ),
		'manage_options',
		'aktif-spor',
		'asam_render_bookings_page'
	);

	add_submenu_page(
		'aktif-spor',
		asam_label( 'members' ),
		asam_label( 'members' ),
		'manage_options',
		'aktif-spor-members',
		'asam_render_members_page'
	);

	$unread = function_exists( 'aktif_spor_core_unread_notifications_count' ) ? aktif_spor_core_unread_notifications_count( 0 ) : 0;
	$title  = asam_label( 'notifications' );
	if ( $unread > 0 ) {
		$title .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $unread . '</span></span>';
	}

	add_submenu_page(
		'aktif-spor',
		asam_label( 'notifications' ),
		$title,
		'manage_options',
		'aktif-spor-notifications',
		'aktif_spor_core_render_notifications_page'
	);

	add_submenu_page(
		'aktif-spor',
		asam_label( 'challenges' ),
		asam_label( 'challenges' ),
		'manage_options',
		'aktif-spor-challenges',
		'ascl_admin_page'
	);
}
add_action( 'admin_menu', 'asam_register_admin_menu', 20 );

/**
 * Shared localised data for management scripts (admin and front-end).
 *
 * @return array<string,mixed>
 */
function asam_js_data() {
	$halls    = function_exists( 'aktif_spor_core_get_booking_halls' ) ? aktif_spor_core_get_booking_halls() : array();
	$trainers = function_exists( 'aktif_spor_core_get_booking_trainers' ) ? aktif_spor_core_get_booking_trainers() : array();

	return array(
		'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
		'nonce'     => wp_create_nonce( 'asam_admin_action' ),
		'lang'      => asam_language(),
		'checking'  => asam_label( 'checking' ),
		'conflict'  => asam_label( 'conflict' ),
		'ok'        => asam_label( 'no_conflict' ),
		'confirmCancel' => asam_label( 'confirm_cancel' ),
		'confirmDeleteBooking' => asam_label( 'confirm_delete_booking' ),
		'confirmDeleteMember' => asam_label( 'confirm_delete_member' ),
		'halls'     => array_map(
			static function ( $p ) {
				return array( 'id' => (int) $p->ID, 'title' => get_the_title( $p ) );
			},
			(array) $halls
		),
		'trainers'  => array_map(
			static function ( $p ) {
				return array( 'id' => (int) $p->ID, 'title' => get_the_title( $p ) );
			},
			(array) $trainers
		),
	);
}

/**
 * Enqueue admin assets on the three management pages only.
 *
 * @param string $hook_suffix Current admin page hook.
 */
function asam_enqueue_admin_assets( $hook_suffix ) {
	$pages = array(
		'toplevel_page_aktif-spor',
		'aktif-spor_page_aktif-spor-members',
		'aktif-spor_page_aktif-spor-notifications',
	);

	if ( ! in_array( $hook_suffix, $pages, true ) ) {
		return;
	}

	wp_enqueue_style(
		'asam-admin',
		plugins_url( 'assets/css/admin-management.css', AKTIF_SPOR_CORE_PLUGIN_FILE ),
		array(),
		aktif_spor_core_asset_version( 'assets/css/admin-management.css' )
	);

	wp_enqueue_script(
		'asam-admin',
		plugins_url( 'assets/js/admin-management.js', AKTIF_SPOR_CORE_PLUGIN_FILE ),
		array(),
		aktif_spor_core_asset_version( 'assets/js/admin-management.js' ),
		true
	);

	wp_localize_script( 'asam-admin', 'asamData', asam_js_data() );
}
add_action( 'admin_enqueue_scripts', 'asam_enqueue_admin_assets' );

/**
 * Enqueue front-end management assets for administrators on membership pages.
 */
function asam_enqueue_front_assets() {
	if ( ! asam_can_manage() || ! is_singular() ) {
		return;
	}

	$post = get_post();

	if ( ! $post || ! has_shortcode( (string) $post->post_content, 'aktif_spor_membership_area' ) ) {
		return;
	}

	wp_enqueue_style(
		'asam-front',
		plugins_url( 'assets/css/admin-frontend.css', AKTIF_SPOR_CORE_PLUGIN_FILE ),
		array(),
		aktif_spor_core_asset_version( 'assets/css/admin-frontend.css' )
	);

	wp_enqueue_script(
		'asam-admin',
		plugins_url( 'assets/js/admin-management.js', AKTIF_SPOR_CORE_PLUGIN_FILE ),
		array(),
		aktif_spor_core_asset_version( 'assets/js/admin-management.js' ),
		true
	);

	wp_enqueue_script(
		'asam-front',
		plugins_url( 'assets/js/admin-frontend.js', AKTIF_SPOR_CORE_PLUGIN_FILE ),
		array( 'asam-admin' ),
		aktif_spor_core_asset_version( 'assets/js/admin-frontend.js' ),
		true
	);

	wp_localize_script( 'asam-admin', 'asamData', asam_js_data() );
}
add_action( 'wp_enqueue_scripts', 'asam_enqueue_front_assets', 20 );

/**
 * Handle plain POST submissions from the front-end before template output.
 */
function asam_maybe_handle_front_post() {
	if ( is_singular() && asam_can_manage() ) {
		asam_handle_front_post();
	}
}
add_action( 'template_redirect', 'asam_maybe_handle_front_post' );

/**
 * Status label with admin translations.
 *
 * @param string $status Status key.
 * @return string
 */
function asam_booking_status_label( $status ) {
	$map = array(
		'pending'   => 'pending',
		'confirmed' => 'confirmed',
		'completed' => 'completed',
		'cancelled' => 'cancelled',
	);
	$key = isset( $map[ (string) $status ] ) ? $map[ (string) $status ] : (string) $status;

	return asam_label( $key );
}

/**
 * Member status label with admin translations.
 *
 * @param string $status Member status key.
 * @return string
 */
function asam_member_status_label( $status ) {
	$map = array(
		'active'    => 'active',
		'suspended' => 'suspended',
		'pending'   => 'registration_pending',
		'passive'   => 'passive',
		'cancelled' => 'cancelled',
	);
	$key = isset( $map[ (string) $status ] ) ? $map[ (string) $status ] : (string) $status;

	return asam_label( $key );
}

/**
 * Display name for a booking's user, including anonymised deleted members.
 *
 * @param int    $user_id WordPress user ID.
 * @param object $row     Booking row (may contain full_name).
 * @return string
 */
function asam_member_display_name( $user_id, $row = null ) {
	$user_id = absint( $user_id );
	$user    = $user_id ? get_userdata( $user_id ) : false;

	if ( $user ) {
		return $user->display_name ? $user->display_name : $user->user_login;
	}

	if ( $row && ! empty( $row->full_name ) ) {
		return (string) $row->full_name;
	}

	return asam_label( 'deleted_member' ) . ' #' . $user_id;
}

/**
 * Find a conflicting booking for a resource, excluding one record.
 *
 * @param string $type        Booking type.
 * @param int    $resource_id Trainer/hall ID.
 * @param string $start       Start datetime.
 * @param string $end         End datetime.
 * @param int    $exclude_id  Booking ID to ignore.
 * @return int Conflicting booking ID, 0 when free.
 */
function asam_find_conflict( $type, $resource_id, $start, $end, $exclude_id = 0 ) {
	global $wpdb;

	if ( ! in_array( $type, array( 'pt', 'hall' ), true ) ) {
		return 0;
	}

	$table   = aktif_spor_core_bookings_table();
	$is_pt   = 'pt' === $type;
	$sql     = $wpdb->prepare(
		"SELECT id FROM {$table} WHERE booking_type = %s AND trainer_id = %d AND hall_id = %d AND status <> %s AND start_datetime < %s AND end_datetime > %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$type,
		$is_pt ? absint( $resource_id ) : 0,
		$is_pt ? 0 : absint( $resource_id ),
		'cancelled',
		$end,
		$start
	);

	if ( $exclude_id ) {
		$sql .= $wpdb->prepare( ' AND id <> %d', absint( $exclude_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	$sql .= ' ORDER BY id ASC LIMIT 1';

	return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}

/**
 * Build a datetime range from validated date/time fields.
 *
 * @param string $date       Y-m-d.
 * @param string $start_time H:i.
 * @param string $end_time   H:i.
 * @return array{0:string,1:string}|WP_Error
 */
function asam_build_range( $date, $start_time, $end_time ) {
	if ( ! aktif_spor_core_is_valid_booking_date( $date ) || ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $start_time ) || ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', (string) $end_time ) ) {
		return new WP_Error( 'asam_invalid', asam_label( 'invalid' ) );
	}

	$start = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $start_time );
	$end   = DateTimeImmutable::createFromFormat( '!Y-m-d H:i', $date . ' ' . $end_time );

	if ( ! $start || ! $end || $end <= $start ) {
		return new WP_Error( 'asam_invalid', asam_label( 'invalid' ) );
	}

	$duration = (int) round( ( $end->getTimestamp() - $start->getTimestamp() ) / 60 );

	if ( $duration > aktif_spor_core_booking_max_hours() * 60 ) {
		return new WP_Error( 'asam_invalid', asam_label( 'invalid' ) );
	}

	return array( $start->format( 'Y-m-d H:i:s' ), $end->format( 'Y-m-d H:i:s' ), $duration );
}

/**
 * Update any booking field as an administrator.
 *
 * @param array<string,mixed> $args Booking fields.
 * @return int|WP_Error Booking ID or error.
 */
function asam_update_booking( $args ) {
	global $wpdb;

	$args = wp_parse_args(
		$args,
		array(
			'booking_id'   => 0,
			'booking_type' => '',
			'resource_id'  => 0,
			'date'         => '',
			'start_time'   => '',
			'end_time'     => '',
			'status'       => '',
			'credits_used' => null,
			'note'         => '',
			'admin_note'   => '',
		)
	);

	$booking_id = absint( $args['booking_id'] );
	$booking    = $booking_id ? aktif_spor_core_get_booking( $booking_id ) : null;

	if ( ! $booking ) {
		return new WP_Error( 'asam_not_found', asam_label( 'invalid' ) );
	}

	$type = sanitize_key( (string) $args['booking_type'] );

	if ( ! in_array( $type, aktif_spor_core_booking_supported_types(), true ) ) {
		return new WP_Error( 'asam_type', asam_label( 'invalid' ) );
	}

	$resource = aktif_spor_core_get_booking_resource( $type, $args['resource_id'] );

	if ( ! $resource ) {
		return new WP_Error( 'asam_resource', asam_label( 'invalid' ) );
	}

	$range = asam_build_range( (string) $args['date'], (string) $args['start_time'], (string) $args['end_time'] );

	if ( is_wp_error( $range ) ) {
		return $range;
	}

	list( $start, $end, $duration ) = $range;

	if ( ! aktif_spor_core_booking_interval_within_opening_hours( (string) $args['date'], (string) $args['start_time'], $duration ) ) {
		return new WP_Error( 'asam_hours', asam_label( 'invalid' ) );
	}

	$status = sanitize_key( (string) $args['status'] );

	if ( ! array_key_exists( $status, aktif_spor_core_get_booking_statuses() ) ) {
		return new WP_Error( 'asam_status', asam_label( 'invalid' ) );
	}

	$conflict = asam_find_conflict( $type, (int) $resource->ID, $start, $end, $booking_id );

	if ( $conflict ) {
		return new WP_Error( 'asam_conflict', asam_label( 'conflict' ) );
	}

	$taken = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->prepare(
			"SELECT id FROM " . aktif_spor_core_bookings_table() . " WHERE active_slot = %s AND id <> %d AND status <> %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$start,
			$booking_id,
			'cancelled'
		)
	);

	if ( $taken ) {
		return new WP_Error( 'asam_conflict', asam_label( 'conflict' ) );
	}

	$data = array(
		'booking_type'   => $type,
		'trainer_id'     => 'pt' === $type ? (int) $resource->ID : 0,
		'hall_id'        => 'hall' === $type ? (int) $resource->ID : 0,
		'start_datetime' => $start,
		'end_datetime'   => $end,
		'active_slot'    => 'cancelled' === $status ? null : $start,
		'status'         => $status,
		'updated_at'     => current_time( 'mysql' ),
	);

	if ( null !== $args['credits_used'] ) {
		$data['credits_used'] = max( 0, absint( $args['credits_used'] ) );
	}

	$note = sanitize_textarea_field( (string) $args['note'] );

	if ( '' !== trim( (string) $args['admin_note'] ) ) {
		$note = $note . "\n" . '[Yönetici] ' . sanitize_textarea_field( (string) $args['admin_note'] );
	}

	$data['note'] = function_exists( 'mb_substr' ) ? mb_substr( $note, 0, 500 ) : substr( $note, 0, 500 );

	$updated = $wpdb->update( aktif_spor_core_bookings_table(), $data, array( 'id' => $booking_id ) );

	if ( false === $updated ) {
		return new WP_Error( 'asam_update_failed', asam_label( 'invalid' ) );
	}

	$old_start = (string) $booking->start_datetime;
	$old_status = (string) $booking->status;

	if ( $old_start !== $start ) {
		do_action( 'aktif_spor_core_booking_rescheduled', $booking_id, (int) $booking->user_id, $old_start, $start );
	}

	if ( $old_status !== $status ) {
		do_action( 'aktif_spor_core_booking_status_changed', $booking_id, $status, $old_status );
	}

	aktif_spor_core_create_notification(
		(int) $booking->user_id,
		'admin_booking_updated',
		$booking_id,
		sprintf( 'Yönetici rezervasyonunuzu güncelledi: %s · %s', $start, asam_booking_status_label( $status ) )
	);

	if ( (int) $booking->user_id ) {
		$member = get_userdata( (int) $booking->user_id );
		if ( $member ) {
			aktif_spor_core_send_email( $member->user_email, 'Rezervasyon Güncellendi - AKTİF SPOR', sprintf( 'Merhaba, yönetici rezervasyonunuzu güncelledi: %s · %s', $start, asam_booking_status_label( $status ) ) );
		}
	}

	asam_log( 'booking_updated', 'booking', $booking_id, sprintf( '%s -> %s / %s', $old_start, $start, $status ) );

	return $booking_id;
}

/**
 * Cancel a booking as an administrator and optionally refund credits.
 *
 * @param int    $booking_id Booking ID.
 * @param string $admin_note Reason note.
 * @param bool   $refund     Refund recorded credits.
 * @return true|WP_Error
 */
function asam_cancel_booking( $booking_id, $admin_note = '', $refund = false ) {
	global $wpdb;

	$booking_id = absint( $booking_id );
	$booking    = $booking_id ? aktif_spor_core_get_booking( $booking_id ) : null;

	if ( ! $booking ) {
		return new WP_Error( 'asam_not_found', asam_label( 'invalid' ) );
	}

	if ( 'cancelled' === (string) $booking->status ) {
		return true;
	}

	$result = aktif_spor_core_update_booking_status( $booking_id, 'cancelled' );

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$user_id = (int) $booking->user_id;
	$credits = (int) $booking->credits_used;

	if ( $refund && $credits > 0 && $user_id ) {
		aktif_spor_core_adjust_member_credits( $user_id, $credits, sprintf( 'Yönetici iadesi (rezervasyon #%d)', $booking_id ) );
	}

	if ( '' !== trim( (string) $admin_note ) && $user_id ) {
		aktif_spor_core_create_notification( $user_id, 'admin_booking_cancelled', $booking_id, 'Yönetici notu: ' . sanitize_text_field( (string) $admin_note ) );
	}

	asam_log( 'booking_cancelled', 'booking', $booking_id, sprintf( 'refund=%d note=%s', $refund ? 1 : 0, sanitize_text_field( (string) $admin_note ) ) );

	return true;
}

/**
 * Permanently delete a single booking (admin only).
 *
 * @param int $booking_id Booking ID.
 * @return true|WP_Error
 */
function asam_delete_booking( $booking_id ) {
	global $wpdb;

	$booking_id = absint( $booking_id );

	if ( ! $booking_id ) {
		return new WP_Error( 'asam_not_found', asam_label( 'invalid' ) );
	}

	$deleted = $wpdb->delete( aktif_spor_core_bookings_table(), array( 'id' => $booking_id ), array( '%d' ) );

	if ( false === $deleted ) {
		return new WP_Error( 'asam_delete_failed', asam_label( 'invalid' ) );
	}

	asam_log( 'booking_deleted', 'booking', $booking_id, '' );

	return true;
}

/**
 * Create a booking on behalf of a member (admin only).
 *
 * @param array<string,mixed> $args Booking fields.
 * @return int|WP_Error
 */
function asam_create_booking( $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'user_id'           => 0,
			'booking_type'      => 'pt',
			'resource_id'       => 0,
			'date'              => '',
			'start_time'        => '',
			'duration_minutes'  => 60,
			'pay_with_credits'  => false,
			'note'              => '',
			'admin_note'        => '',
		)
	);

	$user_id = absint( $args['user_id'] );

	if ( ! $user_id || ! get_userdata( $user_id ) ) {
		return new WP_Error( 'asam_user', asam_label( 'invalid' ) );
	}

	if ( ! aktif_spor_core_ensure_member( $user_id ) ) {
		return new WP_Error( 'asam_member', asam_label( 'invalid' ) );
	}

	$note = (string) $args['note'];
	if ( '' !== trim( (string) $args['admin_note'] ) ) {
		$note .= "\n[Yönetici] " . sanitize_textarea_field( (string) $args['admin_note'] );
	}

	$result = aktif_spor_core_create_booking(
		array(
			'user_id'          => $user_id,
			'booking_type'     => sanitize_key( (string) $args['booking_type'] ),
			'resource_id'      => absint( $args['resource_id'] ),
			'date'             => (string) $args['date'],
			'start_time'       => (string) $args['start_time'],
			'duration_minutes' => absint( $args['duration_minutes'] ),
			'referee_count'    => 0,
			'note'             => $note,
			'pay_with_credits' => (bool) $args['pay_with_credits'],
		)
	);

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	asam_log( 'booking_created', 'booking', (int) $result, sprintf( 'admin created for user #%d', $user_id ) );

	return (int) $result;
}

/**
 * Update a member profile, status and credit balance as an administrator.
 *
 * @param array<string,mixed> $args Member fields.
 * @return true|WP_Error
 */
function asam_update_member( $args ) {
	$args = wp_parse_args(
		$args,
		array(
			'member_id'       => 0,
			'full_name'       => '',
			'phone'           => '',
			'birth_date'      => '',
			'gender'          => '',
			'emergency_contact' => '',
			'address'         => '',
			'status'          => '',
			'credit_amount'   => 0,
			'credit_reason'   => '',
		)
	);

	$member_id = absint( $args['member_id'] );
	$member    = $member_id ? aktif_spor_core_get_member_by_id( $member_id ) : null;

	if ( ! $member ) {
		return new WP_Error( 'asam_not_found', asam_label( 'invalid' ) );
	}

	$user_id = (int) $member->user_id;
	$status  = sanitize_key( (string) $args['status'] );

	if ( ! aktif_spor_core_is_valid_member_status( $status ) ) {
		return new WP_Error( 'asam_status', asam_label( 'invalid' ) );
	}

	$profile = array(
		'full_name'         => sanitize_text_field( (string) $args['full_name'] ),
		'phone'             => sanitize_text_field( (string) $args['phone'] ),
		'birth_date'        => aktif_spor_core_sanitize_birth_date( $args['birth_date'] ),
		'gender'            => sanitize_key( (string) $args['gender'] ),
		'emergency_contact' => sanitize_text_field( (string) $args['emergency_contact'] ),
		'address'           => sanitize_text_field( (string) $args['address'] ),
	);

	if ( $user_id ) {
		$updated = aktif_spor_core_update_member_profile( $user_id, $profile );
		if ( is_wp_error( $updated ) ) {
			return $updated;
		}
	}

	$updated = aktif_spor_core_update_member( $member_id, array( 'status' => $status ) );

	if ( is_wp_error( $updated ) ) {
		return $updated;
	}

	$amount = (int) $args['credit_amount'];

	if ( 0 !== $amount ) {
		$reason = sanitize_text_field( (string) $args['credit_reason'] );

		if ( '' === $reason ) {
			return new WP_Error( 'asam_reason', asam_label( 'invalid' ) );
		}

		$balance = aktif_spor_core_adjust_member_credits( $user_id, $amount, $reason );

		if ( is_wp_error( $balance ) ) {
			return $balance;
		}
	}

	if ( $user_id ) {
		aktif_spor_core_create_notification( $user_id, 'admin_member_updated', $member_id, 'Yönetici üyelik bilgilerinizi güncelledi.' );
	}

	asam_log( 'member_updated', 'member', $member_id, sprintf( 'status=%s credit=%d', $status, $amount ) );

	return true;
}

/**
 * Delete a member account with anonymised history and slot release.
 *
 * Safety: administrators cannot delete their own account. Upcoming active
 * bookings are cancelled so their slots become available immediately; past
 * bookings and the credit ledger stay in place under an anonymised name.
 *
 * @param int $member_id Member record ID.
 * @return array|WP_Error {cancelled:int} or error.
 */
function asam_delete_member( $member_id ) {
	global $wpdb;

	$member_id = absint( $member_id );
	$member    = $member_id ? aktif_spor_core_get_member_by_id( $member_id ) : null;

	if ( ! $member ) {
		return new WP_Error( 'asam_not_found', asam_label( 'invalid' ) );
	}

	$user_id = (int) $member->user_id;

	if ( $user_id && $user_id === get_current_user_id() ) {
		return new WP_Error( 'asam_self', asam_label( 'invalid' ) );
	}

	$table  = aktif_spor_core_bookings_table();
	$now    = current_time( 'mysql' );
	$future = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->prepare(
			"SELECT id FROM {$table} WHERE user_id = %d AND status IN (%s,%s) AND start_datetime > %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$user_id,
			'pending',
			'confirmed',
			$now
		)
	);

	$cancelled = 0;
	foreach ( (array) $future as $booking_id ) {
		$result = aktif_spor_core_update_booking_status( (int) $booking_id, 'cancelled' );
		if ( ! is_wp_error( $result ) ) {
			++$cancelled;
		}
	}

	$anonymised = asam_label( 'deleted_member' ) . ' #' . $user_id;
	$wpdb->update(
		aktif_spor_core_members_table(),
		array(
			'full_name'         => $anonymised,
			'membership_no'     => 'SIL-' . $member_id,
			'phone'             => '',
			'birth_date'        => '',
			'gender'            => '',
			'emergency_contact' => '',
			'address'           => '',
			'status'            => 'cancelled',
			'updated_at'        => $now,
		),
		array( 'id' => $member_id )
	);

	if ( $user_id ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';

		// The core plugin deletes the member row on `deleted_user`; keep our
		// anonymised audit record by suspending that hook for this one call.
		remove_action( 'deleted_user', 'aktif_spor_core_delete_member_for_user', 10 );
		wp_delete_user( $user_id );
		add_action( 'deleted_user', 'aktif_spor_core_delete_member_for_user', 10 );
	}

	asam_log( 'member_deleted', 'member', $member_id, sprintf( 'user=%d cancelled_bookings=%d', $user_id, $cancelled ) );

	return array( 'cancelled' => $cancelled );
}

/**
 * All bookings with optional filters.
 *
 * @param array<string,mixed> $filters Filters.
 * @return array<int,object> Rows.
 */
function asam_get_bookings( $filters = array() ) {
	global $wpdb;

	$filters = wp_parse_args(
		$filters,
		array(
			'status'   => '',
			'type'     => '',
			'resource' => '',
			'from'     => '',
			'to'       => '',
			'search'   => '',
			'user_id'  => 0,
		)
	);

	$bookings = aktif_spor_core_bookings_table();
	$members  = aktif_spor_core_members_table();
	$users    = $wpdb->users;

	$where  = array( '1=1' );
	$params = array();

	if ( '' !== (string) $filters['status'] ) {
		$where[]  = 'b.status = %s';
		$params[] = sanitize_key( (string) $filters['status'] );
	}

	if ( '' !== (string) $filters['type'] ) {
		$where[]  = 'b.booking_type = %s';
		$params[] = sanitize_key( (string) $filters['type'] );
	}

	$resource = absint( $filters['resource'] );

	if ( $resource ) {
		$where[]  = '(b.hall_id = %d OR b.trainer_id = %d)';
		$params[] = $resource;
		$params[] = $resource;
	}

	if ( aktif_spor_core_is_valid_booking_date( (string) $filters['from'] ) ) {
		$where[]  = 'b.start_datetime >= %s';
		$params[] = (string) $filters['from'] . ' 00:00:00';
	}

	if ( aktif_spor_core_is_valid_booking_date( (string) $filters['to'] ) ) {
		$where[]  = 'b.start_datetime <= %s';
		$params[] = (string) $filters['to'] . ' 23:59:59';
	}

	$user_id = absint( $filters['user_id'] );
	if ( $user_id ) {
		$where[]  = 'b.user_id = %d';
		$params[] = $user_id;
	}

	$search = trim( (string) $filters['search'] );

	if ( '' !== $search ) {
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$where[]  = '(u.display_name LIKE %s OR u.user_email LIKE %s OR m.full_name LIKE %s OR m.membership_no LIKE %s)';
		$params[] = $like;
		$params[] = $like;
		$params[] = $like;
		$params[] = $like;
	}

	$sql = "SELECT b.*, u.display_name AS wp_name, u.user_email, m.full_name AS member_name, m.membership_no,
		COALESCE(NULLIF(h.post_title, ''), NULLIF(t.post_title, ''), '') AS resource_title
		FROM {$bookings} b
		LEFT JOIN {$users} u ON u.ID = b.user_id
		LEFT JOIN {$members} m ON m.user_id = b.user_id
		LEFT JOIN {$wpdb->posts} h ON h.ID = b.hall_id
		LEFT JOIN {$wpdb->posts} t ON t.ID = b.trainer_id
		WHERE " . implode( ' AND ', $where ) . ' ORDER BY b.start_datetime DESC LIMIT 500'; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$rows = empty( $params )
		? $wpdb->get_results( $sql ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		: $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

	return is_array( $rows ) ? $rows : array();
}

/**
 * All registered members with counts and balances.
 *
 * @param array<string,mixed> $filters Filters.
 * @return array<int,object> Rows.
 */
function asam_get_members( $filters = array() ) {
	global $wpdb;

	$filters = wp_parse_args(
		$filters,
		array(
			'status' => '',
			'search' => '',
		)
	);

	$members  = aktif_spor_core_members_table();
	$users    = $wpdb->users;
	$bookings = aktif_spor_core_bookings_table();

	$where  = array( '1=1' );
	$params = array();

	if ( '' !== (string) $filters['status'] ) {
		$where[]  = 'm.status = %s';
		$params[] = sanitize_key( (string) $filters['status'] );
	}

	$search = trim( (string) $filters['search'] );

	if ( '' !== $search ) {
		$like     = '%' . $wpdb->esc_like( $search ) . '%';
		$where[]  = '(m.full_name LIKE %s OR u.user_email LIKE %s OR m.phone LIKE %s OR m.membership_no LIKE %s)';
		$params[] = $like;
		$params[] = $like;
		$params[] = $like;
		$params[] = $like;
	}

	$sql = "SELECT m.*, u.user_email, u.display_name AS wp_name, u.user_registered,
		(SELECT COUNT(*) FROM {$bookings} b WHERE b.user_id = m.user_id) AS bookings_count
		FROM {$members} m LEFT JOIN {$users} u ON u.ID = m.user_id
		WHERE " . implode( ' AND ', $where ) . ' ORDER BY m.id DESC LIMIT 500'; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$rows = empty( $params )
		? $wpdb->get_results( $sql ) // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		: $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

	return is_array( $rows ) ? $rows : array();
}

/**
 * Parse the current filter values from $_GET.
 *
 * @return array<string,mixed>
 */
function asam_get_filters() {
	return array(
		'status'   => isset( $_GET['asam_status'] ) ? sanitize_key( wp_unslash( $_GET['asam_status'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'type'     => isset( $_GET['asam_type'] ) ? sanitize_key( wp_unslash( $_GET['asam_type'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'resource' => isset( $_GET['asam_resource'] ) ? absint( $_GET['asam_resource'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'from'     => isset( $_GET['asam_from'] ) ? sanitize_text_field( wp_unslash( $_GET['asam_from'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'to'       => isset( $_GET['asam_to'] ) ? sanitize_text_field( wp_unslash( $_GET['asam_to'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'search'   => isset( $_GET['asam_search'] ) ? sanitize_text_field( wp_unslash( $_GET['asam_search'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		'user_id'  => isset( $_GET['asam_user_id'] ) ? absint( $_GET['asam_user_id'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	);
}

/**
 * Display and process a queued notice.
 */
function asam_show_notice() {
	$notice = isset( $_GET['asam_notice'] ) ? sanitize_key( wp_unslash( $_GET['asam_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( '' === $notice ) {
		return;
	}

	$label = asam_label( $notice );

	if ( 'error' === $notice ) {
		$label = asam_label( 'invalid' );
	}

	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $label ) . '</p></div>';
}

/**
 * Redirect back to the current management page with a notice.
 *
 * @param string $notice Notice key.
 * @param string $page   Page slug.
 */
function asam_redirect_with_notice( $notice, $page = 'aktif-spor' ) {
	$url = add_query_arg(
		array(
			'page'        => $page,
			'asam_notice' => $notice,
		),
		admin_url( 'admin.php' )
	);

	wp_safe_redirect( $url );
	exit;
}

/**
 * Booking fields shared by the admin POST and AJAX endpoints.
 *
 * @param string $action Action key.
 * @return array<string,mixed>
 */
function asam_booking_post_args( $action ) {
	if ( 'create' === $action ) {
		return array(
			'user_id'          => isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'booking_type'     => isset( $_POST['new_booking_type'] ) ? wp_unslash( $_POST['new_booking_type'] ) : ( isset( $_POST['booking_type'] ) ? wp_unslash( $_POST['booking_type'] ) : 'pt' ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'resource_id'      => isset( $_POST['new_resource_id'] ) ? absint( $_POST['new_resource_id'] ) : ( isset( $_POST['resource_id'] ) ? absint( $_POST['resource_id'] ) : 0 ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'date'             => isset( $_POST['new_date'] ) ? wp_unslash( $_POST['new_date'] ) : ( isset( $_POST['booking_date'] ) ? wp_unslash( $_POST['booking_date'] ) : '' ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'start_time'       => isset( $_POST['new_start_time'] ) ? wp_unslash( $_POST['new_start_time'] ) : ( isset( $_POST['start_time'] ) ? wp_unslash( $_POST['start_time'] ) : '' ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'duration_minutes' => isset( $_POST['new_duration'] ) ? absint( $_POST['new_duration'] ) : 60, // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'pay_with_credits' => ! empty( $_POST['pay_with_credits'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'note'             => isset( $_POST['new_note'] ) ? wp_unslash( $_POST['new_note'] ) : ( isset( $_POST['booking_note'] ) ? wp_unslash( $_POST['booking_note'] ) : '' ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			'admin_note'       => isset( $_POST['admin_note'] ) ? wp_unslash( $_POST['admin_note'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		);
	}

	return array(
		'booking_id'   => isset( $_POST['booking_id'] ) ? absint( $_POST['booking_id'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'booking_type' => isset( $_POST['booking_type'] ) ? wp_unslash( $_POST['booking_type'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'resource_id'  => isset( $_POST['resource_id'] ) ? absint( $_POST['resource_id'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'date'         => isset( $_POST['booking_date'] ) ? wp_unslash( $_POST['booking_date'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'start_time'   => isset( $_POST['start_time'] ) ? wp_unslash( $_POST['start_time'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'end_time'     => isset( $_POST['end_time'] ) ? wp_unslash( $_POST['end_time'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'status'       => isset( $_POST['booking_status'] ) ? wp_unslash( $_POST['booking_status'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'credits_used' => isset( $_POST['credits_used'] ) ? absint( $_POST['credits_used'] ) : null, // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'note'         => isset( $_POST['booking_note'] ) ? wp_unslash( $_POST['booking_note'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'admin_note'   => isset( $_POST['admin_note'] ) ? wp_unslash( $_POST['admin_note'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
	);
}

/**
 * Member fields shared by the admin POST and AJAX endpoints.
 *
 * @return array<string,mixed>
 */
function asam_member_post_args() {
	return array(
		'member_id'         => isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'full_name'         => isset( $_POST['full_name'] ) ? wp_unslash( $_POST['full_name'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'phone'             => isset( $_POST['phone'] ) ? wp_unslash( $_POST['phone'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'birth_date'        => isset( $_POST['birth_date'] ) ? wp_unslash( $_POST['birth_date'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'gender'            => isset( $_POST['gender'] ) ? wp_unslash( $_POST['gender'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'emergency_contact' => isset( $_POST['emergency_contact'] ) ? wp_unslash( $_POST['emergency_contact'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'address'           => isset( $_POST['address'] ) ? wp_unslash( $_POST['address'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'status'            => isset( $_POST['member_status'] ) ? wp_unslash( $_POST['member_status'] ) : 'active', // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'credit_amount'     => isset( $_POST['credit_amount'] ) ? (int) $_POST['credit_amount'] : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
		'credit_reason'     => isset( $_POST['credit_reason'] ) ? wp_unslash( $_POST['credit_reason'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
	);
}

/**
 * Run a booking action after capability and nonce checks.
 *
 * @return string Notice key, or empty string when no action was submitted.
 */
function asam_run_booking_action() {
	if ( empty( $_POST['asam_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return '';
	}

	asam_require_manage();
	check_admin_referer( 'asam_booking_action' );

	$action = sanitize_key( wp_unslash( $_POST['asam_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$notice = 'error';

	if ( 'update' === $action ) {
		$result = asam_update_booking( asam_booking_post_args( $action ) );
		$notice = is_wp_error( $result ) ? 'error' : 'booking_updated';
	} elseif ( 'cancel' === $action ) {
		$result = asam_cancel_booking(
			isset( $_POST['booking_id'] ) ? absint( $_POST['booking_id'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Missing
			isset( $_POST['admin_note'] ) ? wp_unslash( $_POST['admin_note'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing
			! empty( $_POST['refund'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
		);
		$notice = is_wp_error( $result ) ? 'error' : 'booking_cancelled';
	} elseif ( 'delete' === $action ) {
		$result = asam_delete_booking( isset( $_POST['booking_id'] ) ? absint( $_POST['booking_id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$notice = is_wp_error( $result ) ? 'error' : 'booking_deleted';
	} elseif ( 'create' === $action ) {
		$result = asam_create_booking( asam_booking_post_args( $action ) );
		$notice = is_wp_error( $result ) ? 'error' : 'booking_created';
	}

	return $notice;
}

/**
 * Run a member action after capability and nonce checks.
 *
 * @return string Notice key, or empty string when no action was submitted.
 */
function asam_run_member_action() {
	if ( empty( $_POST['asam_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return '';
	}

	asam_require_manage();
	check_admin_referer( 'asam_member_action' );

	$action = sanitize_key( wp_unslash( $_POST['asam_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$notice = 'error';

	if ( 'update' === $action ) {
		$result = asam_update_member( asam_member_post_args() );
		$notice = is_wp_error( $result ) ? 'error' : 'member_updated';
	} elseif ( 'delete' === $action ) {
		$result = asam_delete_member( isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$notice = is_wp_error( $result ) ? 'error' : 'member_deleted';
	}

	return $notice;
}

/**
 * Handle booking-page POST actions in wp-admin.
 */
function asam_handle_booking_post() {
	$notice = asam_run_booking_action();

	if ( '' !== $notice ) {
		asam_redirect_with_notice( $notice, 'aktif-spor' );
	}
}

/**
 * Handle member-page POST actions in wp-admin.
 */
function asam_handle_member_post() {
	$notice = asam_run_member_action();

	if ( '' !== $notice ) {
		asam_redirect_with_notice( $notice, 'aktif-spor-members' );
	}
}

/**
 * Handle plain (non-AJAX) POST actions from the front-end panel.
 */
function asam_handle_front_post() {
	if ( empty( $_POST['asam_action'] ) || empty( $_POST['asam_scope'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}

	$scope  = sanitize_key( wp_unslash( $_POST['asam_scope'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$notice = 'member' === $scope ? asam_run_member_action() : asam_run_booking_action();

	if ( '' === $notice ) {
		return;
	}

	$url = function_exists( 'aktif_spor_core_get_current_url' ) ? aktif_spor_core_get_current_url() : home_url( '/' );
	$url = remove_query_arg( 'asam_notice', $url );

	wp_safe_redirect( add_query_arg( 'asam_notice', $notice, $url ) );
	exit;
}

/**
 * Render the booking management dashboard in wp-admin.
 */
function asam_render_bookings_page() {
	asam_require_manage();
	asam_handle_booking_post();
	asam_show_notice();

	echo '<div class="wrap asam-wrap" dir="' . ( 'ar' === asam_language() ? 'rtl' : 'ltr' ) . '">';
	echo '<h1>' . esc_html( asam_label( 'bookings' ) ) . '</h1>';
	asam_render_bookings_ui( 'admin' );
	echo '</div>';
}

/**
 * Render the shared bookings UI (admin or front-end context).
 *
 * @param string $context     'admin' or 'front'.
 * @param string $form_action Front-end form action URL.
 */
function asam_render_bookings_ui( $context = 'admin', $form_action = '' ) {
	$front      = 'front' === $context;
	$form_attr  = $front ? ' action="' . esc_url( $form_action ) . '"' : '';
	$ajax_class = $front ? ' asam-front-ajax' : '';
	$table_class = $front ? 'asam-front-table asam-table' : 'wp-list-table widefat fixed striped asam-table';
	$reset_url  = $front
		? add_query_arg( array( 'asam_view' => 'panel', 'asam_front_tab' => 'bookings' ), $form_action )
		: admin_url( 'admin.php?page=aktif-spor' );

	$filters = asam_get_filters();
	$rows    = asam_get_bookings( $filters );

	$counters = array(
		'total'     => count( $rows ),
		'confirmed' => 0,
		'pending'   => 0,
		'cancelled' => 0,
	);

	foreach ( $rows as $row ) {
		if ( isset( $counters[ (string) $row->status ] ) ) {
			++$counters[ (string) $row->status ];
		}
	}

	$members = asam_get_members();
	$halls   = function_exists( 'aktif_spor_core_get_booking_halls' ) ? aktif_spor_core_get_booking_halls() : array();
	$trainers = function_exists( 'aktif_spor_core_get_booking_trainers' ) ? aktif_spor_core_get_booking_trainers() : array();

	?>
	<div class="asam-section" dir="<?php echo 'ar' === asam_language() ? 'rtl' : 'ltr'; ?>">
		<h2 class="asam-section-title"><?php echo esc_html( asam_label( 'all_bookings' ) ); ?></h2>

		<div class="asam-counters">
			<?php foreach ( $counters as $key => $value ) : ?>
				<div class="asam-counter asam-counter--<?php echo esc_attr( $key ); ?>">
					<span class="asam-counter-label"><?php echo esc_html( asam_label( $key ) ); ?></span>
					<strong class="asam-counter-value"><?php echo esc_html( (string) $value ); ?></strong>
				</div>
			<?php endforeach; ?>
		</div>

		<form class="asam-filters" method="get"<?php echo $form_attr; ?>>
			<?php if ( $front ) : ?>
				<input type="hidden" name="asam_view" value="panel" />
				<input type="hidden" name="asam_front_tab" value="bookings" />
			<?php else : ?>
				<input type="hidden" name="page" value="aktif-spor" />
			<?php endif; ?>
			<label><?php echo esc_html( asam_label( 'status' ) ); ?>
				<select name="asam_status">
					<option value=""><?php echo esc_html( asam_label( 'all' ) ); ?></option>
					<?php foreach ( array( 'pending', 'confirmed', 'completed', 'cancelled' ) as $status ) : ?>
						<option value="<?php echo esc_attr( $status ); ?>" <?php selected( (string) $filters['status'], $status ); ?>><?php echo esc_html( asam_booking_status_label( $status ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php echo esc_html( asam_label( 'type' ) ); ?>
				<select name="asam_type">
					<option value=""><?php echo esc_html( asam_label( 'all' ) ); ?></option>
					<option value="hall" <?php selected( (string) $filters['type'], 'hall' ); ?>><?php echo esc_html( asam_label( 'hall' ) ); ?></option>
					<option value="pt" <?php selected( (string) $filters['type'], 'pt' ); ?>><?php echo esc_html( asam_label( 'pt' ) ); ?></option>
				</select>
			</label>
			<label><?php echo esc_html( asam_label( 'resource' ) ); ?>
				<select name="asam_resource">
					<option value="0"><?php echo esc_html( asam_label( 'all' ) ); ?></option>
					<?php foreach ( $halls as $hall ) : ?>
						<option value="<?php echo esc_attr( (int) $hall->ID ); ?>" <?php selected( (int) $filters['resource'], (int) $hall->ID ); ?>><?php echo esc_html( get_the_title( $hall ) . ' (' . asam_label( 'hall' ) . ')' ); ?></option>
					<?php endforeach; ?>
					<?php foreach ( $trainers as $trainer ) : ?>
						<option value="<?php echo esc_attr( (int) $trainer->ID ); ?>" <?php selected( (int) $filters['resource'], (int) $trainer->ID ); ?>><?php echo esc_html( get_the_title( $trainer ) . ' (' . asam_label( 'trainer' ) . ')' ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php echo esc_html( asam_label( 'date_from' ) ); ?><input type="date" name="asam_from" value="<?php echo esc_attr( (string) $filters['from'] ); ?>" /></label>
			<label><?php echo esc_html( asam_label( 'date_to' ) ); ?><input type="date" name="asam_to" value="<?php echo esc_attr( (string) $filters['to'] ); ?>" /></label>
			<label class="asam-search"><?php echo esc_html( asam_label( 'search' ) ); ?><input type="search" name="asam_search" value="<?php echo esc_attr( (string) $filters['search'] ); ?>" /></label>
			<button type="submit" class="button button-primary"><?php echo esc_html( asam_label( 'filter' ) ); ?></button>
			<a class="button" href="<?php echo esc_url( $reset_url ); ?>"><?php echo esc_html( asam_label( 'reset' ) ); ?></a>
		</form>

		<button type="button" class="button button-primary asam-open-create" id="asam-new-booking"><?php echo esc_html( asam_label( 'new_booking' ) ); ?></button>

		<table class="<?php echo esc_attr( $table_class ); ?>">
			<thead>
				<tr>
					<th>ID</th>
					<th><?php echo esc_html( asam_label( 'member' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'type' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'resource' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'start' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'end' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'status' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'credits' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'actions' ) ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="9"><?php echo esc_html( asam_label( 'no_items' ) ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $rows as $row ) : ?>
						<?php
						$name = ! empty( $row->wp_name ) ? (string) $row->wp_name : ( ! empty( $row->member_name ) ? (string) $row->member_name : asam_member_display_name( (int) $row->user_id ) );
						$resource_title = ! empty( $row->resource_title ) ? (string) $row->resource_title : '—';
						?>
						<tr>
							<td><?php echo esc_html( (int) $row->id ); ?></td>
							<td><?php echo esc_html( $name ); ?><br /><small><?php echo esc_html( (string) $row->user_email ); ?></small></td>
							<td><?php echo esc_html( 'hall' === (string) $row->booking_type ? asam_label( 'hall' ) : asam_label( 'pt' ) ); ?></td>
							<td><?php echo esc_html( $resource_title ); ?></td>
							<td><?php echo esc_html( aktif_spor_core_format_datetime_turkish( (string) $row->start_datetime ) ); ?></td>
							<td><?php echo esc_html( aktif_spor_core_format_datetime_turkish( (string) $row->end_datetime ) ); ?></td>
							<td><span class="asam-status asam-status--<?php echo esc_attr( (string) $row->status ); ?>"><?php echo esc_html( asam_booking_status_label( (string) $row->status ) ); ?></span></td>
							<td><?php echo esc_html( (int) $row->credits_used ); ?></td>
							<td class="asam-actions">
								<button type="button" class="button button-small asam-edit-booking"
									data-id="<?php echo esc_attr( (int) $row->id ); ?>"
									data-type="<?php echo esc_attr( (string) $row->booking_type ); ?>"
									data-resource="<?php echo esc_attr( 'pt' === (string) $row->booking_type ? (int) $row->trainer_id : (int) $row->hall_id ); ?>"
									data-date="<?php echo esc_attr( substr( (string) $row->start_datetime, 0, 10 ) ); ?>"
									data-start="<?php echo esc_attr( substr( (string) $row->start_datetime, 11, 5 ) ); ?>"
									data-end="<?php echo esc_attr( substr( (string) $row->end_datetime, 11, 5 ) ); ?>"
									data-status="<?php echo esc_attr( (string) $row->status ); ?>"
									data-credits="<?php echo esc_attr( (int) $row->credits_used ); ?>"
									data-note="<?php echo esc_attr( (string) $row->note ); ?>"><?php echo esc_html( asam_label( 'edit' ) ); ?></button>
								<form method="post" class="asam-inline<?php echo esc_attr( $ajax_class ); ?>"<?php echo $form_attr; ?> onsubmit="return confirm('<?php echo esc_js( asam_label( 'confirm_cancel' ) ); ?>');">
									<?php wp_nonce_field( 'asam_booking_action' ); ?>
									<?php if ( $front ) : ?><input type="hidden" name="asam_scope" value="booking" /><?php endif; ?>
									<input type="hidden" name="asam_action" value="cancel" />
									<input type="hidden" name="booking_id" value="<?php echo esc_attr( (int) $row->id ); ?>" />
									<button type="submit" class="button button-small"><?php echo esc_html( asam_label( 'cancel' ) ); ?></button>
								</form>
								<form method="post" class="asam-inline<?php echo esc_attr( $ajax_class ); ?>"<?php echo $form_attr; ?> onsubmit="return confirm('<?php echo esc_js( asam_label( 'confirm_delete_booking' ) ); ?>');">
									<?php wp_nonce_field( 'asam_booking_action' ); ?>
									<?php if ( $front ) : ?><input type="hidden" name="asam_scope" value="booking" /><?php endif; ?>
									<input type="hidden" name="asam_action" value="delete" />
									<input type="hidden" name="booking_id" value="<?php echo esc_attr( (int) $row->id ); ?>" />
									<button type="submit" class="button button-small asam-danger"><?php echo esc_html( asam_label( 'delete' ) ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<div class="asam-drawer" id="asam-booking-drawer" hidden>
			<div class="asam-drawer-backdrop" data-asam-close></div>
			<div class="asam-drawer-card" role="dialog" aria-modal="true" aria-labelledby="asam-drawer-title">
				<button type="button" class="asam-drawer-close" data-asam-close aria-label="<?php echo esc_attr( asam_label( 'close' ) ); ?>">&times;</button>
				<h2 id="asam-drawer-title"><?php echo esc_html( asam_label( 'edit' ) ); ?></h2>
				<form method="post" id="asam-booking-form" class="<?php echo esc_attr( trim( 'asam-booking-form' . $ajax_class ) ); ?>"<?php echo $form_attr; ?>>
					<?php wp_nonce_field( 'asam_booking_action' ); ?>
					<?php if ( $front ) : ?><input type="hidden" name="asam_scope" value="booking" /><?php endif; ?>
					<input type="hidden" name="asam_action" id="asam-form-action" value="update" />
					<input type="hidden" name="booking_id" id="asam-booking-id" value="0" />
					<p><label><?php echo esc_html( asam_label( 'member' ) ); ?>
						<select name="user_id" id="asam-user-select">
							<?php foreach ( $members as $member ) : ?>
								<option value="<?php echo esc_attr( (int) $member->user_id ); ?>"><?php echo esc_html( (string) $member->full_name . ' — ' . (string) $member->user_email ); ?></option>
							<?php endforeach; ?>
						</select>
					</label></p>
					<p><label><?php echo esc_html( asam_label( 'type' ) ); ?>
						<select name="booking_type" id="asam-type-select">
							<option value="hall"><?php echo esc_html( asam_label( 'hall' ) ); ?></option>
							<option value="pt"><?php echo esc_html( asam_label( 'pt' ) ); ?></option>
						</select>
					</label></p>
					<p><label><?php echo esc_html( asam_label( 'resource' ) ); ?>
						<select name="resource_id" id="asam-resource-select"></select>
					</label></p>
					<p><label><?php echo esc_html( asam_label( 'date' ) ); ?><input type="date" name="booking_date" id="asam-date" required /></label></p>
					<p class="asam-time-row">
						<label><?php echo esc_html( asam_label( 'start_time' ) ); ?><input type="time" name="start_time" id="asam-start" required /></label>
						<label><?php echo esc_html( asam_label( 'end_time' ) ); ?><input type="time" name="end_time" id="asam-end" required /></label>
						<label class="asam-create-only"><?php echo esc_html( asam_label( 'duration' ) ); ?><input type="number" name="new_duration" id="asam-duration" value="60" min="15" max="240" /></label>
					</p>
					<p class="asam-slot-check" id="asam-slot-check" aria-live="polite"></p>
					<p><label><?php echo esc_html( asam_label( 'status' ) ); ?>
						<select name="booking_status" id="asam-status-select">
							<?php foreach ( array( 'pending', 'confirmed', 'completed', 'cancelled' ) as $status ) : ?>
								<option value="<?php echo esc_attr( $status ); ?>"><?php echo esc_html( asam_booking_status_label( $status ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</label></p>
					<p><label><?php echo esc_html( asam_label( 'credits' ) ); ?><input type="number" name="credits_used" id="asam-credits" min="0" value="0" /></label></p>
					<p><label><?php echo esc_html( asam_label( 'admin_note' ) ); ?><textarea name="admin_note" rows="3"></textarea></label></p>
					<p><label><?php echo esc_html( asam_label( 'note' ) ); ?><textarea name="booking_note" id="asam-note" rows="2"></textarea></label></p>
					<p class="asam-create-only"><label><input type="checkbox" name="pay_with_credits" value="1" /> <?php echo esc_html( asam_label( 'pay_with_credits' ) ); ?></label></p>
					<p class="asam-submit-row">
						<button type="submit" class="button button-primary"><?php echo esc_html( asam_label( 'save' ) ); ?></button>
						<button type="button" class="button" data-asam-close><?php echo esc_html( asam_label( 'close' ) ); ?></button>
					</p>
				</form>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Render the member management dashboard in wp-admin.
 */
function asam_render_members_page() {
	asam_require_manage();
	asam_handle_member_post();
	asam_show_notice();

	echo '<div class="wrap asam-wrap" dir="' . ( 'ar' === asam_language() ? 'rtl' : 'ltr' ) . '">';
	echo '<h1>' . esc_html( asam_label( 'members' ) ) . '</h1>';
	asam_render_members_ui( 'admin' );
	echo '</div>';
}

/**
 * Render the shared members UI (admin or front-end context).
 *
 * @param string $context     'admin' or 'front'.
 * @param string $form_action Front-end form action URL.
 */
function asam_render_members_ui( $context = 'admin', $form_action = '' ) {
	$front       = 'front' === $context;
	$form_attr   = $front ? ' action="' . esc_url( $form_action ) . '"' : '';
	$ajax_class  = $front ? ' asam-front-ajax' : '';
	$table_class = $front ? 'asam-front-table asam-table' : 'wp-list-table widefat fixed striped asam-table';
	$reset_url   = $front
		? add_query_arg( array( 'asam_view' => 'panel', 'asam_front_tab' => 'members' ), $form_action )
		: admin_url( 'admin.php?page=aktif-spor-members' );

	$filters = asam_get_filters();
	$rows    = asam_get_members( $filters );
	?>
	<div class="asam-section" dir="<?php echo 'ar' === asam_language() ? 'rtl' : 'ltr'; ?>">
		<h2 class="asam-section-title"><?php echo esc_html( asam_label( 'saved_members' ) ); ?></h2>

		<form class="asam-filters" method="get"<?php echo $form_attr; ?>>
			<?php if ( $front ) : ?>
				<input type="hidden" name="asam_view" value="panel" />
				<input type="hidden" name="asam_front_tab" value="members" />
			<?php else : ?>
				<input type="hidden" name="page" value="aktif-spor-members" />
			<?php endif; ?>
			<label><?php echo esc_html( asam_label( 'status' ) ); ?>
				<select name="asam_status">
					<option value=""><?php echo esc_html( asam_label( 'all' ) ); ?></option>
					<?php foreach ( array( 'active', 'suspended', 'pending', 'passive', 'cancelled' ) as $status ) : ?>
						<option value="<?php echo esc_attr( $status ); ?>" <?php selected( (string) $filters['status'], $status ); ?>><?php echo esc_html( asam_member_status_label( $status ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label class="asam-search"><?php echo esc_html( asam_label( 'search' ) ); ?><input type="search" name="asam_search" value="<?php echo esc_attr( (string) $filters['search'] ); ?>" /></label>
			<button type="submit" class="button button-primary"><?php echo esc_html( asam_label( 'filter' ) ); ?></button>
			<a class="button" href="<?php echo esc_url( $reset_url ); ?>"><?php echo esc_html( asam_label( 'reset' ) ); ?></a>
		</form>

		<table class="<?php echo esc_attr( $table_class ); ?>">
			<thead>
				<tr>
					<th>ID</th>
					<th><?php echo esc_html( asam_label( 'member' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'email' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'phone' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'registered' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'address' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'emergency' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'bookings_count' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'credit_balance' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'status' ) ); ?></th>
					<th><?php echo esc_html( asam_label( 'actions' ) ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rows ) ) : ?>
					<tr><td colspan="11"><?php echo esc_html( asam_label( 'no_items' ) ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $rows as $row ) : ?>
						<?php $name = ! empty( $row->wp_name ) ? (string) $row->wp_name : (string) $row->full_name; ?>
						<tr>
							<td><?php echo esc_html( (int) $row->id ); ?></td>
							<td><?php echo esc_html( $name ); ?><br /><small><?php echo esc_html( (string) $row->membership_no ); ?></small></td>
							<td><?php echo esc_html( (string) $row->user_email ); ?></td>
							<td><?php echo esc_html( (string) $row->phone ); ?></td>
							<td><?php echo esc_html( substr( (string) $row->user_registered, 0, 10 ) ); ?></td>
							<td><?php echo esc_html( (string) $row->address ); ?></td>
							<td><?php echo esc_html( (string) $row->emergency_contact ); ?></td>
							<td><?php echo esc_html( (int) $row->bookings_count ); ?></td>
							<td><?php echo esc_html( (int) $row->credit_balance ); ?></td>
							<td><span class="asam-status asam-status--<?php echo esc_attr( (string) $row->status ); ?>"><?php echo esc_html( asam_member_status_label( (string) $row->status ) ); ?></span></td>
							<td class="asam-actions">
								<button type="button" class="button button-small asam-edit-member"
									data-id="<?php echo esc_attr( (int) $row->id ); ?>"
									data-name="<?php echo esc_attr( $name ); ?>"
									data-phone="<?php echo esc_attr( (string) $row->phone ); ?>"
									data-birth="<?php echo esc_attr( (string) $row->birth_date ); ?>"
									data-gender="<?php echo esc_attr( (string) $row->gender ); ?>"
									data-emergency="<?php echo esc_attr( (string) $row->emergency_contact ); ?>"
									data-address="<?php echo esc_attr( (string) $row->address ); ?>"
									data-status="<?php echo esc_attr( (string) $row->status ); ?>"><?php echo esc_html( asam_label( 'edit' ) ); ?></button>
								<?php
								$booking_url = $front
									? add_query_arg(
										array(
											'asam_view'     => 'panel',
											'asam_front_tab' => 'bookings',
											'asam_user_id'  => (int) $row->user_id,
										),
										$form_action
									)
									: add_query_arg( array( 'page' => 'aktif-spor', 'asam_user_id' => (int) $row->user_id ), admin_url( 'admin.php' ) );
								?>
								<a class="button button-small" href="<?php echo esc_url( $booking_url ); ?>"><?php echo esc_html( asam_label( 'view_bookings' ) ); ?></a>
								<form method="post" class="asam-inline<?php echo esc_attr( $ajax_class ); ?>"<?php echo $form_attr; ?> onsubmit="return confirm('<?php echo esc_js( asam_label( 'confirm_delete_member' ) ); ?>');">
									<?php wp_nonce_field( 'asam_member_action' ); ?>
									<?php if ( $front ) : ?><input type="hidden" name="asam_scope" value="member" /><?php endif; ?>
									<input type="hidden" name="asam_action" value="delete" />
									<input type="hidden" name="member_id" value="<?php echo esc_attr( (int) $row->id ); ?>" />
									<button type="submit" class="button button-small asam-danger"><?php echo esc_html( asam_label( 'delete' ) ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>

		<div class="asam-drawer" id="asam-member-drawer" hidden>
			<div class="asam-drawer-backdrop" data-asam-close></div>
			<div class="asam-drawer-card" role="dialog" aria-modal="true" aria-labelledby="asam-member-drawer-title">
				<button type="button" class="asam-drawer-close" data-asam-close aria-label="<?php echo esc_attr( asam_label( 'close' ) ); ?>">&times;</button>
				<h2 id="asam-member-drawer-title"><?php echo esc_html( asam_label( 'edit' ) ); ?></h2>
				<form method="post" id="asam-member-form" class="<?php echo esc_attr( trim( 'asam-member-form' . $ajax_class ) ); ?>"<?php echo $form_attr; ?>>
					<?php wp_nonce_field( 'asam_member_action' ); ?>
					<?php if ( $front ) : ?><input type="hidden" name="asam_scope" value="member" /><?php endif; ?>
					<input type="hidden" name="asam_action" value="update" />
					<input type="hidden" name="member_id" id="asam-member-id" value="0" />
					<p><label><?php echo esc_html( asam_label( 'full_name' ) ); ?><input type="text" name="full_name" id="asam-member-name" required /></label></p>
					<p><label><?php echo esc_html( asam_label( 'phone' ) ); ?><input type="text" name="phone" id="asam-member-phone" /></label></p>
					<p><label><?php echo esc_html( asam_label( 'birth_date' ) ); ?><input type="date" name="birth_date" id="asam-member-birth" /></label></p>
					<p><label><?php echo esc_html( asam_label( 'gender' ) ); ?>
						<select name="gender" id="asam-member-gender">
							<option value=""><?php echo esc_html( asam_label( 'all' ) ); ?></option>
							<?php foreach ( aktif_spor_core_member_genders() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label></p>
					<p><label><?php echo esc_html( asam_label( 'emergency' ) ); ?><input type="text" name="emergency_contact" id="asam-member-emergency" /></label></p>
					<p><label><?php echo esc_html( asam_label( 'address' ) ); ?><textarea name="address" id="asam-member-address" rows="2"></textarea></label></p>
					<p><label><?php echo esc_html( asam_label( 'status' ) ); ?>
						<select name="member_status" id="asam-member-status">
							<?php foreach ( array( 'active', 'suspended', 'pending', 'passive', 'cancelled' ) as $status ) : ?>
								<option value="<?php echo esc_attr( $status ); ?>"><?php echo esc_html( asam_member_status_label( $status ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</label></p>
					<p><label><?php echo esc_html( asam_label( 'credit_adjust' ) ); ?><input type="number" name="credit_amount" value="0" /></label></p>
					<p><label><?php echo esc_html( asam_label( 'credit_reason' ) ); ?><input type="text" name="credit_reason" value="" /></label></p>
					<p class="asam-submit-row">
						<button type="submit" class="button button-primary"><?php echo esc_html( asam_label( 'save' ) ); ?></button>
						<button type="button" class="button" data-asam-close><?php echo esc_html( asam_label( 'close' ) ); ?></button>
					</p>
				</form>
			</div>
		</div>
	</div>
	<?php
}

/**
 * Front-end administrator control center markup.
 *
 * Rendered only for users with manage_options on membership pages.
 *
 * @param string $form_action Membership page URL used by forms/filters.
 * @return string HTML.
 */
function asam_render_front_panel( $form_action = '' ) {
	if ( ! asam_can_manage() ) {
		return '';
	}

	$tab = isset( $_GET['asam_front_tab'] ) ? sanitize_key( wp_unslash( $_GET['asam_front_tab'] ) ) : 'bookings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( ! in_array( $tab, array( 'bookings', 'members', 'challenges' ), true ) ) {
		$tab = 'bookings';
	}

	$tab_base = add_query_arg( 'asam_view', 'panel', $form_action );

	ob_start();
	?>
	<section class="asam-front-panel" id="yonetici-paneli" dir="<?php echo 'ar' === asam_language() ? 'rtl' : 'ltr'; ?>">
		<header class="asam-front-head">
			<h2><?php echo esc_html( asam_label( 'admin_panel' ) ); ?></h2>
			<p><?php echo esc_html( asam_label( 'all_bookings' ) ); ?> &middot; <?php echo esc_html( asam_label( 'saved_members' ) ); ?></p>
		</header>
		<nav class="asam-front-tabs" role="tablist">
			<a role="tab" aria-selected="<?php echo 'bookings' === $tab ? 'true' : 'false'; ?>" class="asam-front-tab<?php echo 'bookings' === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'asam_front_tab', 'bookings', $tab_base ) . '#yonetici-paneli' ); ?>"><?php echo esc_html( asam_label( 'all_bookings' ) ); ?></a>
			<a role="tab" aria-selected="<?php echo 'members' === $tab ? 'true' : 'false'; ?>" class="asam-front-tab<?php echo 'members' === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'asam_front_tab', 'members', $tab_base ) . '#yonetici-paneli' ); ?>"><?php echo esc_html( asam_label( 'saved_members' ) ); ?></a>
			<a role="tab" aria-selected="<?php echo 'challenges' === $tab ? 'true' : 'false'; ?>" class="asam-front-tab<?php echo 'challenges' === $tab ? ' is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'asam_front_tab', 'challenges', $tab_base ) . '#yonetici-paneli' ); ?>"><?php echo esc_html( asam_label( 'challenges' ) ); ?></a>
		</nav>

		<?php asam_show_notice(); ?>

		<div class="asam-front-card">
			<?php
			if ( 'members' === $tab ) {
				asam_render_members_ui( 'front', $form_action );
			} elseif ( 'challenges' === $tab && function_exists( 'ascl_admin_page' ) ) {
				echo ascl_admin_page( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			} else {
				asam_render_bookings_ui( 'front', $form_action );
			}
			?>
		</div>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Compute the result of a front-end management AJAX action.
 *
 * @return array<string,mixed> Response array with success/data/status.
 */
function asam_ajax_run_action_data() {
	if ( ! check_ajax_referer( 'asam_admin_action', 'nonce', false ) || ! asam_can_manage() ) {
		return array(
			'success' => false,
			'data'    => array( 'message' => asam_label( 'forbidden' ) ),
			'status'  => 403,
		);
	}

	$action = sanitize_key( isset( $_POST['asam_ajax_action'] ) ? wp_unslash( $_POST['asam_ajax_action'] ) : '' );

	$map = array(
		'booking_update'  => array( 'booking', 'update', 'booking_updated' ),
		'booking_cancel'  => array( 'booking', 'cancel', 'booking_cancelled' ),
		'booking_delete'  => array( 'booking', 'delete', 'booking_deleted' ),
		'booking_create'  => array( 'booking', 'create', 'booking_created' ),
		'member_update'   => array( 'member', 'update', 'member_updated' ),
		'member_delete'   => array( 'member', 'delete', 'member_deleted' ),
	);

	if ( ! isset( $map[ $action ] ) ) {
		return array(
			'success' => false,
			'data'    => array( 'message' => asam_label( 'invalid' ) ),
			'status'  => 200,
		);
	}

	list( $scope, $post_action, $notice ) = $map[ $action ];
	$_POST['asam_action'] = $post_action;
	$_POST['asam_scope']  = $scope;

	$result = 'member' === $scope ? asam_update_member( asam_member_post_args() ) : null;

	if ( 'member' === $scope && 'delete' === $post_action ) {
		$result = asam_delete_member( isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0 );
	}

	if ( 'booking' === $scope ) {
		$args   = asam_booking_post_args( $post_action );
		$result = null;

		if ( 'update' === $post_action ) {
			$result = asam_update_booking( $args );
		} elseif ( 'cancel' === $post_action ) {
			$result = asam_cancel_booking(
				$args['booking_id'],
				$args['admin_note'],
				! empty( $_POST['refund'] )
			);
		} elseif ( 'delete' === $post_action ) {
			$result = asam_delete_booking( $args['booking_id'] );
		} elseif ( 'create' === $post_action ) {
			$result = asam_create_booking( $args );
		}
	}

	if ( is_wp_error( $result ) ) {
		return array(
			'success' => false,
			'data'    => array( 'message' => $result->get_error_message() ),
			'status'  => 200,
		);
	}

	return array(
		'success' => true,
		'data'    => array(
			'message' => asam_label( $notice ),
			'notice'  => $notice,
		),
		'status'  => 200,
	);
}

/**
 * AJAX endpoint: send the management action result as JSON.
 */
function asam_ajax_run_action() {
	$response = asam_ajax_run_action_data();

	if ( $response['success'] ) {
		wp_send_json_success( $response['data'] );
	}

	wp_send_json_error( $response['data'], $response['status'] );
}
add_action( 'wp_ajax_asam_run_action', 'asam_ajax_run_action' );

/**
 * AJAX: real-time slot conflict check.
 */
function asam_ajax_check_slot() {
	if ( ! check_ajax_referer( 'asam_admin_action', 'nonce', false ) || ! asam_can_manage() ) {
		wp_send_json_error( array( 'message' => asam_label( 'forbidden' ) ), 403 );
	}

	$type = sanitize_key( isset( $_POST['booking_type'] ) ? wp_unslash( $_POST['booking_type'] ) : '' );

	if ( ! in_array( $type, array( 'pt', 'hall' ), true ) ) {
		wp_send_json_error( array( 'message' => asam_label( 'invalid' ) ) );
	}

	$resource = absint( isset( $_POST['resource_id'] ) ? $_POST['resource_id'] : 0 );
	$id       = absint( isset( $_POST['booking_id'] ) ? $_POST['booking_id'] : 0 );
	$range    = asam_build_range(
		isset( $_POST['date'] ) ? wp_unslash( $_POST['date'] ) : '',
		isset( $_POST['start_time'] ) ? wp_unslash( $_POST['start_time'] ) : '',
		isset( $_POST['end_time'] ) ? wp_unslash( $_POST['end_time'] ) : ''
	);

	if ( is_wp_error( $range ) ) {
		wp_send_json_error( array( 'message' => asam_label( 'invalid' ) ) );
	}

	$conflict = asam_find_conflict( $type, $resource, $range[0], $range[1], $id );

	wp_send_json_success(
		array(
			'available' => $conflict ? false : true,
			'conflict'  => $conflict,
			'message'   => $conflict ? asam_label( 'conflict' ) : asam_label( 'no_conflict' ),
		)
	);
}
add_action( 'wp_ajax_asam_check_slot', 'asam_ajax_check_slot' );

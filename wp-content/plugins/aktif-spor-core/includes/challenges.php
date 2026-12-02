<?php
/**
 * AKTİF SPOR — Monthly Challenges & Leaderboard.
 *
 * Two custom tables, seeded demo data, shortcodes, AJAX endpoints and admin
 * management. Fully localised (TR / EN / AR) with RTL support.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Active language slug.
 *
 * @return string
 */
function ascl_language() {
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
	 * Filter the challenges UI language.
	 *
	 * @param string $lang Language slug.
	 */
	return apply_filters( 'ascl_language', $lang );
}

/**
 * Localised strings.
 *
 * @param string      $key  Key.
 * @param string|null $lang Optional language override.
 * @return string
 */
function ascl_label( $key, $lang = null ) {
	static $labels = null;

	if ( null === $labels ) {
		$labels = array(
			'tr' => array(
				'title' => 'Aylık Meydan Okumalar',
				'preview_title' => 'Bu Ayın Meydan Okuması',
				'view_all' => 'Tüm Meydan Okumaları Gör',
				'join' => 'Meydan Okumaya Katıl',
				'joined' => 'Katıldın',
				'leave' => 'Kaydı Kaldır',
				'log_progress' => 'İlerleme Kaydet',
				'progress' => 'İlerleme',
				'participants' => 'Katılımcı',
				'reward' => 'Ödül',
				'days_left' => 'kalan gün',
				'ended' => 'Tamamlandı',
				'goal' => 'Hedef',
				'podium' => 'İlk Üç',
				'rank' => 'Sıra',
				'you' => 'Sen',
				'guest_title' => 'Yarışmaya katılmak için üye ol!',
				'guest_text' => 'Ücretsiz üyelik aç, bu ayın meydan okumasına katıl ve ödülleri kazan.',
				'register' => 'Üye Ol',
				'login' => 'Giriş Yap',
				'my_challenges' => 'Aktif Meydan Okumalarım',
				'manage' => 'Meydan Okumaları Yönet',
				'create' => 'Yeni Meydan Okuma',
				'edit' => 'Düzenle',
				'save' => 'Kaydet',
				'title_tr' => 'Başlık (TR)',
				'title_en' => 'Başlık (EN)',
				'title_ar' => 'Başlık (AR)',
				'unit' => 'Birim',
				'target' => 'Hedef Değer',
				'start' => 'Başlangıç',
				'end' => 'Bitiş',
				'status' => 'Durum',
				'active' => 'Aktif',
				'completed' => 'Tamamlandı',
				'no_challenges' => 'Henüz meydan okuma yok.',
				'progress_saved' => 'İlerlemen güncellendi.',
				'joined_ok' => 'Meydan okumaya katıldın!',
				'saved_ok' => 'Meydan okuma kaydedildi.',
				'error' => 'İşlem tamamlanamadı.',
				'reward_sample' => '1 Ücretsiz PT Seansı + Protein Shake',
			),
			'en' => array(
				'title' => 'Monthly Challenges',
				'preview_title' => 'Challenge of the Month',
				'view_all' => 'View All Challenges',
				'join' => 'Join Challenge',
				'joined' => 'Joined',
				'leave' => 'Leave',
				'log_progress' => 'Log Progress',
				'progress' => 'Progress',
				'participants' => 'Participants',
				'reward' => 'Reward',
				'days_left' => 'days left',
				'ended' => 'Completed',
				'goal' => 'Goal',
				'podium' => 'Top Three',
				'rank' => 'Rank',
				'you' => 'You',
				'guest_title' => 'Join the competition!',
				'guest_text' => 'Create a free membership, join this month’s challenge and win rewards.',
				'register' => 'Join Membership',
				'login' => 'Log In',
				'my_challenges' => 'My Active Challenges',
				'manage' => 'Manage Challenges',
				'create' => 'New Challenge',
				'edit' => 'Edit',
				'save' => 'Save',
				'title_tr' => 'Title (TR)',
				'title_en' => 'Title (EN)',
				'title_ar' => 'Title (AR)',
				'unit' => 'Unit',
				'target' => 'Target Value',
				'start' => 'Start Date',
				'end' => 'End Date',
				'status' => 'Status',
				'active' => 'Active',
				'completed' => 'Completed',
				'no_challenges' => 'No challenges yet.',
				'progress_saved' => 'Your progress was updated.',
				'joined_ok' => 'You joined the challenge!',
				'saved_ok' => 'Challenge saved.',
				'error' => 'Could not complete the operation.',
				'reward_sample' => '1 Free PT Session + Protein Shake',
			),
			'ar' => array(
				'title' => 'تحديات الشهر',
				'preview_title' => 'تحدي هذا الشهر',
				'view_all' => 'عرض كل التحديات',
				'join' => 'انضم إلى التحدي',
				'joined' => 'أنت مشترك',
				'leave' => 'إلغاء الاشتراك',
				'log_progress' => 'سجّل تقدّمك',
				'progress' => 'التقدّم',
				'participants' => 'المشاركون',
				'reward' => 'الجائزة',
				'days_left' => 'أيام متبقية',
				'ended' => 'مكتمل',
				'goal' => 'الهدف',
				'podium' => 'الأوائل الثلاثة',
				'rank' => 'الترتيب',
				'you' => 'أنت',
				'guest_title' => 'انضم إلى المسابقة!',
				'guest_text' => 'أنشئ عضوية مجانية وانضم إلى تحدي هذا الشهر واربح الجوائز.',
				'register' => 'انضم إلى العضوية',
				'login' => 'تسجيل الدخول',
				'my_challenges' => 'تحدياتي النشطة',
				'manage' => 'إدارة التحديات',
				'create' => 'تحدٍ جديد',
				'edit' => 'تعديل',
				'save' => 'حفظ',
				'title_tr' => 'العنوان (TR)',
				'title_en' => 'العنوان (EN)',
				'title_ar' => 'العنوان (AR)',
				'unit' => 'الوحدة',
				'target' => 'القيمة المستهدفة',
				'start' => 'تاريخ البدء',
				'end' => 'تاريخ الانتهاء',
				'status' => 'الحالة',
				'active' => 'نشط',
				'completed' => 'مكتمل',
				'no_challenges' => 'لا توجد تحديات بعد.',
				'progress_saved' => 'تم تحديث تقدّمك.',
				'joined_ok' => 'انضممت إلى التحدي!',
				'saved_ok' => 'تم حفظ التحدي.',
				'error' => 'تعذّر إكمال العملية.',
				'reward_sample' => 'جلسة تدريب شخصية مجانية + مشروب بروتين',
			),
		);
	}

	$lang = $lang ? $lang : ascl_language();

	return isset( $labels[ $lang ][ $key ] ) ? $labels[ $lang ][ $key ] : ( isset( $labels['tr'][ $key ] ) ? $labels['tr'][ $key ] : $key );
}

/**
 * Challenges table name.
 *
 * @return string
 */
function ascl_challenges_table() {
	global $wpdb;
	return $wpdb->prefix . 'aktif_challenges';
}

/**
 * Entries table name.
 *
 * @return string
 */
function ascl_challenge_entries_table() {
	global $wpdb;
	return $wpdb->prefix . 'aktif_challenge_entries';
}

/**
 * Install/upgrade tables and seed demo data.
 */
function ascl_install() {
	global $wpdb;

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset  = $wpdb->get_charset_collate();
	$table    = ascl_challenges_table();
	$entries  = ascl_challenge_entries_table();

	$challenges_sql = "CREATE TABLE IF NOT EXISTS {$table} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		title_tr varchar(200) NOT NULL DEFAULT '',
		title_en varchar(200) NOT NULL DEFAULT '',
		title_ar varchar(200) NOT NULL DEFAULT '',
		desc_tr text NOT NULL,
		desc_en text NOT NULL,
		desc_ar text NOT NULL,
		unit varchar(30) NOT NULL DEFAULT '',
		target_value bigint(20) unsigned NOT NULL DEFAULT 0,
		reward_text_tr varchar(255) NOT NULL DEFAULT '',
		reward_text_en varchar(255) NOT NULL DEFAULT '',
		reward_text_ar varchar(255) NOT NULL DEFAULT '',
		start_date date NOT NULL DEFAULT '0000-00-00',
		end_date date NOT NULL DEFAULT '0000-00-00',
		status varchar(20) NOT NULL DEFAULT 'active',
		PRIMARY KEY  (id),
		KEY status (status),
		KEY dates (start_date, end_date)
	) {$charset};";

	$entries_sql = "CREATE TABLE IF NOT EXISTS {$entries} (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		challenge_id bigint(20) unsigned NOT NULL DEFAULT 0,
		user_id bigint(20) NOT NULL DEFAULT 0,
		display_name varchar(120) NOT NULL DEFAULT '',
		current_value bigint(20) unsigned NOT NULL DEFAULT 0,
		updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
		PRIMARY KEY  (id),
		UNIQUE KEY challenge_user (challenge_id, user_id),
		KEY challenge_id (challenge_id),
		KEY user_id (user_id)
	) {$charset};";

	dbDelta( $challenges_sql );
	dbDelta( $entries_sql );

	update_option( 'ascl_db_version', '1.0.0' );
	ascl_seed();
}
add_action( 'init', 'ascl_install', 7 );

/**
 * Seed three challenges and varied participants (idempotent).
 */
function ascl_seed() {
	global $wpdb;

	if ( (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . ascl_challenges_table() ) > 0 ) {
		return;
	}

	$first = gmdate( 'Y-m-01' );
	$last  = gmdate( 'Y-m-t' );

	$challenges = array(
		array(
			'title_tr' => '5.000 Kalori Yakma Meydan Okuması',
			'title_en' => '5,000 Calorie Burn Challenge',
			'title_ar' => 'تحدي حرق ٥٬٠٠٠ سعرة حرارية',
			'desc_tr' => 'Bu ay toplam 5.000 kalori yak, sıralamada öne geç ve ödülü kap.',
			'desc_en' => 'Burn 5,000 calories this month, climb the leaderboard and claim the prize.',
			'desc_ar' => 'احرق ٥٬٠٠٠ سعرة حرارية هذا الشهر، تقدّم في الترتيب واحصل على الجائزة.',
			'unit' => 'kcal',
			'target_value' => 5000,
			'reward_text_tr' => '1 Ücretsiz PT Seansı + Protein Shake',
			'reward_text_en' => '1 Free PT Session + Protein Shake',
			'reward_text_ar' => 'جلسة تدريب شخصية مجانية + مشروب بروتين',
		),
		array(
			'title_tr' => '50 km Koşu Maratonu',
			'title_en' => '50 km Running Marathon',
			'title_ar' => 'ماراثون الجري ٥٠ كم',
			'desc_tr' => 'Ay boyunca koştuğun mesafeyi kaydet, 50 km hedefine ulaş.',
			'desc_en' => 'Log your running distance all month and reach the 50 km goal.',
			'desc_ar' => 'سجّل مسافة جريك طوال الشهر وصل إلى هدف ٥٠ كم.',
			'unit' => 'km',
			'target_value' => 50,
			'reward_text_tr' => 'AKTİF SPOR Tişörtü + 3 PT Kredisi',
			'reward_text_en' => 'AKTİF SPOR T-Shirt + 3 PT Credits',
			'reward_text_ar' => 'قميص AKTİF SPOR + ٣ رصيد تدريب',
		),
		array(
			'title_tr' => '20 Gün Kesintisiz Antrenman',
			'title_en' => '20 Days of Consecutive Training',
			'title_ar' => '٢٠ يومًا من التدريب المتواصل',
			'desc_tr' => 'Ara vermeden 20 gün antrenman yap; serini koru.',
			'desc_en' => 'Train 20 days in a row without a break; keep your streak alive.',
			'desc_ar' => 'تدرب ٢٠ يومًا متتاليًا دون انقطاع؛ حافظ على سلسلتك.',
			'unit' => 'gün',
			'target_value' => 20,
			'reward_text_tr' => 'Aylık Üyelik İndirimi + Madalya',
			'reward_text_en' => 'Monthly Membership Discount + Medal',
			'reward_text_ar' => 'خصم اشتراك شهري + ميدالية',
		),
	);

	$names = array( 'Ayşe K.', 'Mehmet D.', 'Zeynep A.', 'Emre Y.', 'Selin B.', 'Can Ö.', 'Deniz T.', 'Elif S.', 'Mert K.', 'Burak Ç.' );
	$fractions = array( 1.0, 0.86, 0.72, 0.64, 0.55, 0.48, 0.4, 0.31, 0.24, 0.18 );
	$index = 0;

	foreach ( $challenges as $challenge ) {
		$data = $challenge;
		$data['start_date'] = $first;
		$data['end_date']   = $last;
		$data['status']     = 'active';

		$wpdb->insert( ascl_challenges_table(), $data );
		$challenge_id = (int) $wpdb->insert_id;

		$count = 0;
		foreach ( $names as $name ) {
			if ( $count >= 4 ) {
				break;
			}
			$value = (int) round( (int) $challenge['target_value'] * $fractions[ $index % count( $fractions ) ] );
			++$index;
			$wpdb->insert(
				ascl_challenge_entries_table(),
				array(
					'challenge_id'  => $challenge_id,
					'user_id'       => -$index,
					'display_name'  => $name,
					'current_value' => $value,
					'updated_at'    => current_time( 'mysql' ),
				),
				array( '%d', '%d', '%s', '%d', '%s' )
			);
			++$count;
		}
	}
}

/**
 * Get challenges.
 *
 * @param string $status Optional status filter.
 * @return array<int,object>
 */
function ascl_get_challenges( $status = '' ) {
	global $wpdb;

	$table = ascl_challenges_table();
	$sql   = 'SELECT * FROM ' . $table;
	if ( '' !== $status ) {
		$sql .= $wpdb->prepare( ' WHERE status = %s', sanitize_key( $status ) );
	}
	$sql .= ' ORDER BY id ASC';

	$rows = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared

	return is_array( $rows ) ? $rows : array();
}

/**
 * Get one challenge.
 *
 * @param int $id Challenge ID.
 * @return object|null
 */
function ascl_get_challenge( $id ) {
	global $wpdb;

	$id = absint( $id );
	if ( ! $id ) {
		return null;
	}

	return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . ascl_challenges_table() . ' WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
}

/**
 * Get ranked entries for a challenge.
 *
 * @param int $challenge_id Challenge ID.
 * @return array<int,object>
 */
function ascl_get_challenge_entries( $challenge_id ) {
	global $wpdb;

	$challenge_id = absint( $challenge_id );
	if ( ! $challenge_id ) {
		return array();
	}

	$rows = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT * FROM ' . ascl_challenge_entries_table() . ' WHERE challenge_id = %d ORDER BY current_value DESC, updated_at ASC', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$challenge_id
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	return is_array( $rows ) ? $rows : array();
}

/**
 * Get one user's entry.
 *
 * @param int $challenge_id Challenge ID.
 * @param int $user_id      User ID.
 * @return object|null
 */
function ascl_get_user_entry( $challenge_id, $user_id ) {
	global $wpdb;

	return $wpdb->get_row(
		$wpdb->prepare(
			'SELECT * FROM ' . ascl_challenge_entries_table() . ' WHERE challenge_id = %d AND user_id = %d', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			absint( $challenge_id ),
			absint( $user_id )
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}

/**
 * Join a challenge.
 *
 * @param int $challenge_id Challenge ID.
 * @param int $user_id      User ID.
 * @return true|WP_Error
 */
function ascl_join( $challenge_id, $user_id ) {
	global $wpdb;

	$challenge = ascl_get_challenge( $challenge_id );
	$user_id   = absint( $user_id );

	if ( ! $challenge || 'active' !== $challenge->status ) {
		return new WP_Error( 'ascl_invalid', ascl_label( 'error' ) );
	}

	if ( ! $user_id || ! get_userdata( $user_id ) ) {
		return new WP_Error( 'ascl_login', ascl_label( 'login' ) );
	}

	if ( ascl_get_user_entry( (int) $challenge->id, $user_id ) ) {
		return true;
	}

	$user = get_userdata( $user_id );
	$done = $wpdb->insert(
		ascl_challenge_entries_table(),
		array(
			'challenge_id'  => (int) $challenge->id,
			'user_id'       => $user_id,
			'display_name'  => $user->display_name ? $user->display_name : $user->user_login,
			'current_value' => 0,
			'updated_at'    => current_time( 'mysql' ),
		),
		array( '%d', '%d', '%s', '%d', '%s' )
	);

	return false === $done ? new WP_Error( 'ascl_db', ascl_label( 'error' ) ) : true;
}

/**
 * Log or update progress.
 *
 * @param int $challenge_id Challenge ID.
 * @param int $user_id      User ID.
 * @param int $value        New current value.
 * @return true|WP_Error
 */
function ascl_log_progress( $challenge_id, $user_id, $value ) {
	global $wpdb;

	$challenge = ascl_get_challenge( $challenge_id );
	$user_id   = absint( $user_id );
	$value     = absint( $value );

	if ( ! $challenge || ! $user_id || $value < 0 ) {
		return new WP_Error( 'ascl_invalid', ascl_label( 'error' ) );
	}

	$joined = ascl_join( $challenge_id, $user_id );

	if ( is_wp_error( $joined ) ) {
		return $joined;
	}

	$done = $wpdb->update(
		ascl_challenge_entries_table(),
		array(
			'current_value' => $value,
			'updated_at'    => current_time( 'mysql' ),
		),
		array(
			'challenge_id' => (int) $challenge->id,
			'user_id'      => $user_id,
		),
		array( '%d', '%s' ),
		array( '%d', '%d' )
	);

	return false === $done ? new WP_Error( 'ascl_db', ascl_label( 'error' ) ) : true;
}

/**
 * Create or edit a challenge (admin only).
 *
 * @param array<string,mixed> $args Challenge fields.
 * @return int|WP_Error
 */
function ascl_save_challenge( $args ) {
	global $wpdb;

	if ( ! current_user_can( 'manage_options' ) ) {
		return new WP_Error( 'ascl_forbidden', ascl_label( 'error' ) );
	}

	$args  = wp_parse_args(
		$args,
		array(
			'id'           => 0,
			'title_tr'     => '',
			'title_en'     => '',
			'title_ar'     => '',
			'desc_tr'      => '',
			'desc_en'      => '',
			'desc_ar'      => '',
			'unit'         => '',
			'target_value' => 0,
			'reward_text_tr' => '',
			'reward_text_en' => '',
			'reward_text_ar' => '',
			'start_date'   => '',
			'end_date'     => '',
			'status'       => 'active',
		)
	);

	$data = array(
		'title_tr'       => sanitize_text_field( (string) $args['title_tr'] ),
		'title_en'       => sanitize_text_field( (string) $args['title_en'] ),
		'title_ar'       => sanitize_text_field( (string) $args['title_ar'] ),
		'desc_tr'        => sanitize_textarea_field( (string) $args['desc_tr'] ),
		'desc_en'        => sanitize_textarea_field( (string) $args['desc_en'] ),
		'desc_ar'        => sanitize_textarea_field( (string) $args['desc_ar'] ),
		'unit'           => sanitize_text_field( (string) $args['unit'] ),
		'target_value'   => absint( $args['target_value'] ),
		'reward_text_tr' => sanitize_text_field( (string) $args['reward_text_tr'] ),
		'reward_text_en' => sanitize_text_field( (string) $args['reward_text_en'] ),
		'reward_text_ar' => sanitize_text_field( (string) $args['reward_text_ar'] ),
		'start_date'     => sanitize_text_field( (string) $args['start_date'] ),
		'end_date'       => sanitize_text_field( (string) $args['end_date'] ),
		'status'         => in_array( (string) $args['status'], array( 'active', 'completed' ), true ) ? (string) $args['status'] : 'active',
	);

	if ( '' === $data['title_tr'] && '' === $data['title_en'] ) {
		return new WP_Error( 'ascl_title', ascl_label( 'error' ) );
	}

	$id = absint( $args['id'] );

	if ( $id ) {
		$done = $wpdb->update( ascl_challenges_table(), $data, array( 'id' => $id ) );

		return false === $done ? new WP_Error( 'ascl_db', ascl_label( 'error' ) ) : $id;
	}

	$done = $wpdb->insert( ascl_challenges_table(), $data );

	return false === $done ? new WP_Error( 'ascl_db', ascl_label( 'error' ) ) : (int) $wpdb->insert_id;
}

/**
 * Localised challenge title.
 *
 * @param object $challenge Challenge row.
 * @return string
 */
function ascl_challenge_title( $challenge ) {
	$key = 'title_' . ascl_language();

	return ! empty( $challenge->$key ) ? (string) $challenge->$key : (string) $challenge->title_tr;
}

/**
 * Localised challenge description.
 *
 * @param object $challenge Challenge row.
 * @return string
 */
function ascl_challenge_desc( $challenge ) {
	$key = 'desc_' . ascl_language();

	return ! empty( $challenge->$key ) ? (string) $challenge->$key : (string) $challenge->desc_tr;
}

/**
 * Localised reward text.
 *
 * @param object $challenge Challenge row.
 * @return string
 */
function ascl_challenge_reward( $challenge ) {
	$key = 'reward_text_' . ascl_language();

	return ! empty( $challenge->$key ) ? (string) $challenge->$key : (string) $challenge->title_tr;
}

/**
 * Days remaining.
 *
 * @param object $challenge Challenge row.
 * @return int
 */
function ascl_days_left( $challenge ) {
	$end = DateTime::createFromFormat( '!Y-m-d', substr( (string) $challenge->end_date, 0, 10 ) );
	if ( ! $end ) {
		return 0;
	}

	$today = new DateTime( current_time( 'Y-m-d' ) );
	$diff  = (int) $today->diff( $end )->days;

	return $end < $today ? 0 : $diff;
}

/**
 * Progress percentage.
 *
 * @param object $entry     Entry row.
 * @param object $challenge Challenge row.
 * @return int
 */
function ascl_progress_percent( $entry, $challenge ) {
	$target = max( 1, (int) $challenge->target_value );

	return max( 0, min( 100, (int) round( ( (int) $entry->current_value / $target ) * 100 ) ) );
}

/**
 * Avatar markup for an entry.
 *
 * @param object $entry Entry row.
 * @return string HTML.
 */
function ascl_avatar( $entry ) {
	$user_id = (int) $entry->user_id;

	if ( $user_id > 0 ) {
		return get_avatar( $user_id, 48, '', (string) $entry->display_name, array( 'class' => 'ascl-avatar' ) );
	}

	$initials = mb_substr( (string) $entry->display_name, 0, 1 );

	return '<span class="ascl-avatar ascl-avatar--fallback" aria-hidden="true">' . esc_html( $initials ) . '</span>';
}

/**
 * Ensure the challenges page and its EN/AR translations exist.
 *
 * @return array<string,int> Page IDs by language.
 */
function ascl_ensure_pages() {
	$ids = get_option( 'ascl_page_ids', array() );

	if ( ! is_array( $ids ) ) {
		$ids = array();
	}

	$slugs = array(
		'tr' => 'aylik-meydan-okumalar',
		'en' => 'monthly-challenges',
		'ar' => 'al-tahadiyat-al-shahriyya',
	);
	$titles = array(
		'tr' => ascl_label( 'title', 'tr' ),
		'en' => ascl_label( 'title', 'en' ),
		'ar' => ascl_label( 'title', 'ar' ),
	);

	foreach ( $slugs as $lang => $slug ) {
		$page = get_page_by_path( $slug );

		if ( ! $page ) {
			$page_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => $titles[ $lang ],
					'post_name'    => $slug,
					'post_content' => '[aktif_leaderboard]',
				)
			);

			if ( ! is_wp_error( $page_id ) ) {
				$page = get_post( $page_id );
			}
		}

		if ( $page && function_exists( 'pll_set_post_language' ) ) {
			pll_set_post_language( (int) $page->ID, $lang );
		}

		if ( $page ) {
			$ids[ $lang ] = (int) $page->ID;
		}
	}

	if ( function_exists( 'pll_save_post_translations' ) && count( $ids ) === 3 ) {
		pll_save_post_translations( $ids );
	}

	update_option( 'ascl_page_ids', $ids );

	return $ids;
}
add_action( 'init', 'ascl_ensure_pages', 12 );

/**
 * Add the challenges page to the PT & Eğitim dropdown of every Polylang menu.
 */
function ascl_ensure_menu_items() {
	$ids = get_option( 'ascl_page_ids', array() );

	if ( ! is_array( $ids ) || ! isset( $ids['tr'] ) ) {
		return;
	}

	$menus = get_theme_mod( 'nav_menu_locations', array() );
	$menu_ids = array();

	foreach ( (array) $menus as $menu_id ) {
		$menu_ids[] = (int) $menu_id;
	}

	foreach ( wp_get_nav_menus() as $menu ) {
		$menu_ids[] = (int) $menu->term_id;
	}

	$menu_ids = array_unique( array_filter( $menu_ids ) );

	foreach ( $menu_ids as $menu_id ) {
		$items = wp_get_nav_menu_items( $menu_id );

		if ( ! is_array( $items ) ) {
			continue;
		}

		$parent = 0;

		// Find the top-level group that contains the PT Training/PT Eğitim
		// child page. This works for all three languages without matching
		// localized strings (which are unreliable through CLI shells).
		$pt_ids = array();
		foreach ( $items as $item ) {
			if ( in_array( (int) $item->object_id, array( 825, 901, 904 ), true ) ) {
				$pt_ids[] = (int) $item->ID;
			}
		}

		$by_id = array();
		foreach ( $items as $item ) {
			$by_id[ (int) $item->ID ] = $item;
		}

		foreach ( $pt_ids as $pt_id ) {
			$cursor = $pt_id;
			$seen   = array();

			while ( $cursor && isset( $by_id[ $cursor ] ) && ! isset( $seen[ $cursor ] ) ) {
				$seen[ $cursor ] = true;
				$item = $by_id[ $cursor ];

				if ( 0 === (int) $item->menu_item_parent ) {
					$parent = (int) $item->ID;
					break 2;
				}

				$cursor = (int) $item->menu_item_parent;
			}
		}

		if ( ! $parent ) {
			continue;
		}

		$exists = false;
		foreach ( $items as $item ) {
			if ( in_array( (int) $item->object_id, $ids, true ) ) {
				$exists = true;
				break;
			}
		}

		if ( $exists ) {
			continue;
		}

		// Determine the language from the menu's Polylang term, falling back
		// to its name. This avoids brittle UTF-8 string matching.
		$lang   = 'tr';
		$menu   = wp_get_nav_menu_object( $menu_id );
		$name   = $menu ? (string) $menu->name : '';

		// Prefer the language of the parent group item (Polylang assigns one
		// to each menu item), then the menu term, then the menu name.
		if ( $parent && function_exists( 'pll_get_post_language' ) ) {
			$parent_lang = (string) pll_get_post_language( (int) $parent, 'slug' );
			if ( in_array( $parent_lang, array( 'tr', 'en', 'ar' ), true ) ) {
				$lang = $parent_lang;
			}
		}

		if ( 'tr' === $lang && function_exists( 'pll_get_term_language' ) ) {
			$term_lang = (string) pll_get_term_language( (int) $menu_id );
			if ( in_array( $term_lang, array( 'tr', 'en', 'ar' ), true ) ) {
				$lang = $term_lang;
			}
		}

		if ( 'tr' === $lang && ( 0 === stripos( $name, 'Main Menu' ) || 0 === stripos( $name, 'English' ) ) ) {
			$lang = 'en';
		}

		$existing_id    = 0;
		$existing_item  = null;
		foreach ( $items as $item ) {
			if ( in_array( (int) $item->object_id, $ids, true ) ) {
				$existing_id   = (int) $item->ID;
				$existing_item = $item;
				break;
			}
		}

		// An existing item already points at the correct page: only repair
		// its parent when the group changed; never rewrite its ID/language.
		if ( $existing_item && (int) $existing_item->object_id === (int) $ids[ $lang ] ) {
			if ( (int) $existing_item->menu_item_parent !== (int) $parent ) {
				wp_update_nav_menu_item(
					$menu_id,
					$existing_id,
					array( 'menu-item-parent-id' => $parent )
				);
			}
			continue;
		}

		wp_update_nav_menu_item(
			$menu_id,
			$existing_id ? $existing_id : 0,
			array(
				'menu-item-title'     => ascl_label( 'title', $lang ),
				'menu-item-object-id' => (int) $ids[ $lang ],
				'menu-item-object'    => 'page',
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-parent-id' => $parent,
			)
		);
	}
}
add_action( 'init', 'ascl_ensure_menu_items', 14 );

/**
 * Front-end assets (filemtime-busted).
 */
function ascl_enqueue_assets() {
	if ( ! is_singular() ) {
		return;
	}

	$post = get_post();
	$content = $post ? (string) $post->post_content : '';

	if ( ! has_shortcode( $content, 'aktif_leaderboard' ) && ! has_shortcode( $content, 'aktif_leaderboard_preview' ) ) {
		return;
	}

	wp_enqueue_style(
		'ascl-style',
		plugins_url( 'assets/css/challenges.css', AKTIF_SPOR_CORE_PLUGIN_FILE ),
		array(),
		aktif_spor_core_asset_version( 'assets/css/challenges.css' )
	);

	wp_enqueue_script(
		'ascl-script',
		plugins_url( 'assets/js/challenges.js', AKTIF_SPOR_CORE_PLUGIN_FILE ),
		array(),
		aktif_spor_core_asset_version( 'assets/js/challenges.js' ),
		true
	);

	wp_localize_script(
		'ascl-script',
		'asclData',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'ascl_action' ),
			'lang'    => ascl_language(),
			'joinedOk' => ascl_label( 'joined_ok' ),
			'savedOk'  => ascl_label( 'progress_saved' ),
			'error'    => ascl_label( 'error' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ascl_enqueue_assets' );

/**
 * Helper: membership page URL.
 *
 * @return string
 */
function ascl_membership_url() {
	$ids = get_option( 'ascl_page_ids', array() );

	return get_permalink( 830 ) ? get_permalink( 830 ) : home_url( '/uyelik/' );
}

/**
 * Render a progress bar.
 *
 * @param int $percent Progress percentage.
 * @return string
 */
function ascl_progress_bar( $percent ) {
	$percent = max( 0, min( 100, (int) $percent ) );

	return '<div class="ascl-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' . esc_attr( (string) $percent ) . '"><span class="ascl-progress-fill" style="width:' . esc_attr( (string) $percent ) . '%"></span></div>';
}

/**
 * Render challenge tabs.
 *
 * @param array<int,object> $challenges Challenges.
 * @param object|null       $active    Active challenge.
 * @return string
 */
function ascl_render_tabs( $challenges, $active ) {
	$html = '<div class="ascl-tabs" role="tablist">';

	foreach ( $challenges as $challenge ) {
		$selected = ( $active && (int) $active->id === (int) $challenge->id );
		$days     = ascl_days_left( $challenge );
		$badge    = 'completed' === $challenge->status || 0 === $days
			? ascl_label( 'ended' )
			: (string) $days . ' ' . ascl_label( 'days_left' );

		$html .= '<button type="button" role="tab" aria-selected="' . ( $selected ? 'true' : 'false' ) . '" class="ascl-tab' . ( $selected ? ' is-active' : '' ) . '" data-challenge="' . esc_attr( (int) $challenge->id ) . '">';
		$html .= '<span class="ascl-tab-title">' . esc_html( ascl_challenge_title( $challenge ) ) . '</span>';
		$html .= '<span class="ascl-tab-badge">' . esc_html( $badge ) . '</span>';
		$html .= '</button>';
	}

	$html .= '</div>';

	return $html;
}

/**
 * Render podium cards.
 *
 * @param array<int,object> $entries   Ranked entries.
 * @param object            $challenge Challenge row.
 * @return string
 */
function ascl_render_podium( $entries, $challenge ) {
	$html = '<div class="ascl-podium">';

	foreach ( array_slice( $entries, 0, 3 ) as $index => $entry ) {
		$place = $index + 1;
		$class = array( '', 'ascl-gold', 'ascl-silver', 'ascl-bronze' )[ $place ];
		$html .= '<article class="ascl-podium-card ' . esc_attr( $class ) . '">';
		$html .= '<span class="ascl-medal" aria-hidden="true">' . esc_html( (string) $place ) . '</span>';
		$html .= ascl_avatar( $entry );
		$html .= '<h4 class="ascl-name">' . esc_html( (string) $entry->display_name ) . '</h4>';
		$html .= '<p class="ascl-value">' . esc_html( (string) $entry->current_value . ' ' . $challenge->unit ) . '</p>';
		$html .= ascl_progress_bar( ascl_progress_percent( $entry, $challenge ) );
		$html .= '</article>';
	}

	$html .= '</div>';

	return $html;
}

/**
 * Render ranked list for positions 4+.
 *
 * @param array<int,object> $entries   Ranked entries.
 * @param object            $challenge Challenge row.
 * @param int               $user_id   Current user ID.
 * @return string
 */
function ascl_render_ranks( $entries, $challenge, $user_id ) {
	$rows = array_slice( $entries, 3 );

	if ( empty( $rows ) ) {
		return '';
	}

	$html = '<ol class="ascl-ranks">';

	foreach ( $rows as $index => $entry ) {
		$mine = ( $user_id && (int) $entry->user_id === (int) $user_id );
		$html .= '<li class="ascl-rank' . ( $mine ? ' is-you' : '' ) . '">';
		$html .= '<span class="ascl-rank-num">' . esc_html( (string) ( $index + 4 ) ) . '</span>';
		$html .= ascl_avatar( $entry );
		$html .= '<span class="ascl-rank-name">' . esc_html( (string) $entry->display_name ) . ( $mine ? ' <em class="ascl-you">' . esc_html( ascl_label( 'you' ) ) . '</em>' : '' ) . '</span>';
		$html .= '<span class="ascl-rank-value">' . esc_html( (string) $entry->current_value . ' ' . $challenge->unit ) . '</span>';
		$html .= ascl_progress_bar( ascl_progress_percent( $entry, $challenge ) );
		$html .= '</li>';
	}

	$html .= '</ol>';

	return $html;
}

/**
 * Render the action bar.
 *
 * @param object $challenge Challenge row.
 * @param int    $user_id   Current user ID.
 * @return string
 */
function ascl_render_action( $challenge, $user_id ) {
	if ( ! $user_id ) {
		$html  = '<div class="ascl-guest">';
		$html .= '<h3>' . esc_html( ascl_label( 'guest_title' ) ) . '</h3>';
		$html .= '<p>' . esc_html( ascl_label( 'guest_text' ) ) . '</p>';
		$html .= '<a class="ascl-btn ascl-btn--primary" href="' . esc_url( ascl_membership_url() ) . '">' . esc_html( ascl_label( 'register' ) ) . '</a>';
		$html .= '<a class="ascl-btn" href="' . esc_url( wp_login_url( get_permalink() ) ) . '">' . esc_html( ascl_label( 'login' ) ) . '</a>';
		$html .= '</div>';

		return $html;
	}

	$entry  = ascl_get_user_entry( (int) $challenge->id, $user_id );
	$joined = (bool) $entry;
	$html   = '<div class="ascl-action" data-challenge="' . esc_attr( (int) $challenge->id ) . '">';

	if ( ! $joined ) {
		$html .= '<button type="button" class="ascl-btn ascl-btn--primary ascl-join">' . esc_html( ascl_label( 'join' ) ) . '</button>';
	} else {
		$html .= '<span class="ascl-joined">' . esc_html( ascl_label( 'joined' ) ) . '</span>';
		$html .= '<form class="ascl-progress-form">';
		$html .= '<label><span>' . esc_html( ascl_label( 'log_progress' ) ) . '</span>';
		$html .= '<input type="number" min="0" name="ascl_value" value="' . esc_attr( (int) $entry->current_value ) . '" required /></label>';
		$html .= '<button type="submit" class="ascl-btn ascl-btn--primary">' . esc_html( ascl_label( 'log_progress' ) ) . '</button>';
		$html .= '</form>';
	}

	$html .= '<p class="ascl-msg" role="status" aria-live="polite"></p>';
	$html .= '</div>';

	return $html;
}

/**
 * Full leaderboard shortcode.
 *
 * @return string
 */
function ascl_render_board() {
	ascl_enqueue_assets();

	$challenges = ascl_get_challenges( 'active' );

	if ( empty( $challenges ) ) {
		return '<div class="ascl-board"><p>' . esc_html( ascl_label( 'no_challenges' ) ) . '</p></div>';
	}

	$active = $challenges[0];
	$user_id = get_current_user_id();

	$html  = '<div class="ascl-board" dir="' . ( 'ar' === ascl_language() ? 'rtl' : 'ltr' ) . '">';
	$html .= '<header class="ascl-header"><h2>' . esc_html( ascl_label( 'title' ) ) . '</h2></header>';
	$html .= ascl_render_tabs( $challenges, $active );

	foreach ( $challenges as $challenge ) {
		$entries = ascl_get_challenge_entries( (int) $challenge->id );
		$selected = (int) $challenge->id === (int) $active->id;

		$html .= '<section class="ascl-panel' . ( $selected ? ' is-active' : '' ) . '" data-challenge="' . esc_attr( (int) $challenge->id ) . '"' . ( $selected ? '' : ' hidden' ) . '>';
		$html .= '<article class="ascl-hero">';
		$html .= '<div class="ascl-hero-main"><h3>' . esc_html( ascl_challenge_title( $challenge ) ) . '</h3>';
		$html .= '<p>' . esc_html( ascl_challenge_desc( $challenge ) ) . '</p>';
		$html .= '<p class="ascl-goal">' . esc_html( ascl_label( 'goal' ) ) . ': <strong>' . esc_html( (string) $challenge->target_value . ' ' . $challenge->unit ) . '</strong></p>';
		$html .= '</div>';
		$html .= '<div class="ascl-hero-side"><span class="ascl-reward" aria-label="' . esc_attr( ascl_label( 'reward' ) ) . '">' . esc_html( ascl_challenge_reward( $challenge ) ) . '</span>';
		$html .= '<span class="ascl-count">' . esc_html( (string) count( $entries ) . ' ' . ascl_label( 'participants' ) ) . '</span></div>';
		$html .= '</article>';
		$html .= '<h3 class="ascl-subtitle">' . esc_html( ascl_label( 'podium' ) ) . '</h3>';
		$html .= ascl_render_podium( $entries, $challenge );
		$html .= ascl_render_ranks( $entries, $challenge, $user_id );
		$html .= ascl_render_action( $challenge, $user_id );
		$html .= '</section>';
	}

	$html .= '</div>';

	return $html;
}
add_shortcode( 'aktif_leaderboard', 'ascl_render_board' );

/**
 * Compact preview shortcode.
 *
 * @return string
 */
function ascl_render_preview() {
	ascl_enqueue_assets();

	$challenges = ascl_get_challenges( 'active' );

	if ( empty( $challenges ) ) {
		return '';
	}

	$challenge = $challenges[0];
	$entries   = ascl_get_challenge_entries( (int) $challenge->id );
	$ids       = get_option( 'ascl_page_ids', array() );
	$page_url  = isset( $ids['tr'] ) ? get_permalink( (int) $ids['tr'] ) : home_url( '/aylik-meydan-okumalar/' );

	$html  = '<section class="as-leaderboard-card" dir="' . ( 'ar' === ascl_language() ? 'rtl' : 'ltr' ) . '">';
	$html .= '<header><h2>' . esc_html( ascl_label( 'preview_title' ) ) . '</h2><p>' . esc_html( ascl_challenge_title( $challenge ) ) . '</p></header>';

	$rows = array();
	foreach ( array_slice( $entries, 0, 3 ) as $entry ) {
		$rows[] = array(
			(string) $entry->display_name,
			(string) $entry->current_value,
			(string) $challenge->unit,
			min( 100, max( 6, (int) round( ( (float) $entry->current_value / max( 1, (float) $challenge->target_value ) ) * 100 ) ) ),
		);
	}
	if ( empty( $rows ) ) {
		$rows = array(
			array( 'Ayşe K.', '5000', 'kcal', 100 ),
			array( 'Mehmet D.', '4300', 'kcal', 86 ),
			array( 'Zeynep A.', '3600', 'kcal', 72 ),
		);
	}
	foreach ( $rows as $i => $row ) {
		$html .= '<div class="as-leaderboard-row">';
		$html .= '<span class="as-leaderboard-rank">' . ( $i + 1 ) . '</span>';
		$html .= '<span class="as-leaderboard-name">' . esc_html( $row[0] )
			. '<span class="as-leaderboard-bar"><span style="width:' . (int) $row[3] . '%"></span></span></span>';
		$html .= '<span class="as-leaderboard-kcal">' . esc_html( $row[1] . ' ' . $row[2] ) . '</span>';
		$html .= '</div>';
	}
	$arrow = 'ar' === ascl_language() ? '&#8592;' : '&#8594;';
	$html .= '<a class="as-btn as-btn--primary" href="' . esc_url( $page_url ) . '">' . esc_html( ascl_label( 'view_all' ) ) . ' <span aria-hidden="true">' . $arrow . '</span></a>';
	$html .= '</section>';

	return $html;
}
add_shortcode( 'aktif_leaderboard_preview', 'ascl_render_preview' );

/**
 * My active challenges card for the member dashboard.
 *
 * @param int $user_id Member user ID.
 * @return string
 */
function ascl_my_challenges_card( $user_id ) {
	global $wpdb;

	$user_id = absint( $user_id );
	if ( ! $user_id ) {
		return '';
	}

	$rows = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT e.*, c.target_value, c.unit, c.title_tr, c.title_en, c.title_ar FROM ' . ascl_challenge_entries_table() . ' e INNER JOIN ' . ascl_challenges_table() . ' c ON c.id = e.challenge_id WHERE e.user_id = %d AND c.status = %s ORDER BY e.updated_at DESC LIMIT 5', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$user_id,
			'active'
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	$html = '<section class="ascl-my"><h3>' . esc_html( ascl_label( 'my_challenges' ) ) . '</h3>';

	if ( empty( $rows ) ) {
		$html .= '<p>' . esc_html( ascl_label( 'no_challenges' ) ) . '</p>';
	} else {
		$html .= '<ul>';
		foreach ( (array) $rows as $row ) {
			$title    = ascl_challenge_title( $row );
			$percent  = ascl_progress_percent( $row, $row );
			$html    .= '<li><span>' . esc_html( $title ) . '</span><span>' . esc_html( (string) $row->current_value . ' ' . $row->unit ) . '</span>' . ascl_progress_bar( $percent ) . '</li>';
		}
		$html .= '</ul>';
	}

	$html .= '</section>';

	return $html;
}

/**
 * Admin management UI (shared by wp-admin and the front-end Yönetim panel).
 *
 * @param bool $front Whether to return a fragment for the front-end.
 * @return string|void
 */
function ascl_admin_page( $front = false ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return '';
	}

	$notice = isset( $_GET['ascl_notice'] ) ? sanitize_key( wp_unslash( $_GET['ascl_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$challenges = ascl_get_challenges();
	$editing = null;

	if ( ! empty( $_GET['ascl_edit'] ) ) {
		$editing = ascl_get_challenge( absint( $_GET['ascl_edit'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	$values = $editing ? (array) $editing : array(
		'id' => 0,
		'title_tr' => '',
		'title_en' => '',
		'title_ar' => '',
		'desc_tr' => '',
		'desc_en' => '',
		'desc_ar' => '',
		'unit' => '',
		'target_value' => 0,
		'start_date' => gmdate( 'Y-m-01' ),
		'end_date' => gmdate( 'Y-m-t' ),
		'status' => 'active',
	);

	$html = '<div class="ascl-admin">';

	if ( 'saved' === $notice ) {
		$html .= '<div class="notice notice-success"><p>' . esc_html( ascl_label( 'saved_ok' ) ) . '</p></div>';
	}

	$html .= '<h2>' . esc_html( ascl_label( 'manage' ) ) . '</h2>';
	$html .= '<form method="post" class="ascl-admin-form">';
	$html .= '<input type="hidden" name="ascl_action" value="save_challenge" />';
	$html .= wp_nonce_field( 'ascl_admin_action', '_wpnonce', true, false );
	$html .= '<input type="hidden" name="id" value="' . esc_attr( (int) $values['id'] ) . '" />';

	foreach ( array( 'title_tr', 'title_en', 'title_ar' ) as $field ) {
		$html .= '<label>' . esc_html( ascl_label( $field ) ) . '<input type="text" name="' . esc_attr( $field ) . '" value="' . esc_attr( (string) $values[ $field ] ) . '" /></label>';
	}

	foreach ( array( 'desc_tr', 'desc_en', 'desc_ar' ) as $field ) {
		$html .= '<label>' . esc_html( str_replace( 'title_', 'desc_', $field ) ) . '<textarea name="' . esc_attr( $field ) . '" rows="2">' . esc_textarea( (string) $values[ $field ] ) . '</textarea></label>';
	}

	$html .= '<label>' . esc_html( ascl_label( 'unit' ) ) . '<input type="text" name="unit" value="' . esc_attr( (string) $values['unit'] ) . '" /></label>';
	$html .= '<label>' . esc_html( ascl_label( 'target' ) ) . '<input type="number" min="0" name="target_value" value="' . esc_attr( (int) $values['target_value'] ) . '" /></label>';
	$html .= '<label>' . esc_html( ascl_label( 'start' ) ) . '<input type="date" name="start_date" value="' . esc_attr( substr( (string) $values['start_date'], 0, 10 ) ) . '" /></label>';
	$html .= '<label>' . esc_html( ascl_label( 'end' ) ) . '<input type="date" name="end_date" value="' . esc_attr( substr( (string) $values['end_date'], 0, 10 ) ) . '" /></label>';
	$html .= '<label>' . esc_html( ascl_label( 'status' ) ) . '<select name="status"><option value="active"' . selected( $values['status'], 'active', false ) . '>' . esc_html( ascl_label( 'active' ) ) . '</option><option value="completed"' . selected( $values['status'], 'completed', false ) . '>' . esc_html( ascl_label( 'completed' ) ) . '</option></select></label>';
	$html .= '<button type="submit" class="ascl-btn ascl-btn--primary">' . esc_html( ascl_label( 'save' ) ) . '</button>';
	$html .= '</form>';

	$html .= '<table class="ascl-admin-table"><thead><tr><th>ID</th><th>' . esc_html( ascl_label( 'title_tr' ) ) . '</th><th>' . esc_html( ascl_label( 'status' ) ) . '</th><th>' . esc_html( ascl_label( 'edit' ) ) . '</th></tr></thead><tbody>';

	foreach ( $challenges as $challenge ) {
		$html .= '<tr><td>' . esc_html( (int) $challenge->id ) . '</td><td>' . esc_html( ascl_challenge_title( $challenge ) ) . '</td><td>' . esc_html( ascl_label( $challenge->status ) ) . '</td>';
		$html .= '<td><a class="ascl-btn" href="' . esc_url( add_query_arg( 'ascl_edit', (int) $challenge->id ) ) . '">' . esc_html( ascl_label( 'edit' ) ) . '</a></td></tr>';
	}

	$html .= '</tbody></table></div>';

	if ( $front ) {
		return $html;
	}

	echo '<div class="wrap">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Handle admin form submissions.
 */
function ascl_handle_admin_post() {
	if ( empty( $_POST['ascl_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}

	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	check_admin_referer( 'ascl_admin_action' );

	ascl_save_challenge( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	wp_safe_redirect( add_query_arg( 'ascl_notice', 'saved', wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=aktif-spor-challenges' ) ) );
	exit;
}
add_action( 'admin_post_ascl_save_challenge', 'ascl_handle_admin_post' );
add_action( 'admin_post_ascl_action', 'ascl_handle_admin_post' );

/**
 * Handle challenge management forms submitted from the front-end panel.
 */
function ascl_maybe_handle_front_post() {
	if ( ! is_admin() && ! empty( $_POST['ascl_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		ascl_handle_admin_post();
	}
}
add_action( 'template_redirect', 'ascl_maybe_handle_front_post', 5 );

/**
 * AJAX: join.
 */
function ascl_ajax_join() {
	check_ajax_referer( 'ascl_action', 'nonce' );

	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => ascl_label( 'login' ) ) );
	}

	$result = ascl_join( isset( $_POST['challenge_id'] ) ? absint( $_POST['challenge_id'] ) : 0, get_current_user_id() );

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}

	wp_send_json_success( array( 'message' => ascl_label( 'joined_ok' ) ) );
}
add_action( 'wp_ajax_ascl_join', 'ascl_ajax_join' );

/**
 * AJAX: log progress.
 */
function ascl_ajax_progress() {
	check_ajax_referer( 'ascl_action', 'nonce' );

	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => ascl_label( 'login' ) ) );
	}

	$result = ascl_log_progress(
		isset( $_POST['challenge_id'] ) ? absint( $_POST['challenge_id'] ) : 0,
		get_current_user_id(),
		isset( $_POST['value'] ) ? absint( $_POST['value'] ) : 0
	);

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}

	wp_send_json_success( array( 'message' => ascl_label( 'progress_saved' ) ) );
}
add_action( 'wp_ajax_ascl_progress', 'ascl_ajax_progress' );

/**
 * AJAX: save challenge (admin).
 */
function ascl_ajax_save_challenge() {
	check_ajax_referer( 'ascl_action', 'nonce' );

	$result = ascl_save_challenge( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => $result->get_error_message() ) );
	}

	wp_send_json_success( array( 'message' => ascl_label( 'saved_ok' ), 'id' => (int) $result ) );
}
add_action( 'wp_ajax_ascl_save_challenge', 'ascl_ajax_save_challenge' );

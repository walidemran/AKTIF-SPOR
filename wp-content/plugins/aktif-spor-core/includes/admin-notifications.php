<?php
/**
 * Yönetici bildirim sayfası ve e-posta bildirimleri.
 *
 * Sayfa yapısı:
 *   - Yönetici menüsü altında "Bildirimler" sayfası (okunmamış sayısı rozeti).
 *   - Bildirim listesi + "okundu" işaretleme.
 *   - Basit SMTP yapılandırması (wp_mail filter ile).
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Bildirimler sayfası artık AKTİF SPOR üst menüsünün bir alt sayfasıdır
 * (bkz. includes/admin-management.php). Eski tek başına menü kaydı kaldırıldı.
 */

/**
 * Bildirimler sayfasını görüntüler.
 */
function aktif_spor_core_render_notifications_page() {
	global $wpdb;

	$table = aktif_spor_core_notifications_table();

	// "Tümünü okundu işaretle" isteği — yalnızca yönetici bildirimlerini (user_id = 0) işaretler.
	if ( isset( $_POST['aktif_spor_mark_all_read'] ) && check_admin_referer( 'aktif_spor_mark_all_read' ) ) {
		$wpdb->update( $table, [ 'status' => 'read' ], [ 'status' => 'unread', 'user_id' => 0 ] );
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Tüm yönetici bildirimleri okundu olarak işaretlendi.', 'aktif-spor-core' ) . '</p></div>';
	}

	// Tek tek okundu işaretleme.
	if ( isset( $_POST['aktif_spor_mark_read'] ) && check_admin_referer( 'aktif_spor_mark_read' ) ) {
		$id = absint( $_POST['notification_id'] );
		if ( $id ) {
			$wpdb->update( $table, [ 'status' => 'read' ], [ 'id' => $id ] );
		}
	}

	// Silme.
	if ( isset( $_POST['aktif_spor_delete_notification'] ) && check_admin_referer( 'aktif_spor_delete_notification' ) ) {
		$id = absint( $_POST['notification_id'] );
		if ( $id ) {
			aktif_spor_core_delete_notification( $id );
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Bildirim silindi.', 'aktif-spor-core' ) . '</p></div>';
		}
	}

	// Bildirimleri getir (yönetici bildirimleri: user_id = 0; en yeni 100).
	$notifications = $wpdb->get_results(
		"SELECT * FROM $table WHERE user_id = 0 ORDER BY created_at DESC LIMIT 100"
	);

	$unread_count = aktif_spor_core_unread_notifications_count( 0 );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'AKTİF SPOR Bildirimler', 'aktif-spor-core' ); ?></h1>

		<?php if ( $unread_count > 0 ) : ?>
			<div class="notice notice-info">
				<p><?php printf( esc_html__( '%d okunmamış bildiriminiz var.', 'aktif-spor-core' ), $unread_count ); ?></p>
			</div>
		<?php endif; ?>

		<form method="post" style="margin-bottom: 12px;">
			<?php wp_nonce_field( 'aktif_spor_mark_all_read' ); ?>
			<button type="submit" name="aktif_spor_mark_all_read" class="button">
				<?php esc_html_e( 'Tümünü Okundu İşaretle', 'aktif-spor-core' ); ?>
			</button>
		</form>

		<table class="wp-list-table widefat fixed striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Tarih', 'aktif-spor-core' ); ?></th>
					<th><?php esc_html_e( 'Tip', 'aktif-spor-core' ); ?></th>
					<th><?php esc_html_e( 'Mesaj', 'aktif-spor-core' ); ?></th>
					<th><?php esc_html_e( 'Durum', 'aktif-spor-core' ); ?></th>
					<th><?php esc_html_e( 'İşlem', 'aktif-spor-core' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $notifications ) ) : ?>
					<tr><td colspan="5"><?php esc_html_e( 'Henüz bildirim yok.', 'aktif-spor-core' ); ?></td></tr>
				<?php else : ?>
					<?php foreach ( $notifications as $n ) : ?>
						<tr class="<?php echo $n->status === 'unread' ? 'unread' : ''; ?>">
							<td><?php echo esc_html( $n->created_at ); ?></td>
							<td><code><?php echo esc_html( $n->type ); ?></code></td>
							<td><?php echo esc_html( $n->message ); ?></td>
							<td>
								<?php if ( $n->status === 'unread' ) : ?>
									<span class="status-unread" style="color:#d63638;font-weight:600;"><?php esc_html_e( 'Okunmamış', 'aktif-spor-core' ); ?></span>
								<?php else : ?>
									<span style="color:#666;"><?php esc_html_e( 'Okundu', 'aktif-spor-core' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( $n->status === 'unread' ) : ?>
									<form method="post" style="display:inline;">
										<?php wp_nonce_field( 'aktif_spor_mark_read' ); ?>
										<input type="hidden" name="notification_id" value="<?php echo esc_attr( $n->id ); ?>">
										<button type="submit" name="aktif_spor_mark_read" class="button button-small">
											<?php esc_html_e( 'Okundu', 'aktif-spor-core' ); ?>
										</button>
									</form>
								<?php endif; ?>
								<form method="post" style="display:inline;">
									<?php wp_nonce_field( 'aktif_spor_delete_notification' ); ?>
									<input type="hidden" name="notification_id" value="<?php echo esc_attr( $n->id ); ?>">
									<button type="submit" name="aktif_spor_delete_notification" class="button button-small" onclick="return confirm('<?php echo esc_js( __( 'Bu bildirimi silmek istediğinize emin misiniz?', 'aktif-spor-core' ) ); ?>');">
										<?php esc_html_e( 'Sil', 'aktif-spor-core' ); ?>
									</button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php
}

/**
 * Dashboard'da okunmamış bildirim uyarısı gösterir.
 */
function aktif_spor_core_admin_notification_notice() {
	$unread_count = aktif_spor_core_unread_notifications_count( 0 );

	if ( $unread_count < 1 ) {
		return;
	}

	$page_url = admin_url( 'admin.php?page=aktif-spor-notifications' );
	?>
	<div class="notice notice-warning">
		<p>
			<?php
			printf(
				esc_html__( 'AKTİF SPOR: %d okunmamış bildiriminiz var. %s', 'aktif-spor-core' ),
				$unread_count,
				'<a href="' . esc_url( $page_url ) . '">' . esc_html__( 'Bildirimleri görüntüle', 'aktif-spor-core' ) . '</a>'
			);
			?>
		</p>
	</div>
	<?php
}
add_action( 'admin_notices', 'aktif_spor_core_admin_notification_notice' );

/**
 * E-posta gönderimi: wp_mail'i SMTP üzerinden göndermek için yapılandırır.
 *
 * Not: Gmail/SMTP bilgileri wp-config.php veya wp_options'tan alınır.
 * Örnek wp-config tanımı:
 *   define( 'AKTIF_SPOR_SMTP_HOST', 'smtp.gmail.com' );
 *   define( 'AKTIF_SPOR_SMTP_PORT', 587 );
 *   define( 'AKTIF_SPOR_SMTP_USER', 'user@gmail.com' );
 *   define( 'AKTIF_SPOR_SMTP_PASS', 'app-password' );
 *   define( 'AKTIF_SPOR_SMTP_FROM', 'user@gmail.com' );
 *   define( 'AKTIF_SPOR_SMTP_FROM_NAME', 'AKTİF SPOR' );
 */
function aktif_spor_core_configure_smtp( PHPMailer\PHPMailer\PHPMailer $phpmailer ) {
	$host = defined( 'AKTIF_SPOR_SMTP_HOST' ) ? AKTIF_SPOR_SMTP_HOST : '';
	$port = defined( 'AKTIF_SPOR_SMTP_PORT' ) ? AKTIF_SPOR_SMTP_PORT : 587;
	$user = defined( 'AKTIF_SPOR_SMTP_USER' ) ? AKTIF_SPOR_SMTP_USER : '';
	$pass = defined( 'AKTIF_SPOR_SMTP_PASS' ) ? AKTIF_SPOR_SMTP_PASS : '';

	if ( empty( $host ) || empty( $user ) || empty( $pass ) ) {
		return; // SMTP yapılandırılmamışsa varsayılan wp_mail davranışını kullan.
	}

	$phpmailer->isSMTP();
	$phpmailer->Host       = $host;
	$phpmailer->Port       = $port;
	$phpmailer->SMTPAuth   = true;
	$phpmailer->Username   = $user;
	$phpmailer->Password   = $pass;
	$phpmailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
	$phpmailer->From       = defined( 'AKTIF_SPOR_SMTP_FROM' ) ? AKTIF_SPOR_SMTP_FROM : $user;
	$phpmailer->FromName   = defined( 'AKTIF_SPOR_SMTP_FROM_NAME' ) ? AKTIF_SPOR_SMTP_FROM_NAME : 'AKTİF SPOR';
}
add_action( 'phpmailer_init', 'aktif_spor_core_configure_smtp' );

/**
 * E-posta gönderir (wp_mail ile; SMTP yapılandırması phpmailer_init'e bağlı).
 *
 * @param string $to      Alıcı e-posta.
 * @param string $subject Konu (Türkçe).
 * @param string $message İçerik (Türkçe, HTML değil).
 * @return bool Gönderildiyse true.
 */
function aktif_spor_core_send_email( $to, $subject, $message ) {
	if ( empty( $to ) ) {
		return false;
	}

	$headers = [ 'Content-Type: text/html; charset=UTF-8' ];
	$body    = '<html><body><p>' . nl2br( esc_html( $message ) ) . '</p></body></html>';

	return wp_mail( $to, $subject, $body, $headers );
}

/* -------------------------------------------------------------------------
 * Olay hook'ları (Tasks 4-5'ten gelen olaylara bağlanır)
 * ---------------------------------------------------------------------- */

/**
 * Yeni üye kaydında admin'e bildirim + üyeye hoş geldin e-postası.
 */
function aktif_spor_core_on_user_register( $user_id ) {
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return;
	}

	// Admin bildirimi.
	aktif_spor_core_create_notification(
		0,
		'member_registered',
		$user_id,
		sprintf(
			/* translators: %s: kullanıcı adı */
			__( 'Yeni üye kaydı: %s (%s)', 'aktif-spor-core' ),
			$user->display_name,
			$user->user_email
		)
	);

	// Üyeye hoş geldin e-postası.
	aktif_spor_core_send_email(
		$user->user_email,
		__( 'AKTİF SPOR\'a hoş geldiniz!', 'aktif-spor-core' ),
		sprintf(
			/* translators: %s: üye adı */
			__( 'Merhaba %s,', 'aktif-spor-core' ) . "\n\n" .
			__( 'AKTİF SPOR spor kompleksine üye olduğunuz için teşekkür ederiz. Profilinizi ve rezervasyonlarınızı yönetmek için giriş yapabilirsiniz.', 'aktif-spor-core' ) . "\n\n" .
			__( 'Saygılarımızla,', 'aktif-spor-core' ) . "\n" .
			__( 'AKTİF SPOR Ekibi', 'aktif-spor-core' ),
			$user->display_name
		)
	);
}
add_action( 'user_register', 'aktif_spor_core_on_user_register' );

/**
 * Rezervasyon onaylandığında üye + admin'e bildirim.
 */
function aktif_spor_core_on_booking_confirmed( $booking_id, $user_id ) {
	aktif_spor_core_create_notification(
		$user_id,
		'booking_confirmed',
		$booking_id,
		__( 'Rezervasyonunuz onaylandı. Detaylar için profil sayfanızı ziyaret edin.', 'aktif-spor-core' )
	);

	aktif_spor_core_create_notification(
		0,
		'booking_confirmed',
		$booking_id,
		sprintf(
			/* translators: %d: booking ID */
			__( 'Yeni rezervasyon onaylandı (ID: %d).', 'aktif-spor-core' ),
			$booking_id
		)
	);

	// Üyeye e-posta.
	$member = get_userdata( $user_id );
	if ( $member ) {
		aktif_spor_core_send_email(
			$member->user_email,
			__( 'Rezervasyon Onayı - AKTİF SPOR', 'aktif-spor-core' ),
			sprintf(
				/* translators: %d: booking ID */
				__( 'Merhaba, rezervasyonunuz (ID: %d) başarıyla onaylanmıştır. Detaylar için profil sayfanızı kontrol edin.', 'aktif-spor-core' ),
				$booking_id
			)
		);
	}
}

/**
 * Rezervasyon iptal edildiğinde üye + admin'e bildirim.
 */
function aktif_spor_core_on_booking_cancelled( $booking_id, $user_id ) {
	aktif_spor_core_create_notification(
		$user_id,
		'booking_cancelled',
		$booking_id,
		__( 'Rezervasyonunuz iptal edildi. Detaylar için profil sayfanızı ziyaret edin.', 'aktif-spor-core' )
	);

	aktif_spor_core_create_notification(
		0,
		'booking_cancelled',
		$booking_id,
		sprintf(
			/* translators: %d: booking ID */
			__( 'Rezervasyon iptal edildi (ID: %d).', 'aktif-spor-core' ),
			$booking_id
		)
	);

	$member = get_userdata( $user_id );
	if ( $member ) {
		aktif_spor_core_send_email(
			$member->user_email,
			__( 'Rezervasyon İptali - AKTİF SPOR', 'aktif-spor-core' ),
			sprintf(
				/* translators: %d: booking ID */
				__( 'Merhaba, rezervasyonunuz (ID: %d) iptal edilmiştir.', 'aktif-spor-core' ),
				$booking_id
			)
		);
	}
}

/**
 * Rezervasyon oluşturulduğunda (Task 5 hook) bildirim gönderir.
 *
 * Task 5'te rezervasyonlar doğrudan "confirmed" durumu ile kaydedilir;
 * bu nedenle "booking_created" bizim akışımızda "rezervasyon onaylandı"
 * ile eş anlamlıdır. Ayrı bir onay adımı eklenirse buraya ayrı bir hook
 * (ör. aktif_spor_core_booking_confirmed) bağlanmalıdır.
 */
function aktif_spor_core_on_booking_created_hook( $booking_id, $user_id ) {
	aktif_spor_core_on_booking_confirmed( $booking_id, $user_id );
}
add_action( 'aktif_spor_core_booking_created', 'aktif_spor_core_on_booking_created_hook', 10, 2 );

/**
 * Rezervasyon durumu değiştiğinde (Task 5 hook) bildirim gönderir.
 */
function aktif_spor_core_on_booking_status_changed_hook( $booking_id, $status, $previous ) {
	// İptal bildirimi.
	if ( 'cancelled' === $status && 'cancelled' !== $previous ) {
		$booking = aktif_spor_core_get_booking( $booking_id );
		if ( $booking ) {
			aktif_spor_core_on_booking_cancelled( $booking_id, (int) $booking->user_id );
		}
	}
}
add_action( 'aktif_spor_core_booking_status_changed', 'aktif_spor_core_on_booking_status_changed_hook', 10, 3 );

/**
 * Rescheduled booking: member + admin on-site notice and member email.
 *
 * @param int    $booking_id Booking ID.
 * @param int    $user_id    Member user ID.
 * @param string $old_start  Previous start datetime.
 * @param string $new_start  New start datetime.
 */
function asba_on_booking_rescheduled( $booking_id, $user_id, $old_start, $new_start ) {
	$message = sprintf(
		/* translators: 1: old date/time, 2: new date/time */
		__( 'Rezervasyonunuzun tarihi/saati güncellendi: %1$s → %2$s.', 'aktif-spor-core' ),
		aktif_spor_core_format_datetime_turkish( $old_start ),
		aktif_spor_core_format_datetime_turkish( $new_start )
	);

	aktif_spor_core_create_notification( absint( $user_id ), 'booking_rescheduled', absint( $booking_id ), $message );
	aktif_spor_core_create_notification(
		0,
		'booking_rescheduled',
		absint( $booking_id ),
		sprintf(
			/* translators: %d: booking ID */
			__( 'Rezervasyon yeniden planlandı (ID: %d).', 'aktif-spor-core' ),
			absint( $booking_id )
		)
	);

	$member = get_userdata( absint( $user_id ) );
	if ( $member ) {
		aktif_spor_core_send_email(
			$member->user_email,
			__( 'Rezervasyon Güncellendi - AKTİF SPOR', 'aktif-spor-core' ),
			$message
		);
	}
}
add_action( 'aktif_spor_core_booking_rescheduled', 'asba_on_booking_rescheduled', 10, 4 );

/**
 * Kredi eklendiğinde üye + admin'e bildirim.
 *
 * Bu hook Task 7'nin satın alma akışında çağrılacaktır.
 */
function aktif_spor_core_on_credit_added( $member_id, $amount ) {
	aktif_spor_core_create_notification(
		$member_id,
		'credit_added',
		$member_id,
		sprintf(
			/* translators: %d: kredi miktarı */
			__( 'Hesabınıza %d kredi eklendi.', 'aktif-spor-core' ),
			$amount
		)
	);

	aktif_spor_core_create_notification(
		0,
		'credit_added',
		$member_id,
		sprintf(
			/* translators: %d: kredi, %d: üye ID */
			__( 'Üyeye %d kredi eklendi (Üye ID: %d).', 'aktif-spor-core' ),
			$amount,
			$member_id
		)
	);

	$member = get_userdata( $member_id );
	if ( $member ) {
		aktif_spor_core_send_email(
			$member->user_email,
			__( 'Kredi Eklendi - AKTİF SPOR', 'aktif-spor-core' ),
			sprintf(
				/* translators: %d: kredi miktarı */
				__( 'Merhaba, hesabınıza %d kredi eklendi. Yeni bakiyenizi profil sayfanızdan kontrol edebilirsiniz.', 'aktif-spor-core' ),
				$amount
			)
		);
	}
}

/**
 * Kredi değiştiğinde (Task 4 hook) bildirim gönderir — sadece pozitif (ekleme) için.
 */
function aktif_spor_core_on_credits_changed_hook( $user_id, $amount, $balance, $reason ) {
	if ( $amount > 0 ) {
		aktif_spor_core_on_credit_added( $user_id, $amount );
	}
}
add_action( 'aktif_spor_core_member_credits_changed', 'aktif_spor_core_on_credits_changed_hook', 10, 4 );

/**
 * Genel admin uyarısı oluşturur.
 *
 * @param string $message Türkçe uyarı metni.
 * @return int|bool Bildirim ID'si veya false.
 */
function aktif_spor_core_admin_alert( $message ) {
	return aktif_spor_core_create_notification( 0, 'admin_alert', 0, $message );
}

/**
 * Üye bildirimlerini okundu olarak işaretler (tek tek veya tümü).
 *
 * Yalnızca giriş yapmış kullanıcının kendi bildirimleri işaretlenir;
 * başkalarının kayıtlarına dokunulmaz.
 */
function aktif_spor_core_member_notifications_mark_read_handler() {
	if ( ! is_user_logged_in() ) {
		wp_die( esc_html__( 'Bildirimlerinizi işaretlemek için giriş yapmalısınız.', 'aktif-spor-core' ) );
	}

	check_admin_referer( 'aktif_spor_member_notifications_mark_read' );

	global $wpdb;
	$table             = aktif_spor_core_notifications_table();
	$notification_id   = isset( $_POST['notification_id'] ) ? absint( $_POST['notification_id'] ) : 0;
	$user_id           = get_current_user_id();

	if ( $notification_id > 0 ) {
		$wpdb->update(
			$table,
			[ 'status' => 'read' ],
			[ 'id' => $notification_id, 'user_id' => $user_id ]
		);
	} else {
		$wpdb->update(
			$table,
			[ 'status' => 'read' ],
			[ 'user_id' => $user_id, 'status' => 'unread' ]
		);
	}

	$redirect = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	wp_safe_redirect( $redirect );
	exit;
}
add_action( 'admin_post_aktif_spor_member_notifications_mark_read', 'aktif_spor_core_member_notifications_mark_read_handler' );

/**
 * Üyenin site içi bildirimlerini listeler (front-end kısa kod).
 *
 * Kullanım: [aktif_spor_member_notifications]
 *
 * @param array<string,mixed> $atts Kısa kod ayarları (kullanılmıyor).
 * @return string HTML.
 */
function aktif_spor_core_member_notifications_shortcode( $atts = array() ) {
	if ( ! is_user_logged_in() ) {
		return '<p class="as-bildirimler-uyari">' . esc_html__( 'Bildirimlerinizi görmek için lütfen giriş yapın.', 'aktif-spor-core' ) . '</p>';
	}

	global $wpdb;
	$table   = aktif_spor_core_notifications_table();
	$user_id = get_current_user_id();

	$notifications = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM $table WHERE user_id = %d ORDER BY created_at DESC LIMIT 50", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- tablo adı yerel ve güvenli.
			$user_id
		)
	);

	$unread_count = aktif_spor_core_unread_notifications_count( $user_id );

	ob_start();
	?>
	<div class="as-bildirimler">
		<h2><?php esc_html_e( 'Bildirimlerim', 'aktif-spor-core' ); ?></h2>

		<?php if ( $unread_count > 0 ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="as-bildirim-tumunu-okundu">
				<?php wp_nonce_field( 'aktif_spor_member_notifications_mark_read' ); ?>
				<input type="hidden" name="action" value="aktif_spor_member_notifications_mark_read">
				<button type="submit" class="button"><?php esc_html_e( 'Tümünü Okundu İşaretle', 'aktif-spor-core' ); ?></button>
			</form>
		<?php endif; ?>

		<?php if ( empty( $notifications ) ) : ?>
			<p><?php esc_html_e( 'Henüz bildiriminiz yok.', 'aktif-spor-core' ); ?></p>
		<?php else : ?>
			<ul class="as-bildirim-listesi">
				<?php foreach ( $notifications as $n ) : ?>
					<?php $is_unread = ( 'unread' === $n->status ); ?>
					<li class="as-bildirim <?php echo $is_unread ? 'as-bildirim-okunmamis' : ''; ?>">
						<span class="as-bildirim-durum"><?php echo $is_unread ? esc_html__( 'Okunmadı', 'aktif-spor-core' ) : esc_html__( 'Okundu', 'aktif-spor-core' ); ?></span>
						<span class="as-bildirim-tarih"><?php echo esc_html( $n->created_at ); ?></span>
						<span class="as-bildirim-mesaj"><?php echo esc_html( $n->message ); ?></span>
						<?php if ( $is_unread ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="as-bildirim-okundu">
								<?php wp_nonce_field( 'aktif_spor_member_notifications_mark_read' ); ?>
								<input type="hidden" name="action" value="aktif_spor_member_notifications_mark_read">
								<input type="hidden" name="notification_id" value="<?php echo esc_attr( $n->id ); ?>">
								<button type="submit" class="button button-small"><?php esc_html_e( 'Okundu', 'aktif-spor-core' ); ?></button>
							</form>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'aktif_spor_member_notifications', 'aktif_spor_core_member_notifications_shortcode' );
<?php
/**
 * Member booking actions: reschedule (edit) and cancel.
 *
 * Secure wp_ajax endpoints + real-time availability + credit refunds +
 * on-site/email notifications. Works in TR / EN / AR.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Localised UI strings (no .mo compilation needed).
 *
 * @param string $key String key.
 * @return string
 */
function asba_label( $key ) {
	static $labels = null;

	if ( null === $labels ) {
		$lang = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'tr';
		$all  = array(
			'tr' => array(
				'actions'          => 'İşlemler',
				'edit'             => 'Düzenle',
				'cancel'           => 'İptal Et',
				'reschedule_title' => 'Rezervasyonu Yeniden Planla',
				'current'          => 'Mevcut rezervasyon',
				'new_date'         => 'Yeni tarih',
				'available_slots'  => 'Uygun saatler',
				'save'             => 'Değişiklikleri Kaydet',
				'close'            => 'Kapat',
				'confirm_cancel'   => 'Bu rezervasyonu iptal etmek istediğinizden emin misiniz? Kullanılan krediler bakiyenize iade edilecek.',
				'no_slots'         => 'Bu tarihte uygun saat bulunmuyor.',
				'slot_required'    => 'Lütfen bir saat seçin.',
				'reschedule_ok'    => 'Rezervasyonunuz yeni tarih ve saate güncellendi.',
				'cancel_ok'        => 'Rezervasyonunuz iptal edildi, kredileriniz iade edildi.',
				'error'            => 'İşlem tamamlanamadı. Lütfen tekrar deneyin.',
				'loading'          => 'Yükleniyor…',
				'service'          => 'Hizmet',
				'cancelled'        => 'İptal Edildi',
			),
			'en' => array(
				'actions'          => 'Actions',
				'edit'             => 'Edit',
				'cancel'           => 'Cancel',
				'reschedule_title' => 'Reschedule Booking',
				'current'          => 'Current booking',
				'new_date'         => 'New date',
				'available_slots'  => 'Available times',
				'save'             => 'Save Changes',
				'close'            => 'Close',
				'confirm_cancel'   => 'Are you sure you want to cancel this booking? Used credits will be refunded to your balance.',
				'no_slots'         => 'No available times on this date.',
				'slot_required'    => 'Please select a time.',
				'reschedule_ok'    => 'Your booking has been updated to the new date and time.',
				'cancel_ok'        => 'Your booking was cancelled and credits were refunded.',
				'error'            => 'Could not complete the operation. Please try again.',
				'loading'          => 'Loading…',
				'service'          => 'Service',
				'cancelled'        => 'Cancelled',
			),
			'ar' => array(
				'actions'          => 'الإجراءات',
				'edit'             => 'تعديل',
				'cancel'           => 'إلغاء الحجز',
				'reschedule_title' => 'إعادة جدولة الحجز',
				'current'          => 'الحجز الحالي',
				'new_date'         => 'التاريخ الجديد',
				'available_slots'  => 'الأوقات المتاحة',
				'save'             => 'حفظ التغييرات',
				'close'            => 'إغلاق',
				'confirm_cancel'   => 'هل أنت متأكد من إلغاء هذا الحجز؟ سيتم إعادة الرصيد المستخدم إلى حسابك.',
				'no_slots'         => 'لا توجد أوقات متاحة في هذا التاريخ.',
				'slot_required'    => 'يرجى اختيار وقت.',
				'reschedule_ok'    => 'تم تحديث حجزك إلى التاريخ والوقت الجديدين.',
				'cancel_ok'        => 'تم إلغاء حجزك وإعادة الرصيد إلى حسابك.',
				'error'            => 'تعذّر إكمال العملية. يرجى المحاولة مرة أخرى.',
				'loading'          => 'جار التحميل…',
				'service'          => 'الخدمة',
				'cancelled'        => 'ملغى',
			),
		);

		$labels = isset( $all[ $lang ] ) ? $all[ $lang ] : $all['tr'];
	}

	return isset( $labels[ $key ] ) ? $labels[ $key ] : $key;
}

/**
 * Find a conflicting booking, optionally excluding the booking being moved.
 *
 * @param string $type        Booking type.
 * @param int    $resource_id Trainer/hall ID.
 * @param string $start       Start datetime.
 * @param string $end         End datetime.
 * @param int    $exclude_id  Booking ID to ignore.
 * @param bool   $lock        Add FOR UPDATE.
 * @return int Conflicting booking ID or 0.
 */
function asba_find_conflict( $type, $resource_id, $start, $end, $exclude_id = 0, $lock = false ) {
	global $wpdb;

	$table = aktif_spor_core_bookings_table();
	$is_pt = 'pt' === $type;
	$sql   = $wpdb->prepare(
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

	if ( $lock ) {
		$sql .= ' FOR UPDATE';
	}

	return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}

/**
 * Count referees in a range excluding a booking (for reschedule availability).
 *
 * @param string $start      Start datetime.
 * @param string $end        End datetime.
 * @param int    $exclude_id Booking ID to ignore.
 * @return int
 */
function asba_count_referees( $start, $end, $exclude_id = 0 ) {
	global $wpdb;
	$table = aktif_spor_core_bookings_table();

	$sql = $wpdb->prepare(
		"SELECT COALESCE(SUM(referee_count),0) FROM {$table} WHERE booking_type = %s AND referee_count > 0 AND status <> %s AND start_datetime < %s AND end_datetime > %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		'hall',
		'cancelled',
		$end,
		$start
	);

	if ( $exclude_id ) {
		$sql .= $wpdb->prepare( ' AND id <> %d', absint( $exclude_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	return (int) $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}

/**
 * Available slots for a date, ignoring the booking being rescheduled.
 *
 * @param string $type        Booking type.
 * @param int    $resource_id Resource ID.
 * @param string $date        Y-m-d.
 * @param int    $duration    Duration in minutes.
 * @param int    $exclude_id  Booking ID to ignore.
 * @param int    $referees    Requested referees.
 * @return array<int,array<string,string>>
 */
function asba_available_slots( $type, $resource_id, $date, $duration, $exclude_id, $referees = 0 ) {
	$slots = aktif_spor_core_booking_slots_for_date( $date, $duration );
	$out   = array();

	foreach ( $slots as $slot ) {
		if ( ! aktif_spor_core_booking_interval_within_opening_hours( $date, $slot['time'], $duration ) ) {
			continue;
		}
		if ( ! aktif_spor_core_booking_is_future( $slot['start'] ) ) {
			continue;
		}
		if ( asba_find_conflict( $type, $resource_id, $slot['start'], $slot['end'], $exclude_id ) ) {
			continue;
		}
		if ( 'hall' === $type && $referees > 0 ) {
			$capacity = (int) aktif_spor_core_booking_referee_capacity();
			if ( asba_count_referees( $slot['start'], $slot['end'], $exclude_id ) + $referees > $capacity ) {
				continue;
			}
		}

		$out[] = array(
			'time'  => $slot['time'],
			'start' => $slot['start'],
			'end'   => $slot['end'],
		);
	}

	return $out;
}

/**
 * Reschedule a booking (date/time change) with full validation.
 *
 * @param int    $booking_id Booking ID.
 * @param int    $user_id    Current user ID.
 * @param string $date       New date (Y-m-d).
 * @param string $start_time New start time (H:i).
 * @return true|WP_Error
 */
function asba_reschedule_booking( $booking_id, $user_id, $date, $start_time ) {
	global $wpdb;

	$booking_id = absint( $booking_id );
	$booking    = aktif_spor_core_get_booking( $booking_id );

	if ( ! $booking ) {
		return new WP_Error( 'asba_not_found', asba_label( 'error' ) );
	}
	if ( (int) $booking->user_id !== absint( $user_id ) ) {
		return new WP_Error( 'asba_forbidden', asba_label( 'error' ) );
	}
	if ( ! in_array( (string) $booking->status, array( 'pending', 'confirmed' ), true ) ) {
		return new WP_Error( 'asba_status', asba_label( 'error' ) );
	}
	if ( ! aktif_spor_core_is_valid_booking_date( $date ) || ! aktif_spor_core_booking_date_is_allowed( $date ) ) {
		return new WP_Error( 'asba_date', asba_label( 'error' ) );
	}
	if ( ! preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/', $start_time ) ) {
		return new WP_Error( 'asba_time', asba_label( 'error' ) );
	}

	$old_start = (string) $booking->start_datetime;
	$old_end   = (string) $booking->end_datetime;
	$seconds   = strtotime( $old_end ) - strtotime( $old_start );
	$duration  = $seconds > 0 ? (int) round( $seconds / 60 ) : (int) aktif_spor_core_booking_pt_duration();

	if ( $duration < 1 ) {
		return new WP_Error( 'asba_duration', asba_label( 'error' ) );
	}
	if ( ! aktif_spor_core_booking_interval_within_opening_hours( $date, $start_time, $duration ) ) {
		return new WP_Error( 'asba_hours', asba_label( 'error' ) );
	}

	$start = $date . ' ' . $start_time . ':00';
	$end   = date( 'Y-m-d H:i:s', strtotime( $start ) + ( $duration * 60 ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date

	if ( ! aktif_spor_core_booking_is_future( $start ) ) {
		return new WP_Error( 'asba_past', asba_label( 'error' ) );
	}

	$type        = (string) $booking->booking_type;
	$resource_id = 'pt' === $type ? (int) $booking->trainer_id : (int) $booking->hall_id;
	$referees    = (int) $booking->referee_count;
	$table       = aktif_spor_core_bookings_table();

	$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

	$conflict = asba_find_conflict( $type, $resource_id, $start, $end, $booking_id, true );
	$taken    = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT id FROM {$table} WHERE active_slot = %s AND id <> %d AND status <> %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$start,
			$booking_id,
			'cancelled'
		)
	); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	$referee_over = false;
	if ( 'hall' === $type && $referees > 0 ) {
		$referee_over = ( asba_count_referees( $start, $end, $booking_id ) + $referees ) > (int) aktif_spor_core_booking_referee_capacity();
	}

	if ( $conflict || $taken || $referee_over ) {
		$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		return new WP_Error( 'asba_conflict', asba_label( 'error' ) );
	}

	$updated = $wpdb->update(
		$table,
		array(
			'start_datetime' => $start,
			'end_datetime'   => $end,
			'active_slot'    => $start,
			'updated_at'     => current_time( 'mysql' ),
		),
		array( 'id' => $booking_id ),
		array( '%s', '%s', '%s', '%s' ),
		array( '%d' )
	);

	if ( false === $updated ) {
		$wpdb->query( 'ROLLBACK' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		return new WP_Error( 'asba_update_failed', asba_label( 'error' ) );
	}

	$wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery

	/**
	 * Fires after a booking is rescheduled.
	 *
	 * @param int    $booking_id Booking ID.
	 * @param int    $user_id    Member user ID.
	 * @param string $old_start  Previous start datetime.
	 * @param string $new_start  New start datetime.
	 */
	do_action( 'aktif_spor_core_booking_rescheduled', $booking_id, absint( $user_id ), $old_start, $start );

	return true;
}

/**
 * Cancel a booking, free its slot, refund credits and notify the member.
 *
 * @param int $booking_id Booking ID.
 * @param int $user_id    Current user ID.
 * @return true|WP_Error
 */
function asba_cancel_booking( $booking_id, $user_id ) {
	$booking_id = absint( $booking_id );
	$booking    = aktif_spor_core_get_booking( $booking_id );

	if ( ! $booking ) {
		return new WP_Error( 'asba_not_found', asba_label( 'error' ) );
	}
	if ( (int) $booking->user_id !== absint( $user_id ) ) {
		return new WP_Error( 'asba_forbidden', asba_label( 'error' ) );
	}
	if ( ! in_array( (string) $booking->status, array( 'pending', 'confirmed' ), true ) ) {
		return new WP_Error( 'asba_status', asba_label( 'error' ) );
	}

	$result = aktif_spor_core_update_booking_status( $booking_id, 'cancelled' );
	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$credits = (int) $booking->credits_used;
	if ( $credits > 0 ) {
		$reason = sprintf(
			/* translators: %d: booking ID */
			__( 'Rezervasyon iptali iadesi (ID: %d)', 'aktif-spor-core' ),
			$booking_id
		);
		$balance = aktif_spor_core_adjust_member_credits( absint( $user_id ), $credits, $reason );
		if ( is_wp_error( $balance ) ) {
			return $balance;
		}
	}

	/**
	 * Fires after a booking cancellation (and optional credit refund).
	 *
	 * @param int $booking_id Booking ID.
	 * @param int $user_id    Member user ID.
	 * @param int $credits    Refunded credits.
	 */
	do_action( 'aktif_spor_core_booking_cancelled_refund', $booking_id, absint( $user_id ), $credits );

	return true;
}

/**
 * AJAX: return available slots for a date, excluding the booking being moved.
 */
function asba_ajax_slots() {
	check_ajax_referer( 'aktif_spor_booking_action', 'nonce', false );

	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => asba_label( 'error' ) ) );
	}

	$booking_id = absint( isset( $_POST['booking_id'] ) ? $_POST['booking_id'] : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$date       = sanitize_text_field( isset( $_POST['date'] ) ? wp_unslash( $_POST['date'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$booking    = aktif_spor_core_get_booking( $booking_id );

	if ( ! $booking || (int) $booking->user_id !== get_current_user_id() ) {
		wp_send_json_error( array( 'message' => asba_label( 'error' ) ) );
	}
	if ( ! aktif_spor_core_is_valid_booking_date( $date ) || ! aktif_spor_core_booking_date_is_allowed( $date ) ) {
		wp_send_json_error( array( 'message' => asba_label( 'error' ) ) );
	}

	$type        = (string) $booking->booking_type;
	$resource_id = 'pt' === $type ? (int) $booking->trainer_id : (int) $booking->hall_id;
	$seconds     = strtotime( $booking->end_datetime ) - strtotime( $booking->start_datetime );
	$duration    = $seconds > 0 ? (int) round( $seconds / 60 ) : (int) aktif_spor_core_booking_pt_duration();

	$slots = asba_available_slots( $type, $resource_id, $date, $duration, $booking_id, (int) $booking->referee_count );

	wp_send_json_success(
		array(
			'slots'   => $slots,
			'message' => empty( $slots ) ? asba_label( 'no_slots' ) : '',
		)
	);
}
add_action( 'wp_ajax_aktif_spor_booking_slots', 'asba_ajax_slots' );

/**
 * AJAX: reschedule a booking.
 */
function asba_ajax_reschedule() {
	check_ajax_referer( 'aktif_spor_booking_action', 'nonce', false );

	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => asba_label( 'error' ) ) );
	}

	$booking_id = absint( isset( $_POST['booking_id'] ) ? $_POST['booking_id'] : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$date       = sanitize_text_field( isset( $_POST['date'] ) ? wp_unslash( $_POST['date'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$time       = sanitize_text_field( isset( $_POST['time'] ) ? wp_unslash( $_POST['time'] ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

	$result = asba_reschedule_booking( $booking_id, get_current_user_id(), $date, $time );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => asba_label( 'error' ) ) );
	}

	$booking = aktif_spor_core_get_booking( $booking_id );
	wp_send_json_success(
		array(
			'message' => asba_label( 'reschedule_ok' ),
			'start'   => aktif_spor_core_format_datetime_turkish( $booking->start_datetime ),
			'end'     => aktif_spor_core_format_datetime_turkish( $booking->end_datetime ),
		)
	);
}
add_action( 'wp_ajax_aktif_spor_reschedule_booking', 'asba_ajax_reschedule' );

/**
 * AJAX: cancel a booking.
 */
function asba_ajax_cancel() {
	check_ajax_referer( 'aktif_spor_booking_action', 'nonce', false );

	if ( ! is_user_logged_in() ) {
		wp_send_json_error( array( 'message' => asba_label( 'error' ) ) );
	}

	$booking_id = absint( isset( $_POST['booking_id'] ) ? $_POST['booking_id'] : 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$result     = asba_cancel_booking( $booking_id, get_current_user_id() );

	if ( is_wp_error( $result ) ) {
		wp_send_json_error( array( 'message' => asba_label( 'error' ) ) );
	}

	wp_send_json_success(
		array(
			'message'      => asba_label( 'cancel_ok' ),
			'status_label' => asba_label( 'cancelled' ),
		)
	);
}
add_action( 'wp_ajax_aktif_spor_cancel_booking', 'asba_ajax_cancel' );

/**
 * Render the edit modal, nonce and JavaScript once after the bookings table.
 */
function asba_render_ui() {
	static $rendered = false;
	if ( $rendered ) {
		return;
	}
	$rendered = true;

	$min_date = current_time( 'Y-m-d' );
	$max_date = date( 'Y-m-d', strtotime( '+90 days' ) ); // phpcs:ignore WordPress.DateTime.RestrictedFunctions.date_date
	$labels   = array(
		'edit'            => asba_label( 'edit' ),
		'cancel'          => asba_label( 'cancel' ),
		'title'           => asba_label( 'reschedule_title' ),
		'current'         => asba_label( 'current' ),
		'new_date'        => asba_label( 'new_date' ),
		'slots'           => asba_label( 'available_slots' ),
		'save'            => asba_label( 'save' ),
		'close'           => asba_label( 'close' ),
		'confirm_cancel'  => asba_label( 'confirm_cancel' ),
		'no_slots'        => asba_label( 'no_slots' ),
		'slot_required'   => asba_label( 'slot_required' ),
		'error'           => asba_label( 'error' ),
		'loading'         => asba_label( 'loading' ),
		'service'         => asba_label( 'service' ),
		'ajaxurl'         => admin_url( 'admin-ajax.php' ),
		'nonce'           => wp_create_nonce( 'aktif_spor_booking_action' ),
	);
	?>
	<div class="asba-modal" id="asba-modal" hidden>
		<div class="asba-modal-backdrop" data-asba-close></div>
		<div class="asba-modal-card" role="dialog" aria-modal="true" aria-labelledby="asba-modal-title">
			<button type="button" class="asba-modal-close" data-asba-close aria-label="<?php echo esc_attr( $labels['close'] ); ?>">&times;</button>
			<h3 id="asba-modal-title"><?php echo esc_html( $labels['title'] ); ?></h3>
			<p class="asba-current" id="asba-current"></p>
			<label class="asba-field">
				<span><?php echo esc_html( $labels['new_date'] ); ?></span>
				<input type="date" id="asba-date" min="<?php echo esc_attr( $min_date ); ?>" max="<?php echo esc_attr( $max_date ); ?>" />
			</label>
			<div class="asba-slots-wrap">
				<span class="asba-field-label"><?php echo esc_html( $labels['slots'] ); ?></span>
				<div class="asba-slots" id="asba-slots"></div>
			</div>
			<p class="asba-msg" id="asba-msg" role="status" aria-live="polite"></p>
			<div class="asba-modal-actions">
				<button type="button" class="asba-btn asba-btn-ghost" data-asba-close><?php echo esc_html( $labels['close'] ); ?></button>
				<button type="button" class="asba-btn asba-btn-primary" id="asba-save"><?php echo esc_html( $labels['save'] ); ?></button>
			</div>
		</div>
	</div>
	<div class="asba-toast" id="asba-toast" role="status" aria-live="polite" hidden></div>
	<script>
	(function () {
		var L = <?php echo wp_json_encode( $labels ); ?>;
		var modal = document.getElementById('asba-modal');
		var dateInput = document.getElementById('asba-date');
		var slotsBox = document.getElementById('asba-slots');
		var msg = document.getElementById('asba-msg');
		var toast = document.getElementById('asba-toast');
		var currentId = 0;

		function showToast(text, ok) {
			toast.textContent = text;
			toast.className = 'asba-toast ' + (ok ? 'asba-toast-ok' : 'asba-toast-err');
			toast.hidden = false;
			setTimeout(function () { toast.hidden = true; }, 4500);
		}

		function post(action, data, done) {
			var fd = new FormData();
			fd.append('action', action);
			fd.append('nonce', L.nonce);
			Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
			fetch(L.ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(done)
				.catch(function () { showToast(L.error, false); });
		}

		function loadSlots() {
			if (!dateInput.value) { slotsBox.innerHTML = ''; return; }
			slotsBox.innerHTML = '<span class="asba-loading">' + L.loading + '</span>';
			post('aktif_spor_booking_slots', { booking_id: currentId, date: dateInput.value }, function (res) {
				if (!res.success) { slotsBox.innerHTML = ''; msg.textContent = res.data && res.data.message || L.error; return; }
				msg.textContent = '';
				if (!res.data.slots.length) { slotsBox.innerHTML = '<span class="asba-empty">' + L.no_slots + '</span>'; return; }
				slotsBox.innerHTML = res.data.slots.map(function (s, i) {
					return '<label class="asba-slot"><input type="radio" name="asba_slot" value="' + s.time + '"' + (i === 0 ? ' checked' : '') + ' /> <span>' + s.time + '</span></label>';
				}).join('');
			});
		}

		function openModal(btn) {
			currentId = parseInt(btn.getAttribute('data-id'), 10);
			dateInput.value = btn.getAttribute('data-date') || '';
			document.getElementById('asba-current').textContent = (L.current + ': ' + btn.getAttribute('data-title') + ' — ' + btn.getAttribute('data-current'));
			msg.textContent = '';
			modal.hidden = false;
			document.body.classList.add('asba-open');
			loadSlots();
		}

		function closeModal() {
			modal.hidden = true;
			document.body.classList.remove('asba-open');
			currentId = 0;
		}

		document.addEventListener('click', function (e) {
			if (e.target.closest('[data-asba-close]')) { closeModal(); return; }

			var edit = e.target.closest('.asba-edit');
			if (edit) { e.preventDefault(); openModal(edit); return; }

			var cancel = e.target.closest('.asba-cancel');
			if (cancel) {
				e.preventDefault();
				if (!window.confirm(L.confirm_cancel)) { return; }
				var id = parseInt(cancel.getAttribute('data-id'), 10);
				post('aktif_spor_cancel_booking', { booking_id: id }, function (res) {
					if (!res.success) { showToast(res.data && res.data.message || L.error, false); return; }
					var row = cancel.closest('tr');
					var statusCell = row.querySelector('[data-role="status"]');
					if (statusCell) { statusCell.textContent = res.data.status_label; statusCell.className = 'asba-status-cancelled'; }
					row.classList.add('asba-row-cancelled');
					var actions = row.querySelector('[data-role="actions"]');
					if (actions) { actions.textContent = '—'; }
					showToast(res.data.message, true);
				});
				return;
			}

			if (e.target.id === 'asba-save') {
				var chosen = slotsBox.querySelector('input[name="asba_slot"]:checked');
				if (!chosen) { msg.textContent = L.slot_required; return; }
				post('aktif_spor_reschedule_booking', {
					booking_id: currentId,
					date: dateInput.value,
					time: chosen.value
				}, function (res) {
					if (!res.success) { msg.textContent = res.data && res.data.message || L.error; return; }
					var row = document.querySelector('.asba-edit[data-id="' + currentId + '"]');
					if (row) {
						row = row.closest('tr');
						var s = row.querySelector('[data-role="start"]');
						var en = row.querySelector('[data-role="end"]');
						if (s) { s.textContent = res.data.start; }
						if (en) { en.textContent = res.data.end; }
						var editBtn = row.querySelector('.asba-edit');
						if (editBtn) { editBtn.setAttribute('data-date', dateInput.value); editBtn.setAttribute('data-time', chosen.value); editBtn.setAttribute('data-current', res.data.start); }
					}
					closeModal();
					showToast(res.data.message, true);
				});
			}
		});

		dateInput.addEventListener('change', loadSlots);
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) { closeModal(); } });
	})();
	</script>
	<?php
}

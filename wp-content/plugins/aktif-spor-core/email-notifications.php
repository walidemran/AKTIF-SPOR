<?php
/**
 * Plugin: AKTİF SPOR Core
 * Automatic HTML Email Notifications for Member Registration & Bookings
 * Localized: TR / EN / AR
 */

/**
 * 1. REGISTRATION CONFIRMATION EMAIL
 * Hook into user_register and the /uyelik/ front-end handler.
 * Sends HTML welcome email with username, credit balance, CTA buttons.
 */

// Main registration hook
add_action( 'user_register', 'aktif_spor_send_registration_email' );

/**
 * Send HTML email when a new user registers.
 */
function aktif_spor_send_registration_email( $user_id ) {
    // Skip if sending via admin or import
    if ( is_admin() ) {
        return;
    }

    $user = get_user_by( 'id', $user_id );
    if ( ! $user ) {
        return;
    }

    // Get user details
    $username = $user->user_login;
    $fullname = $user->display_name;
    if ( empty( $fullname ) ) {
        $fullname = $username;
    }

    // Get initial credit balance from user meta (set during registration)
    $credit_balance = get_user_meta( $user_id, 'aktif_spor_credit_balance', true );
    if ( empty( $credit_balance ) ) {
        $credit_balance = 0;
    }

    // Language detection via Polylang / site language
    $locale = get_locale();
    $lang = 'tr'; // default
    if ( function_exists( 'pll_current_language' ) ) {
        $lang = pll_current_language(); // returns 'tr', 'en', 'ar'
    }

    // Build HTML email content based on language
    $email_html = aktif_spor_build_registration_email_html( $username, $fullname, $credit_balance, $lang );

    // Ensure text/html content type and UTF-8 charset
    $old_content_type = wp_mail_content_type();
    wp_mail_content_type( 'text/html; charset=UTF-8' );

    // SMTP From: use site email or admin email
    $site_email = get_option( 'admin_email' );
    $from_name = get_option( 'blogname' );
    $from_email = $site_email;

    // Send the email
    $sent = wp_mail( $user->user_email, aktif_spor_translate( 'AKTİF SPOR üyelik onayı', $lang ), $email_html, ['From: ' . $from_name . ' <' . $from_email . '>'] );

    // Reset content type
    wp_mail_content_type( $old_content_type );

    // Log the email
    aktif_spor_log_email( $user->user_email, 'registration_confirmation', aktif_spor_translate( 'Üyelik Onayı', $lang ), $sent ? 'sent' : 'failed' );
}

/**
 * Build the HTML email template for registration confirmation.
 */
function aktif_spor_build_registration_email_html( $username, $fullname, $credit_balance, $lang ) {
    // Language-specific text
    $translations = array(
        'tr' => array(
            'title'       => 'AKTİF SPOR Üyelik Onayı',
            'greeting'    => 'Hoş geldiniz,',
            'intro'       => 'Hesabınız başarıyla oluşturuldu. Hesabınıza girerek kredi bakiyenizi ve salonlarımızı keşfedebilirsiniz.',
            'cta_title'   => 'Hesabıma Giriş',
            'cta_url'     => home_url( '/uyelik/' ),
            'cta2_title'  => 'Rezervasyon Yap',
            'cta2_url'    => home_url( '/rezervasyon/' ),
            'balance'     => 'Kredi Bakiyeniz',
            'closing'     => 'Keyifli antrenmanlar dileriz!',
            'signature'   => 'AKTİF SPOR Takımı',
        ),
        'en' => array(
            'title'       => 'AKTİF SPOR Membership Confirmation',
            'greeting'    => 'Welcome,',
            'intro'       => 'Your account has been successfully created. Log in to check your credit balance and explore our facilities.',
            'cta_title'   => 'Access My Account',
            'cta_url'     => home_url( '/membership/' ),
            'cta2_title'  => 'Book Now',
            'cta2_url'    => home_url( '/rezervasyon/' ),
            'balance'     => 'Credit Balance',
            'closing'     => 'Enjoy your workouts!',
            'signature'   => 'AKTİF SPOR Team',
        ),
        'ar' => array(
            'title'       => 'مشروع ACTIVE SPOR الترحيب',
            'greeting'    => 'مرحباً',
            'intro'       => 'تم إنشاء حسابك بنجاح. قم بتسجيل الدخول لاستعراض رصيد الائتمان واستكشاف صالاتنا.',
            'cta_title'   => 'الدخول إلى الحساب',
            'cta_url'     => home_url( '/ar/uyelik/' ),
            'cta2_title'  => 'احجز الآن',
            'cta2_url'    => home_url( '/ar/rezervasyon/' ),
            'balance'     => 'رصيد الائتمان',
            'closing'     => 'تمنيات لكم تمارين ممتعة!',
            'signature'   => 'فريق AKTİF SPOR',
        ),
    );

    $t = $translations[ $lang ];

    // Determine URLs based on language for CTA buttons
    $cta_url = $t['cta_url'];
    $cta2_url = $t['cta2_url'];

    // Build HTML email with inline styles (critical for email clients)
    $html = '<!DOCTYPE html>';
    $html .= '<html lang="' . esc_attr( $lang ) . '">';
    $html .= '<head>';
    $html .= '<meta charset="UTF-8">';
    $html .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    $html .= '<title>' . esc_html( $t['title'] ) . '</title>';
    $html .= '<style>';
    $html .= '    body { font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; line-height: 1.6; color: #333; }';
    $html .= '    .container { max-width: 600px; margin: 0 auto; padding: 20px; }';
    $html .= '    .header { background: #0F172A; color: #FFFFFF; padding: 20px; text-align: center; }';
    $html .= '    .content { background: #FFFFFF; padding: 20px; border-radius: 8px; }';
    $html .= '    .button { display: inline-block; padding: 12px 24px; background: #F97316; color: #FFFFFF; text-decoration: none; border-radius: 4px; font-weight: bold; }';
    $html .= '    .button-secondary { display: inline-block; padding: 12px 24px; background: #E2E8F0; color: #0F172A; text-decoration: none; border-radius: 4px; margin-left: 10px; }';
    $html .= '    .footer { font-size: 12px; color: #64748B; text-align: center; padding: 20px; margin-top: 20px; }';
    $html .= '    .highlight { color: #F97316; font-weight: bold; }';
    $html .= '</style>';
    $html .= '</head>';
    $html .= '<body>';
    $html .= '<div class="container">';
    $html .= '<div class="header">';
    $html .= '<h2 style="margin:0; font-size:24px;">' . esc_html( $t['title'] ) . '</h2>';
    $html .= '</div>';
    $html .= '<div class="content">';
    $html .= '<p>' . esc_html( $t['greeting'] ) . ' ' . esc_html( $fullname ) . ',!</p>';
    $html .= '<p>' . esc_html( $t['intro'] ) . '</p>';
    $html .= '<p><strong>' . esc_html( $t['balance'] ) . ': <span class="highlight">' . number_format_i18n( $credit_balance ) . '</span> ' . ( $lang === 'tr' ? 'TL' : ( $lang === 'en' ? 'credits' : '\u062F\u0642\u0645\u0642\u0645' ) ) . '</span></strong></p>';
    $html .= '<div style="margin: 20px 0;">';
    $html .= '<a href="' . esc_url( $cta_url ) . '" class="button">' . esc_html( $t['cta_title'] ) . '</a>';
    $html .= '<a href="' . esc_url( $cta2_url ) . '" class="button-secondary">' . esc_html( $t['cta2_title'] ) . '</a>';
    $html .= '</div>';
    $html .= '<p>' . esc_html( $t['closing'] ) . '</p>';
    $html .= '<p>' . esc_html( $t['signature'] ) . '</p>';
    $html .= '</div>';
    $html .= '<div class="footer">';
    $html .= '<p>AKTİF SPOR - Mudanya\'de Spor Kooperatifi</p>';
    $html .= '<p>© ' . date( 'Y' ) . ' T.C. Mudanya Üniversitesi</p>';
    $html .= '</div>';
    $html .= '</body>';
    $html .= '</html>';

    return $html;
}

/**
 * 2. BOOKING CONFIRMATION EMAIL
 * Hook into booking creation handlers for PT and Hall rentals.
 * Sends detailed HTML receipt email after booking is saved.
 */

// This function is intended to be called from the booking creation code.
// We'll add a filter that the booking handlers can trigger.

/**
 * Send booking confirmation email after a booking is saved.
 * 
 * @param int $booking_id The booking post ID
 * @param int $user_id The user ID who made the booking
 */
function aktif_spor_send_booking_confirmation_email( $booking_id, $user_id ) {
    // Skip if sending via admin or if user is not logged in
    if ( is_admin() || ! $user_id ) {
        return;
    }

    $user = get_user_by( 'id', $user_id );
    if ( ! $user ) {
        return;
    }

    // Get booking data
    $booking = get_post( $booking_id );
    if ( ! $booking ) {
        return;
    }

    // Get booking meta data
    $booking_type = get_post_meta( $booking_id, 'booking_type', true );
    $sport_name   = get_post_meta( $booking_id, 'sport_name', true );
    $trainer_name = get_post_meta( $booking_id, 'trainer_name', true );
    $hall_name    = get_post_meta( $booking_id, 'hall_name', true );
    $date         = get_post_meta( $booking_id, 'booking_date', true );
    $time_slot    = get_post_meta( $booking_id, 'time_slot', true );
    $duration     = get_post_meta( $booking_id, 'duration', true );
    $referee      = get_post_meta( $booking_id, 'referee', true );
    $credits_used = get_post_meta( $booking_id, 'credits_used', true );
    $remaining    = get_post_meta( $booking_id, 'remaining_credits', true );

    // Language detection
    $locale = get_locale();
    $lang = 'tr';
    if ( function_exists( 'pll_current_language' ) ) {
        $lang = pll_current_language();
    }

    // Build email content based on type and language
    $email_html = aktif_spor_build_booking_email_html( $booking_id, $user, $booking_type, $sport_name, $trainer_name, $hall_name, $date, $time_slot, $duration, $referee, $credits_used, $remaining, $lang );

    // Set content type to HTML UTF-8
    $old_content_type = wp_mail_content_type();
    wp_mail_content_type( 'text/html; charset=UTF-8' );

    $site_email = get_option( 'admin_email' );
    $from_name = get_option( 'blogname' );
    $from_email = $site_email;

    $sent = wp_mail( $user->user_email, aktif_spor_translate( 'Rezervasyon Onayı', $lang ), $email_html, ['From: ' . $from_name . ' <' . $from_email . '>'] );

    // Reset content type
    wp_mail_content_type( $old_content_type );

    // Log the email
    $action = $lang === 'ar' ? 'حجز مؤكد' : ( $lang === 'en' ? 'Booking Confirmed' : 'Rezervasyon Onayı' );
    aktif_spor_log_email( $user->user_email, 'booking_confirmation', $action, $sent ? 'sent' : 'failed' );
}

/**
 * Build the HTML email template for booking confirmation.
 */
function aktif_spor_build_booking_email_html( $booking_id, $user, $booking_type, $sport_name, $trainer_name, $hall_name, $date, $time_slot, $duration, $referee, $credits_used, $remaining, $lang ) {
    // Language-specific text
    $translations = array(
        'tr' => array(
            'title'       => 'Rezervasyon Onayı',
            'booking_id'  => 'Rezervasyon ID',
            'sport'       => 'Spor Branşı',
            'trainer'     => 'Antrenör',
            'hall'        => 'Salon',
            'date'        => 'Tarih',
            'time'        => 'Saat',
            'duration'    => 'Süre',
            'referee'     => 'Hakem',
            'credits'     => 'Kredi',
            'remaining'   => 'Kalan Kredi',
            'cta'         => 'Detaylar',
            'closing'     => 'Keyifli antrenmanlar!',
            'signature'   => 'AKTİF SPOR',
        ),
        'en' => array(
            'title'       => 'Booking Confirmation',
            'booking_id'  => 'Booking ID',
            'sport'       => 'Sport',
            'trainer'     => 'Trainer',
            'hall'        => 'Hall',
            'date'        => 'Date',
            'time'        => 'Time',
            'duration'    => 'Duration',
            'referee'     => 'Referee',
            'credits'     => 'Credits',
            'remaining'   => 'Remaining',
            'cta'         => 'Details',
            'closing'     => 'Enjoy!',
            'signature'   => 'AKTİF SPOR',
        ),
        'ar' => array(
            'title'       => 'تأكيد الحجز',
            'booking_id'  => 'معرف الحجز',
            'sport'       => 'رياضة',
            'trainer'     => 'مدرب',
            'hall'        => 'صالة',
            'date'        => 'التاريخ',
            'time'        => 'الوقت',
            'duration'    => 'المدة',
            'referee'     => 'حكم',
            'credits'     => 'ائتمان',
            'remaining'   => 'الرصيد المتبقي',
            'cta'         => 'التفاصيل',
            'closing'     => 'تمتع!',
            'signature'   => 'AKTİF SPOR',
        ),
    );

    $t = $translations[ $lang ];

    // Determine sport/hall label based on booking type
    $sport_label = '';
    $trainer_label = '';
    $hall_label = '';

    if ( $booking_type === 'pt' ) {
        $sport_label = $sport_name ? $sport_name : 'Personal Training';
        $trainer_label = $trainer_name ? $trainer_name : '';
        $hall_label = '';
    } elseif ( $booking_type === 'hall' ) {
        $sport_label = '';
        $trainer_label = '';
        $hall_label = $hall_name ? $hall_name : 'Sports Hall';
    }

    // Format date and time
    $date_formatted = $date ? date_i18c( 'm/d/Y', strtotime( $date ) ) : '-';
    $time_formatted = $time_slot ? date_i18c 'g:i A', strtotime( $time_slot ) : '-';
    $duration_formatted = $duration ? number_format_i18n( $duration ) . ( $lang === 'tr' ? ' dakika' : ( $lang === 'en' ? ' minutes' : ' دقيقة' ) ) : '-';
    $referee_formatted = $referee ? $referee : '-';

    // Determine button URL
    $detail_url = home_url( '/rezervasyon/' );

    // Build HTML email with inline styles
    $html = '<!DOCTYPE html>';
    $html .= '<html lang="' . esc_attr( $lang ) . '">';
    $html .= '<head>';
    $html .= '<meta charset="UTF-8">';
    $html .= '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    $html .= '<title>' . esc_html( $t['title'] ) . '</title>';
    $html .= '<style>';
    $html .= '    body { font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; line-height: 1.6; color: #333; }';
    $html .= '    .container { max-width: 600px; margin: 0 auto; padding: 20px; }';
    $html .= '    .header { background: #0F172A; color: #FFFFFF; padding: 20px; text-align: center; }';
    $html .= '    .content { background: #FFFFFF; padding: 20px; border-radius: 8px; }';
    $html .= '    .row { margin: 8px 0; }';
    $html .= '    .label { font-weight: bold; color: #64748B; display: inline-block; width: 30%; }';
    $html .= '    .value { display: inline-block; }';
    $html .= '    .button { display: inline-block; padding: 12px 24px; background: #F97316; color: #FFFFFF; text-decoration: none; border-radius: 4px; font-weight: bold; margin-top: 10px; }';
    $html .= '    .footer { font-size: 12px; color: #64748B; text-align: center; padding: 20px; margin-top: 20px; }';
    $html .= '    .highlight { color: #F97316; }';
    $html .= '</style>';
    $html .= '</head>';
    $html .= '<body>';
    $html .= '<div class="container">';
    $html .= '<div class="header">';
    $html .= '<h2 style="margin:0; font-size:24px;">' . esc_html( $t['title'] ) . '</h2>';
    $html .= '</div>';
    $html .= '<div class="content">';
    $html .= '<p>' . sprintf( esc_html__( 'Dear %s, your booking has been confirmed.', $lang ), esc_html( $user->display_name ) ) . '</p>';

    // Booking details
    $html .= '<div class="row"><span class="label">' . esc_html( $t['booking_id'] ) . '</span><span class="value">' . intval( $booking_id ) . '</span></div>';
    if ( $sport_label ) {
        $html .= '<div class="row"><span class="label">' . esc_html( $t['sport'] ) . '</span><span class="value">' . esc_html( $sport_label ) . '</span></div>';
    }
    if ( $trainer_label ) {
        $html .= '<div class="row"><span class="label">' . esc_html( $t['trainer'] ) . '</span><span class="value">' . esc_html( $trainer_label ) . '</span></div>';
    }
    if ( $hall_label ) {
        $html .= '<div class="row"><span class="label">' . esc_html( $t['hall'] ) . '</span><span class="value">' . esc_html( $hall_label ) . '</span></div>';
    }
    $html .= '<div class="row"><span class="label">' . esc_html( $t['date'] ) . '</span><span class="value">' . esc_html( $date_formatted ) . '</span></div>';
    $html .= '<div class="row"><span class="label">' . esc_html( $t['time'] ) . '</span><span class="value">' . esc_html( $time_formatted ) . '</span></div>';
    $html .= '<div class="row"><span class="label">' . esc_html( $t['duration'] ) . '</span><span class="value">' . esc_html( $duration_formatted ) . '</span></div>';
    if ( $referee && $referee != '-' ) {
        $html .= '<div class="row"><span class="label">' . esc_html( $t['referee'] ) . '</span><span class="value">' . esc_html( $referee_formatted ) . '</span></div>';
    }
    $html .= '<div class="row"><span class="label">' . esc_html( $t['remaining'] ) . '</span><span class="value highlight">' . number_format_i18n( $remaining ) . ' ' . ( $lang === 'tr' ? 'TL' : ( $lang === 'en' ? 'credits' : '\u062F\u0642\u0645\u0642\u0645' ) ) . '</span></div>';

    $html .= '</div>';
    $html .= '<a href="' . esc_url( $detail_url ) . '" class="button">' . esc_html( $t['cta'] ) . '</a>';
    $html .= '<p>' . esc_html( $t['closing'] ) . '</p>';
    $html .= '<p>' . esc_html( $t['signature'] ) . '</p>';
    $html .= '</div>';
    $html .= '<div class="footer">';
    $html .= '<p>AKTİF SPOR - Mudanya\'de Spor Kooperatifi</p>';
    $html .= '<p>© ' . date( 'Y' ) . ' T.C. Mudanya Üniversitesi</p>';
    $html .= '</div>';
    $html .= '</body>';
    $html .= '</html>';

    return $html;
}

/**
 * 3. XAMPP SMTP MAILER CONFIGURATION
 * Add phpmailer_init hook to read SMTP constants from wp-config.php
 */

add_filter( 'phpmailer_init', 'aktif_spor_mailer_init' );

/**
 * Configure PHPMailer for SMTP sending when constants are defined.
 */
function aktif_spor_mailer_init( $phpmailer ) {
    // Only configure when SMTP constants are defined (XAMPP/testing setup)
    if ( defined( 'AKTIF_SMTP_ENABLED' ) && ACTIF_SMTP_ENABLED ) {
        // Nothing extra needed; constants already set the config above
    }

    if ( defined( 'AKTIF_SMTP_HOST' ) && ! empty( ACTIF_SMTP_HOST ) ) {
        $phpmailer->isSMTP();                                  // Enable SMTP
        $phpmailer->Host       = ACTIF_SMTP_HOST;              // SMTP host
        $phpmailer->Port       = defined( 'AKTIF_SMTP_PORT' ) ? ACTIF_SMTP_PORT : 587; // SMTP port
        $phpmailer->Username   = defined( 'AKTIF_SMTP_USER' ) ? ACTIF_SMTP_USER : '';     // SMTP user
        $phpmailer->Password   = defined( 'AKTIF_SMTP_PASS' ) ? ACTIF_SMTP_PASS : '';     // SMTP password

        // Authentication and encryption
        $phpmailer->SMTPSecure = defined( 'AKTIF_SMTP_SECURE' ) ? ACTIF_SMTP_SECURE : 'tls';
        $phpmailer->SMTPAuth   = true;

        // Set who the email is from
        if ( defined( 'AKTIF_SMTP_FROM' ) && ! empty( ACTIF_SMTP_FROM ) ) {
            $phpmailer->setFrom( ACTIF_SMTP_FROM, defined( 'AKTIF_SMTP_FROM_NAME' ) ? ACTIF_SMTP_FROM_NAME : '' );
        } else {
            $phpmailer->setFrom( get_option( 'admin_email' ), get_option( 'blogname' ) );
        }
    }

    // Ensure UTF-8 charset is set correctly
    $phpmailer->CharSet = 'UTF-8';
}

/**
 * 4. EMAIL LOGGING (offline fallback + admin visibility)
 * Log every outgoing notification to the wp_aktif_spor_admin_logs table
 * so administrators can inspect verification even without internet/SMTP.
 */

if ( ! function_exists( 'aktif_spor_log_email' ) ) {
    function aktif_spor_log_email( $recipient, $type, $subject, $status ) {
        global $wpdb;

        $table_name = $wpdb->prefix . 'aktif_spor_admin_logs';

        // Ensure table exists
        $charset_collate = $wpdb->get_charset_collate();
        $create_sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_email varchar(100) NOT NULL DEFAULT '',
            action varchar(50) NOT NULL DEFAULT '',
            status varchar(20) NOT NULL DEFAULT '',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY ( id )
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
        dbDelta( $create_sql );

        // Insert the log entry
        $wpdb->insert(
            $table_name,
            array(
                'user_email' => esc_sql( $recipient ),
                'action'     => esc_sql( $type ),
                'status'     => esc_sql( $status ),
            )
        );
    }
}

/**
 * Translate strings across TR/EN/AR languages.
 */
if ( ! function_exists( 'aktif_spor_translate' ) ) {
    function aktif_spor_translate( $key, $lang ) {
        $mappings = array(
            'tr' => array(
                'AKTİF SPOR üyelik onayı'    => 'AKTİF SPOR üyelik onayı',
                'Rezervasyon Onayı'           => 'Rezervasyon Onayı',
                'Üyelik Onayı'                => 'Üyelik Onayı',
                'Booking Confirmed'           => 'Rezervasyon Onayı',
            ),
            'en' => array(
                'AKTİF SPOR üyelik onayı'    => 'AKTİF SPOR Membership Confirmation',
                'Rezervasyon Onayı'           => 'Booking Confirmation',
                'Üyelik Onayı'                => 'Membership Confirmation',
                'Booking Confirmed'           => 'Booking Confirmed',
            ),
            'ar' => array(
                'AKTİF SPOR üyelik onayı'    => 'مشروع ACTIVE SPOR الترحيب',
                'Rezervasyon Onayı'           => 'تأكيد الحجز',
                'Üyelik Onayı'                => 'التأكيد على العضوية',
                'Booking Confirmed'           => 'حجز مؤكد',
            ),
        );

        $lang_map = $mappings[ $lang ] ?? $mappings['tr'];
        return $lang_map[ $key ] ?? $key;
    }
}

/**
 * Helper: get the initial credit balance for a new user.
 */
if ( ! function_exists( 'aktif_spor_get_user_credit_balance' ) ) {
    function aktif_spor_get_user_credit_balance( $user_id ) {
        $balance = get_user_meta( $user_id, 'aktif_spor_credit_balance', true );
        if ( empty( $balance ) ) {
            $balance = 0;
        }
        return apply_filters( 'aktif_spor_user_credit_balance', $balance, $user_id );
    }
}

// Verification: On plugin activation
register_activation_hook( __FILE__, 'aktif_spor_email_notifications_activate' );

function aktif_spor_email_notifications_activate() {
    // Table should already exist from original plugin SQL dump.
    // No migration needed for v1.
}
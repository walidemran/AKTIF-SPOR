<?php
/**
 * AKTİF SPOR — EN/AR sayfa içeriklerini güncel yapıya alır.
 *
 * Yaptığı iş (idempotent):
 *   - Anasayfa (EN/AR): video, salon vitrini ve antrenör vitrini gerçek
 *     verilerden yeniden üretilir; "Hızlı Erişim" bloğu kaldırılır.
 *   - Antrenörler (EN/AR): kartlar kaynak antrenör kayıtlarından ve yerel
 *     etiket/özet metinlerinden kompakt biçimde yeniden kurulur.
 *   - Salonlar (EN/AR): salon adları, türleri, 3D tur metinleri ve buton
 *     etiketleri yerelleştirilerek yeniden kurulur.
 *   - Diğer iç sayfalarda eski hero/video/CTA kalıntıları temizlenir.
 *
 * Kullanım: php wordpress/wp-content/plugins/aktif-spor-core/tools/regen-translations.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	require dirname( __DIR__, 4 ) . '/wp-load.php';
}

$map = array(
	824 => array( 'en' => 899, 'ar' => 900 ),
	825 => array( 'en' => 901, 'ar' => 902 ),
	826 => array( 'en' => 903, 'ar' => 904 ),
	827 => array( 'en' => 905, 'ar' => 906 ),
	828 => array( 'en' => 907, 'ar' => 908 ),
	829 => array( 'en' => 909, 'ar' => 910 ),
	830 => array( 'en' => 911, 'ar' => 912 ),
	831 => array( 'en' => 913, 'ar' => 914 ),
	832 => array( 'en' => 915, 'ar' => 916 ),
	869 => array( 'en' => 917, 'ar' => 918 ),
);

$home_ids     = array( 899, 900 );
$trainer_ids  = array( 905, 906 );
$hall_page_ids = array( 907, 908 );

$cta_copy = array(
	'pt-egitim' => array(
		'en' => array( 'title' => 'Let’s build your first program', 'text' => 'Book a free first session with your coach and set the goal together.', 'cta' => 'Explore PT Packages', 'path' => '/pt-paketleri/' ),
		'ar' => array( 'title' => 'لنبدأ برنامجك الأول', 'text' => 'احجز جلسة أولى مجانية مع مدربك وحدد هدفك معًا.', 'cta' => 'استكشف باقات التدريب', 'path' => '/pt-paketleri/' ),
	),
	'pt-paketleri' => array(
		'en' => array( 'title' => 'Load your credit, plan your session', 'text' => 'Credits are added to your account instantly after purchase.', 'cta' => 'Book a Session', 'path' => '/rezervasyon/' ),
		'ar' => array( 'title' => 'اشحن رصيدك وابدأ التدريب', 'text' => 'تُضاف الرصيدات إلى حسابك فور شراء الباقة.', 'cta' => 'احجز جلسة الآن', 'path' => '/rezervasyon/' ),
	),
	'antrenor-kadromuz' => array(
		'en' => array( 'title' => 'Meet your coach', 'text' => 'Pick the coach who fits your goal and start online booking.', 'cta' => 'Book with a Coach', 'path' => '/rezervasyon/' ),
		'ar' => array( 'title' => 'اختر مدربك المناسب', 'text' => 'اختر المدرب الذي يناسب هدفك وابدأ الحجز أونلاين.', 'cta' => 'احجز مع مدربك', 'path' => '/rezervasyon/' ),
	),
	'salonlarimiz' => array(
		'en' => array( 'title' => 'Pick your hall', 'text' => 'Hourly basketball and volleyball rental with referee options.', 'cta' => 'Book a Hall', 'path' => '/rezervasyon/' ),
		'ar' => array( 'title' => 'اختر صالتك', 'text' => 'تأجير بالساعة لصالات كرة السلة والكرة الطائرة مع خيارات الحكم.', 'cta' => 'احجز صالة', 'path' => '/rezervasyon/' ),
	),
	'rezervasyon' => array(
		'en' => array( 'title' => 'Your first booking is one step away', 'text' => 'Create your membership, load credits and pick a slot.', 'cta' => 'Join Membership', 'path' => '/uyelik/' ),
		'ar' => array( 'title' => 'خطوتك الأولى نحو الحجز', 'text' => 'أنهِ عضويتك واشحن رصيدك واختر الموعد.', 'cta' => 'انضم إلى العضوية', 'path' => '/uyelik/' ),
	),
	'uyelik' => array(
		'en' => array( 'title' => 'Finish your membership', 'text' => 'Credit-based membership, member panel and notifications.', 'cta' => 'See PT Packages', 'path' => '/pt-paketleri/' ),
		'ar' => array( 'title' => 'أكمل عضويتك', 'text' => 'عضوية رصيدية ولوحة للعضو وإشعارات.', 'cta' => 'اطلع على الباقات', 'path' => '/pt-paketleri/' ),
	),
	'satin-al' => array(
		'en' => array( 'title' => 'Track your credits', 'text' => 'Purchases and remaining credits live in the member panel.', 'cta' => 'See PT Packages', 'path' => '/pt-paketleri/' ),
		'ar' => array( 'title' => 'تابع رصيدك', 'text' => 'سجل المشتريات والرصيد المتبقي في لوحة العضو.', 'cta' => 'اطلع على الباقات', 'path' => '/pt-paketleri/' ),
	),
	'iletisim' => array(
		'en' => array( 'title' => 'Talk to us', 'text' => 'Questions about booking, membership or accessibility.', 'cta' => 'Book Now', 'path' => '/rezervasyon/' ),
		'ar' => array( 'title' => 'تواصل معنا', 'text' => 'الأسئلة حول الحجز والعضوية وإمكانية الوصول.', 'cta' => 'احجز الآن', 'path' => '/rezervasyon/' ),
	),
	'tesis-olanaklari' => array(
		'en' => array( 'title' => 'Discover the facility', 'text' => 'Changing rooms, hot showers, parking and café.', 'cta' => 'See Halls', 'path' => '/salonlarimiz/' ),
		'ar' => array( 'title' => 'اكتشف المنشأة', 'text' => 'أماكن تبديل الملابس والدش الحار والموقف والكافيه.', 'cta' => 'اكتشف الصالات', 'path' => '/salonlarimiz/' ),
	),
);

/**
 * Dil için EN/AR metin seçer.
 */
function as_regen_text( $lang, $en, $ar ) {
	return 'en' === $lang ? $en : $ar;
}

function as_regen_slug( $page ) {
	$slug = $page->post_name;
	$slug = preg_replace( '/-en$|-ar$/', '', $slug );
	return $slug;
}

function as_regen_cta_html( $slug, $lang ) {
	global $cta_copy;
	$copy = isset( $cta_copy[ $slug ] ) ? $cta_copy[ $slug ] : null;
	if ( ! $copy ) {
		return '';
	}
	$lang_key = isset( $copy[ $lang ] ) ? $lang : 'en';
	$lc       = $copy[ $lang_key ];

	$html  = '<section class="as-page-cta as-reveal" aria-labelledby="as-page-cta-title">';
	$html .= '<div class="as-page-cta-copy">';
	$html .= '<h2 id="as-page-cta-title">' . esc_html( $lc['title'] ) . '</h2>';
	$html .= '<p>' . esc_html( $lc['text'] ) . '</p>';
	$html .= '</div>';
	$html .= '<div class="as-page-cta-actions">';
	$html .= '<a class="as-btn as-btn--primary as-magnetic as-ripple" href="' . esc_url( home_url( $lc['path'] ) ) . '">' . esc_html( $lc['cta'] ) . '</a>';
	$html .= '<a class="as-btn as-btn--ghost as-magnetic as-ripple" href="' . esc_url( home_url( '/iletisim/' ) ) . '">' . esc_html( as_regen_text( $lang, 'Contact', 'تواصل' ) ) . '</a>';
	$html .= '</div>';
	$html .= '</section>';

	return $html;
}

/**
 * Antrenör başına yerelleştirilmiş ad, etiket ve kısa özet.
 *
 * @return array<int,array<string,mixed>>
 */
function as_regen_trainer_copy() {
	return array(
		843 => array(
			'name'    => array( 'en' => 'Ayşe Yılmaz', 'ar' => 'آيشه يلماز' ),
			'tags'    => array(
				'en' => array( 'Personal Training (PT)', 'Weight Loss', 'Postpartum Coaching', 'Post-Injury Rehabilitation' ),
				'ar' => array( 'التدريب الشخصي (PT)', 'إنقاص الوزن', 'تدريب ما بعد الولادة', 'إعادة التأهيل بعد الإصابة' ),
			),
			'summary' => array(
				'en' => 'Sports Sciences graduate with 9 years of coaching experience; leads weight-loss, postpartum and post-injury rehabilitation programs.',
				'ar' => 'خريجة علوم رياضية بخبرة 9 سنوات؛ تقود برامج إنقاص الوزن وما بعد الولادة وإعادة التأهيل بعد الإصابة.',
			),
		),
		845 => array(
			'name'    => array( 'en' => 'Mehmet Demir', 'ar' => 'مهمت دمير' ),
			'tags'    => array(
				'en' => array( 'Muscle Strengthening', 'Hypertrophy', 'Weight Training', 'Volleyball Conditioning' ),
				'ar' => array( 'تقوية العضلات', 'تضخيم العضلات', 'تدريب الأثقال', 'لياقة الكرة الطائرة' ),
			),
			'summary' => array(
				'en' => 'Physical Education and Sports graduate with 7 years of experience in muscle strengthening, hypertrophy and volleyball conditioning.',
				'ar' => 'خريج التربية البدنية والرياضة بخبرة 7 سنوات في تقوية العضلات والتضخيم ولياقة الكرة الطائرة.',
			),
		),
		847 => array(
			'name'    => array( 'en' => 'Zeynep Kaya', 'ar' => 'زينب كايا' ),
			'tags'    => array(
				'en' => array( 'Pilates', 'Pregnancy & Postpartum Coaching', 'Flexibility & Mobility' ),
				'ar' => array( 'بيلاتس', 'تدريب الحمل وما بعد الولادة', 'المرونة والحركة' ),
			),
			'summary' => array(
				'en' => 'Pilates, pregnancy/postpartum and flexibility-mobility specialist with 6 years of personal training experience.',
				'ar' => 'متخصصة في بيلاتس وتدريب الحمل وما بعد الولادة والمرونة والحركة بخبرة 6 سنوات.',
			),
		),
		849 => array(
			'name'    => array( 'en' => 'Emre Şahin', 'ar' => 'إمره شاهين' ),
			'tags'    => array(
				'en' => array( 'Basketball Conditioning', 'Youth Athlete Development', 'Injury Prevention' ),
				'ar' => array( 'لياقة كرة السلة', 'تطوير الرياضيين الشباب', 'الوقاية من الإصابات' ),
			),
			'summary' => array(
				'en' => 'Basketball conditioning and youth athlete development specialist; injury-prevention and academy coaching experience.',
				'ar' => 'متخصص في لياقة كرة السلة وتطوير الرياضيين الشباب؛ خبرة في الوقاية من الإصابات وتدريب الفئات السنية.',
			),
		),
	);
}

/**
 * Salon başına yerelleştirilmiş ad ve tür.
 *
 * @return array<int,array<string,string>>
 */
function as_regen_hall_copy() {
	return array(
		852 => array( 'title' => array( 'en' => 'Basketball Hall 1', 'ar' => 'صالة كرة السلة 1' ), 'type' => array( 'en' => 'Basketball', 'ar' => 'كرة السلة' ) ),
		855 => array( 'title' => array( 'en' => 'Basketball Hall 2 (Training Court)', 'ar' => 'صالة كرة السلة 2 (ملعب التدريب)' ), 'type' => array( 'en' => 'Basketball', 'ar' => 'كرة السلة' ) ),
		858 => array( 'title' => array( 'en' => 'Volleyball Hall', 'ar' => 'صالة الكرة الطائرة' ), 'type' => array( 'en' => 'Volleyball', 'ar' => 'الكرة الطائرة' ) ),
		860 => array( 'title' => array( 'en' => 'Referee Service', 'ar' => 'خدمة الحكام' ), 'type' => array( 'en' => 'Other', 'ar' => 'أخرى' ) ),
	);
}

/**
 * Kompakt antrenör kartı — kaynak antrenör kaydından üretilir.
 */
function as_regen_trainer_card( $trainer, $lang ) {
	$trainer_id = (int) $trainer->ID;
	$copy_all   = as_regen_trainer_copy();
	$copy       = isset( $copy_all[ $trainer_id ] ) ? $copy_all[ $trainer_id ] : null;

	$photo_id = function_exists( 'aktif_spor_core_get_trainer_photo_id' ) ? aktif_spor_core_get_trainer_photo_id( $trainer_id ) : 0;
	$img      = $photo_id ? wp_get_attachment_image( $photo_id, 'medium', false, array( 'class' => 'as-page-photo', 'loading' => 'lazy' ) ) : '';

	$name = $copy ? $copy['name'][ $lang ] : $trainer->post_title;
	$tags = $copy ? $copy['tags'][ $lang ] : array();
	$summary = $copy ? $copy['summary'][ $lang ] : wp_trim_words( wp_strip_all_tags( (string) $trainer->post_excerpt ), 24, '…' );

	$trainer_url = esc_url( get_permalink( $trainer_id ) );
	$button      = as_regen_text( $lang, 'Profile & Online Booking', 'الملف الشخصي والحجز الإلكتروني' );

	$html  = '<li class="as-trainer-card as-tilt">';
	$html .= '<div class="as-page-photo-kapsayici">' . $img . '</div>';
	$html .= '<h3 class="as-page-card-title">' . esc_html( $name ) . '</h3>';
	if ( ! empty( $tags ) ) {
		$html .= '<ul class="as-trainer-tags">';
		foreach ( $tags as $tag ) {
			$html .= '<li class="as-trainer-tag">' . esc_html( $tag ) . '</li>';
		}
		$html .= '</ul>';
	}
	if ( '' !== $summary ) {
		$html .= '<p class="as-trainer-summary">' . esc_html( $summary ) . '</p>';
	}
	$html .= '<p class="as-trainer-actions"><a class="as-btn as-btn--primary as-ripple" href="' . $trainer_url . '">' . esc_html( $button ) . '</a></p>';
	$html .= '</li>';

	return $html;
}

/**
 * Salon kartı — yerelleştirilmiş ad, tür ve buton.
 */
function as_regen_hall_card( $hall, $lang ) {
	$hall_id  = (int) $hall->ID;
	$copy_all = as_regen_hall_copy();
	$copy     = isset( $copy_all[ $hall_id ] ) ? $copy_all[ $hall_id ] : null;

	$photos = function_exists( 'aktif_spor_core_get_hall_photos' ) ? aktif_spor_core_get_hall_photos( $hall_id ) : array();
	$img_id = ! empty( $photos ) ? (int) reset( $photos ) : 0;
	$img    = $img_id ? wp_get_attachment_image( $img_id, 'medium', false, array( 'class' => 'as-page-photo', 'loading' => 'lazy' ) ) : '';
	$cap    = function_exists( 'aktif_spor_core_get_hall_capacity' ) ? aktif_spor_core_get_hall_capacity( $hall_id ) : 0;

	$title = $copy ? $copy['title'][ $lang ] : $hall->post_title;
	$type  = $copy ? $copy['type'][ $lang ] : as_regen_text( $lang, 'Other', 'أخرى' );

	$html  = '<li class="as-page-card as-tilt">';
	$html .= '<div class="as-page-photo-kapsayici">' . $img . '</div>';
	$html .= '<h3 class="as-page-card-title">' . esc_html( $title ) . '</h3>';
	$html .= '<p class="as-page-kv"><strong>' . esc_html( as_regen_text( $lang, 'Hall type:', 'نوع الصالة:' ) ) . '</strong> ' . esc_html( $type ) . '</p>';
	$html .= '<p class="as-page-kv"><strong>' . esc_html( as_regen_text( $lang, 'Capacity:', 'السعة:' ) ) . '</strong> ' . (int) $cap . ' ' . esc_html( as_regen_text( $lang, 'people', 'شخصًا' ) ) . '</p>';
	$html .= '<p><a class="as-btn as-btn--primary" href="' . esc_url( home_url( '/rezervasyon/' ) ) . '">' . esc_html( as_regen_text( $lang, 'Book this hall', 'احجز هذه الصالة' ) ) . '</a></p>';
	$html .= '</li>';

	return $html;
}

/**
 * Çalışan HTML5 tanıtım videosu bölümü.
 */
function as_regen_video_section( $lang ) {
	$src     = esc_url( get_theme_file_uri( 'assets/img/promo-video.mp4' ) );
	$poster  = esc_url( get_theme_file_uri( 'assets/img/photo-hero.jpg' ) );
	$title   = as_regen_text( $lang, 'Intro Video', 'فيديو تعريفي' );
	$caption = as_regen_text( $lang, 'AKTİF SPOR — where the heart of sports beats', 'AKTİF SPOR — حيث ينبض قلب الرياضة' );

	$html  = '<section class="as-section as-reveal as-video-section" aria-labelledby="as-video-title">';
	$html .= '<h2 id="as-video-title" class="as-section-title as-reveal">' . esc_html( $title ) . '</h2>';
	$html .= '<div class="as-video as-video--real">';
	$html .= '<video class="as-video-player" controls preload="metadata" playsinline src="' . $src . '" poster="' . $poster . '" width="960" height="540">';
	$html .= esc_html( as_regen_text( $lang, 'Your browser does not support the video tag.', 'متصفحك لا يدعم عنصر الفيديو.' ) );
	$html .= '</video>';
	$html .= '</div>';
	$html .= '<p class="as-video-caption">' . esc_html( $caption ) . '</p>';
	$html .= '</section>';

	return $html;
}

/**
 * Anasayfa salon vitrini (ilk üç salon: 852, 855, 860).
 */
function as_regen_halls_section( $lang ) {
	$ids = array( 852, 855, 860 );

	$html  = '<section class="as-section as-reveal as-showcase-section" aria-labelledby="as-showcase-halls-title">';
	$html .= '<h2 id="as-showcase-halls-title" class="as-section-title as-reveal">' . esc_html( as_regen_text( $lang, 'Our Halls', 'صالاتنا' ) ) . '</h2>';
	$html .= '<ul class="as-page-cards as-showcase">';

	foreach ( $ids as $hall_id ) {
		$hall = get_post( $hall_id );
		if ( $hall && 'publish' === $hall->post_status ) {
			$html .= as_regen_hall_card( $hall, $lang );
		}
	}

	$html .= '</ul>';
	$html .= '<p><a class="as-page-link" href="' . esc_url( home_url( 'en' === $lang ? '/salonlarimiz-en/' : '/salonlarimiz-ar/' ) ) . '">' . esc_html( as_regen_text( $lang, 'View all halls', 'عرض جميع الصالات' ) ) . ' <span class="as-icon as-icon--arrow-right" aria-hidden="true"></span></a></p>';
	$html .= '</section>';

	return $html;
}

/**
 * Anasayfa antrenör vitrini (Ayşe, Emre, Mehmet).
 */
function as_regen_trainers_section( $lang ) {
	$trainers = get_posts( array(
		'post_type'      => 'trainer',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );

	$html  = '<section class="as-section as-reveal as-showcase-section" aria-labelledby="as-showcase-trainers-title">';
	$html .= '<h2 id="as-showcase-trainers-title" class="as-section-title as-reveal">' . esc_html( as_regen_text( $lang, 'Our Coaches', 'مدربونا' ) ) . '</h2>';
	$html .= '<ul class="as-page-cards as-showcase">';

	foreach ( $trainers as $trainer ) {
		$html .= as_regen_trainer_card( $trainer, $lang );
	}

	$html .= '</ul>';
	$html .= '<p><a class="as-page-link" href="' . esc_url( home_url( 'en' === $lang ? '/antrenor-kadromuz-en/' : '/antrenor-kadromuz-ar/' ) ) . '">' . esc_html( as_regen_text( $lang, 'View all coaches', 'عرض جميع المدربين' ) ) . ' <span class="as-icon as-icon--arrow-right" aria-hidden="true"></span></a></p>';
	$html .= '</section>';

	return $html;
}

/**
 * Yeniden kullanılabilir CSS-3D salon turu.
 */
function as_regen_hall_3d( $lang ) {
	$label = as_regen_text( $lang, 'Basketball Hall', 'صالة كرة السلة' );

	$html  = '<div class="as-hall-3d" id="as-hall-3d" data-hall-3d tabindex="0" role="application" aria-label="' . esc_attr( as_regen_text( $lang, '3D hall model: drag to rotate', 'نموذج الصالة ثلاثي الأبعاد: اسحب للتدوير' ) ) . '">';
	$html .= '<div class="as-hall-3d-stage">';
	$html .= '<div class="as-hall-3d-court">';
	$html .= '<div class="as-hall-3d-face as-hall-3d-floor"></div>';
	$html .= '<div class="as-hall-3d-face as-hall-3d-wall as-hall-3d-wall--back"></div>';
	$html .= '<div class="as-hall-3d-face as-hall-3d-wall as-hall-3d-wall--left"></div>';
	$html .= '<div class="as-hall-3d-face as-hall-3d-wall as-hall-3d-wall--right"></div>';
	$html .= '<div class="as-hall-3d-hoop as-hall-3d-hoop--near"></div>';
	$html .= '<div class="as-hall-3d-hoop as-hall-3d-hoop--far"></div>';
	$html .= '<span class="as-hall-3d-label as-hall-3d-label--back">' . esc_html( $label ) . '</span>';
	$html .= '</div>';
	$html .= '</div>';
	$html .= '<div class="as-hall-3d-controls">';
	$html .= '<button type="button" data-hall-dir="left" aria-label="' . esc_attr( as_regen_text( $lang, 'Rotate left', 'تدوير لليسار' ) ) . '">&#8592;</button>';
	$html .= '<button type="button" data-hall-dir="right" aria-label="' . esc_attr( as_regen_text( $lang, 'Rotate right', 'تدوير لليمين' ) ) . '">&#8594;</button>';
	$html .= '<button type="button" data-hall-auto aria-pressed="false">' . esc_html( as_regen_text( $lang, 'Auto: Off', 'تلقائي: متوقف' ) ) . '</button>';
	$html .= '<button type="button" data-hall-reset>' . esc_html( as_regen_text( $lang, 'Reset', 'إعادة ضبط' ) ) . '</button>';
	$html .= '<p class="as-hall-3d-hint">' . esc_html( as_regen_text( $lang, 'Drag: rotate • Double-click: auto-rotate', 'اسحب: تدوير • نقر مزدوج: تدوير تلقائي' ) ) . '</p>';
	$html .= '</div>';
	$html .= '</div>';

	return $html;
}

/**
 * Salonlar sayfası (EN/AR).
 */
function as_regen_halls_content( $lang ) {
	$halls = get_posts( array(
		'post_type'      => 'hall',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );

	$html  = '<p>' . esc_html( as_regen_text(
		$lang,
		'AKTİF SPOR features halls built to standards suitable for national and professional competitions. Each hall is listed with its capacity, type and referee service options.',
		'توفّر AKTİF SPOR صالات مبنية وفق معايير مناسبة للمنافسات الوطنية والمهنية. تُعرض كل صالة مع سعتها ونوعها وخيارات خدمة الحكام.'
	) ) . '</p>';
	$html .= '<h2>' . esc_html( as_regen_text( $lang, '3D Hall Tour', 'جولة الصالات ثلاثية الأبعاد' ) ) . '</h2>';
	$html .= '<p>' . esc_html( as_regen_text(
		$lang,
		'Drag the 3D model below with your mouse to rotate it; double-click to toggle automatic rotation.',
		'اسحب النموذج ثلاثي الأبعاد أدناه بالفأرة لتدويره؛ انقر نقرًا مزدوجًا لتبديل التدوير التلقائي.'
	) ) . '</p>';
	$html .= as_regen_hall_3d( $lang );
	$html .= '<h2>' . esc_html( as_regen_text( $lang, 'Halls', 'الصالات' ) ) . '</h2>';
	$html .= '<ul class="as-page-cards">';

	foreach ( $halls as $hall ) {
		$html .= as_regen_hall_card( $hall, $lang );
	}

	$html .= '</ul>';
	$html .= '<h2>' . esc_html( as_regen_text( $lang, 'Referee Service', 'خدمة الحكام' ) ) . '</h2>';
	$html .= '<p>' . esc_html( as_regen_text(
		$lang,
		'Referee service can be selected during hall booking.',
		'يمكن اختيار خدمة الحكام أثناء حجز الصالة.'
	) ) . '</p>';
	$html .= '<h2>' . esc_html( as_regen_text( $lang, 'Booking and Pricing', 'الحجز والتسعير' ) ) . '</h2>';
	$html .= '<p>' . esc_html( as_regen_text(
		$lang,
		'Halls are rented by the hour. Once your booking is confirmed, it appears in the reservation list in your member panel.',
		'تُستأجر الصالات بالساعة. بعد تأكيد الحجز يظهر في قائمة الحجوزات داخل لوحة العضو.'
	) ) . '</p>';

	$html .= as_regen_cta_html( 'salonlarimiz', $lang );

	return $html;
}

/**
 * Antrenörler sayfası (EN/AR) — kompakt kartlarla tam kurulum.
 */
function as_regen_trainers_content( $lang ) {
	$trainers = get_posts( array(
		'post_type'      => 'trainer',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );

	$html  = '<p>' . esc_html( as_regen_text(
		$lang,
		'Meet the expert coaching team behind individual and group training at AKTİF SPOR. Each card shows the coach’s specialties, a short summary and a direct link to their profile and online booking.',
		'تعرّف على فريق التدريب الخبير وراء التدريبات الفردية والجماعية في AKTİF SPOR. تعرض كل بطاقة تخصصات المدرب وملخصًا قصيرًا ورابطًا مباشرًا إلى ملفه الشخصي والحجز الإلكتروني.'
	) ) . '</p>';
	$html .= '<h2>' . esc_html( as_regen_text( $lang, 'Our Coaching Team', 'فريق التدريب' ) ) . '</h2>';
	$html .= '<ul class="as-page-cards">';

	foreach ( $trainers as $trainer ) {
		$html .= as_regen_trainer_card( $trainer, $lang );
	}

	$html .= '</ul>';
	$html .= as_regen_cta_html( 'antrenor-kadromuz', $lang );

	return $html;
}

$log = array();

foreach ( $map as $tr_id => $langs ) {
	foreach ( array( 'en', 'ar' ) as $lang ) {
		$page_id = isset( $langs[ $lang ] ) ? (int) $langs[ $lang ] : 0;
		$page    = get_post( $page_id );
		if ( ! $page ) {
			continue;
		}

		$content = (string) $page->post_content;

		if ( in_array( $page_id, $hall_page_ids, true ) ) {
			$content = as_regen_halls_content( $lang );
		} elseif ( in_array( $page_id, $trainer_ids, true ) ) {
			$content = as_regen_trainers_content( $lang );
		} elseif ( in_array( $page_id, $home_ids, true ) ) {
			// Video, salon ve antrenör vitrinleri gerçek verilerden yeniden kurulur.
			$content = preg_replace(
				'~<section[^>]*class="[^"]*as-video-section[^"]*"[\s\S]*?</section>~',
				as_regen_video_section( $lang ),
				$content
			);
			$content = preg_replace(
				'~<section[^>]*aria-labelledby="as-showcase-halls-title"[\s\S]*?</section>~',
				as_regen_halls_section( $lang ),
				$content
			);
			$content = preg_replace(
				'~<section[^>]*aria-labelledby="as-showcase-trainers-title"[\s\S]*?</section>~',
				as_regen_trainers_section( $lang ),
				$content
			);
			// "Hızlı Erişim" düğme ızgarası kaldırılır.
			$content = preg_replace(
				'~<section[^>]*class="[^"]*as-quicklinks[^"]*"[\s\S]*?</section>~',
				'',
				$content
			);
		} else {
			// Diğer iç sayfalar: eski hero/video/CTA kalıntılarını temizle.
			$content = preg_replace( '/<section class="as-section as-inner-hero[\s\S]*?<\/section>\s*/', '', $content );
			$content = preg_replace( '/<section class="as-section as-video-section[\s\S]*?<\/section>\s*/', '', $content );

			$content = preg_replace( '/<div class="as-page-photos">(<img[^>]*>)[\s\S]*?<\/div>/', '<div class="as-page-photo-kapsayici">$1</div>', $content );

			$content = preg_replace_callback(
				'~<li class="as-page-card(?: as-tilt| as-flip)">[\s\S]*?</li>~',
				function ( $m ) use ( $lang ) {
					$name = '';
					if ( preg_match( '/<h3 class="as-page-card-title">([\s\S]*?)<\/h3>/', $m[0], $mm ) ) {
						$name = trim( strip_tags( $mm[1] ) );
					}
					$img = '';
					if ( preg_match( '/<div class="as-page-photo-kapsayici">\s*(<img[^>]*>)/', $m[0], $mm ) ) {
						$img = $mm[1];
					}
					$url = home_url( '/antrenorler/' );
					if ( preg_match( '/href="([^"]*\/antrenorler\/[^"]*)"/', $m[0], $mm ) ) {
						$url = $mm[1];
					}
					$html  = '<li class="as-trainer-card as-tilt">';
					$html .= '<div class="as-page-photo-kapsayici">' . $img . '</div>';
					$html .= '<h3 class="as-page-card-title">' . esc_html( $name ) . '</h3>';
					$html .= '<p class="as-trainer-actions"><a class="as-btn as-btn--primary as-ripple" href="' . esc_url( $url ) . '">' . esc_html( as_regen_text( $lang, 'Profile & Online Booking', 'الملف الشخصي والحجز الإلكتروني' ) ) . '</a></p>';
					$html .= '</li>';
					return $html;
				},
				$content
			);

			$content = preg_replace( '/<p>\s*<a class="as-page-link"[\s\S]*?<\/a>\s*<\/p>\s*/', '', $content );
			$content = preg_replace( '/<section class="as-page-cta[\s\S]*?<\/section>/', '', $content );
			$slug    = as_regen_slug( $page );
			$cta     = as_regen_cta_html( $slug, $lang );
			if ( '' !== $cta ) {
				$content = trim( $content ) . "\n\n" . $cta;
			}
		}

		$changed = ( $content !== (string) $page->post_content );

		if ( $changed ) {
			wp_update_post(
				array(
					'ID'           => (int) $page_id,
					'post_content' => $content,
				)
			);
		}

		$log[ $page_id ] = $changed ? 'updated:' . $lang : 'unchanged:' . $lang;
	}
}

echo json_encode( array( 'ok' => true, 'log' => $log ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . "\n";

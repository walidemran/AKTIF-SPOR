<?php
/**
 * AKTİF SPOR genel sayfalarını oluşturur (Task 9).
 *
 * Sayfalar (her biri aynı kalıcı bağlantıya sahip, idempotent olarak oluşturulur/güncellenir):
 *   - ana-sayfa             : Anasayfa (ön sayfa olarak atanır)
 *   - pt-egitim             : PT Eğitim (bireysel/grupsal antrenman + detaylar)
 *   - pt-paketleri          : PT Paketleri ve Ücretler (kredi satın alma butonları)
 *   - antrenorler           : Antrenörler (fotoğraflar + kimlik + özgeçmiş + sertifikalar)
 *   - salonlar              : Salonlar ve Kiralama (fotoğraflar + kapasite + hakem bilgisi)
 *   - rezervasyon           : Online Rezervasyon ([aktif_spor_booking_area])
 *   - uyelik                : Üyelik ([aktif_spor_membership_area])
 *   - satin-al              : Satın Alımlarım ([aktif_spor_purchases])
 *   - tesis-olanaklari       : Tesis Olanakları (Task 3'te oluşturuldu, burada güncellenir)
 *   - iletisim              : İletişim ve Erişilebilirlik
 *
 * Çalıştırma:
 *   php wordpress/wp-content/plugins/aktif-spor-core/tools/create-pages.php
 * Not: Sayfa içerikleri Türkçe ve erişilebilirlik açısından <h1> sayfa başlığı,
 * <h2> bölüm başlıkları düzenindedir.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	require dirname( __DIR__, 4 ) . '/wp-load.php';
}

if ( ! defined( 'ABSPATH' ) ) {
	exit( "WordPress yüklenemedi. wp-load.php yolu doğru değil.\n" );
}

/**
 * HTML kaçışı (etiket içermeyen alanlar için).
 *
 * @param string $text Ham metin.
 * @return string Kaçışlı metin.
 */
function aktif_spor_page_esc( $text ) {
	return esc_html( (string) $text );
}

/**
 * Antrenör kartı HTML'i üretir.
 *
 * @param WP_Post $trainer Antrenör kaydı.
 * @return string HTML.
 */
function aktif_spor_page_trainer_card( $trainer ) {
	$trainer_id = (int) $trainer->ID;
	$photo_id   = aktif_spor_core_get_trainer_photo_id( $trainer_id );
	$photo_html = $photo_id ? wp_get_attachment_image( $photo_id, 'medium', false, array( 'class' => 'as-page-photo', 'loading' => 'lazy' ) ) : '';
	$expertise  = aktif_spor_core_get_trainer_expertise( $trainer_id );
	$resume     = aktif_spor_core_get_trainer_resume( $trainer_id );
	$trainer_url = esc_url( get_permalink( $trainer_id ) );

	$summary = trim( (string) $trainer->post_excerpt );
	if ( '' === $summary && '' !== $resume ) {
		$summary = wp_trim_words( wp_strip_all_tags( $resume ), 24, '…' );
	}

	$photo_face = $photo_html ? '<div class="as-page-photo-kapsayici">' . $photo_html . '</div>' : '';

	$html  = '<li class="as-trainer-card as-tilt">';
	$html .= $photo_face;
	$html .= '<h3 class="as-page-card-title">' . aktif_spor_page_esc( $trainer->post_title ) . '</h3>';

	if ( ! empty( $expertise ) ) {
		$html .= '<ul class="as-trainer-tags">';
		foreach ( $expertise as $item ) {
			$html .= '<li class="as-trainer-tag">' . aktif_spor_page_esc( $item ) . '</li>';
		}
		$html .= '</ul>';
	}

	if ( '' !== $summary ) {
		$html .= '<p class="as-trainer-summary">' . aktif_spor_page_esc( $summary ) . '</p>';
	}

	$html .= '<p class="as-trainer-actions"><a class="as-btn as-btn--primary as-ripple" href="' . $trainer_url . '">' . esc_html__( 'Profil & Online Takvim', 'aktif-spor-core' ) . '</a></p>';
	$html .= '</li>';

	return $html;
}

/**
 * Salon kartı HTML'i üretir.
 *
 * @param WP_Post $hall Salon kaydı.
 * @return string HTML.
 */
function aktif_spor_page_hall_card( $hall ) {
	$type_label = aktif_spor_core_get_hall_type_label( (int) $hall->ID );
	$capacity   = aktif_spor_core_get_hall_capacity( (int) $hall->ID );
	$photos     = aktif_spor_core_get_hall_photos( (int) $hall->ID );
	$hall_type  = (string) get_post_meta( (int) $hall->ID, 'aktif_spor_hall_type', true );
	$category   = in_array( $hall_type, array( 'basketbol', 'hentbol', 'voleybol' ), true ) ? $hall_type : 'other';

	$html  = '<li class="as-page-card as-tilt" data-category="' . esc_attr( $category ) . '">';

	if ( ! empty( $photos ) ) {
		// Kart başına tek, keskin fotoğraf: aynı salonun ikinci fotoğrafı
		// burada tekrarlanmaz; böylece çift/üst üste görsel oluşmaz.
		$html .= '<div class="as-page-photo-kapsayici">';
		$html .= wp_get_attachment_image( (int) $photos[0], 'medium', false, array( 'class' => 'as-page-photo', 'loading' => 'lazy' ) );
		$html .= '</div>';
	}

	$html .= '<h3 class="as-page-card-title">' . aktif_spor_page_esc( $hall->post_title ) . '</h3>';
	$html .= '<p class="as-page-kv"><strong>' . aktif_spor_page_esc( __( 'Salon türü:', 'aktif-spor-core' ) ) . '</strong> ' . aktif_spor_page_esc( $type_label ) . '</p>';
	$html .= '<p class="as-page-kv"><strong>' . aktif_spor_page_esc( __( 'Kapasite:', 'aktif-spor-core' ) ) . '</strong> ' . (int) $capacity . ' ' . aktif_spor_page_esc( __( 'kişi', 'aktif-spor-core' ) ) . '</p>';
	$html .= '<p><a class="as-page-link" href="' . esc_url( home_url( '/rezervasyon/' ) ) . '">' . aktif_spor_page_esc( __( 'Salonu rezerve edin', 'aktif-spor-core' ) ) . '</a></p>';
	$html .= '</li>';

	return $html;
}

/**
 * Localized strings for the 3D hall viewer / filters (TR / EN / AR).
 *
 * @return array<string,mixed> Strings for the current language.
 */
function aktif_spor_page_hall_i18n() {
	$lang = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'tr';
	$all  = array(
		'tr' => array(
			'aria'=>'3D salon modeli: sürükleyerek döndürün, tekerlekle yakınlaştırın', 'loading'=>'3D sahne yükleniyor…',
			'sports'=>array('basketball'=>'Basketbol Sahası','handball'=>'Hentbol Sahası','volleyball'=>'Voleybol Sahası','fitness'=>'Fitness & Çok Amaçlı Salon'),
			'presetOverview'=>'Genel Bakış / Isometric','presetCourt'=>'Saha İçi / Court View','presetTop'=>'Üstten / Top View','presetAuto'=>'Otomatik Dönüş / Auto-Rotate',
			'autoOn'=>'Otomatik: Açık','autoOff'=>'Otomatik: Kapalı','left'=>'Sola döndür','right'=>'Sağa döndür','reset'=>'Başa al',
			'hint'=>'Sürükle: döndür • Tekerlek: yakınlaştır • Ok tuşları: ince ayar • Çift tık: otomatik',
			'dimsLabel'=>'Ölçüler','floorLabel'=>'Zemin','capacityLabel'=>'Kapasite','cta'=>'Bu Spor İçin Rezervasyon Yap',
			'specs'=>array('basketball'=>array('dims'=>'28 × 15 m','floor'=>'Lamine parket','capacity'=>'12 kişi'),'handball'=>array('dims'=>'40 × 20 m','floor'=>'Lamine parket','capacity'=>'14 kişi'),'volleyball'=>array('dims'=>'18 × 9 m','floor'=>'Lamine parket','capacity'=>'14 kişi'),'fitness'=>array('dims'=>'20 × 12 m','floor'=>'Kauçuk / mat','capacity'=>'10 kişi')),
			'filters'=>array('all'=>'Tümü','basketball'=>'Basketbol','handball'=>'Hentbol','volleyball'=>'Voleybol','other'=>'Diğer')
		),
		'en' => array(
			'aria'=>'3D hall model: drag to rotate, scroll to zoom', 'loading'=>'Loading 3D scene…',
			'sports'=>array('basketball'=>'Basketball Court','handball'=>'Handball Court','volleyball'=>'Volleyball Court','fitness'=>'Fitness & Multipurpose Hall'),
			'presetOverview'=>'Overview / Isometric','presetCourt'=>'Court View','presetTop'=>'Top View','presetAuto'=>'Auto-Rotate',
			'autoOn'=>'Auto: On','autoOff'=>'Auto: Off','left'=>'Rotate left','right'=>'Rotate right','reset'=>'Reset view',
			'hint'=>'Drag: rotate • Wheel: zoom • Arrow keys: fine adjust • Double-click: auto-rotate',
			'dimsLabel'=>'Dimensions','floorLabel'=>'Floor','capacityLabel'=>'Capacity','cta'=>'Book for This Sport',
			'specs'=>array('basketball'=>array('dims'=>'28 × 15 m','floor'=>'Hardwood parquet','capacity'=>'12 people'),'handball'=>array('dims'=>'40 × 20 m','floor'=>'Hardwood parquet','capacity'=>'14 people'),'volleyball'=>array('dims'=>'18 × 9 m','floor'=>'Hardwood parquet','capacity'=>'14 people'),'fitness'=>array('dims'=>'20 × 12 m','floor'=>'Rubber / mats','capacity'=>'10 people')),
			'filters'=>array('all'=>'All','basketball'=>'Basketball','handball'=>'Handball','volleyball'=>'Volleyball','other'=>'Other')
		),
		'ar' => array(
			'aria'=>'نموذج الصالة ثلاثي الأبعاد: اسحب للتدوير ومرر للتكبير', 'loading'=>'جارٍ تحميل المشهد ثلاثي الأبعاد…',
			'sports'=>array('basketball'=>'ملعب كرة السلة','handball'=>'ملعب كرة اليد','volleyball'=>'ملعب الكرة الطائرة','fitness'=>'صالة اللياقة والاستخدام المتعدد'),
			'presetOverview'=>'نظرة عامة / منظور','presetCourt'=>'من داخل الملعب','presetTop'=>'من الأعلى','presetAuto'=>'دوران تلقائي',
			'autoOn'=>'تلقائي: تشغيل','autoOff'=>'تلقائي: إيقاف','left'=>'تدوير لليسار','right'=>'تدوير لليمين','reset'=>'إعادة الضبط',
			'hint'=>'اسحب: تدوير • عجلة الفأرة: تكبير • مفاتيح الأسهم: ضبط • نقر مزدوج: دوران تلقائي',
			'dimsLabel'=>'الأبعاد','floorLabel'=>'الأرضية','capacityLabel'=>'السعة','cta'=>'احجز لهذه الرياضة',
			'specs'=>array('basketball'=>array('dims'=>'28 × 15 م','floor'=>'باركيه خشبي','capacity'=>'12 شخص'),'handball'=>array('dims'=>'40 × 20 م','floor'=>'باركيه خشبي','capacity'=>'14 شخص'),'volleyball'=>array('dims'=>'18 × 9 م','floor'=>'باركيه خشبي','capacity'=>'14 شخص'),'fitness'=>array('dims'=>'20 × 12 م','floor'=>'مطاط / حصائر','capacity'=>'10 أشخاص')),
			'filters'=>array('all'=>'الكل','basketball'=>'كرة السلة','handball'=>'كرة اليد','volleyball'=>'الكرة الطائرة','other'=>'أخرى')
		),
	);
	return isset( $all[ $lang ] ) ? $all[ $lang ] : $all['tr'];
}

/**
 * 3D hall viewer markup for the halls page.
 *
 * @return string HTML.
 */
function aktif_spor_page_hall_viewer() {
	$t    = aktif_spor_page_hall_i18n();
	$json = wp_json_encode( $t, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	$lang = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'tr';
	$book = '/rezervasyon/' . ( 'tr' === $lang ? '' : $lang . '/' );

	$html  = '<div class="as-hall-3d as-hall-3d-pro" id="as-hall-3d" data-hall-3d tabindex="0" role="application" data-hall-initial-sport="basketball" aria-label="' . esc_attr( $t['aria'] ) . '" data-i18n=\'' . esc_attr( $json ) . '\'>';
	$html .= '<div class="as-hall-3d-stage" data-hall-stage><canvas class="as-hall-3d-canvas"></canvas><span class="as-hall-3d-loading">' . esc_html( $t['loading'] ) . '</span></div>';
	$html .= '<div class="as-hall-3d-cameras" data-hall-cameras></div>';
	$html .= '<div class="as-hall-3d-controls"><button type="button" data-hall-dir="left" aria-label="' . esc_attr( $t['left'] ) . '">&#8592;</button><button type="button" data-hall-dir="right" aria-label="' . esc_attr( $t['right'] ) . '">&#8594;</button><button type="button" data-hall-auto aria-pressed="false">' . esc_html( $t['autoOff'] ) . '</button><button type="button" data-hall-reset>' . esc_html( $t['reset'] ) . '</button></div>';
	$html .= '<p class="as-hall-3d-hint">' . esc_html( $t['hint'] ) . '</p>';
	$html .= '<div class="as-hall-sport-switcher" data-hall-switcher></div>';
	$html .= '<div class="as-hall-spec-strip" data-hall-specs data-booking-url="' . esc_url( home_url( $book ) ) . '"></div>';
	$html .= '</div>';
	return $html;
}

/**
 * Hall category filter pills.
 *
 * @return string HTML.
 */
function aktif_spor_page_hall_filters() {
	$t    = aktif_spor_page_hall_i18n();
	$html = '<div class="as-hall-filters" role="group" aria-label="Hall filters">';
	foreach ( $t['filters'] as $key => $label ) {
		$html .= '<button type="button" data-hall-filter="' . esc_attr( $key ) . '"' . ( 'all' === $key ? ' class="is-active" aria-pressed="true"' : '' ) . '>' . esc_html( $label ) . '</button>';
	}
	$html .= '</div>';
	return $html;
}

/**
 * Paket kartı HTML'i üretir (satın alma butonu dahil).
 *
 * @param WP_Post $package Paket kaydı.
 * @return string HTML.
 */
function aktif_spor_page_package_card( $package ) {
	$price       = aktif_spor_core_get_package_price( (int) $package->ID );
	$sessions    = aktif_spor_core_get_package_sessions( (int) $package->ID );
	$description = aktif_spor_core_get_package_description( (int) $package->ID );

	$html  = '<article class="as-page-card as-tilt">';
	$html .= '<h3 class="as-page-card-title">' . aktif_spor_page_esc( $package->post_title ) . '</h3>';
	$html .= '<p class="as-page-kv"><strong>' . aktif_spor_page_esc( __( 'Seans:', 'aktif-spor-core' ) ) . '</strong> ' . (int) $sessions . ' | <strong>' . aktif_spor_page_esc( __( 'Ücret:', 'aktif-spor-core' ) ) . '</strong> ' . esc_html( number_format( (float) $price, 2, ',', '.' ) ) . ' TL</p>';
	if ( '' !== $description ) {
		$html .= '<p>' . aktif_spor_page_esc( $description ) . '</p>';
	}
	$html .= '[aktif_spor_package_buy package_id="' . (int) $package->ID . '"]';
	$html .= '</article>';

	return $html;
}

/**
 * Antrenörler sayfasının içerik HTML'ini üretir.
 *
 * @return string HTML.
 */
function aktif_spor_page_trainers_content() {
	$trainers = get_posts( array(
		'post_type'      => 'trainer',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );

	$html  = '<p>AKTİF SPOR\'ta bireysel ve grup antrenmanlarını yöneten uzman antrenör kadromuzu aşağıda inceleyebilirsiniz. Uzmanlık alanı, özgeçmiş, sertifika ve belgeler her antrenörün kartında yer alır; online takvimden uygun saate randevu alın.</p>';
	$html .= '<h2>' . aktif_spor_page_esc( __( 'Antrenör Kadromuz', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<ul class="as-page-cards">';

	foreach ( $trainers as $trainer ) {
		$html .= aktif_spor_page_trainer_card( $trainer );
	}

	$html .= '</ul>';

	return $html;
}

/**
 * Salonlar sayfasının içerik HTML'ini üretir.
 *
 * @return string HTML.
 */
function aktif_spor_page_halls_content() {
	$halls = get_posts( array(
		'post_type'      => 'hall',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );

	$html  = '<p>AKTİF SPOR\'ta milli ve profesyonel karşılaşmalara uygun standartlarda salonlar bulunur. Her salonumuz ölçü, kapasite, zemin ve hakem hizmeti seçenekleriyle listelenmiştir.</p>';
	$html .= '<h2>' . aktif_spor_page_esc( __( '3D Salon Turu', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<p>' . aktif_spor_page_esc( __( 'Aşağıdaki 3D modeli fareyle sürükleyerek ya da tekerlekle döndürebilir, ok tuşlarıyla ince ayar yapabilirsiniz. Dokunmatik ekranda parmağınızla kaydırın.', 'aktif-spor-core' ) ) . '</p>';
	$html .= aktif_spor_page_hall_viewer();
	$html .= '<h2>' . aktif_spor_page_esc( __( 'Salonlar', 'aktif-spor-core' ) ) . '</h2>';
	$html .= aktif_spor_page_hall_filters();
	$html .= '<ul class="as-halls-grid">';

	foreach ( $halls as $hall ) {
		$html .= aktif_spor_page_hall_card( $hall );
	}

	$html .= '</ul>';
	$html .= '<h2>' . aktif_spor_page_esc( __( 'Hakem Hizmeti', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<p>Salon kiralarken hakem hizmeti de rezervasyon sırasında seçilebilir. Hakem Hizmeti kaydımız, resmi federasyon lisanslı hakemlerin görevlendirildiği maçlar içindir; rezervasyon formunda hakem sayısını seçin, hakem havuzundaki müsaitlik otomatik denetlenir.</p>';
	$html .= '<h2>' . aktif_spor_page_esc( __( 'Rezervasyon ve Ücretlendirme', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<p>Salonlar saatlik kiralanır. Üniversite öğrencilerine ve üyelerimize %20 indirim uygulanır. Rezervasyon onaylandığında üye panelinizdeki "Rezervasyonlarım" listesinde ve e-posta ile bilgilendirilirsiniz.</p>';

	return $html;
}

/**
 * Paketler sayfasının içerik HTML'ini üretir.
 *
 * @return string HTML.
 */
function aktif_spor_page_packages_content() {
	$packages = get_posts( array(
		'post_type'      => 'package',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );

	$html  = '<p>AKTİF SPOR PT paketleri, seans ücretleri ve içerikleri aşağıdaki tabloda listelenir. Paket satın alındığında seans sayısı kadar kredi hesabınıza otomatik eklenir (örn. 8 seans paket için 8 kredi); krediler rezervasyonlarda kullanılır.</p>';
	$html .= '<h2>' . aktif_spor_page_esc( __( 'PT Paketleri ve Seans Ücretleri', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<div class="as-page-paketler">';

	foreach ( $packages as $package ) {
		$html .= aktif_spor_page_package_card( $package );
	}

	$html .= '</div>';
	$html .= '<p>' . aktif_spor_page_esc( __( 'Kredi bakiyenizi ve satın alma geçmişinizi üye panelinizden görüntüleyebilirsiniz.', 'aktif-spor-core' ) ) . '</p>';

	return $html;
}

/**
 * Anasayfa bölümlerinde kullanılan SVG ikonunu üretir.
 *
 * @param string $name İkon adı (dosya adı eki).
 * @return string HTML.
 */
function aktif_spor_home_icon( $name ) {
	return '<span class="as-icon as-icon--' . sanitize_html_class( $name ) . '" aria-hidden="true"></span>';
}

/**
 * Görsel varlık dosyasını (tema assets/img içinde) döndürür.
 * Gerçekçi stok fotoğraflar SVG illüstrasyonların yerini alır.
 *
 * @param string $name Görsel adı.
 * @return string Dosya adı.
 */
function aktif_spor_media_file( $name ) {
	$map = array(
		'hero'          => 'photo-hero.jpg',
		'basketball'    => 'photo-basketball.jpg',
		'volleyball'    => 'photo-volleyball.jpg',
		'fitness'       => 'photo-fitness.jpg',
		'conditioning'  => 'photo-conditioning.jpg',
		'map'           => 'photo-gym-wide.jpg',
		'hall'          => 'photo-hall.jpg',
		'gym-wide'      => 'photo-gym-wide.jpg',
		'volleyball-hall' => 'photo-volleyball-hall.jpg',
	);

	if ( isset( $map[ $name ] ) ) {
		return $map[ $name ];
	}

	return 'illus-' . sanitize_file_name( $name ) . '.svg';
}

/**
 * Görsel varlık URL'sini döndürür.
 *
 * @param string $name Görsel adı.
 * @return string URL.
 */
function aktif_spor_media_src( $name ) {
	return get_theme_file_uri( 'assets/img/' . aktif_spor_media_file( $name ) );
}

/**
 * Anasayfa bölümlerinde kullanılan görseli üretir (gerçekçi fotoğraf).
 *
 * @param string $name Görsel adı.
 * @param string $alt  Alternatif metin.
 * @return string HTML.
 */
function aktif_spor_home_illus( $name, $alt ) {
	return '<img class="as-illus" src="' . esc_url( aktif_spor_media_src( $name ) ) . '" alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async" width="1200" height="800">';
}

/**
 * Görsel döndürücü (autoplay + manuel, klavye ve hover/odak destekli).
 *
 * @param array<int,array{name:string,alt:string}> $slides Slaytlar.
 * @param string $class CSS sınıfı öneki (örn. as-hero-rotator).
 * @param int    $delay Otomatik geçiş gecikmesi (ms).
 * @return string HTML.
 */
function aktif_spor_media_rotator( $slides, $class = '', $delay = 6000 ) {
	$html  = '<div class="as-rotator ' . esc_attr( $class ) . '" data-rotator data-rotator-delay="' . (int) $delay . '">';
	foreach ( $slides as $i => $slide ) {
		$active = ( 0 === $i ) ? ' is-active' : '';
		$html  .= '<img class="as-rotator-slide' . $active . '" src="' . esc_url( aktif_spor_media_src( $slide['name'] ) ) . '" alt="' . esc_attr( $slide['alt'] ) . '" ' . ( 0 === $i ? 'loading="eager"' : 'loading="lazy"' ) . ' decoding="async" width="1200" height="800">';
	}
	$html .= '<button type="button" class="as-rotator-nav as-rotator-nav--prev" aria-label="' . esc_attr( __( 'Önceki görsel', 'aktif-spor-core' ) ) . '">‹</button>';
	$html .= '<button type="button" class="as-rotator-nav as-rotator-nav--next" aria-label="' . esc_attr( __( 'Sonraki görsel', 'aktif-spor-core' ) ) . '">›</button>';
	$html .= '<div class="as-rotator-dots" role="tablist" aria-label="' . esc_attr( __( 'Görselleri seç', 'aktif-spor-core' ) ) . '">';
	foreach ( $slides as $i => $slide ) {
		$active = ( 0 === $i ) ? ' is-active' : '';
		$html  .= '<button type="button" class="as-rotator-dot' . $active . '" role="tab" aria-selected="' . ( 0 === $i ? 'true' : 'false' ) . '" aria-label="' . esc_attr( sprintf( __( '%d. görsel', 'aktif-spor-core' ), $i + 1 ) ) . '"></button>';
	}
	$html .= '</div></div>';

	return $html;
}

/**
 * Bir görsel adı için Türkçe alt metin üretir.
 *
 * @param string $name Görsel adı.
 * @return string Alt metin.
 */
function aktif_spor_illus_alt( $name ) {
	$labels = array(
		'hero'            => __( 'AKTİF SPOR spor kompleksi ve antrenman alanı', 'aktif-spor-core' ),
		'basketball'      => __( 'Basketbol salonu ve parkede antrenman', 'aktif-spor-core' ),
		'volleyball'      => __( 'Voleybol sahası ve maç alanı', 'aktif-spor-core' ),
		'fitness'         => __( 'Fitness ve ağırlık antrenman alanı', 'aktif-spor-core' ),
		'conditioning'    => __( 'Grup kondisyon ve fonksiyonel antrenman', 'aktif-spor-core' ),
		'map'             => __( 'AKTİF SPOR tesis ve spor alanı görünümü', 'aktif-spor-core' ),
		'hall'            => __( 'Spor salonu iç görünümü', 'aktif-spor-core' ),
		'gym-wide'        => __( 'Geniş fitness ve spor tesisi alanı', 'aktif-spor-core' ),
		'volleyball-hall' => __( 'Voleybol salonu ve saha düzeni', 'aktif-spor-core' ),
	);

	return isset( $labels[ $name ] ) ? $labels[ $name ] : __( 'AKTİF SPOR görseli', 'aktif-spor-core' );
}

/**
 * Birincil görselin ardından dönen ek görselleri seçer (ilk görsel korunur, tekrarlar atılır).
 *
 * @param string   $primary Öncelikli görsel adı.
 * @param string[] $extra   Ek adaylar.
 * @return array<int,array{name:string,alt:string}>
 */
function aktif_spor_rotator_slides( $primary, $extra = array() ) {
	$first   = array( $primary );
	$ordered = array_merge( $first, $extra );
	$seen    = array();
	$slides  = array();
	foreach ( $ordered as $name ) {
		if ( isset( $seen[ $name ] ) ) {
			continue;
		}
		$seen[ $name ] = true;
		$slides[]      = array(
			'name' => $name,
			'alt'  => aktif_spor_illus_alt( $name ),
		);
		if ( count( $slides ) >= 3 ) {
			break;
		}
	}
	return $slides;
}

/**
 * Anasayfa hero bölümü (sayfanın tek H1'ini sağlar).
 *
 * @return string HTML.
 */
function aktif_spor_home_hero() {
	$html  = '<section class="as-section as-reveal as-hero" aria-labelledby="as-hero-title">';
	$html .= '<div class="as-hero-inner">';
	$html .= '<div class="as-hero-copy">';
	$html .= '<p class="as-hero-eyebrow">' . aktif_spor_page_esc( __( 'MUDANYA • SPOR KOMPLEKSİ', 'aktif-spor-core' ) ) . '</p>';
	$html .= '<h1 id="as-hero-title" class="as-hero-title">' . aktif_spor_page_esc( __( 'Hedefine ulaşmanın en aktif yolu', 'aktif-spor-core' ) ) . '</h1>';
	$html .= '<p class="as-hero-lead">' . aktif_spor_page_esc( __( 'Uzman antrenör kadrosu, milli standartlarda salonlar ve kredi tabanlı üyelik sistemiyle bireysel gelişimini tek çatı altında sürdür. Online rezervasyonla uygun saati saniyeler içinde ayırt.', 'aktif-spor-core' ) ) . '</p>';
	$html .= '<p class="as-hero-actions"><a class="as-btn as-btn--primary as-magnetic as-ripple" href="' . esc_url( home_url( '/rezervasyon/' ) ) . '">' . aktif_spor_page_esc( __( 'Rezervasyon Yap', 'aktif-spor-core' ) ) . ' ' . aktif_spor_home_icon( 'arrow-right' ) . '</a> <a class="as-btn as-btn--ghost as-magnetic as-ripple" href="' . esc_url( home_url( '/pt-paketleri/' ) ) . '">' . aktif_spor_page_esc( __( 'Paketleri İncele', 'aktif-spor-core' ) ) . '</a></p>';
	$html .= '</div>';
	$html .= '<div class="as-hero-art as-parallax" data-parallax-speed="0.12">';
	$html .= '<div class="as-scene-3d" aria-hidden="true">';
	$html .= '<div class="as-cube">';
	$html .= '<div class="as-cube-face as-cube-face--front">' . aktif_spor_home_icon( 'basketball' ) . '<span>Basketbol</span></div>';
	$html .= '<div class="as-cube-face as-cube-face--back">' . aktif_spor_home_icon( 'volleyball' ) . '<span>Voleybol</span></div>';
	$html .= '<div class="as-cube-face as-cube-face--right">' . aktif_spor_home_icon( 'dumbbell' ) . '<span>Fitness</span></div>';
	$html .= '<div class="as-cube-face as-cube-face--left">' . aktif_spor_home_icon( 'whistle' ) . '<span>Antrenman</span></div>';
	$html .= '<div class="as-cube-face as-cube-face--top">' . aktif_spor_home_icon( 'stopwatch' ) . '<span>Performans</span></div>';
	$html .= '<div class="as-cube-face as-cube-face--bottom">' . aktif_spor_home_icon( 'shield' ) . '<span>Güvenlik</span></div>';
	$html .= '</div>';
	// floating particles
	for ( $i = 0; $i < 8; $i++ ) {
		$html .= '<span class="as-particle" style="width:' . ( 6 + $i * 2 ) . 'px;height:' . ( 6 + $i * 2 ) . 'px;left:' . ( 10 + $i * 11 ) . '%;top:' . ( 15 + ( $i * 9 ) % 70 ) . '%;animation-delay:' . ( $i * 0.4 ) . 's;"></span>';
	}
	$html .= '</div>';
	$html .= aktif_spor_media_rotator( aktif_spor_rotator_slides( 'hero', array( 'basketball', 'volleyball', 'conditioning', 'fitness' ) ), 'as-hero-rotator', 5500 );
	$html .= '</div>';
	$html .= '</div></section>';

	return $html;
}

/**
 * Anasayfa hızlı erişim bölümü (mevcut as-page-hızlı-liste sınıfı korunur).
 *
 * @return string HTML.
 */
function aktif_spor_home_quicklinks() {
	$links = array(
		'/pt-egitim/'         => __( 'PT Eğitim Programları', 'aktif-spor-core' ),
		'/pt-paketleri/'      => __( 'PT Paketleri ve Ücretler', 'aktif-spor-core' ),
		'/antrenor-kadromuz/' => __( 'Antrenörlerimizi Tanıyın', 'aktif-spor-core' ),
		'/salonlarimiz/'      => __( 'Salonlarımız ve Kiralama', 'aktif-spor-core' ),
		'/rezervasyon/'       => __( 'Online Rezervasyon', 'aktif-spor-core' ),
		'/uyelik/'            => __( 'Üye Olun / Giriş Yapın', 'aktif-spor-core' ),
		'/tesis-olanaklari/'   => __( 'Tesis Olanakları', 'aktif-spor-core' ),
		'/iletisim/'          => __( 'İletişim ve Erişilebilirlik', 'aktif-spor-core' ),
	);

	$html  = '<section class="as-section as-reveal as-quicklinks">';
	$html .= '<h2 class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Hızlı Erişim', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<ul class="as-page-hızlı-liste">';

	foreach ( $links as $path => $label ) {
		$html .= '<li><a class="as-page-link" href="' . esc_url( home_url( $path ) ) . '">' . aktif_spor_page_esc( $label ) . '</a></li>';
	}

	$html .= '</ul></section>';

	return $html;
}

/**
 * Anasayfa güven şeridi (4 madde + ikon).
 *
 * @return string HTML.
 */
function aktif_spor_home_strip() {
	$items = array(
		array( 'users', __( 'Uzman kadro', 'aktif-spor-core' ), __( '4 antrenör, birebir ve küçük grup desteği', 'aktif-spor-core' ) ),
		array( 'shield', __( 'Milli standart salonlar', 'aktif-spor-core' ), __( '2 basketbol + 1 voleybol salonu', 'aktif-spor-core' ) ),
		array( 'calendar', __( 'Online rezervasyon', 'aktif-spor-core' ), __( 'Çakışma kontrolüyle anında onay', 'aktif-spor-core' ) ),
		array( 'credit-card', __( 'Kredi sistemi', 'aktif-spor-core' ), __( 'Paket al, kredini kullan, takip et', 'aktif-spor-core' ) ),
	);

	$html = '<section class="as-section as-reveal as-strip" aria-label="' . esc_attr( __( 'Güven şeridi', 'aktif-spor-core' ) ) . '">';

	foreach ( $items as $item ) {
		$html .= '<div class="as-strip-item as-tilt">';
		$html .= '<span class="as-strip-icon">' . aktif_spor_home_icon( $item[0] ) . '</span>';
		$html .= '<div class="as-strip-copy">';
		$html .= '<strong class="as-strip-title">' . aktif_spor_page_esc( $item[1] ) . '</strong>';
		$html .= '<span class="as-strip-text">' . aktif_spor_page_esc( $item[2] ) . '</span>';
		$html .= '</div></div>';
	}

	$html .= '</section>';

	return $html;
}

/**
 * Anasayfa istatistik bandı (6 sayı).
 *
 * @return string HTML.
 */
function aktif_spor_home_stats() {
	$stats = array(
		array( '4', __( 'Uzman antrenör', 'aktif-spor-core' ) ),
		array( '3', __( 'Salon', 'aktif-spor-core' ) ),
		array( '8', __( 'Soyunma odası', 'aktif-spor-core' ) ),
		array( '120', __( 'Araçlık otopark', 'aktif-spor-core' ) ),
		array( '07–23', __( 'Açık saatler', 'aktif-spor-core' ) ),
		array( '4', __( 'Kişilik grup PT', 'aktif-spor-core' ) ),
	);

	$html = '<section class="as-section as-reveal as-stats" aria-label="' . esc_attr( __( 'İstatistikler', 'aktif-spor-core' ) ) . '">';

	foreach ( $stats as $stat ) {
		$html .= '<div class="as-stat as-tilt as-reveal">';
		if ( ctype_digit( (string) $stat[0] ) ) {
			$html .= '<span class="as-stat-value as-counter" data-counter-target="' . (int) $stat[0] . '" data-counter-suffix="">0</span>';
		} else {
			$html .= '<span class="as-stat-value">' . aktif_spor_page_esc( $stat[0] ) . '</span>';
		}
		$html .= '<span class="as-stat-label">' . aktif_spor_page_esc( $stat[1] ) . '</span>';
		$html .= '</div>';
	}

	$html .= '</section>';

	return $html;
}

/**
 * Anasayfa "Neden AKTİF SPOR?" özellik kartları (6 madde).
 *
 * @return string HTML.
 */
function aktif_spor_home_features() {
	$features = array(
		array( 'users', __( 'Uzman antrenör kadrosu', 'aktif-spor-core' ), __( '4 antrenör; birebir ve küçük grup desteği, hedefe özel program.', 'aktif-spor-core' ) ),
		array( 'shield', __( 'Milli standart salonlar', 'aktif-spor-core' ), __( '2 basketbol + 1 voleybol salonu, lisanslı hakem hizmeti seçeneği.', 'aktif-spor-core' ) ),
		array( 'credit-card', __( 'Kredi tabanlı üyelik', 'aktif-spor-core' ), __( 'Paket al, kredini kullan, üye panelinden takip et.', 'aktif-spor-core' ) ),
		array( 'calendar', __( 'Çakışmasız rezervasyon', 'aktif-spor-core' ), __( 'Antrenörünüzü ya da salonunuzu seçin, uygun saati anında ayırt.', 'aktif-spor-core' ) ),
		array( 'accessibility', __( 'Tesis olanakları', 'aktif-spor-core' ), __( '8 soyunma odası, 24 saat sıcak duş, 120 araçlık otopark, kafe.', 'aktif-spor-core' ) ),
		array( 'wifi', __( 'Engelsiz ve bağlantılı', 'aktif-spor-core' ), __( 'Her gün 07:00 – 23:00 açık, ücretsiz Wi-Fi, engelsiz ulaşım.', 'aktif-spor-core' ) ),
	);

	$html  = '<section class="as-section as-reveal as-features-section" aria-labelledby="as-features-title">';
	$html .= '<h2 id="as-features-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Neden AKTİF SPOR?', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<div class="as-features">';

	foreach ( $features as $feature ) {
		$html .= '<article class="as-feature as-tilt">';
		$html .= '<span class="as-feature-icon">' . aktif_spor_home_icon( $feature[0] ) . '</span>';
		$html .= '<h3 class="as-feature-title">' . aktif_spor_page_esc( $feature[1] ) . '</h3>';
		$html .= '<p class="as-feature-text">' . aktif_spor_page_esc( $feature[2] ) . '</p>';
		$html .= '</article>';
	}

	$html .= '</div></section>';

	return $html;
}

/**
 * Anasayfa branş kartları (4 branş + illüstrasyon).
 *
 * @return string HTML.
 */
function aktif_spor_home_branches() {
	$branches = array(
		array( 'basketball', __( 'Basketbol', 'aktif-spor-core' ), __( '2 tam saha basketbol salonu, lisanslı hakem ve kiralama seçeneği.', 'aktif-spor-core' ), '/salonlarimiz/' ),
		array( 'volleyball', __( 'Voleybol', 'aktif-spor-core' ), __( 'Milli standartlarda voleybol salonu, turnuva ve antrenman desteği.', 'aktif-spor-core' ), '/salonlarimiz/' ),
		array( 'fitness', __( 'Bireysel PT', 'aktif-spor-core' ), __( 'Antrenörünüzle bire bir, hedefe özel program ve takip.', 'aktif-spor-core' ), '/pt-egitim/' ),
		array( 'conditioning', __( 'Grup PT / Kondisyon', 'aktif-spor-core' ), __( 'En fazla 4 kişilik gruplarda devre ve fonksiyonel çalışma.', 'aktif-spor-core' ), '/pt-egitim/' ),
	);

	$html  = '<section class="as-section as-reveal as-branches-section" aria-labelledby="as-branches-title">';
	$html .= '<h2 id="as-branches-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Branşlarımız', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<div class="as-branches">';

	foreach ( $branches as $branch ) {
		$html .= '<article class="as-branch as-tilt">';
		$html .= aktif_spor_home_illus( $branch[0], sprintf( __( '%s illüstrasyonu', 'aktif-spor-core' ), $branch[1] ) );
		$html .= '<div class="as-branch-body">';
		$html .= '<h3 class="as-branch-title">' . aktif_spor_page_esc( $branch[1] ) . '</h3>';
		$html .= '<p class="as-branch-text">' . aktif_spor_page_esc( $branch[2] ) . '</p>';
		$html .= '<p><a class="as-page-link" href="' . esc_url( home_url( $branch[3] ) ) . '">' . aktif_spor_page_esc( __( 'İncele', 'aktif-spor-core' ) ) . ' ' . aktif_spor_home_icon( 'arrow-right' ) . '</a></p>';
		$html .= '</div></article>';
	}

	$html .= '</div></section>';

	return $html;
}

/**
 * Anasayfa salon önizleme bölümü (en çok 3 salon).
 *
 * @return string HTML.
 */
function aktif_spor_home_showcase_halls() {
	$halls = get_posts( array(
		'post_type'      => 'hall',
		'post_status'    => 'publish',
		'posts_per_page' => 3,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );

	$html  = '<section class="as-section as-reveal as-showcase-section" aria-labelledby="as-showcase-halls-title">';
	$html .= '<h2 id="as-showcase-halls-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Salonlarımız', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<ul class="as-page-cards as-showcase">';

	foreach ( $halls as $hall ) {
		$html .= aktif_spor_page_hall_card( $hall );
	}

	$html .= '</ul>';
	$html .= '<p><a class="as-page-link" href="' . esc_url( home_url( '/salonlarimiz/' ) ) . '">' . aktif_spor_page_esc( __( 'Tüm salonları görüntüle', 'aktif-spor-core' ) ) . ' ' . aktif_spor_home_icon( 'arrow-right' ) . '</a></p>';
	$html .= '</section>';

	return $html;
}

/**
 * Anasayfa antrenör önizleme bölümü (en çok 3 antrenör).
 *
 * @return string HTML.
 */
function aktif_spor_home_showcase_trainers() {
	$trainers = get_posts( array(
		'post_type'      => 'trainer',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );

	$html  = '<section class="as-section as-reveal as-showcase-section" aria-labelledby="as-showcase-trainers-title">';
	$html .= '<h2 id="as-showcase-trainers-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Antrenörlerimiz', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<ul class="as-page-cards as-showcase">';

	foreach ( $trainers as $trainer ) {
		$html .= aktif_spor_page_trainer_card( $trainer );
	}

	$html .= '</ul>';
	$html .= '<p><a class="as-page-link" href="' . esc_url( home_url( '/antrenor-kadromuz/' ) ) . '">' . aktif_spor_page_esc( __( 'Tüm antrenörleri görüntüle', 'aktif-spor-core' ) ) . ' ' . aktif_spor_home_icon( 'arrow-right' ) . '</a></p>';
	$html .= '</section>';

	return $html;
}

/**
 * Anasayfa PT paketleri bölümü (en çok 3 paket).
 *
 * @return string HTML.
 */
function aktif_spor_home_pricing() {
	$packages = get_posts( array(
		'post_type'      => 'package',
		'post_status'    => 'publish',
		'posts_per_page' => 3,
		'orderby'        => 'title',
		'order'          => 'ASC',
	) );

	$html  = '<section class="as-section as-reveal as-pricing-section" aria-labelledby="as-pricing-title">';
	$html .= '<h2 id="as-pricing-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'PT Paketleri', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<div class="as-page-paketler as-pricing">';

	foreach ( $packages as $package ) {
		$html .= aktif_spor_page_package_card( $package );
	}

	$html .= '</div>';
	$html .= '<p><a class="as-page-link" href="' . esc_url( home_url( '/pt-paketleri/' ) ) . '">' . aktif_spor_page_esc( __( 'Tüm paketleri görüntüle', 'aktif-spor-core' ) ) . ' ' . aktif_spor_home_icon( 'arrow-right' ) . '</a></p>';
	$html .= '</section>';

	return $html;
}

/**
 * Anasayfa "Nasıl çalışır?" adımları (4 adım).
 *
 * @return string HTML.
 */
function aktif_spor_home_steps() {
	$steps = array(
		array( '1', __( 'Üye olun', 'aktif-spor-core' ), __( 'Form doldurun, e-posta ve şifreyle anında hesabınız açılsın.', 'aktif-spor-core' ) ),
		array( '2', __( 'Paket seçin', 'aktif-spor-core' ), __( 'PT paketi satın alın, seans sayısı kadar kredi hesabınıza eklensin.', 'aktif-spor-core' ) ),
		array( '3', __( 'Rezervasyon yapın', 'aktif-spor-core' ), __( 'Antrenörünüzü ya da salonunuzu seçin, uygun saati takvimden işaretleyin.', 'aktif-spor-core' ) ),
		array( '4', __( 'Takip edin', 'aktif-spor-core' ), __( 'Kredi bakiyeniz, rezervasyonlarınız ve satın alımlarınız tek panelden.', 'aktif-spor-core' ) ),
	);

	$html  = '<section class="as-section as-reveal as-steps-section" aria-labelledby="as-steps-title">';
	$html .= '<h2 id="as-steps-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Nasıl Çalışır?', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<div class="as-steps">';

	foreach ( $steps as $step ) {
		$html .= '<div class="as-step as-tilt">';
		$html .= '<span class="as-step-number">' . aktif_spor_page_esc( $step[0] ) . '</span>';
		$html .= '<h3 class="as-step-title">' . aktif_spor_page_esc( $step[1] ) . '</h3>';
		$html .= '<p class="as-step-text">' . aktif_spor_page_esc( $step[2] ) . '</p>';
		$html .= '</div>';
	}

	$html .= '</div></section>';

	return $html;
}

/**
 * Anasayfa tesis olanakları ızgarası (8 kutucuk).
 *
 * @return string HTML.
 */
function aktif_spor_home_amenities() {
	$items = array(
		array( 'locker', __( 'Soyunma odaları', 'aktif-spor-core' ) ),
		array( 'shower', __( 'Sıcak duşlar', 'aktif-spor-core' ) ),
		array( 'parking', __( 'Otopark', 'aktif-spor-core' ) ),
		array( 'cafe', __( 'Kafe', 'aktif-spor-core' ) ),
		array( 'wifi', __( 'Ücretsiz Wi-Fi', 'aktif-spor-core' ) ),
		array( 'accessibility', __( 'Engelsiz ulaşım', 'aktif-spor-core' ) ),
		array( 'locker', __( 'Kilitli dolaplar', 'aktif-spor-core' ) ),
		array( 'users', __( 'Dinlenme alanı', 'aktif-spor-core' ) ),
	);

	$html  = '<section class="as-section as-reveal as-amenities-section" aria-labelledby="as-amenities-title">';
	$html .= '<h2 id="as-amenities-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Tesis Olanakları', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<div class="as-amenities">';

	foreach ( $items as $item ) {
		$html .= '<div class="as-amenity as-tilt">';
		$html .= '<span class="as-amenity-icon">' . aktif_spor_home_icon( $item[0] ) . '</span>';
		$html .= '<span class="as-amenity-label">' . aktif_spor_page_esc( $item[1] ) . '</span>';
		$html .= '</div>';
	}

	$html .= '</div></section>';

	return $html;
}

/**
 * Anasayfa saat & konum bloğu (harita illüstrasyonu ile).
 *
 * @return string HTML.
 */
function aktif_spor_home_info() {
	$html  = '<section class="as-section as-reveal as-info" aria-labelledby="as-info-title">';
	$html .= '<div class="as-info-card">';
	$html .= '<h2 id="as-info-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Saat & Konum', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<ul>';
	$html .= '<li><strong>' . aktif_spor_page_esc( __( 'Adres:', 'aktif-spor-core' ) ) . '</strong> Atatürk Mahallesi, Spor Sk. No: 7, 16940 Mudanya / Bursa</li>';
	$html .= '<li><strong>' . aktif_spor_page_esc( __( 'Telefon:', 'aktif-spor-core' ) ) . '</strong> 0224 544 07 07</li>';
	$html .= '<li><strong>' . aktif_spor_page_esc( __( 'Çalışma Saatleri:', 'aktif-spor-core' ) ) . '</strong> Her gün 07:00 – 23:00</li>';
	$html .= '<li><strong>' . aktif_spor_page_esc( __( 'E-posta:', 'aktif-spor-core' ) ) . '</strong> info@aktifspor.example.com.tr</li>';
	$html .= '</ul>';
	$html .= '<p><a class="as-page-link" href="' . esc_url( home_url( '/iletisim/' ) ) . '">' . aktif_spor_page_esc( __( 'İletişim ve erişilebilirlik', 'aktif-spor-core' ) ) . ' ' . aktif_spor_home_icon( 'arrow-right' ) . '</a></p>';
	$html .= '</div>';
	$html .= '<div class="as-info-map">' . aktif_spor_home_illus( 'map', __( 'Mudanya konum haritası illüstrasyonu', 'aktif-spor-core' ) ) . '</div>';
	$html .= '</section>';

	return $html;
}

/**
 * Anasayfa müşteri yorumları bölümü (3 demo yorum).
 *
 * @return string HTML.
 */
function aktif_spor_home_testimonials() {
	$items = array(
		array( 'Ayşe Yılmaz', __( 'Üye', 'aktif-spor-core' ), __( 'Antrenörümün programı sayesinde 3 ayda hedefime ulaştım. Salonlar temiz ve ekipman güncel.', 'aktif-spor-core' ) ),
		array( 'Mehmet Demir', __( 'Üye', 'aktif-spor-core' ), __( 'Online rezervasyon çok pratik; çakışma kontrolü gerçekten çalışıyor. Kredi sistemi şeffaf.', 'aktif-spor-core' ) ),
		array( 'Elif Kaya', __( 'Üye', 'aktif-spor-core' ), __( 'Grup PT seansları motive edici ve en fazla 4 kişilik, ilgi hiç azalmıyor.', 'aktif-spor-core' ) ),
	);

	$html  = '<section class="as-section as-reveal as-testimonials-section" aria-labelledby="as-testimonials-title">';
	$html .= '<h2 id="as-testimonials-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Üyelerimiz Ne Diyor?', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<div class="as-testimonials">';

	foreach ( $items as $item ) {
		$html .= '<article class="as-testimonial as-tilt">';
		$html .= '<div class="as-testimonial-stars" aria-label="' . esc_attr( sprintf( __( '%d üzerinden 5 yıldız', 'aktif-spor-core' ), 5 ) ) . '">';
		for ( $i = 0; $i < 5; $i++ ) {
			$html .= aktif_spor_home_icon( 'star' );
		}
		$html .= '</div>';
		$html .= '<p class="as-testimonial-quote">“' . aktif_spor_page_esc( $item[2] ) . '”</p>';
		$html .= '<p class="as-testimonial-author"><strong>' . aktif_spor_page_esc( $item[0] ) . '</strong> <span class="as-testimonial-role">— ' . aktif_spor_page_esc( $item[1] ) . '</span></p>';
		$html .= '</article>';
	}

	$html .= '</div></section>';

	return $html;
}

/**
 * Anasayfa SSS bölümü (6 soru, details/summary).
 *
 * @return string HTML.
 */
function aktif_spor_home_faq() {
	$items = array(
		array( __( 'Üyelik nasıl başlar?', 'aktif-spor-core' ), __( 'Üyelik formunu doldurun; e-posta ve şifrenizle anında hesabınız açılır. İlk PT seansı ücretsiz tanışma görüşmesidir.', 'aktif-spor-core' ) ),
		array( __( 'Kredi (kredi) sistemi nasıl çalışır?', 'aktif-spor-core' ), __( 'PT paketi satın alırsınız, seans sayısı kadar kredi hesabınıza eklenir. Rezervasyonlarda kredinizden düşülür.', 'aktif-spor-core' ) ),
		array( __( 'Rezervasyon iptali mümkün mü?', 'aktif-spor-core' ), __( 'Seans en az 24 saat önceden iptal edilirse ödeme kredi üzerine geri yüklenir.', 'aktif-spor-core' ) ),
		array( __( 'Salon kiralama nasıl yapılır?', 'aktif-spor-core' ), __( 'Salonlar sayfasından salon seçip rezervasyon formundan uygun saati işaretleyin; onay anında gelir.', 'aktif-spor-core' ) ),
		array( __( 'Tesis olanakları nelerdir?', 'aktif-spor-core' ), __( '8 soyunma odası, 24 saat sıcak duş, 120 araçlık otopark, kafe, ücretsiz Wi-Fi ve engelsiz ulaşım.', 'aktif-spor-core' ) ),
		array( __( 'Çalışma saatleri nedir?', 'aktif-spor-core' ), __( 'Her gün 07:00 – 23:00 açığız; tatil günlerinde duyuru ile bildirilir.', 'aktif-spor-core' ) ),
	);

	$html  = '<section class="as-section as-reveal as-faq-section" aria-labelledby="as-faq-title">';
	$html .= '<h2 id="as-faq-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Sıkça Sorulan Sorular', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<div class="as-faq">';

	foreach ( $items as $item ) {
		$html .= '<details class="as-faq-item">';
		$html .= '<summary>' . aktif_spor_page_esc( $item[0] ) . '</summary>';
		$html .= '<p>' . aktif_spor_page_esc( $item[1] ) . '</p>';
		$html .= '</details>';
	}

	$html .= '</div></section>';

	return $html;
}

/**
 * Anasayfa galeri bölümü (6 illüstrasyon).
 *
 * @return string HTML.
 */
function aktif_spor_home_gallery() {
	$items = array(
		array( 'hero', __( 'Kompleks genel görünüm', 'aktif-spor-core' ) ),
		array( 'basketball', __( 'Basketbol salonu', 'aktif-spor-core' ) ),
		array( 'volleyball', __( 'Voleybol salonu', 'aktif-spor-core' ) ),
		array( 'fitness', __( 'Bireysel fitness', 'aktif-spor-core' ) ),
		array( 'conditioning', __( 'Grup kondisyon', 'aktif-spor-core' ) ),
		array( 'map', __( 'Konum', 'aktif-spor-core' ) ),
	);

	$html  = '<section class="as-section as-reveal as-gallery-section" aria-labelledby="as-gallery-title">';
	$html .= '<h2 id="as-gallery-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Galeri', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<div class="as-carousel-3d" aria-roledescription="carousel">';
	$html .= '<div class="as-carousel-3d-track">';

	foreach ( $items as $item ) {
		$html .= '<figure class="as-carousel-3d-item">';
		$html .= aktif_spor_home_illus( $item[0], $item[1] );
		$html .= '<figcaption class="as-gallery-caption">' . aktif_spor_page_esc( $item[1] ) . '</figcaption>';
		$html .= '</figure>';
	}

	$html .= '</div>';
	$prev_style = 'position:absolute !important; bottom:22px !important; left:24px !important; right:auto !important; top:auto !important; transform:none !important; z-index:20 !important; overflow:visible !important;';
	$next_style = 'position:absolute !important; bottom:22px !important; right:24px !important; left:auto !important; top:auto !important; transform:none !important; z-index:20 !important; overflow:visible !important;';
	$html .= '<button type="button" class="as-carousel-3d-nav as-carousel-3d-nav--prev as-magnetic as-ripple" style="' . esc_attr( $prev_style ) . '" aria-label="' . esc_attr( __( 'Önceki', 'aktif-spor-core' ) ) . '">‹</button>';
	$html .= '<button type="button" class="as-carousel-3d-nav as-carousel-3d-nav--next as-magnetic as-ripple" style="' . esc_attr( $next_style ) . '" aria-label="' . esc_attr( __( 'Sonraki', 'aktif-spor-core' ) ) . '">›</button>';
	$html .= '</div></section>';

	return $html;
}

/**
 * Anasayfa CTA bandı.
 *
 * @return string HTML.
 */
function aktif_spor_home_cta() {
	$html  = '<section class="as-section as-reveal as-cta" aria-labelledby="as-cta-title">';
	$html .= '<div class="as-cta-inner">';
	$html .= '<h2 id="as-cta-title" class="as-cta-title">' . aktif_spor_page_esc( __( 'Bugün başla, yarın fark et', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<p class="as-cta-text" style="color:#E2E8F0 !important; opacity:1 !important;">' . aktif_spor_page_esc( __( 'Üye ol, paketini seç ve ilk rezervasyonunu dakikalar içinde yap.', 'aktif-spor-core' ) ) . '</p>';
	$html .= '<p class="as-cta-actions"><a class="as-btn as-btn--primary as-magnetic as-ripple" href="' . esc_url( home_url( '/uyelik/' ) ) . '">' . aktif_spor_page_esc( __( 'Üye Ol', 'aktif-spor-core' ) ) . '</a> <a class="as-btn as-btn--ghost as-magnetic as-ripple" href="' . esc_url( home_url( '/rezervasyon/' ) ) . '">' . aktif_spor_page_esc( __( 'Rezervasyon Yap', 'aktif-spor-core' ) ) . '</a></p>';
	$html .= '</div></section>';

	return $html;
}

/**
 * Anasayfa tanıtım videosu bölümü (gerçekçi stok video).
 *
 * @return string HTML.
 */
function aktif_spor_home_video() {
	$src   = esc_url( get_theme_file_uri( 'assets/img/promo-video.mp4' ) );
	$title = aktif_spor_page_esc( __( 'AKTİF SPOR — Sporun kalbi burada atar', 'aktif-spor-core' ) );
	$html  = '<section class="as-section as-reveal as-video-section" aria-labelledby="as-video-title">';
	$html .= '<h2 id="as-video-title" class="as-section-title as-reveal">' . aktif_spor_page_esc( __( 'Tanıtım Videosu', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<div class="as-video as-video--real">';
	// WordPress kses varsayılan izin listesinde <source> etiketi yok; bu yüzden
	// video kaynağı doğrudan <video src="..."> üzerinde verilir.
	$html .= '<video class="as-video-player" controls preload="metadata" playsinline src="' . $src . '" poster="' . esc_url( get_theme_file_uri( 'assets/img/photo-hero.jpg' ) ) . '" width="960" height="540">';
	$html .= aktif_spor_page_esc( __( 'Tarayıcınız video etiketini desteklemiyor.', 'aktif-spor-core' ) );
	$html .= '</video>';
	$html .= '</div>';
	$html .= '<p class="as-video-caption">' . $title . '</p>';
	$html .= '</section>';

	return $html;
}

/**
 * İç sayfaların alt kısmındaki boş görsel/video bandının yerine
 * yönlendirici, dolu bir çağrı şeridi üretir.
 *
 * @param string $slug Sayfa slug'ı.
 * @return string HTML.
 */
function aktif_spor_page_cta( $slug = '' ) {
	$map = array(
		'pt-egitim'          => array(
			'title' => __( 'Sana uygun programı birlikte kuralım', 'aktif-spor-core' ),
			'text'  => __( 'İlk tanışma seansı ücretsiz. Antrenörünle hedefini belirle, paketini seç ve takvimden yerini ayırt.', 'aktif-spor-core' ),
			'cta'   => __( 'PT Paketlerini Gör', 'aktif-spor-core' ),
			'path'  => '/pt-paketleri/',
		),
		'pt-paketleri'       => array(
			'title' => __( 'Kredini yükle, seansını planla', 'aktif-spor-core' ),
			'text'  => __( 'Paket satın alındığında krediler hesabına anında eklenir; rezervasyon sırasında kullanılır.', 'aktif-spor-core' ),
			'cta'   => __( 'Hemen Rezervasyon Yap', 'aktif-spor-core' ),
			'path'  => '/rezervasyon/',
		),
		'antrenor-kadromuz'  => array(
			'title' => __( 'Doğru antrenörle tanış', 'aktif-spor-core' ),
			'text'  => __( 'Uzmanlık alanına göre antrenörünü seç, profilini incele ve online takvimden uygun saati al.', 'aktif-spor-core' ),
			'cta'   => __( 'Rezervasyon Yap', 'aktif-spor-core' ),
			'path'  => '/rezervasyon/',
		),
		'salonlarimiz'       => array(
			'title' => __( 'Salonunu seç, saatini ayırt', 'aktif-spor-core' ),
			'text'  => __( 'Basketbol ve voleybol salonları saatlik kiralanır; hakem hizmeti rezervasyon sırasında eklenebilir.', 'aktif-spor-core' ),
			'cta'   => __( 'Salon Rezervasyonu', 'aktif-spor-core' ),
			'path'  => '/rezervasyon/',
		),
		'rezervasyon'        => array(
			'title' => __( 'İlk rezervasyonun birkaç adım uzağında', 'aktif-spor-core' ),
			'text'  => __( 'Üye değilsen önce üyelik sayfasından kaydını tamamla; kredi yükleyip takvimi kullanmaya başla.', 'aktif-spor-core' ),
			'cta'   => __( 'Üyelik Sayfası', 'aktif-spor-core' ),
			'path'  => '/uyelik/',
		),
		'uyelik'             => array(
			'title' => __( 'Üyeliğini tamamla, ayrıcalıkları aç', 'aktif-spor-core' ),
			'text'  => __( 'Kredi tabanlı üyelik, üye paneli, bildirimler ve %10 paket indirimi seni bekliyor.', 'aktif-spor-core' ),
			'cta'   => __( 'Paketleri İncele', 'aktif-spor-core' ),
			'path'  => '/pt-paketleri/',
		),
		'satin-al'           => array(
			'title' => __( 'Kredi bakiyen her zaman görünür', 'aktif-spor-core' ),
			'text'  => __( 'Satın alma geçmişin ve kalan kredilerin üye panelinde; yeni paket için paketler sayfasına göz at.', 'aktif-spor-core' ),
			'cta'   => __( 'PT Paketleri', 'aktif-spor-core' ),
			'path'  => '/pt-paketleri/',
		),
		'iletisim'           => array(
			'title' => __( 'Sorun mu var? Bize ulaş', 'aktif-spor-core' ),
			'text'  => __( 'Rezervasyon, üyelik veya erişilebilirlikle ilgili her konuda ekibimiz yanında.', 'aktif-spor-core' ),
			'cta'   => __( 'Rezervasyon Yap', 'aktif-spor-core' ),
			'path'  => '/rezervasyon/',
		),
		'tesis-olanaklari'   => array(
			'title' => __( 'Tesisin tamamını keşfet', 'aktif-spor-core' ),
			'text'  => __( 'Soyunma odaları, sıcak duşlar, otopark ve kafe: antrenman öncesi ve sonrası her şey hazır.', 'aktif-spor-core' ),
			'cta'   => __( 'Salonları Gör', 'aktif-spor-core' ),
			'path'  => '/salonlarimiz/',
		),
	);

	$copy = isset( $map[ $slug ] ) ? $map[ $slug ] : array(
		'title' => __( 'Hedefine ulaşmanın en aktif yolu', 'aktif-spor-core' ),
		'text'  => __( 'Uzman antrenörler, standart salonlar ve kredi tabanlı üyelik tek çatı altında.', 'aktif-spor-core' ),
		'cta'   => __( 'Rezervasyon Yap', 'aktif-spor-core' ),
		'path'  => '/rezervasyon/',
	);

	$html  = '<section class="as-page-cta as-reveal" aria-labelledby="as-page-cta-title">';
	$html .= '<div class="as-page-cta-copy">';
	$html .= '<h2 id="as-page-cta-title">' . aktif_spor_page_esc( $copy['title'] ) . '</h2>';
	$html .= '<p>' . aktif_spor_page_esc( $copy['text'] ) . '</p>';
	$html .= '</div>';
	$html .= '<div class="as-page-cta-actions">';
	$html .= '<a class="as-btn as-btn--primary as-magnetic as-ripple" href="' . esc_url( home_url( $copy['path'] ) ) . '">' . aktif_spor_page_esc( $copy['cta'] ) . '</a>';
	$html .= '<a class="as-btn as-btn--ghost as-magnetic as-ripple" href="' . esc_url( home_url( '/iletisim/' ) ) . '">' . aktif_spor_page_esc( __( 'İletişim', 'aktif-spor-core' ) ) . '</a>';
	$html .= '</div>';
	$html .= '</section>';

	return $html;
}
/**
 * Anasayfanın içerik HTML'ini üretir.
 *
 * Bölümler sırayla birleştirilir; her bölüm kendi yardımcı fonksiyonundan gelir.
 *
 * @return string HTML.
 */
function aktif_spor_page_home_content() {
	$html  = aktif_spor_home_hero();
	$html .= aktif_spor_home_strip();
	$html .= aktif_spor_home_stats();
	$html .= aktif_spor_home_video();
	$html .= aktif_spor_home_features();
	$html .= aktif_spor_home_branches();
	$html .= aktif_spor_home_showcase_halls();
	$html .= aktif_spor_home_showcase_trainers();
	$html .= aktif_spor_home_pricing();
	$html .= aktif_spor_home_steps();
	$html .= aktif_spor_home_amenities();
	$html .= aktif_spor_home_info();
	$html .= aktif_spor_home_testimonials();
	$html .= aktif_spor_home_faq();
	$html .= aktif_spor_home_gallery();
	$html .= aktif_spor_home_cta();

	return $html;
}

/**
 * PT Eğitim sayfasının içerik HTML'ini üretir.
 *
 * @return string HTML.
 */
function aktif_spor_page_pt_content() {
	$html  = '<p>AKTİF SPOR PT programları, bilimsel antrenman yöntemleriyle sporcuları hedeflerine ulaştırır. Her program haftada belirli günlerde uygulanır; içerik, ölçü ve ilerleme düzenli takip edilir.</p>';
	$html .= '<figure class="as-pt-illus">' . aktif_spor_home_illus( 'fitness', __( 'Bireysel fitness illüstrasyonu', 'aktif-spor-core' ) ) . '</figure>';

	$html .= '<h2>' . aktif_spor_page_esc( __( 'Bireysel Antrenman', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<p>Bireysel antrenman, antrenörünüzle bire bir çalıştığınız, hedefe göre programlanan özel seanslardır. Hedef (kilo verme, performans, rehabilitasyon), antrenman seviyesi ve sakatlık geçmişi ilk görüşmede değerlendirilir; programınız 4 haftada bir güncellenir.</p>';
	$html .= '<ul>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Günler: Pazartesi–Cumartesi, 07:00 – 22:00 (saat 45 dakika)', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'İçerik: vücut analizi, kuvvet/hipertrofi/dayanıklılık blokları, teknik analiz, beslenme notları', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'İlk seans: ücretsiz tanışma ve hedef belirleme görüşmesi', 'aktif-spor-core' ) ) . '</li>';
	$html .= '</ul>';

	$html .= '<figure class="as-pt-illus">' . aktif_spor_home_illus( 'conditioning', __( 'Grup kondisyon illüstrasyonu', 'aktif-spor-core' ) ) . '</figure>';
	$html .= '<h2>' . aktif_spor_page_esc( __( 'Grupsal Antrenman', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<p>Grupsal antrenmanlar, en fazla 4 kişilik kontenjanlarla aynı hedefe çalışan sporculardan oluşur. Küçük grup avantajıyla motivasyon yüksek, ücret avantajlıdır; her katılımcının programı ayrı tutulur.</p>';
	$html .= '<ul>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Günler: Salı ve Perşembe 19:00 – 20:30 (grup PT), Cumartesi 10:00 – 11:30 (kondisyon)', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'İçerik: devre antrenmanı, fonksiyonel çalışma, interval, mobilite ve core bloğu', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Kontenjan: grup başına en fazla 4 sporcu', 'aktif-spor-core' ) ) . '</li>';
	$html .= '</ul>';

	$html .= '<h2>' . aktif_spor_page_esc( __( 'Eğitim Detayları ve Kapsamı', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<p>Her PT paketi şu kapsamı içerir: hedef belirleme, vücut analizi, haftalık program, teknik düzeltme, ilerleme takibi ve beslenme yönlendirmesi. Grup antrenmanlarında ayrıca devre planları ve eşleştirilmiş seviye grupları uygulanır; tüm seanslar kamera destekli teknik kayıtla değerlendirilir.</p>';
	$html .= '<h2>' . aktif_spor_page_esc( __( 'Seans İptali ve Kredi İadesi', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<p>Tek seans satın alındığı tarihten itibaren 30 gün içinde kullanılabilir. Seans en az 24 saat önceden iptal edilirse ödeme kredi üzerine geri yüklenir. Paketler, satın alındıkları tarihten itibaren belirtilen süre içinde kullanılmalıdır.</p>';
	$html .= '<p><a class="as-page-link" href="' . esc_url( home_url( '/pt-paketleri/' ) ) . '">' . aktif_spor_page_esc( __( 'PT paketlerini ve seans ücretlerini inceleyin', 'aktif-spor-core' ) ) . '</a></p>';

	return $html;
}

/**
 * İletişim ve Erişilebilirlik sayfasının içerik HTML'ini üretir.
 *
 * @return string HTML.
 */
function aktif_spor_page_contact_content() {
	$html  = '<h2>' . aktif_spor_page_esc( __( 'İletişim', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<ul>';
	$html .= '<li><strong>' . aktif_spor_page_esc( __( 'Adres:', 'aktif-spor-core' ) ) . '</strong> Atatürk Mahallesi, Spor Sk. No: 7, 16940 Mudanya / Bursa</li>';
	$html .= '<li><strong>' . aktif_spor_page_esc( __( 'Telefon:', 'aktif-spor-core' ) ) . '</strong> 0224 544 07 07</li>';
	$html .= '<li><strong>' . aktif_spor_page_esc( __( 'E-posta:', 'aktif-spor-core' ) ) . '</strong> info@aktifspor.example.com.tr</li>';
	$html .= '<li><strong>' . aktif_spor_page_esc( __( 'Çalışma Saatleri:', 'aktif-spor-core' ) ) . '</strong> Her gün 07:00 – 23:00</li>';
	$html .= '</ul>';

	$html .= '<h2>' . aktif_spor_page_esc( __( 'Erişilebilirlik Beyanı', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<p>AKTİF SPOR web sitesi, WCAG 2.1 AA ilkeleri doğrultusunda tasarlanmıştır. Siteyi aşağıdaki erişilebilirlik özellikleriyle kullanabilirsiniz:</p>';
	$html .= '<ul>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Klavye ile tam gezinme: tüm formlar, menüler ve rezervasyon takvimi yalnız klavye ile kullanılabilir.', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( '"İçeriğe atla" bağlantısı: Tab tuşuna ilk basışta içeriğe atlamanızı sağlar.', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Yüksek renk kontrastı: metin ve düğmeler WCAG AA minimum 4.5:1 kontrast oranını sağlar.', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Metin boyutlandırma: tüm metin %200\'e kadar büyütülebilir; düzen bozulmaz.', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Görsellerin alternatif metinleri: antrenör ve salon görsellerinde açıklayıcı alt metin bulunur.', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Form etiketleri ve hata mesajları: tüm form alanlarının etiketi vardır; hatalar ekran okuyucuya iletilir.', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Tesis erişimi: zemin kat resepsiyon, tekerlekli sandalye park alanı, sesli yönlendirme ve engelsiz tuvaletler mevcuttur.', 'aktif-spor-core' ) ) . '</li>';
	$html .= '</ul>';
	$html .= '<p>' . aktif_spor_page_esc( __( 'Erişilebilirlik ile ilgili bir sorun fark ederseniz lütfen bizimle iletişime geçin; geri bildiriminiz 2 iş günü içinde yanıtlanır.', 'aktif-spor-core' ) ) . '</p>';

	return $html;
}

/**
 * Üyelik sayfasının içerik HTML'ini üretir (sabit metin + kısa kod).
 *
 * @return string HTML.
 */
function aktif_spor_page_membership_content() {
	$html  = '<p>AKTİF SPOR üyeliği ile bireysel ve grup antrenmanlarına, online rezervasyon takvimine, kredi (kredi) sistemine ve üye indirimlerine erişin. Üyelik işlemleri tamamen çevrim içidir; üyelik cüzdanınızla seans ve salon kullanımınızı tek panelden yönetirsiniz.</p>';
	$html .= '<h2>' . aktif_spor_page_esc( __( 'Üyelik Avantajları', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '<ul>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Kredi sistemi: seans kredisi satın alın, rezervasyonlarda kullanın; kullanılmayan krediler iade edilmez.', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Online rezervasyon: PT antrenörü veya salon seçin, takvimden uygun saati işaretleyin; anında onay.', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Üye panelinde: kredi bakiyeniz, rezervasyonlarınız, satın alımlarınız ve tesis bildirimleriniz.', 'aktif-spor-core' ) ) . '</li>';
	$html .= '<li>' . aktif_spor_page_esc( __( 'Üye indirimi: kafede ve PT paketlerinde %10 avantaj.', 'aktif-spor-core' ) ) . '</li>';
	$html .= '</ul>';
	$html .= '<h2>' . aktif_spor_page_esc( __( 'Üye Girişi ve Kayıt', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '[aktif_spor_membership_area]';
	$html .= '<h2 id="bildirimler">' . aktif_spor_page_esc( __( 'Bildirimler', 'aktif-spor-core' ) ) . '</h2>';
	$html .= '[aktif_spor_member_notifications]';

	return $html;
}

/**
 * Sayfaları oluşturur veya günceller.
 *
 * @return array<string,int> Sayfa slug => ID listesi.
 */
function aktif_spor_create_pages() {
	$pages = array(
		'ana-sayfa'      => array(
			'title'   => 'Ana Sayfa',
			'content' => aktif_spor_page_home_content(),
		),
		'pt-egitim'      => array(
			'title'   => 'PT Eğitim',
			'content' => aktif_spor_page_pt_content(),
		),
		'pt-paketleri'   => array(
			'title'   => 'PT Paketleri',
			'content' => aktif_spor_page_packages_content(),
		),
		'antrenor-kadromuz' => array(
			'title'   => 'Antrenörlerimiz',
			'content' => aktif_spor_page_trainers_content(),
		),
		'salonlarimiz'   => array(
			'title'   => 'Salonlar',
			'content' => aktif_spor_page_halls_content(),
		),
		'rezervasyon'    => array(
			'title'   => 'Rezervasyon',
			'content' => '<p>AKTİF SPOR\'ta aşağıdan PT antrenörünüzü ya da salonunuzu seçip uygun saati takvimden işaretleyerek online rezervasyon yapabilirsiniz. Çakışan saatler otomatik engellenir; rezervasyonunuz anında onaylanır ve üye panelinizde listelenir.</p>' . "\n\n" . '[aktif_spor_booking_area]',
		),
		'uyelik'         => array(
			'title'   => 'Üyelik',
			'content' => aktif_spor_page_membership_content(),
		),
		'satin-al'       => array(
			'title'   => 'Satın Alımlarım',
			'content' => '<p>Satın aldığınız PT paketlerini ve eklenen kredilerin geçmişini aşağıda görüntüleyebilirsiniz. Yeni paket almak için PT Paketleri sayfasını ziyaret edin.</p>' . "\n\n" . '[aktif_spor_purchases]',
		),
		'iletisim'       => array(
			'title'   => 'İletişim',
			'content' => aktif_spor_page_contact_content(),
		),
	);

	$result = array();

	foreach ( $pages as $slug => $page ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );

		// İç sayfalara üst görsel/video yerine yalnızca dolu bir alt CTA ekle.
		$content = $page['content'];
		if ( 'ana-sayfa' !== $slug ) {
			$content .= "\n\n" . aktif_spor_page_cta( $slug );
		}

		$postarr = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $page['title'],
			'post_name'    => $slug,
			'post_content' => $content,
			'post_author'  => get_current_user_id() ? get_current_user_id() : 1,
		);

		if ( $existing ) {
			$postarr['ID'] = $existing->ID;
			$result_id     = wp_update_post( $postarr, true );
			$id            = $existing->ID;
			echo "updated: $slug (#$id)\n";
		} else {
			$result_id = wp_insert_post( $postarr, true );
			$id        = is_wp_error( $result_id ) ? 0 : (int) $result_id;
			echo ( $id ? "created: $slug (#$id)\n" : "FAILED: $slug\n" );
		}

		$result[ $slug ] = (int) $id;
	}

	return $result;
}

// Ön uç çalıştırma (araç olarak çağrıldığında).
if ( 'cli' === PHP_SAPI ) {
	$created = aktif_spor_create_pages();

	// Anasayfayı ön sayfa yap.
	if ( ! empty( $created['ana-sayfa'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $created['ana-sayfa'] );
		echo "show_on_front=page, page_on_front={$created['ana-sayfa']}\n";
	}

	flush_rewrite_rules();
	echo "Done.\n";
}

<?php
/**
 * AKTİF SPOR alt teması işlevleri ve tanımlamaları.
 *
 * @package Aktif_Spor
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Tema desteği ve menü konumları.
 */
function aktif_spor_setup() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );

	register_nav_menus(
		array(
			'primary' => __( 'Ana Menü', 'aktif-spor' ),
			'footer'  => __( 'Alt Menü', 'aktif-spor' ),
		)
	);
}
add_action( 'after_setup_theme', 'aktif_spor_setup' );

/**
 * Cache-busting version for theme assets.
 *
 * Uses the file modification time so every CSS/JS edit is picked up
 * immediately by browsers without relying on a manual theme version bump.
 */
function aktif_spor_asset_version( $file ) {
	$path = get_stylesheet_directory() . '/' . ltrim( $file, '/' );
	return file_exists( $path ) ? (string) filemtime( $path ) : wp_get_theme()->get( 'Version' );
}

/**
 * Ana tema ve alt tema stil dosyalarını yükle.
 */
function aktif_spor_enqueue_styles() {
	$parent_handle = 'aktif-spor-parent-style';

	wp_enqueue_style(
		$parent_handle,
		get_template_directory_uri() . '/style.css',
		array(),
		wp_get_theme( get_template() )->get( 'Version' )
	);

	wp_enqueue_style(
		'aktif-spor-style',
		get_stylesheet_uri(),
		array( $parent_handle ),
		aktif_spor_asset_version( 'style.css' )
	);

	wp_enqueue_style(
		'aktif-spor-theme',
		get_stylesheet_directory_uri() . '/assets/css/theme.css',
		array( 'aktif-spor-style' ),
		aktif_spor_asset_version( 'assets/css/theme.css' )
	);

	wp_enqueue_style(
		'aktif-spor-sections',
		get_stylesheet_directory_uri() . '/assets/css/sections.css',
		array( 'aktif-spor-theme' ),
		aktif_spor_asset_version( 'assets/css/sections.css' )
	);

	wp_enqueue_style(
		'aktif-spor-premium',
		get_stylesheet_directory_uri() . '/assets/css/premium.css',
		array( 'aktif-spor-sections' ),
		aktif_spor_asset_version( 'assets/css/premium.css' )
	);

	wp_enqueue_script(
		'aktif-spor-premium',
		get_stylesheet_directory_uri() . '/assets/js/premium.js',
		array(),
		aktif_spor_asset_version( 'assets/js/premium.js' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'aktif_spor_enqueue_styles' );

/**
 * kses varsayılan izin listesinde olmayan <canvas> etiketini anasayfa
 * "video" bölümünde kullanabilmek için izin ver.
 *
 * @param array  $tags    İzinli etiketler.
 * @param string $context Bağlam.
 * @return array
 */
function aktif_spor_kses_allow_canvas( $tags, $context ) {
	if ( in_array( $context, array( 'post', 'page' ), true ) ) {
		$tags['canvas'] = array(
			'width'  => true,
			'height' => true,
			'class'  => true,
			'id'     => true,
		);
	}

	return $tags;
}
add_filter( 'wp_kses_allowed_html', 'aktif_spor_kses_allow_canvas', 10, 2 );

/**
 * Ana içerik <main> öğesine "icerik" kimliğini ekler.
 *
 * Twenty Twenty-Five blok şablonları <main> öğesini kimliksiz üretir; "İçeriğe
 * atla" bağlantısının (skip link) çalışması için hedefin #icerik kimliğine
 * ihtiyacı vardır. Yalnızca opening tag'de id yoksa enjekte eder; mevcut
 * bir id'ye ya da geç bir marka çakışmasına dokunmaz.
 *
 * @param string $block_content Bloğun HTML çıktısı.
 * @param array  $block         Blok ayarları.
 * @return string HTML.
 */
function aktif_spor_add_main_content_id( $block_content, $block ) {
	if ( isset( $block['attrs']['tagName'] ) && 'main' === $block['attrs']['tagName'] ) {
		if ( preg_match( '/<main\b[^>]*>/', $block_content, $tag_match ) ) {
			$main_tag = $tag_match[0];

			if ( ! preg_match( '/\sid\s*=/i', $main_tag ) ) {
				$block_content = preg_replace( '/<main\b/', '<main id="icerik"', $block_content, 1 );
			}
		}
	}

	return $block_content;
}
add_filter( 'render_block_core/group', 'aktif_spor_add_main_content_id', 10, 2 );

/**
 * Erişilebilirlik araç çubuğu varlıklarını yükler.
 */
function aktif_spor_enqueue_accessibility() {
	$assets = get_stylesheet_directory_uri() . '/assets/';

	wp_enqueue_style(
		'aktif-spor-accessibility',
		$assets . 'css/accessibility.css',
		array( 'aktif-spor-style' ),
		aktif_spor_asset_version( 'assets/css/accessibility.css' )
	);

	wp_enqueue_script(
		'aktif-spor-accessibility',
		$assets . 'js/accessibility.js',
		array(),
		aktif_spor_asset_version( 'assets/js/accessibility.js' ),
		true
	);

	$lang = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'tr';
	wp_localize_script(
		'aktif-spor-accessibility',
		'AS_TTS',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'aktif_spor_tts' ),
			'lang'    => $lang,
			'labels'  => array(
				'done'        => aktif_spor_a11y_label( 'tts_done' ),
				'error'       => aktif_spor_a11y_label( 'tts_error' ),
				'selectFirst' => aktif_spor_a11y_label( 'tts_select_first' ),
				'reading'     => aktif_spor_a11y_label( 'tts_reading' ),
				'unsupported' => aktif_spor_a11y_label( 'tts_unsupported' ),
			),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'aktif_spor_enqueue_accessibility', 20 );

/**
 * Lightweight proxy for Google TTS (Arabic fallback when no local voice).
 * Returns a base64 data URI so the browser can play it via HTML5 Audio.
 */
function aktif_spor_tts_proxy() {
	if ( ! check_ajax_referer( 'aktif_spor_tts', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'invalid nonce' ) );
	}

	$text = isset( $_POST['text'] ) ? sanitize_text_field( wp_unslash( $_POST['text'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 200 ) : substr( $text, 0, 200 );
	if ( '' === trim( $text ) ) {
		wp_send_json_error( array( 'message' => 'empty text' ) );
	}

	$url = 'https://translate.google.com/translate_tts?ie=UTF-8&client=tw-ob&tl=ar&q=' . rawurlencode( $text );
	$res = wp_remote_get(
		$url,
		array(
			'timeout' => 15,
			'headers' => array( 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)' ),
		)
	);

	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		wp_send_json_error( array( 'message' => 'tts upstream failed' ) );
	}

	$body = wp_remote_retrieve_body( $res );
	if ( empty( $body ) || strlen( $body ) < 100 ) {
		wp_send_json_error( array( 'message' => 'empty audio' ) );
	}

	wp_send_json_success( array( 'audio' => 'data:audio/mpeg;base64,' . base64_encode( $body ) ) );
}
add_action( 'wp_ajax_aktif_spor_tts', 'aktif_spor_tts_proxy' );
add_action( 'wp_ajax_nopriv_aktif_spor_tts', 'aktif_spor_tts_proxy' );

/**
 * 3D salon turu betigini yalnizca salonlar sayfasinda yukler.
 */
function aktif_spor_enqueue_hall_viewer() {
	if ( ! is_page( array( 828, 907, 908 ) ) ) {
		return;
	}

	$assets = get_stylesheet_directory_uri() . '/assets/';

	wp_enqueue_style(
		'aktif-spor-hall-viewer',
		$assets . 'css/hall-viewer.css',
		array( 'aktif-spor-sections' ),
		aktif_spor_asset_version( 'assets/css/hall-viewer.css' )
	);

	wp_enqueue_script(
		'three',
		$assets . 'js/three.min.js',
		array(),
		aktif_spor_asset_version( 'assets/js/three.min.js' ),
		true
	);

	wp_enqueue_script(
		'aktif-spor-hall-viewer',
		$assets . 'js/hall-viewer.js',
		array( 'three' ),
		aktif_spor_asset_version( 'assets/js/hall-viewer.js' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'aktif_spor_enqueue_hall_viewer', 25 );

/**
 * localStorage'daki tercihleri ilk boyamadan ÖNCE uygular.
 * Böylece gece modu ve yazı boyutu "flash" olmadan anında görünür.
 */
function aktif_spor_a11y_early_prefs() {
	?>
<script id="aktif-spor-a11y-prefs">
(function(){try{var m=localStorage.getItem('aktifspor_a11y_mode')||'light';var f=parseFloat(localStorage.getItem('aktifspor_a11y_font'));if(m==='dark'){document.documentElement.classList.add('a11y-dark');}if(isFinite(f)&&f>=80&&f<=150){document.documentElement.style.fontSize=f+'%';}}catch(e){}})();
</script>
	<?php
}
add_action( 'wp_head', 'aktif_spor_a11y_early_prefs', 1 );

/**
 * Erişilebilirlik çekmecesi etiketleri — TR / EN / AR.
 *
 * @param string $key Label key.
 * @return string
 */
function aktif_spor_a11y_label( $key ) {
	$lang = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'tr';
	$all  = array(
		'tr' => array(
			'region_label' => 'Erişilebilirlik menüsü', 'toggle_label' => 'Erişilebilirlik menüsünü aç veya kapat',
			'title' => 'Erişilebilirlik', 'close' => 'Menüyü kapat', 'on' => 'Aç', 'off' => 'Kapat',
			'night' => 'Gece Modu', 'night_switch' => 'Gece Moduna Geç',
			'font' => 'Yazı Boyutu', 'font_group' => 'Yazı boyutu', 'font_dec' => 'Yazıyı küçült', 'font_inc' => 'Yazıyı büyült',
			'tts' => 'Metni Sesli Oku', 'tts_read' => 'Seçili Metni Oku', 'tts_stop' => 'Durdur',
			'tts_hint' => 'Önce metni işaretleyin, ardından "Seçili Metni Oku" düğmesine basın.',
			'hc' => 'Yüksek Kontrast', 'hover' => 'Üzerine Gelince Oku', 'mono' => 'Monokrom',
			'cursor' => 'Büyük İmleç', 'mag' => 'Büyüteç', 'settings' => 'Ayarlar', 'reset' => 'Sıfırla',
			'minimize' => 'Paneli küçült', 'expand' => 'Paneli genişlet', 'active_features' => 'etkin özellik',
			'tts_done' => 'Okuma sona ulaştı.', 'tts_error' => 'Sesli okuma sırasında bir sorun oluştu.',
			'tts_select_first' => 'Lütfen önce okunacak metni işaretleyin.', 'tts_reading' => 'Seçili metin okunuyor…',
			'tts_unsupported' => 'Tarayıcınız sesli okumayı desteklemiyor.',
		),
		'en' => array(
			'region_label' => 'Accessibility menu', 'toggle_label' => 'Open or close accessibility menu',
			'title' => 'Accessibility', 'close' => 'Close menu', 'on' => 'On', 'off' => 'Off',
			'night' => 'Night Mode', 'night_switch' => 'Switch to night mode',
			'font' => 'Font Size', 'font_group' => 'Font size', 'font_dec' => 'Decrease font', 'font_inc' => 'Increase font',
			'tts' => 'Read Text Aloud', 'tts_read' => 'Read Selected Text', 'tts_stop' => 'Stop',
			'tts_hint' => 'First select the text, then click "Read Selected Text".',
			'hc' => 'High Contrast', 'hover' => 'Read on Hover', 'mono' => 'Monochrome',
			'cursor' => 'Large Cursor', 'mag' => 'Magnifier', 'settings' => 'Settings', 'reset' => 'Reset',
			'minimize' => 'Minimize panel', 'expand' => 'Expand panel', 'active_features' => 'active features',
			'tts_done' => 'Reading finished.', 'tts_error' => 'There was a problem with speech playback.',
			'tts_select_first' => 'Please select the text to read first.', 'tts_reading' => 'Reading selected text…',
			'tts_unsupported' => 'Your browser does not support speech synthesis.',
		),
		'ar' => array(
			'region_label' => 'قائمة إمكانية الوصول', 'toggle_label' => 'فتح أو إغلاق قائمة إمكانية الوصول',
			'title' => 'إمكانية الوصول', 'close' => 'إغلاق القائمة', 'on' => 'تشغيل', 'off' => 'إيقاف',
			'night' => 'الوضع الليلي', 'night_switch' => 'التبديل إلى الوضع الليلي',
			'font' => 'حجم الخط', 'font_group' => 'حجم الخط', 'font_dec' => 'تصغير الخط', 'font_inc' => 'تكبير الخط',
			'tts' => 'قراءة النص بصوت عالٍ', 'tts_read' => 'قراءة النص المحدد', 'tts_stop' => 'إيقاف',
			'tts_hint' => 'حدد النص أولاً، ثم اضغط زر "قراءة النص المحدد".',
			'hc' => 'تباين عالٍ', 'hover' => 'القراءة عند التحويم', 'mono' => 'أبيض وأسود',
			'cursor' => 'مؤشر كبير', 'mag' => 'عدسة مكبّرة', 'settings' => 'الإعدادات', 'reset' => 'إعادة تعيين',
			'minimize' => 'تصغير اللوحة', 'expand' => 'توسيع اللوحة', 'active_features' => 'ميزات نشطة',
			'tts_done' => 'انتهت القراءة.', 'tts_error' => 'حدثت مشكلة أثناء تشغيل الصوت.',
			'tts_select_first' => 'يرجى تحديد النص المراد قراءته أولاً.', 'tts_reading' => 'جارٍ قراءة النص المحدد…',
			'tts_unsupported' => 'متصفحك لا يدعم تحويل النص إلى كلام.',
		),
	);

	$dict = isset( $all[ $lang ] ) ? $all[ $lang ] : $all['tr'];
	return isset( $dict[ $key ] ) ? $dict[ $key ] : $key;
}

/**
 * Small inline SVG icon for an accessibility row (no extra asset requests).
 *
 * @param string $name Icon key.
 * @return string SVG markup.
 */
function aktif_spor_a11y_icon( $name ) {
	$paths = array(
		'night'    => '<path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z"/>',
		'font'     => '<path d="M3 18h8M7 18V6h2M14 18l4-12h2l4 12M15.5 14h5"/>',
		'tts'      => '<path d="M4 9v6h4l5 4V5L8 9H4Z"/><path d="M17 9a4 4 0 0 1 0 6"/>',
		'contrast' => '<circle cx="12" cy="12" r="8"/><path d="M12 4v16a8 8 0 0 0 0-16Z" fill="currentColor" stroke="none"/>',
		'mono'     => '<circle cx="12" cy="12" r="8"/><path d="M12 4v16a8 8 0 0 0 0-16Z" fill="currentColor" stroke="none"/>',
		'cursor'   => '<path d="M5 3l14 8-6 2-2 6-6-16Z"/>',
		'hover'    => '<path d="M9 11V5a1.5 1.5 0 0 1 3 0v5M12 10V4a1.5 1.5 0 0 1 3 0v6M15 10V6a1.5 1.5 0 0 1 3 0v8c0 4-3 6-6 6H9c-2 0-3-1-4-3l-2-4a1.6 1.6 0 0 1 2.6-1.8L9 14"/>',
		'mag'      => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/>',
		'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M4.2 4.2l2.1 2.1m11.4 11.4 2.1 2.1M2 12h3m14 0h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
	);

	if ( ! isset( $paths[ $name ] ) ) { return ''; }

	return '<svg class="a11y-row-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>';
}

/**
 * Erişilebilirlik araç çubuğunu sayfanın altına ekler.
 *
 * Tüm kontroller klavye ile erişilebilir; Escape paneli kapatır/okumayı
 * durdurur. Tüm metinler Türkçedir.
 */
function aktif_spor_a11y_toolbar() {
	?>
<div class="a11y-monochrome-overlay" aria-hidden="true"></div>
<div class="a11y-toolbar" role="region" aria-label="<?php echo esc_attr( aktif_spor_a11y_label( 'region_label' ) ); ?>">
	<button id="a11y-toggle" class="a11y-toolbar-toggle" type="button" aria-expanded="false" aria-controls="a11y-panel" aria-label="<?php echo esc_attr( aktif_spor_a11y_label( 'toggle_label' ) ); ?>" title="<?php echo esc_attr( aktif_spor_a11y_label( 'region_label' ) ); ?>">
		<span aria-hidden="true">&#9855;</span>
	</button>

	<div id="a11y-panel" class="a11y-toolbar-panel" role="dialog" aria-modal="false" aria-labelledby="a11y-panel-title" hidden>
		<div class="a11y-toolbar-header">
			<span class="a11y-header-brand">
				<span class="a11y-header-icon" aria-hidden="true">&#9855;</span>
				<h2 id="a11y-panel-title"><?php echo esc_html( aktif_spor_a11y_label( 'title' ) ); ?></h2>
				<span id="a11y-active-badge" class="a11y-active-badge" title="<?php echo esc_attr( aktif_spor_a11y_label( 'active_features' ) ); ?>">0</span>
			</span>
			<span class="a11y-header-actions">
				<button id="a11y-minimize" class="a11y-minimize" type="button" aria-expanded="true" aria-controls="a11y-panel-body" aria-label="<?php echo esc_attr( aktif_spor_a11y_label( 'minimize' ) ); ?>" data-label-minimize="<?php echo esc_attr( aktif_spor_a11y_label( 'minimize' ) ); ?>" data-label-expand="<?php echo esc_attr( aktif_spor_a11y_label( 'expand' ) ); ?>"><span class="a11y-minimize-glyph" aria-hidden="true">&#9662;</span></button>
				<button id="a11y-close" class="a11y-close" type="button" aria-label="<?php echo esc_attr( aktif_spor_a11y_label( 'close' ) ); ?>">&times;</button>
			</span>
		</div>

		<div id="a11y-panel-body" class="a11y-panel-body">
			<div class="a11y-row">
				<span class="a11y-row-label"><?php echo aktif_spor_a11y_icon( 'night' ); ?><?php echo esc_html( aktif_spor_a11y_label( 'night' ) ); ?></span>
				<button id="a11y-night-toggle" class="a11y-switch" type="button" role="switch" aria-checked="false"><?php echo esc_html( aktif_spor_a11y_label( 'on' ) ); ?></button>
			</div>

			<div class="a11y-row">
				<span class="a11y-row-label"><?php echo aktif_spor_a11y_icon( 'font' ); ?><?php echo esc_html( aktif_spor_a11y_label( 'font' ) ); ?></span>
				<span class="a11y-font-group" role="group" aria-label="<?php echo esc_attr( aktif_spor_a11y_label( 'font_group' ) ); ?>">
					<button id="a11y-font-dec" class="a11y-btn" type="button" aria-label="<?php echo esc_attr( aktif_spor_a11y_label( 'font_dec' ) ); ?>">A&minus;</button>
					<span id="a11y-font-value" class="a11y-font-value">100%</span>
					<button id="a11y-font-inc" class="a11y-btn" type="button" aria-label="<?php echo esc_attr( aktif_spor_a11y_label( 'font_inc' ) ); ?>">A+</button>
				</span>
			</div>

			<div class="a11y-row a11y-row-col">
				<span class="a11y-row-label"><?php echo aktif_spor_a11y_icon( 'tts' ); ?><?php echo esc_html( aktif_spor_a11y_label( 'tts' ) ); ?></span>
				<span class="a11y-tts-group">
					<button id="a11y-tts-read" class="a11y-btn" type="button" aria-pressed="false"><?php echo esc_html( aktif_spor_a11y_label( 'tts_read' ) ); ?></button>
					<button id="a11y-tts-stop" class="a11y-btn a11y-btn-secondary" type="button" disabled><?php echo esc_html( aktif_spor_a11y_label( 'tts_stop' ) ); ?></button>
				</span>
				<p class="a11y-tts-hint"><?php echo esc_html( aktif_spor_a11y_label( 'tts_hint' ) ); ?></p>
			</div>

			<div class="a11y-row">
				<span class="a11y-row-label"><?php echo aktif_spor_a11y_icon( 'contrast' ); ?><?php echo esc_html( aktif_spor_a11y_label( 'hc' ) ); ?></span>
				<button id="a11y-hc-toggle" class="a11y-switch" type="button" role="switch" aria-checked="false"><?php echo esc_html( aktif_spor_a11y_label( 'on' ) ); ?></button>
			</div>

			<div class="a11y-row">
				<span class="a11y-row-label"><?php echo aktif_spor_a11y_icon( 'mono' ); ?><?php echo esc_html( aktif_spor_a11y_label( 'mono' ) ); ?></span>
				<button id="a11y-mono-toggle" class="a11y-switch" type="button" role="switch" aria-checked="false"><?php echo esc_html( aktif_spor_a11y_label( 'on' ) ); ?></button>
			</div>

			<div class="a11y-row">
				<span class="a11y-row-label"><?php echo aktif_spor_a11y_icon( 'cursor' ); ?><?php echo esc_html( aktif_spor_a11y_label( 'cursor' ) ); ?></span>
				<button id="a11y-cursor-toggle" class="a11y-switch" type="button" role="switch" aria-checked="false"><?php echo esc_html( aktif_spor_a11y_label( 'on' ) ); ?></button>
			</div>

			<div class="a11y-row">
				<span class="a11y-row-label"><?php echo aktif_spor_a11y_icon( 'hover' ); ?><?php echo esc_html( aktif_spor_a11y_label( 'hover' ) ); ?></span>
				<button id="a11y-hover-toggle" class="a11y-switch" type="button" role="switch" aria-checked="false"><?php echo esc_html( aktif_spor_a11y_label( 'on' ) ); ?></button>
			</div>

			<div class="a11y-row">
				<span class="a11y-row-label"><?php echo aktif_spor_a11y_icon( 'mag' ); ?><?php echo esc_html( aktif_spor_a11y_label( 'mag' ) ); ?></span>
				<button id="a11y-mag-toggle" class="a11y-switch" type="button" role="switch" aria-checked="false"><?php echo esc_html( aktif_spor_a11y_label( 'on' ) ); ?></button>
			</div>

			<div class="a11y-row">
				<span class="a11y-row-label"><?php echo aktif_spor_a11y_icon( 'settings' ); ?><?php echo esc_html( aktif_spor_a11y_label( 'settings' ) ); ?></span>
				<button id="a11y-reset" class="a11y-btn a11y-btn-secondary" type="button"><?php echo esc_html( aktif_spor_a11y_label( 'reset' ) ); ?></button>
			</div>

			<p id="a11y-status" class="a11y-status" role="status" aria-live="polite"></p>
		</div>
	</div>
	<div id="a11y-magnifier-lens" class="a11y-magnifier-lens" aria-hidden="true"></div>
</div>
	<?php
}
add_action( 'wp_footer', 'aktif_spor_a11y_toolbar', 30 );

/**
 * Dil seçici kısa kodu — header'da TR / EN / العربية seçimi.
 *
 * Polylang etkin değilse boş çıktı döner. Pollang 3.9 API'sine göre
 * raw=true ile dil elemanlarını alıp kendi <ul>'umuzu kuruluyor.
 */
function aktif_spor_lang_switcher_shortcode() {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return '';
	}

	$languages = pll_the_languages(
		array(
			'raw'          => true,
			'hide_current' => 0,
			'force_home'   => 0,
		)
	);

	if ( ! is_array( $languages ) || empty( $languages ) ) {
		return '';
	}

	$current_slug = 'tr';
	foreach ( $languages as $slug => $lang ) {
		if ( ! empty( $lang['current_lang'] ) ) { $current_slug = (string) $slug; }
	}

	$items = array();
	foreach ( $languages as $slug => $lang ) {
		if ( empty( $lang['url'] ) || empty( $lang['name'] ) ) {
			continue;
		}
		$current = ! empty( $lang['current_lang'] );
		$attrs   = $current ? ' aria-current="true"' : '';

		// Short, editable labels keep the pills compact (no overlap in header).
		$label = $lang['name'];
		if ( function_exists( 'aktif_spor_site_setting' ) ) {
			if ( 'tr' === $slug ) {
				$label = aktif_spor_site_setting( 'lang_tr', "T\xC3\xBCrk\xC3\xA7e" );
			} elseif ( 'en' === $slug ) {
				$label = aktif_spor_site_setting( 'lang_en', 'English' );
			} elseif ( 'ar' === $slug ) {
				$label = aktif_spor_site_setting( 'lang_ar', "\xD8\xA7\xD9\x84\xD8\xB9\xD8\xB1\xD8\xA8\xD9\x8A\xD8\xA9" );
			}
		}

		$code   = strtoupper( substr( (string) $slug, 0, 2 ) );
		$items[] = '<li><a href="' . esc_url( $lang['url'] ) . '"' . $attrs . '>'
			. '<span class="as-lang-item-name">' . esc_html( $label ) . '</span>'
			. '<span class="as-lang-item-code">' . esc_html( $code ) . '</span>'
			. '<span class="as-lang-check" aria-hidden="true">' . ( $current ? '&#10003;' : '' ) . '</span>'
			. '</a></li>';
	}

	$aria = esc_attr( __( 'Dil secimi', 'aktif-spor' ) );
	$html  = '<nav class="as-lang-switcher as-lang-dropdown" aria-label="' . $aria . '">';
	$html .= '<button class="as-lang-trigger" type="button" aria-expanded="false" aria-haspopup="true" aria-controls="as-lang-menu" aria-label="' . $aria . '">';
	$html .= '<span class="as-lang-globe" aria-hidden="true">&#127760;</span>';
	$html .= '<span class="as-lang-code">' . esc_html( strtoupper( substr( $current_slug, 0, 2 ) ) ) . '</span>';
	$html .= '<span class="as-lang-chevron" aria-hidden="true">&#9662;</span>';
	$html .= '</button>';
	$html .= '<ul id="as-lang-menu" class="as-lang-menu" role="menu">' . implode( '', $items ) . '</ul>';
	$html .= '</nav>';

	return $html;
}
add_shortcode( 'aktif_spor_lang_switcher', 'aktif_spor_lang_switcher_shortcode' );

/**
 * Editable promo video. URL/poster come from Appearance -> Customize.
 */
function aktif_spor_promo_video_shortcode() {
	$uploads = wp_upload_dir();
	$base    = trailingslashit( $uploads['baseurl'] );

	$src    = get_theme_mod( 'as_video_url', '' );
	$poster = get_theme_mod( 'as_video_poster', '' );

	if ( '' === $src ) {
		$src = $base . 'aktif-spor-promo.mp4';
	}
	if ( '' === $poster ) {
		$poster = $base . 'aktif-spor-promo-poster.jpg';
	}

	$lang = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'tr';
	$dict = array(
		'tr' => array(
			'badge' => 'TANITIM VİDEOSU',
			'title' => 'AKTİF SPOR Kulüp Tanıtımı',
			'lead'  => 'Modern tesisler, uzman kadro ve saniyeler içinde rezervasyon — hepsi tek çatı altında.',
			'items' => array(
				array('🏟️','Modern standartlarda salonlar ve interaktif 3D Salon Turu'),
				array('🏋️','Uzman PT kadrosuyla kişiye özel antrenman'),
				array('📅','7/24 saniyeler içinde online rezervasyon ve esnek kredi sistemi'),
				array('♿','Herkes için erişilebilir spor kompleksi'),
			),
			'cta' => 'Hemen Rezervasyon Yap',
		),
		'en' => array(
			'badge' => 'PROMO VIDEO',
			'title' => 'AKTİF SPOR Club Intro',
			'lead'  => 'Modern facilities, expert coaches and instant booking — all under one roof.',
			'items' => array(
				array('🏟️','Modern national-standard courts and an interactive 3D hall tour'),
				array('🏋️','Certified expert personal trainers and tailored programs'),
				array('📅','Instant 24/7 online booking and a flexible credit system'),
				array('♿','An inclusive and accessible sports complex for everyone'),
			),
			'cta' => 'Book Now',
		),
		'ar' => array(
			'badge' => 'فيديو تعريفي',
			'title' => 'تعريف نادي AKTİF SPOR',
			'lead'  => 'مرافق حديثة ومدربون خبراء وحجز فوري — كل ذلك في مكان واحد.',
			'items' => array(
				array('🏟️','ملاعب عصرية وفق المعايير الوطنية وجولة ثلاثية الأبعاد تفاعلية'),
				array('🏋️','مدربون متخصصون معتمدون وبرامج تدريب مخصصة'),
				array('📅','حجز إلكتروني فوري على مدار الساعة ونظام ائتمان مرن'),
				array('♿','مجمع رياضي متاح للجميع وشامل'),
			),
			'cta' => 'احجز الآن',
		),
	);
	$t = isset( $dict[ $lang ] ) ? $dict[ $lang ] : $dict['tr'];

	$tracks = '';
	foreach ( array( 'tr' => 'Türkçe', 'en' => 'English', 'ar' => 'العربية' ) as $code => $label ) {
		$tracks .= '<track kind="subtitles" src="' . esc_url( $base . 'aktif-spor-promo-' . $code . '.vtt' ) . '" srclang="' . esc_attr( $code ) . '" label="' . esc_attr( $label ) . '"' . ( $code === $lang ? ' default' : '' ) . '>';
	}

	$html  = '<section class="as-section as-video-split" aria-label="' . esc_attr( $t['title'] ) . '">';
	$html .= '<div class="as-video-split-copy">';
	$html .= '<span class="as-video-badge">' . esc_html( $t['badge'] ) . '</span>';
	$html .= '<h3>' . esc_html( $t['title'] ) . '</h3><p>' . esc_html( $t['lead'] ) . '</p>';
	$html .= '<ul class="as-video-split-list">';
	foreach ( $t['items'] as $item ) {
		$html .= '<li><span class="as-video-item-icon" aria-hidden="true">' . $item[0] . '</span><span>' . esc_html( $item[1] ) . '</span></li>';
	}
	$html .= '</ul>';
	$html .= '<a class="as-btn as-btn--primary" href="' . esc_url( home_url( '/rezervasyon/' ) ) . '">' . esc_html( $t['cta'] ) . ' <span aria-hidden="true">' . ( 'ar' === $lang ? '&#8592;' : '&#8594;' ) . '</span></a>';
	$html .= '</div>';
	$html .= '<div class="as-video-split-media">';
	$html .= '<video class="as-video-player" controls preload="metadata" playsinline src="' . esc_url( $src ) . '" poster="' . esc_url( $poster ) . '" width="1280" height="720">' . $tracks
		. esc_html__( 'Tarayıcınız video etiketini desteklemiyor.', 'aktif-spor' ) . '</video>';
	$html .= '</div></section>';

	return $html;
}
add_shortcode( 'aktif_spor_promo_video', 'aktif_spor_promo_video_shortcode' );

/**
 * Register server-rendered blocks so header/footer parts use real blocks
 * instead of raw shortcode markup in the Site Editor.
 */
function aktif_spor_register_dynamic_blocks() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}
	$blocks = array(
		'aktif-spor/primary-nav'   => 'aktif_spor_primary_nav_shortcode',
		'aktif-spor/header-actions' => 'aktif_spor_header_actions_shortcode',
		'aktif-spor/site-footer'   => 'aktif_spor_site_footer_shortcode',
	);
	foreach ( $blocks as $name => $callback ) {
		register_block_type(
			$name,
			array(
				'api_version'     => 3,
				'render_callback' => $callback,
			)
		);
	}
}
add_action( 'init', 'aktif_spor_register_dynamic_blocks', 20 );

/**
 * Arapça seçiliyse <html dir="rtl"> için language_attributes'i değiştirir.
 */
function aktif_spor_language_attributes( $output ) {
	$output = (string) $output;

	if ( ! function_exists( 'pll_current_language' ) || 'ar' !== pll_current_language( 'slug' ) ) {
		return $output;
	}

	// Polylang RTL dilde dir="rtl" ifadesini başa ekliyor; aynı özniteliği
	// ikinci kez eklememek için önce tüm dir özniteliklerini temizle.
	$output = trim( preg_replace( '/\s*dir=(["\'])[^"\']*\1/i', '', $output ) );

	return $output . ' dir="rtl"';
}
add_filter( 'language_attributes', 'aktif_spor_language_attributes' );

/**
 * Arapça seçiliyse RTL stil dosyasını tema'ya ekler.
 */
function aktif_spor_enqueue_rtl() {
	if ( function_exists( 'pll_current_language' ) && 'ar' === pll_current_language( 'slug' ) ) {
		wp_enqueue_style(
			'aktif-spor-rtl',
			get_stylesheet_directory_uri() . '/assets/css/rtl.css',
			array( 'aktif-spor-premium' ),
			aktif_spor_asset_version( 'assets/css/rtl.css' )
		);
	}
}
add_action( 'wp_enqueue_scripts', 'aktif_spor_enqueue_rtl', 30 );

/**
 * Responsive overhaul — loaded last so tablet/mobile overrides win.
 */
function aktif_spor_enqueue_responsive() {
	$assets = get_stylesheet_directory_uri() . '/assets/';

	wp_enqueue_style(
		'aktif-spor-responsive',
		$assets . 'css/responsive.css',
		array( 'aktif-spor-premium', 'aktif-spor-accessibility' ),
		aktif_spor_asset_version( 'assets/css/responsive.css' ),
		'all'
	);

	wp_enqueue_script(
		'as-responsive-menu',
		$assets . 'js/responsive-menu.js',
		array(),
		aktif_spor_asset_version( 'assets/js/responsive-menu.js' ),
		true
	);

	$labels = function_exists( 'aktif_spor_theme_nav_labels' ) ? aktif_spor_theme_nav_labels() : array();
	$lang   = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'tr';
	$open   = array( 'tr' => 'Menüyü aç', 'en' => 'Open menu', 'ar' => 'افتح القائمة' );
	$close  = array( 'tr' => 'Menüyü kapat', 'en' => 'Close menu', 'ar' => 'أغلق القائمة' );

	wp_localize_script(
		'as-responsive-menu',
		'AS_RESP',
		array(
			'menu'    => isset( $labels['menu'] ) ? $labels['menu'] : 'Menü',
			'account' => is_user_logged_in()
				? ( isset( $labels['account'] ) ? $labels['account'] : 'Hesabım' )
				: ( isset( $labels['login'] ) ? $labels['login'] : 'Giriş' ),
			'open'    => isset( $open[ $lang ] ) ? $open[ $lang ] : $open['tr'],
			'close'   => isset( $close[ $lang ] ) ? $close[ $lang ] : $close['tr'],
		)
	);
}
add_action( 'wp_enqueue_scripts', 'aktif_spor_enqueue_responsive', 100 );

/**
 * Final visual overhaul layer (video split, cards, contrast fixes).
 */
function aktif_spor_enqueue_overhaul() {
	wp_enqueue_style(
		'aktif-spor-overhaul',
		get_stylesheet_directory_uri() . '/assets/css/overhaul.css',
		array( 'aktif-spor-responsive' ),
		aktif_spor_asset_version( 'assets/css/overhaul.css' ),
		'all'
	);
}
add_action( 'wp_enqueue_scripts', 'aktif_spor_enqueue_overhaul', 120 );

/**
 * Load the form/table sizing guard after every other stylesheet so padded
 * cards and control widths stay symmetric in TR / EN / AR (including RTL).
 */
function aktif_spor_enqueue_form_sizing() {
	wp_enqueue_style(
		'aktif-spor-form-sizing',
		get_stylesheet_directory_uri() . '/assets/css/form-sizing.css',
		array( 'aktif-spor-responsive' ),
		aktif_spor_asset_version( 'assets/css/form-sizing.css' )
	);
}
add_action( 'wp_enqueue_scripts', 'aktif_spor_enqueue_form_sizing', 110 );


/**
 * Dili etkinleştirilmiş ön sayfa görüntüleyici kısa kodu.
 *
 * Blok tema `front-page.html` dosyasındaki post-content bloğu, varsayılan
 * 824 numaralı Türkçe sayfayı gösterir; bu kısa kod 969 (EN) / 930 (AR)
 * çevirilerini de doğru dil olarak basar.
 */
function aktif_spor_front_page_shortcode() {
	if ( ! function_exists( 'pll_current_language' ) ) {
		return '';
	}

	$lang = pll_current_language( 'slug' );
	$tr   = (int) get_option( 'page_on_front' );

	$translations = pll_get_post_translations( $tr );
	$id = isset( $translations[ $lang ] ) ? (int) $translations[ $lang ] : $tr;

	$post = get_post( $id );
	if ( ! $post ) {
		return '';
	}

	return apply_filters( 'the_content', $post->post_content );
}
add_shortcode( 'aktif_spor_front_page', 'aktif_spor_front_page_shortcode' );

/**
 * Tema metin alanını yükler (TR/EN/AR arayüz çevirileri).
 */
function aktif_spor_load_textdomain() {
	load_theme_textdomain( 'aktif-spor', get_stylesheet_directory() . '/languages' );
}
add_action( 'after_setup_theme', 'aktif_spor_load_textdomain' );

/**
 * WordPress'in emoji betiğini kaldırır.
 *
 * ♿ simgesi emoji betiği yüzünden s.w.org CDN'inden görsel olarak
 * yükleniyordu; çevrimdışı sunumda kırık görünmemesi için kapatılır.
 */
function aktif_spor_disable_emoji_assets() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
}
add_action( 'init', 'aktif_spor_disable_emoji_assets' );

/**
 * Üyelik menü bağlantısına okunmamış bildirim rozeti ekler.
 *
 * @param string $output wp_list_pages çıktısı.
 * @return string HTML.
 */
function aktif_spor_membership_badge( $output ) {
	if ( ! is_user_logged_in() || ! function_exists( 'aktif_spor_core_unread_notifications_count' ) ) {
		return $output;
	}

	$count = (int) aktif_spor_core_unread_notifications_count( get_current_user_id() );
	if ( $count < 1 ) {
		return $output;
	}

	$page_id = 830; // Üyelik sayfası (TR).

	if ( function_exists( 'pll_get_post' ) ) {
		$translated = pll_get_post( $page_id );
		if ( $translated ) {
			$page_id = (int) $translated;
		}
	}

	$url = get_permalink( $page_id );
	if ( ! $url ) {
		return $output;
	}

	$badge = ' <span class="as-menu-badge" aria-label="' . esc_attr( sprintf(
		/* translators: %d: okunmamış bildirim sayısı. */
		__( '%d okunmamış bildirim', 'aktif-spor' ),
		$count
	) ) . '">' . $count . '</span>';

	$pattern = '#(<li[^>]*>\s*<a[^>]*href="' . preg_quote( esc_url( $url ), '#' ) . '"[^>]*>)(.*?)(</a>)#s';

	return (string) preg_replace_callback(
		$pattern,
		static function ( $matches ) use ( $badge ) {
			return $matches[1] . $matches[2] . $badge . $matches[3];
		},
		$output
	);
}
add_filter( 'wp_list_pages', 'aktif_spor_membership_badge' );

/**
 * Ön sayfa başlığındaki sloganı seçili dile çevirir.
 *
 * @param array<string,string> $parts Başlık parçaları.
 * @return array<string,string>
 */
function aktif_spor_document_title_parts( $parts ) {
	if ( ! function_exists( 'pll_current_language' ) || 'tr' === pll_current_language( 'slug' ) ) {
		return $parts;
	}

	if ( isset( $parts['tagline'] ) ) {
		$parts['tagline'] = __( 'Spor Kompleksi', 'aktif-spor' );
	}

	return $parts;
}
add_filter( 'document_title_parts', 'aktif_spor_document_title_parts' );

/**
 * Bir Türkçe sayfanın seçili dildeki karşılığının kimliğini döndürür.
 *
 * @param int $tr_id Türkçe sayfa kimliği.
 * @return int
 */
function aktif_spor_theme_page_id( $tr_id ) {
	$tr_id = (int) $tr_id;

	if ( function_exists( 'pll_get_post' ) ) {
		$translated = pll_get_post( $tr_id );
		if ( $translated ) {
			return (int) $translated;
		}
	}

	return $tr_id;
}

/**
 * Bir Türkçe sayfanın seçili dildeki bağlantısını döndürür.
 *
 * @param int                  $tr_id Türkçe sayfa kimliği.
 * @param array<string,string> $args  Eklenecek sorgu parametreleri.
 * @return string
 */
function aktif_spor_theme_page_url( $tr_id, $args = array() ) {
	$url = get_permalink( aktif_spor_theme_page_id( $tr_id ) );

	if ( ! $url ) {
		$url = home_url( '/' );
	}

	if ( ! empty( $args ) ) {
		$url = add_query_arg( $args, $url );
	}

	return $url;
}

/**
 * Seçili dile göre arayüz metinlerini döndürür.
 *
 * @return array<string,mixed>
 */
function aktif_spor_theme_nav_labels() {
	$lang = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'tr';

	$labels = array(
		'tr' => array(
			'menu'       => 'Ana menü',
			'home'       => 'Ana Sayfa',
			'training'   => 'PT & Eğitim',
			'halls'      => 'Salonlar & Tesis',
			'pt'         => 'PT Eğitim',
			'packages'   => 'PT Paketleri',
			'trainers'   => 'Antrenörlerimiz',
			'halls_page' => 'Salonlar',
			'facilities' => 'Tesis Olanakları',
			'booking'    => 'Rezervasyon',
			'challenges' => 'Aylık Meydan Okumalar',
			'membership' => 'Üyelik',
			'contact'    => 'İletişim',
			'account'    => 'Hesabım',
			'login'      => 'Giriş',
		),
		'en' => array(
			'menu'       => 'Main menu',
			'home'       => 'Home',
			'training'   => 'PT & Training',
			'halls'      => 'Halls & Facilities',
			'pt'         => 'PT Training',
			'packages'   => 'PT Packages',
			'trainers'   => 'Our Trainers',
			'halls_page' => 'Halls',
			'facilities' => 'Facilities',
			'booking'    => 'Booking',
			'challenges' => 'Monthly Challenges',
			'membership' => 'Membership',
			'contact'    => 'Contact',
			'account'    => 'My Account',
			'login'      => 'Login',
		),
		'ar' => array(
			'menu'       => 'القائمة الرئيسية',
			'home'       => 'الرئيسية',
			'training'   => 'التدريب واللياقة',
			'halls'      => 'الصالات والمرافق',
			'pt'         => 'التدريب الشخصي',
			'packages'   => 'باقات التدريب',
			'trainers'   => 'مدربونا',
			'halls_page' => 'الصالات',
			'facilities' => 'مرافق المجمع',
			'booking'    => 'الحجز',
			'challenges' => 'تحديات الشهر',
			'membership' => 'العضوية',
			'contact'    => 'التواصل',
			'account'    => 'حسابي',
			'login'      => 'تسجيل الدخول',
		),
	);

	return isset( $labels[ $lang ] ) ? $labels[ $lang ] : $labels['tr'];
}

/**
 * Tek satır, gruplanmış ana menü.
 *
 * Uzun bağlantı listesi yerine "PT & Eğitim" ve "Salonlar & Tesis"
 * açılır grupları kullanılır; böylece menü + dil seçici + hesap
 * düğmesi 1280 px genişlikte bile taşmadan tek satıra sığar.
 *
 * @return string HTML.
 */
function aktif_spor_primary_nav_shortcode() {
	$labels = aktif_spor_theme_nav_labels();

	// Menus assigned under Görünüm -> Menüler (Appearance -> Menus) take
	// precedence. The generated single-row nav below is the fallback so the
	// site keeps working before an administrator assigns a menu.
	if ( has_nav_menu( 'primary' ) ) {
		$html  = '<nav class="as-nav" id="as-primary-nav" aria-label="' . esc_attr( $labels['menu'] ) . '">';
		$html .= '<button type="button" class="as-nav-toggle" aria-expanded="false" aria-controls="as-nav-list">';
		$html .= '<span class="as-nav-toggle-bars" aria-hidden="true"><span></span></span>';
		$html .= '<span class="as-nav-toggle-label">' . esc_html( $labels['menu'] ) . '</span>';
		$html .= '</button>';
		$html .= wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'site-navigation',
				'items_wrap'     => '<ul id="as-nav-list" class="%2$s">%3$s</ul>',
				'echo'           => false,
				'fallback_cb'    => false,
				'depth'          => 2,
			)
		);
		$html .= '</nav>';

		return $html;
	}

	$current = (int) get_queried_object_id();

	if ( is_singular( 'trainer' ) ) {
		$current = 827;
	} elseif ( is_singular( 'hall' ) ) {
		$current = 828;
	} elseif ( is_singular( 'package' ) ) {
		$current = 826;
	}

	$groups = array(
		array(
			'id'       => 825,
			'label'    => $labels['training'],
			'children' => array(
				825 => $labels['pt'],
				826 => $labels['packages'],
				827 => $labels['trainers'],
				833 => $labels['challenges'],
			),
		),
		array(
			'id'       => 828,
			'label'    => $labels['halls'],
			'children' => array(
				828 => $labels['halls_page'],
				968 => $labels['facilities'],
			),
		),
	);

	$html  = '<nav class="as-nav" id="as-primary-nav" aria-label="' . esc_attr( $labels['menu'] ) . '">';
	$html .= '<button type="button" class="as-nav-toggle" aria-expanded="false" aria-controls="as-nav-list">';
	$html .= '<span class="as-nav-toggle-bars" aria-hidden="true"><span></span></span>';
	$html .= '<span class="as-nav-toggle-label">' . esc_html( $labels['menu'] ) . '</span>';
	$html .= '</button>';
	$html .= '<ul id="as-nav-list" class="site-navigation">';

	$home_active = is_front_page() ? ' current-menu-item' : '';
	$html       .= '<li class="as-nav-item' . $home_active . '"><a href="' . esc_url( home_url( '/' ) ) . '"' . ( $home_active ? ' aria-current="page"' : '' ) . '>' . esc_html( $labels['home'] ) . '</a></li>';

	foreach ( $groups as $group ) {
		$is_active = false;
		foreach ( array_keys( $group['children'] ) as $child_id ) {
			if ( (int) $child_id === $current ) {
				$is_active = true;
				break;
			}
		}

		$html .= '<li class="as-nav-item has-dropdown' . ( $is_active ? ' current-menu-ancestor' : '' ) . '">';
		$html .= '<button type="button" class="as-nav-trigger" aria-expanded="false" aria-haspopup="true">';
		$html .= esc_html( $group['label'] ) . ' <span class="as-nav-caret" aria-hidden="true">&#9662;</span>';
		$html .= '</button>';
		$html .= '<ul class="as-nav-dropdown">';

		foreach ( $group['children'] as $child_id => $child_label ) {
			$child_active = ( (int) $child_id === $current );
			$html        .= '<li><a href="' . esc_url( aktif_spor_theme_page_url( $child_id ) ) . '"' . ( $child_active ? ' class="is-current" aria-current="page"' : '' ) . '>' . esc_html( $child_label ) . '</a></li>';
		}

		$html .= '</ul></li>';
	}

	foreach ( array( 829 => 'booking', 830 => 'membership', 832 => 'contact' ) as $page_id => $key ) {
		$active = ( (int) $page_id === $current ) ? ' current-menu-item' : '';
		$html  .= '<li class="as-nav-item' . $active . '"><a href="' . esc_url( aktif_spor_theme_page_url( $page_id ) ) . '"' . ( $active ? ' aria-current="page"' : '' ) . '>' . esc_html( $labels[ $key ] ) . '</a></li>';
	}

	$html .= '</ul></nav>';

	return $html;
}
add_shortcode( 'aktif_spor_primary_nav', 'aktif_spor_primary_nav_shortcode' );

/**
 * Dil seçici ve hesap düğmesini tek grupta döndürür.
 *
 * @return string HTML.
 */
function aktif_spor_header_actions_shortcode() {
	$labels  = aktif_spor_theme_nav_labels();
	$account = aktif_spor_theme_page_url( 830 );
	$logged  = is_user_logged_in();
	$count   = ( $logged && function_exists( 'aktif_spor_core_unread_notifications_count' ) )
		? (int) aktif_spor_core_unread_notifications_count( get_current_user_id() )
		: 0;

	$html  = '<div class="as-header-actions">';
	$cta1  = get_theme_mod( 'as_header_cta1_label', '' );
	$url1  = get_theme_mod( 'as_header_cta1_url', '' );
	$cta2  = get_theme_mod( 'as_header_cta2_label', '' );
	$url2  = get_theme_mod( 'as_header_cta2_url', '' );
	if ( '' !== $cta1 && '' !== $url1 ) {
		$html .= '<a class="as-header-cta as-btn as-btn--primary" href="' . esc_url( $url1 ) . '">' . esc_html( $cta1 ) . '</a>';
	}
	if ( '' !== $cta2 && '' !== $url2 ) {
		$html .= '<a class="as-header-cta as-btn as-btn--ghost" href="' . esc_url( $url2 ) . '">' . esc_html( $cta2 ) . '</a>';
	}
	$html .= do_shortcode( '[aktif_spor_lang_switcher]' );

	// Administrator quick link: only visible to users with manage_options.
	if ( current_user_can( 'manage_options' ) ) {
		$manage_url   = add_query_arg( 'asam_view', 'panel', $account ) . '#yonetici-paneli';
		$manage_label = function_exists( 'asam_label' ) ? asam_label( 'manage' ) : __( 'Yönetim', 'aktif-spor' );
		$html        .= '<a class="as-header-admin as-btn as-btn--ghost" href="' . esc_url( $manage_url ) . '">' . esc_html( $manage_label ) . '</a>';
	}

	$html .= '<a class="as-header-account" href="' . esc_url( $account ) . '">';
	$html .= '<span class="as-icon as-icon--users" aria-hidden="true"></span>';
	$html .= '<span>' . esc_html( $logged ? $labels['account'] : $labels['login'] ) . '</span>';

	if ( $count > 0 ) {
		$html .= '<span class="as-menu-badge" aria-label="' . esc_attr( sprintf(
			/* translators: %d: okunmamış bildirim sayısı. */
			__( '%d okunmamış bildirim', 'aktif-spor' ),
			$count
		) ) . '">' . (int) $count . '</span>';
	}

	$html .= '</a></div>';

	return $html;
}
add_shortcode( 'aktif_spor_header_actions', 'aktif_spor_header_actions_shortcode' );

/**
 * Yapılandırılmış spor kompleksi alt bilgisi.
 *
 * @return string HTML.
 */
function aktif_spor_site_footer_shortcode() {
	$lang = function_exists( 'pll_current_language' ) ? (string) pll_current_language( 'slug' ) : 'tr';

	$copy = array(
		'tr' => array(
			'about'      => 'Mudanya’nın kalbinde; iki basketbol salonu, bir voleybol salonu, uzman antrenörler ve kredi tabanlı üyelik sistemiyle tek çatı altında spor.',
			'contact'    => 'İletişim',
			'address'    => 'Atatürk Mah. Spor Sk. No: 7, 16940 Mudanya / Bursa',
			'phone'      => '0224 544 07 07',
			'email'      => 'info@aktifspor.example.com.tr',
			'links'      => 'Hızlı Erişim',
			'booking'    => 'Rezervasyon',
			'membership' => 'Üyelik',
			'packages'   => 'PT Paketleri',
			'trainers'   => 'Antrenörlerimiz',
			'facilities' => 'Tesis Olanakları',
			'hours'      => 'Çalışma Saatleri',
			'weekdays'   => 'Hafta içi',
			'saturday'   => 'Cumartesi',
			'sunday'     => 'Pazar',
			'a11y'       => 'Erişilebilirlik menüsü',
			'badge_a11y' => 'Engelsiz tesis',
			'badge_wifi' => 'Ücretsiz Wi-Fi',
			'badge_car'  => '120 araçlık otopark',
			'rights'     => 'Tüm hakları saklıdır.',
			'address_short' => 'Mudanya / Bursa',
		),
		'en' => array(
			'about'      => 'Sport under one roof in the heart of Mudanya: two basketball halls, a volleyball hall, expert coaches and a credit-based membership.',
			'contact'    => 'Contact',
			'address'    => 'Atatürk Mah. Spor Sk. No: 7, 16940 Mudanya / Bursa',
			'phone'      => '0224 544 07 07',
			'email'      => 'info@aktifspor.example.com.tr',
			'links'      => 'Quick Links',
			'booking'    => 'Booking',
			'membership' => 'Membership',
			'packages'   => 'PT Packages',
			'trainers'   => 'Our Trainers',
			'facilities' => 'Facilities',
			'hours'      => 'Opening Hours',
			'weekdays'   => 'Weekdays',
			'saturday'   => 'Saturday',
			'sunday'     => 'Sunday',
			'a11y'       => 'Accessibility menu',
			'badge_a11y' => 'Accessible venue',
			'badge_wifi' => 'Free Wi-Fi',
			'badge_car'  => '120-car parking',
			'rights'     => 'All rights reserved.',
			'address_short' => 'Mudanya / Bursa',
		),
		'ar' => array(
			'about'      => 'الرياضة تحت سقف واحد في قلب مودانيا: صالتان لكرة السلة وصالة للكرة الطائرة ومدربون خبراء ونظام عضوية بالرصيد.',
			'contact'    => 'التواصل',
			'address'    => 'أتاتورك مح. سبور ش. رقم 7، 16940 مودانيا / بورصة',
			'phone'      => '0224 544 07 07',
			'email'      => 'info@aktifspor.example.com.tr',
			'links'      => 'روابط سريعة',
			'booking'    => 'الحجز',
			'membership' => 'العضوية',
			'packages'   => 'باقات التدريب',
			'trainers'   => 'مدربونا',
			'facilities' => 'مرافق المجمع',
			'hours'      => 'ساعات العمل',
			'weekdays'   => 'أيام الأسبوع',
			'saturday'   => 'السبت',
			'sunday'     => 'الأحد',
			'a11y'       => 'قائمة إمكانية الوصول',
			'badge_a11y' => 'مكان مهيأ',
			'badge_wifi' => 'واي فاي مجاني',
			'badge_car'  => 'موقف 120 سيارة',
			'rights'     => 'جميع الحقوق محفوظة.',
			'address_short' => 'مودانيا / بورصة',
		),
	);

	$t = isset( $copy[ $lang ] ) ? $copy[ $lang ] : $copy['tr'];

	// Site-wide values are editable under Settings -> AKTIF SPOR Ayarlari.
	if ( function_exists( 'aktif_spor_site_setting' ) ) {
		foreach ( array( 'address', 'phone', 'email' ) as $key ) {
			$value = aktif_spor_site_setting( 'contact_' . $key );
			if ( '' !== $value ) {
				$t[ $key ] = $value;
			}
		}
		$about = aktif_spor_site_setting( 'about_' . $lang );
		if ( '' !== $about ) {
			$t['about'] = $about;
		}
	}

	// Customizer (Appearance -> Customize) overrides for contact + footer copy.
	foreach ( array( 'phone' => 'as_contact_phone', 'email' => 'as_contact_email', 'address' => 'as_contact_address' ) as $key => $mod ) {
		$v = get_theme_mod( $mod, '' );
		if ( '' !== $v ) {
			$t[ $key ] = $v;
		}
	}
	$about_mod = get_theme_mod( 'as_footer_about', '' );
	if ( '' !== $about_mod ) {
		$t['about'] = $about_mod;
	}

	$html  = '<div class="as-footer">';
	$html .= '<div class="as-footer-brand">';
	$html .= '<span class="as-footer-logo">AKTİF <span>SPOR</span></span>';
	$html .= '<p>' . esc_html( $t['about'] ) . '</p>';
	$html .= '<div class="as-footer-badges">';
	$html .= '<span class="as-footer-badge"><span class="as-icon as-icon--accessibility" aria-hidden="true"></span>' . esc_html( $t['badge_a11y'] ) . '</span>';
	$html .= '<span class="as-footer-badge"><span class="as-icon as-icon--wifi" aria-hidden="true"></span>' . esc_html( $t['badge_wifi'] ) . '</span>';
	$html .= '<span class="as-footer-badge"><span class="as-icon as-icon--parking" aria-hidden="true"></span>' . esc_html( $t['badge_car'] ) . '</span>';
	$html .= '</div></div>';

	$html .= '<div class="as-footer-col">';
	$html .= '<h2>' . esc_html( $t['contact'] ) . '</h2>';
	$html .= '<ul>';
	$html .= '<li><span class="as-icon as-icon--map-pin" aria-hidden="true"></span><span>' . esc_html( $t['address'] ) . '</span></li>';
	$html .= '<li><span class="as-icon as-icon--whistle" aria-hidden="true"></span><a href="tel:+902245440707">' . esc_html( $t['phone'] ) . '</a></li>';
	$html .= '<li><span class="as-icon as-icon--calendar" aria-hidden="true"></span><a href="mailto:' . esc_attr( $t['email'] ) . '">' . esc_html( $t['email'] ) . '</a></li>';
	$html .= '</ul></div>';

	$html .= '<div class="as-footer-col">';
	$html .= '<h2>' . esc_html( $t['links'] ) . '</h2>';
	$html .= '<ul>';
	$html .= '<li><a href="' . esc_url( aktif_spor_theme_page_url( 829 ) ) . '">' . esc_html( $t['booking'] ) . '</a></li>';
	$html .= '<li><a href="' . esc_url( aktif_spor_theme_page_url( 830 ) ) . '">' . esc_html( $t['membership'] ) . '</a></li>';
	$html .= '<li><a href="' . esc_url( aktif_spor_theme_page_url( 826 ) ) . '">' . esc_html( $t['packages'] ) . '</a></li>';
	$html .= '<li><a href="' . esc_url( aktif_spor_theme_page_url( 827 ) ) . '">' . esc_html( $t['trainers'] ) . '</a></li>';
	$html .= '<li><a href="' . esc_url( aktif_spor_theme_page_url( 968 ) ) . '">' . esc_html( $t['facilities'] ) . '</a></li>';
	$html .= '</ul></div>';

	$html .= '<div class="as-footer-col">';
	$html .= '<h2>' . esc_html( $t['hours'] ) . '</h2>';
	$html .= '<div class="as-footer-hours">';
	$html .= '<div><span>' . esc_html( $t['weekdays'] ) . '</span><strong>07:00 – 23:00</strong></div>';
	$html .= '<div><span>' . esc_html( $t['saturday'] ) . '</span><strong>08:00 – 22:00</strong></div>';
	$html .= '<div><span>' . esc_html( $t['sunday'] ) . '</span><strong>09:00 – 20:00</strong></div>';
	$html .= '</div>';
	$html .= '<p style="margin-top:0.85rem"><button type="button" class="as-footer-action" data-as-a11y-open><span class="as-icon as-icon--accessibility" aria-hidden="true"></span>' . esc_html( $t['a11y'] ) . '</button></p>';
	$html .= '</div>';
	$html .= '</div>';

	$socials = array(
		'facebook'  => get_theme_mod( 'as_social_facebook', '' ),
		'instagram' => get_theme_mod( 'as_social_instagram', '' ),
		'x'         => get_theme_mod( 'as_social_x', '' ),
		'youtube'   => get_theme_mod( 'as_social_youtube', '' ),
	);
	$social_html = '';
	foreach ( $socials as $name => $url ) {
		if ( '' !== $url ) {
			$social_html .= '<a href="' . esc_url( $url ) . '" class="as-social-link" aria-label="' . esc_attr( $name ) . '">' . esc_html( ucfirst( $name ) ) . '</a>';
		}
	}

	$html .= '<div class="as-footer-bottom">';
	$html .= '<span>&copy; ' . esc_html( gmdate( 'Y' ) ) . ' AKTİF SPOR — ' . esc_html( $t['rights'] ) . '</span>';
	$html .= '<span><span class="as-icon as-icon--map-pin" aria-hidden="true"></span>' . esc_html( $t['address_short'] ) . ' • <a href="tel:+902245440707" style="color:inherit">' . esc_html( $t['phone'] ) . '</a></span>';
	if ( '' !== $social_html ) {
		$html .= '<span class="as-footer-social">' . $social_html . '</span>';
	}
	$html .= '</div>';

	return $html;
}
add_shortcode( 'aktif_spor_site_footer', 'aktif_spor_site_footer_shortcode' );

/**
 * İç sayfa başlık bandı için sayfaya özgü fotoğrafı atar.
 *
 * Aynı üç salon fotoğrafının her sayfada tekrarlanmasını önlemek için
 * her sayfaya farklı bir atletik görsel eşlenir.
 */
function aktif_spor_page_banner_styles() {
	if ( is_admin() ) {
		return;
	}

	$page_id = (int) get_queried_object_id();

	if ( is_singular( 'trainer' ) ) {
		$page_id = 827;
	} elseif ( is_singular( 'hall' ) ) {
		$page_id = 828;
	} elseif ( is_singular( 'package' ) ) {
		$page_id = 826;
	}

	$banners = array(
		825 => 'photo-fitness.jpg',
		826 => 'photo-conditioning.jpg',
		827 => 'photo-gym-wide.jpg',
		828 => 'photo-volleyball-hall.jpg',
		829 => 'photo-basketball.jpg',
		830 => 'photo-hero.jpg',
		831 => 'photo-conditioning.jpg',
		832 => 'photo-gym-wide.jpg',
		968 => 'photo-volleyball-hall.jpg',
	);

	if ( is_front_page() ) {
		return;
	}

	$file = isset( $banners[ $page_id ] ) ? $banners[ $page_id ] : 'photo-hero.jpg';
	$url  = get_stylesheet_directory_uri() . '/assets/img/' . $file;

	echo '<style id="as-page-banner">body:not(.home) .wp-block-post-title{--as-page-banner:url("' . esc_url( $url ) . '");}</style>' . "\n";
}
add_action( 'wp_head', 'aktif_spor_page_banner_styles', 20 );

/**
 * Antrenör tek sayfasını profil özeti ve rezervasyon çağrısıyla zenginleştirir.
 *
 * @param string $content Yazı içeriği.
 * @return string
 */
function aktif_spor_trainer_single_content( $content ) {
	if ( ! is_singular( 'trainer' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$trainer_id = (int) get_the_ID();
	$expertise  = function_exists( 'aktif_spor_core_get_trainer_expertise' ) ? aktif_spor_core_get_trainer_expertise( $trainer_id ) : array();
	$resume     = function_exists( 'aktif_spor_core_get_trainer_resume' ) ? (string) aktif_spor_core_get_trainer_resume( $trainer_id ) : '';
	$certs_raw  = function_exists( 'aktif_spor_core_get_trainer_certificates' ) ? aktif_spor_core_get_trainer_certificates( $trainer_id ) : array();
	$certs      = is_array( $certs_raw ) ? implode( "\n", array_map( 'strval', array_filter( $certs_raw, 'is_scalar' ) ) ) : (string) $certs_raw;
	$booking    = add_query_arg( 'as_antrenor', $trainer_id, aktif_spor_theme_page_url( 829 ) );

	$html = '<div class="as-page-card as-trainer-profile">';

	if ( ! empty( $expertise ) && is_array( $expertise ) ) {
		$html .= '<ul class="as-trainer-tags">';
		foreach ( $expertise as $item ) {
			$html .= '<li class="as-trainer-tag">' . esc_html( $item ) . '</li>';
		}
		$html .= '</ul>';
	}

	if ( '' !== $resume ) {
		$html .= '<h2>' . esc_html__( 'Özgeçmiş', 'aktif-spor' ) . '</h2>';
		$html .= wpautop( wp_kses_post( $resume ) );
	}

	if ( '' !== $certs ) {
		$html .= '<h2>' . esc_html__( 'Sertifikalar', 'aktif-spor' ) . '</h2>';
		$html .= wpautop( wp_kses_post( $certs ) );
	}

	$html .= '<p class="as-trainer-actions">';
	$html .= '<a class="as-btn as-btn--primary as-magnetic as-ripple" href="' . esc_url( $booking ) . '">' . esc_html__( 'Profil & Online Takvim', 'aktif-spor' ) . '</a> ';
	$html .= '<a class="as-btn as-btn--ghost" href="' . esc_url( aktif_spor_theme_page_url( 827 ) ) . '" style="color:var(--as-slate);border-color:var(--as-line)">' . esc_html__( 'Tüm antrenörler', 'aktif-spor' ) . '</a>';
	$html .= '</p></div>';

	return $content . $html;
}
add_filter( 'the_content', 'aktif_spor_trainer_single_content', 20 );

<?php
/**
 * EN/AR sayfa içeriklerini güncel medya ve bildirim bölümüyle eşitler.
 *
 * Yaptığı iş (idempotent):
 *   - Eski SVG illüstrasyon adreslerini gerçekçi fotoğraflarla değiştirir.
 *   - Canvas "video" bölümünü gerçek tanıtım videosuyla değiştirir.
 *   - Üyelik sayfalarına site içi bildirim listesini ekler.
 *
 * Kullanım: php wordpress/wp-content/plugins/aktif-spor-core/tools/localize-translated-pages.php
 */

require dirname( __DIR__, 4 ) . '/wp-load.php';

$media_map = array(
	'illus-hero.svg'         => 'photo-hero.jpg',
	'illus-basketball.svg'   => 'photo-basketball.jpg',
	'illus-volleyball.svg'   => 'photo-volleyball.jpg',
	'illus-fitness.svg'      => 'photo-fitness.jpg',
	'illus-conditioning.svg' => 'photo-conditioning.jpg',
	'illus-map.svg'          => 'photo-gym-wide.jpg',
);

$video_src = get_theme_file_uri( 'assets/img/promo-video.mp4' );
$poster    = get_theme_file_uri( 'assets/img/photo-hero.jpg' );

$notifications_heading = array(
	'en' => 'Notifications',
	'ar' => 'الإشعارات',
);

$pages = get_posts(
	array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'lang'           => '',
	)
);

$log = array();

foreach ( $pages as $page ) {
	$lang = function_exists( 'pll_get_post_language' ) ? pll_get_post_language( (int) $page->ID, 'slug' ) : '';
	if ( ! in_array( $lang, array( 'en', 'ar' ), true ) ) {
		continue;
	}

	$content  = (string) $page->post_content;
	$original = $content;

	foreach ( $media_map as $svg => $jpg ) {
		$content = str_replace( $svg, $jpg, $content );
	}

	// Canvas tabanlı eski video bölümünü gerçek videoyla değiştir.
	$content = preg_replace(
		'#<canvas class="as-video-canvas"[^>]*>\s*</canvas>#',
		'<video class="as-video-player" controls preload="metadata" playsinline width="960" height="320" poster="' . esc_url( $poster ) . '"><source src="' . esc_url( $video_src ) . '" type="video/mp4" /></video>',
		$content
	);

	// Üyelik sayfasına bildirim listesini ekle.
	$is_membership = in_array( (int) $page->ID, array( 911, 912 ), true );
	if ( $is_membership && false === strpos( $content, '[aktif_spor_member_notifications]' ) ) {
		$content .= "\n\n" . '<h2 id="bildirimler">' . esc_html( $notifications_heading[ $lang ] ) . '</h2>' . "\n\n" . '[aktif_spor_member_notifications]';
	}

	if ( $content !== $original ) {
		wp_update_post(
			array(
				'ID'           => (int) $page->ID,
				'post_content' => $content,
			)
		);
		$log[ $page->ID ] = 'updated:' . $lang;
	}
}

echo wp_json_encode(
	array(
		'ok'  => true,
		'log' => $log,
	),
	JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
) . "\n";

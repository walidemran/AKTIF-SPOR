<?php
/**
 * Sayfa çevirilerini DB'ye yazar ve Polylang ile bağlar.
 *
 * raw-{id}-en.html / raw-{id}-ar.html dosyalarındaki içerikleri kullanır.
 * Idempotent: sayfanın o dil çevirisi varsa günceller, yoksa oluşturur.
 *
 * Kullanım: php wordpress/wp-content/plugins/aktif-spor-core/tools/sync-translations.php
 */

require dirname( __DIR__, 4 ) . '/wp-load.php';

$tmp = 'C:\\Users\\wao_16\\AppData\\Local\\Temp\\opencode\\';

if ( ! function_exists( 'pll_set_post_language' ) || ! function_exists( 'pll_save_post_translations' ) ) {
	echo json_encode( array( 'ok' => false, 'error' => 'polylang api unavailable' ) ) . "\n";
	exit( 1 );
}

$pages = array(
	824 => array( 'tr' => 'Ana Sayfa',                            'en' => 'Home',                       'ar' => 'الرئيسية' ),
	825 => array( 'tr' => 'PT Eğitim',                            'en' => 'PT Training',                'ar' => 'التدريب' ),
	826 => array( 'tr' => 'PT Paketleri',                         'en' => 'PT Packages',                'ar' => 'باقات التدريب' ),
	827 => array( 'tr' => 'Antrenörlerimiz',                      'en' => 'Our Trainers',               'ar' => 'مدربونا' ),
	828 => array( 'tr' => 'Salonlar',                             'en' => 'Halls',                      'ar' => 'الصالات' ),
	829 => array( 'tr' => 'Rezervasyon',                          'en' => 'Booking',                    'ar' => 'الحجز' ),
	830 => array( 'tr' => 'Üyelik',                               'en' => 'Membership',                 'ar' => 'العضوية' ),
	831 => array( 'tr' => 'Satın Alımlarım',                      'en' => 'My Purchases',               'ar' => 'مشترياتي' ),
	832 => array( 'tr' => 'İletişim',                             'en' => 'Contact',                    'ar' => 'التواصل' ),
	869 => array( 'tr' => 'Tesis Olanakları',                     'en' => 'Facilities',                 'ar' => 'مرافق المجمع' ),
);

// Önce her TR sayfasının dilini kur (atanmamışsa TR yap).
foreach ( array_keys( $pages ) as $id ) {
	$lang = pll_get_post_language( (int) $id, 'slug' );
	if ( ! $lang ) {
		pll_set_post_language( (int) $id, 'tr' );
	}
}

$log = array();

foreach ( $pages as $tr_id => $titles ) {
	$tr_id = (int) $tr_id;
	$tr    = get_post( $tr_id );
	if ( ! $tr ) {
		$log[ $tr_id ] = 'missing-tr';
		continue;
	}

	$translations = array( 'tr' => $tr_id );

	foreach ( array( 'en', 'ar' ) as $lang ) {
		$file = $tmp . 'raw-' . $tr_id . '-' . $lang . '.html';
		if ( ! file_exists( $file ) ) {
			$log[ $tr_id ][ $lang ] = 'missing-file';
			continue;
		}
		$content = file_get_contents( $file );
		if ( ! $content ) {
			$log[ $tr_id ][ $lang ] = 'unreadable';
			continue;
		}

		// Dil çaprazında mevcut TR çevirisini bul
		$existing = pll_get_post_translations( $tr_id );
		$target_id = isset( $existing[ $lang ] ) ? (int) $existing[ $lang ] : 0;

		if ( $target_id > 0 ) {
			if ( ! pll_get_post_language( $target_id, 'slug' ) ) {
				pll_set_post_language( $target_id, $lang );
			}
			update_post_meta( $target_id, '_akt_synced_at', time() );
			wp_update_post( array(
				'ID'           => $target_id,
				'post_content' => $content,
				'post_title'   => $titles[ $lang ],
			) );
			$translations[ $lang ] = $target_id;
			$log[ $tr_id ][ $lang ] = 'updated:' . $target_id;
			continue;
		}

		$new_id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_author'  => 1,
			'post_title'   => $titles[ $lang ],
			'post_name'    => $tr->post_name,   // aynı slug; /en/ /ar/ öneki URL'de ayrışır
			'post_content' => $content,
			'menu_order'   => $tr->menu_order,
		) );

		if ( is_wp_error( $new_id ) || ! $new_id ) {
			$err = is_wp_error( $new_id ) ? $new_id->get_error_message() : 'fail';
			$log[ $tr_id ][ $lang ] = 'insert-failed:' . $err;
			continue;
		}

		pll_set_post_language( (int) $new_id, $lang );

		$translations[ $lang ] = $new_id;
		$log[ $tr_id ][ $lang ] = 'created:' . $new_id;
	}

	pll_save_post_translations( $translations );
}

echo json_encode( array( 'ok' => true, 'log' => $log ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) . "\n";

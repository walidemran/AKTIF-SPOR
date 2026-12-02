<?php
/**
 * Polylang dil kurulumu — AKTİF SPOR.
 *
 * Kurulur: TR (varsayılan), EN, AR (rtl). Eklenti etkin olmalıdır.
 * Idempotent: mevcut diller eklenmez.
 *
 * Kullanım: php wordpress/wp-content/plugins/aktif-spor-core/tools/configure-languages.php
 */

require dirname( __DIR__, 4 ) . '/wp-load.php';

$log    = array();
$options = new \WP_Syntex\Polylang\Options\Options();
$model   = new PLL_Model( $options );

$have = array_map(
	function ( $l ) {
		return $l->slug;
	},
	(array) $model->languages->get_list()
);

$specs = array(
	array( 'locale' => 'tr_TR', 'name' => 'Türkçe', 'slug' => 'tr', 'rtl' => 0, 'flag' => 'tr' ),
	array( 'locale' => 'en_US', 'name' => 'English', 'slug' => 'en', 'rtl' => 0, 'flag' => 'gb' ),
	array( 'locale' => 'ar',    'name' => 'العربية', 'slug' => 'ar', 'rtl' => 1, 'flag' => 'sa' ),
);

foreach ( $specs as $spec ) {
	if ( in_array( $spec['slug'], $have, true ) ) {
		$log[] = 'exists:' . $spec['slug'];
		continue;
	}
	$res = $model->languages->add( $spec );
	if ( is_wp_error( $res ) ) {
		echo json_encode( array( 'ok' => false, 'error' => $spec['slug'] . ': ' . $res->get_error_message() ) ) . "\n";
		exit( 1 );
	}
	$log[] = 'created:' . $spec['slug'];
}

$model->languages->maybe_create_terms();
$model->languages->update_default( 'tr' );
$log[] = 'default:tr';

// Sayfaları çevrilebilir yap (Polylang option).
$pol = get_option( 'polylang', array() );
$pol['post_types'] = array_unique( array_merge( (array) ( $pol['post_types'] ?? array() ), array( 'page' ) ) );
update_option( 'polylang', $pol );
$log[] = 'post_types=' . implode( ',', $pol['post_types'] );

echo json_encode( array( 'ok' => true, 'log' => $log ) ) . "\n";

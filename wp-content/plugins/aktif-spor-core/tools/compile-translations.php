<?php
/**
 * Compile every plugin .po file into its matching .mo file.
 *
 * Uses WordPress' own POMO classes, so no gettext/msgfmt binary is needed.
 * Usage: php wordpress/wp-content/plugins/aktif-spor-core/tools/compile-translations.php
 */

if ( ! defined( 'ABSPATH' ) ) {
	require dirname( __DIR__, 4 ) . '/wp-load.php';
}

require_once ABSPATH . 'wp-includes/pomo/po.php';
require_once ABSPATH . 'wp-includes/pomo/mo.php';

$dir = dirname( __DIR__ ) . '/languages';
$ok  = 0;

foreach ( glob( $dir . '/*.po' ) as $file ) {
	$po = new PO();

	if ( ! $po->import_from_file( $file ) ) {
		echo 'FAIL import: ' . basename( $file ) . "\n";
		continue;
	}

	$mo            = new MO();
	$mo->headers   = $po->headers;
	$mo->entries   = $po->entries;
	$destination   = substr( $file, 0, -3 ) . '.mo';

	if ( $mo->export_to_file( $destination ) ) {
		++$ok;
		echo 'OK ' . basename( $destination ) . ' (' . count( $mo->entries ) . " entries)\n";
	} else {
		echo 'FAIL export: ' . basename( $destination ) . "\n";
	}
}

echo "Compiled: {$ok}\n";

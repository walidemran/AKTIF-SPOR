<?php
/**
 * Demo içerik görselleri için bağımlılımsız (GD'siz) PNG üretici.
 *
 * XAMPP kurulumunda PHP GD eklentisi etkin olmayabilir. Bu nedenle demo
 * görselleri saf PHP ile üretilir: dikey renk geçişi oluşturulur, 5x7 piksel
 * yazı tipiyle baş harfler ve başlıklar çizilir, sonuç PNG olarak kaydedilir.
 *
 * Üretilen görseller yalnızca demo amaçlıdır; gerçek antrenör veya salon
 * fotoğrafı içermez.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) && 'cli' !== PHP_SAPI ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * 5x7 piksel yazı tipi.
 *
 * Her karakter 7 satır, her satır 5 sütundur; "#" dolu, "." boş pikseli
 * belirtir. Türkçe büyük harfler (İ, Ş, Ğ, Ü, Ö, Ç) de tanımlıdır.
 *
 * @return array<string,string> Karakter => satır deseni.
 */
function aktif_spor_demo_font() {
	static $font = null;

	if ( null !== $font ) {
		return $font;
	}

	$font = array(
		'A' => '.###.|#...#|#...#|#####|#...#|#...#|#...#',
		'B' => '####.|#...#|#...#|####.|#...#|#...#|####.',
		'C' => '.###.|#...#|#....|#....|#....|#...#|.###.',
		'D' => '####.|#...#|#...#|#...#|#...#|#...#|####.',
		'E' => '#####|#....|#....|####.|#....|#....|#####',
		'F' => '#####|#....|#....|####.|#....|#....|#....',
		'G' => '.###.|#...#|#....|#..##|#...#|#...#|.###.',
		'H' => '#...#|#...#|#...#|#####|#...#|#...#|#...#',
		'I' => '#####|..#..|..#..|..#..|..#..|..#..|#####',
		'J' => '..###|...#.|...#.|...#.|...#.|#..#.|.##..',
		'K' => '#...#|#..#.|#.#..|##...|#.#..|#..#.|#...#',
		'L' => '#....|#....|#....|#....|#....|#....|#####',
		'M' => '#...#|##.##|#.#.#|#.#.#|#...#|#...#|#...#',
		'N' => '#...#|##..#|#.#.#|#..##|#...#|#...#|#...#',
		'O' => '.###.|#...#|#...#|#...#|#...#|#...#|.###.',
		'P' => '####.|#...#|#...#|####.|#....|#....|#....',
		'Q' => '.###.|#...#|#...#|#...#|#.#.#|#..#.|.##.#',
		'R' => '####.|#...#|#...#|####.|#.#..|#..#.|#...#',
		'S' => '.####|#....|#....|.###.|....#|....#|####.',
		'T' => '#####|..#..|..#..|..#..|..#..|..#..|..#..',
		'U' => '#...#|#...#|#...#|#...#|#...#|#...#|.###.',
		'V' => '#...#|#...#|#...#|#...#|#...#|.#.#.|..#..',
		'W' => '#...#|#...#|#...#|#.#.#|#.#.#|##.##|#...#',
		'X' => '#...#|#...#|.#.#.|..#..|.#.#.|#...#|#...#',
		'Y' => '#...#|#...#|.#.#.|..#..|..#..|..#..|..#..',
		'Z' => '#####|....#|...#.|..#..|.#...|#....|#####',
		'0' => '.###.|#...#|#..##|#.#.#|##..#|#...#|.###.',
		'1' => '..#..|.##..|..#..|..#..|..#..|..#..|.###.',
		'2' => '.###.|#...#|....#|...#.|..#..|.#...|#####',
		'3' => '####.|....#|....#|.###.|....#|....#|####.',
		'4' => '...#.|..##.|.#.#.|#..#.|#####|...#.|...#.',
		'5' => '#####|#....|####.|....#|....#|#...#|.###.',
		'6' => '..##.|.#...|#....|####.|#...#|#...#|.###.',
		'7' => '#####|....#|...#.|..#..|.#...|.#...|.#...',
		'8' => '.###.|#...#|#...#|.###.|#...#|#...#|.###.',
		'9' => '.###.|#...#|#...#|.####|....#|...#.|.##..',
		' ' => '.....|.....|.....|.....|.....|.....|.....',
		'-' => '.....|.....|.....|#####|.....|.....|.....',
		'.' => '.....|.....|.....|.....|.....|.##..|.##..',
		'/' => '....#|....#|...#.|..#..|.#...|#....|#....',
		'İ' => '..#..|#####|..#..|..#..|..#..|..#..|#####',
		'Ş' => '.###.|#...#|#....|.###.|....#|..#..|.##..',
		'Ğ' => '.#.#.|.###.|#...#|#..##|#...#|#...#|.###.',
		'Ü' => '.#.#.|#...#|#...#|#...#|#...#|#...#|.###.',
		'Ö' => '.#.#.|.###.|#...#|#...#|#...#|#...#|.###.',
		'Ç' => '.###.|#...#|#....|#....|#...#|.##..|..#..',
	);

	return $font;
}

/**
 * Bir karakter için yazı tipi satırlarını döndürür.
 *
 * @param string $char Karakter.
 * @return string[] Satır desenleri (7 satır).
 */
function aktif_spor_demo_glyph( $char ) {
	$font = aktif_spor_demo_font();

	return isset( $font[ $char ] ) ? explode( '|', $font[ $char ] ) : explode( '|', $font[' '] );
}

/**
 * Metni karakterlerine ayırır (çok baytlı karakterleri bölmez).
 *
 * @param string $text Metin.
 * @return string[] Karakterler.
 */
function aktif_spor_demo_split( $text ) {
	$chars = preg_split( '//u', (string) $text, -1, PREG_SPLIT_NO_EMPTY );

	return is_array( $chars ) ? $chars : array();
}

/**
 * Onaltılık renk kodunu RGB dizisine çevirir.
 *
 * @param string $hex Renk kodu (#rrggbb).
 * @return int[] R, G, B değerleri.
 */
function aktif_spor_demo_color( $hex ) {
	$hex = ltrim( (string) $hex, '#' );

	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}

	return array(
		(int) hexdec( substr( $hex, 0, 2 ) ),
		(int) hexdec( substr( $hex, 2, 2 ) ),
		(int) hexdec( substr( $hex, 4, 2 ) ),
	);
}

/**
 * RGB dizisini ham piksel baytlarına çevirir.
 *
 * @param int[] $rgb R, G, B değerleri.
 * @return string Üç baytlık renk verisi.
 */
function aktif_spor_demo_color_bytes( $rgb ) {
	return chr( $rgb[0] ) . chr( $rgb[1] ) . chr( $rgb[2] );
}

/**
 * Dikey renk geçişli bir çizim yüzeyi oluşturur.
 *
 * @param int    $width  Genişlik (piksel).
 * @param int    $height Yükseklik (piksel).
 * @param string $top    Üst renk (#rrggbb).
 * @param string $bottom Alt renk (#rrggbb).
 * @return string[] Her satır için ham piksel verisi.
 */
function aktif_spor_demo_canvas_create( $width, $height, $top, $bottom ) {
	$top_rgb    = aktif_spor_demo_color( $top );
	$bottom_rgb = aktif_spor_demo_color( $bottom );
	$rows       = array();

	for ( $y = 0; $y < $height; $y++ ) {
		$ratio = $height > 1 ? $y / ( $height - 1 ) : 0;

		$rgb = array(
			(int) round( $top_rgb[0] + ( $bottom_rgb[0] - $top_rgb[0] ) * $ratio ),
			(int) round( $top_rgb[1] + ( $bottom_rgb[1] - $top_rgb[1] ) * $ratio ),
			(int) round( $top_rgb[2] + ( $bottom_rgb[2] - $top_rgb[2] ) * $ratio ),
		);

		$rows[] = str_repeat( aktif_spor_demo_color_bytes( $rgb ), $width );
	}

	return $rows;
}

/**
 * Çizim yüzeyine dikdörtgen doldurur.
 *
 * @param string[] $rows Çizim yüzeyi (referansla değiştirilir).
 * @param int      $x    Sol kenar.
 * @param int      $y    Üst kenar.
 * @param int      $w    Genişlik.
 * @param int      $h    Yükseklik.
 * @param int[]    $rgb  Renk.
 */
function aktif_spor_demo_canvas_fill( &$rows, $x, $y, $w, $h, $rgb ) {
	if ( $x < 0 || $w <= 0 || $h <= 0 ) {
		return;
	}

	$bytes = str_repeat( aktif_spor_demo_color_bytes( $rgb ), $w );
	$total = count( $rows );

	for ( $row = $y; $row < $y + $h; $row++ ) {
		if ( $row < 0 || $row >= $total ) {
			continue;
		}

		$rows[ $row ] = substr_replace( $rows[ $row ], $bytes, $x * 3, $w * 3 );
	}
}

/**
 * Metnin çizim yüzeyindeki genişliğini hesaplar.
 *
 * @param string $text  Metin.
 * @param int    $scale Piksel ölçeği.
 * @return int Genişlik (piksel).
 */
function aktif_spor_demo_text_width( $text, $scale ) {
	$length = count( aktif_spor_demo_split( $text ) );

	return $length > 0 ? ( $length * 6 - 1 ) * $scale : 0;
}

/**
 * Metni çizim yüzeyine yazar.
 *
 * @param string[] $rows  Çizim yüzeyi (referansla değiştirilir).
 * @param int      $x     Sol kenar.
 * @param int      $y     Üst kenar.
 * @param string   $text  Metin.
 * @param int      $scale Piksel ölçeği.
 * @param int[]    $rgb   Renk.
 */
function aktif_spor_demo_canvas_text( &$rows, $x, $y, $text, $scale, $rgb ) {
	$chars = aktif_spor_demo_split( $text );

	foreach ( $chars as $index => $char ) {
		$glyph = aktif_spor_demo_glyph( $char );

		foreach ( $glyph as $line_index => $line ) {
			$line_length = strlen( $line );

			for ( $column = 0; $column < $line_length; $column++ ) {
				if ( '#' !== $line[ $column ] ) {
					continue;
				}

				aktif_spor_demo_canvas_fill(
					$rows,
					$x + ( $index * 6 + $column ) * $scale,
					$y + $line_index * $scale,
					$scale,
					$scale,
					$rgb
				);
			}
		}
	}
}

/**
 * Çizim yüzeyini PNG baytlarına dönüştürür.
 *
 * @param string[] $rows   Her satır için ham piksel verisi.
 * @param int      $width  Genişlik (piksel).
 * @param int      $height Yükseklik (piksel).
 * @return string PNG dosyasının baytları.
 */
function aktif_spor_demo_png_encode( $rows, $width, $height ) {
	$raw = '';

	foreach ( $rows as $row ) {
		$raw .= "\x00" . $row; // Her satırın başına sıfır türü filtresi.
	}

	$png  = "\x89PNG\r\n\x1a\n";
	$png .= aktif_spor_demo_png_chunk( 'IHDR', pack( 'NNCCCCC', $width, $height, 8, 2, 0, 0, 0 ) );
	$png .= aktif_spor_demo_png_chunk( 'IDAT', gzcompress( $raw, 9 ) );
	$png .= aktif_spor_demo_png_chunk( 'IEND', '' );

	return $png;
}

/**
 * PNG veri bloğunu oluşturur.
 *
 * @param string $type Blok türü.
 * @param string $data Blok verisi.
 * @return string Blok baytları.
 */
function aktif_spor_demo_png_chunk( $type, $data ) {
	return pack( 'N', strlen( $data ) ) . $type . $data . pack( 'N', crc32( $type . $data ) );
}

/**
 * Antrenör demo görseli üretir.
 *
 * @param string $initials Baş harfler (ör. "AY").
 * @param string $name     Antrenör adı (büyük harf).
 * @return string PNG baytları.
 */
function aktif_spor_demo_trainer_image( $initials, $name ) {
	$width  = 640;
	$height = 800;

	$rows  = aktif_spor_demo_canvas_create( $width, $height, '#1D4ED8', '#0B1F45' );
	$white = array( 255, 255, 255 );
	$amber = array( 249, 115, 22 );

	aktif_spor_demo_canvas_fill( $rows, 0, 690, $width, 70, $amber );

	$initials_width = aktif_spor_demo_text_width( $initials, 14 );

	aktif_spor_demo_canvas_text(
		$rows,
		(int) floor( ( $width - $initials_width ) / 2 ),
		250,
		$initials,
		14,
		$white
	);

	$name_width = aktif_spor_demo_text_width( $name, 4 );

	aktif_spor_demo_canvas_text(
		$rows,
		(int) floor( ( $width - $name_width ) / 2 ),
		430,
		$name,
		4,
		$white
	);

	$caption = 'DEMO GÖRSELİ';

	$caption_width = aktif_spor_demo_text_width( $caption, 3 );

	aktif_spor_demo_canvas_text(
		$rows,
		(int) floor( ( $width - $caption_width ) / 2 ),
		710,
		$caption,
		3,
		array( 30, 20, 10 )
	);

	return aktif_spor_demo_png_encode( $rows, $width, $height );
}

/**
 * Salon demo görseli üretir.
 *
 * @param string $label   Salon başlığı (büyük harf).
 * @param int    $variant Renk varyantı (1, 2 veya 3).
 * @return string PNG baytları.
 */
function aktif_spor_demo_hall_image( $label, $variant = 1 ) {
	$width  = 1200;
	$height = 800;

	$tops = array(
		1 => '#0F766E',
		2 => '#1D4ED8',
		3 => '#7C3AED',
	);

	$top = isset( $tops[ $variant ] ) ? $tops[ $variant ] : $tops[1];

	$rows  = aktif_spor_demo_canvas_create( $width, $height, $top, '#0B1F45' );
	$white = array( 255, 255, 255 );
	$amber = array( 249, 115, 22 );

	aktif_spor_demo_canvas_fill( $rows, 0, 690, $width, 70, $amber );

	$label_width = aktif_spor_demo_text_width( $label, 7 );

	aktif_spor_demo_canvas_text(
		$rows,
		(int) floor( ( $width - $label_width ) / 2 ),
		300,
		$label,
		7,
		$white
	);

	$caption  = 'AKTİF SPOR';
	$subtitle = 'DEMO GÖRSELİ';

	$caption_width = aktif_spor_demo_text_width( $caption, 4 );

	aktif_spor_demo_canvas_text(
		$rows,
		(int) floor( ( $width - $caption_width ) / 2 ),
		430,
		$caption,
		4,
		$amber
	);

	$subtitle_width = aktif_spor_demo_text_width( $subtitle, 3 );

	aktif_spor_demo_canvas_text(
		$rows,
		(int) floor( ( $width - $subtitle_width ) / 2 ),
		710,
		$subtitle,
		3,
		array( 30, 20, 10 )
	);

	return aktif_spor_demo_png_encode( $rows, $width, $height );
}

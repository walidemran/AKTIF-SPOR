<?php
/**
 * Meta alanlarının tanımı, WordPress'e kaydı, temizlenmesi ve okunması.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Meta alanlarının tanımlarını döndürür.
 *
 * Tanım tek kaynaktır; REST kaydı, yönetim arayüzü ve okuma yardımcıları
 * bu diziden beslenir.
 *
 * @return array<string,array<string,mixed>> İçerik türü => alan tanımları.
 */
function aktif_spor_core_meta_fields() {
	$fields = array(
		'trainer' => array(
			'photo'        => array(
				'label'       => __( 'Antrenör Fotoğrafı', 'aktif-spor-core' ),
				'description' => __( 'Antrenör profilinde kullanılacak fotoğrafı medya kitaplığından seçin.', 'aktif-spor-core' ),
				'type'        => 'image',
				'rest_type'   => 'integer',
				'sanitize'    => 'aktif_spor_core_sanitize_image_id',
			),
			'expertise'    => array(
				'label'       => __( 'Uzmanlık Alanları', 'aktif-spor-core' ),
				'description' => __( 'Birden fazla uzmanlığı virgülle ayırarak yazın. Örnek: Basketbol, Voleybol', 'aktif-spor-core' ),
				'type'        => 'text',
				'rest_type'   => 'string',
				'sanitize'    => 'sanitize_text_field',
			),
			'resume'       => array(
				'label'       => __( 'Özgeçmiş', 'aktif-spor-core' ),
				'description' => __( 'Antrenörün eğitim ve deneyim bilgileri.', 'aktif-spor-core' ),
				'type'        => 'textarea',
				'rest_type'   => 'string',
				'sanitize'    => 'sanitize_textarea_field',
			),
			'certificates' => array(
				'label'       => __( 'Sertifikalar', 'aktif-spor-core' ),
				'description' => __( 'Her satıra bir sertifika yazın.', 'aktif-spor-core' ),
				'type'        => 'textarea',
				'rest_type'   => 'string',
				'sanitize'    => 'aktif_spor_core_sanitize_lines',
			),
			'gallery'      => array(
				'label'       => __( 'Fotoğraf Galerisi', 'aktif-spor-core' ),
				'description' => __( 'Antrenör galerisi için birden fazla fotoğraf ekleyin.', 'aktif-spor-core' ),
				'type'        => 'images',
				'rest_type'   => 'array',
				'sanitize'    => 'aktif_spor_core_sanitize_image_ids',
			),
			'schedule'     => array(
				'label'       => __( 'Çalışma Takvimi / Schedule', 'aktif-spor-core' ),
				'description' => __( 'Haftalık müsaitlik notları (örn. Pazartesi 09:00-18:00).', 'aktif-spor-core' ),
				'type'        => 'textarea',
				'rest_type'   => 'string',
				'sanitize'    => 'sanitize_textarea_field',
			),
		),
		'hall'     => array(
			'type'        => array(
				'label'       => __( 'Salon Türü', 'aktif-spor-core' ),
				'description' => __( 'Salonun kullanıldığı branş.', 'aktif-spor-core' ),
				'type'        => 'select',
				'rest_type'   => 'string',
				'sanitize'    => 'aktif_spor_core_sanitize_hall_type',
				'options'     => aktif_spor_core_hall_types(),
			),
			'capacity'    => array(
				'label'       => __( 'Kapasite', 'aktif-spor-core' ),
				'description' => __( 'Salonun aynı anda kullanabileceği kişi sayısı.', 'aktif-spor-core' ),
				'type'        => 'number',
				'rest_type'   => 'integer',
				'sanitize'    => 'absint',
			),
			'photos'      => array(
				'label'       => __( 'Salon Fotoğrafları', 'aktif-spor-core' ),
				'description' => __( 'Salonun fotoğraflarını medya kitaplığından ekleyin.', 'aktif-spor-core' ),
				'type'        => 'images',
				'rest_type'   => 'array',
				'sanitize'    => 'aktif_spor_core_sanitize_image_ids',
			),
			'schedule'    => array(
				'label'       => __( 'Müsaitlik Takvimi / Schedule', 'aktif-spor-core' ),
				'description' => __( 'Salonun haftalık açılış/müsaitlik notları.', 'aktif-spor-core' ),
				'type'        => 'textarea',
				'rest_type'   => 'string',
				'sanitize'    => 'sanitize_textarea_field',
			),
		),
		'package'  => array(
			'price'       => array(
				'label'       => __( 'Fiyat (TL)', 'aktif-spor-core' ),
				'description' => __( 'Paketin toplam ücreti.', 'aktif-spor-core' ),
				'type'        => 'number',
				'rest_type'   => 'number',
				'sanitize'    => 'aktif_spor_core_sanitize_price',
			),
			'sessions'    => array(
				'label'       => __( 'Seans Sayısı', 'aktif-spor-core' ),
				'description' => __( 'Pakete dâhil olan seans adedi.', 'aktif-spor-core' ),
				'type'        => 'number',
				'rest_type'   => 'integer',
				'sanitize'    => 'absint',
			),
			'description' => array(
				'label'       => __( 'Açıklama', 'aktif-spor-core' ),
				'description' => __( 'Paketin kısa tanımı.', 'aktif-spor-core' ),
				'type'        => 'textarea',
				'rest_type'   => 'string',
				'sanitize'    => 'sanitize_textarea_field',
			),
		),
	);

	/**
	 * Meta alanı tanımlarını filtreler.
	 *
	 * @param array<string,array<string,mixed>> $fields Alan tanımları.
	 */
	return apply_filters( 'aktif_spor_core_meta_fields', $fields );
}

/**
 * Belirli bir içerik türünün meta alanı tanımlarını döndürür.
 *
 * @param string $post_type İçerik türü.
 * @return array<string,array<string,mixed>> Alan tanımları.
 */
function aktif_spor_core_get_meta_fields( $post_type ) {
	$fields = aktif_spor_core_meta_fields();

	return isset( $fields[ $post_type ] ) ? $fields[ $post_type ] : array();
}

/**
 * Meta anahtarını üretir.
 *
 * @param string $post_type İçerik türü.
 * @param string $field     Alan adı.
 * @return string Meta anahtarı.
 */
function aktif_spor_core_meta_key( $post_type, $field ) {
	return 'aktif_spor_' . $post_type . '_' . $field;
}

/**
 * Meta alanlarını WordPress'e kaydeder (REST ve blok düzenleyici desteği).
 */
function aktif_spor_core_register_meta() {
	foreach ( aktif_spor_core_meta_fields() as $post_type => $fields ) {
		foreach ( $fields as $field => $definition ) {
			$args = array(
				'type'              => $definition['rest_type'],
				'label'             => $definition['label'],
				'description'       => $definition['description'],
				'single'            => true,
				'sanitize_callback' => $definition['sanitize'],
				'show_in_rest'      => true,
			);

			if ( 'array' === $definition['rest_type'] ) {
				$args['show_in_rest'] = array(
					'schema' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
				);
			}

			register_post_meta( $post_type, aktif_spor_core_meta_key( $post_type, $field ), $args );
		}
	}
}
add_action( 'init', 'aktif_spor_core_register_meta', 20 );

/**
 * Tek bir görsel kimliğini temizler.
 *
 * Yalnızca gerçekten bir görsel eki olan kimlikler kabul edilir.
 *
 * @param mixed $value Ham değer.
 * @return int Görsel kimliği (0 = yok).
 */
function aktif_spor_core_sanitize_image_id( $value ) {
	$value = absint( $value );

	if ( ! $value ) {
		return 0;
	}

	$attachment = get_post( $value );

	if ( ! $attachment || 'attachment' !== $attachment->post_type ) {
		return 0;
	}

	return str_starts_with( $attachment->post_mime_type, 'image/' ) ? $value : 0;
}

/**
 * Görsel kimlikleri listesini temizler.
 *
 * @param mixed $value Ham değer.
 * @return int[] Görsel kimlikleri.
 */
function aktif_spor_core_sanitize_image_ids( $value ) {
	if ( ! is_array( $value ) ) {
		$value = explode( ',', (string) $value );
	}

	$ids = array();

	foreach ( $value as $id ) {
		$id = aktif_spor_core_sanitize_image_id( $id );

		if ( $id && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}

	return $ids;
}

/**
 * Satır satır girilen metni temizler.
 *
 * @param mixed $value Ham değer.
 * @return string Temizlenmiş metin.
 */
function aktif_spor_core_sanitize_lines( $value ) {
	$value = sanitize_textarea_field( $value );
	$lines = array_filter( array_map( 'trim', explode( "\n", $value ) ), 'strlen' );

	return implode( "\n", $lines );
}

/**
 * Salon türü değerini temizler.
 *
 * @param mixed $value Ham değer.
 * @return string Geçerli salon türü anahtarı.
 */
function aktif_spor_core_sanitize_hall_type( $value ) {
	$value   = sanitize_key( $value );
	$options = array_keys( aktif_spor_core_hall_types() );

	return in_array( $value, $options, true ) ? $value : 'diger';
}

/**
 * Fiyat değerini temizler.
 *
 * @param mixed $value Ham değer.
 * @return float Fiyat.
 */
function aktif_spor_core_sanitize_price( $value ) {
	$value = str_replace( ',', '.', (string) $value );

	return round( max( 0, (float) $value ), 2 );
}

/**
 * Kullanılabilir salon türlerini döndürür.
 *
 * @return array<string,string> Tür anahtarı => etiket.
 */
function aktif_spor_core_hall_types() {
	$types = array(
		'basketbol'  => __( 'Basketbol', 'aktif-spor-core' ),
		'voleybol'   => __( 'Voleybol', 'aktif-spor-core' ),
		'cok_amacli' => __( 'Çok Amaçlı Salon', 'aktif-spor-core' ),
		'diger'      => __( 'Diğer', 'aktif-spor-core' ),
	);

	/**
	 * Salon türlerini filtreler.
	 *
	 * @param array<string,string> $types Tür anahtarı => etiket.
	 */
	return apply_filters( 'aktif_spor_core_hall_types', $types );
}

/**
 * Bir meta değerinin boş sayılıp sayılmayacağını belirler.
 *
 * @param mixed $value Meta değeri.
 * @return bool Değer boşsa true.
 */
function aktif_spor_core_is_empty_meta_value( $value ) {
	if ( is_array( $value ) ) {
		return array() === $value;
	}

	if ( is_string( $value ) ) {
		return '' === trim( $value );
	}

	if ( is_numeric( $value ) ) {
		return 0.0 === (float) $value;
	}

	return null === $value;
}

/**
 * Bir meta alanının değerini okur.
 *
 * @param int    $post_id   İçerik kimliği.
 * @param string $post_type İçerik türü.
 * @param string $field     Alan adı.
 * @param mixed  $default   Varsayılan değer.
 * @return mixed Alan değeri.
 */
function aktif_spor_core_get_meta_value( $post_id, $post_type, $field, $default = '' ) {
	$value = get_post_meta( $post_id, aktif_spor_core_meta_key( $post_type, $field ), true );

	if ( '' === $value || null === $value ) {
		return $default;
	}

	return $value;
}

/**
 * Antrenör fotoğrafının kimliğini döndürür.
 *
 * @param int $post_id Antrenör kimliği.
 * @return int Görsel kimliği.
 */
function aktif_spor_core_get_trainer_photo_id( $post_id ) {
	return (int) aktif_spor_core_get_meta_value( $post_id, 'trainer', 'photo', 0 );
}

/**
 * Antrenör uzmanlık alanlarını liste olarak döndürür.
 *
 * @param int $post_id Antrenör kimliği.
 * @return string[] Uzmanlık alanları.
 */
function aktif_spor_core_get_trainer_expertise( $post_id ) {
	$value = (string) aktif_spor_core_get_meta_value( $post_id, 'trainer', 'expertise', '' );

	return array_values( array_filter( array_map( 'trim', explode( ',', $value ) ), 'strlen' ) );
}

/**
 * Antrenör özgeçmişini döndürür.
 *
 * @param int $post_id Antrenör kimliği.
 * @return string Özgeçmiş metni.
 */
function aktif_spor_core_get_trainer_resume( $post_id ) {
	return (string) aktif_spor_core_get_meta_value( $post_id, 'trainer', 'resume', '' );
}

/**
 * Antrenör sertifikalarını liste olarak döndürür.
 *
 * @param int $post_id Antrenör kimliği.
 * @return string[] Sertifika adları.
 */
function aktif_spor_core_get_trainer_certificates( $post_id ) {
	$value = (string) aktif_spor_core_get_meta_value( $post_id, 'trainer', 'certificates', '' );

	return array_values( array_filter( array_map( 'trim', explode( "\n", $value ) ), 'strlen' ) );
}

/**
 * Salonun tür etiketini döndürür.
 *
 * @param int $post_id Salon kimliği.
 * @return string Tür etiketi.
 */
function aktif_spor_core_get_hall_type_label( $post_id ) {
	$types = aktif_spor_core_hall_types();
	$key   = (string) aktif_spor_core_get_meta_value( $post_id, 'hall', 'type', 'diger' );

	return isset( $types[ $key ] ) ? $types[ $key ] : $types['diger'];
}

/**
 * Salon kapasitesini döndürür.
 *
 * @param int $post_id Salon kimliği.
 * @return int Kapasite.
 */
function aktif_spor_core_get_hall_capacity( $post_id ) {
	return (int) aktif_spor_core_get_meta_value( $post_id, 'hall', 'capacity', 0 );
}

/**
 * Salon fotoğraflarının kimliklerini döndürür.
 *
 * @param int $post_id Salon kimliği.
 * @return int[] Görsel kimlikleri.
 */
function aktif_spor_core_get_hall_photos( $post_id ) {
	return aktif_spor_core_sanitize_image_ids( aktif_spor_core_get_meta_value( $post_id, 'hall', 'photos', array() ) );
}

/**
 * Paket fiyatını döndürür.
 *
 * @param int $post_id Paket kimliği.
 * @return float Fiyat.
 */
function aktif_spor_core_get_package_price( $post_id ) {
	return (float) aktif_spor_core_get_meta_value( $post_id, 'package', 'price', 0 );
}

/**
 * Paket seans sayısını döndürür.
 *
 * @param int $post_id Paket kimliği.
 * @return int Seans sayısı.
 */
function aktif_spor_core_get_package_sessions( $post_id ) {
	return (int) aktif_spor_core_get_meta_value( $post_id, 'package', 'sessions', 0 );
}

/**
 * Paket açıklamasını döndürür.
 *
 * @param int $post_id Paket kimliği.
 * @return string Açıklama.
 */
function aktif_spor_core_get_package_description( $post_id ) {
	return (string) aktif_spor_core_get_meta_value( $post_id, 'package', 'description', '' );
}

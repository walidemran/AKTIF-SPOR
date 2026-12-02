<?php
/**
 * Meta alanlarının yönetim arayüzü (meta kutuları) ve kaydetme işlemi.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Meta kutularını ekler.
 */
function aktif_spor_core_add_meta_boxes() {
	$titles = array(
		'trainer' => __( 'Antrenör Bilgileri', 'aktif-spor-core' ),
		'hall'    => __( 'Salon Bilgileri', 'aktif-spor-core' ),
		'package' => __( 'Paket Bilgileri', 'aktif-spor-core' ),
	);

	foreach ( array_keys( aktif_spor_core_meta_fields() ) as $post_type ) {
		if ( empty( $titles[ $post_type ] ) ) {
			continue;
		}

		add_meta_box(
			'aktif-spor-meta-' . $post_type,
			$titles[ $post_type ],
			'aktif_spor_core_render_meta_box',
			$post_type,
			'normal',
			'high'
		);
	}
}
add_action( 'add_meta_boxes', 'aktif_spor_core_add_meta_boxes' );

/**
 * Meta kutusu içeriğini oluşturur.
 *
 * @param WP_Post $post Düzenlenen içerik.
 */
function aktif_spor_core_render_meta_box( $post ) {
	$fields = aktif_spor_core_get_meta_fields( $post->post_type );

	if ( empty( $fields ) ) {
		return;
	}

	wp_nonce_field( 'aktif_spor_core_save_meta', 'aktif_spor_core_meta_nonce' );

	echo '<div class="aktif-spor-meta-fields">';

	foreach ( $fields as $field => $definition ) {
		$key   = aktif_spor_core_meta_key( $post->post_type, $field );
		$id    = 'aktif-spor-meta-' . $post->post_type . '-' . $field;
		$value = get_post_meta( $post->ID, $key, true );

		aktif_spor_core_render_meta_field( $definition, $id, $post->post_type, $field, $value );
	}

	echo '</div>';
}

/**
 * Tek bir meta alanının arayüzünü oluşturur.
 *
 * @param array<string,mixed> $definition Alan tanımı.
 * @param string              $id         Alan kimliği.
 * @param string              $post_type  İçerik türü.
 * @param string              $field      Alan adı.
 * @param mixed               $value      Mevcut değer.
 */
function aktif_spor_core_render_meta_field( $definition, $id, $post_type, $field, $value ) {
	$name       = 'aktif_spor_meta[' . $post_type . '][' . $field . ']';
	$field_type = $definition['type'];

	echo '<p class="aktif-spor-meta-field">';
	printf(
		'<label for="%1$s"><strong>%2$s</strong></label><br />',
		esc_attr( $id ),
		esc_html( $definition['label'] )
	);

	switch ( $field_type ) {
		case 'textarea':
			printf(
				'<textarea id="%1$s" name="%2$s" rows="5" class="widefat">%3$s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_textarea( $value )
			);
			break;

		case 'number':
			printf(
				'<input type="number" id="%1$s" name="%2$s" value="%3$s" min="0" step="%4$s" class="small-text" />',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value ),
				'number' === $definition['rest_type'] ? '0.01' : '1'
			);
			break;

		case 'select':
			printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );

			foreach ( $definition['options'] as $option_value => $option_label ) {
				printf(
					'<option value="%1$s"%2$s>%3$s</option>',
					esc_attr( $option_value ),
					selected( $value, $option_value, false ),
					esc_html( $option_label )
				);
			}

			echo '</select>';
			break;

		case 'image':
			aktif_spor_core_render_image_field( $id, $name, $value );
			break;

		case 'images':
			aktif_spor_core_render_images_field( $id, $name, $value );
			break;

		default:
			printf(
				'<input type="text" id="%1$s" name="%2$s" value="%3$s" class="widefat" />',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value )
			);
			break;
	}

	if ( ! empty( $definition['description'] ) ) {
		printf(
			'<span class="description">%s</span>',
			esc_html( $definition['description'] )
		);
	}

	echo '</p>';
}

/**
 * Tek görsel seçme alanının arayüzünü oluşturur.
 *
 * @param string $id    Alan kimliği.
 * @param string $name  Alan adı.
 * @param mixed  $value Mevcut görsel kimliği.
 */
function aktif_spor_core_render_image_field( $id, $name, $value ) {
	$value = aktif_spor_core_sanitize_image_id( $value );
	$url   = $value ? wp_get_attachment_image_url( $value, 'thumbnail' ) : '';

	printf(
		'<span class="aktif-spor-media" data-single="1">'
	);

	printf(
		'<input type="hidden" id="%1$s" name="%2$s" value="%3$s" />',
		esc_attr( $id ),
		esc_attr( $name ),
		esc_attr( $value )
	);

	printf(
		'<span class="aktif-spor-media-preview">%s</span>',
		$url ? sprintf( '<img src="%s" alt="" />', esc_url( $url ) ) : ''
	);

	printf(
		'<button type="button" class="button as-media-add">%s</button> ',
		esc_html__( 'Görsel Seç', 'aktif-spor-core' )
	);

	printf(
		'<button type="button" class="button-link as-media-remove"%1$s>%2$s</button>',
		$value ? '' : ' style="display:none;"',
		esc_html__( 'Görseli Kaldır', 'aktif-spor-core' )
	);

	echo '</span>';
}

/**
 * Çoklu görsel seçme alanının arayüzünü oluşturur.
 *
 * @param string $id    Alan kimliği.
 * @param string $name  Alan adı.
 * @param mixed  $value Mevcut görsel kimlikleri.
 */
function aktif_spor_core_render_images_field( $id, $name, $value ) {
	$ids = aktif_spor_core_sanitize_image_ids( $value );

	printf(
		'<span class="aktif-spor-media" data-multiple="1">'
	);

	printf(
		'<input type="hidden" id="%1$s" name="%2$s" value="%3$s" />',
		esc_attr( $id ),
		esc_attr( $name ),
		esc_attr( implode( ',', $ids ) )
	);

	echo '<span class="aktif-spor-media-preview">';

	foreach ( $ids as $image_id ) {
		$url = wp_get_attachment_image_url( $image_id, 'thumbnail' );

		if ( ! $url ) {
			continue;
		}

		printf(
			'<span class="aktif-spor-media-item" data-id="%1$s"><img src="%2$s" alt="" /><button type="button" class="as-media-remove-item" data-id="%1$s" aria-label="%3$s">&times;</button></span>',
			esc_attr( $image_id ),
			esc_url( $url ),
			esc_attr__( 'Görseli kaldır', 'aktif-spor-core' )
		);
	}

	echo '</span>';

	printf(
		'<button type="button" class="button as-media-add">%s</button>',
		esc_html__( 'Fotoğraf Ekle', 'aktif-spor-core' )
	);

	echo '</span>';
}

/**
 * Meta alanlarını kaydeder.
 *
 * @param int     $post_id İçerik kimliği.
 * @param WP_Post $post    İçerik.
 */
function aktif_spor_core_save_meta( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}

	$fields = aktif_spor_core_get_meta_fields( $post->post_type );

	if ( empty( $fields ) ) {
		return;
	}

	// Meta kutusu yalnızca düzenleyici formundan gelen isteklerde doğrulanır.
	if ( ! isset( $_POST['aktif_spor_core_meta_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['aktif_spor_core_meta_nonce'] ) );

	if ( ! wp_verify_nonce( $nonce, 'aktif_spor_core_save_meta' ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	foreach ( $fields as $field => $definition ) {
		if ( ! isset( $_POST['aktif_spor_meta'][ $post->post_type ][ $field ] ) ) {
			continue;
		}

		$raw = wp_unslash( $_POST['aktif_spor_meta'][ $post->post_type ][ $field ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- değer alanın kendi temizleyicisiyle doğrulanır.

		$sanitized = call_user_func( $definition['sanitize'], $raw );

		if ( aktif_spor_core_is_empty_meta_value( $sanitized ) ) {
			delete_post_meta( $post_id, aktif_spor_core_meta_key( $post->post_type, $field ) );
			continue;
		}

		// update_post_meta() değerin eğik çizgili (slashed) gelmesini bekler.
		update_post_meta( $post_id, aktif_spor_core_meta_key( $post->post_type, $field ), wp_slash( $sanitized ) );
	}
}
add_action( 'save_post', 'aktif_spor_core_save_meta', 10, 2 );

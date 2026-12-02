<?php
/**
 * Özel içerik türleri (trainer, hall, package) tanımlamaları.
 *
 * @package Aktif_Spor_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Doğrudan erişimi engelle.
}

/**
 * Kaydedilecek özel içerik türlerinin tanımlarını döndürür.
 *
 * @return array<string,array<string,mixed>> İçerik türü anahtarı => kayıt parametreleri.
 */
function aktif_spor_core_post_types() {
	$post_types = array(
		'trainer' => array(
			'labels'    => array(
				'name'                  => __( 'Antrenörler', 'aktif-spor-core' ),
				'singular_name'         => __( 'Antrenör', 'aktif-spor-core' ),
				'add_new'               => __( 'Yeni Antrenör', 'aktif-spor-core' ),
				'add_new_item'          => __( 'Yeni Antrenör Ekle', 'aktif-spor-core' ),
				'edit_item'             => __( 'Antrenörü Düzenle', 'aktif-spor-core' ),
				'new_item'              => __( 'Yeni Antrenör', 'aktif-spor-core' ),
				'view_item'             => __( 'Antrenörü Görüntüle', 'aktif-spor-core' ),
				'search_items'          => __( 'Antrenör Ara', 'aktif-spor-core' ),
				'not_found'             => __( 'Antrenör bulunamadı.', 'aktif-spor-core' ),
				'not_found_in_trash'    => __( 'Antrenör çöp kutusunda bulunamadı.', 'aktif-spor-core' ),
				'all_items'             => __( 'Tüm Antrenörler', 'aktif-spor-core' ),
				'menu_name'             => __( 'Antrenörler', 'aktif-spor-core' ),
				'featured_image'        => __( 'Antrenör Görseli', 'aktif-spor-core' ),
				'set_featured_image'    => __( 'Antrenör görselini ayarla', 'aktif-spor-core' ),
				'remove_featured_image' => __( 'Antrenör görselini kaldır', 'aktif-spor-core' ),
				'use_featured_image'    => __( 'Bu görseli antrenör görseli olarak kullan', 'aktif-spor-core' ),
				'item_published'        => __( 'Antrenör yayımlandı.', 'aktif-spor-core' ),
				'item_updated'          => __( 'Antrenör güncellendi.', 'aktif-spor-core' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'rest_base'     => 'trainers',
			'has_archive'   => true,
			'rewrite'       => array(
				'slug'       => 'antrenorler',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-groups',
			'menu_position' => 21,
			'supports'      => array( 'title', 'editor', 'excerpt', 'revisions', 'author', 'custom-fields', 'thumbnail', 'page-attributes' ),
		),
		'hall'     => array(
			'labels'    => array(
				'name'                  => __( 'Salonlar', 'aktif-spor-core' ),
				'singular_name'         => __( 'Salon', 'aktif-spor-core' ),
				'add_new'               => __( 'Yeni Salon', 'aktif-spor-core' ),
				'add_new_item'          => __( 'Yeni Salon Ekle', 'aktif-spor-core' ),
				'edit_item'             => __( 'Salonu Düzenle', 'aktif-spor-core' ),
				'new_item'              => __( 'Yeni Salon', 'aktif-spor-core' ),
				'view_item'             => __( 'Salonu Görüntüle', 'aktif-spor-core' ),
				'search_items'          => __( 'Salon Ara', 'aktif-spor-core' ),
				'not_found'             => __( 'Salon bulunamadı.', 'aktif-spor-core' ),
				'not_found_in_trash'    => __( 'Salon çöp kutusunda bulunamadı.', 'aktif-spor-core' ),
				'all_items'             => __( 'Tüm Salonlar', 'aktif-spor-core' ),
				'menu_name'             => __( 'Salonlar', 'aktif-spor-core' ),
				'featured_image'        => __( 'Salon Görseli', 'aktif-spor-core' ),
				'set_featured_image'    => __( 'Salon görselini ayarla', 'aktif-spor-core' ),
				'remove_featured_image' => __( 'Salon görselini kaldır', 'aktif-spor-core' ),
				'use_featured_image'    => __( 'Bu görseli salon görseli olarak kullan', 'aktif-spor-core' ),
				'item_published'        => __( 'Salon yayımlandı.', 'aktif-spor-core' ),
				'item_updated'          => __( 'Salon güncellendi.', 'aktif-spor-core' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'rest_base'     => 'halls',
			'has_archive'   => true,
			'rewrite'       => array(
				'slug'       => 'salonlar',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-building',
			'menu_position' => 22,
			'supports'      => array( 'title', 'editor', 'excerpt', 'revisions', 'author', 'custom-fields', 'thumbnail', 'page-attributes' ),
		),
		'package'  => array(
			'labels'    => array(
				'name'                  => __( 'Paketler', 'aktif-spor-core' ),
				'singular_name'         => __( 'Paket', 'aktif-spor-core' ),
				'add_new'               => __( 'Yeni Paket', 'aktif-spor-core' ),
				'add_new_item'          => __( 'Yeni Paket Ekle', 'aktif-spor-core' ),
				'edit_item'             => __( 'Paketi Düzenle', 'aktif-spor-core' ),
				'new_item'              => __( 'Yeni Paket', 'aktif-spor-core' ),
				'view_item'             => __( 'Paketi Görüntüle', 'aktif-spor-core' ),
				'search_items'          => __( 'Paket Ara', 'aktif-spor-core' ),
				'not_found'             => __( 'Paket bulunamadı.', 'aktif-spor-core' ),
				'not_found_in_trash'    => __( 'Paket çöp kutusunda bulunamadı.', 'aktif-spor-core' ),
				'all_items'             => __( 'Tüm Paketler', 'aktif-spor-core' ),
				'menu_name'             => __( 'Paketler', 'aktif-spor-core' ),
				'featured_image'        => __( 'Paket Görseli', 'aktif-spor-core' ),
				'set_featured_image'    => __( 'Paket görselini ayarla', 'aktif-spor-core' ),
				'remove_featured_image' => __( 'Paket görselini kaldır', 'aktif-spor-core' ),
				'use_featured_image'    => __( 'Bu görseli paket görseli olarak kullan', 'aktif-spor-core' ),
				'item_published'        => __( 'Paket yayımlandı.', 'aktif-spor-core' ),
				'item_updated'          => __( 'Paket güncellendi.', 'aktif-spor-core' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'rest_base'     => 'packages',
			'has_archive'   => true,
			'rewrite'       => array(
				'slug'       => 'paketler',
				'with_front' => false,
			),
			'menu_icon'     => 'dashicons-tickets-alt',
			'menu_position' => 23,
			'supports'      => array( 'title', 'editor', 'excerpt', 'revisions', 'author', 'custom-fields', 'thumbnail', 'page-attributes' ),
		),
	);

	/**
	 * Özel içerik türlerini filtreler.
	 *
	 * @param array<string,array<string,mixed>> $post_types İçerik türü tanımları.
	 */
	return apply_filters( 'aktif_spor_core_post_types', $post_types );
}

/**
 * Özel içerik türlerini WordPress'e kaydeder.
 */
function aktif_spor_core_register_post_types() {
	foreach ( aktif_spor_core_post_types() as $post_type => $args ) {
		register_post_type( $post_type, $args );
	}
}
add_action( 'init', 'aktif_spor_core_register_post_types' );

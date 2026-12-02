/**
 * AKTİF SPOR — meta kutusu medya kitaplığı seçici.
 *
 * Tekli görsel alanlarında bir, çoklu görsel alanlarında birden fazla
 * görsel seçtirir ve seçilen kimlikleri gizli alana yazar.
 */
( function ( $ ) {
	'use strict';

	var strings = window.aktifSporMeta || {};

	/**
	 * Medya çerçevesini oluşturur.
	 *
	 * @param {boolean} multiple Çoklu seçim.
	 * @return {Object} wp.media karesi.
	 */
	function createFrame( multiple ) {
		return wp.media( {
			title: strings.frameTitle || 'Görsel Seç',
			button: { text: strings.frameButton || 'Bu görseli kullan' },
			library: { type: 'image' },
			multiple: multiple ? 'add' : false
		} );
	}

	/**
	 * Küçük görsel önizlemesi üretir.
	 *
	 * @param {Object} attachment Ek.
	 * @return {jQuery} Önizleme öğesi.
	 */
	function buildPreview( attachment ) {
		var url = attachment.get( 'url' );

		if ( attachment.get( 'sizes' ) && attachment.get( 'sizes' ).thumbnail ) {
			url = attachment.get( 'sizes' ).thumbnail.url;
		}

		return $( '<span class="aktif-spor-media-item"></span>' )
			.attr( 'data-id', attachment.get( 'id' ) )
			.append( $( '<img />' ).attr( 'src', url ).attr( 'alt', '' ) )
			.append(
				$( '<button type="button" class="as-media-remove-item"></button>' )
					.attr( 'data-id', attachment.get( 'id' ) )
					.text( '×' )
					.attr( 'aria-label', ( strings.removeLabel || 'Görseli kaldır' ).replace( '%s', attachment.get( 'id' ) ) )
			);
	}

	$( document ).on( 'click', '.as-media-add', function ( event ) {
		event.preventDefault();

		var $button = $( this );
		var $wrap = $button.closest( '.aktif-spor-media' );
		var multiple = '1' === $wrap.attr( 'data-multiple' );
		var frame = createFrame( multiple );

		frame.on( 'select', function () {
			var selection = frame.state().get( 'selection' );
			var $preview = $wrap.find( '.aktif-spor-media-preview' );

			if ( ! multiple ) {
				var attachment = selection.first();
				var url = attachment.get( 'url' );

				if ( attachment.get( 'sizes' ) && attachment.get( 'sizes' ).thumbnail ) {
					url = attachment.get( 'sizes' ).thumbnail.url;
				}

				$preview.empty().append( $( '<img />' ).attr( 'src', url ).attr( 'alt', '' ) );
				$wrap.find( 'input[type="hidden"]' ).val( attachment.get( 'id' ) );
				$wrap.find( '.as-media-remove' ).show();

				return;
			}

			selection.each( function ( index, attachment ) {
				if ( -1 === $preview.find( '[data-id="' + attachment.get( 'id' ) + '"]' ).length ) {
					$preview.append( buildPreview( attachment ) );
				}
			} );

			var ids = [];

			$preview.find( '.aktif-spor-media-item' ).each( function () {
				ids.push( $( this ).attr( 'data-id' ) );
			} );

			$wrap.find( 'input[type="hidden"]' ).val( ids.join( ',' ) );
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.as-media-remove', function ( event ) {
		event.preventDefault();

		var $wrap = $( this ).closest( '.aktif-spor-media' );

		$wrap.find( 'input[type="hidden"]' ).val( '' );
		$wrap.find( '.aktif-spor-media-preview' ).empty();
		$( this ).hide();
	} );

	$( document ).on( 'click', '.as-media-remove-item', function ( event ) {
		event.preventDefault();

		var $item = $( this ).closest( '.aktif-spor-media-item' );
		var $wrap = $item.closest( '.aktif-spor-media' );
		var ids = [];

		$item.remove();

		$wrap.find( '.aktif-spor-media-item' ).each( function () {
			ids.push( $( this ).attr( 'data-id' ) );
		} );

		$wrap.find( 'input[type="hidden"]' ).val( ids.join( ',' ) );
	} );
}( jQuery ) );

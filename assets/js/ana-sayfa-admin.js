/**
 * Ana Sayfa yönetim ekranı: bölüm sıralama, ekleme, kaldırma ve görsel seçimi.
 *
 * Betik çalışmazsa aynı düğmeler formu gönderir ve sunucu işlemi yapar.
 */
( function ( $ ) {
	'use strict';

	var kok = document.querySelector( '.qas-yonetim' );
	var liste = kok && kok.querySelector( '[data-qas-liste]' );
	if ( ! liste ) {
		return;
	}

	var form = liste.closest( 'form' );
	var metin = window.qrmsAnaSayfa || {};
	var duyuru = kok.querySelector( '[data-qas-duyuru]' );
	var bos = kok.querySelector( '[data-qas-bos]' );
	var secim = kok.querySelector( '[data-qas-yeni]' );
	var kirli = false;
	var sayac = 0;

	kok.classList.add( 'qas-js' );

	function ogeler() {
		return Array.prototype.slice.call( liste.querySelectorAll( '[data-qas-oge]' ) );
	}

	function yaz( kalip, ad, sira ) {
		duyuru.textContent = String( kalip || '' ).replace( '%1$s', ad ).replace( '%s', ad ).replace( '%2$d', sira );
	}

	function degisti() {
		kirli = true;
		bos.hidden = ogeler().length > 0;

		// Serbest bölüm dışındakiler sayfada bir kez bulunur.
		var var_ = ogeler().map( function ( oge ) {
			return oge.dataset.tip;
		} );
		Array.prototype.forEach.call( secim.options, function ( o ) {
			o.disabled = 'serbest' !== o.value && var_.indexOf( o.value ) > -1;
		} );
		if ( secim.selectedOptions[ 0 ] && secim.selectedOptions[ 0 ].disabled ) {
			var uygun = secim.querySelector( 'option:not([disabled])' );
			secim.value = uygun ? uygun.value : '';
		}
	}

	function alanlariKur( kapsam ) {
		$( kapsam ).find( '.qas-renk' ).wpColorPicker( {
			change: function () {
				kirli = true;
			},
			clear: function () {
				kirli = true;
			}
		} );
		Array.prototype.forEach.call( kapsam.querySelectorAll( '[data-qas-gorsel]' ), gorselKur );
	}

	function gorselKur( alan ) {
		var kimlik = alan.querySelector( '[data-qas-gorsel-id]' );
		var resim = alan.querySelector( '[data-qas-onizleme]' );
		var sec = alan.querySelector( '[data-qas-gorsel-sec]' );
		var sil = alan.querySelector( '[data-qas-gorsel-sil]' );
		var cerceve;

		if ( ! window.wp || ! wp.media ) {
			return;
		}

		sec.hidden = false;
		sil.hidden = ! kimlik.value;

		sec.addEventListener( 'click', function () {
			if ( ! cerceve ) {
				cerceve = wp.media( { title: metin.gorselSec, button: { text: metin.kullan }, library: { type: 'image' }, multiple: false } );
				cerceve.on( 'select', function () {
					var ek = cerceve.state().get( 'selection' ).first().toJSON();
					kimlik.value = ek.id;
					resim.src = ek.sizes && ek.sizes.thumbnail ? ek.sizes.thumbnail.url : ek.url;
					resim.hidden = false;
					sil.hidden = false;
					kirli = true;
				} );
			}
			cerceve.open();
		} );

		sil.addEventListener( 'click', function () {
			kimlik.value = '';
			resim.hidden = true;
			sil.hidden = true;
			kirli = true;
			sec.focus();
		} );
	}

	function tasi( oge, yon, dugme ) {
		var komsu = yon < 0 ? oge.previousElementSibling : oge.nextElementSibling;
		if ( ! komsu ) {
			return;
		}
		liste.insertBefore( yon < 0 ? oge : komsu, yon < 0 ? komsu : oge );
		dugme.focus();
		degisti();
		yaz( metin.tasindi, oge.dataset.ad, ogeler().indexOf( oge ) + 1 );
	}

	function ekle() {
		var sablon = kok.querySelector( 'template[data-qas-sablon="' + secim.value + '"]' );
		if ( ! sablon ) {
			return;
		}
		if ( ogeler().length >= metin.enCok ) {
			duyuru.textContent = metin.enCokUyari;
			return;
		}

		// Kimlik yalnız bu form için benzersiz olmalı; serbest olmayan tipler tekildir.
		sayac++;
		var id = 'serbest' === secim.value ? 's' + Date.now().toString( 36 ) + sayac : secim.value;
		var kutu = document.createElement( 'ol' );
		kutu.innerHTML = sablon.innerHTML.split( '__ID__' ).join( id );
		var oge = kutu.querySelector( '[data-qas-oge]' );

		liste.appendChild( oge );
		alanlariKur( oge );
		degisti();
		yaz( metin.eklendi, oge.dataset.ad );
		oge.querySelector( 'summary' ).focus();
	}

	liste.addEventListener( 'click', function ( e ) {
		var ok = e.target.closest( '[data-qas-yon]' );
		var sil = e.target.closest( '[data-qas-sil]' );
		var oge = e.target.closest( '[data-qas-oge]' );

		if ( ok ) {
			e.preventDefault();
			tasi( oge, parseInt( ok.dataset.qasYon, 10 ), ok );
		} else if ( sil ) {
			e.preventDefault();
			oge.remove();
			degisti();
			yaz( metin.kaldirildi, oge.dataset.ad );
			secim.focus();
		}
	} );

	kok.querySelector( '[data-qas-ekle]' ).addEventListener( 'click', function ( e ) {
		e.preventDefault();
		ekle();
	} );

	$( liste ).sortable( {
		axis: 'y',
		handle: '[data-qas-tut]',
		items: '> [data-qas-oge]',
		placeholder: 'qas-yer',
		forcePlaceholderSize: true,
		update: function ( olay, ui ) {
			degisti();
			yaz( metin.tasindi, ui.item[ 0 ].dataset.ad, ogeler().indexOf( ui.item[ 0 ] ) + 1 );
		}
	} );

	alanlariKur( kok );

	form.addEventListener( 'input', function () {
		kirli = true;
	} );
	form.addEventListener( 'submit', function () {
		kirli = false;
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( kirli ) {
			e.preventDefault();
			e.returnValue = '';
		}
	} );
}( jQuery ) );

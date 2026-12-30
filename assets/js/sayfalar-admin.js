/** Sayfalar ekranı: görsel seçimi ve satır ekle/kaldır. */
( function () {
	'use strict';

	var sayac = Date.now();

	function yaz( kap, gorseller ) {
		var onizleme = kap.querySelector( '.qsf-onizleme' );
		onizleme.textContent = '';
		gorseller.forEach( function ( g ) {
			var img = document.createElement( 'img' );
			img.src = ( g.sizes && g.sizes.thumbnail ? g.sizes.thumbnail : g ).url;
			img.alt = '';
			onizleme.appendChild( img );
		} );
		kap.querySelector( 'input[type=hidden]' ).value = gorseller.map( function ( g ) {
			return g.id;
		} ).join( ',' );
	}

	document.addEventListener( 'click', function ( e ) {
		var d = e.target.closest( '[data-qsf-sec],[data-qsf-sil],[data-qsf-ekle],[data-qsf-cikar]' );
		if ( ! d ) {
			return;
		}
		e.preventDefault();

		var kap = d.closest( '[data-qsf-gorsel]' );
		if ( d.hasAttribute( 'data-qsf-sil' ) ) {
			yaz( kap, [] );
		} else if ( d.hasAttribute( 'data-qsf-sec' ) ) {
			var cok = 'cok' === kap.dataset.qsfGorsel;
			var cerceve = window.wp.media( { library: { type: 'image' }, multiple: cok ? 'add' : false } );
			cerceve.on( 'open', function () {
				kap.querySelector( 'input[type=hidden]' ).value.split( ',' ).filter( Boolean ).forEach( function ( id ) {
					var ek = window.wp.media.attachment( id );
					ek.fetch();
					cerceve.state().get( 'selection' ).add( ek );
				} );
			} );
			cerceve.on( 'select', function () {
				yaz( kap, cerceve.state().get( 'selection' ).toJSON() );
			} );
			cerceve.open();
		} else if ( d.hasAttribute( 'data-qsf-cikar' ) ) {
			d.closest( '.qsf-satir' ).remove();
		} else {
			var liste = d.closest( '[data-qsf-liste]' );
			var satirlar = liste.querySelector( '[data-qsf-satirlar]' );
			if ( satirlar.children.length < Number( liste.dataset.enCok ) ) {
				satirlar.insertAdjacentHTML( 'beforeend', liste.querySelector( 'template' ).innerHTML.replace( /__i__/g, String( ++sayac ) ) );
			}
		}
	} );
}() );

/**
 * Menüdeki bütün görünür metinlerin kontrastı (gerçek Chromium): yalnız menü/sayfa zemini
 * açıkken ve bütün zeminler açıkken. 4,5:1 (büyük yazıda 3:1) altında kalan listelenir.
 *
 * Çalıştırma: node tests/menu-okunurluk-tarama.mjs
 */
import { createRequire } from 'node:module';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const { chromium } = createRequire( import.meta.url )( 'playwright' );
const yol = ( y ) => fileURLToPath( new URL( '../' + y, import.meta.url ) );
const css = [ 'modules/restoran-menu/includes/frontend-slider.css', 'modules/restoran-menu/assets/css/rma-nav.css', 'modules/restoran-menu/assets/css/rma-frontend.css', 'modules/qr-chatbot/assets/css/sepet.css', 'modules/qr-paket-siparis/assets/css/onyuz.css', 'assets/css/ana-sayfa.css', 'modules/header-footer-builder/assets/css/tema.css' ]
	.map( ( y ) => readFileSync( yol( y ), 'utf8' ) ).join( '\n' );

const A = '#fcfaf5';
const AYARLAR = {
	'yalnız menü/sayfa zemini açık': { bg: A, page_bg: A },
	'bütün zeminler açık': { bg: A, page_bg: A, card: '#ffffff', toolbar_bg: A, modal_bg: '#ffffff' },
};

/* AJAX'la gelen parçalar: sınıflar trait-ajax.php, trait-frontend.php (render_card),
   class-porsiyon.php, class-ekstra.php, rma-frontend.js, sepet.js ve onyuz.js ile aynı. */
const kart = ( fiyat, ek = '', rozet = '' ) => `<div class="rma-card ${ ek }"><div class="rma-card-img-wrap is-placeholder"><div class="rma-card-badges">${ rozet }</div><span class="rma-img-placeholder"></span>${ ek ? '<span class="rma-tukendi-rozet">Tükendi</span>' : '' }</div><div class="rma-card-body"><h3 class="rma-card-title">Ürün adı</h3><p class="rma-card-desc">Kart açıklaması</p><div class="rma-card-footer"><div class="rma-card-price-group">${ fiyat }<span class="rma-card-prep">10 dk</span></div><span class="rma-card-arrow">›</span></div></div></div>`;
const rozetler = [ 'campaign', 'discount', 'new', 'popular', 'recommended' ].map( ( r ) => `<span class="rma-badge ${ r }">${ r }</span>` ).join( '' );
const DUZ = '<span class="rma-card-price">10 ₺</span>';
const MENU = `<div class="rma-section rma-suggestions-section"><h2 class="rma-section-title rma-suggestions-title">Öneriler</h2><div class="rma-grid">${ kart( DUZ, '', rozetler ) }${ kart( '<span class="rma-price-old">12 ₺</span><span class="rma-price-new rma-card-price">9 ₺</span>' ) }${ kart( '<span class="qmo-kombin-old-price">12 ₺</span> <span class="qmo-kombin-new-price">9 ₺</span>' ) }${ kart( DUZ, 'is-tukendi' ) }</div></div>
<div class="rma-section"><h2 class="rma-section-title">Çorbalar</h2></div>
<div class="rma-empty rma-empty-filtered"><p>Eşleşen yok</p><button class="rma-empty-reset">Temizle</button></div><div class="rma-empty">Ürün bulunamadı.</div>
<div class="rma-empty rma-empty-arama"><p class="rma-empty-arama__baslik">“<strong>x</strong>” bulunamadı</p><p class="rma-empty-arama__ipucu">İpucu</p><button class="rma-empty-reset rma-empty-arama-temizle">Aramayı temizle</button></div>`;
const ETIKET = [ 'rma-attr">Vegan', 'rma-attr rma-attr-tukendi">Tükendi', 'rma-attr rma-attr-servis">Servis dışı', 'rma-attr rma-attr-ozel" style="--rma-rozet-renk:#c9a84c">Özel', 'rma-attr rma-attr-ozel" style="--rma-rozet-renk:#8a2be2">Mor' ].map( ( e ) => `<span class="${ e }</span>` ).join( '' );
const PENCERE = `<div class="rma-modal-body"><h2 class="rma-modal-title">Pencere başlığı</h2><p class="rma-modal-tukendi">Tükendi</p><p class="rma-modal-servis rma-modal-servis-disi">Servis dışı</p><p class="rma-modal-servis">Servis saatleri</p>
<p class="rma-modal-price">10 ₺</p><p class="rma-modal-price"><span class="rma-price-old">12 ₺</span><span class="rma-price-new">9 ₺</span></p><p class="rma-modal-price"><span class="qmo-kombin-old-price">12 ₺</span> <span class="qmo-kombin-new-price">9 ₺</span></p>
<div class="rma-porsiyon"><div class="rma-secenek-baslik">Porsiyon</div><div class="rma-porsiyon-liste"><label class="rma-porsiyon-sec"><input type="radio" name="p" checked><span class="rma-porsiyon-ad">Tam (seçili)</span></label><label class="rma-porsiyon-sec"><input type="radio" name="p"><span class="rma-porsiyon-ad">Büyük</span><span class="rma-porsiyon-fark">+5 ₺</span></label></div></div>
<div class="rma-modal-desc"><p>Pencere açıklaması</p></div><div class="rma-attrs">${ ETIKET }</div>
<div class="rma-attrs rma-compliance-row"><span class="rma-compliance-tag meat">Yerli dana</span><span class="rma-compliance-tag warn">Alkol</span></div><div class="rma-modal-allergens"><strong>Alerjen Uyarısı:</strong><div class="rma-allergen-list"><span class="rma-allergen-tag">Süt</span></div></div>
<details class="rma-ekstra" open><summary class="rma-ekstra-baslik"><span>Ekstralar</span><span class="rma-ekstra-ok">›</span></summary><div class="rma-ekstra-govde"><div class="rma-ekstra-grup-ad">Soslar</div><label class="rma-ekstra-sec"><input type="checkbox"><span class="rma-ekstra-ad">Acı sos</span><span class="rma-ekstra-fiyat">+2 ₺</span></label></div></details>
<div class="qmo-md"><textarea class="qmo-not" placeholder="Not"></textarea><div class="qmo-md-row"><div class="qmo-st"><button>−</button><span>1</span><button>+</button></div><button class="qmo-add">+ Sepet</button></div></div>
<div class="qrms-ps-modal"><div class="qrms-ps-modal-satir"><div class="qrms-ps-adet"><button type="button" class="qrms-ps-ikon">−</button><span class="qrms-ps-adet-sayi">1</span></div><button type="button" class="qrms-ps-btn qrms-ps-btn-ana">Sepete ekle</button></div><label class="qrms-ps-etiket">Ürün notu</label><input type="text" class="qrms-ps-input" value="not"></div></div>`;
const NOT = '<p class="rma-qr-notice">Karekod notu</p><div class="rma-qr-notice rma-qr-notice-banner"><span>Karekod şeridi</span></div>';
const HAPLAR = '<button type="button" class="rma-chip"><span class="rma-chip-text">Vegan</span><span class="rma-chip-x">×</span></button><button type="button" class="rma-chip rma-chip-clear">Tümünü temizle</button>';
const NAV = '<button class="rma-nav-btn active">Çorbalar</button><button class="rma-nav-btn">Tatlılar</button><button class="rma-nav-btn rma-nav-btn-suggestions">Öneriler</button>';

/** Sayfada çalışır: [metin, sınıf, oran, eşik] listesi. */
function tara( [ menu, pencere, haplar, nav ] ) {
	const koy = ( s, h ) => { document.querySelector( s ).innerHTML = h; };
	koy( '#rma-content', menu ); koy( '.rma-modal-inner', pencere ); koy( '#rma-nav', nav ); koy( '#rma-active-chips', haplar );
	document.querySelector( '#rma-active-chips' ).hidden = false;
	document.querySelectorAll( '#rma-panel-sheet, #rma-modal' ).forEach( ( e ) => e.classList.add( 'open' ) );
	document.querySelector( '.rma-filter-card' ).classList.add( 'selected' );
	document.querySelector( '#rma-filter-badge' ).classList.add( 'visible', 'show' );
	const ikinci = document.querySelector( '.rma-filter-trigger' ).cloneNode( true );
	ikinci.classList.add( 'active', 'has-selection' );
	document.querySelector( '.rma-toolbar' ).append( ikinci );
	document.querySelector( '#rma-search' ).insertAdjacentHTML( 'afterend', '<input class="rma-search-input" value="çorba">' );
	document.querySelector( '#rma-cal-min' ).value = 5;

	const coz = ( s ) => { const m = s.match( /[\d.]+/g ).map( Number ), k = s.startsWith( 'color(' ) ? 255 : 1; return [ m[0] * k, m[1] * k, m[2] * k, m[3] ?? 1 ]; };
	const bin = ( u, a, o ) => [ 0, 1, 2 ].map( ( i ) => u[i] * o + a[i] * ( 1 - o ) );
	const isik = ( r ) => r.map( ( v ) => ( v /= 255 ) <= 0.03928 ? v / 12.92 : ( ( v + 0.055 ) / 1.055 ) ** 2.4 ).reduce( ( t, v, i ) => t + v * [ 0.2126, 0.7152, 0.0722 ][i], 0 );
	const oran = ( a, b ) => { a = isik( a ); b = isik( b ); return ( Math.max( a, b ) + 0.05 ) / ( Math.min( a, b ) + 0.05 ); };
	// Degradenin her durağı ayrı zemin adayıdır; en kötüsü sayılır.
	const olc = ( el, s ) => {
		const zincir = [];
		for ( let x = el; x; x = x.parentElement ) zincir.unshift( getComputedStyle( x ) );
		let adaylar = [ { b: [ 255, 255, 255 ], geri: [] } ];
		for ( const z of zincir ) {
			const duraklar = z.backgroundImage.includes( 'gradient' ) ? z.backgroundImage.match( /(rgba?|color)\([^()]*\)/g ) || [] : [];
			adaylar = adaylar.flatMap( ( a ) => {
				const geri = z.opacity < 1 ? [ ...a.geri, [ a.b, +z.opacity ] ] : a.geri;
				const c = coz( z.backgroundColor ), b = bin( c, a.b, c[3] );
				return duraklar.length ? duraklar.map( ( d ) => { const k = coz( d ); return { b: bin( k, b, k[3] ), geri }; } ) : [ { b, geri } ];
			} );
		}
		const renk = coz( s.color );
		return Math.min( ...adaylar.map( ( { b, geri } ) => {
			let y = bin( renk, b, renk[3] * ( s.yer ? +s.opacity : 1 ) );
			for ( const [ g, o ] of [ ...geri ].reverse() ) { y = bin( y, g, o ); b = bin( b, g, o ); }
			return oran( y, b );
		} ) );
	};
	const ekle = ( liste, el, metin, s ) => {
		const px = parseFloat( s.fontSize );
		liste.push( { metin, sinif: el.className || el.parentElement.className, oran: olc( el, s ), solgun: !! el.closest( '.is-tukendi' ), esik: px >= 24 || ( px >= 18.66 && s.fontWeight >= 700 ) ? 3 : 4.5 } );
	};
	const liste = [];
	// Tükendi kartındaki ok bilerek soluk bırakılan süstür (aria-hidden), ölçülmez.
	for ( const el of document.body.querySelectorAll( '*' ) ) {
		const s = getComputedStyle( el );
		if ( ! el.getClientRects().length || 'hidden' === s.visibility || el.closest( '.rma-sr-only, script, style, .is-tukendi .rma-card-arrow' ) ) continue;
		const metin = [ ...el.childNodes ].filter( ( n ) => 3 === n.nodeType ).map( ( n ) => n.data.trim() ).join( ' ' ).trim();
		if ( metin && ! ( '0' === s.opacity ) ) ekle( liste, el, metin, s );
		if ( el.matches( 'input:not([type=radio]):not([type=checkbox]), textarea' ) ) {
			if ( el.value ) ekle( liste, el, el.value, s );
			else if ( el.placeholder ) {
				const y = getComputedStyle( el, '::placeholder' );
				ekle( liste, el, el.placeholder + ' (ipucu)', { color: y.color, opacity: y.opacity, fontSize: y.fontSize, fontWeight: y.fontWeight, yer: true } );
			}
		}
	}
	return liste;
}

let hata = 0;
const tarayici = await chromium.launch();
await Promise.all( Object.entries( AYARLAR ).map( async ( [ ad, renk ] ) => {
	const cikti = execFileSync( 'php', [ yol( 'tests/menu-renk-cocuk.php' ), JSON.stringify( renk ), '{}', 'sayfa' ] ).toString().split( '@@@' ).pop();
	const d = JSON.parse( cikti );
	for ( const [ sayfa, govde ] of Object.entries( {
		'menü sayfası': `<body>${ d.sayfa }${ NOT }</body>`,
		'ana sayfa': `<body class="qrms-ana-sayfa"><section class="qas-bolum qas-bolum--menu"><div class="qas-ic">${ d.sayfa }</div></section></body>`,
	} ) ) {
		const p = await tarayici.newPage( { viewport: { width: 390, height: 844 } } );
		await p.route( 'http*://**', ( r ) => r.abort() );
		await p.setContent( `<!doctype html><html><head><style>${ css }</style><style>${ d.menu }${ d.ana_sayfa }*{transition:none!important;animation:none!important}</style></head>${ govde }</html>` );
		const liste = await p.evaluate( tara, [ MENU, PENCERE, HAPLAR, NAV ] );
		// Soluk (tükendi/servis dışı) kartta hazırlanma süresi: .72 × .7 opaklıkta siyah yazı bile 4,06'da kalır.
		const kalan = liste.filter( ( o ) => o.oran < ( o.solgun && 'rma-card-prep' === o.sinif ? 4 : o.esik ) );
		const tamam = liste.length > 90 && ! kalan.length;
		if ( ! tamam ) hata++;
		console.log( `  ${ tamam ? '✓' : '✗' } ${ sayfa }, ${ ad }: ${ liste.length } metin, ${ kalan.length } okunmuyor` );
		kalan.forEach( ( o ) => console.log( `      ${ o.oran.toFixed( 2 ) } < ${ o.esik }  .${ o.sinif }  "${ o.metin.slice( 0, 30 ) }"` ) );
		await p.close();
	}
} ) );
await tarayici.close();
process.exit( hata ? 1 : 0 );

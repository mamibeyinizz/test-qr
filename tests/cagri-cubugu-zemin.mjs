/**
 * Garson/hesap çubuğu açık sayfayı siyaha boyamaz; koyu sayfa ve <html> (iOS taşma
 * tuvali) ink kalır. Yasal metin kuralları Hello ve qrms-tema'da çalışır, başka
 * temada çalışmaz (gerçek Chromium).
 *
 * Çalıştırma: node tests/cagri-cubugu-zemin.mjs
 */
import { createRequire } from 'node:module';
import { readFileSync } from 'node:fs';

const { chromium } = createRequire( import.meta.url )( 'playwright' );
const oku = ( yol ) => readFileSync( new URL( '../modules/header-footer-builder/assets/' + yol, import.meta.url ), 'utf8' );
const [ css, temaCss, js ] = [ 'css/frontend.css', 'css/tema.css', 'js/frontend.js' ].map( oku );

const INK = 'rgb(10, 10, 12)', BEYAZ = 'rgb(255, 255, 255)', KOYU_YAZI = 'rgb(29, 28, 25)', ACIK_YAZI = 'rgb(245, 240, 232)';
const BUTON = '<div class="hfb-footer__call qmo-cagri-bar"></div>';
const UYARI = '<div class="hfb-footer__call hfb-footer__call--warn"></div>';
let hata = 0;
const esit = ( gelen, beklenen, mesaj ) => {
	const ok = gelen === beklenen;
	console.log( ( ok ? '  ✓ ' : '  ✗ ' ) + mesaj + ( ok ? '' : ` — beklenen ${ beklenen }, gelen ${ gelen }` ) );
	if ( ! ok ) hata++;
};

const tarayici = await chromium.launch();
async function olc( { stil = '', sinif = '', kap = 'page-content', cubuk = BUTON, tercih = '' } ) {
	const p = await tarayici.newPage( { viewport: { width: 390, height: 844 } } );
	p.on( 'pageerror', ( e ) => esit( e.message, '', 'sayfa hatası yok' ) );
	await p.route( 'http://zemin.test/', ( r ) => r.fulfill( { contentType: 'text/html; charset=utf-8', body: `<!doctype html><html><head><style>${ css }${ temaCss }</style><style>${ stil }</style>
<script>${ tercih ? `document.documentElement.setAttribute('data-qrms-tema','${ tercih }');localStorage.setItem('qrms_tema','${ tercih }')` : '' }</script></head><body class="${ sinif }">
<div class="hfb-header-wrap"><button class="hfb-tema-switch" role="switch" aria-checked="true"><span class="hfb-tema-switch__iz"></span></button></div>
<div class="${ kap }"><p id="p" style="color:#dddddd">a</p><div id="s" style="border-left:3px solid #ffffff">b</div><table><tr id="t" style="background:#1a1a1a"><td id="d" style="border:1px solid rgba(255,255,255,0.12)">c</td></tr></table></div>
<div class="hfb-footer-wrap"><div class="hfb-footer"></div><div class="hfb-footer__call-wrap">${ cubuk }</div></div><script>${ js }</script></body></html>` } ) );
	await p.goto( 'http://zemin.test/' );
	const oku = () => p.evaluate( () => {
		const g = ( e, k ) => getComputedStyle( e )[ k ], b = ( i ) => document.getElementById( i ), h = document.documentElement;
		return { html: g( h, 'backgroundColor' ), body: g( document.body, 'backgroundColor' ), yazi: g( document.body, 'color' ), eff: h.dataset.qrmsEff, tema: h.dataset.qrmsTema || '',
			p: g( b( 'p' ), 'color' ), s: g( b( 's' ), 'borderLeftColor' ), t: g( b( 't' ), 'backgroundColor' ), d: g( b( 'd' ), 'borderTopColor' ),
			anahtar: document.querySelector( '.hfb-tema-switch' ).getAttribute( 'aria-checked' ) };
	} );
	const once = await oku();
	await p.click( '.hfb-tema-switch' );
	const sonra = await oku();
	await p.close();
	return { ...once, sonra };
}

const HELLO = 'wp-theme-hello-elementor', QRMS = 'wp-theme-qrms-tema';
console.log( '\nÇağrı çubuğu ve sayfa zemini (Chromium)' );
for ( const [ ad, cubuk ] of [ [ 'butonlu', BUTON ], [ 'uyarılı', UYARI ] ] ) {
	const a = await olc( { stil: 'body{background:#fff}', cubuk } );
	esit( a.body, BEYAZ, `${ ad }: açık sayfa açık kalır` );
	esit( a.html, INK, `${ ad }: açık sayfada taşma tuvali ink` );
	const k = await olc( { stil: 'body{background:#101820}', cubuk } );
	esit( k.body + k.html, INK + INK, `${ ad }: koyu sayfada html ve body ink` );
}
let r = await olc( {} );
esit( r.body, BEYAZ, 'zemini saydam açık temada siyah görünmez' );
r = await olc( { stil: 'html{background:#222}' } );
esit( r.body, INK, 'zemini yalnız html\'de olan koyu tema koyu kalır' );
r = await olc( { stil: 'body{background:#fff}', sinif: HELLO + ' hfb-koyu-zemin' } );
esit( r.body, INK, 'Hello varsayılan beyazı koyu menü paletini izler' );
r = await olc( { stil: 'body{background:#101820}.elementor-kit-7{background:#fff}', sinif: HELLO + ' hfb-koyu-zemin elementor-kit-7' } );
esit( r.body, BEYAZ, 'Elementor kitinde seçilen beyaz zemin ezilmez' );

console.log( '\nYazı ve yasal metin' );
for ( const [ tema, kap ] of [ [ HELLO, 'page-content' ], [ QRMS, 'entry-content' ] ] ) {
	r = await olc( { stil: 'body{background:#fff}', sinif: tema, kap } );
	esit( [ r.yazi, r.p, r.s, r.t, r.d ].join( '|' ), [ KOYU_YAZI, KOYU_YAZI, KOYU_YAZI, 'rgba(0, 0, 0, 0.06)', 'rgba(0, 0, 0, 0.14)' ].join( '|' ), `${ tema }: açıkta yazı, çizgi, satır ve kenarlık okunur` );
	r = await olc( { stil: 'body{background:#101820}', sinif: tema, kap } );
	esit( [ r.yazi, r.p, r.t ].join( '|' ), [ ACIK_YAZI, 'rgb(221, 221, 221)', 'rgb(26, 26, 26)' ].join( '|' ), `${ tema }: koyuda yazı açık, satır içi renkler aynen` );
}
r = await olc( { stil: 'body{background:#fff;color:#123456}', sinif: 'wp-theme-baska', kap: 'entry-content page-content' } );
esit( [ r.yazi, r.p, r.s ].join( '|' ), 'rgb(18, 52, 86)|rgb(221, 221, 221)|rgb(255, 255, 255)', 'başka temaya yayılmaz' );

console.log( '\nBeyaz sayfada koyu menü paleti' );
const karisik = { stil: ':root{--rma-bg:#0a0a0a}body{background:#fff}', sinif: QRMS, kap: 'entry-content' };
r = await olc( karisik );
esit( [ r.eff, r.yazi, r.anahtar ].join( '|' ), `light|${ KOYU_YAZI }|true`, 'yazı sayfa zeminini, anahtar menüyü izler' );
esit( [ r.sonra.tema, r.sonra.anahtar ].join( '|' ), 'light|false', 'ilk tıklama menüyü de açığa alır' );
r = await olc( { ...karisik, tercih: 'dark' } );
esit( [ r.tema, r.eff, r.yazi ].join( '|' ), `dark|dark|${ ACIK_YAZI }`, 'kayıtlı koyu tercih bütün sayfada geçerli' );

await tarayici.close();
console.log( hata ? `\n${ hata } başarısız` : '\nTümü geçti' );
process.exit( hata ? 1 : 0 );

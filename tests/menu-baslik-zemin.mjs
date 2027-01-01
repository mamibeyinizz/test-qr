/**
 * Yalnız zemin renkleri açık seçilince kategori başlığı ana sayfada ve menü sayfasında
 * okunur; okunan renkler aynen kalır; tema anahtarı paleti ezmeyi sürdürür (gerçek Chromium).
 *
 * Çalıştırma: node tests/menu-baslik-zemin.mjs
 */
import { createRequire } from 'node:module';
import { readFileSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const { chromium } = createRequire( import.meta.url )( 'playwright' );
const yol = ( y ) => fileURLToPath( new URL( '../' + y, import.meta.url ) );
const css = [ 'modules/restoran-menu/assets/css/rma-frontend.css', 'assets/css/ana-sayfa.css', 'modules/header-footer-builder/assets/css/tema.css' ]
	.map( ( y ) => readFileSync( yol( y ), 'utf8' ) ).join( '\n' );

const ACIK = { bg: '#fcfaf5', page_bg: '#fcfaf5' };
const MENU = '<div class="rma-wrap"><div class="rma-content"><div class="rma-section"><h2 class="rma-section-title">Çorbalar</h2></div></div></div>';
const SAYFALAR = {
	'menü sayfası': `<body>${ MENU }</body>`,
	'ana sayfa': `<body class="qrms-ana-sayfa"><section class="qas-bolum qas-bolum--menu"><div class="qas-ic">${ MENU }</div></section></body>`,
};
// [ad, renkler, tema anahtarı, beklenen yazı]
const DURUMLAR = [
	[ 'yalnız zemin açık', ACIK, '', 'rgb(29, 28, 25)' ],
	[ 'varsayılan koyu', {}, '', 'rgb(245, 240, 232)' ],
	[ 'okunan seçim', { ...ACIK, section_title: '#8a2be2' }, '', 'rgb(138, 43, 226)' ],
	[ 'zemin açık + koyu anahtar', ACIK, 'dark', 'rgb(245, 240, 232)' ],
];

const isik = ( r ) => r.match( /[\d.]+/g ).slice( 0, 3 ).map( ( v ) => ( v /= 255 ) <= 0.03928 ? v / 12.92 : ( ( v + 0.055 ) / 1.055 ) ** 2.4 )
	.reduce( ( t, v, i ) => t + v * [ 0.2126, 0.7152, 0.0722 ][ i ], 0 );
let hata = 0;
const tarayici = await chromium.launch();
const p = await tarayici.newPage( { viewport: { width: 390, height: 844 } } );
for ( const [ ad, renk, tema, beklenen ] of DURUMLAR ) {
	const cikti = execFileSync( 'php', [ yol( 'tests/menu-renk-cocuk.php' ), JSON.stringify( renk ) ] ).toString().split( '@@@' ).pop();
	const { menu, ana_sayfa } = JSON.parse( cikti );
	for ( const [ sayfa, govde ] of Object.entries( SAYFALAR ) ) {
		await p.setContent( `<!doctype html><html${ tema ? ` data-qrms-tema="${ tema }"` : '' }><head><style>${ css }</style><style>${ menu }${ ana_sayfa }</style></head>${ govde }</html>` );
		const o = await p.evaluate( () => ( {
			yazi: getComputedStyle( document.querySelector( '.rma-section-title' ) ).color,
			zemin: getComputedStyle( document.querySelector( '.rma-wrap' ) ).backgroundColor,
		} ) );
		const [ a, b ] = [ isik( o.yazi ), isik( o.zemin ) ];
		const oran = ( Math.max( a, b ) + 0.05 ) / ( Math.min( a, b ) + 0.05 );
		const ok = o.yazi === beklenen && oran >= 3;
		if ( ! ok ) hata++;
		console.log( `  ${ ok ? '✓' : '✗' } ${ sayfa }, ${ ad }: ${ o.yazi } / ${ o.zemin } = ${ oran.toFixed( 2 ) }:1` );
	}
}
await tarayici.close();
process.exit( hata ? 1 : 0 );

<?php
/**
 * Çeviri adresleri: alt klasör kurulumunda yol bir kez yazılır, hreflang'e
 * izleme/oturum parametresi girmez, dil bağlantıları masa parametresini korur.
 *
 * Çalıştırma: php tests/ceviri-adres-test.php
 *
 * @package QR_Menu_Suite
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'RMA_CEVIRI_COOKIE', 'rma_lang' );

function add_action() {}
function add_filter() {}
function wp_unslash( $d ) { return $d; }
function sanitize_text_field( $d ) { return trim( (string) $d ); }
function esc_attr( $d ) { return $d; }
function esc_url( $d ) { return $d; }
function is_admin() { return false; }
function wp_doing_ajax() { return false; }
function is_feed() { return false; }
function is_robots() { return false; }
function is_404() { return false; }
function wp_parse_url( $url, $parca = -1 ) { return parse_url( $url, $parca ); }
function wp_parse_str( $metin, &$dizi ) { parse_str( $metin, $dizi ); }
function rma_ceviri_aktif_diller() { return array( 'tr', 'en' ); }

// Çekirdekteki gibi: site adresi + '/' + yol.
function home_url( $yol = '' ) {
	return $GLOBALS['site'] . ( '' !== $yol ? '/' . ltrim( $yol, '/' ) : '' );
}
function add_query_arg( $ad, $deger, $url ) {
	$parca = explode( '?', $url, 2 );
	parse_str( isset( $parca[1] ) ? $parca[1] : '', $sorgu );
	$sorgu[ $ad ] = $deger;
	$sorgu        = http_build_query( array_filter( $sorgu, static function ( $d ) { return false !== $d; } ) );
	return $parca[0] . ( '' !== $sorgu ? '?' . $sorgu : '' );
}
function remove_query_arg( $adlar, $url ) {
	foreach ( (array) $adlar as $ad ) {
		$url = add_query_arg( $ad, false, $url );
	}
	return $url;
}

$GLOBALS['wp'] = (object) array( 'public_query_vars' => array( 'p', 's', 'paged', 'page_id', 'rma_category' ) );

require __DIR__ . '/../modules/qr-ceviri/includes/dil.php';

$hata = 0;
$say  = 0;
function esit( $beklenen, $gelen, $mesaj ) {
	global $hata, $say;
	$say++;
	if ( $beklenen === $gelen ) {
		return;
	}
	$hata++;
	echo "  ✗ $mesaj\n      beklenen: $beklenen\n      gelen:    $gelen\n";
}

$kok = 'https://x.test';
$alt = 'https://x.test/sube';
foreach ( array(
	array( $kok, '/', 'https://x.test/', 'kök, ana sayfa' ),
	array( $kok, '/menu/?masa=m1', 'https://x.test/menu/?masa=m1', 'kök, sorgulu' ),
	array( $kok, '/sube/', 'https://x.test/sube/', 'kök kurulumda aynı adlı sayfa' ),
	array( $alt, '/sube/', 'https://x.test/sube/', 'alt klasör, ana sayfa' ),
	array( $alt, '/sube', 'https://x.test/sube/', 'alt klasör, eğik çizgisiz' ),
	array( $alt, '/sube?masa=m1', 'https://x.test/sube/?masa=m1', 'alt klasör, eğik çizgisiz sorgu' ),
	array( $alt, '/sube/menu/?masa=m1', 'https://x.test/sube/menu/?masa=m1', 'alt klasör, iç sayfa' ),
	array( $alt, '/sube/sube/', 'https://x.test/sube/sube/', 'klasörle aynı adlı sayfa' ),
	array( $alt, '/subeler/', 'https://x.test/sube/subeler/', 'yalnız önek benzer (vekil sunucu öneki silmiş)' ),
	array( 'https://x.test/a/b', '/a/b/menu/', 'https://x.test/a/b/menu/', 'iki düzeyli klasör' ),
) as $d ) {
	$GLOBALS['site']        = $d[0];
	$_SERVER['REQUEST_URI'] = $d[1];
	esit( $d[2], rma_ceviri_mevcut_url(), $d[3] );
}

$GLOBALS['site']        = $alt;
$_SERVER['REQUEST_URI'] = '/sube/menu/?masa=m1&_o=k3&utm_source=qr&fbclid=z&paged=2&rma_category=kahve&lang=en';
esit( 'https://x.test/sube/menu/?masa=m1&_o=k3&utm_source=qr&fbclid=z&paged=2&rma_category=kahve', rma_ceviri_dil_url( 'tr' ), 'dil bağlantısı masa ve oturumu korur (tr)' );
esit( 'https://x.test/sube/menu/?masa=m1&_o=k3&utm_source=qr&fbclid=z&paged=2&rma_category=kahve&lang=en', rma_ceviri_dil_url( 'en' ), 'dil bağlantısı masa ve oturumu korur (en)' );

ob_start();
rma_ceviri_hreflang_etiketleri();
$temel = 'https://x.test/sube/menu/?paged=2&rma_category=kahve';
esit(
	'<link rel="alternate" hreflang="tr" href="' . $temel . '" />' . "\n"
	. '<link rel="alternate" hreflang="en" href="' . $temel . '&lang=en" />' . "\n"
	. '<link rel="alternate" hreflang="x-default" href="' . $temel . '" />' . "\n",
	ob_get_clean(),
	'hreflang yalnız içerik parametrelerini taşır'
);

echo $hata ? "$hata / $say başarısız\n" : "Çeviri adresleri: $say doğrulama geçti\n";
exit( $hata ? 1 : 0 );

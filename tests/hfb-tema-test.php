<?php
/**
 * Otomatik header/footer'ın tema koşulu ('qrms_hfb_tema_uygun') ve Hello'nun
 * koyu zemin sınıfı.
 *
 * Çalıştırma: php tests/hfb-tema-test.php
 *
 * @package QR_Menu_Suite
 */

define( 'ABSPATH', __DIR__ . '/' );

$d = array();
function sifirla( $yeni = array() ) {
	global $d;
	$d = array_merge( array( 'tema' => 'hello-elementor', 'filtre' => null, 'admin' => false, 'mod' => '', 'hfe' => false, 'icerik' => '', 'renk' => array(), 'menu' => true ), $yeni );
}
function add_action() {}
function add_filter() {}
function apply_filters( $ad, $deger ) {
	global $d;
	return 'qrms_hfb_tema_uygun' === $ad && null !== $d['filtre'] ? $d['filtre'] : $deger;
}
function get_template() { return $GLOBALS['d']['tema']; }
function is_admin() { return $GLOBALS['d']['admin']; }
function is_singular() { return true; }
function get_post() { return (object) array( 'post_content' => $GLOBALS['d']['icerik'] ); }
function has_shortcode( $icerik, $kod ) { return false !== strpos( $icerik, '[' . $kod ); }
function hfe_header_enabled() { return $GLOBALS['d']['hfe']; }
function get_option() { return $GLOBALS['d']['renk']; }
function sanitize_hex_color( $r ) { return preg_match( '/^#([a-f0-9]{3}){1,2}$/i', $r ) ? $r : null; }
class QRMS_Ana_Sayfa {
	public static function mod() { return $GLOBALS['d']['mod']; }
	public static function modul_yuklu() { return $GLOBALS['d']['menu']; }
	public static function yazi_rengi( $z ) { return hexdec( substr( $z, 1, 2 ) ) > 120 ? '#1d1c19' : '#f5f0e8'; }
}

require __DIR__ . '/../modules/header-footer-builder/module.php';
require __DIR__ . '/../modules/header-footer-builder/includes/trait-frontend.php';
class Deneme { use QRMS_HFB_Frontend; }

$hata = 0;
$say  = 0;
function esit( $beklenen, $gelen, $mesaj ) {
	global $hata, $say;
	$say++;
	if ( $beklenen !== $gelen ) {
		$hata++;
		echo "  ✗ $mesaj\n";
	}
}

foreach ( array(
	array( true, array(), 'Hello: varsayılan açık' ),
	array( false, array( 'tema' => 'qrms-tema' ), 'qrms-tema: filtresiz kapalı' ),
	array( false, array( 'tema' => 'baska' ), 'başka tema: kapalı' ),
	array( true, array( 'tema' => 'qrms-tema', 'filtre' => true ), 'filtre başka temayı açar' ),
	array( false, array( 'filtre' => false ), 'filtre Hello\'yu kapatır' ),
	array( false, array( 'filtre' => true, 'admin' => true ), 'filtre yönetimi açmaz' ),
	array( false, array( 'filtre' => true, 'mod' => 'ana' ), 'filtre ana sayfa şablonunu açmaz' ),
	array( false, array( 'filtre' => true, 'hfe' => true ), 'filtre Ultimate Addons koşulunu ezmez' ),
	array( false, array( 'filtre' => true, 'icerik' => '[hfb_header]' ), 'filtre kısa kod koşulunu ezmez' ),
) as $s ) {
	sifirla( $s[1] );
	esit( $s[0], qrms_hfb_otomatik( 'header' ), $s[2] );
}

foreach ( array(
	array( true, array(), 'Hello, palet kaydedilmemiş (koyu varsayılan)' ),
	array( true, array( 'renk' => array( 'bg' => '#101010' ) ), 'Hello, koyu palet' ),
	array( false, array( 'renk' => array( 'bg' => '#f6f3ec' ) ), 'Hello, açık palet' ),
	array( false, array( 'renk' => array( 'bg' => '#101010', 'page_bg' => '#ffffff' ) ), 'seçilen sayfa zemini geçerli' ),
	array( false, array( 'menu' => false ), 'menü modülü kapalı' ),
	array( false, array( 'mod' => 'ana' ), 'ana sayfa kendi zeminini taşır' ),
	array( false, array( 'tema' => 'qrms-tema' ), 'qrms-tema kendi zeminini taşır' ),
	array( false, array( 'tema' => 'baska' ), 'başka tema' ),
) as $s ) {
	sifirla( $s[1] );
	esit( $s[0], in_array( 'hfb-koyu-zemin', ( new Deneme() )->koyu_zemin_sinifi( array() ), true ), 'koyu sınıfı: ' . $s[2] );
}

echo $hata ? "$hata / $say başarısız\n" : "HFB tema koşulu: $say doğrulama geçti\n";
exit( $hata ? 1 : 0 );

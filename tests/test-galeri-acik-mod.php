<?php
/**
 * Galeri: açık modda krem zeminde okunmayan panel renkleri ezilir.
 *
 * @package QR_Menu_Suite
 */

require_once QRMS_PLUGIN_DIR . 'modules/qr-galeri/class-qrmgm-gallery-manager.php';

/**
 * Verilen ayarlarla galeri ön yüz CSS'i.
 *
 * @param array $ayar Ayar ezmeleri.
 * @return string[] [ temel CSS, açık mod kuralı ('' olabilir) ].
 */
function qrms_galeri_css_parcalari( array $ayar ) {
	$sinif = new ReflectionClass( 'QRMenu_Gallery_Manager' );
	$nesne = $sinif->newInstanceWithoutConstructor();

	$varsayilan = $sinif->getMethod( 'default_settings' );
	$varsayilan->setAccessible( true );
	$uret = $sinif->getMethod( 'frontend_css' );
	$uret->setAccessible( true );

	$css = $uret->invoke( $nesne, array_merge( $varsayilan->invoke( $nesne ), $ayar ) );
	$yer = strpos( $css, 'html[data-qrms-eff="light"] .qrmgm-gallery' );

	return false === $yer ? array( $css, '' ) : array( substr( $css, 0, $yer ), trim( substr( $css, $yer ) ) );
}

qrms_test(
	'galeri: açık modda açık renkli başlık/açıklama ezilir, koyu zemin kuralı değişmez',
	function () {
		list( $temel, $acik ) = qrms_galeri_css_parcalari(
			array(
				'title_color' => '#FFFFFF',
				'desc_color'  => '#D9D2C5',
			)
		);

		qrms_assert_contains( '--qrmgm-title-color:#FFFFFF;', $temel, 'panel başlık rengi aynen' );
		qrms_assert_contains( '--qrmgm-desc-color:#D9D2C5;', $temel, 'panel açıklama rengi aynen' );
		qrms_assert_contains( '--qrmgm-title-color:#1c1a16;', $acik, 'açık modda koyu başlık' );
		qrms_assert_contains( '--qrmgm-desc-color:#6a645a;', $acik, 'açık modda koyu açıklama' );
		qrms_assert_contains( 'html[data-qrms-tema="light"] .qrmgm-gallery{', $acik, 'betikten önce de geçerli' );
	}
);

qrms_test(
	'galeri: kremde okunan panel renkleri açık modda korunur',
	function () {
		list( , $acik ) = qrms_galeri_css_parcalari( array() ); // #0F172A / #475569.

		qrms_assert_false( false !== strpos( $acik, '--qrmgm-title-color' ), 'başlık ezilmez' );
		qrms_assert_false( false !== strpos( $acik, '--qrmgm-desc-color' ), 'açıklama ezilmez' );
	}
);

qrms_test(
	'galeri: yarı saydam koyu filtre çubuğu açık modda opak olur, açık tema çubuğu değişmez',
	function () {
		list( $temel, $acik ) = qrms_galeri_css_parcalari( array() ); // champagne.
		qrms_assert_contains( '--qrmgm-nav-bg:rgba(12,11,9,0.55);', $temel, 'koyu zeminde saydam kalır' );
		qrms_assert_contains( '--qrmgm-nav-bg:rgba(12,11,9,1);', $acik, 'açık modda opak' );

		list( , $porselen ) = qrms_galeri_css_parcalari(
			array(
				'nav_bg'         => '#FBF8F1',
				'nav_bg_opacity' => 88,
				'nav_text'       => '#5A5147',
			)
		);
		qrms_assert_same( '', $porselen, 'okunan açık çubukta kural yok' );
	}
);

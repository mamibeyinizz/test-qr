<?php
/**
 * Galeri: bulunduğu zeminde okunmayan panel renkleri ezilir, okunanlar aynen kalır.
 *
 * @package QR_Menu_Suite
 */

require_once QRMS_PLUGIN_DIR . 'modules/qr-galeri/class-qrmgm-gallery-manager.php';

/**
 * Verilen ayarlarla galeri ön yüz CSS'i.
 *
 * @param array $ayar Ayar ezmeleri.
 * @return array{temel:string,light:string,dark:string} Mod kuralı yoksa ''.
 */
function qrms_galeri_css_parcalari( array $ayar ) {
	$sinif = new ReflectionClass( 'QRMenu_Gallery_Manager' );
	$nesne = $sinif->newInstanceWithoutConstructor();

	$varsayilan = $sinif->getMethod( 'default_settings' );
	$varsayilan->setAccessible( true );
	$uret = $sinif->getMethod( 'frontend_css' );
	$uret->setAccessible( true );

	$css = $uret->invoke( $nesne, array_merge( $varsayilan->invoke( $nesne ), $ayar ) );

	$parca = array( 'temel' => $css, 'light' => '', 'dark' => '' );
	foreach ( array( 'light', 'dark' ) as $mod ) {
		if ( preg_match( '/^html\[data-qrms-eff="' . $mod . '"\] \.qrmgm-gallery,html\[data-qrms-tema="' . $mod . '"\] \.qrmgm-gallery\{([^}]*)\}$/m', $css, $m ) ) {
			$parca[ $mod ] = $m[1];
			$parca['temel'] = str_replace( $m[0], '', $parca['temel'] );
		}
	}

	return $parca;
}

qrms_test(
	'galeri: varsayılan koyu başlık/açıklama yalnız koyu zeminde ezilir',
	function () {
		$p = qrms_galeri_css_parcalari( array() ); // #0F172A / #475569.

		qrms_assert_contains( '--qrmgm-title-color:#0F172A;', $p['temel'], 'kayıtlı başlık rengi aynen' );
		qrms_assert_contains( '--qrmgm-desc-color:#475569;', $p['temel'], 'kayıtlı açıklama rengi aynen' );
		qrms_assert_contains( '--qrmgm-title-color:#f5f0e8;', $p['dark'], 'koyu modda açık başlık' );
		qrms_assert_contains( '--qrmgm-desc-color:#9a958c;', $p['dark'], 'koyu modda açık açıklama' );
		qrms_assert_false( false !== strpos( $p['light'], '--qrmgm-title-color' ), 'kremde başlık ezilmez' );
		qrms_assert_false( false !== strpos( $p['light'], '--qrmgm-desc-color' ), 'kremde açıklama ezilmez' );
	}
);

qrms_test(
	'galeri: beyaz başlık/açıklama yalnız açık zeminde ezilir',
	function () {
		$p = qrms_galeri_css_parcalari(
			array(
				'title_color' => '#FFFFFF',
				'desc_color'  => '#D9D2C5',
			)
		);

		qrms_assert_contains( '--qrmgm-title-color:#FFFFFF;', $p['temel'], 'kayıtlı başlık rengi aynen' );
		qrms_assert_contains( '--qrmgm-desc-color:#D9D2C5;', $p['temel'], 'kayıtlı açıklama rengi aynen' );
		qrms_assert_contains( '--qrmgm-title-color:#1c1a16;', $p['light'], 'açık modda koyu başlık' );
		qrms_assert_contains( '--qrmgm-desc-color:#6a645a;', $p['light'], 'açık modda koyu açıklama' );
		qrms_assert_same( '', $p['dark'], 'koyu zeminde hiçbir kural yok' );
	}
);

qrms_test(
	'galeri: iki zeminde de okunan renk hiç ezilmez',
	function () {
		$p = qrms_galeri_css_parcalari( array( 'title_color' => '#A9822B' ) ); // kremde 3:1 üstü, koyuda da.

		qrms_assert_false( false !== strpos( $p['light'] . $p['dark'], '--qrmgm-title-color' ), 'altın başlık iki modda aynen' );
	}
);

qrms_test(
	'galeri: filtre çubuğu yalnız karışım okunmuyorsa opaklaşır',
	function () {
		$p = qrms_galeri_css_parcalari( array() ); // champagne: koyu çubuk.
		qrms_assert_contains( '--qrmgm-nav-bg:rgba(12,11,9,0.55);', $p['temel'], 'kayıtlı saydamlık aynen' );
		qrms_assert_contains( '--qrmgm-nav-bg:rgba(12,11,9,1);', $p['light'], 'kremde opak' );
		qrms_assert_false( false !== strpos( $p['dark'], '--qrmgm-nav-' ), 'koyu zeminde çubuk aynen' );

		$acik_cubuk = array(
			'nav_bg'         => '#FBF8F1',
			'nav_bg_opacity' => 88,
			'nav_text'       => '#5A5147',
		);
		$p = qrms_galeri_css_parcalari( $acik_cubuk ); // porselen.
		qrms_assert_false( false !== strpos( $p['light'] . $p['dark'], '--qrmgm-nav-' ), 'açık çubuk iki zeminde okunur' );

		$p = qrms_galeri_css_parcalari( array_merge( $acik_cubuk, array( 'nav_bg_opacity' => 10 ) ) );
		qrms_assert_contains( '--qrmgm-nav-bg:rgba(251,248,241,1);', $p['dark'], 'koyuda saydam açık çubuk opak olur' );
		qrms_assert_false( false !== strpos( $p['light'], '--qrmgm-nav-' ), 'kremde aynen' );
	}
);

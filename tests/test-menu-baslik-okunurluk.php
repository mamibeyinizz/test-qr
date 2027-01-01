<?php
/**
 * Menü metinleri kendi zemininde okunur; okunan seçimler aynen kalır (trait-okunurluk.php).
 *
 * @package QR_Menu_Suite
 */

/**
 * Ayarlarla üretilen menü CSS'i.
 *
 * @param array $renk rma_color_settings.
 * @param array $yazi rma_typo_settings.
 * @return string
 */
function qrms_menu_css( array $renk, array $yazi = array() ) {
	$komut = array_map( 'escapeshellarg', array( PHP_BINARY, __DIR__ . '/menu-renk-cocuk.php', (string) json_encode( $renk, JSON_FORCE_OBJECT ), (string) json_encode( $yazi, JSON_FORCE_OBJECT ) ) );
	$cikti = array();
	exec( implode( ' ', $komut ) . ' 2>&1', $cikti, $kod );
	qrms_assert_same( 0, $kod, 'alt süreç hatasız' );
	$parca = explode( '@@@', implode( "\n", $cikti ) );

	return (string) json_decode( (string) end( $parca ), true )['menu'];
}

/**
 * Bir değişkenin yüzeydeki geçerli değeri: yüzey kuralı, yoksa :root.
 *
 * @param string $css   Menü CSS'i.
 * @param string $ad    Değişken (--rma- öneksiz).
 * @param string $yuzey Yüzey seçicisi.
 * @return string Yoksa ''.
 */
function qrms_menu_renk( $css, $ad, $yuzey ) {
	if ( preg_match( '/html:not\(\[data-qrms-tema\]\) :is\([^{]*' . preg_quote( $yuzey, '/' ) . '[,)][^{]*\{([^}]*--rma-' . $ad . ':[^}]*)\}/', $css, $kural )
		&& preg_match( '/--rma-' . $ad . ':([^;}]+)/', $kural[1], $m ) ) {
		return $m[1];
	}

	return preg_match( '/:root\s*\{[^}]*--rma-' . $ad . ':\s*([^;]+);/', $css, $m ) ? $m[1] : '';
}

/** Kategori başlığı (rma-frontend.css'teki zincir). */
function qrms_menu_baslik_rengi( array $renk, array $yazi = array() ) {
	$css     = qrms_menu_css( $renk, $yazi );
	$section = qrms_menu_renk( $css, 'section-title', '.rma-content' );

	return array( 'section' => $section, 'gecerli' => $section ?: qrms_menu_renk( $css, 'heading-color', '.rma-content' ) );
}

qrms_test(
	'menü başlığı: yalnız zemin açılınca koyu yazıya döner',
	function () {
		foreach ( array( '#fcfaf5', '#ffffff', '#fff' ) as $zemin ) {
			$r = qrms_menu_baslik_rengi( array( 'bg' => $zemin, 'page_bg' => $zemin ) );
			qrms_assert_same( '#1d1c19', $r['gecerli'], $zemin );
		}
	}
);

qrms_test(
	'menü başlığı: okunmayan elle seçim de düzelir (iki yönde)',
	function () {
		qrms_assert_same( '#1d1c19', qrms_menu_baslik_rengi( array( 'bg' => '#ffffff', 'section_title' => '#eeeeee' ) )['gecerli'], 'açıkta açık' );
		qrms_assert_same( '#f5f0e8', qrms_menu_baslik_rengi( array( 'section_title' => '#222222' ) )['gecerli'], 'koyuda koyu' );
		qrms_assert_same( '#f5f0e8', qrms_menu_baslik_rengi( array(), array( 'heading_color' => '#222222' ) )['gecerli'], 'tipografi rengi' );
	}
);

qrms_test(
	'menü başlığı: okunan seçim aynen kalır',
	function () {
		$r = qrms_menu_baslik_rengi( array() );
		qrms_assert_same( '', $r['section'], 'varsayılanda yeni kural yok' );
		qrms_assert_same( '#f5f0e8', $r['gecerli'], 'varsayılan renk' );

		$r = qrms_menu_baslik_rengi( array( 'bg' => '#ffffff' ), array( 'heading_color' => '#8a2be2' ) );
		qrms_assert_same( '', $r['section'], 'tipografi rengi okunuyorsa kural yok' );
		qrms_assert_same( '#8a2be2', $r['gecerli'], 'tipografi rengi' );

		qrms_assert_same( '#2c3e50', qrms_menu_baslik_rengi( array( 'bg' => '#f4f7f6', 'section_title' => '#2c3e50' ) )['gecerli'], 'palet rengi' );
		// Sınırın hemen üstü (beyazda 3,03:1): büyük yazı için yeterli, dokunulmaz.
		qrms_assert_same( '#949494', qrms_menu_baslik_rengi( array( 'bg' => '#ffffff', 'section_title' => '#949494' ) )['gecerli'], 'sınır üstü' );
	}
);

qrms_test(
	'menü okunurluk: bütün renkler varsayılandaysa kural basılmaz',
	function () {
		qrms_assert_same( false, strpos( qrms_menu_css( array() ), 'data-qrms-tema' ), 'varsayılan' );
		qrms_assert_same( false, strpos( qrms_menu_css( array( 'bg' => '#0A0A0A', 'accent' => '#C9A84C' ) ), 'data-qrms-tema' ), 'büyük harfle kayıtlı varsayılan' );
	}
);

qrms_test(
	'menü okunurluk: yalnız menü zemini açıkken yazı yalnız o zeminde döner',
	function () {
		$css = qrms_menu_css( array( 'bg' => '#fcfaf5', 'page_bg' => '#fcfaf5' ) );
		foreach ( array( '.rma-content', '.rma-panel-sheet' ) as $y ) {
			qrms_assert_same( '#1d1c19', qrms_menu_renk( $css, 'text', $y ), $y );
		}
		foreach ( array( '.rma-toolbar', '.rma-nav', '.rma-card', '.rma-modal-box' ) as $y ) {
			qrms_assert_same( '#f5f0e8', qrms_menu_renk( $css, 'text', $y ), $y . ' koyu kaldı' );
		}
		qrms_assert_same( '#c9a84c', qrms_menu_renk( $css, 'price-color', '.rma-card' ), 'koyu kartta fiyat' );
		qrms_assert_same( true, '#c9a84c' !== qrms_menu_renk( $css, 'oneri-baslik', '.rma-content' ), 'Öneriler başlığı' );
	}
);

qrms_test(
	'menü okunurluk: bütün zeminler açıkken metinler döner, okunan seçimler kalır',
	function () {
		$acik = array( 'bg' => '#fcfaf5', 'page_bg' => '#fcfaf5', 'card' => '#ffffff', 'toolbar_bg' => '#fcfaf5', 'modal_bg' => '#ffffff' );
		$css  = qrms_menu_css( $acik );
		foreach ( array( array( 'text', '.rma-toolbar' ), array( 'body-color', '.rma-card' ), array( 'pencere-baslik', '.rma-modal-box' ) ) as $o ) {
			qrms_assert_same( '#1d1c19', qrms_menu_renk( $css, $o[0], $o[1] ), $o[1] );
		}
		qrms_assert_same( true, '#c9a84c' !== qrms_menu_renk( $css, 'price-color', '.rma-card' ), 'kart fiyatı' );
		qrms_assert_same( true, '' !== qrms_menu_renk( $css, 'pencere-fiyat', '.rma-modal-box' ), 'pencere fiyatı' );

		$css = qrms_menu_css(
			$acik + array( 'text' => '#2c3e50', 'accent' => '#5b2a86', 'desc' => '#555555' ),
			array( 'body_color' => '#8a2be2', 'price_color' => '#7a1f1f', 'heading_color' => '#2c3e50', 'desc_color' => '#555555' )
		);
		foreach ( array( 'text' => '#2c3e50', 'accent-text' => '#5b2a86', 'body-color' => '#8a2be2', 'price-color' => '#7a1f1f', 'desc' => '#555555' ) as $ad => $renk ) {
			qrms_assert_same( $renk, qrms_menu_renk( $css, $ad, '.rma-card' ), $ad . ' aynen' );
		}
	}
);

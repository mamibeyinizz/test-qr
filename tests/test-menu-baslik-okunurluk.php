<?php
/**
 * Kategori başlığı menü zemininde okunur; okunan seçimler aynen kalır.
 *
 * @package QR_Menu_Suite
 */

/**
 * Ayarlarla üretilen CSS'te başlığın geçerli rengi (rma-frontend.css'teki zincir).
 *
 * @param array $renk rma_color_settings.
 * @param array $yazi rma_typo_settings.
 * @return array{section:string,gecerli:string} section: --rma-section-title ya da ''.
 */
function qrms_menu_baslik_rengi( array $renk, array $yazi = array() ) {
	$komut = array_map( 'escapeshellarg', array( PHP_BINARY, __DIR__ . '/menu-renk-cocuk.php', (string) json_encode( $renk, JSON_FORCE_OBJECT ), (string) json_encode( $yazi, JSON_FORCE_OBJECT ) ) );
	$cikti = array();
	exec( implode( ' ', $komut ) . ' 2>&1', $cikti, $kod );
	qrms_assert_same( 0, $kod, 'alt süreç hatasız' );

	$parca = explode( '@@@', implode( "\n", $cikti ) );
	$css   = json_decode( (string) end( $parca ), true )['menu'];
	$oku   = function ( $ad ) use ( $css ) {
		return preg_match( '/--rma-' . $ad . ':\s*([^;]+);/', $css, $m ) ? $m[1] : '';
	};

	return array( 'section' => $oku( 'section-title' ), 'gecerli' => $oku( 'section-title' ) ?: $oku( 'heading-color' ) );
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

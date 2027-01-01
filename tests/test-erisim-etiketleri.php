<?php
/**
 * Galeri bağlantısının adı tekrarlanmaz; İletişim kartı başlık sırasını atlatmaz.
 *
 * @package QR_Menu_Suite
 */

require_once QRMS_PLUGIN_DIR . 'modules/qr-galeri/class-qrmgm-gallery-manager.php';

if ( ! defined( 'QRMGM_VERSION' ) ) {
	define( 'QRMGM_VERSION', 'test' );
}

/**
 * Tek görselli galeri bölümü çizer.
 *
 * @param string $alt  Görselin alt metni.
 * @param string $desc Açıklaması.
 * @return string
 */
function qrms_tek_gorselli_galeri( $alt, $desc ) {
	qrms_reset();
	$bolum               = new WP_Post();
	$bolum->ID           = 10;
	$bolum->post_title   = 'Mekân';
	$bolum->post_name    = 'mekan';
	$bolum->post_excerpt = '';
	$bolum->post_parent  = 10; // Taklit get_posts() iki sorguya da aynı kaydı döner.

	$GLOBALS['qrms_test']['posts'] = array( $bolum );
	update_post_meta( 10, '_qrmgm_attachment_id', 77 );
	update_post_meta( 10, '_qrmgm_alt', $alt );
	update_post_meta( 10, '_qrmgm_desc', $desc );

	$sinif = new ReflectionClass( 'QRMenu_Gallery_Manager' );

	return $sinif->newInstanceWithoutConstructor()->render_shortcode( array() );
}

qrms_test(
	'galeri: bağlantının adı alt metnidir, altyazı aynıysa yinelenmez',
	function () {
		$html = qrms_tek_gorselli_galeri( 'Bahçe', '' );
		preg_match( '/<a [^>]*qrmgm-lightbox-trigger[^>]*>/s', $html, $a );

		qrms_assert_false( false !== strpos( $a[0], 'aria-label' ), 'ayrı etiket yok' );
		qrms_assert_contains( 'alt="Bahçe"', $html, 'alt metni durur' );
		qrms_assert_contains( '<figcaption aria-hidden="true">Bahçe</figcaption>', $html, 'aynı altyazı görünür, okunmaz' );
		qrms_assert_contains( 'data-caption="Bahçe"', $html, 'büyütme penceresi altyazısı' );
	}
);

qrms_test(
	'galeri: farklı altyazı okunur; alt metni yoksa bağlantı adsız kalmaz',
	function () {
		$html = qrms_tek_gorselli_galeri( 'Bahçe', 'Yaz akşamı' );
		qrms_assert_contains( 'alt="Bahçe"', $html, 'alt' );
		qrms_assert_contains( '<figcaption>Yaz akşamı</figcaption>', $html, 'altyazı okunur' );

		$html = qrms_tek_gorselli_galeri( '', '' );
		qrms_assert_contains( 'alt="Mekân"', $html, 'bölüm adına düşer' );
		qrms_assert_false( false !== strpos( $html, '<figcaption' ), 'altyazı yok' );
	}
);

qrms_test(
	'İletişim kartı: h2 footer h3\'lerinden önce gelir ve görünmez',
	function () {
		$basildi = new ReflectionProperty( 'QRMS_Iletisim_Sayfasi', 'style_printed' );
		$basildi->setAccessible( true );
		$basildi->setValue( null, false );
		update_option( 'qrms_iletisim_options', array( 'phone' => '0850 346 6586' ) );

		$html = QRMS_Iletisim_Sayfasi::render_shortcode();
		qrms_assert_contains( '<h2 class="qrms-il__gizli">İletişim bilgileri</h2>', $html, 'h2' );
		qrms_assert_contains( '.qrms-il .qrms-il__gizli{border:0;clip-path:inset(50%)', $html, 'görsel olarak gizli' );
		qrms_assert_true( in_array( 'İletişim bilgileri', QRMS_Iletisim_Sayfasi::catalog_strings(), true ), 'çeviri kataloğunda' );
		delete_option( 'qrms_iletisim_options' );
	}
);

<?php
/**
 * Render anındaki varlık yedeği.
 *
 * Kısa kod sayfa içeriğinde bulunamazsa (tema şablonu, bileşen, başka
 * eklentinin alanı) varlıklar kısa kod basılırken kuyruğa alınır.
 *
 * Yükleyen: tests/test-suite.php — doğrudan çalıştırmayın.
 *
 * @package QR_Menu_Suite
 */

echo "\nRender anı varlık yedeği\n";

qrms_test(
	'render anı fallback\'leri duruyor',
	function () {
		$rma = file_get_contents( QRMS_PLUGIN_DIR . 'modules/restoran-menu/includes/trait-frontend.php' );
		qrms_assert_contains( 'enqueue_frontend_assets()', $rma, 'restoran-menu render-anı fallback hâlâ duruyor' );

		$hfb = file_get_contents( QRMS_PLUGIN_DIR . 'modules/header-footer-builder/includes/trait-frontend.php' );
		qrms_assert_contains( 'enqueue_frontend_styles()', $hfb, 'HFB render-anı fallback hâlâ duruyor' );

		$galeri = file_get_contents( QRMS_PLUGIN_DIR . 'modules/qr-galeri/includes/trait-frontend.php' );
		qrms_assert_contains( 'ensure_frontend_assets()', $galeri, 'qr-galeri render-anı fallback hâlâ duruyor' );
	}
);

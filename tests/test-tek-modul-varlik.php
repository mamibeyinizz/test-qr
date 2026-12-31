<?php
/**
 * Her modül TEK BAŞINA açıkken kayıtsız style/script bağımlılığı kalmamalı.
 *
 * WordPress böyle bir varlığı sessizce basmaz (rma-frontend.css'in kaybolması).
 *
 * @package QR_Menu_Suite
 */

qrms_test(
	'tek modül açıkken kayıtsız varlık bağımlılığı yok',
	function () {
		$beklenen = array(
			'restoran-menu'         => 'rma-style',
			'header-footer-builder' => 'hfb-frontend',
		);

		foreach ( qrms_all_modules() as $slug ) {
			if ( ! file_exists( QRMS_PLUGIN_DIR . 'modules/' . $slug . '/module.php' ) ) {
				continue;
			}

			$cikti = array();
			exec( escapeshellarg( PHP_BINARY ) . ' ' . escapeshellarg( __DIR__ . '/tek-modul-cocuk.php' ) . ' ' . escapeshellarg( $slug ) . ' 2>&1', $cikti, $kod );
			$sonuc = json_decode( (string) end( $cikti ), true );

			qrms_assert_same( 0, $kod, "$slug: alt süreç hatasız" );
			qrms_assert_same( array(), $sonuc['eksik'] ?? null, "$slug: kayıtsız bağımlılık" );

			if ( isset( $beklenen[ $slug ] ) ) {
				qrms_assert_true( in_array( $beklenen[ $slug ], $sonuc['kuyruk'] ?? array(), true ), "$slug: {$beklenen[$slug]} kuyrukta" );
			}
		}
	}
);

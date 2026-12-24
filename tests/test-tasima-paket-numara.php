<?php
/**
 * Taşıma: başka sitenin Paket Sipariş numarası alınmaz.
 */

require_once dirname( __DIR__ ) . '/includes/class-tasima.php';

qrms_test(
	'taşıma: başka siteden gelen Paket Sipariş kapalı ve kaynağın numarası olmadan aktarılır',
	function () {
		$temizle = new ReflectionMethod( 'QRMS_Tasima', 'paket_siparis_temizle' );
		$temizle->setAccessible( true );
		unset( $GLOBALS['qrms_test']['options']['qrms_paket_siparis'] );
		$paket = array( 'enabled' => true, 'wa_numara' => '905321111111' );

		$baska = $temizle->invoke( null, $paket, false );
		qrms_assert_same( array( '', false ), array( $baska['wa_numara'], $baska['enabled'] ), 'başka site' );
		$ayni = $temizle->invoke( null, $paket, true );
		qrms_assert_same( array( '905321111111', true ), array( $ayni['wa_numara'], $ayni['enabled'] ), 'aynı site' );
		qrms_assert_same( null, $temizle->invoke( null, 'metin', false ), 'bozuk değer yazılmaz' );
	}
);

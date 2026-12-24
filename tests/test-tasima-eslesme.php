<?php
/**
 * Taşıma: içe aktarma adımlarının (yazılar + son) kimlik ve ayar testleri.
 *
 * Yükleyen: tests/test-suite.php — doğrudan çalıştırmayın.
 *
 * @package QR_Menu_Suite
 */

require_once QRMS_PLUGIN_DIR . 'includes/class-ana-sayfa.php';
require_once QRMS_PLUGIN_DIR . 'includes/class-tasima.php';

if ( ! function_exists( 'flush_rewrite_rules' ) ) {
	function flush_rewrite_rules() {}
}

echo "\nTaşıma (içe aktarma adımları)\n";

/**
 * Paketteki tek yazı kaydı.
 *
 * @param int    $id    Kaynak kimliği.
 * @param string $tip   Yazı tipi.
 * @param string $ad    Başlık.
 * @param array  $meta  Meta (anahtar => değer listesi).
 * @return array
 */
function qrms_tasima_yazi( $id, $tip, $ad, array $meta = array() ) {
	return array(
		'id'       => $id,
		'tip'      => $tip,
		'durum'    => 'publish',
		'baslik'   => $ad,
		'slug'     => 'yazi-' . $id,
		'icerik'   => '',
		'ozet'     => '',
		'ust'      => 0,
		'sira'     => 0,
		'tarih'    => '2026-01-01 00:00:00',
		'meta'     => $meta,
		'terimler' => array(),
	);
}

/**
 * Yazı ve son adımlarını gerçek kodla çalıştırır.
 *
 * @param array  $yazilar    Paketteki yazılar.
 * @param array  $secenekler Paketteki ayarlar.
 * @param string $home       Kaynak site adresi.
 * @return array Son durum.
 */
function qrms_tasima_calistir( array $yazilar, array $secenekler = array(), $home = 'https://kaynak.test' ) {
	global $wpdb;
	$eski_wpdb = $wpdb;
	$wpdb      = new class() {
		public $posts = 'wp_posts';
		public function update() {
			return 1;
		}
	};

	$d = array(
		'paket'    => array(
			'kaynak'     => array( 'home' => $home, 'uploads' => $home . '/wp-content/uploads' ),
			'yazilar'    => $yazilar,
			'secenekler' => $secenekler,
			'ozel'       => array(),
			'masalar'    => array(),
		),
		'faz'      => 'yazilar',
		'imlec'    => 0,
		'harita'   => array( 'terim' => array(), 'yazi' => array(), 'ek' => array(), 'medya' => array() ),
		'uyarilar' => array(),
		'sayac'    => array( 'yeni' => 0, 'guncel' => 0, 'masa' => 0 ),
	);
	foreach ( array( 'faz_yazilar', 'faz_son' ) as $faz ) {
		$m = new ReflectionMethod( 'QRMS_Tasima', $faz );
		$m->setAccessible( true );
		$m->invokeArgs( null, array( &$d ) );
	}
	$wpdb = $eski_wpdb;

	return $d;
}

/**
 * Test sitesini boşaltır.
 *
 * @return void
 */
function qrms_tasima_hazirla() {
	$GLOBALS['qrms_test']['posts']        = array();
	$GLOBALS['qrms_test']['post_meta']    = array();
	$GLOBALS['qrms_test']['post_types']   = array();
	$GLOBALS['qrms_test']['next_post_id'] = 500;
	for ( $i = 500; $i < 510; $i++ ) {
		$GLOBALS['qrms_test']['post_types'][ $i ] = 'rma_menu_item';
	}
}

qrms_test(
	'slider: ürün kimlikleri eşlenir (ürün slayttan sonra gelse de), eşleşmeyen çıkar ve raporlanır',
	function () {
		qrms_tasima_hazirla();
		// Slayt (12) üründen (20, 21) önce işlenir: 500 = slayt, 501/502 = ürünler.
		$d = qrms_tasima_calistir(
			array(
				qrms_tasima_yazi( 12, 'qmo_slide', 'Şefin önerisi', array( '_qmo_slide_urun_1' => array( '21' ), '_qmo_slide_urun_2' => array( '99' ), '_qmo_slide_urun_4' => array( '20' ) ) ),
				qrms_tasima_yazi( 20, 'rma_menu_item', 'Çorba' ),
				qrms_tasima_yazi( 21, 'rma_menu_item', 'Pilav' ),
			)
		);
		$meta = $GLOBALS['qrms_test']['post_meta'][500];

		qrms_assert_same( array( 502, 501 ), array( $meta['_qmo_slide_urun_1'], $meta['_qmo_slide_urun_4'] ), 'yeni kimlikler, kutu sırası korunur' );
		qrms_assert_false( isset( $meta['_qmo_slide_urun_2'] ), 'eşleşmeyen ürün listede yok' );
		qrms_assert_same( 1, count( $d['uyarilar'] ), 'slayt başına tek uyarı' );
		qrms_assert_contains( '"Şefin önerisi" slaydından 1 ürün çıkarıldı', $d['uyarilar'][0], 'rapor: slayt ve sayı' );
		qrms_assert_contains( '99', $d['uyarilar'][0], 'rapor: kaynak ürün no' );
	}
);

qrms_test(
	'slider: ürün alanı olmayan eski paket hedefteki seçimi silmez',
	function () {
		qrms_tasima_hazirla();
		$GLOBALS['qrms_test']['posts']            = array( 77 ); // Hedefte aynı slayt var.
		$GLOBALS['qrms_test']['post_types'][77]   = 'qmo_slide';
		$GLOBALS['qrms_test']['post_meta'][77]    = array( '_qmo_slide_urun_1' => 505 );
		$d = qrms_tasima_calistir( array( qrms_tasima_yazi( 12, 'qmo_slide', 'Şefin önerisi' ) ) );
		qrms_assert_same( 505, $GLOBALS['qrms_test']['post_meta'][77]['_qmo_slide_urun_1'], 'seçim duruyor' );
		qrms_assert_same( array(), $d['uyarilar'], 'uyarı yok' );

		// `meta` alanı hiç yoksa da hata vermez.
		$y = qrms_tasima_yazi( 12, 'qmo_slide', 'Şefin önerisi' );
		unset( $y['meta'] );
		$d = qrms_tasima_calistir( array( $y ) );
		qrms_assert_same( 505, $GLOBALS['qrms_test']['post_meta'][77]['_qmo_slide_urun_1'], 'meta alanı olmayan paket' );
	}
);

qrms_test(
	'slider: menüsüz paket — aynı siteye geri yüklemede kimlik korunur, başka sitede ve ürün olmayan kayda bağlanmaz',
	function () {
		qrms_tasima_hazirla();
		$slayt = array( qrms_tasima_yazi( 12, 'qmo_slide', 'Slayt', array( '_qmo_slide_urun_1' => array( 505 ), '_qmo_slide_urun_2' => array( 900 ) ) ) );

		$d = qrms_tasima_calistir( $slayt, array(), untrailingslashit( home_url() ) );
		qrms_assert_same( 505, $GLOBALS['qrms_test']['post_meta'][500]['_qmo_slide_urun_1'], 'aynı site: ürün duruyor' );
		qrms_assert_false( isset( $GLOBALS['qrms_test']['post_meta'][500]['_qmo_slide_urun_2'] ), 'ürün olmayan kayıt çıkar' );

		qrms_tasima_hazirla();
		$d = qrms_tasima_calistir( $slayt );
		qrms_assert_false( isset( $GLOBALS['qrms_test']['post_meta'][500]['_qmo_slide_urun_1'] ), 'başka site: aynı numaralı ürüne bağlanmaz' );
		qrms_assert_contains( '505, 900', $d['uyarilar'][0], 'ikisi de raporda' );
	}
);

qrms_test(
	'iletişim bilgisi: pakete girer, içe aktarılırken ayar ekranının temizleme kurallarından geçer',
	function () {
		qrms_tasima_hazirla();
		$ad = 'qrms_iletisim_options';
		qrms_assert_true( QRMS_Tasima::secenek_izinli( $ad ), 'pakete girer' );

		$d = qrms_tasima_calistir(
			array(),
			array(
				$ad => array(
					'phone'     => '+90 212 555 00 00',
					'address'   => '<b>Moda Cad. No:1</b>',
					'lat'       => '41,0082',
					'lng'       => '999',
					'map_url'   => 'javascript:alert(1)',
					'intro'     => array( 'dizi' ),
					'map_embed' => 0,
					'yabanci'   => 'x',
				),
			)
		);
		$o = get_option( $ad );
		qrms_assert_same( '+90 212 555 00 00', $o['phone'], 'telefon gelir' );
		qrms_assert_same( 'Moda Cad. No:1', $o['address'], 'HTML temizlenir' );
		qrms_assert_same( array( '41.0082', '' ), array( $o['lat'], $o['lng'] ), 'koordinat kuralları' );
		qrms_assert_same( '', $o['map_url'], 'tehlikeli bağlantı reddedilir' );
		qrms_assert_same( '', $o['intro'], 'metin yerine dizi hata vermez' );
		qrms_assert_same( 0, $o['map_embed'], 'kapalı harita kapalı kalır' );
		qrms_assert_false( isset( $o['yabanci'] ), 'tanınmayan alan yazılmaz' );
		qrms_assert_same( 1, $d['sayac']['secenek'], 'sayaç' );

		qrms_tasima_calistir( array(), array( $ad => array( 'phone' => '1' ) ) );
		qrms_assert_same( 1, get_option( $ad )['map_embed'], 'kayıtta olmayan harita ayarı varsayılanla gelir (açık)' );
	}
);

qrms_test(
	'iletişim bilgisi: alanı içermeyen ya da bozuk paket mevcut değeri silmez',
	function () {
		qrms_tasima_hazirla();
		$ad     = 'qrms_iletisim_options';
		$mevcut = array( 'phone' => '0212 111 11 11', 'map_embed' => 0 );
		update_option( $ad, $mevcut );

		qrms_tasima_calistir( array(), array( 'blogname' => 'Yeni ad' ) );
		qrms_assert_same( $mevcut, get_option( $ad ), 'eski paket' );
		foreach ( array( 'metin', null, false ) as $bozuk ) {
			$d = qrms_tasima_calistir( array(), array( $ad => $bozuk ) );
			qrms_assert_same( $mevcut, get_option( $ad ), 'bozuk değer' );
		}
		qrms_assert_same( 0, $d['sayac']['secenek'], 'yazılmayan ayar sayılmaz' );
		unset( $GLOBALS['qrms_test']['options'][ $ad ], $GLOBALS['qrms_test']['options']['blogname'] );
	}
);

qrms_test(
	'kombin: ürünler eşlenir (kombin bileşenlerinden önce gelse de), eşleşmeyen alan boşalır ve raporlanır',
	function () {
		qrms_tasima_hazirla();
		$GLOBALS['qrms_test']['post_types'][504] = 'attachment';
		// Kombin (10) bileşenlerinden (20, 21) önce işlenir: 500/501 = kombinler, 502/503 = ürünler.
		$d = qrms_tasima_calistir(
			array(
				qrms_tasima_yazi( 10, 'rma_menu_item', 'Öğle menüsü', array( '_qmo_is_kombin' => array( '1' ), '_qmo_kombin_fiyat' => array( '250' ), '_qmo_kombin_urun_1' => array( '21' ), '_qmo_kombin_urun_2' => array( '20' ) ) ),
				qrms_tasima_yazi( 11, 'rma_menu_item', 'Eksik kombin', array( '_qmo_is_kombin' => array( '1' ), '_qmo_kombin_urun_1' => array( '20' ), '_qmo_kombin_urun_2' => array( '504' ) ) ),
				qrms_tasima_yazi( 20, 'rma_menu_item', 'Çorba' ),
				qrms_tasima_yazi( 21, 'rma_menu_item', 'Pilav' ),
			)
		);
		$tam   = $GLOBALS['qrms_test']['post_meta'][500];
		$eksik = $GLOBALS['qrms_test']['post_meta'][501];

		qrms_assert_same( array( 503, 502 ), array( $tam['_qmo_kombin_urun_1'], $tam['_qmo_kombin_urun_2'] ), 'yeni kimlikler, sıra korunur' );
		qrms_assert_same( array( '1', '250' ), array( $tam['_qmo_is_kombin'], $tam['_qmo_kombin_fiyat'] ), 'bayrak ve fiyat aynen' );
		qrms_assert_same( 502, $eksik['_qmo_kombin_urun_1'], 'eşleşen ürün kalır' );
		qrms_assert_false( isset( $eksik['_qmo_kombin_urun_2'] ), 'eşleşmeyen alan boş, eski kimlik kalmaz' );
		qrms_assert_same( 1, count( $d['uyarilar'] ), 'tek uyarı' );
		qrms_assert_contains( '"Eksik kombin" kombininden 1 ürün çıkarıldı', $d['uyarilar'][0], 'rapor' );
		qrms_assert_contains( '504', $d['uyarilar'][0], 'rapor: kaynak ürün no' );
	}
);

qrms_test(
	'kombin: alanı olmayan eski paket mevcut seçimi silmez; aynı siteye geri yüklemede kimlik korunur',
	function () {
		qrms_tasima_hazirla();
		$GLOBALS['qrms_test']['posts']         = array( 505 );
		$GLOBALS['qrms_test']['post_meta'][505] = array( '_qmo_kombin_urun_1' => 506 );
		qrms_tasima_calistir( array( qrms_tasima_yazi( 10, 'rma_menu_item', 'Kombin' ) ) );
		qrms_assert_same( 506, $GLOBALS['qrms_test']['post_meta'][505]['_qmo_kombin_urun_1'], 'seçim duruyor' );

		qrms_tasima_hazirla();
		$d = qrms_tasima_calistir( array( qrms_tasima_yazi( 10, 'rma_menu_item', 'Kombin', array( '_qmo_kombin_urun_1' => array( 506 ), '_qmo_kombin_urun_2' => array( 507 ) ) ) ), array(), untrailingslashit( home_url() ) );
		$m = $GLOBALS['qrms_test']['post_meta'][500];
		qrms_assert_same( array( 506, 507 ), array( $m['_qmo_kombin_urun_1'], $m['_qmo_kombin_urun_2'] ), 'aynı site: pakette olmayan bileşen korunur' );
		qrms_assert_same( array(), $d['uyarilar'], 'uyarı yok' );
	}
);

qrms_test(
	'Paket Sipariş ayarı modülün kuralından geçer; rapor numarayı kontrol ettirir',
	function () {
		qrms_tasima_hazirla();
		$ad = 'qrms_paket_siparis';
		unset( $GLOBALS['qrms_test']['options'][ $ad ] );
		qrms_assert_true( QRMS_Tasima::secenek_izinli( $ad ), 'pakete girer' );

		$d = qrms_tasima_calistir(
			array(),
			array( $ad => array( 'enabled' => true, 'wa_numara' => '0532 123 45 67', 'min_tutar' => '-5', 'kapali_davranis' => 'x', 'buton_metni' => '<b>Sipariş</b>', 'bilinmeyen' => 'x' ) ),
			untrailingslashit( home_url() )
		);
		$y = get_option( $ad );
		qrms_assert_same( array( '905321234567', true, 0.0, 'gizle', 'Sipariş' ), array( $y['wa_numara'], $y['enabled'], $y['min_tutar'], $y['kapali_davranis'], $y['buton_metni'] ), 'temizlenir' );
		qrms_assert_false( isset( $y['bilinmeyen'] ), 'tanınmayan alan düşer' );
		qrms_assert_same( array( 'nakit' => true, 'kart' => true, 'yemek_karti' => false ), $y['odeme'], 'eksik alan varsayılanla gelir' );
		qrms_assert_same( 1, count( $d['uyarilar'] ), 'tek hatırlatma' );
		qrms_assert_contains( 'WhatsApp numarasını kontrol edin', $d['uyarilar'][0], 'hatırlatma' );
		qrms_assert_contains( '905321234567', $d['uyarilar'][0], 'numara gösterilir' );
		unset( $GLOBALS['qrms_test']['options'][ $ad ] );
	}
);

qrms_test(
	'Paket Sipariş: eski, bozuk veya numarasız paket hedefteki numarayı silmez',
	function () {
		qrms_tasima_hazirla();
		$ad     = 'qrms_paket_siparis';
		$mevcut = array_merge( qrms_paket_siparis_varsayilan(), array( 'enabled' => true, 'wa_numara' => '905550000000' ) );
		update_option( $ad, $mevcut );

		$d = qrms_tasima_calistir( array(), array( 'blogname' => 'Yeni ad' ) );
		qrms_assert_same( $mevcut, get_option( $ad ), 'eski paket' );
		qrms_assert_false( false !== strpos( implode( ' ', $d['uyarilar'] ), 'Paket Sipariş' ), 'ayar gelmediyse Paket Sipariş hatırlatması yok' );
		qrms_tasima_calistir( array(), array( $ad => 'bozuk' ) );
		qrms_assert_same( $mevcut, get_option( $ad ), 'bozuk değer' );

		foreach ( array( '', 'abc' ) as $numara ) {
			qrms_tasima_calistir( array(), array( $ad => array( 'enabled' => false, 'wa_numara' => $numara, 'teslimat_notu' => 'Yeni not' ) ), untrailingslashit( home_url() ) );
			$y = get_option( $ad );
			qrms_assert_same( array( '905550000000', 'Yeni not' ), array( $y['wa_numara'], $y['teslimat_notu'] ), "numara korunur: '$numara'" );
		}
		unset( $GLOBALS['qrms_test']['options'][ $ad ], $GLOBALS['qrms_test']['options']['blogname'] );
	}
);

qrms_test(
	'Paket Sipariş: başka siteden gelen paket kapalı aktarılır, numarası alınmaz, rapor nedenini söyler',
	function () {
		$ad    = 'qrms_paket_siparis';
		$paket = array( $ad => array( 'enabled' => true, 'wa_numara' => '905321111111', 'teslimat_notu' => 'Kaynak notu' ) );

		qrms_tasima_hazirla();
		unset( $GLOBALS['qrms_test']['options'][ $ad ] );
		$d = qrms_tasima_calistir( array(), $paket );
		$y = get_option( $ad );
		qrms_assert_same( array( '', false, 'Kaynak notu' ), array( $y['wa_numara'], $y['enabled'], $y['teslimat_notu'] ), 'boş hedef' );
		qrms_assert_contains( 'başka bir siteden (https://kaynak.test)', $d['uyarilar'][0], 'neden' );
		qrms_assert_contains( 'kendi numaranızı girip açın', $d['uyarilar'][0], 'ne yapılacağı' );
		qrms_assert_false( false !== strpos( $d['uyarilar'][0], '905321111111' ), 'kaynak numarası raporda yok' );

		qrms_tasima_hazirla();
		update_option( $ad, array_merge( qrms_paket_siparis_varsayilan(), array( 'enabled' => true, 'wa_numara' => '905550000000' ) ) );
		$d = qrms_tasima_calistir( array(), $paket );
		$y = get_option( $ad );
		qrms_assert_same( array( '905550000000', false ), array( $y['wa_numara'], $y['enabled'] ), 'hedef numara korunur, kapalı' );
		qrms_assert_contains( 'numara korundu: 905550000000', $d['uyarilar'][0], 'rapor' );

		qrms_tasima_hazirla();
		qrms_tasima_calistir( array(), $paket, untrailingslashit( home_url() ) . '/' );
		$y = get_option( $ad );
		qrms_assert_same( array( '905321111111', true ), array( $y['wa_numara'], $y['enabled'] ), 'aynı site: paketteki değer' );
		unset( $GLOBALS['qrms_test']['options'][ $ad ] );
	}
);

qrms_test(
	'numaralar: başka siteden gelen pakette her numara ekranıyla listelenir, silinmez',
	function () {
		$paket = array(
			'qrms_iletisim_options' => array( 'phone' => '0212 111 00 01', 'whatsapp' => '0532 111 00 02' ),
			'hfb_header_options'    => array( 'cta_phone' => '0212 111 00 03', 'social_media' => array( 'whatsapp' => 'https://wa.me/905321110004' ) ),
			'hfb_footer_options'    => array( 'phone' => '0212 111 00 05', 'social_media' => array( 'whatsapp' => '' ) ),
			'splash_screen_options' => array(
				'button_links' => array( 'btn1' => 'https://ornek.test/menu', 'btn2' => 'tel:+905321110006' ),
				'social_media' => array( 'whatsapp' => 'https://wa.me/905321110007', 'instagram' => 'https://instagram.com/x' ),
			),
		);

		qrms_tasima_hazirla();
		$d     = qrms_tasima_calistir( array(), $paket );
		$rapor = implode( "\n", $d['uyarilar'] );
		foreach ( array( '00 01', '00 02', '00 03', '1110004', '00 05', '1110006', '1110007' ) as $n ) {
			qrms_assert_contains( $n, $rapor, "listelenir: $n" );
		}
		qrms_assert_same( 8, count( $d['uyarilar'] ), '7 numara + chatbot satırı; boş alan ve numara olmayan bağlantı yok' );
		foreach ( array( 'İletişim Sayfası', 'Header & Footer → Header', 'Header & Footer → Footer', 'Butonlar & Bağlantılar', 'Sosyal Medya Bağlantısı', 'elle girilmeli' ) as $ekran ) {
			qrms_assert_contains( $ekran, $rapor, "ekran: $ekran" );
		}
		qrms_assert_same( '0212 111 00 05', get_option( 'hfb_footer_options' )['phone'], 'numara silinmez' );
		qrms_assert_same( 'tel:+905321110006', get_option( 'splash_screen_options' )['button_links']['btn2'], 'bağlantı silinmez' );

		qrms_tasima_hazirla();
		$d = qrms_tasima_calistir( array(), $paket, untrailingslashit( home_url() ) );
		qrms_assert_same( array(), $d['uyarilar'], 'aynı site: liste yok' );

		foreach ( array_keys( $paket ) as $ad ) {
			unset( $GLOBALS['qrms_test']['options'][ $ad ] );
		}
	}
);

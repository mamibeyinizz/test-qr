<?php
/**
 * Ana Sayfa ve "QR Sayfa" şablonu testleri.
 *
 * Yükleyen: tests/test-suite.php — doğrudan çalıştırmayın.
 *
 * @package QR_Menu_Suite
 */

require_once QRMS_PLUGIN_DIR . 'includes/class-acil-durum.php';
require_once QRMS_PLUGIN_DIR . 'includes/class-ana-sayfa.php';
require_once QRMS_PLUGIN_DIR . 'includes/class-ana-sayfa-admin.php';
require_once QRMS_PLUGIN_DIR . 'includes/class-tasima.php';

echo "\nAna Sayfa\n";

/**
 * Ön sayfa isteğini kurar.
 *
 * @param array|null $ayar Ana Sayfa ayarı (null: kayıt yok).
 * @param string[]   $moduller Aktif modüller.
 * @return void
 */
function qrms_ana_sayfa_istegi( $ayar, array $moduller = array( 'restoran-menu', 'qr-galeri', 'header-footer-builder' ) ) {
	QRMS_Ana_Sayfa::sifirla();
	unset( $GLOBALS['qrms_test']['wp_styles'], $GLOBALS['qrms_test']['wp_scripts'], $GLOBALS['qrms_test']['is_embed'], $GLOBALS['qrms_test']['queried_id'] );

	update_option( 'qrms_active_modules', $moduller );
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', 50 );
	if ( null !== $ayar ) {
		update_option( QRMS_Ana_Sayfa::OPTION, array_merge( array( 'etkin' => true, 'sayfa_id' => 50 ), $ayar ) );
	}

	$GLOBALS['qrms_test']['did_action']['wp'] = 1;
	$GLOBALS['qrms_test']['is_front_page']    = true;
	$GLOBALS['qrms_test']['is_page']          = true;
}

/**
 * İstek durumunu temizler; sonraki testlere sızmasın.
 *
 * @return void
 */
function qrms_ana_sayfa_bitir() {
	QRMS_Ana_Sayfa::sifirla();
	unset( $GLOBALS['qrms_test']['did_action'], $GLOBALS['qrms_test']['is_front_page'], $GLOBALS['qrms_test']['is_page'], $GLOBALS['qrms_test']['queried_id'], $GLOBALS['qrms_test']['is_embed'] );
}

/**
 * Sayan sahte kısa kod.
 *
 * @param string $tag   Etiket.
 * @param string $cikti Çıktı.
 * @param int    $sayac Çağrı sayısı (referans).
 * @return void
 */
function qrms_ana_sayfa_kod( $tag, $cikti, &$sayac = 0 ) {
	$sayac = 0;
	add_shortcode(
		$tag,
		function () use ( $cikti, &$sayac ) {
			$sayac++;

			return $cikti;
		}
	);
}

qrms_test(
	'ayar temizleme: tip, renk, kimlik, uzunluk ve adres',
	function () {
		$t = QRMS_Ana_Sayfa::temizle(
			array(
				'etkin'     => '1',
				'sayfa_id'  => '-4',
				'yabanci'   => 'x',
				'onceki'    => array( 'show_on_front' => 'bozuk', 'page_on_front' => '12abc' ),
				'genel'     => array( 'header' => '1', 'zemin' => 'red;}body{' ),
				'bolumler'  => array(
					'metin',
					array( 'tip' => array( 'menu' ) ),
					array( 'tip' => 'bilinmeyen', 'acik' => 1 ),
					array(
						'id'         => '"><script>',
						'tip'        => 'menu',
						'baslik'     => array( 'dizi' ),
						'zemin'      => '#ABCDEF',
						'bosluk_ust' => 'dev',
						'genislik'   => 'dar',
						'yabanci'    => 1,
					),
					array(
						'id'          => 's1',
						'tip'         => 'serbest',
						'acik'        => 1,
						'baslik'      => '<b>Merhaba</b>',
						'metin'       => str_repeat( 'a', 6000 ),
						'gorsel_id'   => '7',
						'buton_metni' => '<i>Tıkla</i>',
					),
				),
			)
		);

		qrms_assert_same( array( 'surum', 'etkin', 'sayfa_id', 'onceki', 'genel', 'bolumler' ), array_keys( $t ), 'yalnız bilinen alanlar' );
		qrms_assert_same( QRMS_Ana_Sayfa::SURUM, $t['surum'], 'sürüm yazılır' );
		qrms_assert_same( 0, $t['sayfa_id'], 'negatif kimlik düşer' );
		qrms_assert_same( array( 'show_on_front' => 'posts', 'page_on_front' => 0 ), $t['onceki'], 'bozuk önceki ayar' );
		qrms_assert_same( '', $t['genel']['zemin'], 'geçersiz renk boş kalır' );
		qrms_assert_same( false, $t['genel']['footer'], 'işaretsiz kutu kapalıdır' );
		qrms_assert_same( 2, count( $t['bolumler'] ), 'tanınmayan bölümler düşer' );

		$menu = $t['bolumler'][0];
		qrms_assert_same( 'menu', $menu['id'], 'geçersiz kimlik yenilenir' );
		qrms_assert_same( '', $menu['baslik'], 'dizi başlık boşalır' );
		qrms_assert_same( '#abcdef', $menu['zemin'], 'renk küçük harf' );
		qrms_assert_same( 'orta', $menu['bosluk_ust'], 'geçersiz boşluk varsayılana döner' );
		qrms_assert_same( 'dar', $menu['genislik'], 'geçerli genişlik korunur' );
		qrms_assert_same( false, isset( $menu['yabanci'] ), 'yabancı alan düşer' );

		$serbest = $t['bolumler'][1];
		qrms_assert_same( 'Merhaba', $serbest['baslik'], 'başlıkta HTML yok' );
		qrms_assert_same( 5000, mb_strlen( $serbest['metin'] ), 'metin sınırı' );
		qrms_assert_same( 7, $serbest['gorsel_id'], 'görsel kimliği tam sayı' );
		qrms_assert_same( $t, QRMS_Ana_Sayfa::temizle( $t ), 'ikinci temizleme değeri değiştirmez' );
	}
);

qrms_test(
	'ayar temizleme: tekil tipler, serbest çoğalır, üst sınır',
	function () {
		$b = array( array( 'tip' => 'menu' ), array( 'tip' => 'menu' ) );
		for ( $i = 0; $i < 60; $i++ ) {
			$b[] = array( 'id' => 'ayni', 'tip' => 'serbest' );
		}
		$t = QRMS_Ana_Sayfa::temizle( array( 'bolumler' => $b ) );

		qrms_assert_same( QRMS_Ana_Sayfa::EN_COK_BOLUM, count( $t['bolumler'] ), 'üst sınır' );
		qrms_assert_same( 'serbest', $t['bolumler'][1]['tip'], 'ikinci menü düşer' );
		$idler = array_column( $t['bolumler'], 'id' );
		qrms_assert_same( count( $idler ), count( array_unique( $idler ) ), 'kimlikler benzersiz' );

		qrms_assert_same( array(), QRMS_Ana_Sayfa::temizle( array( 'bolumler' => array() ) )['bolumler'], 'boş liste boş kalır' );
		qrms_assert_same( 'banner', QRMS_Ana_Sayfa::ayarlar()['bolumler'][0]['tip'], 'hiç kaydedilmemişse Restoran düzeni' );
		qrms_assert_same( false, QRMS_Ana_Sayfa::ayarlar()['etkin'], 'kendiliğinden etkinleşmez' );
	}
);

qrms_test(
	'form: sıra, yukarı/aşağı, kaldır, ekle (betiksiz)',
	function () {
		$mevcut = QRMS_Ana_Sayfa::temizle( array( 'etkin' => 1, 'sayfa_id' => 50, 'bolumler' => array() ) );
		$ham    = array(
			'etkin'    => 0,
			'sayfa_id' => 999,
			'genel'    => array( 'footer' => 1 ),
			'yeni_tip' => 'iletisim',
			'bolumler' => array(
				'one_cikan' => array( 'tip' => 'one_cikan', 'acik' => 1 ),
				'menu'   => array( 'tip' => 'menu', 'acik' => 1 ),
				'banner' => array( 'tip' => 'banner' ),
			),
		);
		$sira   = function ( $islem ) use ( $ham, $mevcut ) {
			return implode( ',', array_column( QRMS_Ana_Sayfa_Admin::formdan( $ham, $mevcut, $islem )['bolumler'], 'id' ) );
		};

		qrms_assert_same( 'one_cikan,menu,banner', $sira( 'kaydet' ), 'gönderilen sıra korunur' );
		qrms_assert_same( 'menu,one_cikan,banner', $sira( 'yukari:menu' ), 'yukarı' );
		qrms_assert_same( 'one_cikan,banner,menu', $sira( 'asagi:menu' ), 'aşağı' );
		qrms_assert_same( 'one_cikan,menu,banner', $sira( 'yukari:one_cikan' ), 'ilk bölüm yukarı gitmez' );
		qrms_assert_same( 'one_cikan,menu,banner', $sira( 'asagi:banner' ), 'son bölüm aşağı gitmez' );
		qrms_assert_same( 'one_cikan,banner', $sira( 'sil:menu' ), 'kaldır' );
		qrms_assert_same( 'one_cikan,menu,banner,iletisim', $sira( 'ekle' ), 'ekle' );
		qrms_assert_same( 'one_cikan,menu,banner', $sira( 'sil:yok' ), 'bilinmeyen kimlik yok sayılır' );

		$yeni = QRMS_Ana_Sayfa_Admin::formdan( $ham, $mevcut );
		qrms_assert_same( 50, $yeni['sayfa_id'], 'sayfa kimliği formdan değiştirilemez' );
		qrms_assert_same( true, $yeni['etkin'], 'yayın durumu formdan değiştirilemez' );
		qrms_assert_same( false, $yeni['bolumler'][2]['acik'], 'işaretsiz bölüm kapalı' );
	}
);

qrms_test(
	'hazır düzen: bölümler değişir, serbest metinler kapalı olarak kalır',
	function () {
		$mevcut = QRMS_Ana_Sayfa::temizle( array( 'bolumler' => array( array( 'id' => 's1', 'tip' => 'serbest', 'acik' => 1, 'metin' => 'Selam' ), array( 'tip' => 'yorumlar', 'acik' => 1 ) ) ) )['bolumler'];

		foreach ( QRMS_Ana_Sayfa::hazir_duzenler() as $anahtar => $duzen ) {
			$liste = QRMS_Ana_Sayfa::hazir_bolumler( $anahtar, $mevcut );
			qrms_assert_same( array_merge( $duzen['bolumler'], array( 'serbest' ) ), array_column( $liste, 'tip' ), "$anahtar sırası" );
			$son = end( $liste );
			qrms_assert_same( array( 'Selam', false ), array( $son['metin'], $son['acik'] ), "$anahtar serbest bölümü silmez" );
			qrms_assert_true( $liste[0]['acik'], "$anahtar bölümleri açık gelir" );
		}
		qrms_assert_same( $mevcut, QRMS_Ana_Sayfa::hazir_bolumler( 'yok', $mevcut ), 'bilinmeyen düzen bir şey değiştirmez' );
	}
);

qrms_test(
	'bölümler kayıtlı sırayla ve bir kez üretilir; kapalı bölüm ve kapalı modül basılmaz',
	function () {
		qrms_ana_sayfa_kod( 'qrms_iletisim', '<div>ILETISIM</div>', $iletisim );
		qrms_ana_sayfa_kod( 'restaurant_menu', '<div>MENU</div>', $menu );
		qrms_ana_sayfa_kod( 'qmo_banner_slider', '<div>BANNER</div>', $banner );
		qrms_ana_sayfa_kod( 'qr_calisma_saatleri', '<div>SAAT</div>', $saat );
		qrms_ana_sayfa_kod( 'qmo_one_cikan_slider', '  ', $bos );

		qrms_ana_sayfa_istegi(
			array(
				'bolumler' => array(
					array( 'tip' => 'iletisim', 'acik' => 1, 'baslik' => 'Bize ulaşın' ),
					array( 'tip' => 'calisma_saatleri', 'acik' => 1, 'baslik' => 'Saatler' ),
					array( 'tip' => 'one_cikan', 'acik' => 1, 'baslik' => 'Boş başlık' ),
					array( 'tip' => 'banner', 'baslik' => 'Kapalı' ),
					array( 'tip' => 'menu', 'acik' => 1, 'zemin' => '#ffffff' ),
				),
			)
		);

		QRMS_Ana_Sayfa::uret();
		QRMS_Ana_Sayfa::uret();
		$html = QRMS_Ana_Sayfa::parca( 'bolumler' );
		QRMS_Ana_Sayfa::parca( 'bolumler' );

		qrms_assert_true( strpos( $html, 'ILETISIM' ) < strpos( $html, 'MENU' ), 'sıra korunur' );
		qrms_assert_same( array( 1, 1 ), array( $iletisim, $menu ), 'her bölüm bir kez üretilir' );
		qrms_assert_same( 0, $saat, 'kapalı modülün kısa kodu çağrılmaz' );
		qrms_assert_same( 0, $banner, 'kapalı bölümün kısa kodu çağrılmaz' );
		qrms_assert_same( false, strpos( $html, 'Saatler' ), 'kapalı modülün başlığı da basılmaz' );
		qrms_assert_same( false, strpos( $html, 'Boş başlık' ), 'boş dönen bölüm başlığıyla atlanır' );
		qrms_assert_same( 2, substr_count( $html, '<section ' ), 'yalnız iki bölüm' );
		qrms_assert_contains( '--qas-zemin:#ffffff;--qas-yazi:#1d1c19', $html, 'açık zeminde koyu yazı' );

		// Acil durumda kapatılan modül lisansta olsa da basılmaz.
		update_option( QRMS_Acil_Durum::OPTION, array( 'kapali' => array( 'header-footer-builder' ) ) );
		QRMS_Ana_Sayfa::sifirla();
		qrms_assert_same( false, strpos( QRMS_Ana_Sayfa::parca( 'bolumler' ), 'ILETISIM' ), 'acil durumda kapalı modül basılmaz' );
		qrms_ana_sayfa_bitir();
	}
);

qrms_test(
	'panel: kapalı modül "Modül kapalı" görünür, modül ayarına bağlantı verilir',
	function () {
		qrms_ana_sayfa_istegi( array( 'bolumler' => array( array( 'tip' => 'menu', 'acik' => 1 ), array( 'tip' => 'calisma_saatleri', 'acik' => 1 ) ) ) );
		ob_start();
		QRMS_Ana_Sayfa_Admin::render_page();
		$html = ob_get_clean();
		$form = substr( $html, 0, strpos( $html, '<template' ) );

		qrms_assert_same( 1, substr_count( $form, 'Modül kapalı' ), 'yalnız lisanssız bölümde rozet' );
		qrms_assert_contains( 'page=qrms-rm-gorunum', $form, 'menünün kendi ayar ekranı' );
		qrms_assert_same( false, strpos( $form, 'page=qrms-module-qr-calisma-saatleri' ), 'kapalı modülün ekranına bağlantı yok' );
		qrms_assert_contains( 'value="yukari:menu"', $form, 'betiksiz yukarı düğmesi' );
		qrms_assert_contains( 'Önceki ana sayfaya dön', $form, 'geri dönüş seçeneği' );
		qrms_ana_sayfa_bitir();
	}
);

qrms_test(
	'serbest bölüm: kaçışlama, paragraf, güvensiz bağlantı ve çeviri kataloğu',
	function () {
		$b = array(
			'id'          => 's1',
			'tip'         => 'serbest',
			'acik'        => 1,
			'baslik'      => 'Hoş "geldiniz"',
			'metin'       => "Bir & iki\nüçüncü\n\nSon",
			'gorsel_id'   => 5,
			'buton_metni' => 'Ara',
			'buton_url'   => 'tel:+905551112233',
		);
		qrms_ana_sayfa_istegi( array( 'bolumler' => array( $b ) ) );
		$html = QRMS_Ana_Sayfa::parca( 'bolumler' );

		qrms_assert_contains( 'Hoş &quot;geldiniz&quot;', $html, 'başlık kaçışlanır' );
		qrms_assert_contains( '<p>Bir &amp; iki<br>üçüncü</p><p>Son</p>', $html, 'paragraf ve satır' );
		qrms_assert_contains( 'href="tel:+905551112233"', $html, 'telefon bağlantısı' );
		qrms_assert_contains( 'loading="eager" fetchpriority="high"', $html, 'ilk ekrandaki görsel hemen yüklenir' );

		$katalog = QRMS_Ana_Sayfa::ceviri_katalogu( array( 'Menü' ) );
		qrms_assert_same( array( 'Menü', 'Hoş "geldiniz"', 'Ara', 'Bir & iki', 'üçüncü', 'Son' ), $katalog, 'her satır çeviri listesinde' );
		qrms_ana_sayfa_bitir();
	}
);

qrms_test(
	'görseller: yalnız ilk ekran hemen, kalan tembel; betik içi değişmez',
	function () {
		$html = '<img src="a" loading="lazy" fetchpriority="low"><script>var a="<img src=x>";</script><img src=\'b\' fetchpriority="high"><img src="c" />';

		qrms_assert_same(
			'<img loading="eager" fetchpriority="high" src="a"><script>var a="<img src=x>";</script><img loading="lazy" src=\'b\'><img loading="lazy" src="c" />',
			QRMS_Ana_Sayfa::gorselleri_ayarla( $html, 1 ),
			'ilk görsel öncelikli'
		);
		qrms_assert_same( false, strpos( QRMS_Ana_Sayfa::gorselleri_ayarla( $html, 0 ), 'eager' ), 'alttaki bölümde hepsi tembel' );
	}
);

qrms_test(
	'şablon seçimi: yalnız etkin ön sayfada ve QR Sayfa seçilen sayfada',
	function () {
		$ana = QRMS_PLUGIN_DIR . 'templates/ana-sayfa.php';
		$qr  = QRMS_PLUGIN_DIR . 'templates/qr-sayfa.php';
		$sec = function () {
			QRMS_Ana_Sayfa::sifirla();

			return QRMS_Ana_Sayfa::sablon_sec( 'tema.php' );
		};

		qrms_ana_sayfa_istegi( array() );
		qrms_assert_same( $ana, $sec(), 'etkin ön sayfa' );
		qrms_assert_true( is_file( $ana ) && is_file( $qr ), 'şablon dosyaları var' );

		$GLOBALS['qrms_test']['is_embed'] = true;
		qrms_assert_same( 'tema.php', $sec(), 'gömme isteği' );
		$GLOBALS['qrms_test']['is_embed'] = false;

		update_option( 'page_on_front', 51 );
		qrms_assert_same( 'tema.php', $sec(), 'başka ön sayfa seçilmişse devreye girmez' );
		$_GET[ QRMS_Ana_Sayfa::ONIZLEME ] = 'uydurma';
		qrms_assert_same( 'tema.php', $sec(), 'geçersiz nonce ile önizleme yok' );
		$_GET[ QRMS_Ana_Sayfa::ONIZLEME ] = wp_create_nonce( QRMS_Ana_Sayfa::ONIZLEME );
		qrms_assert_same( $ana, $sec(), 'yetkili önizleme' );
		$GLOBALS['qrms_test']['can'] = false;
		qrms_assert_same( 'tema.php', $sec(), 'yetkisiz önizleme yok' );
		$GLOBALS['qrms_test']['can'] = true;
		$_GET                        = array();

		update_option( 'page_on_front', 50 );
		update_option( QRMS_Ana_Sayfa::OPTION, array( 'etkin' => false, 'sayfa_id' => 50 ) );
		qrms_assert_same( 'tema.php', $sec(), 'etkin değilse tema şablonu' );

		$GLOBALS['qrms_test']['is_front_page'] = false;
		$GLOBALS['qrms_test']['queried_id']    = 60;
		qrms_assert_same( 'tema.php', $sec(), 'sıradan sayfa' );
		update_post_meta( 60, '_wp_page_template', QRMS_Ana_Sayfa::QR_SABLON );
		qrms_assert_same( $qr, $sec(), 'QR Sayfa seçili sayfa' );
		qrms_assert_same( 'QR Sayfa', QRMS_Ana_Sayfa::sablon_listesi( array() )[ QRMS_Ana_Sayfa::QR_SABLON ], 'listede adı' );

		$GLOBALS['qrms_test']['did_action'] = array();
		qrms_assert_same( 'tema.php', $sec(), 'ana sorgudan önce karar verilmez' );
		qrms_ana_sayfa_bitir();
	}
);

qrms_test(
	'header/footer tek kez basılır: ana sayfa, QR Sayfa ve içerikte kısa kod',
	function () {
		$kur = function () {
			$hfb = qrms_hfb();
			add_shortcode( 'hfb_header', array( $hfb, 'shortcode_header' ) );
			add_shortcode( 'hfb_footer', array( $hfb, 'shortcode_footer' ) );
		};
		$say = function ( $html ) {
			return array( substr_count( $html, '<header' ), substr_count( $html, '<footer' ) );
		};

		$kur();
		qrms_ana_sayfa_istegi( array( 'genel' => array( 'header' => 1, 'footer' => 1 ), 'bolumler' => array() ) );
		$html = QRMS_Ana_Sayfa::parca( 'header' ) . QRMS_Ana_Sayfa::parca( 'footer' );
		qrms_assert_same( array( 1, 1 ), $say( $html ), 'ana sayfa' );
		qrms_assert_same( '', do_shortcode( '[hfb_header]' ), 'aynı istekte ikinci basım boş döner' );
		qrms_assert_same( true, QRMS_Ana_Sayfa::hfb_sayfada_var( false, 'hfb_footer' ), 'modül footer\'ın sayfada olduğunu bilir' );

		$kur();
		qrms_ana_sayfa_istegi( array( 'genel' => array( 'header' => 0, 'footer' => 1 ), 'bolumler' => array() ) );
		qrms_assert_same( array( 0, 1 ), $say( QRMS_Ana_Sayfa::parca( 'header' ) . QRMS_Ana_Sayfa::parca( 'footer' ) ), 'header kapatılabilir' );
		qrms_assert_same( false, QRMS_Ana_Sayfa::hfb_sayfada_var( false, 'hfb_header' ), 'kapalı header için varlık istenmez' );

		$kur();
		qrms_ana_sayfa_istegi( null );
		$GLOBALS['qrms_test']['is_front_page'] = false;
		$GLOBALS['qrms_test']['queried_id']    = 60;
		update_post_meta( 60, '_wp_page_template', QRMS_Ana_Sayfa::QR_SABLON );
		$html = QRMS_Ana_Sayfa::parca( 'header' ) . do_shortcode( '[hfb_header]' ) . 'İÇERİK' . do_shortcode( '[hfb_footer]' ) . QRMS_Ana_Sayfa::parca( 'footer' );
		qrms_assert_same( array( 1, 1 ), $say( $html ), 'QR Sayfa + içerikte kısa kod' );
		qrms_assert_true( strpos( $html, '<header' ) < strpos( $html, 'İÇERİK' ) && strpos( $html, 'İÇERİK' ) < strpos( $html, '<footer' ), 'yerleri doğru' );

		// Modül kapalı: hata yok, çıktı yok.
		qrms_ana_sayfa_istegi( array( 'genel' => array( 'header' => 1, 'footer' => 1 ), 'bolumler' => array() ), array() );
		qrms_assert_same( '', QRMS_Ana_Sayfa::parca( 'header' ) . QRMS_Ana_Sayfa::parca( 'footer' ), 'modül kapalıyken boş' );
		qrms_ana_sayfa_bitir();
	}
);

qrms_test(
	'tema dosyaları kuyruktan çıkar; çekirdek ve diğer eklentiler kalır',
	function () {
		qrms_ana_sayfa_istegi( array( 'bolumler' => array() ) );
		$stil = wp_styles();
		foreach ( array(
			'ust-tema'  => 'https://example.test/wp-content/themes/ust/style.css',
			'cocuk'     => '/wp-content/themes/cocuk/a.css',
			'cocuk2'    => 'https://example.test/wp-content/themes/cocuk-2/a.css',
			'cekirdek'  => '/wp-includes/css/dist/block-library/style.min.css',
			'eklenti'   => 'https://example.test/wp-content/plugins/x/x.css',
			'satir-ici' => false,
		) as $handle => $src ) {
			$stil->registered[ $handle ] = (object) array( 'src' => $src );
			$stil->queue[]               = $handle;
		}

		QRMS_Ana_Sayfa::uret();
		qrms_assert_same( array( 'cocuk2', 'cekirdek', 'eklenti', 'satir-ici' ), $stil->queue, 'yalnız etkin tema düşer' );
		qrms_ana_sayfa_bitir();
	}
);

qrms_test(
	'Google Fonts: her aile bir kez istenir',
	function () {
		$url = QRMS_Ana_Sayfa::font_adresi_birlestir(
			array(
				'https://fonts.googleapis.com/css2?family=Inter:wght@400;700&family=Playfair+Display:ital,wght@0,700;1,400&display=swap',
				'https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&#038;family=Lora&display=swap',
				'https://fonts.googleapis.com/css2?family=Inter:wght@500;400&amp;family=Roboto:wght@100..900&display=swap',
			)
		);

		qrms_assert_same( 1, substr_count( $url, 'family=Inter' ), 'Inter bir kez' );
		qrms_assert_contains( 'family=Inter:wght@400;500;700', $url, 'kalınlıklar birleşir ve sıralanır' );
		qrms_assert_contains( 'family=Playfair+Display:ital,wght@0,600;0,700;1,400', $url, 'italik birleşir' );
		qrms_assert_contains( 'family=Lora:wght@400', $url, 'kalınlıksız aile' );
		qrms_assert_contains( 'family=Roboto:wght@100..900', $url, 'aralık olduğu gibi kalır' );

		// Tek adres de ortak ertelemeden geçer: ilk çizimi bekletmez.
		require_once QRMS_PLUGIN_DIR . 'modules/_qmo-ortak/ortak.php';
		$etiket = qmo_yazi_tipi_ertele( "<link rel='stylesheet' id='rma-fonts-css' href='" . $url . "' media='all' />", 'rma-fonts', $url, 'all' );
		qrms_assert_contains( 'media="print" onload=', $etiket, 'birleşik adres ertelenir' );
	}
);

qrms_test(
	'menü bölümü: HTML ile gelen ilk üç kart görseli hemen yüklenir; menü aşağıdaysa tembel',
	function () {
		qrms_ana_sayfa_kod( 'restaurant_menu', str_repeat( '<img src="k" loading="lazy">', 5 ) );
		qrms_ana_sayfa_kod( 'qmo_banner_slider', '<img src="b">' );
		qrms_ana_sayfa_istegi( null );
		$menu   = QRMS_Ana_Sayfa::yeni_bolum( 'menu' );
		$banner = QRMS_Ana_Sayfa::yeni_bolum( 'banner' );

		$tek = implode( '', QRMS_Ana_Sayfa::bolumleri_uret( array( $menu ) ) );
		qrms_assert_same( array( 3, 2, 1 ), array( substr_count( $tek, 'loading="eager"' ), substr_count( $tek, 'loading="lazy"' ), substr_count( $tek, 'fetchpriority="high"' ) ), 'menü ilk bölüm' );

		$iki = QRMS_Ana_Sayfa::bolumleri_uret( array( $banner, $menu ) );
		qrms_assert_same( array( 1, 0 ), array( substr_count( $iki[0], 'loading="eager"' ), substr_count( $iki[1], 'loading="eager"' ) ), 'banner üstteyse öncelik onda' );
		qrms_ana_sayfa_bitir();
	}
);

qrms_test(
	'ana sayfa olarak kullan ve geri dön: eski ön sayfa korunur',
	function () {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', 12 );
		qrms_test_yaziyi_yaz( 12, array( 'post_type' => 'page', 'post_title' => 'Eski', 'post_status' => 'publish' ) );

		qrms_assert_true( QRMS_Ana_Sayfa_Admin::on_sayfa_yap(), 'kurulur' );
		$ayar = QRMS_Ana_Sayfa::ayarlar();
		$id   = $ayar['sayfa_id'];
		qrms_assert_same( $id, get_option( 'page_on_front' ), 'yeni sayfa seçilir' );
		qrms_assert_same( array( 'show_on_front' => 'page', 'page_on_front' => 12 ), $ayar['onceki'], 'eski ön sayfa saklanır' );
		qrms_assert_true( QRMS_Ana_Sayfa::etkin_mi(), 'etkin' );
		qrms_assert_same( 'publish', get_post_status( 12 ), 'eski sayfa silinmez' );

		QRMS_Ana_Sayfa_Admin::on_sayfa_yap();
		qrms_assert_same( $ayar, QRMS_Ana_Sayfa::ayarlar(), 'ikinci basış geri dönüşü ezmez, sayfa çoğaltmaz' );

		QRMS_Ana_Sayfa_Admin::onceki_sayfaya_don();
		qrms_assert_same( 12, get_option( 'page_on_front' ), 'eski ön sayfaya dönülür' );
		qrms_assert_same( false, QRMS_Ana_Sayfa::etkin_mi(), 'devre dışı' );
		qrms_assert_same( 'draft', get_post_status( $id ), 'boş sayfa taslağa alınır' );

		QRMS_Ana_Sayfa_Admin::on_sayfa_yap();
		qrms_assert_same( array( $id, 'publish' ), array( get_option( 'page_on_front' ), get_post_status( $id ) ), 'aynı sayfa yeniden kullanılır' );

		// Eski sayfa bu arada silindiyse yazı listesine dönülür.
		qrms_test_yaziyi_yaz( 12, array( 'post_type' => 'page', 'post_status' => 'trash' ) );
		QRMS_Ana_Sayfa_Admin::onceki_sayfaya_don();
		qrms_assert_same( 'posts', get_option( 'show_on_front' ), 'silinmiş sayfaya dönülmez' );
	}
);

qrms_test(
	'yetkisiz ve onaysız işlem reddedilir',
	function () {
		update_option( 'show_on_front', 'posts' );
		$GLOBALS['qrms_test']['can'] = false;
		$hata                        = '';
		try {
			QRMS_Ana_Sayfa_Admin::handle_kullan();
		} catch ( RuntimeException $e ) {
			$hata = $e->getMessage();
		}
		qrms_assert_true( '' !== $hata, 'yetkisiz kullanıcı durdurulur' );
		qrms_assert_same( 'posts', get_option( 'show_on_front' ), 'ön sayfa değişmez' );

		$kaynak = file_get_contents( QRMS_PLUGIN_DIR . 'includes/class-ana-sayfa-admin.php' );
		foreach ( array( 'handle_hazir', 'handle_kullan', 'handle_geri' ) as $m ) {
			$govde = substr( $kaynak, strpos( $kaynak, "function $m(" ), 160 );
			qrms_assert_contains( 'self::guard(', $govde, "$m nonce ve yetki denetler" );
			qrms_assert_contains( 'self::onay_iste();', $govde, "$m onay ister" );
		}
		$GLOBALS['qrms_test']['can'] = true;
	}
);

qrms_test(
	'taşıma: kimlikler eşlenir, geri dönüş hedefin ön sayfasıdır, eski paket sorunsuz',
	function () {
		$kaynak = QRMS_Ana_Sayfa::temizle(
			array(
				'etkin'    => 1,
				'sayfa_id' => 40,
				'onceki'   => array( 'show_on_front' => 'page', 'page_on_front' => 41 ),
				'bolumler' => array( array( 'id' => 's1', 'tip' => 'serbest', 'acik' => 1, 'gorsel_id' => 7 ), array( 'id' => 's2', 'tip' => 'serbest', 'gorsel_id' => 8 ) ),
			)
		);
		qrms_assert_true( QRMS_Tasima::secenek_izinli( QRMS_Ana_Sayfa::OPTION ), 'pakete girer' );
		$harita = array( 'ek' => array( 7 => 700 ), 'menu' => array(), 'yazi' => array( 40 => 900, 41 => 901 ) );
		$deger  = QRMS_Tasima::kimlik_cevir( $kaynak, $harita );
		qrms_assert_same( array( 900, 901, 700, 0 ), array( $deger['sayfa_id'], $deger['onceki']['page_on_front'], $deger['bolumler'][0]['gorsel_id'], $deger['bolumler'][1]['gorsel_id'] ), 'eşleşmeyen görsel 0' );

		$yok = array( 'show_on_front' => 'posts', 'page_on_front' => 0 );
		$var = array( 'show_on_front' => 'page', 'page_on_front' => 5 );
		qrms_assert_same( 901, QRMS_Ana_Sayfa::iceri_al( $deger, $yok )['onceki']['page_on_front'], 'hedefte ön sayfa yoksa paketteki' );
		$ilk = QRMS_Ana_Sayfa::iceri_al( $deger, $var );
		qrms_assert_same( $var, $ilk['onceki'], 'hedefin kendi ön sayfası saklanır' );
		$tekrar = QRMS_Ana_Sayfa::iceri_al( $deger, array( 'show_on_front' => 'page', 'page_on_front' => 900 ), $ilk );
		qrms_assert_same( $var, $tekrar['onceki'], 'paket ikinci kez alınınca geri dönüş kaybolmaz' );

		// Yalnız ayarlar alındı, sayfalar alınmadı.
		$eksik = QRMS_Tasima::kimlik_cevir( $kaynak, array( 'ek' => array(), 'menu' => array(), 'yazi' => array() ) );
		qrms_assert_same( false, QRMS_Ana_Sayfa::iceri_al( $eksik, $var )['etkin'], 'sayfası olmayan düzen etkin olmaz' );
		$kendi = QRMS_Ana_Sayfa::iceri_al( $eksik, array( 'show_on_front' => 'page', 'page_on_front' => 900 ), $ilk );
		qrms_assert_same( array( true, 900 ), array( $kendi['etkin'], $kendi['sayfa_id'] ), 'hedefin yayındaki ana sayfası kapanmaz' );

		// Sayfalar alındı, ayarlar alınmadı: boş sayfa ön sayfa yapılmaz.
		$ozel = array( 'show_on_front' => 'page', 'page_on_front' => 40 );
		qrms_assert_same( array( 'show_on_front' => 'page', 'page_on_front' => 41 ), QRMS_Tasima::ozel_uyarla( $ozel, $kaynak ), 'bir önceki ön sayfa yazılır' );
		qrms_assert_same( $ozel, QRMS_Tasima::ozel_uyarla( $ozel, null ), 'eski paket: ayar yoksa dokunulmaz' );
		qrms_assert_same( array(), QRMS_Tasima::ozel_uyarla( array(), null ), 'eski paket: ön sayfa bilgisi yoksa boş' );
		qrms_assert_same( false, QRMS_Ana_Sayfa::iceri_al( 'bozuk', $yok )['etkin'], 'bozuk değer hata vermez' );
	}
);

qrms_test(
	'menü satırı: Görünüm grubuna girer, grup yoksa oluşturulur',
	function () {
		$g   = array( 'type' => 'group', 'title' => 'Görünüm' );
		$s   = array( 'type' => 'group', 'title' => 'Sistem' );
		$l   = array( 'type' => 'link', 'label' => 'Header & Footer', 'url' => '#' );
		$adi = function ( $rows ) {
			return array_map(
				function ( $r ) {
					return 'group' === $r['type'] ? $r['title'] : $r['label'];
				},
				$rows
			);
		};

		qrms_assert_same( array( 'Görünüm', 'Ana Sayfa', 'Header & Footer', 'Sistem' ), $adi( QRMS_Ana_Sayfa_Admin::shell_nav( array( $g, $l, $s ) ) ), 'mevcut gruba girer' );
		qrms_assert_same( array( 'Görünüm', 'Ana Sayfa', 'Sistem' ), $adi( QRMS_Ana_Sayfa_Admin::shell_nav( array( $s ) ) ), 'grup yoksa oluşturulur' );
		qrms_assert_same( array( 'a', 'qrms-ana-sayfa' ), QRMS_Ana_Sayfa_Admin::menu_row( array( 'a' ) ), 'WordPress menüsünde kalır' );
	}
);

qrms_test(
	'şablon başı: viewport etiketi klasik temada bir kez basılır, blok temada çekirdeğe bırakılır',
	function () {
		foreach ( array( 'language_attributes', 'bloginfo', 'wp_head', 'wp_body_open', 'body_class' ) as $f ) {
			if ( ! function_exists( $f ) ) {
				eval( "function $f() { echo '<!--$f-->'; }" ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- yalnız test saplaması.
			}
		}
		if ( ! function_exists( 'current_theme_supports' ) ) {
			function current_theme_supports() {
				return true;
			}
		}
		if ( ! function_exists( 'has_action' ) ) {
			function has_action() {
				return $GLOBALS['qrms_test']['has_action'];
			}
		}
		$bas = function ( $oncelik ) {
			$GLOBALS['qrms_test']['has_action'] = $oncelik;
			ob_start();
			include QRMS_PLUGIN_DIR . 'templates/parca-bas.php';
			return ob_get_clean();
		};

		$klasik = $bas( false );
		qrms_assert_same( 1, substr_count( $klasik, 'name="viewport"' ), 'klasik tema' );
		qrms_assert_same( 0, substr_count( $bas( 0 ), 'name="viewport"' ), 'blok tema (öncelik 0)' );
		foreach ( array( 'language_attributes', 'wp_head', 'body_class', 'wp_body_open' ) as $f ) {
			qrms_assert_contains( "<!--$f-->", $klasik, $f );
		}
	}
);

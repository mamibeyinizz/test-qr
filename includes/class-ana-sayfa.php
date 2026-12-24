<?php
/**
 * Ana Sayfa: bölüm listesinden üretilen ön sayfa ve "QR Sayfa" şablonu.
 *
 * Bölümler panelden yönetilir (bkz. class-ana-sayfa-admin.php) ve tek option'da
 * durur. Hiçbir bölümün çıktısı burada yeniden yazılmaz; her bölüm, ilgili
 * modülün mevcut kısa kodunu çağırır.
 *
 * RENDER SIRASI
 *
 * Bölümler ve header/footer `wp_enqueue_scripts` kancasında (öncelik 100) bir
 * kez üretilip saklanır, şablon hazır metni basar. Modüller stil ve betiklerini
 * aynı kancada 1-20 arasında kaydettiği için kısa kodların render anındaki
 * kuyruğa alma çağrıları burada `wp_head` çıktısından ÖNCE çalışır: stiller
 * <head> içinde basılır, satır içi stil ve JS verileri korunur.
 *
 * @package QR_Menu_Suite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ana Sayfa verisi ve ön yüzü.
 */
final class QRMS_Ana_Sayfa {

	const OPTION = 'qrms_ana_sayfa';

	/** Ayar yapısının sürümü. */
	const SURUM = 1;

	/** "QR Sayfa" şablonunun `_wp_page_template` değeri. */
	const QR_SABLON = 'qrms-qr-sayfa.php';

	/** Yayına almadan önce bakmak için kullanılan adres parametresi (değeri nonce). */
	const ONIZLEME = 'qrms_ana_sayfa_onizleme';

	/** Kaydedilebilecek en çok bölüm. */
	const EN_COK_BOLUM = 30;

	/** Eklentinin Google Fonts handle'ları; yalnız bunlar birleştirilir. */
	const FONTLAR = array( 'rma-fonts', 'qmo-slider-fonts', 'hfb-fonts', 'qrms-cs-font' );

	/**
	 * Bu isteğin şablonu: 'ana', 'qr' ya da '' (null: henüz bakılmadı).
	 *
	 * @var string|null
	 */
	private static $mod = null;

	/**
	 * Üretilen parçalar.
	 *
	 * @var array{header:string,bolumler:string[],footer:string}|null
	 */
	private static $parca = null;

	/**
	 * Kancaları bağlar.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'template_include', array( __CLASS__, 'sablon_sec' ), 99 );
		add_filter( 'theme_page_templates', array( __CLASS__, 'sablon_listesi' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'uret' ), 100 );
		add_filter( 'qrms_hfb_sayfada_var', array( __CLASS__, 'hfb_sayfada_var' ), 10, 2 );
		add_filter( 'body_class', array( __CLASS__, 'govde_sinifi' ) );
		add_filter( 'rma_ceviri_ui_metinleri', array( __CLASS__, 'ceviri_katalogu' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Bölüm tipleri ve hazır düzenler
	 * ------------------------------------------------------------------ */

	/**
	 * Bölüm tipleri.
	 *
	 * `kod` ilgili modülün kısa kodu, `ayar` modülün kendi ayar ekranıdır;
	 * `gorsel` bölüm ilk ekrandaysa kaç görselin hemen yükleneceğini söyler.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function tipler() {
		return array(
			'banner'          => array(
				'ad'       => __( 'Kampanya banner', 'qrms' ),
				'ikon'     => 'dashicons-megaphone',
				'modul'    => 'restoran-menu',
				'kod'      => 'qmo_banner_slider',
				'ayar'     => 'qrms-rm-kampanya-banner',
				'genislik' => 'tam',
			),
			'one_cikan'       => array(
				'ad'       => __( 'Öne çıkanlar', 'qrms' ),
				'ikon'     => 'dashicons-star-filled',
				'modul'    => 'restoran-menu',
				'kod'      => 'qmo_one_cikan_slider',
				'ayar'     => 'qrms-rm-one-cikanlar',
				'genislik' => 'normal',
				'gorsel'   => 2,
			),
			'menu'            => array(
				'ad'       => __( 'Menü', 'qrms' ),
				'ikon'     => 'dashicons-food',
				'modul'    => 'restoran-menu',
				'kod'      => 'restaurant_menu',
				'ayar'     => 'qrms-rm-gorunum',
				'genislik' => 'tam',
				'gorsel'   => 3, // Menü HTML'iyle gelen ilk kartlar (bkz. trait-frontend.php, $ilk_html).
			),
			'galeri'          => array(
				'ad'       => __( 'Galeri', 'qrms' ),
				'ikon'     => 'dashicons-format-gallery',
				'modul'    => 'qr-galeri',
				'kod'      => 'qrmenu_gallery',
				'ayar'     => 'qrms-module-qr-galeri',
				'genislik' => 'normal',
				'gorsel'   => 2,
			),
			'calisma_saatleri' => array(
				'ad'       => __( 'Çalışma saatleri', 'qrms' ),
				'ikon'     => 'dashicons-clock',
				'modul'    => 'qr-calisma-saatleri',
				'kod'      => 'qr_calisma_saatleri',
				'ayar'     => 'qrms-module-qr-calisma-saatleri',
				'genislik' => 'normal',
			),
			'yorumlar'        => array(
				'ad'       => __( 'Yorumlar', 'qrms' ),
				'ikon'     => 'dashicons-testimonial',
				'modul'    => 'yorum-feedback',
				'kod'      => 'qr_menu_public_reviews',
				'ayar'     => 'qrms-yf-ayarlar',
				'genislik' => 'normal',
			),
			'form'            => array(
				'ad'       => __( 'Yorum formu', 'qrms' ),
				'ikon'     => 'dashicons-feedback',
				'modul'    => 'yorum-feedback',
				'kod'      => 'qr_menu_form',
				'ayar'     => 'qrms-yf-formlar',
				'genislik' => 'normal',
			),
			'iletisim'        => array(
				'ad'       => __( 'İletişim', 'qrms' ),
				'ikon'     => 'dashicons-location',
				'modul'    => 'header-footer-builder',
				'kod'      => 'qrms_iletisim',
				'ayar'     => 'qrms-module-header-footer-builder&tab=iletisim',
				'genislik' => 'dar',
			),
			'garson_hesap'    => array(
				'ad'       => __( 'Garson / hesap butonları', 'qrms' ),
				'ikon'     => 'dashicons-bell',
				'modul'    => 'qr-chatbot',
				'kod'      => 'qr_garson_hesap',
				'ayar'     => 'qrms-module-qr-chatbot',
				'genislik' => 'dar',
			),
			'serbest'         => array(
				'ad'       => __( 'Metin, görsel ve buton', 'qrms' ),
				'ikon'     => 'dashicons-edit',
				'modul'    => '',
				'kod'      => '',
				'ayar'     => '',
				'genislik' => 'dar',
			),
		);
	}

	/**
	 * Hazır düzenler: anahtar => ad ve bölüm sırası.
	 *
	 * @return array<string,array{ad:string,aciklama:string,bolumler:string[]}>
	 */
	public static function hazir_duzenler() {
		return array(
			'kafe'      => array(
				'ad'       => __( 'Kafe', 'qrms' ),
				'aciklama' => __( 'Önce mekân: galeri, öne çıkanlar, menü, çalışma saatleri, iletişim.', 'qrms' ),
				'bolumler' => array( 'galeri', 'one_cikan', 'menu', 'calisma_saatleri', 'iletisim' ),
			),
			'restoran'  => array(
				'ad'       => __( 'Restoran', 'qrms' ),
				'aciklama' => __( 'Tam sayfa: banner, öne çıkanlar, menü, galeri, yorumlar, çalışma saatleri, iletişim.', 'qrms' ),
				'bolumler' => array( 'banner', 'one_cikan', 'menu', 'galeri', 'yorumlar', 'calisma_saatleri', 'iletisim' ),
			),
			'fast_food' => array(
				'ad'       => __( 'Fast Food', 'qrms' ),
				'aciklama' => __( 'Hızlı sipariş: banner, garson/hesap butonları, menü, öne çıkanlar, çalışma saatleri.', 'qrms' ),
				'bolumler' => array( 'banner', 'garson_hesap', 'menu', 'one_cikan', 'calisma_saatleri' ),
			),
		);
	}

	/**
	 * Hazır düzenin bölüm listesi.
	 *
	 * Yöneticinin yazdığı serbest bölümler kaybolmaz: kapalı olarak sona eklenir.
	 *
	 * @param string $anahtar Düzen anahtarı.
	 * @param array  $mevcut  Mevcut bölümler.
	 * @return array[]
	 */
	public static function hazir_bolumler( $anahtar, array $mevcut = array() ) {
		$duzenler = self::hazir_duzenler();
		$liste    = array();

		if ( ! isset( $duzenler[ $anahtar ] ) ) {
			return $mevcut;
		}

		foreach ( $duzenler[ $anahtar ]['bolumler'] as $tip ) {
			$liste[] = self::yeni_bolum( $tip );
		}

		foreach ( $mevcut as $b ) {
			if ( 'serbest' === $b['tip'] ) {
				$b['acik'] = false;
				$liste[]   = $b;
			}
		}

		return $liste;
	}

	/**
	 * Varsayılan değerleriyle yeni bölüm.
	 *
	 * @param string $tip Bölüm tipi.
	 * @return array<string,mixed>|null
	 */
	public static function yeni_bolum( $tip ) {
		return self::bolum_temizle( array( 'tip' => $tip, 'acik' => true ) );
	}

	/* ------------------------------------------------------------------ *
	 * Ayarlar
	 * ------------------------------------------------------------------ */

	/**
	 * Kayıtlı ayarlar (temizlenmiş).
	 *
	 * @return array<string,mixed>
	 */
	public static function ayarlar() {
		return self::temizle( get_option( self::OPTION, null ) );
	}

	/**
	 * Ayarları temizleyip kaydeder ve sayfa önbelleklerine haber verir.
	 *
	 * @param array $ayar Ayarlar.
	 * @return array<string,mixed> Kaydedilen değer.
	 */
	public static function kaydet( array $ayar ) {
		$ayar = self::temizle( $ayar );

		update_option( self::OPTION, $ayar, true );

		if ( $ayar['sayfa_id'] ) {
			clean_post_cache( $ayar['sayfa_id'] );
		}
		do_action( 'litespeed_purge_all' );

		return $ayar;
	}

	/**
	 * Ayarları tip bazında temizler. Bilinmeyen alan ve bölümler düşer.
	 *
	 * @param mixed $ham Ham değer.
	 * @return array<string,mixed>
	 */
	public static function temizle( $ham ) {
		if ( ! is_array( $ham ) ) {
			$ham = array(
				'genel'    => array( 'header' => true, 'footer' => true ),
				'bolumler' => self::hazir_bolumler( 'restoran' ),
			);
		}

		$genel  = isset( $ham['genel'] ) && is_array( $ham['genel'] ) ? $ham['genel'] : array();
		$onceki = isset( $ham['onceki'] ) && is_array( $ham['onceki'] ) ? $ham['onceki'] : array();

		$temiz = array(
			'surum'    => self::SURUM,
			'etkin'    => ! empty( $ham['etkin'] ),
			'sayfa_id' => self::kimlik( isset( $ham['sayfa_id'] ) ? $ham['sayfa_id'] : 0 ),
			'onceki'   => array(
				'show_on_front' => isset( $onceki['show_on_front'] ) && 'page' === $onceki['show_on_front'] ? 'page' : 'posts',
				'page_on_front' => self::kimlik( isset( $onceki['page_on_front'] ) ? $onceki['page_on_front'] : 0 ),
			),
			'genel'    => array(
				'header' => ! empty( $genel['header'] ),
				'footer' => ! empty( $genel['footer'] ),
				'zemin'  => self::renk( isset( $genel['zemin'] ) ? $genel['zemin'] : '' ),
			),
			'bolumler' => array(),
		);

		$idler = array();
		$tekil = array();

		foreach ( isset( $ham['bolumler'] ) && is_array( $ham['bolumler'] ) ? $ham['bolumler'] : array() as $b ) {
			$b = self::bolum_temizle( $b );

			// Kısa kodların çoğu sayfada tek kez basılabilir; yalnız serbest bölüm çoğalır.
			if ( null === $b || ( 'serbest' !== $b['tip'] && isset( $tekil[ $b['tip'] ] ) ) ) {
				continue;
			}
			if ( isset( $idler[ $b['id'] ] ) ) {
				$b['id'] = self::yeni_kimlik();
			}

			$idler[ $b['id'] ]  = true;
			$tekil[ $b['tip'] ] = true;
			$temiz['bolumler'][] = $b;

			if ( count( $temiz['bolumler'] ) >= self::EN_COK_BOLUM ) {
				break;
			}
		}

		return $temiz;
	}

	/**
	 * Tek bölümü temizler.
	 *
	 * @param mixed $b Ham bölüm.
	 * @return array<string,mixed>|null Tanınmayan tipte null.
	 */
	public static function bolum_temizle( $b ) {
		$tipler = self::tipler();

		if ( ! is_array( $b ) || ! isset( $b['tip'] ) || ! is_string( $b['tip'] ) || ! isset( $tipler[ $b['tip'] ] ) ) {
			return null;
		}

		$tip = $b['tip'];
		$al  = function ( $anahtar ) use ( $b ) {
			return isset( $b[ $anahtar ] ) && is_scalar( $b[ $anahtar ] ) ? (string) $b[ $anahtar ] : '';
		};
		$sec = function ( $anahtar, array $izinli, $varsayilan ) use ( $al ) {
			$deger = $al( $anahtar );

			return in_array( $deger, $izinli, true ) ? $deger : $varsayilan;
		};

		$id     = $al( 'id' );
		$bosluk = array( 'kucuk', 'orta', 'buyuk' );

		$temiz = array(
			'id'          => preg_match( '/^[a-z0-9_-]{1,24}$/', $id ) ? $id : ( 'serbest' === $tip ? self::yeni_kimlik() : $tip ),
			'tip'         => $tip,
			'acik'        => ! empty( $b['acik'] ),
			'baslik'      => mb_substr( sanitize_text_field( $al( 'baslik' ) ), 0, 120 ),
			'zemin'       => self::renk( $al( 'zemin' ) ),
			'bosluk_ust'  => $sec( 'bosluk_ust', $bosluk, 'orta' ),
			'bosluk_alt'  => $sec( 'bosluk_alt', $bosluk, 'orta' ),
			'genislik'    => $sec( 'genislik', array( 'dar', 'normal', 'tam' ), $tipler[ $tip ]['genislik'] ),
		);

		if ( 'form' === $tip ) {
			$temiz['form_anahtari'] = sanitize_key( $al( 'form_anahtari' ) );
		}

		if ( 'serbest' === $tip ) {
			$temiz['metin']       = mb_substr( sanitize_textarea_field( $al( 'metin' ) ), 0, 5000 );
			$temiz['gorsel_id']   = self::kimlik( $al( 'gorsel_id' ) );
			$temiz['buton_metni'] = mb_substr( sanitize_text_field( $al( 'buton_metni' ) ), 0, 60 );
			$temiz['buton_url']   = esc_url_raw( trim( $al( 'buton_url' ) ), array( 'http', 'https', 'mailto', 'tel' ) );
		}

		return $temiz;
	}

	/**
	 * Pozitif kimlik.
	 *
	 * @param mixed $deger Ham değer.
	 * @return int
	 */
	private static function kimlik( $deger ) {
		return is_numeric( $deger ) && (int) $deger > 0 ? (int) $deger : 0;
	}

	/**
	 * Hex renk ya da boş.
	 *
	 * @param mixed $deger Ham değer.
	 * @return string
	 */
	private static function renk( $deger ) {
		return is_string( $deger ) ? strtolower( (string) sanitize_hex_color( trim( $deger ) ) ) : '';
	}

	/**
	 * Serbest bölüm kimliği.
	 *
	 * @return string
	 */
	public static function yeni_kimlik() {
		return 's' . substr( md5( uniqid( '', true ) ), 0, 9 );
	}

	/**
	 * Bölümün modülü yüklü mü? (lisansta aktif ve acil durumda kapatılmamış)
	 *
	 * @param string $tip Bölüm tipi.
	 * @return bool
	 */
	public static function modul_acik( $tip ) {
		$tipler = self::tipler();
		$modul  = isset( $tipler[ $tip ] ) ? $tipler[ $tip ]['modul'] : null;

		if ( null === $modul ) {
			return false;
		}

		return '' === $modul || self::modul_yuklu( $modul );
	}

	/**
	 * Modül yüklü mü?
	 *
	 * @param string $modul Modül slug'ı.
	 * @return bool
	 */
	public static function modul_yuklu( $modul ) {
		return QRMS_Module_Loader::is_module_active( $modul ) && ! QRMS_Acil_Durum::is_module_disabled( $modul );
	}

	/**
	 * Puanlama alanı olan form mu?
	 *
	 * Böyle bir form onaylı yorumları kendi üstünde zaten basar.
	 *
	 * @param string $anahtar Form anahtarı.
	 * @return bool
	 */
	public static function form_puanli_mi( $anahtar ) {
		if ( '' === $anahtar || ! function_exists( 'qrm_cf_get_form_by_key' ) || ! function_exists( 'qrm_cf_has_rating_field' ) ) {
			return false;
		}

		$form = qrm_cf_get_form_by_key( $anahtar );

		return $form && 'active' === $form->status && qrm_cf_has_rating_field( qrm_cf_get_fields( $form->id ) );
	}

	/**
	 * Ön yüzde basılacak bölümler: açık, modülü yüklü ve tekrar etmeyen.
	 *
	 * @param array $bolumler Bölümler.
	 * @return array[]
	 */
	public static function basilacaklar( array $bolumler ) {
		$liste  = array();
		$puanli = false;

		foreach ( $bolumler as $b ) {
			if ( ! $b['acik'] || ! self::modul_acik( $b['tip'] ) ) {
				continue;
			}
			if ( 'form' === $b['tip'] && self::form_puanli_mi( $b['form_anahtari'] ) ) {
				$puanli = true;
			}
			$liste[] = $b;
		}

		if ( $puanli ) {
			$liste = array_values(
				array_filter(
					$liste,
					function ( $b ) {
						return 'yorumlar' !== $b['tip'];
					}
				)
			);
		}

		return $liste;
	}

	/* ------------------------------------------------------------------ *
	 * Şablon seçimi
	 * ------------------------------------------------------------------ */

	/**
	 * Bu özellik ön sayfayı yönetiyor mu?
	 *
	 * Ayarlar › Okuma'dan başka bir ön sayfa seçilirse kendiliğinden devreden çıkar.
	 *
	 * @param array|null $ayar Ayarlar (verilmezse okunur).
	 * @return bool
	 */
	public static function etkin_mi( $ayar = null ) {
		$ayar = is_array( $ayar ) ? $ayar : self::ayarlar();

		return $ayar['etkin']
			&& $ayar['sayfa_id'] > 0
			&& 'page' === get_option( 'show_on_front' )
			&& (int) get_option( 'page_on_front' ) === $ayar['sayfa_id'];
	}

	/**
	 * Yetkili kullanıcının yayına almadan önceki önizlemesi mi?
	 *
	 * @return bool
	 */
	private static function onizleme_mi() {
		return isset( $_GET[ self::ONIZLEME ] )
			&& current_user_can( QRMS_Admin::CAPABILITY )
			&& (bool) wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET[ self::ONIZLEME ] ) ), self::ONIZLEME );
	}

	/**
	 * Bu isteğin şablonu.
	 *
	 * @return string 'ana', 'qr' ya da ''.
	 */
	public static function mod() {
		if ( null !== self::$mod ) {
			return self::$mod;
		}

		// Koşul etiketleri ana sorgudan önce güvenilir değildir.
		if ( is_admin() || ! did_action( 'wp' ) ) {
			return '';
		}

		self::$mod = '';

		if ( is_feed() || is_embed() ) {
			return self::$mod;
		}

		if ( is_front_page() && ( self::etkin_mi() || self::onizleme_mi() ) ) {
			self::$mod = 'ana';
		} elseif ( is_page() && self::QR_SABLON === get_page_template_slug( get_queried_object_id() ) ) {
			self::$mod = 'qr';
		}

		return self::$mod;
	}

	/**
	 * Eklentinin şablonunu yalnız kendi sayfalarında kullanır.
	 *
	 * @param string $sablon Seçilmiş şablon dosyası.
	 * @return string
	 */
	public static function sablon_sec( $sablon ) {
		$dosyalar = array(
			'ana' => 'ana-sayfa.php',
			'qr'  => 'qr-sayfa.php',
		);
		$mod      = self::mod();

		return isset( $dosyalar[ $mod ] ) ? QRMS_PLUGIN_DIR . 'templates/' . $dosyalar[ $mod ] : $sablon;
	}

	/**
	 * Sayfa düzenleme ekranındaki şablon listesine "QR Sayfa"yı ekler.
	 *
	 * @param array<string,string> $sablonlar Şablonlar.
	 * @return array<string,string>
	 */
	public static function sablon_listesi( $sablonlar ) {
		$sablonlar                    = (array) $sablonlar;
		$sablonlar[ self::QR_SABLON ] = __( 'QR Sayfa', 'qrms' );

		return $sablonlar;
	}

	/**
	 * Header/footer sayfa içeriğinde değil şablonda: modül bunu bilsin.
	 *
	 * @param bool   $var Sayfa içeriğinde kısa kod var mı?
	 * @param string $tag 'hfb_header' ya da 'hfb_footer'.
	 * @return bool
	 */
	public static function hfb_sayfada_var( $var, $tag ) {
		if ( $var || '' === self::mod() ) {
			return $var;
		}

		return self::parca_acik( 'hfb_footer' === $tag ? 'footer' : 'header' );
	}

	/**
	 * Şablon header'ı (ya da footer'ı) basacak mı?
	 *
	 * @param string $parca 'header' ya da 'footer'.
	 * @return bool
	 */
	private static function parca_acik( $parca ) {
		if ( 'qr' === self::mod() ) {
			return true;
		}

		$ayar = self::ayarlar();

		return 'ana' === self::mod() && $ayar['genel'][ $parca ];
	}

	/**
	 * Gövde sınıfı.
	 *
	 * @param string[] $siniflar Sınıflar.
	 * @return string[]
	 */
	public static function govde_sinifi( $siniflar ) {
		$mod = self::mod();

		if ( '' !== $mod ) {
			$siniflar[] = 'ana' === $mod ? 'qrms-ana-sayfa' : 'qrms-qr-sayfa';
		}

		return $siniflar;
	}

	/* ------------------------------------------------------------------ *
	 * Üretim
	 * ------------------------------------------------------------------ */

	/**
	 * Header, bölümler ve footer'ı bir kez üretir; varlıkları düzenler.
	 *
	 * @return void
	 */
	public static function uret() {
		$mod = self::mod();

		if ( null !== self::$parca || '' === $mod ) {
			return;
		}

		// Render sırasında yeniden çağrılırsa ikinci üretim başlamasın.
		self::$parca = array( 'header' => '', 'bolumler' => array(), 'footer' => '' );

		wp_enqueue_style(
			'qrms-ana-sayfa',
			QRMS_PLUGIN_URL . 'assets/css/ana-sayfa.css',
			array(),
			QRMS_Helpers::asset_version( 'assets/css/ana-sayfa.css' )
		);

		if ( self::parca_acik( 'header' ) ) {
			self::$parca['header'] = self::gorselleri_ayarla( self::hfb( 'hfb_header' ), 1, false );
		}

		if ( 'ana' === $mod ) {
			$ayar = self::ayarlar();
			wp_add_inline_style( 'qrms-ana-sayfa', self::zemin_css( $ayar['genel']['zemin'] ) );
			self::$parca['bolumler'] = self::bolumleri_uret( $ayar['bolumler'] );
		}

		if ( self::parca_acik( 'footer' ) ) {
			self::$parca['footer'] = self::hfb( 'hfb_footer' );
		}

		if ( 'ana' === $mod ) {
			self::tema_varliklarini_ayikla();
			// Tema geç bir öncelikte ya da baskı anında kuyruğa ekleyebilir.
			add_action( 'wp_print_styles', array( __CLASS__, 'tema_varliklarini_ayikla' ), 0 );
			add_action( 'wp_print_scripts', array( __CLASS__, 'tema_varliklarini_ayikla' ), 0 );
			add_action( 'wp_footer', array( __CLASS__, 'tema_varliklarini_ayikla' ), 19 );
		}

		self::fontlari_birlestir();
	}

	/**
	 * Üretilen parça.
	 *
	 * @param string $ad 'header', 'bolumler' ya da 'footer'.
	 * @return string
	 */
	public static function parca( $ad ) {
		self::uret();

		if ( null === self::$parca || ! isset( self::$parca[ $ad ] ) ) {
			return '';
		}

		return is_array( self::$parca[ $ad ] ) ? implode( "\n", self::$parca[ $ad ] ) : self::$parca[ $ad ];
	}

	/**
	 * Header/footer kısa kodu. Modül kapalıysa boş; ikinci basımı modülün kendi
	 * freni (should_render) engeller.
	 *
	 * @param string $kod Kısa kod.
	 * @return string
	 */
	private static function hfb( $kod ) {
		return self::modul_yuklu( 'header-footer-builder' ) ? self::kisa_kod( '[' . $kod . ']' ) : '';
	}

	/**
	 * Kısa kodu çalıştırır; doğrudan ekrana yazan çıktı da yakalanır.
	 *
	 * @param string $kod Kısa kod.
	 * @return string
	 */
	private static function kisa_kod( $kod ) {
		ob_start();
		$cikti = do_shortcode( $kod );

		return trim( (string) ob_get_clean() . $cikti );
	}

	/**
	 * Bölümlerin HTML'i (sırayla). Boş dönen bölüm başlığıyla birlikte atlanır.
	 *
	 * @param array $bolumler Kayıtlı bölümler.
	 * @return string[]
	 */
	public static function bolumleri_uret( array $bolumler ) {
		$tipler   = self::tipler();
		$liste    = array();
		$oncelikli = false;

		foreach ( self::basilacaklar( $bolumler ) as $b ) {
			$ic = self::bolum_icerigi( $b );

			if ( '' === $ic ) {
				continue;
			}

			// İlk ekran: ilk iki bölümden görsel taşıyan ilki. Kalan her görsel tembel yüklenir.
			$adet = 0;
			if ( ! $oncelikli && count( $liste ) < 2 && false !== stripos( $ic, '<img' ) ) {
				$oncelikli = true;
				$adet      = isset( $tipler[ $b['tip'] ]['gorsel'] ) ? $tipler[ $b['tip'] ]['gorsel'] : 1;
			}

			$liste[] = self::bolum_sar( $b, self::gorselleri_ayarla( $ic, $adet ) );
		}

		return $liste;
	}

	/**
	 * Bölümün iç HTML'i.
	 *
	 * @param array $b Bölüm.
	 * @return string
	 */
	private static function bolum_icerigi( array $b ) {
		if ( 'serbest' === $b['tip'] ) {
			return self::serbest_html( $b );
		}

		$tipler = self::tipler();
		$kod    = $tipler[ $b['tip'] ]['kod'];

		if ( 'form' === $b['tip'] ) {
			return '' === $b['form_anahtari'] ? '' : self::kisa_kod( '[' . $kod . ' key="' . $b['form_anahtari'] . '"]' );
		}

		return self::kisa_kod( '[' . $kod . ']' );
	}

	/**
	 * Bölüm sarmalayıcısı: başlık, zemin, boşluk ve genişlik.
	 *
	 * @param array  $b  Bölüm.
	 * @param string $ic İç HTML (kaçışlanmış).
	 * @return string
	 */
	private static function bolum_sar( array $b, $ic ) {
		$sinif = 'qas-bolum qas-bolum--' . $b['tip'] . ' qas-ust-' . $b['bosluk_ust'] . ' qas-alt-' . $b['bosluk_alt'] . ' qas-gen-' . $b['genislik'];
		$stil  = '';

		if ( '' !== $b['zemin'] ) {
			$sinif .= ' qas-zeminli';
			$stil   = '--qas-zemin:' . $b['zemin'] . ';--qas-yazi:' . self::yazi_rengi( $b['zemin'] );
		}

		$html = '<section id="bolum-' . esc_attr( $b['id'] ) . '" class="' . esc_attr( $sinif ) . '"' . ( '' !== $stil ? ' style="' . esc_attr( $stil ) . '"' : '' ) . '>';

		if ( '' !== $b['baslik'] ) {
			$html .= '<h2 class="qas-baslik">' . esc_html( self::cevir( $b['baslik'] ) ) . '</h2>';
		}

		return $html . '<div class="qas-ic">' . $ic . '</div></section>';
	}

	/**
	 * Serbest bölüm: görsel, metin, buton.
	 *
	 * @param array $b Bölüm.
	 * @return string
	 */
	private static function serbest_html( array $b ) {
		$html = '';

		if ( $b['gorsel_id'] ) {
			$html .= wp_get_attachment_image(
				$b['gorsel_id'],
				'large',
				false,
				array(
					'class'   => 'qas-gorsel',
					'loading' => 'lazy',
				)
			);
		}

		foreach ( self::paragraflar( $b['metin'] ) as $satirlar ) {
			$html .= '<p>' . implode( '<br>', array_map( 'esc_html', array_map( array( __CLASS__, 'cevir' ), $satirlar ) ) ) . '</p>';
		}

		if ( '' !== $b['buton_metni'] && '' !== $b['buton_url'] ) {
			$html .= '<p class="qas-dugme-kap"><a class="qas-dugme" href="' . esc_url( $b['buton_url'], array( 'http', 'https', 'mailto', 'tel' ) ) . '">' . esc_html( self::cevir( $b['buton_metni'] ) ) . '</a></p>';
		}

		return '' === $html ? '' : '<div class="qas-serbest">' . $html . '</div>';
	}

	/**
	 * Metni paragraf ve satırlara ayırır (her satır ayrı çevrilir).
	 *
	 * @param string $metin Düz metin.
	 * @return array<int,string[]>
	 */
	private static function paragraflar( $metin ) {
		$liste = array();

		foreach ( (array) preg_split( '/\n\s*\n/', str_replace( array( "\r\n", "\r" ), "\n", (string) $metin ) ) as $p ) {
			$satirlar = array_values( array_filter( array_map( 'trim', explode( "\n", $p ) ), 'strlen' ) );
			if ( $satirlar ) {
				$liste[] = $satirlar;
			}
		}

		return $liste;
	}

	/**
	 * Görsellerin yükleme önceliği: ilk $adet görsel hemen, kalanlar tembel.
	 *
	 * Kısa kodlar kendi değerlerini sayfadaki yerlerini bilmeden yazar (ör.
	 * galerinin ilk görseli hep öncelikli); burada konuma göre düzeltilir.
	 * Betik ve stil bloklarının içine dokunulmaz.
	 *
	 * @param string $html     HTML.
	 * @param int    $adet     Hemen yüklenecek görsel sayısı.
	 * @param bool   $oncelik  İlk görsele fetchpriority="high" verilsin mi?
	 * @return string
	 */
	public static function gorselleri_ayarla( $html, $adet, $oncelik = true ) {
		$sira  = 0;
		$sonuc = preg_replace_callback(
			'/<(script|style)\b.*?<\/\1>(*SKIP)(*FAIL)|<img\b[^>]*>/is',
			function ( $m ) use ( &$sira, $adet, $oncelik ) {
				$sira++;
				$etiket = preg_replace( '/\s(?:loading|fetchpriority)\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $m[0] );
				$ek     = $sira <= $adet
					? ' loading="eager"' . ( 1 === $sira && $oncelik ? ' fetchpriority="high"' : '' )
					: ' loading="lazy"';

				return preg_replace( '/^<img\b/i', '<img' . $ek, $etiket );
			},
			(string) $html
		);

		return null === $sonuc ? (string) $html : $sonuc;
	}

	/* ------------------------------------------------------------------ *
	 * Varlıklar
	 * ------------------------------------------------------------------ */

	/**
	 * Etkin temanın dosyalarını kuyruktan çıkarır.
	 *
	 * Yalnız adresi tema klasöründe olan handle'lar düşer; WordPress çekirdeği,
	 * Ek CSS ve diğer eklentiler olduğu gibi kalır.
	 *
	 * @return void
	 */
	public static function tema_varliklarini_ayikla() {
		$kokler = array();

		foreach ( array( get_template_directory_uri(), get_stylesheet_directory_uri() ) as $uri ) {
			$yol = wp_parse_url( $uri, PHP_URL_PATH );
			if ( is_string( $yol ) && '' !== trim( $yol, '/' ) ) {
				$kokler[] = rtrim( $yol, '/' ) . '/';
			}
		}

		foreach ( array( wp_styles(), wp_scripts() ) as $kayit ) {
			foreach ( (array) $kayit->queue as $handle ) {
				if ( isset( $kayit->registered[ $handle ] ) && self::tema_adresi_mi( $kayit->registered[ $handle ]->src, $kokler ) ) {
					$kayit->dequeue( $handle );
				}
			}
		}
	}

	/**
	 * Adres tema klasöründe mi? (alan adı ve şema farkı önemsiz)
	 *
	 * @param mixed    $src    Varlık adresi.
	 * @param string[] $kokler Tema klasörlerinin yolu ("/" ile biter).
	 * @return bool
	 */
	public static function tema_adresi_mi( $src, array $kokler ) {
		$yol = is_string( $src ) && '' !== $src ? wp_parse_url( $src, PHP_URL_PATH ) : '';

		foreach ( $kokler as $kok ) {
			if ( is_string( $yol ) && 0 === strpos( $yol, $kok ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Eklentinin Google Fonts isteklerini tek adrese indirir.
	 *
	 * @return void
	 */
	private static function fontlari_birlestir() {
		$kayit    = wp_styles();
		$adresler = array();

		foreach ( self::FONTLAR as $handle ) {
			if ( ! wp_style_is( $handle, 'enqueued' ) || ! isset( $kayit->registered[ $handle ] ) ) {
				continue;
			}
			$src = $kayit->registered[ $handle ]->src;
			if ( is_string( $src ) && 0 === strpos( $src, 'https://fonts.googleapis.com/css2?' ) ) {
				$adresler[ $handle ] = $src;
			}
		}

		if ( count( $adresler ) < 2 ) {
			return;
		}

		$tek = self::font_adresi_birlestir( array_values( $adresler ) );

		// Diğer handle'lar bağımlılık olarak kayıtlı kalır, yalnızca dosyasız olur.
		foreach ( array_keys( $adresler ) as $i => $handle ) {
			$kayit->registered[ $handle ]->src = 0 === $i ? $tek : false;
		}
	}

	/**
	 * Birden çok css2 adresini, her aile bir kez geçecek biçimde birleştirir.
	 *
	 * @param string[] $adresler Google Fonts css2 adresleri.
	 * @return string
	 */
	public static function font_adresi_birlestir( array $adresler ) {
		$aileler = array();

		foreach ( $adresler as $adres ) {
			$sorgu = (string) substr( (string) strstr( str_replace( array( '&amp;', '&#038;' ), '&', $adres ), '?' ), 1 );

			foreach ( explode( '&', $sorgu ) as $parca ) {
				if ( 0 !== strpos( $parca, 'family=' ) ) {
					continue;
				}

				$bol   = explode( ':', str_replace( array( ' ', '%20' ), '+', rawurldecode( substr( $parca, 7 ) ) ), 2 );
				$ad    = $bol[0];
				$kesit = isset( $bol[1] ) ? $bol[1] : '';

				if ( '' === $ad ) {
					continue;
				}
				if ( ! isset( $aileler[ $ad ] ) ) {
					$aileler[ $ad ] = array( 'ham' => null, 'kesit' => array() );
				}

				if ( '' === $kesit ) {
					$aileler[ $ad ]['kesit']['0,400'] = true;
				} elseif ( preg_match( '/^(ital,)?wght@([0-9,;]+)$/', $kesit, $m ) ) {
					foreach ( explode( ';', $m[2] ) as $k ) {
						$aileler[ $ad ]['kesit'][ '' === $m[1] ? '0,' . $k : $k ] = true;
					}
				} elseif ( null === $aileler[ $ad ]['ham'] ) {
					// Aralık ya da başka eksen: birleştirilemez, ilk tanım olduğu gibi kalır.
					$aileler[ $ad ]['ham'] = $kesit;
				}
			}
		}

		$parcalar = array();
		foreach ( $aileler as $ad => $aile ) {
			if ( null !== $aile['ham'] ) {
				$parcalar[] = 'family=' . $ad . ':' . $aile['ham'];
				continue;
			}

			$kesitler = array_keys( $aile['kesit'] );
			natsort( $kesitler );
			$italik     = (bool) preg_grep( '/^1,/', $kesitler );
			$parcalar[] = 'family=' . $ad . ( $italik
				? ':ital,wght@' . implode( ';', $kesitler )
				: ':wght@' . implode( ';', preg_replace( '/^0,/', '', $kesitler ) ) );
		}

		return 'https://fonts.googleapis.com/css2?' . implode( '&', $parcalar ) . '&display=swap';
	}

	/* ------------------------------------------------------------------ *
	 * Renkler
	 * ------------------------------------------------------------------ */

	/**
	 * Sayfa zemini, yazı ve vurgu renkleri.
	 *
	 * Zemin seçilmemişse menünün kayıtlı renkleri kullanılır; tema stili
	 * yüklenmediği için bölümlerin arası beyaz kalmaz.
	 *
	 * @param string $zemin Seçilen zemin ya da ''.
	 * @return string
	 */
	private static function zemin_css( $zemin ) {
		$renkler = get_option( 'rma_color_settings', array() );
		$al      = function ( $anahtar ) use ( $renkler ) {
			return is_array( $renkler ) && ! empty( $renkler[ $anahtar ] ) ? self::renk( $renkler[ $anahtar ] ) : '';
		};

		foreach ( array( $al( 'page_bg' ), $al( 'bg' ), '#0a0a0a' ) as $aday ) {
			$zemin = '' === $zemin ? $aday : $zemin;
		}
		$vurgu = $al( 'accent' );
		$vurgu = '' === $vurgu ? '#c9a84c' : $vurgu;

		// Galerinin başlık rengi değiştirilmemişse (açık zemin için koyu varsayılan) bölümün yazı rengi kullanılır.
		$galeri = get_option( 'qrmgm_settings', array() );
		$css    = '';
		foreach ( array( 'title' => '#0f172a', 'desc' => '#475569' ) as $alan => $varsayilan ) {
			$renk = is_array( $galeri ) && isset( $galeri[ $alan . '_color' ] ) ? self::renk( $galeri[ $alan . '_color' ] ) : '';
			if ( '' === $renk || $varsayilan === $renk ) {
				$css .= '.qas-bolum--galeri .qrmgm-section-' . $alan . '{color:inherit}';
			}
		}

		return $css . 'body.qrms-ana-sayfa{--qas-sayfa:' . $zemin . ';--qas-yazi:' . self::yazi_rengi( $zemin ) . ';--qas-vurgu:' . $vurgu . ';--qas-vurgu-yazi:' . self::yazi_rengi( $vurgu ) . '}';
	}

	/**
	 * Zemine göre okunur yazı rengi (WCAG parlaklık oranı yüksek olan).
	 *
	 * @param string $zemin Hex renk.
	 * @return string
	 */
	public static function yazi_rengi( $zemin ) {
		$hex = ltrim( (string) $zemin, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		$parlaklik = 0;
		foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $agirlik ) {
			$k          = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
			$parlaklik += $agirlik * ( $k <= 0.03928 ? $k / 12.92 : pow( ( $k + 0.055 ) / 1.055, 2.4 ) );
		}

		return $parlaklik > 0.19 ? '#1d1c19' : '#f5f0e8';
	}

	/* ------------------------------------------------------------------ *
	 * Çeviri
	 * ------------------------------------------------------------------ */

	/**
	 * Yöneticinin yazdığı metnin geçerli dildeki karşılığı.
	 *
	 * @param string $metin Türkçe metin.
	 * @return string
	 */
	public static function cevir( $metin ) {
		return function_exists( 'rma_ceviri_ui' ) ? rma_ceviri_ui( $metin ) : (string) $metin;
	}

	/**
	 * Bölüm başlıklarını, serbest metinleri ve butonları çeviri kataloğuna ekler.
	 *
	 * @param string[] $metinler Katalog.
	 * @return string[]
	 */
	public static function ceviri_katalogu( $metinler ) {
		$ek   = array();
		$ayar = self::ayarlar();

		foreach ( $ayar['bolumler'] as $b ) {
			$ek[] = $b['baslik'];

			if ( 'serbest' === $b['tip'] ) {
				$ek[] = $b['buton_metni'];
				foreach ( self::paragraflar( $b['metin'] ) as $satirlar ) {
					$ek = array_merge( $ek, $satirlar );
				}
			}
		}

		return array_values( array_unique( array_merge( (array) $metinler, array_filter( $ek, 'strlen' ) ) ) );
	}

	/* ------------------------------------------------------------------ *
	 * Taşıma
	 * ------------------------------------------------------------------ */

	/**
	 * Kimlikleri eşlenmiş paket değerini bu siteye uyarlar.
	 *
	 * "Geri dön" seçeneği hedef sitenin içe aktarmadan önceki ön sayfasını
	 * gösterir; hedefte seçili bir ön sayfa yoksa paketteki (eşlenmiş) kullanılır.
	 *
	 * @param mixed $deger   Paketteki değer.
	 * @param array $hedef   Hedefin ön sayfa ayarı { show_on_front, page_on_front }.
	 * @param mixed $mevcut  Hedefte kayıtlı ayar (varsa).
	 * @return array<string,mixed>
	 */
	public static function iceri_al( $deger, array $hedef, $mevcut = null ) {
		$yeni   = self::temizle( is_array( $deger ) ? $deger : array() );
		$mevcut = is_array( $mevcut ) ? self::temizle( $mevcut ) : null;
		$on     = 'page' === $hedef['show_on_front'] ? (int) $hedef['page_on_front'] : 0;

		if ( ! $yeni['sayfa_id'] ) {
			// Sayfalar taşınmadı: hedefin yayın durumu olduğu gibi kalır.
			$yeni['etkin']    = $mevcut ? $mevcut['etkin'] : false;
			$yeni['sayfa_id'] = $mevcut ? $mevcut['sayfa_id'] : 0;
			$yeni['onceki']   = $mevcut ? $mevcut['onceki'] : array( 'show_on_front' => 'posts', 'page_on_front' => 0 );

			return $yeni;
		}

		if ( $on && $mevcut && $on === $mevcut['sayfa_id'] ) {
			// Hedefte zaten Ana Sayfa açıktı: ilk seferde saklanan ön sayfa korunur.
			$yeni['onceki'] = $mevcut['onceki'];
		} elseif ( $on ) {
			$yeni['onceki'] = array( 'show_on_front' => 'page', 'page_on_front' => $on );
		}

		if ( ! $yeni['onceki']['page_on_front'] || $yeni['onceki']['page_on_front'] === $yeni['sayfa_id'] ) {
			$yeni['onceki'] = array( 'show_on_front' => 'posts', 'page_on_front' => 0 );
		}

		return $yeni;
	}

	/**
	 * İstek içi durumu sıfırlar (testler için).
	 *
	 * @return void
	 */
	public static function sifirla() {
		self::$mod   = null;
		self::$parca = null;
	}
}

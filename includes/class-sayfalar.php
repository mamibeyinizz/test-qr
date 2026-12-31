<?php
/**
 * Sayfalar: hazır kurumsal sayfalar (Hakkımızda) ve yönetim ekranı.
 *
 * Sayfa tek option'dan beslenir ve [qrms_hakkimizda] kısa koduyla basılır.
 * Boş bırakılan hiçbir alan ön yüzde yer kaplamaz.
 *
 * @package QR_Menu_Suite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sayfalar ekranı + Hakkımızda kısa kodu.
 */
final class QRMS_Sayfalar {

	const SLUG        = 'qrms-sayfalar';
	const OPTION      = 'qrms_hakkimizda';
	const OPTION_PAGE = 'qrms_hakkimizda_sayfa';
	const SHORTCODE   = 'qrms_hakkimizda';
	const NONCE       = 'qrms_sayfalar_kaydet';

	/** Listelerde en fazla satır. */
	const EN_COK = array(
		'rakamlar' => 6,
		'degerler' => 8,
		'ekip'     => 12,
	);

	/**
	 * Kancaları bağlar.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'on_yuz_varliklari' ) );
		add_filter( 'rma_ceviri_ui_metinleri', array( __CLASS__, 'ceviri_katalogu' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 20 );
		add_filter( 'qrms_menu_row_slugs', array( __CLASS__, 'menu_row' ) );
		add_filter( 'qrms_premium_shell_nav', array( __CLASS__, 'shell_nav' ), 6 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'yonetim_varliklari' ) );
		add_action( 'admin_post_' . self::NONCE, array( __CLASS__, 'handle_kaydet' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Ayarlar
	 * ------------------------------------------------------------------ */

	/**
	 * Alan şeması: anahtar => tür.
	 *
	 * @return array<string,string>
	 */
	private static function alanlar() {
		return array(
			'yayin'        => 'onay',
			'menu_adi'     => 'metin',
			'kapak'        => 'gorsel',
			'kapak_baslik' => 'metin',
			'kapak_alt'    => 'metin',
			'kapak_boy'    => 'secim',
			'karartma'     => 'sayi',
			'hikaye_baslik' => 'metin',
			'hikaye'       => 'uzun',
			'hikaye_gorsel' => 'gorsel',
			'hikaye_yon'   => 'secim',
			'rakamlar'     => 'liste',
			'misyon'       => 'uzun',
			'vizyon'       => 'uzun',
			'deger_baslik' => 'metin',
			'degerler'     => 'liste',
			'ekip_baslik'  => 'metin',
			'ekip'         => 'liste',
			'soz'          => 'uzun',
			'soz_ad'       => 'metin',
			'soz_gorev'    => 'metin',
			'foto_baslik'  => 'metin',
			'fotolar'      => 'gorseller',
			'saatler'      => 'onay',
			'iletisim'     => 'onay',
			'buton_metin'  => 'metin',
			'buton_url'    => 'url',
			'hiza'         => 'secim',
			'vurgu'        => 'renk',
			'sira'         => 'sira',
		);
	}

	/**
	 * Sıralanabilir bölümler.
	 *
	 * @return array<string,string>
	 */
	private static function bolumler() {
		return array(
			'hikaye'   => __( 'Hikâyemiz', 'qrms' ),
			'rakamlar' => __( 'Rakamlarla biz', 'qrms' ),
			'misyon'   => __( 'Misyon ve vizyon', 'qrms' ),
			'degerler' => __( 'Değerlerimiz', 'qrms' ),
			'ekip'     => __( 'Ekibimiz', 'qrms' ),
			'soz'      => __( 'Şefin / kurucunun sözü', 'qrms' ),
			'fotolar'  => __( 'Fotoğraflar', 'qrms' ),
			'saatler'  => __( 'Çalışma saatleri', 'qrms' ),
			'iletisim' => __( 'İletişim', 'qrms' ),
		);
	}

	/**
	 * Seçim alanlarının izinli değerleri (ilki varsayılan).
	 *
	 * @return array<string,array<string,string>>
	 */
	private static function secenekler() {
		return array(
			'kapak_boy'  => array(
				'orta' => __( 'Orta', 'qrms' ),
				'kisa' => __( 'Kısa', 'qrms' ),
				'uzun' => __( 'Uzun', 'qrms' ),
			),
			'hikaye_yon' => array(
				'sag' => __( 'Görsel sağda', 'qrms' ),
				'sol' => __( 'Görsel solda', 'qrms' ),
				'ust' => __( 'Görsel üstte', 'qrms' ),
			),
			'hiza'       => array(
				'orta' => __( 'Başlıklar ortada', 'qrms' ),
				'sol'  => __( 'Başlıklar solda', 'qrms' ),
			),
		);
	}

	/**
	 * Liste alanlarının sütunları.
	 *
	 * @return array<string,array<string,array{0:string,1:string}>>
	 */
	private static function sutunlar() {
		return array(
			'rakamlar' => array(
				'sayi'   => array( 'metin', __( 'Rakam (ör. 15+)', 'qrms' ) ),
				'etiket' => array( 'metin', __( 'Açıklama (ör. yıllık deneyim)', 'qrms' ) ),
			),
			'degerler' => array(
				'baslik' => array( 'metin', __( 'Başlık', 'qrms' ) ),
				'metin'  => array( 'uzun', __( 'Açıklama', 'qrms' ) ),
			),
			'ekip'     => array(
				'foto'  => array( 'gorsel', __( 'Fotoğraf', 'qrms' ) ),
				'ad'    => array( 'metin', __( 'Ad soyad', 'qrms' ) ),
				'gorev' => array( 'metin', __( 'Görev', 'qrms' ) ),
			),
		);
	}

	/**
	 * Tek değeri türüne göre temizler.
	 *
	 * @param string $tur   Alan türü.
	 * @param mixed  $deger Ham değer.
	 * @return mixed
	 */
	private static function deger_temizle( $tur, $deger ) {
		$duz = is_scalar( $deger ) ? (string) $deger : '';

		switch ( $tur ) {
			case 'onay':
				return $duz ? 1 : 0;
			case 'gorsel':
				return absint( $duz );
			case 'gorseller':
				return implode( ',', array_slice( array_filter( array_map( 'absint', explode( ',', $duz ) ) ), 0, 24 ) );
			case 'uzun':
				return mb_substr( sanitize_textarea_field( $duz ), 0, 4000 );
			case 'url':
				return esc_url_raw( trim( $duz ), array( 'http', 'https', 'tel', 'mailto' ) );
			case 'renk':
				return (string) sanitize_hex_color( $duz );
			case 'sayi':
				return min( 90, absint( '' === $duz ? 45 : $duz ) );
			default:
				return mb_substr( sanitize_text_field( $duz ), 0, 200 );
		}
	}

	/**
	 * Ham diziyi ayar dizisine çevirir.
	 *
	 * @param mixed $ham Ham girdi.
	 * @return array<string,mixed>
	 */
	public static function temizle( $ham ) {
		$ham    = is_array( $ham ) ? $ham : array();
		$secim  = self::secenekler();
		$sutun  = self::sutunlar();
		$cikti  = array();

		foreach ( self::alanlar() as $k => $tur ) {
			$v = isset( $ham[ $k ] ) ? $ham[ $k ] : '';

			if ( 'secim' === $tur ) {
				$v           = is_scalar( $v ) ? (string) $v : '';
				$cikti[ $k ] = isset( $secim[ $k ][ $v ] ) ? $v : (string) key( $secim[ $k ] );
			} elseif ( 'liste' === $tur ) {
				$satirlar = array();
				foreach ( is_array( $v ) ? $v : array() as $satir ) {
					$temiz = array();
					foreach ( $sutun[ $k ] as $s => $tanim ) {
						$temiz[ $s ] = self::deger_temizle( $tanim[0], isset( $satir[ $s ] ) ? $satir[ $s ] : '' );
					}
					if ( array_filter( $temiz ) && count( $satirlar ) < self::EN_COK[ $k ] ) {
						$satirlar[] = $temiz;
					}
				}
				$cikti[ $k ] = $satirlar;
			} elseif ( 'sira' === $tur ) {
				$sira = array();
				foreach ( array_keys( self::bolumler() ) as $i => $b ) {
					$sira[ $b ] = isset( $v[ $b ] ) && is_scalar( $v[ $b ] ) ? min( 99, absint( $v[ $b ] ) ) : $i + 1;
				}
				$cikti[ $k ] = $sira;
			} else {
				$cikti[ $k ] = self::deger_temizle( $tur, $v );
			}
		}

		return $cikti;
	}

	/**
	 * Kayıtlı ayarlar.
	 *
	 * @return array<string,mixed>
	 */
	public static function ayarlar() {
		return self::temizle( get_option( self::OPTION, array() ) );
	}

	/* ------------------------------------------------------------------ *
	 * Ön yüz
	 * ------------------------------------------------------------------ */

	/**
	 * Stil yalnız kısa kodu taşıyan sayfada yüklenir.
	 *
	 * @return void
	 */
	public static function on_yuz_varliklari() {
		$post = is_singular() ? get_post() : null;

		if ( $post && has_shortcode( $post->post_content, self::SHORTCODE ) ) {
			self::stil();
		}
	}

	/**
	 * Stil dosyasını kuyruğa alır.
	 *
	 * @return void
	 */
	private static function stil() {
		wp_enqueue_style( 'qrms-sayfalar', QRMS_PLUGIN_URL . 'assets/css/sayfalar.css', array(), QRMS_Helpers::asset_version( 'assets/css/sayfalar.css' ) );
	}

	/**
	 * Metni çeviri modülünden geçirir.
	 *
	 * @param string $metin Metin.
	 * @return string
	 */
	private static function t( $metin ) {
		return function_exists( 'rma_ceviri_modul' ) ? (string) rma_ceviri_modul( 'ui_string', (string) $metin ) : (string) $metin;
	}

	/**
	 * Girilen metinleri çeviri kataloğuna ekler.
	 *
	 * @param string[] $metinler Katalog.
	 * @return string[]
	 */
	public static function ceviri_katalogu( $metinler ) {
		$a = self::ayarlar();
		array_walk_recursive(
			$a,
			static function ( $v, $k ) use ( &$metinler ) {
				if ( is_string( $v ) && '' !== $v && ! in_array( $k, array( 'fotolar', 'vurgu', 'buton_url', 'kapak_boy', 'hikaye_yon', 'hiza' ), true ) ) {
					$metinler[] = $v;
				}
			}
		);

		return $metinler;
	}

	/**
	 * Görsel etiketi.
	 *
	 * @param int    $id    Ek kimliği.
	 * @param string $boy   Boyut.
	 * @param array  $attrs Ek nitelikler.
	 * @return string
	 */
	private static function img( $id, $boy = 'large', array $attrs = array() ) {
		return $id ? (string) wp_get_attachment_image( $id, $boy, false, $attrs + array( 'loading' => 'lazy' ) ) : '';
	}

	/**
	 * Paragraflar (kaçışlanmış).
	 *
	 * @param string $metin Düz metin.
	 * @return string
	 */
	private static function p( $metin ) {
		return '' === $metin ? '' : wpautop( esc_html( self::t( $metin ) ) );
	}

	/**
	 * Bölüm başlığı.
	 *
	 * @param string $metin Başlık.
	 * @return string
	 */
	private static function h2( $metin ) {
		return '' === $metin ? '' : '<h2>' . esc_html( self::t( $metin ) ) . '</h2>';
	}

	/**
	 * Tek bölümün HTML'i; veri yoksa boş.
	 *
	 * @param string $b Bölüm.
	 * @param array  $a Ayarlar.
	 * @return string
	 */
	private static function bolum( $b, array $a ) {
		$ic = '';

		switch ( $b ) {
			case 'hikaye':
				$gorsel = self::img( $a['hikaye_gorsel'] );
				if ( '' === $a['hikaye'] && '' === $gorsel ) {
					return '';
				}
				$ic = '<div class="qhk-hikaye qhk-hikaye--' . esc_attr( $a['hikaye_yon'] ) . ( $gorsel ? '' : ' qhk-hikaye--tek' ) . '">'
					. '<div>' . self::h2( $a['hikaye_baslik'] ) . self::p( $a['hikaye'] ) . '</div>'
					. ( $gorsel ? '<figure>' . $gorsel . '</figure>' : '' ) . '</div>';
				break;
			case 'rakamlar':
				foreach ( $a['rakamlar'] as $r ) {
					$ic .= '<li><strong>' . esc_html( $r['sayi'] ) . '</strong><span>' . esc_html( self::t( $r['etiket'] ) ) . '</span></li>';
				}
				$ic = $ic ? '<ul class="qhk-rakam">' . $ic . '</ul>' : '';
				break;
			case 'misyon':
				foreach ( array( 'misyon' => __( 'Misyonumuz', 'qrms' ), 'vizyon' => __( 'Vizyonumuz', 'qrms' ) ) as $k => $ad ) {
					if ( '' !== $a[ $k ] ) {
						$ic .= '<div class="qhk-kart"><h3>' . esc_html( self::t( $ad ) ) . '</h3>' . self::p( $a[ $k ] ) . '</div>';
					}
				}
				$ic = $ic ? '<div class="qhk-izgara">' . $ic . '</div>' : '';
				break;
			case 'degerler':
				foreach ( $a['degerler'] as $d ) {
					$ic .= '<div class="qhk-kart"><h3>' . esc_html( self::t( $d['baslik'] ) ) . '</h3>' . self::p( $d['metin'] ) . '</div>';
				}
				$ic = $ic ? self::h2( $a['deger_baslik'] ) . '<div class="qhk-izgara">' . $ic . '</div>' : '';
				break;
			case 'ekip':
				foreach ( $a['ekip'] as $e ) {
					$ic .= '<figure>' . self::img( $e['foto'], 'medium' ) . '<figcaption><strong>' . esc_html( $e['ad'] ) . '</strong><span>' . esc_html( self::t( $e['gorev'] ) ) . '</span></figcaption></figure>';
				}
				$ic = $ic ? self::h2( $a['ekip_baslik'] ) . '<div class="qhk-ekip">' . $ic . '</div>' : '';
				break;
			case 'soz':
				if ( '' !== $a['soz'] ) {
					$imza = trim( $a['soz_ad'] . ( '' !== $a['soz_gorev'] ? ', ' . self::t( $a['soz_gorev'] ) : '' ), ', ' );
					$ic   = '<blockquote class="qhk-soz">' . self::p( $a['soz'] ) . ( '' !== $imza ? '<cite>' . esc_html( $imza ) . '</cite>' : '' ) . '</blockquote>';
				}
				break;
			case 'fotolar':
				foreach ( array_filter( explode( ',', $a['fotolar'] ) ) as $id ) {
					$g   = self::img( (int) $id, 'medium_large' );
					$ic .= $g ? '<figure>' . $g . '</figure>' : '';
				}
				$ic = $ic ? self::h2( $a['foto_baslik'] ) . '<div class="qhk-foto">' . $ic . '</div>' : '';
				break;
			case 'saatler':
				$ic = $a['saatler'] && shortcode_exists( 'qr_calisma_saatleri' ) ? do_shortcode( '[qr_calisma_saatleri]' ) : '';
				break;
			case 'iletisim':
				$ic = $a['iletisim'] && shortcode_exists( 'qrms_iletisim' ) ? do_shortcode( '[qrms_iletisim]' ) : '';
				break;
		}

		return $ic ? '<section class="qhk-bolum qhk-bolum--' . esc_attr( $b ) . '">' . $ic . '</section>' : '';
	}

	/**
	 * [qrms_hakkimizda].
	 *
	 * @return string
	 */
	public static function render_shortcode() {
		$a = self::ayarlar();
		self::stil();

		$kapak = '';
		if ( $a['kapak'] || '' !== $a['kapak_baslik'] || '' !== $a['kapak_alt'] ) {
			$gorsel = self::img( $a['kapak'], 'full', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width:1100px) 100vw, 1100px' ) );
			$kapak  = '<header class="qhk-kapak qhk-kapak--' . esc_attr( $a['kapak_boy'] ) . ( $gorsel ? ' qhk-kapak--gorsel' : '' ) . '" style="--qhk-karartma:' . esc_attr( (string) ( $a['karartma'] / 100 ) ) . '">' . $gorsel . '<div>'
				. ( '' !== $a['kapak_baslik'] ? '<h1>' . esc_html( self::t( $a['kapak_baslik'] ) ) . '</h1>' : '' )
				. ( '' !== $a['kapak_alt'] ? '<p>' . esc_html( self::t( $a['kapak_alt'] ) ) . '</p>' : '' )
				. '</div></header>';
		}

		$sira = $a['sira'];
		asort( $sira );
		$govde = '';
		foreach ( array_keys( $sira ) as $b ) {
			$govde .= self::bolum( $b, $a );
		}

		if ( '' !== $a['buton_metin'] && '' !== $a['buton_url'] ) {
			$govde .= '<p class="qhk-buton"><a href="' . esc_url( $a['buton_url'], array( 'http', 'https', 'tel', 'mailto' ) ) . '">' . esc_html( self::t( $a['buton_metin'] ) ) . '</a></p>';
		}

		if ( '' === $kapak && '' === $govde ) {
			return current_user_can( 'manage_options' )
				? '<p class="qhk-bos">' . esc_html__( 'Bu sayfa boş. Yönetim → QR Menu Suite → Sayfalar ekranından doldurun.', 'qrms' ) . '</p>'
				: '';
		}

		$stil = '' !== $a['vurgu'] ? ' style="--qhk-vurgu:' . esc_attr( $a['vurgu'] ) . '"' : '';

		return '<div class="qhk qhk--' . esc_attr( $a['hiza'] ) . '"' . $stil . '>' . $kapak . $govde . '</div>';
	}

	/* ------------------------------------------------------------------ *
	 * Sayfa ve menü eşitlemesi
	 * ------------------------------------------------------------------ */

	/**
	 * Yayın durumuna göre sayfayı ve header menü bağlantısını ayarlar.
	 *
	 * @param array $a Ayarlar.
	 * @return void
	 */
	public static function sayfayi_esitle( array $a ) {
		$id     = absint( get_option( self::OPTION_PAGE, 0 ) );
		$durum  = $id ? get_post_status( $id ) : false;
		$baslik = '' !== $a['menu_adi'] ? $a['menu_adi'] : __( 'Hakkımızda', 'qrms' );

		if ( ! $a['yayin'] ) {
			if ( $id && $durum ) {
				foreach ( wp_get_associated_nav_menu_items( $id, 'post_type', 'page' ) as $oge ) {
					wp_delete_post( (int) $oge, true );
				}
				if ( 'publish' === $durum ) {
					wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) );
				}
			}
			return;
		}

		if ( ! $durum || 'trash' === $durum ) {
			$id = 0;
			// Elle açılmış ama boş bırakılmış sayfa varsa o kullanılır.
			foreach ( array( 'hakkimizda', 'hakkinizda' ) as $slug ) {
				$var = get_page_by_path( $slug );
				if ( $var && 'trash' !== $var->post_status && ( '' === trim( $var->post_content ) || has_shortcode( $var->post_content, self::SHORTCODE ) ) ) {
					$id = (int) $var->ID;
					delete_post_meta( $id, '_elementor_edit_mode' );
					break;
				}
			}
		}

		$veri = array(
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => $baslik,
		);
		if ( $id ) {
			// Menü adı değiştiyse, elle farklı adlandırılmamış menü öğeleri de güncellenir.
			$eski = (string) get_post_field( 'post_title', $id );
			if ( $eski !== $baslik ) {
				foreach ( wp_get_associated_nav_menu_items( $id, 'post_type', 'page' ) as $oge ) {
					if ( (string) get_post_field( 'post_title', $oge ) === $eski ) {
						wp_update_post( array( 'ID' => (int) $oge, 'post_title' => $baslik ) );
					}
				}
			}
			$veri['ID'] = $id;
			$mevcut     = (string) get_post_field( 'post_content', $id );
			if ( ! has_shortcode( $mevcut, self::SHORTCODE ) ) {
				$veri['post_content'] = trim( $mevcut . "\n[" . self::SHORTCODE . ']' );
			}
			wp_update_post( $veri );
		} else {
			$veri['post_name']    = 'hakkimizda';
			$veri['post_content'] = '[' . self::SHORTCODE . ']';
			$id                   = (int) wp_insert_post( $veri );
		}

		if ( $id ) {
			update_option( self::OPTION_PAGE, $id );
			self::menuye_bagla( $id, $baslik );
		}
	}

	/**
	 * Header menüsünde "#" bağlantılı Hakkımızda öğesini sayfaya bağlar; yoksa ekler.
	 *
	 * @param int    $sayfa  Sayfa kimliği.
	 * @param string $baslik Menü başlığı.
	 * @return void
	 */
	private static function menuye_bagla( $sayfa, $baslik ) {
		$header = get_option( 'hfb_header_options', array() );
		$menu   = is_array( $header ) && ! empty( $header['menu_id'] ) ? (int) $header['menu_id'] : 0;

		if ( ! $menu || wp_get_associated_nav_menu_items( $sayfa, 'post_type', 'page' ) ) {
			return;
		}

		$items = wp_get_nav_menu_items( $menu );
		$items = $items ? $items : array();
		$hedef = null;

		foreach ( $items as $item ) {
			$ad  = mb_strtolower( trim( (string) $item->title ), 'UTF-8' );
			$url = trim( (string) $item->url );
			if ( 0 === strpos( $ad, 'hakk' ) && ( '' === $url || '#' === $url ) ) {
				$hedef = $item;
				break;
			}
		}

		wp_update_nav_menu_item(
			$menu,
			$hedef ? (int) $hedef->db_id : 0,
			array(
				'menu-item-type'      => 'post_type',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $sayfa,
				'menu-item-title'     => $hedef ? (string) $hedef->title : $baslik,
				'menu-item-position'  => $hedef ? (int) $hedef->menu_order : count( $items ) + 1,
				'menu-item-status'    => 'publish',
			)
		);
	}

	/* ------------------------------------------------------------------ *
	 * Yönetim
	 * ------------------------------------------------------------------ */

	/**
	 * Menü kaydı.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_submenu_page( QRMS_Admin::MENU_SLUG, __( 'Sayfalar', 'qrms' ), __( 'Sayfalar', 'qrms' ), QRMS_Admin::CAPABILITY, self::SLUG, array( __CLASS__, 'render_page' ) );
	}

	/**
	 * Menü beyaz listesi.
	 *
	 * @param string[] $slugs Slug listesi.
	 * @return string[]
	 */
	public static function menu_row( $slugs ) {
		$slugs[] = self::SLUG;

		return $slugs;
	}

	/**
	 * Panel kenar çubuğunda Ana Sayfa'nın altı.
	 *
	 * @param array $rows Menü satırları.
	 * @return array
	 */
	public static function shell_nav( $rows ) {
		if ( ! current_user_can( QRMS_Admin::CAPABILITY ) ) {
			return $rows;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$satir = array(
			'type'     => 'link',
			'label'    => __( 'Sayfalar', 'qrms' ),
			'url'      => admin_url( 'admin.php?page=' . self::SLUG ),
			'current'  => self::SLUG === $page,
			'dashicon' => 'dashicons-admin-page',
		);

		$rows = array_values( (array) $rows );
		foreach ( $rows as $i => $row ) {
			if ( isset( $row['url'] ) && false !== strpos( $row['url'], 'page=qrms-ana-sayfa' ) ) {
				array_splice( $rows, $i + 1, 0, array( $satir ) );

				return $rows;
			}
		}
		$rows[] = $satir;

		return $rows;
	}

	/**
	 * Ekran varlıkları.
	 *
	 * @return void
	 */
	public static function yonetim_varliklari() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || self::SLUG !== $_GET['page'] ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script( 'qrms-sayfalar-admin', QRMS_PLUGIN_URL . 'assets/js/sayfalar-admin.js', array(), QRMS_Helpers::asset_version( 'assets/js/sayfalar-admin.js' ), true );
		wp_register_style( 'qrms-sayfalar-admin', false, array(), QRMS_Helpers::asset_version( 'assets/js/sayfalar-admin.js' ) );
		wp_enqueue_style( 'qrms-sayfalar-admin' );
		wp_add_inline_style(
			'qrms-sayfalar-admin',
			'.qsf .qrms-card{max-width:860px}.qsf .qrms-input,.qsf textarea{width:100%;max-width:100%}.qsf-satir{border:1px solid rgba(127,127,127,.3);border-radius:10px;margin:0 0 10px;padding:12px;display:grid;gap:8px}'
			. '.qsf-onizleme{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 6px}.qsf-onizleme img{width:72px;height:72px;object-fit:cover;border-radius:8px}.qsf-kaydet{position:sticky;bottom:12px;z-index:5}.qsf-sira input{width:70px}'
		);
	}

	/**
	 * Kaydetme.
	 *
	 * @return void
	 */
	public static function handle_kaydet() {
		if ( ! current_user_can( QRMS_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'Bu sayfayı görüntüleme yetkiniz yok.', 'qrms' ), 403 );
		}
		check_admin_referer( self::NONCE );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- temizle() alan alan temizler.
		$a = self::temizle( isset( $_POST['qsf'] ) ? wp_unslash( $_POST['qsf'] ) : array() );
		update_option( self::OPTION, $a, false );
		self::sayfayi_esitle( $a );
		do_action( 'litespeed_purge_all' );

		wp_safe_redirect( add_query_arg( 'kaydedildi', '1', admin_url( 'admin.php?page=' . self::SLUG ) ) );
		exit;
	}

	/**
	 * Tek form alanı.
	 *
	 * @param string $ad    name niteliği.
	 * @param string $tur   Alan türü.
	 * @param mixed  $deger Değer.
	 * @param string $etiket Etiket.
	 * @return void
	 */
	private static function alan( $ad, $tur, $deger, $etiket ) {
		echo '<div class="qrms-field">';

		if ( 'onay' === $tur ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $ad ) . '" value="1"' . checked( (bool) $deger, true, false ) . '> ' . esc_html( $etiket ) . '</label></div>';
			return;
		}

		echo '<label class="qrms-label">' . esc_html( $etiket ) . '</label>';

		if ( 'gorsel' === $tur || 'gorseller' === $tur ) {
			echo '<div data-qsf-gorsel="' . ( 'gorseller' === $tur ? 'cok' : 'tek' ) . '"><div class="qsf-onizleme">';
			foreach ( array_filter( explode( ',', (string) $deger ) ) as $id ) {
				echo wp_get_attachment_image( (int) $id, 'thumbnail' );
			}
			echo '</div><input type="hidden" name="' . esc_attr( $ad ) . '" value="' . esc_attr( $deger ? (string) $deger : '' ) . '">';
			echo '<button type="button" class="button" data-qsf-sec>' . esc_html__( 'Görsel seç', 'qrms' ) . '</button> <button type="button" class="button-link" data-qsf-sil>' . esc_html__( 'Kaldır', 'qrms' ) . '</button></div>';
		} elseif ( 'uzun' === $tur ) {
			echo '<textarea rows="4" class="qrms-input" name="' . esc_attr( $ad ) . '">' . esc_textarea( (string) $deger ) . '</textarea>';
		} elseif ( 'secim' === $tur ) {
			echo '<select name="' . esc_attr( $ad ) . '">';
			preg_match( '/\[(\w+)\]$/', $ad, $m );
			$tum = self::secenekler();
			foreach ( $tum[ $m[1] ] as $v => $metin ) {
				echo '<option value="' . esc_attr( $v ) . '"' . selected( $deger, $v, false ) . '>' . esc_html( $metin ) . '</option>';
			}
			echo '</select>';
		} else {
			$tip = array(
				'sayi' => 'number',
				'renk' => 'color',
				'url'  => 'text',
			);
			$v   = 'renk' === $tur && '' === $deger ? '#c9a84c' : $deger;
			echo '<input type="' . esc_attr( isset( $tip[ $tur ] ) ? $tip[ $tur ] : 'text' ) . '" class="' . ( 'renk' === $tur ? '' : 'qrms-input' ) . '" name="' . esc_attr( $ad ) . '" value="' . esc_attr( (string) $v ) . '">';
		}

		echo '</div>';
	}

	/**
	 * Tekrarlanan satır listesi.
	 *
	 * @param string $k        Alan anahtarı.
	 * @param array  $satirlar Kayıtlı satırlar.
	 * @return void
	 */
	private static function liste( $k, array $satirlar ) {
		$sutun = self::sutunlar();
		$bas   = static function ( $i, array $satir ) use ( $k, $sutun ) {
			echo '<div class="qsf-satir">';
			foreach ( $sutun[ $k ] as $s => $tanim ) {
				self::alan( "qsf[$k][$i][$s]", $tanim[0], isset( $satir[ $s ] ) ? $satir[ $s ] : '', $tanim[1] );
			}
			echo '<button type="button" class="button-link" data-qsf-cikar>' . esc_html__( 'Satırı kaldır', 'qrms' ) . '</button></div>';
		};

		echo '<div data-qsf-liste data-en-cok="' . (int) self::EN_COK[ $k ] . '"><div data-qsf-satirlar>';
		foreach ( $satirlar as $i => $satir ) {
			$bas( $i, $satir );
		}
		echo '</div><template>';
		$bas( '__i__', array() );
		echo '</template><button type="button" class="button" data-qsf-ekle>' . esc_html__( 'Satır ekle', 'qrms' ) . '</button></div>';
	}

	/**
	 * Yönetim ekranı.
	 *
	 * @return void
	 */
	public static function render_page() {
		$a  = self::ayarlar();
		$id = absint( get_option( self::OPTION_PAGE, 0 ) );
		// Alan adı => etiket; kartlar halinde.
		$kartlar = array(
			__( 'Yayın', 'qrms' )                   => array(
				'yayin'    => __( 'Hakkımızda sayfasını yayınla ve header menüye ekle', 'qrms' ),
				'menu_adi' => __( 'Sayfa / menü adı (boşsa "Hakkımızda")', 'qrms' ),
			),
			__( 'Kapak', 'qrms' )                   => array(
				'kapak'        => __( 'Kapak görseli', 'qrms' ),
				'kapak_baslik' => __( 'Büyük başlık', 'qrms' ),
				'kapak_alt'    => __( 'Alt başlık', 'qrms' ),
				'kapak_boy'    => __( 'Kapak yüksekliği', 'qrms' ),
				'karartma'     => __( 'Görsel karartma (%0–90)', 'qrms' ),
			),
			__( 'Hikâyemiz', 'qrms' )               => array(
				'hikaye_baslik' => __( 'Başlık', 'qrms' ),
				'hikaye'        => __( 'Metin (boş satır yeni paragraf)', 'qrms' ),
				'hikaye_gorsel' => __( 'Görsel', 'qrms' ),
				'hikaye_yon'    => __( 'Görsel konumu', 'qrms' ),
			),
			__( 'Rakamlarla biz', 'qrms' )          => array( 'rakamlar' => '' ),
			__( 'Misyon ve vizyon', 'qrms' )        => array(
				'misyon' => __( 'Misyon', 'qrms' ),
				'vizyon' => __( 'Vizyon', 'qrms' ),
			),
			__( 'Değerlerimiz', 'qrms' )            => array(
				'deger_baslik' => __( 'Bölüm başlığı', 'qrms' ),
				'degerler'     => '',
			),
			__( 'Ekibimiz', 'qrms' )                => array(
				'ekip_baslik' => __( 'Bölüm başlığı', 'qrms' ),
				'ekip'        => '',
			),
			__( 'Şefin / kurucunun sözü', 'qrms' )  => array(
				'soz'       => __( 'Söz', 'qrms' ),
				'soz_ad'    => __( 'Ad soyad', 'qrms' ),
				'soz_gorev' => __( 'Görev', 'qrms' ),
			),
			__( 'Fotoğraflar', 'qrms' )             => array(
				'foto_baslik' => __( 'Bölüm başlığı', 'qrms' ),
				'fotolar'     => __( 'Görseller (en fazla 24)', 'qrms' ),
			),
			__( 'Ek bölümler ve buton', 'qrms' )    => array(
				'saatler'     => __( 'Çalışma saatlerini göster', 'qrms' ),
				'iletisim'    => __( 'İletişim kartı ve haritayı göster', 'qrms' ),
				'buton_metin' => __( 'Buton yazısı', 'qrms' ),
				'buton_url'   => __( 'Buton bağlantısı (https://, tel:, mailto:)', 'qrms' ),
			),
			__( 'Görünüm', 'qrms' )                 => array(
				'hiza'  => __( 'Başlık hizası', 'qrms' ),
				'vurgu' => __( 'Vurgu rengi', 'qrms' ),
			),
		);
		$turler  = self::alanlar();

		echo '<div class="wrap qrms-wrap qsf"><h1>' . esc_html__( 'Sayfalar', 'qrms' ) . '</h1>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['kaydedildi'] ) ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Kaydedildi.', 'qrms' ) . '</p></div>';
		}

		echo '<div class="qrms-card"><h2 class="qrms-card-title">' . esc_html__( 'Diğer sayfalar', 'qrms' ) . '</h2><p>';
		if ( QRMS_Ana_Sayfa::modul_yuklu( 'header-footer-builder' ) ) {
			echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=qrms-module-header-footer-builder&tab=iletisim' ) ) . '">' . esc_html__( 'İletişim sayfası', 'qrms' ) . '</a> ';
		}
		if ( QRMS_Ana_Sayfa::modul_yuklu( 'qr-galeri' ) ) {
			echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=qrms-module-qr-galeri' ) ) . '">' . esc_html__( 'Galeri', 'qrms' ) . '</a> ';
		}
		if ( $id && 'publish' === get_post_status( $id ) ) {
			echo '<a class="button" target="_blank" rel="noopener" href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html__( 'Hakkımızda sayfasını gör', 'qrms' ) . '</a>';
		}
		echo '</p></div>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="' . esc_attr( self::NONCE ) . '">';
		wp_nonce_field( self::NONCE );

		foreach ( $kartlar as $baslik => $alanlar ) {
			echo '<div class="qrms-card"><h2 class="qrms-card-title">' . esc_html( $baslik ) . '</h2>';
			foreach ( $alanlar as $k => $etiket ) {
				if ( 'liste' === $turler[ $k ] ) {
					self::liste( $k, $a[ $k ] );
				} else {
					self::alan( "qsf[$k]", $turler[ $k ], $a[ $k ], $etiket );
				}
			}
			echo '</div>';
		}

		echo '<div class="qrms-card qsf-sira"><h2 class="qrms-card-title">' . esc_html__( 'Bölüm sırası', 'qrms' ) . '</h2><p class="description">' . esc_html__( 'Küçük numara üstte görünür. Boş bölümler hiç basılmaz.', 'qrms' ) . '</p>';
		foreach ( self::bolumler() as $b => $ad ) {
			echo '<p><label><input type="number" min="1" max="99" name="qsf[sira][' . esc_attr( $b ) . ']" value="' . (int) $a['sira'][ $b ] . '"> ' . esc_html( $ad ) . '</label></p>';
		}
		echo '</div><p class="qsf-kaydet"><button type="submit" class="button button-primary button-hero">' . esc_html__( 'Kaydet', 'qrms' ) . '</button></p></form></div>';
	}
}

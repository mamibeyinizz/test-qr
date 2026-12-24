<?php
/**
 * Sayfa ve yazılardaki çevrilebilir metinleri çıkarma.
 *
 * İçerik HTML'dir ve bütün hâliyle tek bir metin düğümüne asla denk gelmez;
 * bu yüzden çıktı değiştiriciyle AYNI yöntemle metin düğümlerine ayrılır ve
 * her düğüm ayrı satır olur. Alan anahtarı metnin kendisinden türer
 * (content.{hash}): paragrafların yeri değişse bile çevirisi kaybolmaz.
 *
 * @package QRMenu_Ceviri
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Çok uzun değerler (gömülü kod, JSON) taranmaz. */
if ( ! defined( 'RMA_CEVIRI_SAYFA_METIN_MAX' ) ) {
	define( 'RMA_CEVIRI_SAYFA_METIN_MAX', 20000 );
}

/**
 * Metin düğümü çevrilebilir mi?
 *
 * En az bir harf içermeli (sayı, fiyat ve ayraçları eler); adres ve çok uzun
 * değerler alınmaz.
 *
 * @param mixed $metin Metin düğümü.
 * @return bool
 */
if ( ! function_exists( 'rma_ceviri_sayfa_metni_mi' ) ) {
	function rma_ceviri_sayfa_metni_mi( $metin ) {
		if ( ! is_string( $metin ) ) {
			return false;
		}

		$metin = trim( $metin );

		return '' !== $metin
			&& strlen( $metin ) <= RMA_CEVIRI_SAYFA_METIN_MAX
			&& 1 === preg_match( '/\p{L}/u', (string) preg_replace( '/&[a-z0-9#]+;/i', '', $metin ) )
			&& ! preg_match( '#^((https?:)?//|mailto:|tel:)#i', $metin );
	}
}

/**
 * İçerikteki kısa kod etiketlerini metin düğümü sınırına çevir.
 *
 * Kısa kodun kendisi çevrilmez; ürettiği metinler ilgili modülün satırlarında.
 *
 * @param string $icerik post_content.
 * @return string
 */
if ( ! function_exists( 'rma_ceviri_kisa_kodlari_ayir' ) ) {
	function rma_ceviri_kisa_kodlari_ayir( $icerik ) {
		return (string) preg_replace_callback(
			'/\[\/?([a-z_][a-z0-9_-]*)[^\]]*\]/i',
			static function ( $e ) {
				return function_exists( 'shortcode_exists' ) && ! shortcode_exists( $e[1] ) ? $e[0] : '<!-- -->';
			},
			(string) $icerik
		);
	}
}

/**
 * Bir içeriğin çevrilebilir satırları: alan => orijinal metin.
 *
 * @param string $icerik post_content.
 * @return array<string,string>
 */
if ( ! function_exists( 'rma_ceviri_sayfa_icerigi_tara' ) ) {
	function rma_ceviri_sayfa_icerigi_tara( $icerik ) {
		$satirlar = array();

		foreach ( rma_ceviri_metin_dugumleri( rma_ceviri_kisa_kodlari_ayir( $icerik ) ) as $metin ) {
			if ( ! rma_ceviri_sayfa_metni_mi( $metin ) ) {
				continue;
			}

			// CSV'de okunur kalsın; metin indeksi kaçışlı hâlini kendisi ekler.
			$metin = str_replace( '&amp;', '&', $metin );

			$satirlar[ 'content.' . substr( md5( $metin ), 0, 12 ) ] = $metin;
		}

		return $satirlar;
	}
}

/**
 * Bir sayfanın çevrilebilir alanları: alan => orijinal metin.
 *
 * Dışa aktarım ve içe aktarımdaki bayatlık kontrolü AYNI haritayı kullanır;
 * ayrılırlarsa export'un ürettiği bir alan import'ta "hedef bulunamadı"
 * diye atlanır.
 *
 * @param int $post_id Post ID.
 * @return array<string,string>
 */
if ( ! function_exists( 'rma_ceviri_sayfa_alan_haritasi' ) ) {
	function rma_ceviri_sayfa_alan_haritasi( $post_id ) {
		$harita = array();
		$post   = get_post( (int) $post_id );

		if ( ! $post ) {
			return $harita;
		}

		foreach ( array( 'post_title', 'post_excerpt' ) as $alan ) {
			if ( isset( $post->$alan ) && '' !== trim( (string) $post->$alan ) ) {
				$harita[ $alan ] = (string) $post->$alan;
			}
		}

		return $harita + rma_ceviri_sayfa_icerigi_tara( isset( $post->post_content ) ? $post->post_content : '' );
	}
}

/**
 * Satırın geçerli öğe tipi.
 *
 * `post_title` alanını yalnızca sayfa tipi kullanır (ürün ve menü satırları
 * `title` yazar). Eski sürümlerin CSV'lerinde ve taşıma paketlerinde aynı
 * alanla başka bir tip adı gelir; tip adına bakılmadan sayfa tipine alınır.
 *
 * @param string $tip   item_type.
 * @param string $field Alan.
 * @return string
 */
if ( ! function_exists( 'rma_ceviri_satir_tipi' ) ) {
	function rma_ceviri_satir_tipi( $tip, $field ) {
		return 'post_title' === $field ? 'page' : $tip;
	}
}

if ( ! function_exists( 'rma_ceviri_yazi_duruyor_mu' ) ) {

	/**
	 * Yazı hâlâ duruyor mu? (silinmiş / çöp / otomatik taslak değil)
	 *
	 * WordPress yoksa (düz birim test) true döner — süzme çağıranın
	 * verdiği mevcut-ID listesine kalır.
	 *
	 * @param int $id Post ID.
	 * @return bool
	 */
	function rma_ceviri_yazi_duruyor_mu( $id ) {
		$id = (int) $id;

		if ( $id <= 0 ) {
			return false;
		}

		if ( ! function_exists( 'get_post_status' ) ) {
			return true;
		}

		$durum = get_post_status( $id );

		return is_string( $durum ) && ! in_array( $durum, array( 'trash', 'auto-draft' ), true );
	}
}

if ( ! function_exists( 'rma_ceviri_sayfa_secimini_ele' ) ) {

	/**
	 * Seçili sayfa ID'lerinden durmayanları düşürür.
	 *
	 * WordPress'e bağımsız — test edilebilir. $mevcut verilirse yalnızca
	 * o kümede olanlar kalır (form kaydı: listedeki kutular). Verilmezse
	 * her ID get_post_status ile yoklanır (okuma: silinmiş yer imi).
	 *
	 * @param int[]      $secili  Kayıtlı / gönderilen ID'ler.
	 * @param int[]|null $mevcut  Varsa izinli ID kümesi.
	 * @return int[]
	 */
	function rma_ceviri_sayfa_secimini_ele( $secili, $mevcut = null ) {
		$secili = array_values( array_unique( array_map( 'intval', (array) $secili ) ) );
		$temiz  = array();

		if ( is_array( $mevcut ) ) {
			$izin = array_map( 'intval', $mevcut );
			foreach ( $secili as $id ) {
				if ( $id > 0 && in_array( $id, $izin, true ) ) {
					$temiz[] = $id;
				}
			}

			return $temiz;
		}

		foreach ( $secili as $id ) {
			if ( rma_ceviri_yazi_duruyor_mu( $id ) ) {
				$temiz[] = $id;
			}
		}

		return $temiz;
	}
}

if ( ! function_exists( 'rma_ceviri_sayfa_listesi' ) ) {

	/**
	 * Seçilebilecek sayfa ve yazılar.
	 *
	 * @param string[] $tipler   Post type'lar.
	 * @param string[] $durumlar Yazı durumları.
	 * @return array<int,string> post_id => başlık.
	 */
	function rma_ceviri_sayfa_listesi( $tipler = array( 'page', 'post' ), $durumlar = array( 'publish', 'draft', 'private' ) ) {
		$sorgu = new WP_Query(
			array(
				'post_type'           => $tipler,
				'post_status'         => $durumlar,
				'posts_per_page'      => 300,
				'fields'              => 'ids',
				'orderby'             => 'title',
				'order'               => 'ASC',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			)
		);

		$sayfalar = array();
		foreach ( $sorgu->posts as $id ) {
			$sayfalar[ (int) $id ] = rma_ceviri_sayfa_adi( $id );
		}

		return $sayfalar;
	}
}

if ( ! function_exists( 'rma_ceviri_sayfa_adi' ) ) {

	/**
	 * Seçim listesinde görünen ad.
	 *
	 * @param int $id Post ID.
	 * @return string
	 */
	function rma_ceviri_sayfa_adi( $id ) {
		$baslik = function_exists( 'get_the_title' ) ? get_the_title( $id ) : '';

		return '' !== $baslik ? $baslik : sprintf( '(başlıksız #%d)', $id );
	}
}

if ( ! function_exists( 'rma_ceviri_kayitli_sayfalar' ) ) {

	/**
	 * Kayıtlı seçim; hiç kaydedilmemişse varsayılan.
	 *
	 * Varsayılan: yayındaki sayfalar + başlığı daha önce çevrilmiş içerikler
	 * (eski sürümde seçilmiş sayfalar listeden düşmesin).
	 *
	 * @return int[]
	 */
	function rma_ceviri_kayitli_sayfalar() {
		$secili = get_option( 'rma_ceviri_sayfalar', null );

		if ( null === $secili ) {
			$secili = array_merge(
				array_keys( rma_ceviri_sayfa_listesi( array( 'page' ), array( 'publish' ) ) ),
				class_exists( 'RMA_Ceviri_Tablo' ) ? RMA_Ceviri_Tablo::alan_item_idleri( 'post_title' ) : array()
			);
		}

		return is_array( $secili ) ? array_values( array_unique( array_map( 'intval', $secili ) ) ) : array();
	}
}

if ( ! function_exists( 'rma_ceviri_secili_sayfalar' ) ) {

	/**
	 * Dışa aktarıma dahil edilecek sayfa ve yazılar.
	 *
	 * @return int[]
	 */
	function rma_ceviri_secili_sayfalar() {
		return rma_ceviri_sayfa_secimini_ele( rma_ceviri_kayitli_sayfalar() );
	}
}

if ( ! function_exists( 'rma_ceviri_sayfa_liste_ve_secili' ) ) {

	/**
	 * Yönetim listesi + süzülmüş seçim + düşen adet.
	 *
	 * Seçili ama 300'lük sorgunun dışında kalan (hâlâ duran) sayfalar
	 * listenin sonuna eklenir; silinmiş olanlar ne listede ne seçili kalır.
	 *
	 * @return array{0:array<int,string>,1:int[],2:int}
	 */
	function rma_ceviri_sayfa_liste_ve_secili() {
		$ham    = rma_ceviri_kayitli_sayfalar();
		$liste  = rma_ceviri_sayfa_listesi();
		$secili = rma_ceviri_sayfa_secimini_ele( $ham );

		foreach ( $secili as $id ) {
			if ( ! isset( $liste[ $id ] ) ) {
				$liste[ $id ] = rma_ceviri_sayfa_adi( $id );
			}
		}

		return array( $liste, $secili, count( array_diff( $ham, $secili ) ) );
	}
}

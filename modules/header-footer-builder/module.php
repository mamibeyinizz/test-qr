<?php
/**
 * Modül: Header Footer Builder (header-footer-builder)
 *
 * Kısa kodla basılan header/footer oluşturucu. Ayarlar
 * `hfb_header_options`, `hfb_footer_options` ve `hfb_hamburger_options`
 * option'larında tutulur. Kısa kodlar: [hfb_header], [hfb_footer].
 *
 * @package QR_Menu_Suite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Modülü başlatır.
 *
 * @return void
 */
function qrms_module_header_footer_builder_init() {
	// hfb-frontend 'qmo-floating-layers'a bağımlı; kaydı ortak.php'siz de gelmeli.
	require_once dirname( __DIR__ ) . '/_qmo-ortak/assets.php';
	require_once __DIR__ . '/includes/class-header-footer-builder.php';
	require_once __DIR__ . '/includes/class-iletisim-sayfasi.php';

	QRMS_Header_Footer_Builder::init();
	QRMS_Iletisim_Sayfasi::init();

	// Başka bir header/footer eklentisi olmadan da normal sayfalarda görünsün.
	add_filter( 'qrms_hfb_sayfada_var', 'qrms_hfb_otomatik_var', 20, 2 );
	add_filter( 'hello_elementor_header_footer', 'qrms_hfb_tema_parcasi', 20 );
	add_action( 'wp_body_open', 'qrms_hfb_otomatik_header', 5 );
	add_action( 'wp_footer', 'qrms_hfb_otomatik_footer', 5 );
	add_filter( 'hello_elementor_page_title', 'qrms_hfb_sayfa_basligi', 20 );
}

/**
 * Kendi başlığını taşıyan sayfalarda temanın ikinci başlığı basılmaz.
 *
 * Elementor ile yazılmış sayfaların içeriği başlığını zaten içerir.
 *
 * @param bool $goster Tema değeri.
 * @return bool
 */
function qrms_hfb_sayfa_basligi( $goster ) {
	$post = get_post();

	if ( ! $goster || ! $post || ! is_page() ) {
		return $goster;
	}

	foreach ( array( 'qrms_hakkimizda', 'qrms_iletisim', 'qrmenu_gallery' ) as $kod ) {
		if ( has_shortcode( $post->post_content, $kod ) ) {
			return false;
		}
	}

	return 'builder' !== get_post_meta( $post->ID, '_elementor_edit_mode', true );
}

/**
 * Header/footer bu istekte eklenti tarafından mı basılacak?
 *
 * Yalnız kendi header'ı kapatılabilen temada devreye girer; aksi halde sayfada
 * iki header olur. Varsayılan yalnız Hello'dur. Ana sayfa şablonları parçaları
 * kendileri basar, kısa kod taşıyan sayfa ve Ultimate Addons'ın bastığı parça atlanır.
 *
 * @param string $parca 'header' ya da 'footer'.
 * @return bool
 */
function qrms_hfb_otomatik( $parca ) {
	/**
	 * Etkin tema, header/footer'ını eklentiye bırakabiliyor mu?
	 *
	 * Yalnız tema koşulunu değiştirir; diğer koşullar yine aranır.
	 *
	 * @param bool   $uygun Varsayılan: üst tema hello-elementor.
	 * @param string $parca 'header' ya da 'footer'.
	 */
	$uygun = apply_filters( 'qrms_hfb_tema_uygun', 'hello-elementor' === get_template(), $parca )
		&& ! is_admin()
		&& ( ! class_exists( 'QRMS_Ana_Sayfa' ) || '' === QRMS_Ana_Sayfa::mod() )
		&& ! ( function_exists( 'hfe_' . $parca . '_enabled' ) && call_user_func( 'hfe_' . $parca . '_enabled' ) );

	if ( $uygun && is_singular() ) {
		$post  = get_post();
		$uygun = ! $post || ! has_shortcode( $post->post_content, 'hfb_' . $parca );
	}

	return (bool) apply_filters( 'qrms_hfb_otomatik', $uygun, $parca );
}

/**
 * Varlıkların yüklenmesi için: otomatik basılacak parça "sayfada var" sayılır.
 *
 * @param bool   $var Mevcut değer.
 * @param string $tag 'hfb_header' ya da 'hfb_footer'.
 * @return bool
 */
function qrms_hfb_otomatik_var( $var, $tag ) {
	return $var || qrms_hfb_otomatik( 'hfb_footer' === $tag ? 'footer' : 'header' );
}

/**
 * Parçaları eklenti basarken temanın kendi header/footer'ını kapatır.
 *
 * @param bool $goster Tema değeri.
 * @return bool
 */
function qrms_hfb_tema_parcasi( $goster ) {
	return $goster && ! qrms_hfb_otomatik( 'header' ) && ! qrms_hfb_otomatik( 'footer' );
}

/**
 * Header'ı gövdenin başına basar.
 *
 * @return void
 */
function qrms_hfb_otomatik_header() {
	if ( qrms_hfb_otomatik( 'header' ) ) {
		echo do_shortcode( '[hfb_header]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Footer'ı sayfanın sonuna basar.
 *
 * @return void
 */
function qrms_hfb_otomatik_footer() {
	if ( qrms_hfb_otomatik( 'footer' ) ) {
		echo do_shortcode( '[hfb_footer]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * HFB footer garson/hesap çubuğu bu sayfada kısa kod çıktısını ezer mi?
 *
 * [hfb_footer] + call_enabled açıkken qr-chatbot'un [qr_garson_hesap] /
 * [ikili_buton] kısa kodları boş döner; çift sabit çubuk oluşmaz.
 *
 * @return bool
 */
function qrms_hfb_footer_call_claims_page() {
	$hfb = QRMS_Header_Footer_Builder::instance();

	if ( ! $hfb ) {
		return false;
	}

	return $hfb->footer_call_claims_shortcode_output();
}

/**
 * Footer blok başlıklarını ve metin bloklarını çeviri kataloğuna ekler.
 *
 * Footer düzeni (satır → sütun → blok) yöneticinin yazdığı menü başlıkları
 * ("Kurumsal") ve metin blokları içerir; bunlar çeviriden hiç geçmiyor ve
 * her dilde Türkçe kalıyordu. Ön yüz artık bunları rma_ceviri_modul(
 * 'ui_string', … ) ile çevirir (anahtar metinden türer); bu filtre onları
 * CSV dışa aktarımına taşır. Yalnızca dışa aktarma / yönetim ekranlarında
 * çalışır.
 *
 * @param string[] $metinler Mevcut katalog.
 * @return string[]
 */
function qrms_hfb_ceviri_katalogu( $metinler ) {
	$opts = get_option( 'hfb_footer_options', array() );
	$rows = ( is_array( $opts ) && isset( $opts['layout']['rows'] ) && is_array( $opts['layout']['rows'] ) ) ? $opts['layout']['rows'] : array();

	$ek = array();
	foreach ( $rows as $row ) {
		foreach ( ( isset( $row['cols'] ) && is_array( $row['cols'] ) ) ? $row['cols'] : array() as $col ) {
			foreach ( ( isset( $col['blocks'] ) && is_array( $col['blocks'] ) ) ? $col['blocks'] : array() as $block ) {
				if ( ! is_array( $block ) || empty( $block['type'] ) ) {
					continue;
				}
				if ( 'menu' === $block['type'] && isset( $block['title'] ) ) {
					$ek[] = $block['title'];
				}
				if ( 'text' === $block['type'] && isset( $block['content'] ) ) {
					$ek[] = $block['content'];
				}
			}
		}
	}

	if ( class_exists( 'QRMS_Iletisim_Sayfasi' ) ) {
		$il = QRMS_Iletisim_Sayfasi::get_options();
		foreach ( QRMS_Iletisim_Sayfasi::catalog_strings() as $etiket ) {
			$ek[] = $etiket;
		}
		if ( ! empty( $il['intro'] ) ) {
			$ek[] = $il['intro'];
		}
	}

	$header_opts = get_option( 'hfb_header_options', array() );
	if ( is_array( $header_opts ) && ! empty( $header_opts['announce_text'] ) ) {
		$ek[] = $header_opts['announce_text'];
	}

	$ek = array_filter( array_map( 'trim', array_map( 'strval', $ek ) ), 'strlen' );

	return array_values( array_unique( array_merge( (array) $metinler, $ek ) ) );
}
add_filter( 'rma_ceviri_ui_metinleri', 'qrms_hfb_ceviri_katalogu' );

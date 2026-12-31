<?php
/**
 * test-tek-modul-varlik.php'nin ayrı süreçte koşan yarısı.
 *
 * Yalnız verilen modülü başlatır, ön yüz varlıklarını kuyruğa aldırır ve
 * kayıtsız kalan bağımlılıkları JSON olarak basar. Ayrı süreç şart: takımın
 * geri kalanı ortak varlık kaydını zaten yüklemiş olur.
 *
 *   php tests/tek-modul-cocuk.php <slug>
 */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

require __DIR__ . '/bootstrap.php';

// Bu süreçte yalnız modül yüklemenin istediği eksik taklitler.
function plugin_dir_path( $dosya ) { return dirname( $dosya ) . '/'; }
function plugin_dir_url( $dosya ) { return QRMS_PLUGIN_URL . str_replace( QRMS_PLUGIN_DIR, '', dirname( $dosya ) ) . '/'; }
function register_activation_hook() {}
function register_deactivation_hook() {}
function get_template() { return 'hello-elementor'; }
function add_image_size() {}
function plugin_basename( $dosya ) { return basename( $dosya ); }
function load_plugin_textdomain() {}
$GLOBALS['wpdb'] = new class() {
	public $prefix = 'wp_';
	public function __call( $ad, $arg ) { return null; }
};

$slug = $argv[1];
qrms_reset();

// Yorum tabloları kurulu sayılır; taklit ortamda dbDelta yok.
preg_match( "/define\( *'QRM_PRO_VERSION', *'([^']+)'/", file_get_contents( QRMS_PLUGIN_DIR . 'modules/yorum-feedback/qr-menu-reviews.php' ), $surum );
update_option( 'qrm_db_version', $surum[1] );
update_option( 'qrm_cf_db_version', $surum[1] );

$etiketler = array( 'restaurant_menu', 'qmo_one_cikan_slider', 'qmo_banner_slider', 'hfb_header', 'hfb_footer', 'gemini_chatbot' );
$sayfa               = new WP_Post();
$sayfa->ID           = 1;
$sayfa->post_type    = 'page';
$sayfa->post_content = '[' . implode( '][', $etiketler ) . ']';

$GLOBALS['post']                             = $sayfa;
$GLOBALS['qrms_test']['is_singular']         = 'page';
$GLOBALS['qrms_test']['posts_by_id'][1]      = $sayfa;
$GLOBALS['qrms_test']['current_post_object'] = $sayfa;

require QRMS_PLUGIN_DIR . 'modules/' . $slug . '/module.php';
call_user_func( 'qrms_module_' . str_replace( '-', '_', $slug ) . '_init' );
// Masa oturumlu ziyaretçi: ortak katmanı yükleyen modüllerde kısa kod dalları çalışsın.
if ( class_exists( 'QMO_Oturum' ) ) {
	$_COOKIE[ QMO_Oturum::COOKIE ] = QMO_Oturum::token_uret( 'masa-1' );
}
do_action( 'wp_enqueue_scripts' );

$eksik = array();
foreach ( array( 'style', 'script' ) as $tur ) {
	$kayitli = $GLOBALS['qrms_test'][ 'registered_' . $tur . 's' ] ?? array();
	foreach ( $GLOBALS['qrms_test'][ $tur . 's' ] ?? array() as $v ) {
		$kayitli[ $v['handle'] ] = true;
	}
	foreach ( $GLOBALS['qrms_test']['deps'][ $tur ] ?? array() as $handle => $deps ) {
		foreach ( $deps as $dep ) {
			// Eklenti dışı handle'lar (jquery vb.) WordPress çekirdeğindendir.
			if ( preg_match( '/^(qmo|rma|hfb|qrms|qrm|qrmgm|qa)-/', $dep ) && empty( $kayitli[ $dep ] ) ) {
				$eksik[] = "$tur $handle <= $dep";
			}
		}
	}
}

echo "\n" . json_encode(
	array(
		'eksik'  => $eksik,
		'oturum' => function_exists( 'qmo_oturum' ) && (bool) qmo_oturum(),
		'kuyruk' => array_column( $GLOBALS['qrms_test']['styles'] ?? array(), 'handle' ),
	)
);

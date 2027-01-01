<?php
/**
 * Kayıtlı renk ayarlarıyla menünün satır içi CSS'ini basar (ayrı süreç: menü
 * sınıfı ayarları istek boyunca bellekte tutar).
 *
 *   php tests/menu-renk-cocuk.php '<rma_color_settings JSON>' '<rma_typo_settings JSON>'
 *
 * Kullananlar: test-menu-baslik-okunurluk.php, menu-baslik-zemin.mjs
 */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}

require __DIR__ . '/bootstrap.php';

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

require_once QRMS_PLUGIN_DIR . 'includes/class-ana-sayfa.php';

qrms_reset();
update_option( 'rma_color_settings', json_decode( $argv[1] ?? '{}', true ) );
update_option( 'rma_typo_settings', json_decode( $argv[2] ?? '{}', true ) );

// Kısa kod içeriği varlıkları kuyruğa aldırır.
$sayfa               = new WP_Post();
$sayfa->ID           = 1;
$sayfa->post_type    = 'page';
$sayfa->post_content = '[restaurant_menu]';

$GLOBALS['post']                             = $sayfa;
$GLOBALS['qrms_test']['is_singular']         = 'page';
$GLOBALS['qrms_test']['posts_by_id'][1]      = $sayfa;
$GLOBALS['qrms_test']['current_post_object'] = $sayfa;

require QRMS_PLUGIN_DIR . 'modules/restoran-menu/module.php';
qrms_module_restoran_menu_init();
do_action( 'wp_enqueue_scripts' );

$css = '';
foreach ( $GLOBALS['qrms_test']['inline_styles'] ?? array() as $v ) {
	if ( 'rma-style' === $v['handle'] ) {
		$css .= $v['data'] . "\n";
	}
}

$zemin = new ReflectionMethod( 'QRMS_Ana_Sayfa', 'zemin_css' );
$zemin->setAccessible( true );

echo "\n@@@" . json_encode(
	array(
		'menu'      => $css,
		'ana_sayfa' => $zemin->invoke( null, '' ),
	)
);

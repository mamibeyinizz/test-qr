<?php
/**
 * Eklenti şablonlarının ortak başı: belge başlığı, <head> ve header.
 *
 * @package QR_Menu_Suite
 */

defined( 'ABSPATH' ) || exit;

?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<?php
// Blok temalarda viewport ve başlığı çekirdek wp_head içinde kendisi basar (öncelik 0 dönebilir: kesin karşılaştırma).
if ( false === has_action( 'wp_head', '_block_template_viewport_meta_tag' ) ) :
	?>
<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php
endif;

if ( ! current_theme_supports( 'title-tag' ) && false === has_action( 'wp_head', '_block_template_render_title_tag' ) ) :
	?>
<title><?php echo esc_html( wp_get_document_title() ); ?></title>
	<?php
endif;

wp_head();
?>
</head>
<body <?php body_class(); ?>>
<?php
wp_body_open();

echo QRMS_Ana_Sayfa::parca( 'header' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- modül çıktısı esc_* ile üretilir.

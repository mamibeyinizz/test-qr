<?php
/**
 * Ana Sayfa şablonu.
 *
 * Yalnız QRMS_Ana_Sayfa'nın etkinleştirdiği ön sayfada (ve yetkili önizlemede)
 * kullanılır. İçerik `wp_enqueue_scripts` kancasında üretilmiştir; burada basılır.
 *
 * @package QR_Menu_Suite
 */

defined( 'ABSPATH' ) || exit;

require __DIR__ . '/parca-bas.php';

$qas_bolumler = QRMS_Ana_Sayfa::parca( 'bolumler' );
?>
<main id="icerige-gec" class="qas" tabindex="-1">
	<h1 class="qas-gizli"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
	<?php if ( '' !== $qas_bolumler ) : ?>
		<?php echo $qas_bolumler; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bölümler üretilirken kaçışlanır. ?>
	<?php elseif ( current_user_can( QRMS_Admin::CAPABILITY ) ) : ?>
		<div class="qas-uyari" role="note">
			<p><?php esc_html_e( 'Ana sayfada gösterilecek bölüm yok. Ziyaretçiler bu alanı boş görür.', 'qrms' ); ?></p>
			<p><a class="qas-dugme" href="<?php echo esc_url( admin_url( 'admin.php?page=' . QRMS_Ana_Sayfa_Admin::SLUG ) ); ?>"><?php esc_html_e( 'Bölüm ekle', 'qrms' ); ?></a></p>
		</div>
	<?php endif; ?>
</main>
<?php
require __DIR__ . '/parca-son.php';

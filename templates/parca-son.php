<?php
/**
 * Eklenti şablonlarının ortak sonu: footer ve wp_footer.
 *
 * @package QR_Menu_Suite
 */

defined( 'ABSPATH' ) || exit;

echo QRMS_Ana_Sayfa::parca( 'footer' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- modül çıktısı esc_* ile üretilir.

wp_footer();
?>
</body>
</html>

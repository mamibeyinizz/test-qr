<?php
/**
 * "QR Sayfa" şablonu: header + sayfa içeriği + footer.
 *
 * İletişim, galeri gibi iç sayfalarda seçilir. İçerikte [hfb_header] ya da
 * [hfb_footer] varsa ikinci basımı modülün kendi freni engeller.
 *
 * @package QR_Menu_Suite
 */

defined( 'ABSPATH' ) || exit;

require __DIR__ . '/parca-bas.php';
?>
<main id="icerige-gec" class="qas-sayfa" tabindex="-1">
	<?php
	while ( have_posts() ) {
		the_post();
		the_content();
		wp_link_pages();
	}
	?>
</main>
<?php
require __DIR__ . '/parca-son.php';

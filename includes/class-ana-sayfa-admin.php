<?php
/**
 * Ana Sayfa: yönetim ekranı.
 *
 * Form JavaScript olmadan da çalışır: yukarı/aşağı, kaldır ve ekle düğmeleri
 * gerçek gönder düğmesidir; betik yalnızca aynı işi sayfayı yenilemeden yapar.
 *
 * @package QR_Menu_Suite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ana Sayfa yönetim ekranı.
 */
final class QRMS_Ana_Sayfa_Admin {

	const SLUG  = 'qrms-ana-sayfa';
	const NONCE = 'qrms_ana_sayfa';

	/**
	 * Kancaları bağlar.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 20 );
		add_filter( 'qrms_menu_row_slugs', array( __CLASS__, 'menu_row' ) );
		add_filter( 'qrms_premium_shell_nav', array( __CLASS__, 'shell_nav' ), 5 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_qrms_ana_sayfa_kaydet', array( __CLASS__, 'handle_kaydet' ) );
		add_action( 'admin_post_qrms_ana_sayfa_hazir', array( __CLASS__, 'handle_hazir' ) );
		add_action( 'admin_post_qrms_ana_sayfa_kullan', array( __CLASS__, 'handle_kullan' ) );
		add_action( 'admin_post_qrms_ana_sayfa_geri', array( __CLASS__, 'handle_geri' ) );
	}

	/* ------------------------------------------------------------------ *
	 * Menü
	 * ------------------------------------------------------------------ */

	/**
	 * Menü kaydı.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_submenu_page(
			QRMS_Admin::MENU_SLUG,
			__( 'Ana Sayfa', 'qrms' ),
			__( 'Ana Sayfa', 'qrms' ),
			QRMS_Admin::CAPABILITY,
			self::SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Menü beyaz listesine ekle (yoksa QRMS_Admin gizler).
	 *
	 * @param string[] $slugs Slug listesi.
	 * @return string[]
	 */
	public static function menu_row( $slugs ) {
		$slugs[] = self::SLUG;

		return $slugs;
	}

	/**
	 * Panel kenar çubuğunda "Görünüm" grubunun ilk satırı.
	 *
	 * Grup, içinde başka satır yoksa (Header & Footer lisanssız) hiç basılmaz;
	 * o durumda başlığıyla birlikte Sistem grubunun önüne eklenir.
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
			'label'    => __( 'Ana Sayfa', 'qrms' ),
			'url'      => admin_url( 'admin.php?page=' . self::SLUG ),
			'current'  => self::SLUG === $page,
			'dashicon' => 'dashicons-admin-home',
		);

		$rows   = array_values( (array) $rows );
		$sistem = count( $rows );

		foreach ( $rows as $i => $row ) {
			if ( ! isset( $row['type'], $row['title'] ) || 'group' !== $row['type'] ) {
				continue;
			}
			if ( __( 'Görünüm', 'qrms' ) === $row['title'] ) {
				array_splice( $rows, $i + 1, 0, array( $satir ) );

				return $rows;
			}
			if ( __( 'Sistem', 'qrms' ) === $row['title'] ) {
				$sistem = $i;
			}
		}

		array_splice( $rows, $sistem, 0, array( array( 'type' => 'group', 'title' => __( 'Görünüm', 'qrms' ) ), $satir ) );

		return $rows;
	}

	/**
	 * Ekranın varlıkları.
	 *
	 * @return void
	 */
	public static function enqueue_assets() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || self::SLUG !== $_GET['page'] ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style(
			'qrms-ana-sayfa-admin',
			QRMS_PLUGIN_URL . 'assets/css/ana-sayfa-admin.css',
			array( 'qrms-admin', 'wp-color-picker' ),
			QRMS_Helpers::asset_version( 'assets/css/ana-sayfa-admin.css' )
		);
		wp_enqueue_script(
			'qrms-ana-sayfa-admin',
			QRMS_PLUGIN_URL . 'assets/js/ana-sayfa-admin.js',
			array( 'jquery-ui-sortable', 'wp-color-picker' ),
			QRMS_Helpers::asset_version( 'assets/js/ana-sayfa-admin.js' ),
			true
		);
		wp_localize_script(
			'qrms-ana-sayfa-admin',
			'qrmsAnaSayfa',
			array(
				/* translators: 1: bölüm adı, 2: yeni sıra */
				'tasindi'    => __( '%1$s %2$d. sıraya taşındı.', 'qrms' ),
				/* translators: %s: bölüm adı */
				'eklendi'    => __( '%s eklendi. Kaydetmeyi unutmayın.', 'qrms' ),
				/* translators: %s: bölüm adı */
				'kaldirildi' => __( '%s kaldırıldı. Kaydetmeyi unutmayın.', 'qrms' ),
				'gorselSec'  => __( 'Görsel seç', 'qrms' ),
				'kullan'     => __( 'Bu görseli kullan', 'qrms' ),
				'enCok'      => QRMS_Ana_Sayfa::EN_COK_BOLUM,
				'enCokUyari' => __( 'En çok bölüm sayısına ulaşıldı.', 'qrms' ),
			)
		);
	}

	/* ------------------------------------------------------------------ *
	 * İşlemler
	 * ------------------------------------------------------------------ */

	/**
	 * Yetki + nonce kontrolü.
	 *
	 * @param string $islem Nonce eylemi.
	 * @return void
	 */
	private static function guard( $islem ) {
		if ( ! current_user_can( QRMS_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'Bu sayfayı görüntüleme yetkiniz yok.', 'qrms' ), 403 );
		}
		check_admin_referer( self::NONCE . '_' . $islem );
	}

	/**
	 * Ekrana sonuç koduyla döner.
	 *
	 * @param string $sonuc Mesaj anahtarı.
	 * @param string $capa  Sayfa içi çapa.
	 * @return void
	 */
	private static function redirect( $sonuc, $capa = '' ) {
		wp_safe_redirect( add_query_arg( 'qas', $sonuc, admin_url( 'admin.php?page=' . self::SLUG ) ) . ( '' !== $capa ? '#' . $capa : '' ) );
		exit;
	}

	/**
	 * Onay kutusu işaretli mi? (tarayıcı denetimi atlansa da sunucuda aranır)
	 *
	 * @return void
	 */
	private static function onay_iste() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() doğruladı.
		if ( empty( $_POST['onay'] ) ) {
			self::redirect( 'onay' );
		}
	}

	/**
	 * Form gönderimini ayar dizisine çevirir ve istenen işlemi uygular.
	 *
	 * @param array $ham    Ham form verisi (slash'sız).
	 * @param array $mevcut Kayıtlı ayarlar.
	 * @param string $islem Gönder düğmesi: 'kaydet', 'ekle' ya da 'yukari:ID' | 'asagi:ID' | 'sil:ID'.
	 * @return array Temizlenmiş ayarlar.
	 */
	public static function formdan( array $ham, array $mevcut, $islem = 'kaydet' ) {
		$bolumler = array();

		foreach ( isset( $ham['bolumler'] ) && is_array( $ham['bolumler'] ) ? $ham['bolumler'] : array() as $id => $b ) {
			if ( is_array( $b ) ) {
				$b['id']    = (string) $id;
				$bolumler[] = $b;
			}
		}

		$parca = explode( ':', (string) $islem, 2 );
		$hedef = isset( $parca[1] ) ? $parca[1] : '';

		if ( 'ekle' === $parca[0] ) {
			$yeni = QRMS_Ana_Sayfa::yeni_bolum( isset( $ham['yeni_tip'] ) && is_string( $ham['yeni_tip'] ) ? $ham['yeni_tip'] : '' );
			if ( null !== $yeni ) {
				$bolumler[] = $yeni;
			}
		} elseif ( '' !== $hedef ) {
			foreach ( $bolumler as $i => $b ) {
				if ( $b['id'] !== $hedef ) {
					continue;
				}
				if ( 'sil' === $parca[0] ) {
					unset( $bolumler[ $i ] );
				} else {
					$j = 'yukari' === $parca[0] ? $i - 1 : $i + 1;
					if ( isset( $bolumler[ $j ] ) ) {
						$bolumler[ $i ] = $bolumler[ $j ];
						$bolumler[ $j ] = $b;
					}
				}
				break;
			}
		}

		$genel = isset( $ham['genel'] ) && is_array( $ham['genel'] ) ? $ham['genel'] : array();

		return QRMS_Ana_Sayfa::temizle(
			array(
				'etkin'    => $mevcut['etkin'],
				'sayfa_id' => $mevcut['sayfa_id'],
				'onceki'   => $mevcut['onceki'],
				'genel'    => $genel,
				'bolumler' => $bolumler,
			)
		);
	}

	/**
	 * Bölümleri ve genel ayarları kaydeder.
	 *
	 * @return void
	 */
	public static function handle_kaydet() {
		self::guard( 'kaydet' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- guard() doğruladı; QRMS_Ana_Sayfa::temizle() tip bazında temizler.
		$ham   = isset( $_POST['qas'] ) && is_array( $_POST['qas'] ) ? wp_unslash( $_POST['qas'] ) : array();
		$islem = isset( $_POST['islem'] ) && is_string( $_POST['islem'] ) ? sanitize_text_field( wp_unslash( $_POST['islem'] ) ) : 'kaydet';
		// phpcs:enable

		QRMS_Ana_Sayfa::kaydet( self::formdan( $ham, QRMS_Ana_Sayfa::ayarlar(), $islem ) );

		self::redirect( 'kaydedildi', 'kaydet' === $islem ? '' : 'qas-bolumler' );
	}

	/**
	 * Hazır düzeni uygular (onaylı).
	 *
	 * @return void
	 */
	public static function handle_hazir() {
		self::guard( 'hazir' );
		self::onay_iste();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() doğruladı.
		$duzen = isset( $_POST['duzen'] ) ? sanitize_key( wp_unslash( $_POST['duzen'] ) ) : '';
		if ( ! isset( QRMS_Ana_Sayfa::hazir_duzenler()[ $duzen ] ) ) {
			self::redirect( 'hata' );
		}

		$ayar             = QRMS_Ana_Sayfa::ayarlar();
		$ayar['bolumler'] = QRMS_Ana_Sayfa::hazir_bolumler( $duzen, $ayar['bolumler'] );
		QRMS_Ana_Sayfa::kaydet( $ayar );

		self::redirect( 'duzen' );
	}

	/**
	 * Ana sayfa olarak kullan (onaylı).
	 *
	 * Var olan ön sayfaya dokunulmaz; bölümler için ayrı bir sayfa kullanılır ve
	 * önceki ön sayfa ayarı geri dönüş için saklanır.
	 *
	 * @return void
	 */
	public static function handle_kullan() {
		self::guard( 'kullan' );
		self::onay_iste();

		self::redirect( self::on_sayfa_yap() ? 'yayinda' : 'hata' );
	}

	/**
	 * Gerekirse sayfa oluşturur, ön sayfa ayarını yazar.
	 *
	 * @return bool
	 */
	public static function on_sayfa_yap() {
		$ayar  = QRMS_Ana_Sayfa::ayarlar();
		$sayfa = $ayar['sayfa_id'] ? get_post( $ayar['sayfa_id'] ) : null;
		$id    = $sayfa instanceof WP_Post && 'page' === $sayfa->post_type && 'trash' !== $sayfa->post_status ? $ayar['sayfa_id'] : 0;

		if ( ! $id ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Ana Sayfa', 'qrms' ),
					'post_content' => '',
				),
				true
			);
			if ( is_wp_error( $id ) || ! $id ) {
				return false;
			}
		} elseif ( 'publish' !== $sayfa->post_status ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => 'publish' ) );
		}

		$goster = get_option( 'show_on_front' );
		$on     = (int) get_option( 'page_on_front' );

		// Kendi sayfamız zaten seçiliyse saklanan geri dönüş ayarı ezilmez.
		if ( 'page' !== $goster || $on !== (int) $id ) {
			$ayar['onceki'] = array(
				'show_on_front' => 'page' === $goster && $on ? 'page' : 'posts',
				'page_on_front' => 'page' === $goster ? $on : 0,
			);
		}

		$ayar['sayfa_id'] = (int) $id;
		$ayar['etkin']    = true;

		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $id );
		QRMS_Ana_Sayfa::kaydet( $ayar );

		return true;
	}

	/**
	 * Önceki ön sayfaya dön (onaylı).
	 *
	 * @return void
	 */
	public static function handle_geri() {
		self::guard( 'geri' );
		self::onay_iste();
		self::onceki_sayfaya_don();

		self::redirect( 'geri' );
	}

	/**
	 * Saklanan ön sayfa ayarını geri yazar. Bölümler ve sayfa silinmez; kendi
	 * boş sayfamız taslağa alınır.
	 *
	 * @return void
	 */
	public static function onceki_sayfaya_don() {
		$ayar   = QRMS_Ana_Sayfa::ayarlar();
		$onceki = $ayar['onceki'];

		if ( QRMS_Ana_Sayfa::etkin_mi( $ayar ) ) {
			if ( 'page' === $onceki['show_on_front'] && 'publish' === get_post_status( $onceki['page_on_front'] ) ) {
				update_option( 'page_on_front', $onceki['page_on_front'] );
			} else {
				update_option( 'show_on_front', 'posts' );
				update_option( 'page_on_front', 0 );
			}

			wp_update_post( array( 'ID' => $ayar['sayfa_id'], 'post_status' => 'draft' ) );
		}

		$ayar['etkin'] = false;
		QRMS_Ana_Sayfa::kaydet( $ayar );
	}

	/* ------------------------------------------------------------------ *
	 * Ekran
	 * ------------------------------------------------------------------ */

	/**
	 * Sonuç mesajları.
	 *
	 * @return array<string,array{0:string,1:string}>
	 */
	private static function mesajlar() {
		return array(
			'kaydedildi' => array( 'success', __( 'Ana sayfa kaydedildi.', 'qrms' ) ),
			'duzen'      => array( 'success', __( 'Hazır düzen uygulandı.', 'qrms' ) ),
			'yayinda'    => array( 'success', __( 'Bu düzen artık sitenizin ana sayfası.', 'qrms' ) ),
			'geri'       => array( 'success', __( 'Önceki ana sayfanıza dönüldü. Bölümleriniz burada duruyor.', 'qrms' ) ),
			'onay'       => array( 'error', __( 'Devam etmek için onay kutusunu işaretleyin.', 'qrms' ) ),
			'hata'       => array( 'error', __( 'İşlem tamamlanamadı. Lütfen tekrar deneyin.', 'qrms' ) ),
		);
	}

	/**
	 * Ekran.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( QRMS_Admin::CAPABILITY ) ) {
			wp_die( esc_html__( 'Bu sayfayı görüntüleme yetkiniz yok.', 'qrms' ), 403 );
		}

		$ayar     = QRMS_Ana_Sayfa::ayarlar();
		$mesajlar = self::mesajlar();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$sonuc = isset( $_GET['qas'] ) ? sanitize_key( wp_unslash( $_GET['qas'] ) ) : '';
		?>
		<div class="wrap qrms-wrap qas-yonetim">
			<h1 class="qrms-title"<?php echo QRMS_Admin_Shell::duplicate_page_title_a11y_attr(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>><?php esc_html_e( 'Ana Sayfa', 'qrms' ); ?></h1>

			<?php if ( isset( $mesajlar[ $sonuc ] ) ) : ?>
				<div class="qrms-alert qrms-alert-<?php echo esc_attr( $mesajlar[ $sonuc ][0] ); ?>" role="status"><p><?php echo esc_html( $mesajlar[ $sonuc ][1] ); ?></p></div>
			<?php endif; ?>

			<?php
			self::render_durum( $ayar );
			self::render_hazir();
			self::render_form( $ayar );
			?>
		</div>
		<?php
	}

	/**
	 * Form açılışı.
	 *
	 * @param string $islem İşlem adı.
	 * @param string $sinif CSS sınıfı.
	 * @return void
	 */
	private static function form_ac( $islem, $sinif = '' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="' . esc_attr( $sinif ) . '">';
		echo '<input type="hidden" name="action" value="qrms_ana_sayfa_' . esc_attr( $islem ) . '">';
		wp_nonce_field( self::NONCE . '_' . $islem );
	}

	/**
	 * Zorunlu onay kutusu.
	 *
	 * @param string $metin Onay metni.
	 * @return void
	 */
	private static function onay_kutusu( $metin ) {
		echo '<label class="qas-onay"><input type="checkbox" name="onay" value="1" required> <span>' . esc_html( $metin ) . '</span></label>';
	}

	/**
	 * Yayın durumu kartı.
	 *
	 * @param array $ayar Ayarlar.
	 * @return void
	 */
	private static function render_durum( array $ayar ) {
		$etkin = QRMS_Ana_Sayfa::etkin_mi( $ayar );
		$url   = $etkin ? home_url( '/' ) : add_query_arg( QRMS_Ana_Sayfa::ONIZLEME, wp_create_nonce( QRMS_Ana_Sayfa::ONIZLEME ), home_url( '/' ) );
		$ad    = '';

		if ( 'page' === get_option( 'show_on_front' ) ) {
			$ad = get_the_title( (int) get_option( 'page_on_front' ) );
		}
		if ( $etkin ) {
			$ad = 'page' === $ayar['onceki']['show_on_front'] ? get_the_title( $ayar['onceki']['page_on_front'] ) : '';
		}
		$ad = '' !== (string) $ad ? $ad : __( 'Yazı listesi', 'qrms' );
		?>
		<div class="qrms-card qas-durum">
			<div class="qas-durum-ust">
				<div>
					<h2 class="qrms-card-title"><?php echo $etkin ? esc_html__( 'Bu düzen yayında', 'qrms' ) : esc_html__( 'Bu düzen henüz yayında değil', 'qrms' ); ?></h2>
					<p class="qrms-muted">
						<?php
						echo $etkin
							? esc_html__( 'Kaydettiğiniz her değişiklik ana sayfanızda hemen görünür.', 'qrms' )
							/* translators: %s: sayfa adı */
							: esc_html( sprintf( __( 'Şu anki ana sayfanız: %s. Bölümlerinizi önce önizleyebilirsiniz.', 'qrms' ), $ad ) );
						?>
					</p>
				</div>
				<a class="qas-dgm" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Sayfayı görüntüle', 'qrms' ); ?></a>
			</div>
			<?php
			if ( $etkin ) {
				echo '<details class="qas-katla"><summary>' . esc_html__( 'Önceki ana sayfaya dön', 'qrms' ) . '</summary>';
				self::form_ac( 'geri', 'qas-onay-form' );
				/* translators: %s: sayfa adı */
				self::onay_kutusu( sprintf( __( 'Ana sayfam yeniden “%s” olsun.', 'qrms' ), $ad ) );
				echo '<button type="submit" class="qas-dgm">' . esc_html__( 'Geri dön', 'qrms' ) . '</button></form></details>';
			} else {
				self::form_ac( 'kullan', 'qas-onay-form' );
				/* translators: %s: sayfa adı */
				self::onay_kutusu( sprintf( __( 'Ana sayfam “%s” yerine bu düzen olsun. (Eski sayfa silinmez, istediğimde geri dönebilirim.)', 'qrms' ), $ad ) );
				echo '<button type="submit" class="qas-dgm qas-dgm-ana">' . esc_html__( 'Ana sayfa olarak kullan', 'qrms' ) . '</button></form>';
			}
			?>
		</div>
		<?php
	}

	/**
	 * Hazır düzenler kartı.
	 *
	 * @return void
	 */
	private static function render_hazir() {
		?>
		<details class="qrms-card qas-katla-kart">
			<summary><?php esc_html_e( 'Hazır düzenler', 'qrms' ); ?></summary>
			<?php self::form_ac( 'hazir' ); ?>
				<fieldset class="qas-duzenler">
					<legend class="screen-reader-text"><?php esc_html_e( 'Hazır düzen seçin', 'qrms' ); ?></legend>
					<?php foreach ( QRMS_Ana_Sayfa::hazir_duzenler() as $anahtar => $duzen ) : ?>
						<label class="qas-duzen">
							<input type="radio" name="duzen" value="<?php echo esc_attr( $anahtar ); ?>" required>
							<strong><?php echo esc_html( $duzen['ad'] ); ?></strong>
							<span><?php echo esc_html( $duzen['aciklama'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
				<?php self::onay_kutusu( __( 'Mevcut bölüm düzenim değişecek, onaylıyorum. (Kendi yazdığım metin bölümleri kapalı olarak sona taşınır.)', 'qrms' ) ); ?>
				<button type="submit" class="qas-dgm"><?php esc_html_e( 'Düzeni uygula', 'qrms' ); ?></button>
			</form>
		</details>
		<?php
	}

	/**
	 * Genel ayarlar ve bölümler.
	 *
	 * @param array $ayar Ayarlar.
	 * @return void
	 */
	private static function render_form( array $ayar ) {
		$hfb   = QRMS_Ana_Sayfa::modul_yuklu( 'header-footer-builder' );
		$tipler = QRMS_Ana_Sayfa::tipler();

		self::form_ac( 'kaydet', 'qas-form' );
		?>
			<?php // Enter tuşu ilk gönder düğmesini çalıştırır; bu "yukarı" değil "kaydet" olmalı. ?>
			<button type="submit" name="islem" value="kaydet" class="screen-reader-text" tabindex="-1" aria-hidden="true"><?php esc_html_e( 'Kaydet', 'qrms' ); ?></button>

			<div class="qrms-card">
				<h2 class="qrms-card-title"><?php esc_html_e( 'Genel', 'qrms' ); ?></h2>
				<div class="qas-genel">
					<label class="qas-kutu"><input type="checkbox" name="qas[genel][header]" value="1" <?php checked( $ayar['genel']['header'] ); ?>> <?php esc_html_e( 'Üst alanı (header) göster', 'qrms' ); ?></label>
					<label class="qas-kutu"><input type="checkbox" name="qas[genel][footer]" value="1" <?php checked( $ayar['genel']['footer'] ); ?>> <?php esc_html_e( 'Alt alanı (footer) göster', 'qrms' ); ?></label>
					<div class="qas-alan">
						<label for="qas-genel-zemin"><?php esc_html_e( 'Sayfa arka planı', 'qrms' ); ?></label>
						<input type="text" id="qas-genel-zemin" class="qas-renk" name="qas[genel][zemin]" value="<?php echo esc_attr( $ayar['genel']['zemin'] ); ?>" placeholder="#0a0a0a" maxlength="7">
						<p class="qrms-help"><?php esc_html_e( 'Boş bırakırsanız menünüzün renkleri kullanılır.', 'qrms' ); ?></p>
					</div>
				</div>
				<?php if ( ! $hfb ) : ?>
					<p class="qas-not"><?php esc_html_e( 'Header & Footer modülü kapalı; üst ve alt alan basılmaz.', 'qrms' ); ?></p>
				<?php else : ?>
					<p><a class="qas-ayar" href="<?php echo esc_url( admin_url( 'admin.php?page=qrms-module-header-footer-builder' ) ); ?>"><?php esc_html_e( 'Header & Footer ayarları', 'qrms' ); ?></a></p>
				<?php endif; ?>
			</div>

			<div class="qrms-card" id="qas-bolumler">
				<h2 class="qrms-card-title"><?php esc_html_e( 'Bölümler', 'qrms' ); ?></h2>
				<p class="qrms-muted"><?php esc_html_e( 'Sıra, ana sayfadaki sıradır. Sürükleyin ya da ok düğmelerini kullanın. İçeriği olmayan bölüm sitede görünmez.', 'qrms' ); ?></p>
				<ol class="qas-liste" data-qas-liste>
					<?php
					foreach ( $ayar['bolumler'] as $b ) {
						self::render_bolum( $b, $ayar['bolumler'] );
					}
					?>
				</ol>
				<p class="qas-bos" data-qas-bos<?php echo $ayar['bolumler'] ? ' hidden' : ''; ?>><?php esc_html_e( 'Henüz bölüm yok. Aşağıdan ekleyin; liste boşken ziyaretçiler boş sayfa görür.', 'qrms' ); ?></p>

				<div class="qas-ekle">
					<label for="qas-yeni-tip"><?php esc_html_e( 'Yeni bölüm', 'qrms' ); ?></label>
					<select id="qas-yeni-tip" name="qas[yeni_tip]" data-qas-yeni>
						<?php
						$var = wp_list_pluck( $ayar['bolumler'], 'tip' );
						foreach ( $tipler as $tip => $t ) {
							printf(
								'<option value="%s"%s>%s</option>',
								esc_attr( $tip ),
								disabled( 'serbest' !== $tip && in_array( $tip, $var, true ), true, false ),
								esc_html( $t['ad'] )
							);
						}
						?>
					</select>
					<button type="submit" class="qas-dgm" name="islem" value="ekle" data-qas-ekle><?php esc_html_e( 'Bölüm ekle', 'qrms' ); ?></button>
				</div>
				<p class="screen-reader-text" role="status" aria-live="polite" data-qas-duyuru></p>
			</div>

			<div class="qas-kaydet">
				<button type="submit" name="islem" value="kaydet" class="qas-dgm qas-dgm-ana"><?php esc_html_e( 'Kaydet', 'qrms' ); ?></button>
			</div>
		</form>

		<?php foreach ( array_keys( $tipler ) as $tip ) : ?>
			<template data-qas-sablon="<?php echo esc_attr( $tip ); ?>">
				<?php
				$yeni       = QRMS_Ana_Sayfa::yeni_bolum( $tip );
				$yeni['id'] = '__ID__';
				self::render_bolum( $yeni, array(), true );
				?>
			</template>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Seçim kutusu.
	 *
	 * @param string   $id       Alan kimliği.
	 * @param string   $ad       Alan adı.
	 * @param string   $etiket   Etiket.
	 * @param string[] $secenek  Değer => metin.
	 * @param string   $secili   Seçili değer.
	 * @return void
	 */
	private static function secim( $id, $ad, $etiket, array $secenek, $secili ) {
		echo '<div class="qas-alan"><label for="' . esc_attr( $id ) . '">' . esc_html( $etiket ) . '</label><select id="' . esc_attr( $id ) . '" name="' . esc_attr( $ad ) . '">';
		foreach ( $secenek as $deger => $metin ) {
			echo '<option value="' . esc_attr( $deger ) . '"' . selected( $secili, $deger, false ) . '>' . esc_html( $metin ) . '</option>';
		}
		echo '</select></div>';
	}

	/**
	 * Tek bölüm satırı.
	 *
	 * @param array $b        Bölüm.
	 * @param array $bolumler Tüm bölümler (uyarılar için).
	 * @param bool  $acilsin  Ayrıntılar açık gelsin mi?
	 * @return void
	 */
	private static function render_bolum( array $b, array $bolumler, $acilsin = false ) {
		$tipler = QRMS_Ana_Sayfa::tipler();
		$t      = $tipler[ $b['tip'] ];
		$acik   = QRMS_Ana_Sayfa::modul_acik( $b['tip'] );
		$ad     = 'qas[bolumler][' . $b['id'] . ']';
		$id     = 'qas-' . $b['id'];
		$bosluk = array(
			'kucuk' => __( 'Küçük', 'qrms' ),
			'orta'  => __( 'Orta', 'qrms' ),
			'buyuk' => __( 'Büyük', 'qrms' ),
		);
		$not    = $acik ? self::bolum_notu( $b, $bolumler ) : '';
		?>
		<li class="qas-oge<?php echo $acik ? '' : ' is-kapali'; ?>" data-qas-oge data-tip="<?php echo esc_attr( $b['tip'] ); ?>" data-ad="<?php echo esc_attr( $t['ad'] ); ?>">
			<input type="hidden" name="<?php echo esc_attr( $ad ); ?>[tip]" value="<?php echo esc_attr( $b['tip'] ); ?>">
			<div class="qas-oge-ust">
				<span class="qas-tut dashicons dashicons-move" aria-hidden="true" data-qas-tut></span>
				<span class="qas-oklar">
					<?php /* translators: %s: bölüm adı */ ?>
					<button type="submit" name="islem" value="yukari:<?php echo esc_attr( $b['id'] ); ?>" class="qas-ok" data-qas-yon="-1" aria-label="<?php echo esc_attr( sprintf( __( '%s: yukarı taşı', 'qrms' ), $t['ad'] ) ); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
					<?php /* translators: %s: bölüm adı */ ?>
					<button type="submit" name="islem" value="asagi:<?php echo esc_attr( $b['id'] ); ?>" class="qas-ok" data-qas-yon="1" aria-label="<?php echo esc_attr( sprintf( __( '%s: aşağı taşı', 'qrms' ), $t['ad'] ) ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
				</span>
				<span class="qas-oge-ad"><span class="dashicons <?php echo esc_attr( $t['ikon'] ); ?>" aria-hidden="true"></span> <?php echo esc_html( $t['ad'] ); ?></span>
				<?php if ( ! $acik ) : ?>
					<span class="qas-rozet"><?php esc_html_e( 'Modül kapalı', 'qrms' ); ?></span>
				<?php endif; ?>
				<label class="qas-kutu qas-goster"><input type="checkbox" name="<?php echo esc_attr( $ad ); ?>[acik]" value="1" <?php checked( $b['acik'] ); ?>> <?php esc_html_e( 'Göster', 'qrms' ); ?></label>
			</div>
			<?php if ( '' !== $not ) : ?>
				<p class="qas-not"><?php echo esc_html( $not ); ?></p>
			<?php endif; ?>
			<details class="qas-ayrinti"<?php echo $acilsin ? ' open' : ''; ?>>
				<summary><?php esc_html_e( 'Düzenle', 'qrms' ); ?></summary>
				<div class="qas-alanlar">
					<?php
					if ( 'serbest' === $b['tip'] ) {
						self::render_serbest( $b, $ad, $id );
					}
					if ( 'form' === $b['tip'] ) {
						self::render_form_secimi( $b, $ad, $id );
					}
					?>
					<div class="qas-alan">
						<label for="<?php echo esc_attr( $id ); ?>-baslik"><?php esc_html_e( 'Başlık', 'qrms' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $id ); ?>-baslik" name="<?php echo esc_attr( $ad ); ?>[baslik]" value="<?php echo esc_attr( $b['baslik'] ); ?>" maxlength="120" placeholder="<?php esc_attr_e( 'Boşsa başlık basılmaz', 'qrms' ); ?>">
					</div>
					<div class="qas-alan">
						<label for="<?php echo esc_attr( $id ); ?>-zemin"><?php esc_html_e( 'Arka plan rengi', 'qrms' ); ?></label>
						<input type="text" id="<?php echo esc_attr( $id ); ?>-zemin" class="qas-renk" name="<?php echo esc_attr( $ad ); ?>[zemin]" value="<?php echo esc_attr( $b['zemin'] ); ?>" placeholder="#ffffff" maxlength="7">
					</div>
					<?php
					self::secim( $id . '-ust', $ad . '[bosluk_ust]', __( 'Üst boşluk', 'qrms' ), $bosluk, $b['bosluk_ust'] );
					self::secim( $id . '-alt', $ad . '[bosluk_alt]', __( 'Alt boşluk', 'qrms' ), $bosluk, $b['bosluk_alt'] );
					self::secim(
						$id . '-genislik',
						$ad . '[genislik]',
						__( 'Genişlik', 'qrms' ),
						array(
							'dar'    => __( 'Dar', 'qrms' ),
							'normal' => __( 'Normal', 'qrms' ),
							'tam'    => __( 'Tam', 'qrms' ),
						),
						$b['genislik']
					);
					?>
				</div>
				<div class="qas-oge-alt">
					<?php if ( $acik && '' !== $t['ayar'] ) : ?>
						<a class="qas-ayar" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $t['ayar'] ) ); ?>"><?php esc_html_e( 'Modülün kendi ayarları', 'qrms' ); ?></a>
					<?php endif; ?>
					<button type="submit" name="islem" value="sil:<?php echo esc_attr( $b['id'] ); ?>" class="qas-sil" data-qas-sil><?php esc_html_e( 'Bölümü kaldır', 'qrms' ); ?></button>
				</div>
			</details>
		</li>
		<?php
	}

	/**
	 * Bölümün ön yüzde neden görünmeyeceğini söyleyen not.
	 *
	 * @param array $b        Bölüm.
	 * @param array $bolumler Tüm bölümler.
	 * @return string
	 */
	private static function bolum_notu( array $b, array $bolumler ) {
		if ( 'form' === $b['tip'] ) {
			if ( '' === $b['form_anahtari'] ) {
				return __( 'Form seçilmedi; bölüm basılmaz.', 'qrms' );
			}
			if ( QRMS_Ana_Sayfa::form_puanli_mi( $b['form_anahtari'] ) ) {
				return __( 'Puanlamalı form yalnız masasındaki QR kodu okutan misafire görünür; onaylı yorumları da kendisi basar.', 'qrms' );
			}
		}

		if ( 'yorumlar' === $b['tip'] ) {
			if ( function_exists( 'qrm_pro_get_settings' ) ) {
				$yorum = qrm_pro_get_settings();
				if ( empty( $yorum['public_reviews_show'] ) ) {
					return __( 'Yorumların sitede gösterilmesi modül ayarlarında kapalı; bölüm basılmaz.', 'qrms' );
				}
			}
			foreach ( $bolumler as $d ) {
				if ( 'form' === $d['tip'] && $d['acik'] && QRMS_Ana_Sayfa::form_puanli_mi( $d['form_anahtari'] ) ) {
					return __( 'Yorumlar, açık olan puanlamalı formun üstünde zaten gösteriliyor; ikinci kez basılmaz.', 'qrms' );
				}
			}
		}

		if ( 'garson_hesap' === $b['tip'] ) {
			$footer = get_option( 'hfb_footer_options', array() );
			if ( is_array( $footer ) && ! empty( $footer['call_enabled'] ) && QRMS_Ana_Sayfa::modul_yuklu( 'header-footer-builder' ) ) {
				return __( 'Alt alandaki çağrı çubuğu açık. Alt alan gösterildiğinde bu bölüm ayrıca basılmaz.', 'qrms' );
			}
		}

		return '';
	}

	/**
	 * Serbest bölümün içerik alanları.
	 *
	 * @param array  $b  Bölüm.
	 * @param string $ad Alan adı öneki.
	 * @param string $id Alan kimliği öneki.
	 * @return void
	 */
	private static function render_serbest( array $b, $ad, $id ) {
		$kucuk = $b['gorsel_id'] ? wp_get_attachment_image_url( $b['gorsel_id'], 'thumbnail' ) : '';
		?>
		<div class="qas-alan qas-alan-genis">
			<label for="<?php echo esc_attr( $id ); ?>-metin"><?php esc_html_e( 'Metin', 'qrms' ); ?></label>
			<textarea id="<?php echo esc_attr( $id ); ?>-metin" name="<?php echo esc_attr( $ad ); ?>[metin]" rows="4" maxlength="5000"><?php echo esc_textarea( $b['metin'] ); ?></textarea>
			<p class="qrms-help"><?php esc_html_e( 'Paragraf için boş satır bırakın.', 'qrms' ); ?></p>
		</div>
		<div class="qas-alan qas-alan-genis" data-qas-gorsel>
			<label for="<?php echo esc_attr( $id ); ?>-gorsel"><?php esc_html_e( 'Görsel (ortam kimliği)', 'qrms' ); ?></label>
			<div class="qas-gorsel-satir">
				<img src="<?php echo esc_url( (string) $kucuk ); ?>" alt="" width="64" height="64" data-qas-onizleme<?php echo $kucuk ? '' : ' hidden'; ?>>
				<input type="number" min="0" id="<?php echo esc_attr( $id ); ?>-gorsel" name="<?php echo esc_attr( $ad ); ?>[gorsel_id]" value="<?php echo $b['gorsel_id'] ? (int) $b['gorsel_id'] : ''; ?>" data-qas-gorsel-id>
				<button type="button" class="qas-dgm" data-qas-gorsel-sec hidden><?php esc_html_e( 'Görsel seç', 'qrms' ); ?></button>
				<button type="button" class="qas-sil" data-qas-gorsel-sil hidden><?php esc_html_e( 'Görseli kaldır', 'qrms' ); ?></button>
			</div>
		</div>
		<div class="qas-alan">
			<label for="<?php echo esc_attr( $id ); ?>-dugme"><?php esc_html_e( 'Buton metni', 'qrms' ); ?></label>
			<input type="text" id="<?php echo esc_attr( $id ); ?>-dugme" name="<?php echo esc_attr( $ad ); ?>[buton_metni]" value="<?php echo esc_attr( $b['buton_metni'] ); ?>" maxlength="60">
		</div>
		<div class="qas-alan">
			<label for="<?php echo esc_attr( $id ); ?>-url"><?php esc_html_e( 'Buton bağlantısı', 'qrms' ); ?></label>
			<input type="text" inputmode="url" id="<?php echo esc_attr( $id ); ?>-url" name="<?php echo esc_attr( $ad ); ?>[buton_url]" value="<?php echo esc_attr( $b['buton_url'] ); ?>" placeholder="https:// · tel: · #bolum-menu">
		</div>
		<?php
	}

	/**
	 * Form bölümünün form seçimi.
	 *
	 * @param array  $b  Bölüm.
	 * @param string $ad Alan adı öneki.
	 * @param string $id Alan kimliği öneki.
	 * @return void
	 */
	private static function render_form_secimi( array $b, $ad, $id ) {
		$secenek = array( '' => __( '— Form seçin —', 'qrms' ) );

		if ( function_exists( 'qrm_cf_get_forms' ) && QRMS_Ana_Sayfa::modul_acik( 'form' ) ) {
			foreach ( (array) qrm_cf_get_forms( array( 'status' => 'active' ) ) as $form ) {
				$secenek[ $form->form_key ] = $form->title;
			}
		}
		// Yayından kaldırılmış ya da modülü kapalı form: kayıtlı seçim kaybolmasın.
		if ( ! isset( $secenek[ $b['form_anahtari'] ] ) ) {
			$secenek[ $b['form_anahtari'] ] = $b['form_anahtari'];
		}

		self::secim( $id . '-form', $ad . '[form_anahtari]', __( 'Form', 'qrms' ), $secenek, $b['form_anahtari'] );
	}
}

<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * مدیریت صفحه تنظیمات افزونه
 */
class WTIP_Settings {

	private static $instance = null;
	const OPTION_KEY = 'wtip_settings';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_post_wtip_save_settings', array( $this, 'save_settings' ) );
	}

	public function add_settings_page() {
		add_submenu_page(
			'woocommerce',
			'تنظیمات چاپ فاکتور',
			'چاپ فاکتور',
			'manage_woocommerce',
			'wtip-settings',
			array( $this, 'render_settings_page' )
		);
	}

	public static function get( $key, $default = '' ) {
		$options = get_option( self::OPTION_KEY, array() );
		return isset( $options[ $key ] ) ? $options[ $key ] : $default;
	}

	public static function get_all() {
		$defaults = array(
			'store_name'      => get_bloginfo( 'name' ),
			'store_phone'     => '',
			'store_address'   => '',
			'store_postcode'  => '',
			'footer_text'     => 'با تشکر از خرید شما',
			'thermal_width'   => '80', // 58 یا 80 میلی‌متر
			'rial_to_toman'   => 'no',
			'show_notes'      => 'yes',
			'logo_id'         => 0,
			'font_regular_url' => '',
			'font_bold_url'    => '',
		);
		$options = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( $options, $defaults );
	}

	public function save_settings() {

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}

		check_admin_referer( 'wtip_save_settings' );

		$options = self::get_all();

		$options['store_name']    = isset( $_POST['store_name'] ) ? sanitize_text_field( wp_unslash( $_POST['store_name'] ) ) : '';
		$options['store_phone']   = isset( $_POST['store_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['store_phone'] ) ) : '';
		$options['store_address'] = isset( $_POST['store_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['store_address'] ) ) : '';
		$options['store_postcode'] = isset( $_POST['store_postcode'] ) ? sanitize_text_field( wp_unslash( $_POST['store_postcode'] ) ) : '';
		$options['footer_text']   = isset( $_POST['footer_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['footer_text'] ) ) : '';
		$options['thermal_width'] = ( isset( $_POST['thermal_width'] ) && '58' === $_POST['thermal_width'] ) ? '58' : '80';
		$options['rial_to_toman'] = ( isset( $_POST['rial_to_toman'] ) && 'yes' === $_POST['rial_to_toman'] ) ? 'yes' : 'no';
		$options['show_notes']    = ( isset( $_POST['show_notes'] ) && 'yes' === $_POST['show_notes'] ) ? 'yes' : 'no';

		// آپلود لوگو
		if ( ! empty( $_FILES['logo_file']['name'] ) ) {
			$attachment_id = $this->handle_media_upload( 'logo_file' );
			if ( $attachment_id ) {
				$options['logo_id'] = $attachment_id;
			}
		}

		// آپلود فونت‌ها (Regular و Bold) — در صورتی که کاربر بخواهد فونت دیگری جایگزین فونت پیش‌فرض بسته‌بندی‌شده کند
		if ( ! empty( $_FILES['font_regular']['name'] ) ) {
			$url = $this->handle_font_upload( 'font_regular', 'IRANYekanX-Regular' );
			if ( $url ) {
				$options['font_regular_url'] = $url;
			}
		}
		if ( ! empty( $_FILES['font_bold']['name'] ) ) {
			$url = $this->handle_font_upload( 'font_bold', 'IRANYekanX-Bold' );
			if ( $url ) {
				$options['font_bold_url'] = $url;
			}
		}

		update_option( self::OPTION_KEY, $options );

		wp_safe_redirect( add_query_arg( array( 'page' => 'wtip-settings', 'updated' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	private function handle_media_upload( $field ) {
		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$attachment_id = media_handle_upload( $field, 0 );
		if ( is_wp_error( $attachment_id ) ) {
			return false;
		}
		return $attachment_id;
	}

	/**
	 * ذخیره فایل فونت آپلودی در پوشه اختصاصی افزونه داخل uploads
	 * فقط فرمت‌های woff/woff2/ttf/otf مجاز هستند
	 * از wp_handle_upload (روش امن و استاندارد وردپرس) استفاده می‌شود، نه move_uploaded_file مستقیم
	 */
	private function handle_font_upload( $field, $target_basename ) {
		$file = $_FILES[ $field ];

		$allowed_ext = array( 'woff2', 'woff', 'ttf', 'otf' );
		$ext         = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );

		if ( ! in_array( $ext, $allowed_ext, true ) ) {
			return false;
		}

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		// وردپرس به‌صورت پیش‌فرض فرمت‌های فونت را مجاز نمی‌داند؛ موقتاً اجازه می‌دهیم
		$allow_font_mimes = function ( $mimes ) {
			$mimes['woff2'] = 'font/woff2';
			$mimes['woff']  = 'font/woff';
			$mimes['ttf']   = 'font/ttf';
			$mimes['otf']   = 'font/otf';
			return $mimes;
		};
		add_filter( 'upload_mimes', $allow_font_mimes );

		$uploaded = wp_handle_upload( $file, array( 'test_form' => false ) );

		remove_filter( 'upload_mimes', $allow_font_mimes );

		if ( empty( $uploaded['file'] ) || ! empty( $uploaded['error'] ) ) {
			return false;
		}

		if ( ! file_exists( WTIP_FONT_UPLOAD_DIR ) ) {
			wp_mkdir_p( WTIP_FONT_UPLOAD_DIR );
		}

		$target_path = WTIP_FONT_UPLOAD_DIR . $target_basename . '.' . $ext;

		// انتقال از مسیر آپلود پیش‌فرض وردپرس به پوشه اختصاصی فونت‌های افزونه
		if ( @rename( $uploaded['file'], $target_path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return WTIP_FONT_UPLOAD_URL . $target_basename . '.' . $ext;
		}

		// اگر انتقال ممکن نشد، همان آدرس پیش‌فرض آپلود وردپرس را برمی‌گردانیم
		return $uploaded['url'];
	}

	public function render_settings_page() {
		$o = self::get_all();
		?>
		<div class="wrap" style="max-width:800px;">
			<h1>تنظیمات چاپ فاکتور</h1>

			<?php if ( isset( $_GET['updated'] ) ) : ?>
				<div class="notice notice-success"><p>تنظیمات ذخیره شد.</p></div>
			<?php endif; ?>

			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="wtip_save_settings" />
				<?php wp_nonce_field( 'wtip_save_settings' ); ?>

				<table class="form-table">
					<tr>
						<th><label for="store_name">نام فروشگاه</label></th>
						<td><input type="text" class="regular-text" id="store_name" name="store_name" value="<?php echo esc_attr( $o['store_name'] ); ?>" /></td>
					</tr>
					<tr>
						<th><label for="store_phone">شماره تماس</label></th>
						<td><input type="text" class="regular-text" id="store_phone" name="store_phone" value="<?php echo esc_attr( $o['store_phone'] ); ?>" /></td>
					</tr>
					<tr>
						<th><label for="store_address">آدرس فروشگاه (فرستنده)</label></th>
						<td><textarea class="large-text" rows="3" id="store_address" name="store_address"><?php echo esc_textarea( $o['store_address'] ); ?></textarea></td>
					</tr>
					<tr>
						<th><label for="store_postcode">کد پستی فروشگاه (فرستنده)</label></th>
						<td><input type="text" class="regular-text" id="store_postcode" name="store_postcode" value="<?php echo esc_attr( $o['store_postcode'] ); ?>" placeholder="مثلاً 1234567890" /></td>
					</tr>
					<tr>
						<th><label for="footer_text">متن پایین فاکتور</label></th>
						<td><textarea class="large-text" rows="2" id="footer_text" name="footer_text"><?php echo esc_textarea( $o['footer_text'] ); ?></textarea></td>
					</tr>
					<tr>
						<th><label for="logo_file">لوگوی فروشگاه</label></th>
						<td>
							<?php if ( $o['logo_id'] ) : ?>
								<div style="margin-bottom:8px;"><?php echo wp_get_attachment_image( $o['logo_id'], array( 80, 80 ) ); ?></div>
							<?php endif; ?>
							<input type="file" id="logo_file" name="logo_file" accept="image/*" />
						</td>
					</tr>
					<tr>
						<th>عرض کاغذ حرارتی</th>
						<td>
							<label><input type="radio" name="thermal_width" value="80" <?php checked( $o['thermal_width'], '80' ); ?> /> ۸۰ میلی‌متر</label>
							&nbsp;&nbsp;
							<label><input type="radio" name="thermal_width" value="58" <?php checked( $o['thermal_width'], '58' ); ?> /> ۵۸ میلی‌متر</label>
						</td>
					</tr>
					<tr>
						<th>تبدیل ریال به تومان</th>
						<td>
							<label><input type="checkbox" name="rial_to_toman" value="yes" <?php checked( $o['rial_to_toman'], 'yes' ); ?> /> قیمت‌ها در فاکتور بر ۱۰ تقسیم شوند (اگر واحد فروشگاه ریال است)</label>
						</td>
					</tr>
					<tr>
						<th>نمایش یادداشت سفارش</th>
						<td>
							<label><input type="checkbox" name="show_notes" value="yes" <?php checked( $o['show_notes'], 'yes' ); ?> /> یادداشت مشتری در فاکتور نمایش داده شود</label>
						</td>
					</tr>
					<tr>
						<th colspan="2"><hr /><h2 style="margin-bottom:0;">فونت IRANYekanX</h2>
							<p class="description">
								به‌صورت پیش‌فرض افزونه سعی می‌کند از فونت بسته‌شده در پوشه <code>assets/fonts</code> استفاده کند.
								در صورتی که می‌خواهید فایل فونت را از همین‌جا آپلود یا جایگزین کنید، از فیلدهای زیر استفاده کنید (فرمت‌های مجاز: woff2, woff, ttf, otf).
							</p>
						</th>
					</tr>
					<tr>
						<th><label for="font_regular">فونت Regular</label></th>
						<td>
							<input type="file" id="font_regular" name="font_regular" accept=".woff2,.woff,.ttf,.otf" />
							<?php if ( $o['font_regular_url'] ) : ?>
								<p class="description">فایل فعلی: <?php echo esc_html( basename( $o['font_regular_url'] ) ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th><label for="font_bold">فونت Bold</label></th>
						<td>
							<input type="file" id="font_bold" name="font_bold" accept=".woff2,.woff,.ttf,.otf" />
							<?php if ( $o['font_bold_url'] ) : ?>
								<p class="description">فایل فعلی: <?php echo esc_html( basename( $o['font_bold_url'] ) ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				</table>

				<?php submit_button( 'ذخیره تنظیمات' ); ?>
			</form>
		</div>
		<?php
	}
}

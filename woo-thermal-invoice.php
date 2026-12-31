<?php
/**
 * Plugin Name: چاپ فاکتور و برگه ارسال (Invoice & Packing Slip Printer) - حرارتی، A5، A4
 * Description: افزودن دکمه چاپ فاکتور در سفارش‌های ووکامرس با چهار قالب: چاپ حرارتی (برای چسباندن روی جعبه ارسال)، A5، A4 و برگه ارسال. فونت پیش‌فرض: IRANYekanX
 * Version: 1.2.0
 * Author: درآیش
 * Author URI: https://darayesh.ir
 * Text Domain: invoice-packing-slip-printer-a5-a4
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 6.0
 * WC tested up to: 9.0
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // جلوگیری از دسترسی مستقیم
}

define( 'WTIP_VERSION', '1.2.0' );
define( 'WTIP_PATH', plugin_dir_path( __FILE__ ) );
define( 'WTIP_URL', plugin_dir_url( __FILE__ ) );
define( 'WTIP_FONT_UPLOAD_DIR', trailingslashit( wp_upload_dir()['basedir'] ) . 'wtip-fonts/' );
define( 'WTIP_FONT_UPLOAD_URL', trailingslashit( wp_upload_dir()['baseurl'] ) . 'wtip-fonts/' );

/**
 * اعلام سازگاری با HPOS (جدول سفارش‌های سفارشی ووکامرس)
 */
add_action( 'before_woocommerce_init', function () {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

/**
 * بررسی فعال بودن ووکامرس قبل از بارگذاری افزونه
 */
add_action( 'plugins_loaded', function () {

	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', function () {
			echo '<div class="notice notice-error"><p>افزونه «چاپ فاکتور ووکامرس» نیاز به فعال بودن ووکامرس دارد.</p></div>';
		} );
		return;
	}

	require_once WTIP_PATH . 'includes/class-wtip-settings.php';
	require_once WTIP_PATH . 'includes/class-wtip-admin.php';
	require_once WTIP_PATH . 'includes/class-wtip-print.php';

	WTIP_Settings::instance();
	WTIP_Admin::instance();
	WTIP_Print::instance();

} );

/**
 * ساخت پوشه آپلود فونت هنگام فعال‌سازی
 */
register_activation_hook( __FILE__, function () {
	if ( ! file_exists( WTIP_FONT_UPLOAD_DIR ) ) {
		wp_mkdir_p( WTIP_FONT_UPLOAD_DIR );
	}
} );

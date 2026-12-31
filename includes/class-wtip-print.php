<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ساخت و خروجی صفحات چاپ فاکتور (حرارتی / A5 / A4)
 */
class WTIP_Print {

	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_post_wtip_print_invoice', array( $this, 'handle_single_print' ) );
		add_action( 'admin_post_wtip_print_invoice_bulk', array( $this, 'handle_bulk_print' ) );
	}

	public function handle_single_print() {
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$type     = isset( $_GET['type'] ) ? sanitize_key( $_GET['type'] ) : 'a4';

		if ( ! $order_id || ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'wtip_print_' . $order_id ) ) {
			wp_die( 'درخواست نامعتبر است.' );
		}
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wp_die( 'سفارش یافت نشد.' );
		}

		$this->render_page( array( $order ), $type );
		exit;
	}

	public function handle_bulk_print() {
		$ids_raw = isset( $_GET['order_ids'] ) ? sanitize_text_field( wp_unslash( $_GET['order_ids'] ) ) : '';
		$type    = isset( $_GET['type'] ) ? sanitize_key( $_GET['type'] ) : 'a4';

		if ( ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'wtip_print_bulk' ) ) {
			wp_die( 'درخواست نامعتبر است.' );
		}
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'دسترسی غیرمجاز' );
		}

		$ids    = array_filter( array_map( 'absint', explode( ',', $ids_raw ) ) );
		$orders = array();
		foreach ( $ids as $id ) {
			$o = wc_get_order( $id );
			if ( $o ) {
				$orders[] = $o;
			}
		}

		if ( empty( $orders ) ) {
			wp_die( 'سفارشی برای چاپ یافت نشد.' );
		}

		$this->render_page( $orders, $type );
		exit;
	}

	/**
	 * قیمت را با توجه به تنظیمات (تبدیل ریال به تومان) فرمت می‌کند
	 */
	public static function format_price( $amount ) {
		$options = WTIP_Settings::get_all();
		if ( 'yes' === $options['rial_to_toman'] ) {
			$amount = $amount / 10;
		}
		return wp_kses_post( wc_price( $amount ) );
	}

	/**
	 * آدرس فایل‌های فونت را برمی‌گرداند: اول فونت آپلودی از تنظیمات، در غیر این صورت فونت بسته‌شده در assets/fonts
	 */
	private function get_font_urls() {
		$options = WTIP_Settings::get_all();

		$regular = $options['font_regular_url'];
		$bold    = $options['font_bold_url'];

		if ( ! $regular ) {
			foreach ( array( 'woff2', 'woff', 'ttf', 'otf' ) as $ext ) {
				if ( file_exists( WTIP_PATH . 'assets/fonts/IRANYekanX-Regular.' . $ext ) ) {
					$regular = WTIP_URL . 'assets/fonts/IRANYekanX-Regular.' . $ext;
					break;
				}
			}
		}
		if ( ! $bold ) {
			foreach ( array( 'woff2', 'woff', 'ttf', 'otf' ) as $ext ) {
				if ( file_exists( WTIP_PATH . 'assets/fonts/IRANYekanX-Bold.' . $ext ) ) {
					$bold = WTIP_URL . 'assets/fonts/IRANYekanX-Bold.' . $ext;
					break;
				}
			}
		}

		return array( 'regular' => $regular, 'bold' => $bold );
	}

	private function font_face_css() {
		$fonts = $this->get_font_urls();
		$css   = '';

		if ( $fonts['regular'] ) {
			$css .= "@font-face{font-family:'IRANYekanX';src:url('" . esc_url_raw( $fonts['regular'] ) . "');font-weight:400;font-style:normal;font-display:swap;}\n";
		}
		if ( $fonts['bold'] ) {
			$css .= "@font-face{font-family:'IRANYekanX';src:url('" . esc_url_raw( $fonts['bold'] ) . "');font-weight:700;font-style:normal;font-display:swap;}\n";
		}

		return $css;
	}

	private function paper_css( $type, $thermal_width ) {
		switch ( $type ) {
			case 'thermal':
				$w = ( '58' === $thermal_width ) ? '58mm' : '80mm';
				return "@page{size:{$w} auto;margin:0;} body{width:{$w};}";
			case 'a5':
			case 'shipping':
				return "@page{size:A5;margin:8mm;}";
			case 'a4':
			default:
				return "@page{size:A4;margin:14mm;}";
		}
	}

	private function render_page( $orders, $type ) {
		if ( ! in_array( $type, array( 'thermal', 'a5', 'a4', 'shipping' ), true ) ) {
			$type = 'a4';
		}

		$options = WTIP_Settings::get_all();

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );

		include WTIP_PATH . 'templates/print-head.php';

		if ( 'thermal' === $type ) {
			$body_template = 'templates/thermal-body.php';
		} elseif ( 'shipping' === $type ) {
			$body_template = 'templates/shipping-body.php';
		} else {
			$body_template = 'templates/invoice-body.php';
		}

		$count = count( $orders );
		foreach ( $orders as $i => $order ) {
			include WTIP_PATH . $body_template;
			if ( $i < $count - 1 ) {
				echo '<div class="wtip-page-break"></div>';
			}
		}

		include WTIP_PATH . 'templates/print-foot.php';
	}
}

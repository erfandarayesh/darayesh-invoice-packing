<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * افزودن دکمه‌های چاپ فاکتور در لیست سفارش‌ها و صفحه تک سفارش
 */
class WTIP_Admin {

	private static $instance = null;

	const LEGACY_SCREEN = 'edit-shop_order';
	const HPOS_SCREEN    = 'woocommerce_page_wc-orders';

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// آیکون‌های چاپ در ستون اقدامات لیست سفارش‌ها (سازگار با HPOS و حالت قدیمی)
		add_filter( 'woocommerce_admin_order_actions', array( $this, 'add_row_actions' ), 10, 2 );

		// دکمه‌های چاپ در صفحه ویرایش تک سفارش
		add_action( 'woocommerce_admin_order_data_after_order_details', array( $this, 'add_single_order_buttons' ) );

		// اقدام گروهی «چاپ فاکتور A4» برای چند سفارش هم‌زمان
		add_filter( 'bulk_actions-' . self::LEGACY_SCREEN, array( $this, 'register_bulk_action' ) );
		add_filter( 'bulk_actions-' . self::HPOS_SCREEN, array( $this, 'register_bulk_action' ) );
		add_filter( 'handle_bulk_actions-' . self::LEGACY_SCREEN, array( $this, 'handle_bulk_action' ), 10, 3 );
		add_filter( 'handle_bulk_actions-' . self::HPOS_SCREEN, array( $this, 'handle_bulk_action' ), 10, 3 );

		// استایل کوچک برای آیکون‌ها در لیست سفارش‌ها
		add_action( 'admin_head', array( $this, 'row_action_icon_styles' ) );

		// باز شدن لینک‌های چاپ در تب/صفحه جدید (خود ووکامرس target را در ستون عملیات پشتیبانی نمی‌کند)
		add_action( 'admin_footer', array( $this, 'force_new_tab_js' ) );
	}

	private function is_orders_screen() {
		$screen = get_current_screen();
		return $screen && in_array( $screen->id, array( self::LEGACY_SCREEN, self::HPOS_SCREEN ), true );
	}

	private function print_url( $order_id, $type ) {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=wtip_print_invoice&order_id=' . absint( $order_id ) . '&type=' . sanitize_key( $type ) ),
			'wtip_print_' . $order_id
		);
	}

	private function bulk_print_url( $order_ids, $type ) {
		$ids = implode( ',', array_map( 'absint', $order_ids ) );
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=wtip_print_invoice_bulk&order_ids=' . $ids . '&type=' . sanitize_key( $type ) ),
			'wtip_print_bulk'
		);
	}

	public function add_row_actions( $actions, $order ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return $actions;
		}

		$order_id = $order->get_id();

		$actions['wtip_thermal'] = array(
			'url'    => $this->print_url( $order_id, 'thermal' ),
			'name'   => 'چاپ حرارتی',
			'action' => 'wtip-thermal wtip-print-action',
		);
		$actions['wtip_a5'] = array(
			'url'    => $this->print_url( $order_id, 'a5' ),
			'name'   => 'چاپ فاکتور A5',
			'action' => 'wtip-a5 wtip-print-action',
		);
		$actions['wtip_a4'] = array(
			'url'    => $this->print_url( $order_id, 'a4' ),
			'name'   => 'چاپ فاکتور A4',
			'action' => 'wtip-a4 wtip-print-action',
		);
		$actions['wtip_shipping'] = array(
			'url'    => $this->print_url( $order_id, 'shipping' ),
			'name'   => 'چاپ برگه ارسال',
			'action' => 'wtip-shipping wtip-print-action',
		);

		return $actions;
	}

	public function row_action_icon_styles() {
		if ( ! $this->is_orders_screen() ) {
			return;
		}
		?>
		<style>
			/* آیکون چاپگر برای همه لینک‌های چاپ در ستون عملیات */
			.wtip-print-action::after { font-family: dashicons; content: "\f169"; }
		</style>
		<?php
	}

	public function force_new_tab_js() {
		if ( ! $this->is_orders_screen() ) {
			return;
		}
		?>
		<script>
		document.addEventListener( 'DOMContentLoaded', function () {
			document.querySelectorAll( 'a.wtip-print-action' ).forEach( function ( el ) {
				el.setAttribute( 'target', '_blank' );
				el.setAttribute( 'rel', 'noopener' );
			} );
		} );
		</script>
		<?php
	}

	public function add_single_order_buttons( $order ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$order_id = $order->get_id();
		?>
		<div class="wtip-single-order-print" style="margin:10px 0; padding-top:10px; border-top:1px solid #eee;">
			<strong style="display:block; margin-bottom:6px;">چاپ:</strong>
			<a class="button" target="_blank" href="<?php echo esc_url( $this->print_url( $order_id, 'thermal' ) ); ?>">🧾 حرارتی</a>
			<a class="button" target="_blank" href="<?php echo esc_url( $this->print_url( $order_id, 'a5' ) ); ?>">📄 A5</a>
			<a class="button" target="_blank" href="<?php echo esc_url( $this->print_url( $order_id, 'a4' ) ); ?>">📄 A4</a>
			<a class="button" target="_blank" href="<?php echo esc_url( $this->print_url( $order_id, 'shipping' ) ); ?>">📦 برگه ارسال</a>
		</div>
		<?php
	}

	public function register_bulk_action( $actions ) {
		$actions['wtip_bulk_print_thermal']  = 'چاپ حرارتی سفارش‌های انتخابی';
		$actions['wtip_bulk_print_a5']       = 'چاپ فاکتور A5 سفارش‌های انتخابی';
		$actions['wtip_bulk_print_a4']       = 'چاپ فاکتور A4 سفارش‌های انتخابی';
		$actions['wtip_bulk_print_shipping'] = 'چاپ برگه ارسال سفارش‌های انتخابی';
		return $actions;
	}

	public function handle_bulk_action( $redirect_to, $action, $order_ids ) {
		$map = array(
			'wtip_bulk_print_thermal'  => 'thermal',
			'wtip_bulk_print_a5'       => 'a5',
			'wtip_bulk_print_a4'       => 'a4',
			'wtip_bulk_print_shipping' => 'shipping',
		);

		if ( ! isset( $map[ $action ] ) || empty( $order_ids ) ) {
			return $redirect_to;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return $redirect_to;
		}

		return $this->bulk_print_url( $order_ids, $map[ $action ] );
	}
}

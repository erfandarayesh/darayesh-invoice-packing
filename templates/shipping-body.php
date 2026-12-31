<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * برگه ارسال — فقط مشخصات فرستنده و گیرنده، بدون مبلغ و هزینه
 * مناسب زمانی که نباید مبلغ فاکتور به چشم مأمور پست/باربری یا روی جعبه بیفتد
 * متغیرهای در دسترس: $order (WC_Order), $options, $type
 */

$logo_id  = $options['logo_id'];
$logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';

$order_date = $order->get_date_created();
$date_str   = $order_date ? $order_date->date_i18n( 'Y/m/d H:i' ) : '';
if ( function_exists( 'gregorian_to_jalali' ) && $order_date ) {
	list( $jy, $jm, $jd ) = gregorian_to_jalali( (int) $order_date->date( 'Y' ), (int) $order_date->date( 'n' ), (int) $order_date->date( 'j' ) );
	$date_str = sprintf( '%04d/%02d/%02d %s', $jy, $jm, $jd, $order_date->date_i18n( 'H:i' ) );
}

$has_shipping_address = (bool) $order->get_formatted_shipping_address();
$recipient_name        = $has_shipping_address
	? trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() )
	: trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
$recipient_phone        = ( method_exists( $order, 'get_shipping_phone' ) && $order->get_shipping_phone() )
	? $order->get_shipping_phone()
	: $order->get_billing_phone();
$recipient_address_raw  = $has_shipping_address ? $order->get_formatted_shipping_address() : $order->get_formatted_billing_address();
?>
<style>
	.wtip-type-shipping .wtip-header { justify-content: center; flex-direction: column; }
	.wtip-type-shipping .wtip-store-name { font-size: 20px; }
	.wtip-type-shipping .wtip-parties { margin-top: 16px; gap: 16px; }
	.wtip-type-shipping .wtip-recipient, .wtip-type-shipping .wtip-sender { padding: 14px 16px; }
	.wtip-type-shipping .wtip-recipient .name, .wtip-type-shipping .wtip-sender .name { font-size: 20px; }
	.wtip-type-shipping .wtip-recipient .phone, .wtip-type-shipping .wtip-sender .phone,
	.wtip-type-shipping .wtip-recipient .postcode, .wtip-type-shipping .wtip-sender .postcode { font-size: 16px; }
	.wtip-type-shipping .wtip-recipient .address, .wtip-type-shipping .wtip-sender .address { font-size: 14px; }
	.wtip-type-shipping .wtip-meta-row { justify-content: center; }
</style>

<div class="wtip-invoice">

	<div class="wtip-header">
		<?php if ( $logo_url ) : ?>
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="لوگو" />
		<?php endif; ?>
		<p class="wtip-store-name"><?php echo esc_html( $options['store_name'] ); ?></p>
	</div>

	<div class="wtip-meta-row">
		<span>شماره سفارش: <strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong></span>
		<span>تاریخ: <?php echo esc_html( $date_str ); ?></span>
	</div>

	<div class="wtip-parties">
		<div class="wtip-sender">
			<h3>فرستنده</h3>
			<div class="name"><?php echo esc_html( $options['store_name'] ); ?></div>
			<?php if ( $options['store_phone'] ) : ?>
				<div class="phone">📞 <?php echo esc_html( $options['store_phone'] ); ?></div>
			<?php endif; ?>
			<?php if ( $options['store_address'] ) : ?>
				<div class="address"><?php echo esc_html( $options['store_address'] ); ?></div>
			<?php endif; ?>
			<?php if ( $options['store_postcode'] ) : ?>
				<div class="postcode">کدپستی: <?php echo esc_html( $options['store_postcode'] ); ?></div>
			<?php endif; ?>
		</div>
		<div class="wtip-recipient">
			<h3>گیرنده</h3>
			<div class="name"><?php echo esc_html( $recipient_name ); ?></div>
			<?php if ( $recipient_phone ) : ?>
				<div class="phone">📞 <?php echo esc_html( $recipient_phone ); ?></div>
			<?php endif; ?>
			<div class="address"><?php echo wp_kses_post( $recipient_address_raw ); ?></div>
		</div>
	</div>

	<?php if ( $options['footer_text'] ) : ?>
		<div class="wtip-footer"><?php echo esc_html( $options['footer_text'] ); ?></div>
	<?php endif; ?>

</div>

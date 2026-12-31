<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * بدنه فاکتور حرارتی — مناسب برای چاپ روی پرینتر حرارتی و چسباندن روی جعبه ارسال
 * متغیرهای در دسترس: $order (WC_Order), $options, $type
 */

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
	.wtip-type-thermal .wtip-invoice { padding: 6px 8px; }
	.wtip-type-thermal .wtip-store-name { font-size: 15px; text-align: center; }
	.wtip-type-thermal .wtip-store-meta { text-align: center; font-size: 10.5px; }
	.wtip-type-thermal .wtip-header { flex-direction: column; align-items: center; border-bottom: 1px dashed #333; }
	.wtip-type-thermal .wtip-header img { margin-bottom: 4px; }
	.wtip-type-thermal .wtip-meta-row { flex-direction: column; gap: 2px; font-size: 11px; }
	.wtip-type-thermal .wtip-recipient { text-align: center; }
	.wtip-type-thermal .wtip-recipient .name { font-size: 20px; }
	.wtip-type-thermal .wtip-recipient .phone { font-size: 18px; text-align: center; }
	.wtip-type-thermal .wtip-recipient .address { font-size: 13px; }
	.wtip-type-thermal table.wtip-items { font-size: 11px; }
	.wtip-type-thermal table.wtip-items th, .wtip-type-thermal table.wtip-items td { padding: 3px 4px; }
	.wtip-type-thermal .wtip-totals { max-width: 100%; font-size: 13px; }
	.wtip-type-thermal .wtip-grand-total td { font-size: 17px; text-align: center; }
	.wtip-type-thermal .wtip-footer { font-size: 11px; }
</style>

<div class="wtip-invoice">

	<div class="wtip-header">
		<?php
		$logo_id  = $options['logo_id'];
		$logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'thumbnail' ) : '';
		if ( $logo_url ) :
			?>
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="لوگو" style="max-height:44px;" />
		<?php endif; ?>
		<p class="wtip-store-name"><?php echo esc_html( $options['store_name'] ); ?></p>
		<?php if ( $options['store_phone'] ) : ?>
			<p class="wtip-store-meta">تلفن: <?php echo esc_html( $options['store_phone'] ); ?></p>
		<?php endif; ?>
	</div>

	<div class="wtip-meta-row">
		<span>شماره سفارش: <strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong></span>
		<span>تاریخ: <?php echo esc_html( $date_str ); ?></span>
	</div>

	<div class="wtip-recipient">
		<h3>گیرنده مرسوله</h3>
		<div class="name"><?php echo esc_html( $recipient_name ); ?></div>
		<?php if ( $recipient_phone ) : ?>
			<div class="phone">📞 <?php echo esc_html( $recipient_phone ); ?></div>
		<?php endif; ?>
		<div class="address"><?php echo wp_kses_post( $recipient_address_raw ); ?></div>
	</div>

	<table class="wtip-items">
		<thead>
			<tr>
				<th>محصول</th>
				<th style="width:32px;">تعداد</th>
				<th style="width:70px;">جمع</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $order->get_items() as $item ) : ?>
				<tr>
					<td class="wtip-prod-name"><?php echo esc_html( $item->get_name() ); ?></td>
					<td><?php echo esc_html( $item->get_quantity() ); ?></td>
					<td><?php echo WTIP_Print::format_price( $item->get_total() ); // phpcs:ignore ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<table class="wtip-totals">
		<?php if ( (float) $order->get_shipping_total() > 0 ) : ?>
			<tr>
				<td>هزینه ارسال:</td>
				<td><?php echo WTIP_Print::format_price( $order->get_shipping_total() ); // phpcs:ignore ?></td>
			</tr>
		<?php endif; ?>
		<tr class="wtip-grand-total">
			<td colspan="2">مبلغ قابل پرداخت: <?php echo WTIP_Print::format_price( $order->get_total() ); // phpcs:ignore ?></td>
		</tr>
	</table>

	<?php if ( 'yes' === $options['show_notes'] && $order->get_customer_note() ) : ?>
		<div class="wtip-notes"><?php echo esc_html( $order->get_customer_note() ); ?></div>
	<?php endif; ?>

	<?php if ( $options['footer_text'] ) : ?>
		<div class="wtip-footer"><?php echo esc_html( $options['footer_text'] ); ?></div>
	<?php endif; ?>

</div>

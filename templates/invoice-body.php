<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * بدنه فاکتور استاندارد (برای چاپ A5 و A4)
 * متغیرهای در دسترس: $order (WC_Order), $options (تنظیمات افزونه), $type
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
$recipient_name       = $has_shipping_address
	? trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() )
	: trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
$recipient_phone       = ( method_exists( $order, 'get_shipping_phone' ) && $order->get_shipping_phone() )
	? $order->get_shipping_phone()
	: $order->get_billing_phone();
$recipient_address_raw = $has_shipping_address ? $order->get_formatted_shipping_address() : $order->get_formatted_billing_address();
?>
<div class="wtip-invoice">

	<div class="wtip-header">
		<div>
			<p class="wtip-store-name"><?php echo esc_html( $options['store_name'] ); ?></p>
		</div>
		<?php if ( $logo_url ) : ?>
			<img src="<?php echo esc_url( $logo_url ); ?>" alt="لوگو" />
		<?php endif; ?>
	</div>

	<div class="wtip-meta-row">
		<span>شماره سفارش: <strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong></span>
		<span>تاریخ: <?php echo esc_html( $date_str ); ?></span>
		<span>روش پرداخت: <?php echo esc_html( $order->get_payment_method_title() ); ?></span>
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

	<table class="wtip-items">
		<thead>
			<tr>
				<th style="width:26px;">ردیف</th>
				<th>شرح محصول</th>
				<th style="width:50px;">تعداد</th>
				<th style="width:90px;">قیمت واحد</th>
				<th style="width:90px;">جمع</th>
			</tr>
		</thead>
		<tbody>
			<?php
			$row = 1;
			foreach ( $order->get_items() as $item ) :
				$qty        = $item->get_quantity();
				$line_total = (float) $item->get_total();
				$unit_price = $qty ? $line_total / $qty : $line_total;
				?>
				<tr>
					<td><?php echo esc_html( $row++ ); ?></td>
					<td class="wtip-prod-name"><?php echo esc_html( $item->get_name() ); ?></td>
					<td><?php echo esc_html( $qty ); ?></td>
					<td><?php echo WTIP_Print::format_price( $unit_price ); // phpcs:ignore ?></td>
					<td><?php echo WTIP_Print::format_price( $line_total ); // phpcs:ignore ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<table class="wtip-totals">
		<tr>
			<td>جمع جزء:</td>
			<td><?php echo WTIP_Print::format_price( $order->get_subtotal() ); // phpcs:ignore ?></td>
		</tr>
		<?php if ( (float) $order->get_total_discount() > 0 ) : ?>
			<tr>
				<td>تخفیف:</td>
				<td>-<?php echo WTIP_Print::format_price( $order->get_total_discount() ); // phpcs:ignore ?></td>
			</tr>
		<?php endif; ?>
		<?php if ( (float) $order->get_shipping_total() > 0 ) : ?>
			<tr>
				<td>هزینه ارسال:</td>
				<td><?php echo WTIP_Print::format_price( $order->get_shipping_total() ); // phpcs:ignore ?></td>
			</tr>
		<?php endif; ?>
		<?php if ( (float) $order->get_total_tax() > 0 ) : ?>
			<tr>
				<td>مالیات:</td>
				<td><?php echo WTIP_Print::format_price( $order->get_total_tax() ); // phpcs:ignore ?></td>
			</tr>
		<?php endif; ?>
		<tr class="wtip-grand-total">
			<td>مبلغ نهایی:</td>
			<td><?php echo WTIP_Print::format_price( $order->get_total() ); // phpcs:ignore ?></td>
		</tr>
	</table>

	<?php if ( 'yes' === $options['show_notes'] && $order->get_customer_note() ) : ?>
		<div class="wtip-notes">
			<strong>یادداشت مشتری:</strong> <?php echo esc_html( $order->get_customer_note() ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $options['footer_text'] ) : ?>
		<div class="wtip-footer"><?php echo esc_html( $options['footer_text'] ); ?></div>
	<?php endif; ?>

</div>

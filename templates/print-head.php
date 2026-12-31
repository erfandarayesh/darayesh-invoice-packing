<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
/**
 * سربرگ مشترک صفحه چاپ
 * متغیرهای در دسترس: $type, $options
 */
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8" />
<title>چاپ فاکتور</title>
<style>
<?php echo $this->font_face_css(); // phpcs:ignore ?>
<?php echo $this->paper_css( $type, $options['thermal_width'] ); // phpcs:ignore ?>

* { box-sizing: border-box; }
html, body {
	margin: 0;
	padding: 0;
	font-family: 'IRANYekanX', Tahoma, 'Iranian Sans', sans-serif;
	color: #111;
	direction: rtl;
}
.wtip-invoice {
	padding: 12px;
	page-break-after: always;
}
.wtip-page-break { page-break-after: always; }

.wtip-header { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #222; padding-bottom: 8px; margin-bottom: 10px; }
.wtip-header img { max-height: 60px; max-width: 140px; }
.wtip-store-name { font-size: 18px; font-weight: 700; margin: 0; }
.wtip-store-meta { font-size: 12px; color: #444; margin: 2px 0 0; }

.wtip-meta-row { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 8px; flex-wrap: wrap; gap: 4px 16px; }

.wtip-parties { display: flex; gap: 10px; margin-bottom: 10px; align-items: stretch; }
.wtip-parties > div { flex: 1; margin-bottom: 0; }

.wtip-recipient, .wtip-sender { border: 1px solid #333; border-radius: 6px; padding: 8px 10px; margin-bottom: 10px; background: #fafafa; }
.wtip-recipient h3, .wtip-sender h3 { margin: 0 0 4px; font-size: 13px; }
.wtip-recipient .name, .wtip-sender .name { font-size: 16px; font-weight: 700; }
.wtip-recipient .phone, .wtip-sender .phone,
.wtip-recipient .postcode, .wtip-sender .postcode { font-size: 13.5px; font-weight: 700; direction: ltr; text-align: right; unicode-bidi: plaintext; }
.wtip-recipient .address, .wtip-sender .address { font-size: 12.5px; margin-top: 4px; }
.wtip-sender { background: #f4f6fb; }

table.wtip-items { width: 100%; border-collapse: collapse; font-size: 12.5px; margin-bottom: 10px; }
table.wtip-items th, table.wtip-items td { border: 1px solid #ccc; padding: 5px 6px; text-align: center; }
table.wtip-items th { background: #f0f0f0; }
table.wtip-items td.wtip-prod-name { text-align: right; }

.wtip-totals { width: 100%; max-width: 260px; margin-inline-start: auto; font-size: 13px; }
.wtip-totals tr td { padding: 3px 4px; }
.wtip-totals tr.wtip-grand-total td { font-size: 15px; font-weight: 700; border-top: 2px solid #222; padding-top: 6px; }

.wtip-notes { font-size: 12px; margin-top: 8px; padding: 6px 8px; background: #fff8e1; border: 1px dashed #c9a227; border-radius: 4px; }
.wtip-footer { text-align: center; font-size: 12px; color: #555; margin-top: 14px; border-top: 1px dashed #999; padding-top: 8px; }

.wtip-print-bar { position: fixed; top: 10px; left: 10px; z-index: 999; }
.wtip-print-bar button { font-family: inherit; font-size: 13px; padding: 6px 14px; cursor: pointer; border-radius: 5px; border: 1px solid #333; background: #222; color: #fff; }

@media print {
	.wtip-print-bar { display: none !important; }
	.wtip-invoice:last-child { page-break-after: auto; }
}
</style>
</head>
<body class="wtip-type-<?php echo esc_attr( $type ); ?>">
<div class="wtip-print-bar">
	<button onclick="window.print()">چاپ</button>
</div>

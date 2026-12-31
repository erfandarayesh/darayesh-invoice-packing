<?php
// اگر مستقیم و بدون درخواست حذف وردپرس اجرا شود، متوقف شود
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wtip_settings' );

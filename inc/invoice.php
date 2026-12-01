<?php
/**
 * Dotshoes invoices.
 *
 * - Printable invoice page (browser "Save as PDF" for downloading).
 * - Customers get a signed link from the Track Order page (valid 7 days);
 *   shop managers can open any invoice from the order screen.
 * - URL: /?zx_invoice=<order id>&exp=<timestamp>&sig=<signature>[&print=1]
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/** Shop details printed on the invoice. Edit here if they change. */
function zx_invoice_shop() {
	return array(
		'name'    => zaltyx_brand(),
		'address' => zaltyx_location()['address'],
		'phone'   => '+92 300 1234567',
		'email'   => function_exists( 'zx_mail_settings' ) ? zx_mail_settings()['notify_email'] : get_option( 'admin_email' ),
		'website' => preg_replace( '#^https?://#', '', home_url() ),
	);
}

function zx_invoice_number( WC_Order $order ) {
	return 'INV-' . str_pad( (string) $order->get_order_number(), 5, '0', STR_PAD_LEFT );
}

/* ---------- Signed links ---------- */
function zx_invoice_signature( $order_id, $exp, $email ) {
	return hash_hmac( 'sha256', $order_id . '|' . $exp . '|' . strtolower( (string) $email ), wp_salt( 'auth' ) );
}

function zx_invoice_url( WC_Order $order, $print = false ) {
	$exp  = time() + 7 * DAY_IN_SECONDS;
	$args = array(
		'zx_invoice' => $order->get_id(),
		'exp'        => $exp,
		'sig'        => zx_invoice_signature( $order->get_id(), $exp, $order->get_billing_email() ),
	);
	if ( $print ) {
		$args['print'] = 1;
	}
	return add_query_arg( $args, home_url( '/' ) );
}

/* ---------- Serve the invoice ---------- */
add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['zx_invoice'] ) ) {
		return;
	}
	$order = wc_get_order( absint( $_GET['zx_invoice'] ) );
	$exp   = isset( $_GET['exp'] ) ? absint( $_GET['exp'] ) : 0;
	$sig   = isset( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( $_GET['sig'] ) ) : '';

	$allowed = false;
	if ( $order && ! ( $order instanceof WC_Order_Refund ) ) {
		if ( current_user_can( 'edit_shop_orders' ) ) {
			$allowed = true; // Shop manager / admin.
		} elseif ( $exp >= time() && hash_equals( zx_invoice_signature( $order->get_id(), $exp, $order->get_billing_email() ), $sig ) ) {
			$allowed = true; // Valid customer link.
		}
	}

	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow', true );
	if ( ! $allowed ) {
		status_header( 403 );
		wp_die(
			'This invoice link is invalid or has expired. Please look up your order again on the <a href="' . esc_url( function_exists( 'zx_track_page_url' ) ? zx_track_page_url() : home_url( '/' ) ) . '">Track Order</a> page.',
			'Invoice not available',
			array( 'response' => 403 )
		);
	}
	zx_render_invoice( $order, ! empty( $_GET['print'] ) );
	exit;
} );

/* ---------- Links: admin order screen ---------- */
add_action( 'woocommerce_admin_order_data_after_order_details', function ( $order ) {
	echo '<p class="form-field form-field-wide"><a class="button" href="' . esc_url( zx_invoice_url( $order ) ) . '" target="_blank">🧾 View invoice</a> <a class="button" href="' . esc_url( zx_invoice_url( $order, true ) ) . '" target="_blank">Download PDF</a></p>';
}, 20 );

/* Quick "Invoice" button in the Orders list. */
add_filter( 'woocommerce_admin_order_actions', function ( $actions, $order ) {
	$actions['zx_invoice'] = array( 'url' => zx_invoice_url( $order ), 'name' => 'Invoice', 'action' => 'zx_invoice' );
	return $actions;
}, 20, 2 );
add_action( 'admin_head', function () {
	echo '<style>.wc-action-button-zx_invoice::after{font-family:dashicons!important;content:"\f497"!important}</style>';
	echo '<script>document.addEventListener("click",function(e){var a=e.target.closest(".wc-action-button-zx_invoice");if(a){a.target="_blank";}});</script>';
} );

/* ---------- Invoice HTML ---------- */
function zx_render_invoice( WC_Order $order, $auto_print = false ) {
	$shop     = zx_invoice_shop();
	$status   = $order->get_status();
	$paid     = $order->has_status( 'completed' ) || ( $order->is_paid() && 'cod' !== $order->get_payment_method() );
	$plan     = $order->get_meta( '_zx_plan_label' );
	$date_fmt = get_option( 'date_format' );
	$money    = function ( $v ) use ( $order ) {
		return wp_kses_post( wc_price( $v, array( 'currency' => $order->get_currency() ) ) );
	};
	$created  = $order->get_date_created();
	$logo_svg = function_exists( 'zaltyx_shoe_svg' ) ? zaltyx_shoe_svg() : '';
	?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( zx_invoice_number( $order ) . ' – ' . $shop['name'] ); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;800&family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
	*{box-sizing:border-box}
	body{margin:0;background:#efe6dc;color:#1f1813;font:14px/1.55 Inter,Arial,Helvetica,sans-serif}
	.toolbar{position:sticky;top:0;z-index:2;display:flex;flex-wrap:wrap;gap:10px;justify-content:center;padding:14px;background:#1f1813}
	.toolbar a,.toolbar button{display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border:0;border-radius:30px;background:#b5602a;color:#fff;font:600 14px Inter,Arial,sans-serif;text-decoration:none;cursor:pointer}
	.toolbar a.ghost{background:transparent;border:1px solid rgba(255,255,255,.3)}
	.toolbar a:hover,.toolbar button:hover{filter:brightness(1.1)}
	.hint{width:100%;margin:0;text-align:center;color:#cbbfb2;font-size:12px}
	.sheet{width:min(820px,calc(100% - 24px));margin:24px auto 40px;padding:48px 52px;background:#fff;border-radius:14px;box-shadow:0 20px 60px rgba(60,40,25,.15)}
	.head{display:flex;justify-content:space-between;gap:24px;align-items:flex-start;padding-bottom:26px;border-bottom:3px solid #1f1813}
	.brand{display:flex;align-items:center;gap:12px}
	.brand-icon{width:48px;height:48px;display:grid;place-items:center;border-radius:14px;background:#1f1813;color:#e9b98d}
	.brand strong{font:800 28px/1 Outfit,Arial,sans-serif;letter-spacing:-.03em}
	.brand strong span{color:#b5602a}
	.shop{margin-top:10px;color:#85776b;font-size:13px}
	.title{text-align:right}
	.title h1{margin:0;font:800 34px/1 Outfit,Arial,sans-serif;letter-spacing:.04em;color:#b5602a}
	.title p{margin:6px 0 0;font-size:13px}
	.badge{display:inline-block;margin-top:10px;padding:5px 14px;border-radius:20px;font-weight:700;font-size:12px;letter-spacing:.06em;text-transform:uppercase}
	.badge.paid{background:#dcfce7;color:#166534}
	.badge.due{background:#fde7d6;color:#8f4719}
	.badge.void{background:#fee2e2;color:#991b1b}
	.parties{display:grid;grid-template-columns:1fr 1fr;gap:24px;margin:28px 0}
	.parties h3{margin:0 0 6px;color:#85776b;font-size:11px;letter-spacing:.12em;text-transform:uppercase}
	.parties p{margin:0}
	table{width:100%;border-collapse:collapse}
	thead th{padding:12px 10px;background:#f3eae0;text-align:left;font-size:12px;letter-spacing:.06em;text-transform:uppercase}
	thead th:first-child{border-radius:8px 0 0 8px}thead th:last-child{border-radius:0 8px 8px 0}
	td{padding:14px 10px;border-bottom:1px solid #eadfd3;vertical-align:middle}
	.num{text-align:right;white-space:nowrap}
	.prod{display:flex;align-items:center;gap:12px}
	.prod img{width:46px;height:46px;border-radius:8px;object-fit:cover}
	.prod small{display:block;color:#85776b}
	.totals{width:320px;margin:20px 0 0 auto}
	.totals div{display:flex;justify-content:space-between;gap:16px;padding:6px 0}
	.totals .grand{margin-top:6px;padding-top:12px;border-top:2px solid #1f1813;font:800 20px Outfit,Arial,sans-serif}
	.totals .grand span:last-child{color:#b5602a}
	.notes{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:30px}
	.note{padding:16px 18px;border-radius:10px;background:#faf5ef;font-size:13px}
	.note strong{display:block;margin-bottom:2px}
	.thanks{margin-top:34px;padding-top:20px;border-top:1px dashed #eadfd3;text-align:center;color:#85776b;font-size:13px}
	.thanks strong{display:block;color:#1f1813;font:700 18px Outfit,Arial,sans-serif}
	@media (max-width:640px){
		.sheet{padding:26px 20px}.head{flex-direction:column}.title{text-align:left}
		.parties,.notes{grid-template-columns:1fr}.totals{width:100%}
		.prod img{display:none}thead th:nth-child(3),td:nth-child(3){display:none}
	}
	@media print{
		@page{size:A4;margin:12mm}
		body{background:#fff}
		.toolbar{display:none}
		.sheet{width:auto;margin:0;padding:0;border-radius:0;box-shadow:none}
		thead th,.badge,.note,.brand-icon{-webkit-print-color-adjust:exact;print-color-adjust:exact}
	}
</style>
</head>
<body>
	<div class="toolbar">
		<button type="button" onclick="window.print()">⬇ Download PDF</button>
		<a class="ghost" href="javascript:window.print()">🖨 Print</a>
		<a class="ghost" href="<?php echo esc_url( function_exists( 'zx_track_url' ) ? zx_track_url( $order ) : home_url( '/' ) ); ?>">← Back to tracking</a>
		<p class="hint">To download: click "Download PDF", then choose <strong>Save as PDF</strong> as the destination.</p>
	</div>

	<main class="sheet">
		<header class="head">
			<div>
				<div class="brand">
					<span class="brand-icon"><?php echo $logo_svg; // Static SVG. ?></span>
					<?php
					$name = esc_html( $shop['name'] );
					if ( preg_match( '/^(.+?)(shoes)$/i', $shop['name'], $m ) ) {
						$name = esc_html( $m[1] ) . '<span>' . esc_html( $m[2] ) . '</span>';
					}
					?>
					<strong><?php echo $name; // Escaped above. ?></strong>
				</div>
				<div class="shop">
					<?php echo esc_html( $shop['address'] ); ?><br>
					<?php echo esc_html( $shop['phone'] ); ?> · <?php echo esc_html( $shop['email'] ); ?><br>
					<?php echo esc_html( $shop['website'] ); ?>
				</div>
			</div>
			<div class="title">
				<h1>INVOICE</h1>
				<p><strong><?php echo esc_html( zx_invoice_number( $order ) ); ?></strong></p>
				<p>Order #<?php echo esc_html( $order->get_order_number() ); ?></p>
				<p>Date: <?php echo esc_html( $created ? $created->date_i18n( $date_fmt ) : '' ); ?></p>
				<?php if ( in_array( $status, array( 'cancelled', 'refunded', 'failed' ), true ) ) : ?>
					<span class="badge void"><?php echo esc_html( wc_get_order_status_name( $status ) ); ?></span>
				<?php elseif ( $paid ) : ?>
					<span class="badge paid">Paid</span>
				<?php else : ?>
					<span class="badge due">Due on delivery</span>
				<?php endif; ?>
			</div>
		</header>

		<section class="parties">
			<div>
				<h3>Billed to</h3>
				<p><strong><?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></strong></p>
				<p><?php echo esc_html( $order->get_billing_address_1() ); ?></p>
				<p><?php echo esc_html( trim( $order->get_billing_city() . ' ' . $order->get_billing_postcode() ) ); ?><?php echo $order->get_billing_country() ? ', ' . esc_html( WC()->countries->countries[ $order->get_billing_country() ] ?? $order->get_billing_country() ) : ''; ?></p>
				<p><?php echo esc_html( $order->get_billing_phone() ); ?></p>
				<p><?php echo esc_html( $order->get_billing_email() ); ?></p>
			</div>
			<div>
				<h3>Order details</h3>
				<p><strong>Payment:</strong> <?php echo esc_html( $order->get_payment_method_title() ?: '—' ); ?></p>
				<p><strong>Status:</strong> <?php echo esc_html( wc_get_order_status_name( $status ) ); ?></p>
				<?php if ( $plan ) : ?>
					<p><strong>Delivery plan:</strong> <?php echo esc_html( $plan ); ?></p>
				<?php endif; ?>
				<?php if ( $order->get_date_completed() ) : ?>
					<p><strong>Delivered:</strong> <?php echo esc_html( $order->get_date_completed()->date_i18n( $date_fmt ) ); ?></p>
				<?php endif; ?>
			</div>
		</section>

		<table>
			<thead><tr><th>Product</th><th>Size</th><th class="num">Unit price</th><th class="num">Qty</th><th class="num">Amount</th></tr></thead>
			<tbody>
				<?php foreach ( $order->get_items() as $item ) : ?>
					<?php
					$qty  = max( 1, (int) $item->get_quantity() );
					$img  = get_the_post_thumbnail_url( $item->get_product_id(), 'thumbnail' );
					$size = $item->get_meta( 'Size' );
					?>
					<tr>
						<td><div class="prod"><?php if ( $img ) : ?><img src="<?php echo esc_url( $img ); ?>" alt=""><?php endif; ?><div><strong><?php echo esc_html( $item->get_name() ); ?></strong><small>Handcrafted in Lahore</small></div></div></td>
						<td><?php echo esc_html( $size ?: '—' ); ?></td>
						<td class="num"><?php echo $money( $item->get_subtotal() / $qty ); ?></td>
						<td class="num"><?php echo (int) $qty; ?></td>
						<td class="num"><?php echo $money( $item->get_total() ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="totals">
			<div><span>Subtotal</span><span><?php echo $money( $order->get_subtotal() ); ?></span></div>
			<?php if ( (float) $order->get_discount_total() > 0 ) : ?>
				<div><span>Discount</span><span>−<?php echo $money( $order->get_discount_total() ); ?></span></div>
			<?php endif; ?>
			<?php foreach ( $order->get_fees() as $fee ) : ?>
				<div><span><?php echo esc_html( $fee->get_name() ); ?></span><span><?php echo $money( $fee->get_total() ); ?></span></div>
			<?php endforeach; ?>
			<?php if ( (float) $order->get_shipping_total() > 0 ) : ?>
				<div><span>Shipping</span><span><?php echo $money( $order->get_shipping_total() ); ?></span></div>
			<?php endif; ?>
			<?php if ( (float) $order->get_total_tax() > 0 ) : ?>
				<div><span>Tax</span><span><?php echo $money( $order->get_total_tax() ); ?></span></div>
			<?php endif; ?>
			<div class="grand"><span>Total</span><span><?php echo $money( $order->get_total() ); ?></span></div>
		</div>

		<section class="notes">
			<div class="note"><strong>Payment</strong><?php echo $paid ? 'Received with thanks.' : 'Cash on delivery: please pay ' . wp_strip_all_tags( $money( $order->get_total() ) ) . ' when your shoes arrive.'; ?></div>
			<div class="note"><strong>Need help?</strong>Call <?php echo esc_html( $shop['phone'] ); ?> or visit us at Shah Alam Market, Lahore. Please quote <?php echo esc_html( zx_invoice_number( $order ) ); ?>.</div>
		</section>

		<footer class="thanks">
			<strong>Thank you for shopping with <?php echo esc_html( $shop['name'] ); ?>!</strong>
			Handcrafted footwear from Lahore since 1996.
		</footer>
	</main>

	<?php if ( $auto_print ) : ?>
		<script>window.addEventListener( 'load', function () { setTimeout( function () { window.print(); }, 600 ); } );</script>
	<?php endif; ?>
</body>
</html>
	<?php
}

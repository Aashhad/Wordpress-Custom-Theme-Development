<?php
/**
 * Dotshoes order workflow + customer order tracking.
 *
 * Status flow:  Processing → Shipped → Completed
 *  - Adds a "Shipped" status to WooCommerce (Orders list, bulk actions, quick buttons).
 *  - Quick buttons in WooCommerce → Orders: "Mark shipped" (processing orders),
 *    "Mark completed" (processing + shipped orders).
 *  - Customer is emailed when the order ships (customer note) and when it is
 *    completed (WooCommerce "Completed order" email).
 *  - Track Order page (page-track-order.php) shows the status timeline.
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

/* =========================================================================
 * "Shipped" status
 * ====================================================================== */
add_action( 'init', function () {
	register_post_status( 'wc-shipped', array(
		'label'                     => 'Shipped',
		'public'                    => true,
		'exclude_from_search'       => false,
		'show_in_admin_all_list'    => true,
		'show_in_admin_status_list' => true,
		/* translators: %s: number of orders */
		'label_count'               => _n_noop( 'Shipped <span class="count">(%s)</span>', 'Shipped <span class="count">(%s)</span>' ),
	) );
} );

/* Insert "Shipped" right after "Processing" everywhere WooCommerce lists statuses. */
add_filter( 'wc_order_statuses', function ( $statuses ) {
	$out = array();
	foreach ( $statuses as $key => $label ) {
		$out[ $key ] = $label;
		if ( 'wc-processing' === $key ) {
			$out['wc-shipped'] = 'Shipped';
		}
	}
	return $out;
} );

/* Shipped orders count as paid/active for reports and stock. */
add_filter( 'woocommerce_order_is_paid_statuses', function ( $s ) {
	$s[] = 'shipped';
	return $s;
} );
add_filter( 'woocommerce_reports_order_statuses', function ( $s ) {
	if ( is_array( $s ) ) {
		$s[] = 'shipped';
	}
	return $s;
} );
add_filter( 'woocommerce_valid_order_statuses_for_order_again', function ( $s ) {
	$s[] = 'shipped';
	return $s;
} );

/* Bulk action "Change status to shipped" (WooCommerce handles any mark_{status}). */
foreach ( array( 'bulk_actions-edit-shop_order', 'bulk_actions-woocommerce_page_wc-orders' ) as $zx_hook ) {
	add_filter( $zx_hook, function ( $actions ) {
		$new = array();
		foreach ( $actions as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'mark_processing' === $key ) {
				$new['mark_shipped'] = 'Change status to shipped';
			}
		}
		if ( ! isset( $new['mark_shipped'] ) ) {
			$new['mark_shipped'] = 'Change status to shipped';
		}
		return $new;
	} );
}

/* Quick action buttons in the Orders list. */
add_filter( 'woocommerce_admin_order_actions', function ( $actions, $order ) {
	$url = function ( $status ) use ( $order ) {
		return wp_nonce_url( admin_url( 'admin-ajax.php?action=woocommerce_mark_order_status&status=' . $status . '&order_id=' . $order->get_id() ), 'woocommerce-mark-order-status' );
	};
	if ( $order->has_status( 'processing' ) ) {
		$actions = array( 'shipped' => array( 'url' => $url( 'shipped' ), 'name' => 'Mark shipped', 'action' => 'shipped' ) ) + $actions;
	}
	if ( $order->has_status( 'shipped' ) ) {
		$actions['complete'] = array( 'url' => $url( 'completed' ), 'name' => 'Mark completed (delivered)', 'action' => 'complete' );
	}
	return $actions;
}, 10, 2 );

/* Admin styles: status pill + shipped button icon. */
add_action( 'admin_head', function () {
	echo '<style>
		mark.order-status.status-shipped{background:#ede9fe;color:#5b21b6}
		mark.order-status.status-completed{background:#dcfce7;color:#166534}
		.wc-action-button-shipped::after{font-family:dashicons!important;content:"\f319"!important}
		.zx-track-admin{margin-top:12px;padding:10px 12px;background:#f6f7f7;border-radius:6px}
	</style>';
} );

/* Remember when each step happened (for the tracking timeline). */
add_action( 'woocommerce_order_status_changed', function ( $order_id, $from, $to, $order ) {
	if ( in_array( $to, array( 'processing', 'shipped', 'completed', 'cancelled' ), true ) && ! $order->get_meta( '_zx_' . $to . '_at' ) ) {
		$order->update_meta_data( '_zx_' . $to . '_at', time() );
		$order->save_meta_data();
	}
}, 10, 4 );

/* Email the customer when the order ships (WooCommerce "Customer note" email). */
add_action( 'woocommerce_order_status_shipped', function ( $order_id, $order = null ) {
	$order = $order instanceof WC_Order ? $order : wc_get_order( $order_id );
	if ( ! $order ) {
		return;
	}
	$order->add_order_note(
		sprintf(
			"Good news! Your order #%s has been shipped and is on its way to you. Please keep %s ready for cash on delivery.\nTrack your order: %s",
			$order->get_order_number(),
			html_entity_decode( wp_strip_all_tags( wc_price( $order->get_total() ) ), ENT_QUOTES, 'UTF-8' ),
			zx_track_url( $order )
		),
		1 // Customer note → emailed to the customer.
	);
}, 10, 2 );

/* Make sure the "Completed order" email to the customer is switched on. */
add_action( 'admin_init', function () {
	if ( get_option( 'zx_completed_email_enabled' ) ) {
		return;
	}
	$s            = (array) get_option( 'woocommerce_customer_completed_order_settings', array() );
	$s['enabled'] = 'yes';
	update_option( 'woocommerce_customer_completed_order_settings', $s );
	$n            = (array) get_option( 'woocommerce_customer_note_settings', array() );
	$n['enabled'] = 'yes';
	update_option( 'woocommerce_customer_note_settings', $n );
	update_option( 'zx_completed_email_enabled', 1 );
} );

/* =========================================================================
 * Tracking helpers
 * ====================================================================== */
function zx_track_page_url() {
	$page = get_page_by_path( 'track-order' );
	return $page ? get_permalink( $page ) : home_url( '/' );
}

function zx_track_url( $order = null ) {
	$url = zx_track_page_url();
	return $order ? add_query_arg( 'order', $order->get_order_number(), $url ) : $url;
}

/* Link to the tracking page: admin order screen, customer emails, thank-you page. */
add_action( 'woocommerce_admin_order_data_after_order_details', function ( $order ) {
	echo '<p class="form-field form-field-wide zx-track-admin"><strong>Customer tracking page:</strong> <a href="' . esc_url( zx_track_url( $order ) ) . '" target="_blank">' . esc_html( zx_track_url( $order ) ) . '</a><br><small>Customers need the order number and their email or phone.</small></p>';
} );
add_action( 'woocommerce_email_after_order_table', function ( $order, $sent_to_admin ) {
	if ( $sent_to_admin ) {
		return;
	}
	echo '<p style="margin:18px 0;text-align:center"><a href="' . esc_url( zx_track_url( $order ) ) . '" style="display:inline-block;padding:12px 24px;background:#1f1813;color:#ffffff;border-radius:30px;text-decoration:none;font-weight:bold">Track your order</a></p>';
}, 10, 2 );
add_action( 'woocommerce_thankyou', function ( $order_id ) {
	$order = wc_get_order( $order_id );
	if ( $order ) {
		echo '<p class="zx-thanks-track"><a class="button" href="' . esc_url( zx_track_url( $order ) ) . '">Track your order</a></p>';
	}
}, 2 );

/**
 * Find an order for the tracking form: order number + billing email or phone.
 *
 * @return WC_Order|WP_Error
 */
function zx_find_order_for_tracking( $number, $contact ) {
	$id    = absint( preg_replace( '/\D/', '', (string) $number ) );
	$order = $id ? wc_get_order( $id ) : false;
	if ( ! $order || $order instanceof WC_Order_Refund ) {
		return new WP_Error( 'not_found', 'We could not find an order with those details. Please check your order number and email or phone.' );
	}
	$contact = trim( (string) $contact );
	$ok      = false;
	if ( is_email( $contact ) ) {
		$ok = 0 === strcasecmp( $contact, (string) $order->get_billing_email() );
	} else {
		$digits = preg_replace( '/\D/', '', $contact );
		$phone  = preg_replace( '/\D/', '', (string) $order->get_billing_phone() );
		// Compare the last 10 digits so "0300…" and "+92 300…" both match.
		$ok = strlen( $digits ) >= 7 && $phone && substr( $phone, -10 ) === substr( $digits, -10 );
	}
	return $ok ? $order : new WP_Error( 'not_found', 'We could not find an order with those details. Please check your order number and email or phone.' );
}

/**
 * Timeline steps for an order.
 */
function zx_order_timeline( WC_Order $order ) {
	$status  = $order->get_status();
	$created = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time();
	$rank    = array( 'pending' => 0, 'on-hold' => 1, 'processing' => 1, 'shipped' => 2, 'completed' => 3 );
	$current = $rank[ $status ] ?? 0;
	$at      = function ( $key ) use ( $order ) {
		$t = (int) $order->get_meta( '_zx_' . $key . '_at' );
		return $t ?: null;
	};
	$completed_at = $order->get_date_completed() ? $order->get_date_completed()->getTimestamp() : $at( 'completed' );

	return array(
		array( 'label' => 'Order placed', 'text' => 'We received your order.', 'icon' => '🧾', 'done' => true, 'time' => $created ),
		array( 'label' => 'Confirmed & in the workshop', 'text' => 'Your shoes are being prepared by our shoemakers.', 'icon' => '🧵', 'done' => $current >= 1, 'time' => $at( 'processing' ) ?: ( $current >= 1 ? $created : null ) ),
		array( 'label' => 'Shipped', 'text' => 'Your order is on its way.', 'icon' => '🚚', 'done' => $current >= 2, 'time' => $at( 'shipped' ) ),
		array( 'label' => 'Delivered (Completed)', 'text' => 'Delivered and paid. Enjoy your new shoes!', 'icon' => '✅', 'done' => $current >= 3, 'time' => $completed_at ),
	);
}

/**
 * Expected delivery date = order date + plan days (Standard 14 / Express 7 / Rush 3).
 */
function zx_expected_delivery( WC_Order $order ) {
	$plans = zaltyx_plans();
	$key   = $order->get_meta( '_zx_plan' ) ?: 'standard';
	$days  = isset( $plans[ $key ] ) ? (int) $plans[ $key ]['days'] : 14;
	$start = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : time();
	return $start + $days * DAY_IN_SECONDS;
}

/* Tracking page styles. */
add_action( 'wp_enqueue_scripts', function () {
	if ( is_page( 'track-order' ) ) {
		wp_enqueue_style( 'zaltyx-track', get_template_directory_uri() . '/assets/css/track.css', array( 'zaltyx-main' ), ZALTYX_VERSION );
	}
} );

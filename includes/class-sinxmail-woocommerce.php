<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce integration: product sync, checkout opt-in, order completed & cart abandonment.
 */
class SinxMail_WooCommerce {

	/** @var SinxMail_API */
	private $api;

	public function __construct( SinxMail_API $api ) {
		$this->api = $api;

		add_action( 'woocommerce_review_order_before_submit', array( $this, 'render_checkout_optin' ) );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'handle_order_processed' ), 10, 3 );
		add_action( 'woocommerce_update_product', array( $this, 'sync_single_product' ), 10, 1 );
		add_action( 'woocommerce_cart_updated', array( $this, 'maybe_schedule_abandoned_cart' ) );
		add_action( 'sinxmail_check_abandoned_cart', array( $this, 'run_abandoned_cart_check' ), 10, 2 );
	}

	public function render_checkout_optin() {
		$settings = sinxmail_get_settings();
		if ( empty( $settings['enable_woo_checkout'] ) || empty( $settings['api_key'] ) ) {
			return;
		}
		woocommerce_form_field(
			'sinxmail_marketing_optin',
			array(
				'type'  => 'checkbox',
				'class' => array( 'form-row-wide' ),
				'label' => __( 'Subscribe to exclusive offers and updates (SinxMail)', 'sinxmail' ),
			),
			0
		);
		wp_nonce_field( 'sinxmail_woo_optin', 'sinxmail_woo_optin_nonce' );
	}

	public function handle_order_processed( $order_id, $posted_data, $order ) {
		$settings = sinxmail_get_settings();
		if ( empty( $settings['api_key'] ) || ! is_object( $order ) ) {
			return;
		}

		$email = sanitize_email( (string) $order->get_billing_email() );
		if ( ! is_email( $email ) ) {
			return;
		}

		$first_name = sanitize_text_field( (string) $order->get_billing_first_name() );
		$last_name  = sanitize_text_field( (string) $order->get_billing_last_name() );
		$phone      = sanitize_text_field( (string) $order->get_billing_phone() );

		// Opt-in subscriber sync if checkbox was ticked and nonce matches.
		$woo_nonce = isset( $_POST['sinxmail_woo_optin_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['sinxmail_woo_optin_nonce'] ) ) : '';
		if ( ! empty( $settings['enable_woo_checkout'] ) && wp_verify_nonce( $woo_nonce, 'sinxmail_woo_optin' ) && ! empty( $_POST['sinxmail_marketing_optin'] ) ) {
			$this->api->sync_subscriber(
				$email,
				trim( $first_name . ' ' . $last_name ),
				absint( $settings['default_list_id'] ),
				array(
					'source' => 'woocommerce-checkout',
					'phone'  => $phone,
				)
			);
		}

		// Record order completion (cancels abandoned cart recovery & triggers post-purchase flows).
		if ( ! empty( $settings['enable_woo_checkout'] ) ) {
			$items = array();
			foreach ( $order->get_items() as $item ) {
				$items[] = array(
					'title'    => $item->get_name(),
					'quantity' => $item->get_quantity(),
					'price'    => (int) round( (float) $item->get_total() ),
				);
			}
			$this->api->record_order_completed(
				array(
					'email'     => $email,
					'firstName' => $first_name,
					'lastName'  => $last_name,
					'phone'     => $phone,
					'orderId'   => (string) $order->get_order_number(),
					'total'     => (int) round( (float) $order->get_total() ),
					'currency'  => $order->get_currency(),
					'items'     => $items,
				)
			);
		}
	}

	public function sync_single_product( $product_id ) {
		$settings = sinxmail_get_settings();
		if ( empty( $settings['enable_woo_sync'] ) || empty( $settings['api_key'] ) || ! function_exists( 'wc_get_product' ) ) {
			return;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product || 'publish' !== $product->get_status() ) {
			return;
		}

		$img_id  = $product->get_image_id();
		$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'medium' ) : '';

		$this->api->sync_products(
			array(
				array(
					'title'         => $product->get_name(),
					'description'   => wp_strip_all_tags( $product->get_short_description() ),
					'price'         => (int) round( (float) $product->get_price() ),
					'originalPrice' => $product->get_regular_price() ? (int) round( (float) $product->get_regular_price() ) : null,
					'currency'      => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'HUF',
					'imageUrl'      => $img_url ? esc_url_raw( $img_url ) : null,
					'productUrl'    => esc_url_raw( $product->get_permalink() ),
					'sku'           => $product->get_sku() ?: (string) $product->get_id(),
					'badge'         => $product->is_on_sale() ? 'SALE' : null,
				),
			)
		);
	}

	public function maybe_schedule_abandoned_cart() {
		$settings = sinxmail_get_settings();
		if ( empty( $settings['enable_woo_abandoned'] ) || empty( $settings['api_key'] ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return;
		}
		if ( ! is_user_logged_in() ) {
			return;
		}
		$user = wp_get_current_user();
		if ( ! $user || ! is_email( $user->user_email ) || WC()->cart->is_empty() ) {
			return;
		}

		$cart_hash = WC()->cart->get_cart_hash();
		$args      = array( $user->user_email, $cart_hash );
		if ( ! wp_next_scheduled( 'sinxmail_check_abandoned_cart', $args ) ) {
			wp_schedule_single_event( time() + 30 * MINUTE_IN_SECONDS, 'sinxmail_check_abandoned_cart', $args );
		}
	}

	public function run_abandoned_cart_check( $email, $cart_hash ) {
		if ( ! is_email( $email ) ) {
			return;
		}
		$this->api->record_cart_abandoned(
			array(
				'email'       => sanitize_email( $email ),
				'cartToken'   => sanitize_text_field( (string) $cart_hash ),
				'checkoutUrl' => function_exists( 'wc_get_checkout_url' ) ? esc_url_raw( wc_get_checkout_url() ) : home_url( '/checkout/' ),
			)
		);
	}
}

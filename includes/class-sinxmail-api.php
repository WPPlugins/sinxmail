<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lightweight WordPress HTTP API client for SinxMail /api/v1/* endpoints.
 */
class SinxMail_API {

	/**
	 * Perform a request against the configured SinxMail server.
	 *
	 * @param string               $method   HTTP method ('GET' or 'POST').
	 * @param string               $endpoint Endpoint path starting with '/api/v1/...'.
	 * @param array<string, mixed> $body     Optional JSON payload for POST requests.
	 * @param string|null          $override_key Optional API key override for connection test.
	 * @return array<string, mixed>|WP_Error
	 */
	public function request( $method, $endpoint, $body = array(), $override_key = null ) {
		$settings = sinxmail_get_settings();
		$api_key  = null !== $override_key ? trim( (string) $override_key ) : trim( (string) $settings['api_key'] );
		$base_url = untrailingslashit( esc_url_raw( (string) $settings['api_url'] ) );

		if ( empty( $base_url ) ) {
			$base_url = SINXMAIL_DEFAULT_API_URL;
		}

		if ( empty( $api_key ) ) {
			return new WP_Error( 'sinxmail_missing_key', __( 'Missing SinxMail API key.', 'sinxmail' ) );
		}

		$url  = $base_url . '/' . ltrim( $endpoint, '/' );
		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => 15,
			'headers' => array(
				'Authorization' => 'Bearer ' . $api_key,
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
				'User-Agent'    => 'SinxMail-WordPress/' . SINXMAIL_VERSION . '; ' . home_url( '/' ),
			),
		);

		if ( 'POST' === strtoupper( $method ) ) {
			$args['body'] = wp_json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );

		if ( ! is_array( $data ) ) {
			$data = array( 'raw' => $raw );
		}

		if ( $code < 200 || $code >= 300 ) {
			$msg = isset( $data['message'] ) ? $data['message'] : ( isset( $data['error'] ) ? $data['error'] : sprintf( 'HTTP %d', $code ) );
			return new WP_Error( 'sinxmail_api_error', (string) $msg, array( 'status' => $code, 'data' => $data ) );
		}

		return $data;
	}

	public function get_workspace_status( $override_key = null ) {
		return $this->request( 'GET', '/api/v1/workspaces/status', array(), $override_key );
	}

	public function get_lists( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( 'sinxmail_cached_lists' );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$res = $this->request( 'GET', '/api/v1/lists' );
		if ( is_wp_error( $res ) ) {
			return $res;
		}

		$lists = isset( $res['lists'] ) && is_array( $res['lists'] ) ? $res['lists'] : array();
		set_transient( 'sinxmail_cached_lists', $lists, 5 * MINUTE_IN_SECONDS );
		return $lists;
	}

	public function sync_subscriber( $email, $name = '', $list_id = 0, $metadata = array() ) {
		$payload = array(
			'email'    => sanitize_email( $email ),
			'name'     => sanitize_text_field( $name ),
			'locale'   => substr( get_locale(), 0, 2 ) ?: 'hu',
			'metadata' => is_array( $metadata ) ? $metadata : array(),
		);
		if ( absint( $list_id ) > 0 ) {
			$payload['listId'] = absint( $list_id );
		}
		return $this->request( 'POST', '/api/v1/subscribers/sync', $payload );
	}

	public function create_campaign_draft( $title, $subject, $html_content, $list_id = 0 ) {
		$payload = array(
			'title'       => sanitize_text_field( $title ),
			'subject'     => sanitize_text_field( $subject ),
			'htmlContent' => (string) $html_content,
		);
		if ( absint( $list_id ) > 0 ) {
			$payload['targetListId'] = absint( $list_id );
		}
		return $this->request( 'POST', '/api/v1/campaigns/draft', $payload );
	}

	public function send_campaign_now( $title, $subject, $html_content, $extra = array() ) {
		$payload = array(
			'title'       => sanitize_text_field( $title ),
			'subject'     => sanitize_text_field( $subject ),
			'htmlContent' => (string) $html_content,
		);
		if ( ! empty( $extra['preheader'] ) ) {
			$payload['preheader'] = sanitize_text_field( (string) $extra['preheader'] );
		}
		if ( ! empty( $extra['targetListIds'] ) && is_array( $extra['targetListIds'] ) ) {
			$list_ids = array_values( array_filter( array_map( 'absint', $extra['targetListIds'] ) ) );
			if ( ! empty( $list_ids ) ) {
				$payload['targetListIds'] = $list_ids;
			}
		} elseif ( ! empty( $extra['targetListId'] ) ) {
			$payload['targetListId'] = absint( $extra['targetListId'] );
		}
		if ( ! empty( $extra['scheduledAt'] ) ) {
			$payload['scheduledAt'] = sanitize_text_field( (string) $extra['scheduledAt'] );
		}
		if ( ! empty( $extra['templateId'] ) ) {
			$payload['templateId'] = sanitize_text_field( (string) $extra['templateId'] );
		}
		if ( ! empty( $extra['brandTheme'] ) && is_array( $extra['brandTheme'] ) ) {
			$payload['brandTheme'] = $extra['brandTheme'];
		}
		if ( ! empty( $extra['isTestEmail'] ) ) {
			$payload['isTestEmail'] = true;
			$payload['testTo']      = sanitize_email( (string) ( $extra['testTo'] ?? '' ) );
		}
		return $this->request( 'POST', '/api/v1/campaigns/send', $payload );
	}

	public function get_templates() {
		return $this->request( 'GET', '/api/v1/templates' );
	}

	public function generate_ai_copy( $topic, $tone = 'professional', $locale = 'hu' ) {
		return $this->request(
			'POST',
			'/api/v1/ai/copywriter',
			array(
				'topic'  => sanitize_textarea_field( $topic ),
				'tone'   => sanitize_key( $tone ),
				'locale' => sanitize_key( $locale ),
			)
		);
	}

	public function get_campaign_stats() {
		return $this->request( 'GET', '/api/v1/campaigns/stats' );
	}

	public function get_campaign_logs( $campaign_id ) {
		return $this->request( 'GET', '/api/v1/campaigns/' . absint( $campaign_id ) . '/logs' );
	}

	public function send_transactional( $to, $subject, $html ) {
		return $this->request(
			'POST',
			'/api/v1/transactional/send',
			array(
				'to'      => sanitize_email( $to ),
				'subject' => sanitize_text_field( $subject ),
				'html'    => (string) $html,
				'source'  => 'wordpress-wp-mail',
			)
		);
	}

	public function sync_products( $products ) {
		return $this->request(
			'POST',
			'/api/v1/ecommerce/products',
			array( 'products' => $products )
		);
	}

	public function record_cart_abandoned( $payload ) {
		return $this->request( 'POST', '/api/v1/ecommerce/cart-abandoned', $payload );
	}

	public function record_order_completed( $payload ) {
		return $this->request( 'POST', '/api/v1/ecommerce/order-completed', $payload );
	}

	/**
	 * Fetch sanitized popup widget JSON configuration (cached via transient with safe defaults).
	 *
	 * @param bool $force_refresh Whether to bypass cached transient.
	 * @return array<string, mixed>
	 */
	public function get_popup_config( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( 'sinxmail_cached_popup_config' );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$settings = sinxmail_get_settings();
		$defaults = array(
			'title'         => __( 'Don\'t miss our latest updates!', 'sinxmail' ),
			/* translators: %s: website name. */
			'description'   => sprintf( __( 'Subscribe to the %s newsletter for exclusive offers and news.', 'sinxmail' ), get_bloginfo( 'name' ) ),
			'buttonText'    => __( 'Subscribe', 'sinxmail' ),
			'triggerType'   => 'EXIT_INTENT',
			'delaySeconds'  => 5,
			'scrollPercent' => 50,
			'themeColor'    => '#00e5ff',
			'targetListId'  => absint( $settings['default_list_id'] ),
		);

		$res = $this->request( 'GET', '/api/v1/widget/popup-config' );
		if ( is_wp_error( $res ) || ! is_array( $res ) ) {
			set_transient( 'sinxmail_cached_popup_config', $defaults, 2 * MINUTE_IN_SECONDS );
			return $defaults;
		}

		$raw_widget = isset( $res['widget'] ) && is_array( $res['widget'] ) ? $res['widget'] : $res;
		$raw_color  = isset( $raw_widget['themeColor'] ) ? trim( (string) $raw_widget['themeColor'] ) : '#00e5ff';
		$theme_hex  = preg_match( '/^#[0-9a-fA-F]{3,6}$/', $raw_color ) ? $raw_color : '#00e5ff';
		$trigger    = isset( $raw_widget['triggerType'] ) ? strtoupper( sanitize_key( (string) $raw_widget['triggerType'] ) ) : 'EXIT_INTENT';
		if ( ! in_array( $trigger, array( 'EXIT_INTENT', 'DELAY', 'SCROLL' ), true ) ) {
			$trigger = 'EXIT_INTENT';
		}

		$config = array(
			'title'         => ! empty( $raw_widget['title'] ) ? sanitize_text_field( (string) $raw_widget['title'] ) : $defaults['title'],
			'description'   => ! empty( $raw_widget['description'] ) ? sanitize_text_field( (string) $raw_widget['description'] ) : $defaults['description'],
			'buttonText'    => ! empty( $raw_widget['buttonText'] ) ? sanitize_text_field( (string) $raw_widget['buttonText'] ) : $defaults['buttonText'],
			'triggerType'   => $trigger,
			'delaySeconds'  => isset( $raw_widget['delaySeconds'] ) ? max( 1, absint( $raw_widget['delaySeconds'] ) ) : 5,
			'scrollPercent' => isset( $raw_widget['scrollPercent'] ) ? min( 100, max( 5, absint( $raw_widget['scrollPercent'] ) ) ) : 50,
			'themeColor'    => $theme_hex,
			'targetListId'  => ! empty( $raw_widget['targetListId'] ) ? absint( $raw_widget['targetListId'] ) : absint( $settings['default_list_id'] ),
		);

		set_transient( 'sinxmail_cached_popup_config', $config, 5 * MINUTE_IN_SECONDS );
		return $config;
	}
}

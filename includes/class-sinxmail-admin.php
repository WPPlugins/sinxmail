<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress Admin Settings, Workspace Status Dashboard & Post-to-Newsletter Metabox.
 */
class SinxMail_Admin {

	/** @var SinxMail_API */
	private $api;

	public function __construct( SinxMail_API $api ) {
		$this->api = $api;

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'current_screen', array( $this, 'disable_wp_emoji_on_sinxmail_screens' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_post_metabox' ) );
		add_action( 'wp_ajax_sinxmail_post_to_newsletter', array( $this, 'ajax_post_to_newsletter' ) );
		add_action( 'wp_ajax_sinxmail_woo_sync_products', array( $this, 'ajax_woo_sync_products' ) );
	}

	/**
	 * Prevent broken s.w.org twemoji external image replacements inside SinxMail screens.
	 */
	public function disable_wp_emoji_on_sinxmail_screens( $screen ) {
		if ( ! $screen || empty( $screen->id ) ) {
			return;
		}
		if ( false !== strpos( $screen->id, 'sinxmail' ) ) {
			remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
			remove_action( 'admin_print_styles', 'print_emoji_styles' );
			add_filter( 'emoji_svg_url', '__return_false' );
		}
	}

	public function register_menu() {
		add_menu_page(
			__( 'SinxMail Email Marketing', 'sinxmail' ),
			'SinxMail',
			'manage_options',
			'sinxmail-settings',
			array( $this, 'render_settings_page' ),
			'dashicons-email-alt',
			58
		);
	}

	public function enqueue_assets( $hook ) {
		$allowed_hooks = array(
			'toplevel_page_sinxmail-settings',
			'sinxmail_page_sinxmail-campaigns',
			'sinxmail_page_sinxmail-reports',
			'sinxmail_page_sinxmail-automations',
			'sinxmail_page_sinxmail-guide',
			'post.php',
			'post-new.php',
		);
		if ( ! in_array( $hook, $allowed_hooks, true ) ) {
			return;
		}
		if ( 'sinxmail_page_sinxmail-campaigns' === $hook && function_exists( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
		}
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style(
			'sinxmail-admin-css',
			SINXMAIL_PLUGIN_URL . 'assets/css/sinxmail-admin.css',
			array(),
			SINXMAIL_VERSION
		);
		wp_enqueue_script(
			'sinxmail-admin-js',
			SINXMAIL_PLUGIN_URL . 'assets/js/sinxmail-admin.js',
			array(),
			SINXMAIL_VERSION,
			true
		);
		wp_localize_script(
			'sinxmail-admin-js',
			'sinxmailAdmin',
			array(
				'ajaxUrl'           => admin_url( 'admin-ajax.php' ),
				'wooSyncNonce'      => wp_create_nonce( 'sinxmail_woo_sync' ),
				'campaignsNonce'    => wp_create_nonce( 'sinxmail_campaigns_nonce' ),
				'syncingText'       => __( 'Syncing...', 'sinxmail' ),
				'syncFailedText'    => __( 'Sync failed', 'sinxmail' ),
				'networkErrorText'  => __( 'Network error', 'sinxmail' ),
				'creatingDraftText' => __( 'Creating draft...', 'sinxmail' ),
				'openDraftText'     => __( 'Open Draft in SinxMail →', 'sinxmail' ),
				'draftErrorText'    => __( 'Error creating draft', 'sinxmail' ),
				'sendingText'       => __( 'Sending campaign...', 'sinxmail' ),
				'sentSuccessText'   => __( 'Campaign queued successfully!', 'sinxmail' ),
				'generatingAiText'  => __( 'Generating AI copy...', 'sinxmail' ),
				'loadingLogsText'   => __( 'Loading recipient logs...', 'sinxmail' ),
			)
		);
	}

	private function get_canonical_api_url() {
		$settings = sinxmail_get_settings();
		$base_url = untrailingslashit( esc_url_raw( (string) $settings['api_url'] ) );
		if ( empty( $base_url ) || 'https://getdispatchy.com' === $base_url ) {
			return SINXMAIL_DEFAULT_API_URL;
		}
		return $base_url;
	}

	private function get_connect_locale() {
		$short = strtolower( substr( (string) get_locale(), 0, 2 ) );
		return in_array( $short, array( 'hu', 'en', 'de', 'fr' ), true ) ? $short : 'en';
	}

	public function handle_actions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// 1-Click OAuth-style Connect Start.
		$connect_nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( '' !== $connect_nonce && wp_verify_nonce( $connect_nonce, 'sinxmail_start_connect' ) ) {
			$req_page   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
			$req_action = isset( $_GET['sinxmail_action'] ) ? sanitize_key( wp_unslash( $_GET['sinxmail_action'] ) ) : '';
			if ( 'sinxmail-settings' === $req_page && 'connect' === $req_action ) {
				try {
					$state = bin2hex( random_bytes( 24 ) );
				} catch ( Exception $e ) {
					$state = wp_generate_password( 48, false, false );
				}

				$api_url = $this->get_canonical_api_url();
				$locale  = $this->get_connect_locale();

				set_transient(
					'sinxmail_connect_state_' . get_current_user_id(),
					array(
						'state'   => $state,
						'api_url' => $api_url,
					),
					15 * MINUTE_IN_SECONDS
				);

				$return_url  = admin_url( 'admin.php?page=sinxmail-settings' );
				$connect_url = add_query_arg(
					array(
						'site_url'   => home_url( '/' ),
						'site_name'  => get_bloginfo( 'name' ),
						'return_url' => $return_url,
						'state'      => $state,
					),
					$api_url . '/' . $locale . '/wp-connect'
				);

				$api_host = wp_parse_url( $api_url, PHP_URL_HOST );
				if ( is_string( $api_host ) && '' !== $api_host ) {
					add_filter(
						'allowed_redirect_hosts',
						static function ( $hosts ) use ( $api_host ) {
							$hosts[] = $api_host;
							return array_unique( $hosts );
						}
					);
				}

				wp_safe_redirect( esc_url_raw( $connect_url ) );
				exit;
			}
		}

		// 1-Click OAuth-style Connect Callback Exchange (verified via state transient & hash_equals).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- External OAuth-style callback verified via state transient and hash_equals().
		$cb_page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- External OAuth-style callback verified via state transient and hash_equals().
		$cb_flag = isset( $_GET['sinxmail_connect_cb'] ) ? sanitize_key( wp_unslash( $_GET['sinxmail_connect_cb'] ) ) : ( isset( $_GET['dispatchy_connect_cb'] ) ? sanitize_key( wp_unslash( $_GET['dispatchy_connect_cb'] ) ) : '' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- External OAuth-style callback verified via state transient and hash_equals().
		if ( 'sinxmail-settings' === $cb_page && '1' === $cb_flag && isset( $_GET['code'], $_GET['state'] ) ) {
			$transient_key = 'sinxmail_connect_state_' . get_current_user_id();
			$saved_connect = get_transient( $transient_key );
			delete_transient( $transient_key );

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- External OAuth-style callback verified via state transient and hash_equals().
			$incoming_state = sanitize_text_field( wp_unslash( $_GET['state'] ) );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- External OAuth-style callback verified via state transient and hash_equals().
			$incoming_code = sanitize_text_field( wp_unslash( $_GET['code'] ) );

			if ( ! is_array( $saved_connect ) || empty( $saved_connect['state'] ) || ! hash_equals( (string) $saved_connect['state'], $incoming_state ) ) {
				add_settings_error( 'sinxmail_messages', 'sinxmail_state_err', __( 'Security state verification failed. Please click Connect with SinxMail again.', 'sinxmail' ), 'error' );
				return;
			}

			$api_url  = ! empty( $saved_connect['api_url'] ) ? untrailingslashit( esc_url_raw( (string) $saved_connect['api_url'] ) ) : SINXMAIL_DEFAULT_API_URL;
			$response = wp_remote_post(
				$api_url . '/api/wp-connect/exchange',
				array(
					'timeout' => 15,
					'headers' => array(
						'Content-Type' => 'application/json',
						'Accept'       => 'application/json',
					),
					'body'    => wp_json_encode(
						array(
							'code'     => $incoming_code,
							'site_url' => home_url( '/' ),
						)
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				add_settings_error( 'sinxmail_messages', 'sinxmail_ex_err', $response->get_error_message(), 'error' );
				return;
			}

			$http_code = (int) wp_remote_retrieve_response_code( $response );
			$ex_data   = json_decode( wp_remote_retrieve_body( $response ), true );

			if ( $http_code < 200 || $http_code >= 300 || empty( $ex_data['api_key'] ) ) {
				$err = isset( $ex_data['error'] ) ? sanitize_text_field( (string) $ex_data['error'] ) : __( 'Could not complete 1-click connection.', 'sinxmail' );
				add_settings_error( 'sinxmail_messages', 'sinxmail_ex_fail', $err, 'error' );
				return;
			}

			$old     = sinxmail_get_settings();
			$updated = array_merge(
				$old,
				array(
					'api_url'         => ! empty( $ex_data['api_url'] ) ? untrailingslashit( esc_url_raw( (string) $ex_data['api_url'] ) ) : $api_url,
					'api_key'         => sanitize_text_field( (string) $ex_data['api_key'] ),
					'workspace_id'    => absint( $ex_data['workspace_id'] ?? 0 ),
					'default_list_id' => ! empty( $old['default_list_id'] ) ? absint( $old['default_list_id'] ) : absint( $ex_data['default_list_id'] ?? 0 ),
				)
			);
			update_option( 'sinxmail_settings', $updated, false );
			delete_transient( 'sinxmail_cached_status' );
			delete_transient( 'sinxmail_cached_lists' );
			delete_transient( 'sinxmail_cached_popup_config' );

			wp_safe_redirect( admin_url( 'admin.php?page=sinxmail-settings&sinxmail_connected=1' ) );
			exit;
		}

		if ( isset( $_POST['sinxmail_save_nonce'] ) && check_admin_referer( 'sinxmail_save_settings', 'sinxmail_save_nonce' ) ) {
			$old      = sinxmail_get_settings();
			$api_url  = isset( $_POST['api_url'] ) ? esc_url_raw( wp_unslash( $_POST['api_url'] ) ) : SINXMAIL_DEFAULT_API_URL;
			$raw_key  = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
			$api_key  = ( '' !== $raw_key && false === strpos( $raw_key, '••••' ) ) ? $raw_key : $old['api_key'];
			$list_id  = isset( $_POST['default_list_id'] ) ? absint( $_POST['default_list_id'] ) : 0;

			$workspace_id = absint( $old['workspace_id'] );
			if ( ! empty( $api_key ) ) {
				$status_res = $this->api->get_workspace_status( $api_key );
				if ( ! is_wp_error( $status_res ) && isset( $status_res['workspaceId'] ) ) {
					$workspace_id = absint( $status_res['workspaceId'] );
					set_transient( 'sinxmail_cached_status', $status_res, 2 * MINUTE_IN_SECONDS );
					delete_transient( 'sinxmail_cached_lists' );
					add_settings_error( 'sinxmail_messages', 'sinxmail_connected', __( 'Settings saved & connected to SinxMail!', 'sinxmail' ), 'updated' );
				} else {
					$err_msg = is_wp_error( $status_res ) ? $status_res->get_error_message() : __( 'Connection check failed.', 'sinxmail' );
					/* translators: %s: API connection error message. */
					add_settings_error( 'sinxmail_messages', 'sinxmail_conn_err', sprintf( __( 'Settings saved, but API check returned: %s', 'sinxmail' ), $err_msg ), 'error' );
				}
			} else {
				add_settings_error( 'sinxmail_messages', 'sinxmail_saved', __( 'Settings saved.', 'sinxmail' ), 'updated' );
			}

			$updated = array(
				'api_url'              => ! empty( $api_url ) ? untrailingslashit( $api_url ) : SINXMAIL_DEFAULT_API_URL,
				'api_key'              => $api_key,
				'workspace_id'         => $workspace_id,
				'default_list_id'      => $list_id,
				'enable_popup'         => isset( $_POST['enable_popup'] ) ? 1 : 0,
				'enable_wp_mail'       => isset( $_POST['enable_wp_mail'] ) ? 1 : 0,
				'enable_cf7_sync'           => isset( $_POST['enable_cf7_sync'] ) ? 1 : 0,
				'enable_other_forms_sync'   => isset( $_POST['enable_other_forms_sync'] ) ? 1 : 0,
				'require_cf7_consent_field' => isset( $_POST['require_cf7_consent_field'] ) ? 1 : 0,
				'enable_user_reg_sync'      => isset( $_POST['enable_user_reg_sync'] ) ? 1 : 0,
				'enable_woo_sync'      => isset( $_POST['enable_woo_sync'] ) ? 1 : 0,
				'enable_woo_abandoned' => isset( $_POST['enable_woo_abandoned'] ) ? 1 : 0,
				'enable_woo_checkout'  => isset( $_POST['enable_woo_checkout'] ) ? 1 : 0,
			);

			update_option( 'sinxmail_settings', $updated, false );
			delete_transient( 'sinxmail_cached_popup_config' );
		}
	}

	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings    = sinxmail_get_settings();
		$api_url     = $this->get_canonical_api_url();
		$locale      = $this->get_connect_locale();
		$connect_url = wp_nonce_url( admin_url( 'admin.php?page=sinxmail-settings&sinxmail_action=connect' ), 'sinxmail_start_connect' );
		$has_key     = ! empty( $settings['api_key'] );
		$masked_key  = $has_key ? substr( $settings['api_key'], 0, 8 ) . '••••••••••••' . substr( $settings['api_key'], -4 ) : '';
		$status      = $has_key ? $this->api->get_workspace_status() : null;
		$lists       = ( $has_key && ! is_wp_error( $status ) ) ? $this->api->get_lists( true ) : array();
		if ( is_wp_error( $lists ) ) {
			$lists = array();
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only success banner flag after safe redirect.
		$just_connected = isset( $_GET['sinxmail_connected'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['sinxmail_connected'] ) );
		$is_free_limit  = is_array( $status ) && ( ! empty( $status['isLimitExceeded'] ) || ( 'free' === strtolower( (string) ( $status['plan'] ?? '' ) ) && absint( $status['currentSubscribers'] ?? 0 ) >= absint( $status['limit'] ?? 500 ) ) );
		?>
		<div class="wrap sinxmail-admin-wrap wp-exclude-emoji">
			<h1 class="wp-heading-inline"><?php esc_html_e( 'SinxMail – Email Marketing', 'sinxmail' ); ?></h1>
			<hr class="wp-header-end" />

			<?php
			if ( class_exists( 'SinxMail_Guide' ) ) {
				SinxMail_Guide::render_quick_help_box( 'settings' );
			}
			?>

			<?php if ( $just_connected ) : ?>
				<div class="notice notice-success is-dismissible">
					<p><strong>&#10003; <?php esc_html_e( 'Connected to SinxMail! Your WordPress site is now linked and ready to sync subscribers.', 'sinxmail' ); ?></strong></p>
				</div>
			<?php endif; ?>

			<?php settings_errors( 'sinxmail_messages' ); ?>

			<div class="sinxmail-header-card">
				<div>
					<h2><?php esc_html_e( 'SinxMail – Email Marketing for WooCommerce', 'sinxmail' ); ?></h2>
					<p><?php esc_html_e( 'Connect your WordPress site in 1 click for high-deliverability newsletters, subscription forms, popups, and WooCommerce automation.', 'sinxmail' ); ?></p>
				</div>
				<div class="sinxmail-header-actions">
					<a class="button sinxmail-connect-btn" href="<?php echo esc_url( $connect_url ); ?>">
						<?php echo $has_key ? esc_html__( 'Reconnect with SinxMail (1-Click)', 'sinxmail' ) : esc_html__( 'Connect with SinxMail (1-Click)', 'sinxmail' ); ?>
					</a>
					<a class="button button-secondary" href="<?php echo esc_url( $api_url . '/' . $locale . '/auth/register?source=wordpress' ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Create Free SinxMail Account', 'sinxmail' ); ?>
					</a>
					<a class="button button-primary" href="<?php echo esc_url( $api_url . '/' . $locale . '/admin/settings' ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Open SinxMail Admin', 'sinxmail' ); ?>
					</a>
				</div>
			</div>

			<?php if ( $has_key && ! is_wp_error( $status ) && is_array( $status ) ) : ?>
				<div class="sinxmail-status-grid">
					<div class="sinxmail-stat-box">
						<span class="sinxmail-stat-label"><?php esc_html_e( 'Connection', 'sinxmail' ); ?></span>
						<strong class="sinxmail-stat-ok">&#10003; <?php esc_html_e( 'Connected', 'sinxmail' ); ?> (Workspace #<?php echo absint( $status['workspaceId'] ); ?>)</strong>
					</div>
					<div class="sinxmail-stat-box">
						<span class="sinxmail-stat-label"><?php esc_html_e( 'Plan', 'sinxmail' ); ?></span>
						<strong><?php echo esc_html( strtoupper( (string) ( $status['plan'] ?? 'FREE' ) ) ); ?></strong>
					</div>
					<div class="sinxmail-stat-box">
						<span class="sinxmail-stat-label"><?php esc_html_e( 'Active Subscribers', 'sinxmail' ); ?></span>
						<strong><?php echo absint( $status['currentSubscribers'] ?? 0 ); ?> / <?php echo absint( $status['limit'] ?? 500 ); ?></strong>
					</div>
				</div>
				<?php if ( $is_free_limit ) : ?>
					<div class="sinxmail-limit-banner">
						<div>
							<strong><?php esc_html_e( 'Your external SinxMail Cloud account subscriber quota is full.', 'sinxmail' ); ?></strong>
							<span> <?php esc_html_e( 'Open your external SinxMail Cloud dashboard to review or expand your cloud quota.', 'sinxmail' ); ?></span>
						</div>
						<a class="button button-primary" href="<?php echo esc_url( $api_url . '/' . $locale . '/admin/settings' ); ?>" target="_blank" rel="noopener noreferrer">
							<?php esc_html_e( 'Open SinxMail Cloud →', 'sinxmail' ); ?>
						</a>
					</div>
				<?php endif; ?>
			<?php endif; ?>

			<form method="post" action="">
				<?php wp_nonce_field( 'sinxmail_save_settings', 'sinxmail_save_nonce' ); ?>
				<table class="form-table sinxmail-form-table" role="presentation">
					<tr>
						<th scope="row"><label for="sinxmail_api_key"><?php esc_html_e( 'SinxMail API Key', 'sinxmail' ); ?></label></th>
						<td>
							<input name="api_key" id="sinxmail_api_key" type="password" autocomplete="off" class="regular-text" placeholder="sm_live_..." value="<?php echo esc_attr( $masked_key ); ?>" />
							<p class="description"><?php esc_html_e( 'Find your API key in SinxMail → Settings → Developer / API Keys.', 'sinxmail' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="sinxmail_default_list_id"><?php esc_html_e( 'Default Subscriber List', 'sinxmail' ); ?></label></th>
						<td>
							<select name="default_list_id" id="sinxmail_default_list_id">
								<option value="0"><?php esc_html_e( '— Workspace All Subscribers (No specific list) —', 'sinxmail' ); ?></option>
								<?php foreach ( $lists as $list ) : ?>
									<option value="<?php echo absint( $list['id'] ); ?>" <?php selected( absint( $settings['default_list_id'] ), absint( $list['id'] ) ); ?>>
										<?php echo esc_html( $list['name'] ); ?> (<?php echo absint( $list['subscriberCount'] ?? 0 ); ?>)
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'New subscribers from [sinxmail_form], Contact Form 7, and WooCommerce checkout will be added here.', 'sinxmail' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Shortcode Embed', 'sinxmail' ); ?></th>
						<td>
							<code>[sinxmail_form]</code>
							<p class="description"><?php esc_html_e( 'Paste this shortcode into any post, page, sidebar widget, or Elementor block.', 'sinxmail' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Popup &amp; Capture Integrations', 'sinxmail' ); ?></th>
						<td>
							<label><input type="checkbox" name="enable_popup" value="1" <?php checked( 1, absint( $settings['enable_popup'] ) ); ?> /> <?php esc_html_e( 'Enable SinxMail Exit-Intent / Timed Popup Widget on site front-end', 'sinxmail' ); ?></label><br />
							<label><input type="checkbox" name="enable_cf7_sync" value="1" <?php checked( 1, absint( $settings['enable_cf7_sync'] ) ); ?> /> <?php esc_html_e( 'Sync Contact Form 7 submissions containing a valid email address', 'sinxmail' ); ?></label><br />
							<label><input type="checkbox" name="enable_other_forms_sync" value="1" <?php checked( 1, absint( $settings['enable_other_forms_sync'] ) ); ?> /> <?php esc_html_e( 'Universal Forms Sync: WPForms, Elementor Pro Forms, Fluent Forms, Gravity Forms, Ninja Forms & Forminator', 'sinxmail' ); ?></label><br />
							<label style="margin-left:20px;"><input type="checkbox" name="require_cf7_consent_field" value="1" <?php checked( 1, absint( $settings['require_cf7_consent_field'] ) ); ?> /> <?php esc_html_e( 'Strict GDPR Mode: require an explicit checked sinxmail-subscribe or newsletter consent field on forms', 'sinxmail' ); ?></label><br />
							<label><input type="checkbox" name="enable_user_reg_sync" value="1" <?php checked( 1, absint( $settings['enable_user_reg_sync'] ) ); ?> /> <?php esc_html_e( 'Add newsletter opt-in checkbox to WordPress Registration form', 'sinxmail' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'WordPress Email Delivery (wp_mail)', 'sinxmail' ); ?></th>
						<td>
							<label><input type="checkbox" name="enable_wp_mail" value="1" <?php checked( 1, absint( $settings['enable_wp_mail'] ) ); ?> /> <?php esc_html_e( 'Send WordPress system emails (wp_mail) through SinxMail AWS SES infrastructure', 'sinxmail' ); ?></label>
							<p class="description"><?php esc_html_e( 'Requires an approved workspace and verified sender/domain in SinxMail. Automatically falls back to default WordPress mail if unavailable.', 'sinxmail' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'WooCommerce Sync', 'sinxmail' ); ?></th>
						<td>
							<label><input type="checkbox" name="enable_woo_sync" value="1" <?php checked( 1, absint( $settings['enable_woo_sync'] ) ); ?> /> <?php esc_html_e( 'Sync WooCommerce products to SinxMail Product Recommendations', 'sinxmail' ); ?></label><br />
							<label><input type="checkbox" name="enable_woo_checkout" value="1" <?php checked( 1, absint( $settings['enable_woo_checkout'] ) ); ?> /> <?php esc_html_e( 'Show newsletter opt-in checkbox at WooCommerce Checkout &amp; track completed orders', 'sinxmail' ); ?></label><br />
							<label><input type="checkbox" name="enable_woo_abandoned" value="1" <?php checked( 1, absint( $settings['enable_woo_abandoned'] ) ); ?> /> <?php esc_html_e( 'Send WooCommerce abandoned cart events to SinxMail automations', 'sinxmail' ); ?></label>
							<?php if ( class_exists( 'WooCommerce' ) && $has_key ) : ?>
								<div style="margin-top:10px;">
									<button type="button" id="sinxmail-woo-sync-btn" class="button button-secondary">
										<?php esc_html_e( 'Sync WooCommerce Products Now', 'sinxmail' ); ?>
									</button>
									<span id="sinxmail-woo-sync-status" style="margin-left:8px;"></span>
								</div>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="sinxmail_api_url"><?php esc_html_e( 'SinxMail API Base URL', 'sinxmail' ); ?></label></th>
						<td>
							<input name="api_url" id="sinxmail_api_url" type="url" class="regular-text" value="<?php echo esc_attr( $settings['api_url'] ); ?>" />
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Save Settings & Test Connection', 'sinxmail' ) ); ?>
			</form>
		</div>
		<?php
	}

	public function register_post_metabox() {
		$settings = sinxmail_get_settings();
		if ( empty( $settings['api_key'] ) ) {
			return;
		}
		$screens = array( 'post', 'page' );
		if ( post_type_exists( 'tribe_events' ) ) {
			$screens[] = 'tribe_events';
		}
		add_meta_box(
			'sinxmail_post_newsletter',
			__( 'SinxMail Newsletter', 'sinxmail' ),
			array( $this, 'render_post_metabox' ),
			$screens,
			'side',
			'default'
		);
	}

	public function render_post_metabox( $post ) {
		$nonce      = wp_create_nonce( 'sinxmail_post_newsletter_' . $post->ID );
		$studio_url = admin_url( 'admin.php?page=sinxmail-campaigns&from_post=' . absint( $post->ID ) );
		?>
		<p><?php esc_html_e( 'Turn this content into a newsletter inside WordPress Studio or save a cloud draft.', 'sinxmail' ); ?></p>
		<p style="display:flex;flex-direction:column;gap:6px;">
			<a href="<?php echo esc_url( $studio_url ); ?>" class="button button-primary">
				<?php esc_html_e( 'Open in WP Studio Composer →', 'sinxmail' ); ?>
			</a>
			<button type="button" class="button button-secondary sinxmail-post-action" data-mode="draft" data-post="<?php echo absint( $post->ID ); ?>" data-nonce="<?php echo esc_attr( $nonce ); ?>">
				<?php esc_html_e( 'Save Cloud Draft in SinxMail', 'sinxmail' ); ?>
			</button>
		</p>
		<div id="sinxmail-post-result" style="margin-top:8px;font-size:12px;"></div>
		<?php
	}

	public function ajax_post_to_newsletter() {
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		check_ajax_referer( 'sinxmail_post_newsletter_' . $post_id, 'nonce' );

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'sinxmail' ), 403 );
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			wp_send_json_error( __( 'Post not found.', 'sinxmail' ), 404 );
		}

		$settings = sinxmail_get_settings();
		$title    = get_the_title( $post );
		$raw_body = function_exists( 'do_blocks' ) ? do_blocks( $post->post_content ) : $post->post_content;
		$content  = wpautop( $raw_body );
		$link     = get_permalink( $post );
		$html     = '<h2>' . esc_html( $title ) . '</h2>' . wp_kses_post( $content ) . '<p style="margin-top:20px;"><a href="' . esc_url( $link ) . '">' . esc_html__( 'Read full article', 'sinxmail' ) . ' &rarr;</a></p>';

		$res = $this->api->create_campaign_draft( $title, $title, $html, absint( $settings['default_list_id'] ) );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message(), 400 );
		}

		wp_send_json_success( $res );
	}

	public function ajax_woo_sync_products() {
		check_ajax_referer( 'sinxmail_woo_sync', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Unauthorized.', 'sinxmail' ), 403 );
		}
		if ( ! function_exists( 'wc_get_products' ) ) {
			wp_send_json_error( __( 'WooCommerce is not active.', 'sinxmail' ), 400 );
		}

		$wc_products = wc_get_products( array( 'limit' => 200, 'status' => 'publish' ) );
		$payload     = array();
		$currency    = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'HUF';

		foreach ( $wc_products as $product ) {
			$img_id  = $product->get_image_id();
			$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'medium' ) : '';
			$payload[] = array(
				'title'         => $product->get_name(),
				'description'   => wp_strip_all_tags( $product->get_short_description() ),
				'price'         => (int) round( (float) $product->get_price() ),
				'originalPrice' => $product->get_regular_price() ? (int) round( (float) $product->get_regular_price() ) : null,
				'currency'      => $currency,
				'imageUrl'      => $img_url ? esc_url_raw( $img_url ) : null,
				'productUrl'    => esc_url_raw( $product->get_permalink() ),
				'sku'           => $product->get_sku() ?: (string) $product->get_id(),
				'badge'         => $product->is_on_sale() ? 'SALE' : null,
			);
		}

		$res = $this->api->sync_products( $payload );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( $res->get_error_message(), 400 );
		}

		wp_send_json_success(
			array(
				/* translators: %d: number of synced WooCommerce products. */
				'message' => sprintf( __( 'Synced %d WooCommerce products to SinxMail!', 'sinxmail' ), count( $payload ) ),
			)
		);
	}
}

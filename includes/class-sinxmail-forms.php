<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subscription Shortcode [sinxmail_form], AJAX handler, CF7 & Popup integration.
 */
class SinxMail_Forms {

	/** @var SinxMail_API */
	private $api;

	public function __construct( SinxMail_API $api ) {
		$this->api = $api;

		add_shortcode( 'sinxmail_form', array( $this, 'render_shortcode' ) );
		add_action( 'init', array( $this, 'register_gutenberg_block' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'localize_block_editor_data' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'wp_ajax_sinxmail_subscribe', array( $this, 'ajax_subscribe' ) );
		add_action( 'wp_ajax_nopriv_sinxmail_subscribe', array( $this, 'ajax_subscribe' ) );

		// Contact Form 7 integration (only when enabled).
		add_action( 'wpcf7_mail_sent', array( $this, 'handle_cf7_submission' ) );

		// Universal Form Builders (WPForms, Elementor Pro Forms, Fluent Forms, Gravity Forms, Ninja Forms, Forminator).
		add_action( 'wpforms_process_complete', array( $this, 'handle_wpforms_submission' ), 10, 4 );
		add_action( 'elementor_pro/forms/new_record', array( $this, 'handle_elementor_form_submission' ), 10, 2 );
		add_action( 'fluentform/submission_inserted', array( $this, 'handle_fluentform_submission' ), 10, 3 );
		add_action( 'gform_after_submission', array( $this, 'handle_gravity_form_submission' ), 10, 2 );
		add_action( 'ninja_forms_after_submission', array( $this, 'handle_ninja_form_submission' ), 10, 1 );
		add_action( 'forminator_custom_form_submit_before_set_fields', array( $this, 'handle_forminator_submission' ), 10, 3 );

		// WordPress registration opt-in (only when enabled).
		add_action( 'register_form', array( $this, 'render_register_optin' ) );
		add_action( 'user_register', array( $this, 'handle_user_register' ) );
	}

	public function enqueue_frontend_assets() {
		wp_register_style(
			'sinxmail-form-css',
			SINXMAIL_PLUGIN_URL . 'assets/css/sinxmail-form.css',
			array(),
			SINXMAIL_VERSION
		);
		wp_register_script(
			'sinxmail-form-js',
			SINXMAIL_PLUGIN_URL . 'assets/js/sinxmail-form.js',
			array(),
			SINXMAIL_VERSION,
			true
		);

		wp_localize_script(
			'sinxmail-form-js',
			'sinxmailFormConfig',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'sinxmail_subscribe_nonce' ),
				'loading' => __( 'Subscribing...', 'sinxmail' ),
				'error'   => __( 'Something went wrong. Please try again.', 'sinxmail' ),
			)
		);

		$settings = sinxmail_get_settings();
		if ( ! empty( $settings['enable_popup'] ) && absint( $settings['workspace_id'] ) > 0 && ! empty( $settings['api_key'] ) ) {
			$popup_cfg = $this->api->get_popup_config( false );
			wp_enqueue_style(
				'sinxmail-popup-css',
				SINXMAIL_PLUGIN_URL . 'assets/css/sinxmail-popup.css',
				array(),
				SINXMAIL_VERSION
			);
			wp_enqueue_script(
				'sinxmail-popup-js',
				SINXMAIL_PLUGIN_URL . 'assets/js/sinxmail-popup.js',
				array(),
				SINXMAIL_VERSION,
				true
			);
			wp_localize_script(
				'sinxmail-popup-js',
				'sinxmailPopupConfig',
				array(
					'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
					'nonce'            => wp_create_nonce( 'sinxmail_subscribe_nonce' ),
					'workspaceId'      => absint( $settings['workspace_id'] ),
					'targetListId'     => absint( $popup_cfg['targetListId'] ?? $settings['default_list_id'] ),
					'title'            => (string) ( $popup_cfg['title'] ?? '' ),
					'description'      => (string) ( $popup_cfg['description'] ?? '' ),
					'buttonText'       => (string) ( $popup_cfg['buttonText'] ?? __( 'Subscribe', 'sinxmail' ) ),
					'triggerType'      => (string) ( $popup_cfg['triggerType'] ?? 'EXIT_INTENT' ),
					'delaySeconds'     => absint( $popup_cfg['delaySeconds'] ?? 5 ),
					'scrollPercent'    => absint( $popup_cfg['scrollPercent'] ?? 50 ),
					'themeColor'       => (string) ( $popup_cfg['themeColor'] ?? '#00e5ff' ),
					'badgeText'        => __( 'Exclusive Offer', 'sinxmail' ),
					'namePlaceholder'  => __( 'Your name (optional)', 'sinxmail' ),
					'emailPlaceholder' => __( 'Your email address *', 'sinxmail' ),
					'consentText'      => __( 'I agree to receive newsletters and accept the Privacy Policy.', 'sinxmail' ),
					'loadingText'      => __( 'Subscribing...', 'sinxmail' ),
					'errorText'        => __( 'Something went wrong. Please try again.', 'sinxmail' ),
					'successTitle'     => __( 'Thank you for subscribing!', 'sinxmail' ),
					'successDesc'      => __( 'Please check your inbox for confirmation.', 'sinxmail' ),
					'closeLabel'       => __( 'Close', 'sinxmail' ),
				)
			);
		}
	}

	/**
	 * Register native Gutenberg block (`sinxmail/subscribe-form`) without external JS bundlers.
	 */
	public function register_gutenberg_block() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'sinxmail-block-js',
			SINXMAIL_PLUGIN_URL . 'assets/js/sinxmail-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor' ),
			SINXMAIL_VERSION,
			true
		);

		register_block_type(
			'sinxmail/subscribe-form',
			array(
				'editor_script'   => 'sinxmail-block-js',
				'render_callback' => array( $this, 'render_gutenberg_block' ),
				'attributes'      => array(
					'title'      => array( 'type' => 'string', 'default' => __( 'Subscribe to our newsletter', 'sinxmail' ) ),
					'buttonText' => array( 'type' => 'string', 'default' => __( 'Subscribe', 'sinxmail' ) ),
					'showName'   => array( 'type' => 'boolean', 'default' => true ),
					'listId'     => array( 'type' => 'string', 'default' => '0' ),
					'theme'      => array( 'type' => 'string', 'default' => 'dark' ),
					'layout'     => array( 'type' => 'string', 'default' => 'card' ),
				),
			)
		);
	}

	/**
	 * Localize subscriber lists only inside the Gutenberg Block Editor.
	 */
	public function localize_block_editor_data() {
		$list_opts = array(
			array(
				'label' => __( 'Default Workspace List', 'sinxmail' ),
				'value' => '0',
			),
		);
		$settings = sinxmail_get_settings();
		if ( ! empty( $settings['api_key'] ) ) {
			$lists = $this->api->get_lists( false );
			if ( is_array( $lists ) ) {
				foreach ( $lists as $l ) {
					$list_opts[] = array(
						'label' => sanitize_text_field( (string) ( $l['name'] ?? '' ) ),
						'value' => (string) absint( $l['id'] ?? 0 ),
					);
				}
			}
		}
		wp_localize_script(
			'sinxmail-block-js',
			'sinxmailBlockData',
			array(
				'lists' => $list_opts,
			)
		);
	}

	/**
	 * Server-side render callback for the Gutenberg Subscribe Form block.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render_gutenberg_block( $attributes ) {
		return $this->render_shortcode(
			array(
				'title'       => isset( $attributes['title'] ) ? (string) $attributes['title'] : '',
				'button_text' => isset( $attributes['buttonText'] ) ? (string) $attributes['buttonText'] : __( 'Subscribe', 'sinxmail' ),
				'show_name'   => ! empty( $attributes['showName'] ) ? '1' : '0',
				'list_id'     => isset( $attributes['listId'] ) ? absint( $attributes['listId'] ) : 0,
				'theme'       => isset( $attributes['theme'] ) ? (string) $attributes['theme'] : 'dark',
				'layout'      => isset( $attributes['layout'] ) ? (string) $attributes['layout'] : 'card',
			)
		);
	}

	public function render_shortcode( $atts ) {
		wp_enqueue_style( 'sinxmail-form-css' );
		wp_enqueue_script( 'sinxmail-form-js' );

		$settings = sinxmail_get_settings();
		$atts     = shortcode_atts(
			array(
				'title'       => __( 'Subscribe to our newsletter', 'sinxmail' ),
				'button_text' => __( 'Subscribe', 'sinxmail' ),
				'list_id'     => absint( $settings['default_list_id'] ),
				'show_name'   => '1',
				'theme'       => 'dark',
				'layout'      => 'card',
			),
			$atts,
			'sinxmail_form'
		);

		$theme  = in_array( $atts['theme'], array( 'dark', 'light', 'minimal', 'brand' ), true ) ? $atts['theme'] : 'dark';
		$layout = in_array( $atts['layout'], array( 'card', 'inline' ), true ) ? $atts['layout'] : 'card';

		ob_start();
		?>
		<div class="sinxmail-form-card sinxmail-theme-<?php echo esc_attr( $theme ); ?> sinxmail-layout-<?php echo esc_attr( $layout ); ?>">
			<?php if ( ! empty( $atts['title'] ) ) : ?>
				<h3 class="sinxmail-form-title"><?php echo esc_html( $atts['title'] ); ?></h3>
			<?php endif; ?>
			<form class="sinxmail-subscribe-form" method="post">
				<input type="hidden" name="list_id" value="<?php echo absint( $atts['list_id'] ); ?>" />
				<div class="sinxmail-fields-row">
					<?php if ( '1' === (string) $atts['show_name'] ) : ?>
						<div class="sinxmail-field">
							<input type="text" name="name" placeholder="<?php esc_attr_e( 'Your name (optional)', 'sinxmail' ); ?>" />
						</div>
					<?php endif; ?>
					<div class="sinxmail-field">
						<input type="email" name="email" required placeholder="<?php esc_attr_e( 'Your email address', 'sinxmail' ); ?>" />
					</div>
					<button type="submit" class="sinxmail-submit-btn"><?php echo esc_html( $atts['button_text'] ); ?></button>
				</div>
				<label class="sinxmail-consent">
					<input type="checkbox" name="gdpr_consent" value="1" required />
					<span><?php esc_html_e( 'I agree to receive newsletters and accept the Privacy Policy.', 'sinxmail' ); ?></span>
				</label>
				<div class="sinxmail-form-feedback" aria-live="polite"></div>
			</form>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	public function ajax_subscribe() {
		check_ajax_referer( 'sinxmail_subscribe_nonce', 'nonce' );

		$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$list_id = isset( $_POST['list_id'] ) ? absint( $_POST['list_id'] ) : 0;
		$consent = ! empty( $_POST['gdpr_consent'] );

		if ( ! $consent ) {
			wp_send_json_error( array( 'message' => __( 'Please accept the privacy consent.', 'sinxmail' ) ), 400 );
		}
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'sinxmail' ) ), 400 );
		}

		$settings = sinxmail_get_settings();
		if ( 0 === $list_id ) {
			$list_id = absint( $settings['default_list_id'] );
		}

		$res = $this->api->sync_subscriber(
			$email,
			$name,
			$list_id,
			array(
				'source'  => 'wordpress-shortcode',
				'siteUrl' => home_url(),
			)
		);

		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}

		wp_send_json_success( array( 'message' => __( 'Thank you for subscribing!', 'sinxmail' ) ) );
	}

	public function handle_cf7_submission( $contact_form ) {
		$settings = sinxmail_get_settings();
		if ( empty( $settings['enable_cf7_sync'] ) || empty( $settings['api_key'] ) ) {
			return;
		}
		if ( ! class_exists( 'WPCF7_Submission' ) ) {
			return;
		}
		$submission = WPCF7_Submission::get_instance();
		if ( ! $submission ) {
			return;
		}
		$posted = $submission->get_posted_data();
		if ( ! is_array( $posted ) ) {
			return;
		}

		// Check whether the CF7 form defines a sinxmail-subscribe consent/acceptance tag.
		$has_consent_tag = false;
		if ( is_object( $contact_form ) && method_exists( $contact_form, 'scan_form_tags' ) ) {
			$consent_tags    = $contact_form->scan_form_tags( array( 'name' => 'sinxmail-subscribe' ) );
			$has_consent_tag = ! empty( $consent_tags );
		}

		// If a sinxmail-subscribe consent field exists on the form, or strict consent is required globally, require truthy consent.
		if ( $has_consent_tag || ! empty( $settings['require_cf7_consent_field'] ) || array_key_exists( 'sinxmail-subscribe', $posted ) ) {
			if ( empty( $posted['sinxmail-subscribe'] ) ) {
				return;
			}
		}

		$email = '';
		$name  = '';
		foreach ( $posted as $key => $val ) {
			if ( is_array( $val ) ) {
				$val = implode( ' ', $val );
			}
			$str = trim( (string) $val );
			if ( '' === $email && false !== stripos( (string) $key, 'email' ) && is_email( $str ) ) {
				$email = sanitize_email( $str );
			}
			if ( '' === $name && ( false !== stripos( (string) $key, 'name' ) || false !== stripos( (string) $key, 'nev' ) ) ) {
				$name = sanitize_text_field( $str );
			}
		}

		if ( is_email( $email ) ) {
			$form_title = is_object( $contact_form ) && method_exists( $contact_form, 'title' ) ? $contact_form->title() : 'Contact Form 7';
			$this->api->sync_subscriber(
				$email,
				$name,
				absint( $settings['default_list_id'] ),
				array(
					'source'  => 'wordpress-cf7',
					'form'    => sanitize_text_field( (string) $form_title ),
					'siteUrl' => home_url(),
				)
			);
		}
	}

	/**
	 * Shared extractor & consent checker for WPForms, Elementor Pro, Fluent Forms, Gravity Forms, Ninja Forms & Forminator.
	 *
	 * @param array<string, mixed> $fields_kv Associative or flat submitted field pairs.
	 * @param string               $source    Integration source key.
	 * @param string               $form_name Human-readable form title.
	 */
	private function sync_generic_form_lead( $fields_kv, $source, $form_name = '' ) {
		$settings = sinxmail_get_settings();
		if ( empty( $settings['enable_other_forms_sync'] ) || empty( $settings['api_key'] ) || ! is_array( $fields_kv ) ) {
			return;
		}

		$consent_present = false;
		$consent_checked = false;
		$email           = '';
		$name            = '';

		foreach ( $fields_kv as $k => $v ) {
			if ( is_array( $v ) ) {
				$v = implode( ' ', $v );
			}
			$key = strtolower( (string) $k );
			$val = trim( (string) $v );

			if ( false !== strpos( $key, 'sinxmail-subscribe' ) || false !== strpos( $key, 'sinxmail_subscribe' ) || false !== strpos( $key, 'newsletter' ) ) {
				$consent_present = true;
				if ( '' !== $val && '0' !== $val && 'false' !== strtolower( $val ) && 'no' !== strtolower( $val ) ) {
					$consent_checked = true;
				}
			}

			if ( '' === $email && is_email( $val ) ) {
				$email = sanitize_email( $val );
			}
			if ( '' === $name && '' !== $val && ! is_email( $val ) && ( false !== strpos( $key, 'name' ) || false !== strpos( $key, 'nev' ) || 'first' === $key ) ) {
				$name = sanitize_text_field( $val );
			}
		}

		// Require consent if form explicitly has an opt-in/newsletter field or strict global consent is enabled.
		if ( ( $consent_present || ! empty( $settings['require_cf7_consent_field'] ) ) && ! $consent_checked ) {
			return;
		}

		if ( is_email( $email ) ) {
			$this->api->sync_subscriber(
				$email,
				$name,
				absint( $settings['default_list_id'] ),
				array(
					'source'  => sanitize_key( $source ),
					'form'    => sanitize_text_field( (string) $form_name ),
					'siteUrl' => home_url(),
				)
			);
		}
	}

	public function handle_wpforms_submission( $fields, $entry, $form_data, $entry_id ) {
		if ( ! is_array( $fields ) ) {
			return;
		}
		$flat = array();
		foreach ( $fields as $f ) {
			$label = isset( $f['name'] ) ? (string) $f['name'] : '';
			$type  = isset( $f['type'] ) ? (string) $f['type'] : '';
			$val   = isset( $f['value'] ) ? $f['value'] : '';
			$flat[ $label . '_' . $type ] = $val;
		}
		$title = isset( $form_data['settings']['form_title'] ) ? (string) $form_data['settings']['form_title'] : 'WPForms';
		$this->sync_generic_form_lead( $flat, 'wordpress-wpforms', $title );
	}

	public function handle_elementor_form_submission( $record, $handler ) {
		if ( ! is_object( $record ) || ! method_exists( $record, 'get' ) ) {
			return;
		}
		$raw_fields = $record->get( 'fields' );
		$flat       = array();
		if ( is_array( $raw_fields ) ) {
			foreach ( $raw_fields as $id => $f ) {
				$key          = ( isset( $f['title'] ) ? (string) $f['title'] : (string) $id ) . '_' . ( $f['id'] ?? $id );
				$flat[ $key ] = isset( $f['value'] ) ? $f['value'] : '';
			}
		}
		$title = method_exists( $record, 'get_form_settings' ) ? (string) $record->get_form_settings( 'form_name' ) : 'Elementor Form';
		$this->sync_generic_form_lead( $flat, 'wordpress-elementor-forms', $title );
	}

	public function handle_fluentform_submission( $entry_id, $form_data, $form ) {
		if ( is_array( $form_data ) ) {
			$title = is_object( $form ) && ! empty( $form->title ) ? (string) $form->title : 'Fluent Forms';
			$this->sync_generic_form_lead( $form_data, 'wordpress-fluentforms', $title );
		}
	}

	public function handle_gravity_form_submission( $entry, $form ) {
		if ( ! is_array( $entry ) || ! is_array( $form ) ) {
			return;
		}
		$flat = array();
		if ( ! empty( $form['fields'] ) && is_array( $form['fields'] ) ) {
			foreach ( $form['fields'] as $field ) {
				$fid  = is_object( $field ) ? (string) $field->id : '';
				$lbl  = is_object( $field ) ? (string) $field->label : $fid;
				$type = is_object( $field ) ? (string) $field->type : '';
				if ( '' !== $fid && isset( $entry[ $fid ] ) ) {
					$flat[ $lbl . '_' . $type ] = $entry[ $fid ];
				}
			}
		}
		$title = isset( $form['title'] ) ? (string) $form['title'] : 'Gravity Forms';
		$this->sync_generic_form_lead( $flat, 'wordpress-gravityforms', $title );
	}

	public function handle_ninja_form_submission( $form_data ) {
		if ( ! is_array( $form_data ) || empty( $form_data['fields'] ) || ! is_array( $form_data['fields'] ) ) {
			return;
		}
		$flat = array();
		foreach ( $form_data['fields'] as $f ) {
			$lbl          = isset( $f['settings']['label'] ) ? (string) $f['settings']['label'] : (string) ( $f['id'] ?? '' );
			$key          = isset( $f['settings']['key'] ) ? (string) $f['settings']['key'] : $lbl;
			$flat[ $lbl . '_' . $key ] = isset( $f['value'] ) ? $f['value'] : '';
		}
		$title = isset( $form_data['settings']['title'] ) ? (string) $form_data['settings']['title'] : 'Ninja Forms';
		$this->sync_generic_form_lead( $flat, 'wordpress-ninjaforms', $title );
	}

	public function handle_forminator_submission( $form_id, $response, $field_data_array ) {
		if ( ! is_array( $field_data_array ) ) {
			return;
		}
		$flat = array();
		foreach ( $field_data_array as $f ) {
			if ( isset( $f['name'] ) ) {
				$flat[ (string) $f['name'] ] = isset( $f['value'] ) ? $f['value'] : '';
			}
		}
		$this->sync_generic_form_lead( $flat, 'wordpress-forminator', 'Forminator #' . absint( $form_id ) );
	}

	public function render_register_optin() {
		$settings = sinxmail_get_settings();
		if ( empty( $settings['enable_user_reg_sync'] ) ) {
			return;
		}
		?>
		<p>
			<?php wp_nonce_field( 'sinxmail_reg_optin', 'sinxmail_reg_optin_nonce' ); ?>
			<label for="sinxmail_reg_optin">
				<input type="checkbox" name="sinxmail_reg_optin" id="sinxmail_reg_optin" value="1" />
				<?php esc_html_e( 'Subscribe to our newsletter', 'sinxmail' ); ?>
			</label>
		</p>
		<?php
	}

	public function handle_user_register( $user_id ) {
		$settings = sinxmail_get_settings();
		if ( empty( $settings['enable_user_reg_sync'] ) || empty( $settings['api_key'] ) ) {
			return;
		}
		// Only sync when opt-in checkbox is checked and nonce matches.
		$nonce = isset( $_POST['sinxmail_reg_optin_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['sinxmail_reg_optin_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'sinxmail_reg_optin' ) || empty( $_POST['sinxmail_reg_optin'] ) ) {
			return;
		}
		$user = get_userdata( $user_id );
		if ( $user && is_email( $user->user_email ) ) {
			$this->api->sync_subscriber(
				$user->user_email,
				$user->display_name ?: $user->user_login,
				absint( $settings['default_list_id'] ),
				array( 'source' => 'wordpress-user-register' )
			);
		}
	}
}

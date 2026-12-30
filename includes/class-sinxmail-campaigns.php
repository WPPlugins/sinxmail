<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress Freemium (500-limit) & Premium Visual Email Studio, Live Inbox Preview, Reports & Automation Hub.
 */
class SinxMail_Campaigns {

	/** @var SinxMail_API */
	private $api;

	public function __construct( SinxMail_API $api ) {
		$this->api = $api;

		add_action( 'admin_menu', array( $this, 'register_submenus' ), 20 );
		add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
		add_action( 'wp_ajax_sinxmail_send_campaign', array( $this, 'ajax_send_campaign' ) );
		add_action( 'wp_ajax_sinxmail_ai_copywriter', array( $this, 'ajax_ai_copywriter' ) );
		add_action( 'wp_ajax_sinxmail_get_templates', array( $this, 'ajax_get_templates' ) );
		add_action( 'wp_ajax_sinxmail_get_campaign_logs', array( $this, 'ajax_get_campaign_logs' ) );
		add_action( 'wp_ajax_sinxmail_woo_product_cards', array( $this, 'ajax_woo_product_cards' ) );
		add_action( 'wp_ajax_sinxmail_wp_posts_cards', array( $this, 'ajax_wp_posts_cards' ) );
		add_action( 'wp_ajax_sinxmail_save_wp_template', array( $this, 'ajax_save_wp_template' ) );
		add_action( 'wp_ajax_sinxmail_delete_wp_template', array( $this, 'ajax_delete_wp_template' ) );
	}

	public function register_dashboard_widget() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'sinxmail_wp_dashboard_widget',
			__( 'SinxMail Email Marketing · Live Snapshot', 'sinxmail' ),
			array( $this, 'render_dashboard_widget' )
		);
	}

	public function render_dashboard_widget() {
		$ent = $this->get_entitlements();
		if ( ! $ent['connected'] ) {
			echo '<p>' . esc_html__( 'Connect your site in 1 click to grow your subscriber list.', 'sinxmail' ) . '</p>';
			echo '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=sinxmail-settings' ) ) . '">' . esc_html__( 'Connect SinxMail →', 'sinxmail' ) . '</a>';
			return;
		}
		echo '<div style="display:flex;justify-content:space-between;gap:10px;margin-bottom:12px;">';
		echo '<div><small style="color:#64748b;display:block;">' . esc_html__( 'Plan', 'sinxmail' ) . '</small><strong>' . esc_html( strtoupper( $ent['plan'] ) ) . '</strong></div>';
		echo '<div><small style="color:#64748b;display:block;">' . esc_html__( 'Subscribers', 'sinxmail' ) . '</small><strong>' . esc_html( number_format_i18n( $ent['currentSubscribers'] ) . ' / ' . number_format_i18n( $ent['limit'] ) ) . '</strong></div>';
		echo '<div><small style="color:#64748b;display:block;">' . esc_html__( 'Monthly Sent', 'sinxmail' ) . '</small><strong>' . esc_html( number_format_i18n( $ent['emailsSent'] ) ) . '</strong></div>';
		echo '</div>';
		echo '<div style="display:flex;gap:8px;flex-wrap:wrap;">';
		echo '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=sinxmail-campaigns' ) ) . '">' . esc_html__( 'Send Newsletter', 'sinxmail' ) . '</a>';
		echo '<a class="button button-secondary" href="' . esc_url( admin_url( 'admin.php?page=sinxmail-reports' ) ) . '">' . esc_html__( 'View Reports', 'sinxmail' ) . '</a>';
		echo '<a class="button button-secondary" href="' . esc_url( admin_url( 'admin.php?page=sinxmail-guide&dlang=en' ) ) . '">' . esc_html__( 'Guide', 'sinxmail' ) . '</a>';
		echo '</div>';
	}

	public function register_submenus() {
		add_submenu_page(
			'sinxmail-settings',
			__( 'Send Newsletter', 'sinxmail' ),
			__( 'Send Newsletter', 'sinxmail' ),
			'manage_options',
			'sinxmail-campaigns',
			array( $this, 'render_campaigns_page' )
		);
		add_submenu_page(
			'sinxmail-settings',
			__( 'Campaigns & Reports', 'sinxmail' ),
			__( 'Campaigns & Reports', 'sinxmail' ),
			'manage_options',
			'sinxmail-reports',
			array( $this, 'render_reports_page' )
		);
		add_submenu_page(
			'sinxmail-settings',
			__( 'Cloud Automations', 'sinxmail' ),
			__( 'Cloud Automations', 'sinxmail' ),
			'manage_options',
			'sinxmail-automations',
			array( $this, 'render_automations_page' )
		);
	}

	/**
	 * Fetch live workspace entitlements safely from SinxMail API (never trusts client overrides).
	 *
	 * @return array<string, mixed>
	 */
	private function get_entitlements() {
		$settings = sinxmail_get_settings();
		$locale   = substr( strtolower( (string) get_locale() ), 0, 2 );
		$locale   = in_array( $locale, array( 'hu', 'en', 'de', 'fr' ), true ) ? $locale : 'en';
		$base_url = untrailingslashit( esc_url_raw( (string) $settings['api_url'] ) ) ?: SINXMAIL_DEFAULT_API_URL;
		$cloud_ui = $base_url . '/' . $locale . '/admin/settings?source=wp-plugin';

		$unlocked_caps = array(
			'canUseTemplates'      => true,
			'canUseSiteCssSync'    => true,
			'canUseNoCodeStyler'   => true,
			'canUseCustomCss'      => true,
			'canSaveWpTemplates'   => true,
			'canScheduleCampaign'  => true,
			'canUseMultipleLists'  => true,
			'canInsertWooProducts' => true,
			'canSendTestEmail'     => true,
			'canUseAiAssistant'    => true,
			'canViewDetailedStats' => true,
			'canRemoveBranding'    => true,
			'mustIncludeBranding'  => false,
		);

		$defaults = array(
			'connected'          => ! empty( $settings['api_key'] ),
			'plan'               => 'cloud',
			'currentSubscribers' => 0,
			'limit'              => 500,
			'emailsSent'         => 0,
			'emailLimit'         => 3000,
			'sendingStatus'      => 'PENDING',
			'billingUrl'         => $cloud_ui,
			'capabilities'       => $unlocked_caps,
		);

		if ( empty( $settings['api_key'] ) ) {
			return $defaults;
		}

		$status = $this->api->get_workspace_status();
		if ( is_wp_error( $status ) || ! is_array( $status ) ) {
			return $defaults;
		}

		$plan = strtolower( (string) ( $status['plan'] ?? 'cloud' ) );

		return array(
			'connected'          => true,
			'plan'               => $plan,
			'currentSubscribers' => absint( $status['currentSubscribers'] ?? 0 ),
			'limit'              => max( 1, absint( $status['limit'] ?? 500 ) ),
			'emailsSent'         => absint( $status['emailsSentThisMonth'] ?? 0 ),
			'emailLimit'         => max( 1, absint( $status['emailSendingLimit'] ?? 3000 ) ),
			'sendingStatus'      => (string) ( $status['sendingStatus'] ?? 'APPROVED' ),
			'billingUrl'         => $cloud_ui,
			'capabilities'       => $unlocked_caps,
		);
	}

	/**
	 * Extract active WordPress theme, Elementor Global Kit, customizer logo, and CSS color/font DNA.
	 *
	 * @return array<string, mixed>
	 */
	private function extract_site_brand_dna() {
		$primary  = '#0284c7';
		$accent   = '#00e5ff';
		$bg       = '#f1f5f9';
		$surface  = '#ffffff';
		$text_col = '#1e293b';
		$font     = 'Arial, Helvetica, sans-serif';
		$radius   = 10;

		// 1. WordPress Customizer / Theme Mods & Global Styles (theme.json)
		$bg_mod = get_theme_mod( 'background_color' );
		if ( is_string( $bg_mod ) && preg_match( '/^[0-9a-fA-F]{3,6}$/', ltrim( $bg_mod, '#' ) ) ) {
			$bg = '#' . ltrim( $bg_mod, '#' );
		}
		if ( function_exists( 'wp_get_global_settings' ) ) {
			$global = wp_get_global_settings();
			$palette = isset( $global['color']['palette']['theme'] ) && is_array( $global['color']['palette']['theme'] )
				? $global['color']['palette']['theme']
				: array();
			foreach ( $palette as $item ) {
				$slug = strtolower( (string) ( $item['slug'] ?? '' ) );
				$hex  = (string) ( $item['color'] ?? '' );
				if ( ! preg_match( '/^#[0-9a-fA-F]{3,8}$/', $hex ) ) {
					continue;
				}
				if ( false !== strpos( $slug, 'primary' ) || false !== strpos( $slug, 'brand' ) ) {
					$primary = $hex;
				} elseif ( false !== strpos( $slug, 'accent' ) || false !== strpos( $slug, 'secondary' ) ) {
					$accent = $hex;
				}
			}
		}

		// 2. Elementor Active Kit Global Colors & Button Radius (when Elementor is installed)
		$kit_id = absint( get_option( 'elementor_active_kit', 0 ) );
		if ( $kit_id > 0 ) {
			$kit_settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
			if ( is_array( $kit_settings ) ) {
				if ( ! empty( $kit_settings['system_colors'] ) && is_array( $kit_settings['system_colors'] ) ) {
					foreach ( $kit_settings['system_colors'] as $sc ) {
						$sid  = strtolower( (string) ( $sc['_id'] ?? '' ) );
						$shex = (string) ( $sc['color'] ?? '' );
						if ( ! preg_match( '/^#[0-9a-fA-F]{3,8}$/', $shex ) ) {
							continue;
						}
						if ( 'primary' === $sid ) {
							$primary = $shex;
						} elseif ( 'accent' === $sid ) {
							$accent = $shex;
						} elseif ( 'text' === $sid ) {
							$text_col = $shex;
						}
					}
				}
				if ( ! empty( $kit_settings['custom_colors'] ) && is_array( $kit_settings['custom_colors'] ) && '#0284c7' === $primary ) {
					$first_custom = (string) ( $kit_settings['custom_colors'][0]['color'] ?? '' );
					if ( preg_match( '/^#[0-9a-fA-F]{3,8}$/', $first_custom ) ) {
						$primary = $first_custom;
					}
				}
				if ( isset( $kit_settings['button_border_radius']['size'] ) && is_numeric( $kit_settings['button_border_radius']['size'] ) ) {
					$radius = max( 0, min( 32, (int) $kit_settings['button_border_radius']['size'] ) );
				}
			}
		}

		// 3. Multi-Builder Settings (Divi, Astra, Kadence, GeneratePress, Blocksy, Bricks, Avada)
		$valid_hex = function( $c ) {
			return is_string( $c ) && preg_match( '/^#[0-9a-fA-F]{3,8}$/', trim( $c ) );
		};

		// Divi (et_divi)
		$et_divi = get_option( 'et_divi', array() );
		if ( is_array( $et_divi ) ) {
			if ( '#0284c7' === $primary && ! empty( $et_divi['accent_color'] ) && $valid_hex( $et_divi['accent_color'] ) ) {
				$primary = trim( $et_divi['accent_color'] );
			}
			if ( ! empty( $et_divi['secondary_accent_color'] ) && $valid_hex( $et_divi['secondary_accent_color'] ) ) {
				$accent = trim( $et_divi['secondary_accent_color'] );
			}
			if ( ! empty( $et_divi['body_font'] ) && is_string( $et_divi['body_font'] ) ) {
				$font = sanitize_text_field( $et_divi['body_font'] ) . ', Arial, sans-serif';
			}
		}

		// Astra (astra-settings)
		$astra = get_option( 'astra-settings', array() );
		if ( is_array( $astra ) ) {
			if ( '#0284c7' === $primary && ! empty( $astra['theme-color'] ) && $valid_hex( $astra['theme-color'] ) ) {
				$primary = trim( $astra['theme-color'] );
			}
			if ( ! empty( $astra['link-color'] ) && $valid_hex( $astra['link-color'] ) ) {
				$accent = trim( $astra['link-color'] );
			}
			if ( ! empty( $astra['text-color'] ) && $valid_hex( $astra['text-color'] ) ) {
				$text_col = trim( $astra['text-color'] );
			}
		}

		// Kadence Theme / Blocks
		$kadence_palette = get_option( 'kadence_global_palette', '' );
		if ( is_string( $kadence_palette ) && '' !== $kadence_palette ) {
			$kp = json_decode( $kadence_palette, true );
			if ( is_array( $kp ) && ! empty( $kp['palette'] ) && is_array( $kp['palette'] ) ) {
				if ( '#0284c7' === $primary && ! empty( $kp['palette'][0]['color'] ) && $valid_hex( $kp['palette'][0]['color'] ) ) {
					$primary = trim( $kp['palette'][0]['color'] );
				}
				if ( ! empty( $kp['palette'][1]['color'] ) && $valid_hex( $kp['palette'][1]['color'] ) ) {
					$accent = trim( $kp['palette'][1]['color'] );
				}
			}
		}

		// GeneratePress (generate_settings)
		$gp = get_option( 'generate_settings', array() );
		if ( is_array( $gp ) ) {
			if ( '#0284c7' === $primary && ! empty( $gp['header_background_color'] ) && $valid_hex( $gp['header_background_color'] ) ) {
				$primary = trim( $gp['header_background_color'] );
			}
			if ( ! empty( $gp['link_color'] ) && $valid_hex( $gp['link_color'] ) ) {
				$accent = trim( $gp['link_color'] );
			}
		}

		// Bricks Builder / Avada
		$bricks = get_option( 'bricks_color_palette', array() );
		if ( '#0284c7' === $primary && is_array( $bricks ) && ! empty( $bricks[0]['colors'][0]['raw'] ) && $valid_hex( $bricks[0]['colors'][0]['raw'] ) ) {
			$primary = trim( $bricks[0]['colors'][0]['raw'] );
		}
		$avada = get_option( 'fusion_options', array() );
		if ( '#0284c7' === $primary && is_array( $avada ) && ! empty( $avada['primary_color'] ) && $valid_hex( $avada['primary_color'] ) ) {
			$primary = trim( $avada['primary_color'] );
		}

		// WordPress Customizer Custom CSS (:root variables)
		$custom_css = function_exists( 'wp_get_custom_css' ) ? (string) wp_get_custom_css() : '';
		if ( '' !== $custom_css && '#0284c7' === $primary && preg_match( '/--(?:[a-z0-9_-]*?(?:primary|brand|accent|main)[a-z0-9_-]*)\s*:\s*(#[0-9a-fA-F]{3,6})/i', $custom_css, $cm ) ) {
			$primary = $cm[1];
		}

		// 4. Universal Live Homepage & CSS Variable Scanner (5-min transient, zero direct filesystem reads)
		$cached_scan = get_transient( 'sinxmail_brand_css_scan' );
		if ( false === $cached_scan ) {
			$cached_scan = array();
			$http_args   = array(
				'timeout' => 4,
			);
			$home_res    = wp_safe_remote_get( home_url( '/' ), $http_args );
			if ( ! is_wp_error( $home_res ) && 200 === (int) wp_remote_retrieve_response_code( $home_res ) ) {
				$html_sample = substr( (string) wp_remote_retrieve_body( $home_res ), 0, 120000 );
				$css_pool    = $html_sample;

				// Fetch primary active theme stylesheet URL safely via HTTP API
				$http_args['timeout'] = 3;
				$style_res            = wp_safe_remote_get( get_stylesheet_uri(), $http_args );
				if ( ! is_wp_error( $style_res ) && 200 === (int) wp_remote_retrieve_response_code( $style_res ) ) {
					$css_pool .= "\n" . substr( (string) wp_remote_retrieve_body( $style_res ), 0, 45000 );
				}

				if ( preg_match( '/--(?:[a-z0-9_-]*?(?:primary|brand|main)[a-z0-9_-]*)\s*:\s*(#[0-9a-fA-F]{3,6})/i', $css_pool, $pm ) ) {
					$cached_scan['primary'] = $pm[1];
				}
				if ( preg_match( '/--(?:[a-z0-9_-]*?(?:accent|secondary|highlight)[a-z0-9_-]*)\s*:\s*(#[0-9a-fA-F]{3,6})/i', $css_pool, $am ) ) {
					$cached_scan['accent'] = $am[1];
				}
				if ( preg_match( '/--(?:[a-z0-9_-]*?font[a-z0-9_-]*)\s*:\s*([^;}{]+);/i', $css_pool, $fm ) ) {
					$clean_font = trim( preg_replace( '/[^a-zA-Z0-9,\s\-]/', '', $fm[1] ) );
					if ( '' !== $clean_font ) {
						$cached_scan['font'] = $clean_font . ', Arial, sans-serif';
					}
				}
				if ( preg_match( '/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html_sample, $om ) ) {
					$cached_scan['ogLogo'] = esc_url_raw( $om[1] );
				}
			}
			set_transient( 'sinxmail_brand_css_scan', $cached_scan, 5 * MINUTE_IN_SECONDS );
		}

		if ( '#0284c7' === $primary && ! empty( $cached_scan['primary'] ) && $valid_hex( $cached_scan['primary'] ) ) {
			$primary = $cached_scan['primary'];
		}
		if ( '#00e5ff' === $accent && ! empty( $cached_scan['accent'] ) && $valid_hex( $cached_scan['accent'] ) ) {
			$accent = $cached_scan['accent'];
		}
		if ( 'Arial, Helvetica, sans-serif' === $font && ! empty( $cached_scan['font'] ) ) {
			$font = $cached_scan['font'];
		}

		// 5. Site Logo & Site Icon
		$logo_url = '';
		$logo_id  = absint( get_theme_mod( 'custom_logo' ) );
		if ( $logo_id > 0 ) {
			$logo_url = (string) wp_get_attachment_image_url( $logo_id, 'medium' );
		}
		if ( '' === $logo_url && function_exists( 'get_site_icon_url' ) ) {
			$logo_url = (string) get_site_icon_url( 128 );
		}

		return array(
			'primaryColor' => $primary,
			'accentColor'  => $accent,
			'bgColor'      => $bg,
			'surfaceColor' => $surface,
			'textColor'    => $text_col,
			'fontFamily'   => $font,
			'buttonRadius' => $radius,
			'logoUrl'      => $logo_url ? esc_url_raw( $logo_url ) : '',
			'siteName'     => (string) ( get_bloginfo( 'name' ) ?: 'Website Newsletter' ),
			'siteUrl'      => esc_url_raw( home_url( '/' ) ),
		);
	}

	private function render_studio_hero( $ent, $title, $subtitle, $active_step = 1 ) {
		$plan_label = strtoupper( (string) $ent['plan'] );
		$is_free    = ( 'free' === $ent['plan'] );
		$sub_pct    = min( 100, (int) round( ( $ent['currentSubscribers'] / max( 1, $ent['limit'] ) ) * 100 ) );
		$mail_pct   = min( 100, (int) round( ( $ent['emailsSent'] / max( 1, $ent['emailLimit'] ) ) * 100 ) );
		?>
		<div class="sinxmail-studio-hero wp-exclude-emoji">
			<div class="sinxmail-studio-hero-top">
				<div>
					<div class="sinxmail-studio-eyebrow">
						<span class="dashicons dashicons-email-alt"></span>
						<span>SINXMAIL STUDIO · V<?php echo esc_html( SINXMAIL_VERSION ); ?></span>
						<span class="sinxmail-badge <?php echo $is_free ? 'badge-free' : 'badge-pro'; ?>"><?php echo esc_html( $plan_label ); ?></span>
					</div>
					<h2><?php echo esc_html( $title ); ?></h2>
					<p><?php echo esc_html( $subtitle ); ?></p>
				</div>
				<div class="sinxmail-studio-kpis">
					<div class="sinxmail-hero-kpi">
						<span><?php esc_html_e( 'Active Subscribers', 'sinxmail' ); ?></span>
						<strong><?php echo esc_html( number_format_i18n( $ent['currentSubscribers'] ) ); ?> <small>/ <?php echo esc_html( number_format_i18n( $ent['limit'] ) ); ?></small></strong>
						<div class="sinxmail-mini-bar"><span style="width:<?php echo absint( $sub_pct ); ?>%;"></span></div>
					</div>
					<div class="sinxmail-hero-kpi">
						<span><?php esc_html_e( 'Monthly Emails', 'sinxmail' ); ?></span>
						<strong><?php echo esc_html( number_format_i18n( $ent['emailsSent'] ) ); ?> <small>/ <?php echo esc_html( number_format_i18n( $ent['emailLimit'] ) ); ?></small></strong>
						<div class="sinxmail-mini-bar"><span style="width:<?php echo absint( $mail_pct ); ?>%;"></span></div>
					</div>
				</div>
			</div>

			<?php if ( $active_step > 0 ) : ?>
				<div class="sinxmail-stepper-bar">
					<div class="sinxmail-step is-active">
						<span class="sinxmail-step-num">1</span>
						<span><?php esc_html_e( 'Choose Template or AI Draft', 'sinxmail' ); ?></span>
					</div>
					<div class="sinxmail-step is-active">
						<span class="sinxmail-step-num">2</span>
						<span><?php esc_html_e( 'Edit Text & Insert Media', 'sinxmail' ); ?></span>
					</div>
					<div class="sinxmail-step is-active">
						<span class="sinxmail-step-num">3</span>
						<span><?php esc_html_e( 'Live Mobile/Desktop Preview & Send', 'sinxmail' ); ?></span>
					</div>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	public function render_campaigns_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$ent      = $this->get_entitlements();
		$caps     = $ent['capabilities'];
		$lists    = $ent['connected'] ? $this->api->get_lists( false ) : array();
		if ( is_wp_error( $lists ) || ! is_array( $lists ) ) {
			$lists = array();
		}
		$settings     = sinxmail_get_settings();
		$woo_active      = class_exists( 'WooCommerce' );
		$current_user    = wp_get_current_user();
		$is_free         = ( 'free' === $ent['plan'] );
		$is_pro_plus     = ! empty( $caps['canUseCustomCss'] );
		$site_name       = get_bloginfo( 'name' ) ?: 'SinxMail';
		$saved_wp_tpls   = get_option( 'sinxmail_custom_templates', array() );
		if ( ! is_array( $saved_wp_tpls ) ) {
			$saved_wp_tpls = array();
		}

		$initial_title   = '';
		$initial_subject = '';
		$initial_body    = '<h2>' . esc_html( $site_name ) . '</h2><p>' . esc_html__( 'Hello! Start writing your newsletter here, insert images with "Insert WP Image", insert Posts/Events, or pick a style preset below.', 'sinxmail' ) . '</p>';

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Pre-fill composer from Post Editor shortcut link.
		$from_post_id = isset( $_GET['from_post'] ) ? absint( $_GET['from_post'] ) : 0;
		if ( $from_post_id > 0 && current_user_can( 'edit_post', $from_post_id ) ) {
			$src_post = get_post( $from_post_id );
			if ( $src_post ) {
				$initial_title   = get_the_title( $src_post );
				$initial_subject = $initial_title;
				$src_thumb       = get_the_post_thumbnail_url( $src_post->ID, 'large' );
				$src_excerpt     = wp_trim_words( wp_strip_all_tags( $src_post->post_excerpt ? $src_post->post_excerpt : $src_post->post_content ), 48 );
				$src_link        = get_permalink( $src_post );
				$initial_body    = ( $src_thumb ? '<p><img src="' . esc_url( $src_thumb ) . '" alt="' . esc_attr( $initial_title ) . '" style="max-width:100%;height:auto;border-radius:10px;" /></p>' : '' )
					. '<h2>' . esc_html( $initial_title ) . '</h2>'
					. '<p>' . esc_html( $src_excerpt ) . '</p>'
					. '<p style="text-align:center;margin:20px 0;"><a href="' . esc_url( $src_link ) . '" style="display:inline-block;background:#0284c7;color:#ffffff;padding:12px 26px;border-radius:8px;text-decoration:none;font-weight:700;">' . esc_html__( 'Read Full Story →', 'sinxmail' ) . '</a></p>';
			}
		}
		?>
		<div class="wrap sinxmail-admin-wrap sinxmail-studio-wide wp-exclude-emoji">
			<h1 class="wp-heading-inline" style="margin-bottom:8px;"><?php esc_html_e( 'SinxMail Email Studio', 'sinxmail' ); ?></h1>
			<hr class="wp-header-end" />

			<?php if ( ! $ent['connected'] ) : ?>
				<div class="notice notice-warning">
					<p>
						<?php esc_html_e( 'Connect your SinxMail account first to load subscriber lists and send campaigns.', 'sinxmail' ); ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=sinxmail-settings' ) ); ?>" class="button button-primary" style="margin-left:8px;">
							<?php esc_html_e( 'Connect in 1 Click', 'sinxmail' ); ?>
						</a>
					</p>
				</div>
				<?php return; ?>
			<?php endif; ?>

			<?php
			$this->render_studio_hero(
				$ent,
				__( 'Newsletter Composer & Live Inbox Preview', 'sinxmail' ),
				__( 'Design newsletters with visual presets, Auto Site CSS branding, WordPress Media images, Custom CSS & live Desktop/Mobile preview.', 'sinxmail' ),
				1
			);
			if ( class_exists( 'SinxMail_Guide' ) ) {
				SinxMail_Guide::render_quick_help_box( 'campaigns' );
			}
			$brand_dna = $this->extract_site_brand_dna();
			?>

			<div class="sinxmail-studio-grid">
				<!-- LEFT: Editor & Audience -->
				<div class="sinxmail-studio-editor">
					<div class="sinxmail-card">
						<div class="sinxmail-pro-toolbar">
							<button type="button" id="sinxmail-insert-media-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-format-image"></span> <?php esc_html_e( 'Insert WP Image', 'sinxmail' ); ?>
							</button>

							<button type="button" id="sinxmail-insert-posts-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-admin-post"></span> <?php esc_html_e( 'Insert Posts / Events', 'sinxmail' ); ?>
							</button>

							<button type="button" id="sinxmail-insert-cta-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-external"></span> <?php esc_html_e( '+ CTA Button', 'sinxmail' ); ?>
							</button>

							<button type="button" id="sinxmail-insert-coupon-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-tickets-alt"></span> <?php esc_html_e( '+ Coupon Box', 'sinxmail' ); ?>
							</button>
							<button type="button" id="sinxmail-insert-columns-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-columns"></span> <?php esc_html_e( '+ 2 Columns', 'sinxmail' ); ?>
							</button>
							<button type="button" id="sinxmail-insert-callout-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-format-quote"></span> <?php esc_html_e( '+ Callout Box', 'sinxmail' ); ?>
							</button>
							<button type="button" id="sinxmail-insert-divider-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-minus"></span> <?php esc_html_e( '+ Divider', 'sinxmail' ); ?>
							</button>
							<button type="button" id="sinxmail-insert-social-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-share"></span> <?php esc_html_e( '+ Social Row', 'sinxmail' ); ?>
							</button>

							<button type="button" id="sinxmail-open-templates-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-layout"></span> <?php esc_html_e( 'Visual Templates', 'sinxmail' ); ?>
							</button>

							<button type="button" id="sinxmail-open-ai-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-superhero-alt"></span> <?php esc_html_e( 'AI Copywriter', 'sinxmail' ); ?>
							</button>

							<button type="button" id="sinxmail-save-wp-tpl-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save as WP Template', 'sinxmail' ); ?>
							</button>
							<button type="button" id="sinxmail-export-html-btn" class="button button-secondary sinxmail-icon-btn">
								<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Export HTML', 'sinxmail' ); ?>
							</button>

							<?php if ( $woo_active ) : ?>
								<button type="button" id="sinxmail-insert-woo-btn" class="button button-secondary sinxmail-icon-btn">
									<span class="dashicons dashicons-cart"></span> <?php esc_html_e( 'Woo Product Cards', 'sinxmail' ); ?>
								</button>
							<?php endif; ?>
						</div>

						<!-- Merge Tags Quick Strip -->
						<div class="sinxmail-merge-strip">
							<span class="sinxmail-merge-label"><?php esc_html_e( 'Personalize (1-Click):', 'sinxmail' ); ?></span>
							<button type="button" class="button button-small sinxmail-merge-btn" data-tag="{{first_name}}">{{first_name}}</button>
							<button type="button" class="button button-small sinxmail-merge-btn" data-tag="{{email}}">{{email}}</button>
							<button type="button" class="button button-small sinxmail-merge-btn" data-tag="{{unsubscribe_url}}">{{unsubscribe_url}}</button>
						</div>

						<!-- Visual Templates Drawer -->
						<div id="sinxmail-templates-drawer" class="sinxmail-drawer" style="display:none;">
							<div class="sinxmail-drawer-head">
								<strong><?php esc_html_e( 'Select a Responsive Email Template', 'sinxmail' ); ?></strong>
								<button type="button" class="button-link sinxmail-close-drawers"><?php esc_html_e( 'Close', 'sinxmail' ); ?></button>
							</div>
							<div id="sinxmail-templates-list" class="sinxmail-tpl-visual-grid"><?php esc_html_e( 'Loading templates...', 'sinxmail' ); ?></div>
							<?php if ( ! empty( $saved_wp_tpls ) ) : ?>
								<hr style="margin:14px 0;" />
								<strong style="display:block;margin-bottom:8px;"><?php esc_html_e( 'My Saved WordPress Templates', 'sinxmail' ); ?></strong>
								<div id="sinxmail-saved-wp-tpl-list" class="sinxmail-tpl-visual-grid">
									<?php foreach ( $saved_wp_tpls as $wt ) : ?>
										<div class="sinxmail-tpl-card">
											<div class="sinxmail-tpl-thumb" style="background:linear-gradient(135deg,#0f172a,#059669);">
												<small>MY TEMPLATE</small>
												<strong><?php echo esc_html( (string) ( $wt['name'] ?? 'Custom Template' ) ); ?></strong>
											</div>
											<div class="sinxmail-tpl-card-body">
												<div style="display:flex;gap:6px;">
													<button type="button" class="button button-primary button-small sinxmail-load-saved-tpl"
														data-html="<?php echo esc_attr( (string) ( $wt['html'] ?? '' ) ); ?>"
														data-css="<?php echo esc_attr( (string) ( $wt['customCss'] ?? '' ) ); ?>"
														style="flex:1;"><?php esc_html_e( 'Load', 'sinxmail' ); ?></button>
													<button type="button" class="button button-small sinxmail-del-saved-tpl"
														data-id="<?php echo esc_attr( (string) ( $wt['id'] ?? '' ) ); ?>">×</button>
												</div>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>

						<!-- WordPress Posts / Events Picker Drawer -->
						<div id="sinxmail-posts-drawer" class="sinxmail-drawer" style="display:none;">
							<div class="sinxmail-drawer-head">
								<strong><?php esc_html_e( 'Insert WordPress Posts, Pages or Events', 'sinxmail' ); ?></strong>
								<button type="button" class="button-link sinxmail-close-drawers"><?php esc_html_e( 'Close', 'sinxmail' ); ?></button>
							</div>
							<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
								<select id="sinxmail-posts-type-filter">
									<option value="all"><?php esc_html_e( 'All Content Types', 'sinxmail' ); ?></option>
									<option value="post"><?php esc_html_e( 'Blog Posts', 'sinxmail' ); ?></option>
									<option value="page"><?php esc_html_e( 'Pages', 'sinxmail' ); ?></option>
									<?php if ( post_type_exists( 'tribe_events' ) ) : ?>
										<option value="tribe_events"><?php esc_html_e( 'Events', 'sinxmail' ); ?></option>
									<?php endif; ?>
								</select>
								<input type="search" id="sinxmail-posts-search" placeholder="<?php esc_attr_e( 'Search title...', 'sinxmail' ); ?>" style="flex:1;min-width:160px;" />
								<button type="button" id="sinxmail-posts-filter-btn" class="button button-secondary"><?php esc_html_e( 'Filter', 'sinxmail' ); ?></button>
							</div>
							<div id="sinxmail-wp-posts-list" class="sinxmail-tpl-visual-grid"><?php esc_html_e( 'Loading posts & events...', 'sinxmail' ); ?></div>
						</div>

						<!-- AI Copywriter Drawer -->
						<div id="sinxmail-ai-drawer" class="sinxmail-drawer" style="display:none;">
							<div class="sinxmail-drawer-head">
								<strong><?php esc_html_e( 'SinxMail AI Newsletter Writer', 'sinxmail' ); ?></strong>
								<button type="button" class="button-link sinxmail-close-drawers"><?php esc_html_e( 'Close', 'sinxmail' ); ?></button>
							</div>
							<textarea id="sinxmail-ai-topic" rows="3" class="large-text" placeholder="<?php esc_attr_e( 'e.g. Early bird registration closing tonight with -20% discount code RUN20...', 'sinxmail' ); ?>"></textarea>
							<div style="margin-top:8px;display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
								<select id="sinxmail-ai-tone">
									<option value="professional"><?php esc_html_e( 'Professional', 'sinxmail' ); ?></option>
									<option value="friendly"><?php esc_html_e( 'Friendly', 'sinxmail' ); ?></option>
									<option value="urgent"><?php esc_html_e( 'Urgent / Promo', 'sinxmail' ); ?></option>
									<option value="story"><?php esc_html_e( 'Storytelling', 'sinxmail' ); ?></option>
								</select>
								<button type="button" id="sinxmail-ai-generate-run" class="button button-primary"><?php esc_html_e( 'Generate Subject & HTML Body', 'sinxmail' ); ?></button>
								<span id="sinxmail-ai-status"></span>
							</div>
							<div id="sinxmail-ai-subjects" style="margin-top:10px;"></div>
						</div>

						<!-- WooCommerce Product Picker Drawer -->
						<div id="sinxmail-woo-drawer" class="sinxmail-drawer" style="display:none;">
							<div class="sinxmail-drawer-head">
								<strong><?php esc_html_e( 'Click any product to insert its card into your newsletter', 'sinxmail' ); ?></strong>
								<button type="button" class="button-link sinxmail-close-drawers"><?php esc_html_e( 'Close', 'sinxmail' ); ?></button>
							</div>
							<div id="sinxmail-woo-products-list" class="sinxmail-tpl-visual-grid"><?php esc_html_e( 'Loading products...', 'sinxmail' ); ?></div>
						</div>

						<div class="sinxmail-two-inputs">
							<div class="sinxmail-field-row">
								<label for="sinxmail-cmp-title"><?php esc_html_e( 'Campaign Name (Internal)', 'sinxmail' ); ?></label>
								<input type="text" id="sinxmail-cmp-title" class="regular-text" style="width:100%;" value="<?php echo esc_attr( $initial_title ); ?>" placeholder="<?php esc_attr_e( 'e.g. December VIP Offer', 'sinxmail' ); ?>" />
							</div>
							<div class="sinxmail-field-row">
								<label for="sinxmail-cmp-subject"><?php esc_html_e( 'Email Subject Line *', 'sinxmail' ); ?></label>
								<input type="text" id="sinxmail-cmp-subject" class="regular-text" style="width:100%;" required value="<?php echo esc_attr( $initial_subject ); ?>" placeholder="<?php esc_attr_e( 'Write a compelling subject line...', 'sinxmail' ); ?>" />
							</div>
						</div>

						<div class="sinxmail-field-row">
							<label for="sinxmail-cmp-preheader"><?php esc_html_e( 'Inbox Preview Text (Preheader)', 'sinxmail' ); ?></label>
							<input type="text" id="sinxmail-cmp-preheader" class="large-text" placeholder="<?php esc_attr_e( 'Short teaser shown next to the subject line in Gmail / Apple Mail...', 'sinxmail' ); ?>" />
						</div>

						<div class="sinxmail-field-row">
							<label><?php esc_html_e( 'Newsletter Body (Visual Editor, Media Images & HTML)', 'sinxmail' ); ?></label>
							<?php
							wp_editor(
								$initial_body,
								'sinxmail_campaign_editor',
								array(
									'textarea_rows' => 14,
									'media_buttons' => true,
									'teeny'         => false,
									'quicktags'     => true,
								)
							);
							?>
						</div>
					</div>

					<!-- Audience & Send Box -->
					<div class="sinxmail-card">
						<h3 style="margin-top:0;"><?php esc_html_e( '3. Auto-Brand CSS, Audience & Launch', 'sinxmail' ); ?></h3>
						<input type="hidden" id="sinxmail-selected-template-id" value="" />
						<input type="hidden" id="sinxmail-is-free-plan" value="<?php echo $is_free ? '1' : '0'; ?>" />
						<input type="hidden" id="sinxmail-site-brand-dna" value="<?php echo esc_attr( wp_json_encode( $brand_dna ) ); ?>" />

						<div class="sinxmail-brand-dna-box">
							<div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
								<div>
									<strong>
										<span class="dashicons dashicons-art" style="color:#0284c7;"></span>
										<?php esc_html_e( 'Automatic Site CSS & No-Code Styler', 'sinxmail' ); ?>
									</strong>
									<div class="sinxmail-brand-swatches" style="margin-left:8px;">
										<span class="sinxmail-swatch" title="Primary" style="background:<?php echo esc_attr( $brand_dna['primaryColor'] ); ?>;"></span>
										<span class="sinxmail-swatch" title="Accent" style="background:<?php echo esc_attr( $brand_dna['accentColor'] ); ?>;"></span>
										<span class="sinxmail-swatch" title="Background" style="background:<?php echo esc_attr( $brand_dna['bgColor'] ); ?>;"></span>
										<?php if ( ! empty( $brand_dna['logoUrl'] ) ) : ?>
											<span class="sinxmail-logo-preview-pill">
												<img src="<?php echo esc_url( $brand_dna['logoUrl'] ); ?>" alt="" style="height:20px;width:auto;" />
											</span>
										<?php endif; ?>
									</div>
								</div>
								<label style="font-weight:600;cursor:pointer;">
									<input type="checkbox" id="sinxmail-use-site-brand" value="1" checked />
									<?php esc_html_e( 'Wrap email with Website CSS / Theme Preset', 'sinxmail' ); ?>
								</label>
							</div>
							<p style="margin:6px 0 10px;font-size:12px;color:#475569;">
								<?php esc_html_e( 'Detected automatically from Elementor, Divi, Astra, Kadence, GeneratePress, Bricks, Avada, Block Themes, or live CSS. Non-coders can pick a preset below in 1 click!', 'sinxmail' ); ?>
							</p>

							<!-- No-Code Visual Style Presets & Customizer -->
							<div class="sinxmail-nocode-panel">
								<div class="sinxmail-preset-pills">
									<button type="button" class="button button-small sinxmail-preset-btn is-active" data-preset="site"><?php esc_html_e( 'My Site DNA', 'sinxmail' ); ?></button>
									<button type="button" class="button button-small sinxmail-preset-btn" data-preset="clean"><?php esc_html_e( 'Modern Clean', 'sinxmail' ); ?></button>
									<button type="button" class="button button-small sinxmail-preset-btn" data-preset="dark"><?php esc_html_e( 'Luxury Dark', 'sinxmail' ); ?></button>
									<button type="button" class="button button-small sinxmail-preset-btn" data-preset="magazine"><?php esc_html_e( 'Magazine', 'sinxmail' ); ?></button>
									<button type="button" class="button button-small sinxmail-preset-btn" data-preset="promo"><?php esc_html_e( 'Shop Promo', 'sinxmail' ); ?></button>
								</div>
								<div class="sinxmail-styler-controls">
									<label>
										<span><?php esc_html_e( 'Primary', 'sinxmail' ); ?></span>
										<input type="color" id="sinxmail-style-primary" value="<?php echo esc_attr( $brand_dna['primaryColor'] ); ?>" />
									</label>
									<label>
										<span><?php esc_html_e( 'Outer BG', 'sinxmail' ); ?></span>
										<input type="color" id="sinxmail-style-bg" value="<?php echo esc_attr( $brand_dna['bgColor'] ); ?>" />
									</label>
									<label>
										<span><?php esc_html_e( 'Card BG', 'sinxmail' ); ?></span>
										<input type="color" id="sinxmail-style-surface" value="<?php echo esc_attr( $brand_dna['surfaceColor'] ); ?>" />
									</label>
									<label>
										<span><?php esc_html_e( 'Header', 'sinxmail' ); ?></span>
										<select id="sinxmail-style-header">
											<option value="solid"><?php esc_html_e( 'Brand Banner', 'sinxmail' ); ?></option>
											<option value="clean"><?php esc_html_e( 'Clean + Accent Line', 'sinxmail' ); ?></option>
											<option value="minimal"><?php esc_html_e( 'Minimal (No Banner)', 'sinxmail' ); ?></option>
										</select>
									</label>
									<label>
										<span><?php esc_html_e( 'Corners', 'sinxmail' ); ?></span>
										<select id="sinxmail-style-radius">
											<option value="4"><?php esc_html_e( 'Sharp (4px)', 'sinxmail' ); ?></option>
											<option value="10" selected><?php esc_html_e( 'Rounded (10px)', 'sinxmail' ); ?></option>
											<option value="24"><?php esc_html_e( 'Pill / Soft (24px)', 'sinxmail' ); ?></option>
										</select>
									</label>
									<label>
										<span><?php esc_html_e( 'Font', 'sinxmail' ); ?></span>
										<select id="sinxmail-style-font">
											<option value="Arial, Helvetica, sans-serif"><?php esc_html_e( 'Site / Modern Sans', 'sinxmail' ); ?></option>
											<option value="Georgia, 'Times New Roman', serif"><?php esc_html_e( 'Editorial Serif', 'sinxmail' ); ?></option>
											<option value="Verdana, Geneva, sans-serif"><?php esc_html_e( 'Wide Readable', 'sinxmail' ); ?></option>
										</select>
									</label>
									<label>
										<span><?php esc_html_e( 'Width', 'sinxmail' ); ?></span>
										<select id="sinxmail-style-width">
											<option value="560">560px</option>
											<option value="600" selected>600px</option>
											<option value="660">660px</option>
										</select>
									</label>
								</div>
							</div>

							<!-- Developer Custom CSS Editor -->
							<details class="sinxmail-dev-css-box" style="margin-top:10px;">
								<summary style="cursor:pointer;font-weight:600;font-size:12px;color:#0f172a;">
									<span class="dashicons dashicons-editor-code" style="font-size:15px;width:15px;height:15px;vertical-align:text-bottom;"></span>
									<?php esc_html_e( 'Advanced Developer CSS (&lt;style&gt; &amp; @media)', 'sinxmail' ); ?>
								</summary>
								<div style="margin-top:8px;">
									<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;gap:8px;flex-wrap:wrap;">
										<small style="color:#475569;"><?php esc_html_e( 'Custom CSS injects into both Live Preview and outgoing emails (.sinxmail-site-themed container).', 'sinxmail' ); ?></small>
										<button type="button" id="sinxmail-import-site-css-btn" class="button button-small"><?php esc_html_e( 'Import Site Starter Snippet', 'sinxmail' ); ?></button>
									</div>
									<textarea id="sinxmail-custom-css" rows="5" class="large-text code" placeholder=".sinxmail-site-themed h2 { letter-spacing: -0.02em; }&#10;@media (max-width: 600px) { .sinxmail-site-themed td { padding: 18px !important; } }"></textarea>
								</div>
							</details>
						</div>

						<div class="sinxmail-delivery-grid">
							<div class="sinxmail-field-row">
								<label for="sinxmail-cmp-lists">
									<?php esc_html_e( 'Target Lists (Ctrl/Cmd + click for multiple)', 'sinxmail' ); ?>
								</label>
								<select id="sinxmail-cmp-lists" multiple size="4" style="width:100%;">
									<option value="0"><?php esc_html_e( 'All Active Workspace Subscribers', 'sinxmail' ); ?></option>
									<?php foreach ( $lists as $list ) : ?>
										<option value="<?php echo absint( $list['id'] ); ?>" <?php selected( absint( $settings['default_list_id'] ), absint( $list['id'] ) ); ?>>
											<?php echo esc_html( $list['name'] ); ?> (<?php echo absint( $list['subscriberCount'] ?? 0 ); ?>)
										</option>
									<?php endforeach; ?>
								</select>
							</div>

							<div>
								<div class="sinxmail-field-row">
									<label for="sinxmail-cmp-schedule">
										<?php esc_html_e( 'Schedule Send (Optional)', 'sinxmail' ); ?>
									</label>
									<input type="datetime-local" id="sinxmail-cmp-schedule" style="width:100%;" />
								</div>

								<div class="sinxmail-field-row">
									<label for="sinxmail-test-email">
										<?php esc_html_e( 'Send Test Email', 'sinxmail' ); ?>
									</label>
									<div style="display:flex;gap:6px;">
										<input type="email" id="sinxmail-test-email" value="<?php echo esc_attr( $current_user ? $current_user->user_email : '' ); ?>" style="flex:1;" />
										<button type="button" id="sinxmail-send-test-btn" class="button button-secondary"><?php esc_html_e( 'Send Test', 'sinxmail' ); ?></button>
									</div>
								</div>
							</div>
						</div>

						<div class="sinxmail-send-footer-bar">
							<div class="sinxmail-branding-pill">
								<span class="dashicons dashicons-yes-alt"></span>
								<?php esc_html_e( 'Delivered via your connected SinxMail Cloud workspace.', 'sinxmail' ); ?>
							</div>
							<button type="button" id="sinxmail-send-campaign-btn" class="button button-primary button-hero sinxmail-launch-btn">
								<span class="dashicons dashicons-controls-play" style="margin-top:8px;"></span> <?php esc_html_e( 'Send Newsletter Now', 'sinxmail' ); ?>
							</button>
						</div>
						<div id="sinxmail-campaign-feedback" style="margin-top:10px;font-size:13px;font-weight:600;"></div>
					</div>
				</div>

				<!-- RIGHT: Live Inbox Simulator -->
				<div class="sinxmail-studio-preview">
					<div class="sinxmail-preview-shell">
						<div class="sinxmail-preview-topbar">
							<div class="sinxmail-preview-title">
								<span class="dashicons dashicons-visibility"></span>
								<strong><?php esc_html_e( 'Live Inbox Preview', 'sinxmail' ); ?></strong>
							</div>
							<div class="sinxmail-device-switch">
								<button type="button" class="button button-small is-active" data-preview-mode="desktop">
									<span class="dashicons dashicons-desktop"></span> Desktop
								</button>
								<button type="button" class="button button-small" data-preview-mode="mobile">
									<span class="dashicons dashicons-smartphone"></span> Mobile
								</button>
							</div>
						</div>

						<div class="sinxmail-readiness-bar">
							<span>
								<?php esc_html_e( 'Send Readiness:', 'sinxmail' ); ?>
								<span id="sinxmail-readiness-score" class="sinxmail-score-pill">50%</span>
							</span>
							<span id="sinxmail-readiness-hints"><?php esc_html_e( 'Checking subject, preview, media & CTA...', 'sinxmail' ); ?></span>
						</div>

						<div class="sinxmail-inbox-meta">
							<div><span><?php esc_html_e( 'From:', 'sinxmail' ); ?></span> <strong><?php echo esc_html( $site_name ); ?></strong> &lt;noreply@sinxstudio.com&gt;</div>
							<div><span><?php esc_html_e( 'Subject:', 'sinxmail' ); ?></span> <strong id="sinxmail-prev-subject"><?php esc_html_e( 'Your email subject appears here...', 'sinxmail' ); ?></strong></div>
							<div class="sinxmail-prev-preheader" id="sinxmail-prev-preheader"><?php esc_html_e( 'Inbox preview text snippet...', 'sinxmail' ); ?></div>
						</div>

						<div id="sinxmail-preview-frame-wrap" class="sinxmail-preview-frame-wrap mode-desktop">
							<iframe id="sinxmail-live-preview-iframe" title="SinxMail Live Email Preview" sandbox="allow-same-origin"></iframe>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_reports_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$ent       = $this->get_entitlements();
		$stats     = $ent['connected'] ? $this->api->get_campaign_stats() : array();
		$campaigns = ( ! is_wp_error( $stats ) && isset( $stats['campaigns'] ) && is_array( $stats['campaigns'] ) ) ? $stats['campaigns'] : array();
		$summary   = ( ! is_wp_error( $stats ) && isset( $stats['summary'] ) && is_array( $stats['summary'] ) ) ? $stats['summary'] : array();
		$locked    = ! empty( $stats['detailedStatsLocked'] );

		$tot_sent = max( 1, absint( $summary['totalSent'] ?? 0 ) );
		$avg_open = $locked ? null : round( ( absint( $summary['totalOpened'] ?? 0 ) / $tot_sent ) * 100 );
		$avg_click = $locked ? null : round( ( absint( $summary['totalClicked'] ?? 0 ) / $tot_sent ) * 100 );
		?>
		<div class="wrap sinxmail-admin-wrap sinxmail-studio-wide wp-exclude-emoji">
			<h1 class="wp-heading-inline" style="margin-bottom:8px;"><?php esc_html_e( 'SinxMail – Campaigns & Analytics', 'sinxmail' ); ?></h1>
			<hr class="wp-header-end" />

			<?php
			$this->render_studio_hero(
				$ent,
				__( 'Real-Time Delivery, Open & Click Performance', 'sinxmail' ),
				__( 'Track every newsletter campaign directly inside WordPress via your SinxMail AWS SES engine.', 'sinxmail' ),
				0
			);
			if ( class_exists( 'SinxMail_Guide' ) ) {
				SinxMail_Guide::render_quick_help_box( 'reports' );
			}
			?>

			<div class="sinxmail-status-grid">
				<div class="sinxmail-stat-box">
					<span class="sinxmail-stat-label"><?php esc_html_e( 'Total Campaigns', 'sinxmail' ); ?></span>
					<strong class="sinxmail-big-num"><?php echo absint( $summary['totalCampaigns'] ?? 0 ); ?></strong>
				</div>
				<div class="sinxmail-stat-box">
					<span class="sinxmail-stat-label"><?php esc_html_e( 'Emails Delivered', 'sinxmail' ); ?></span>
					<strong class="sinxmail-big-num"><?php echo esc_html( number_format_i18n( absint( $summary['totalSent'] ?? 0 ) ) ); ?></strong>
				</div>
				<div class="sinxmail-stat-box">
					<span class="sinxmail-stat-label"><?php esc_html_e( 'Opens (Avg Rate)', 'sinxmail' ); ?></span>
					<strong class="sinxmail-big-num" style="color:#0284c7;">
						<?php echo $locked ? esc_html__( 'Cloud Sync Pending', 'sinxmail' ) : esc_html( number_format_i18n( absint( $summary['totalOpened'] ?? 0 ) ) . ' (' . $avg_open . '%)' ); ?>
					</strong>
				</div>
				<div class="sinxmail-stat-box">
					<span class="sinxmail-stat-label"><?php esc_html_e( 'Clicks (Avg Rate)', 'sinxmail' ); ?></span>
					<strong class="sinxmail-big-num" style="color:#059669;">
						<?php echo $locked ? esc_html__( 'Cloud Sync Pending', 'sinxmail' ) : esc_html( number_format_i18n( absint( $summary['totalClicked'] ?? 0 ) ) . ' (' . $avg_click . '%)' ); ?>
					</strong>
				</div>
			</div>

			<div class="sinxmail-card" style="padding:0;overflow:hidden;">
				<table class="wp-list-table widefat fixed striped" style="border:0;">
					<thead>
						<tr>
							<th style="width:22%;"><?php esc_html_e( 'Campaign', 'sinxmail' ); ?></th>
							<th style="width:28%;"><?php esc_html_e( 'Subject', 'sinxmail' ); ?></th>
							<th style="width:10%;"><?php esc_html_e( 'Status', 'sinxmail' ); ?></th>
							<th style="width:9%;"><?php esc_html_e( 'Sent', 'sinxmail' ); ?></th>
							<th style="width:11%;"><?php esc_html_e( 'Open Rate', 'sinxmail' ); ?></th>
							<th style="width:10%;"><?php esc_html_e( 'Click Rate', 'sinxmail' ); ?></th>
							<th style="width:10%;"><?php esc_html_e( 'Details', 'sinxmail' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $campaigns ) ) : ?>
							<tr><td colspan="7"><?php esc_html_e( 'No campaigns yet. Send your first newsletter from SinxMail → Send Newsletter.', 'sinxmail' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $campaigns as $c ) : ?>
								<?php
								$m         = isset( $c['metrics'] ) && is_array( $c['metrics'] ) ? $c['metrics'] : array();
								$open_str  = (string) ( $m['openRate'] ?? '0%' );
								$click_str = (string) ( $m['clickRate'] ?? '0%' );
								$open_val  = min( 100, (int) $open_str );
								$click_val = min( 100, (int) $click_str );
								?>
								<tr>
									<td><strong><?php echo esc_html( (string) ( $c['title'] ?? '' ) ); ?></strong></td>
									<td><?php echo esc_html( (string) ( $c['subject'] ?? '' ) ); ?></td>
									<td><span class="sinxmail-badge badge-pro"><?php echo esc_html( (string) ( $c['status'] ?? 'DRAFT' ) ); ?></span></td>
									<td><strong><?php echo esc_html( number_format_i18n( absint( $m['sent'] ?? 0 ) ) ); ?></strong></td>
									<td>
										<strong><?php echo esc_html( $open_str ); ?></strong>
										<div class="sinxmail-mini-bar"><span style="width:<?php echo absint( $open_val ); ?>%;background:#0284c7;"></span></div>
									</td>
									<td>
										<strong><?php echo esc_html( $click_str ); ?></strong>
										<div class="sinxmail-mini-bar"><span style="width:<?php echo absint( $click_val ); ?>%;background:#059669;"></span></div>
									</td>
									<td>
										<button type="button" class="button button-small sinxmail-view-logs-btn" data-id="<?php echo absint( $c['id'] ); ?>">
											<?php esc_html_e( 'Recipient Logs', 'sinxmail' ); ?>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div id="sinxmail-logs-panel" class="sinxmail-card" style="display:none;margin-top:16px;"></div>
		</div>
		<?php
	}

	public function render_automations_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$ent      = $this->get_entitlements();
		$settings = sinxmail_get_settings();
		$api_url  = untrailingslashit( esc_url_raw( (string) $settings['api_url'] ) ) ?: SINXMAIL_DEFAULT_API_URL;
		$locale   = substr( strtolower( (string) get_locale() ), 0, 2 );
		$locale   = in_array( $locale, array( 'hu', 'en', 'de', 'fr' ), true ) ? $locale : 'en';

		$cards = array(
			array(
				'icon'  => 'dashicons-controls-repeat',
				'title' => __( 'Drip Welcome & Nurture Sequences', 'sinxmail' ),
				'desc'  => __( 'Automatically onboard new WordPress/CF7 subscribers with multi-step timed cloud emails.', 'sinxmail' ),
				'badge' => __( 'Cloud Service', 'sinxmail' ),
				'url'   => $api_url . '/' . $locale . '/admin/automations',
			),
			array(
				'icon'  => 'dashicons-cart',
				'title' => __( 'WooCommerce Abandoned Cart Recovery', 'sinxmail' ),
				'desc'  => __( 'Recover lost store orders automatically with dynamic cart item reminders.', 'sinxmail' ),
				'badge' => __( 'Cloud Service', 'sinxmail' ),
				'url'   => $api_url . '/' . $locale . '/admin/automations',
			),
			array(
				'icon'  => 'dashicons-superhero-alt',
				'title' => __( 'Cloud AI Copywriter & Send-Time Optimization', 'sinxmail' ),
				'desc'  => __( 'Generate campaign copy via the SinxMail Cloud API and schedule remote delivery windows.', 'sinxmail' ),
				'badge' => __( 'Cloud API', 'sinxmail' ),
				'url'   => $api_url . '/' . $locale . '/admin/campaigns/new',
			),
			array(
				'icon'  => 'dashicons-shield-alt',
				'title' => __( 'Custom Domain DKIM/SPF Authentication', 'sinxmail' ),
				'desc'  => __( 'Verify your own domain in your SinxMail Cloud workspace so emails arrive from your brand address.', 'sinxmail' ),
				'badge' => __( 'Cloud DNS', 'sinxmail' ),
				'url'   => $api_url . '/' . $locale . '/admin/settings',
			),
		);
		?>
		<div class="wrap sinxmail-admin-wrap sinxmail-studio-wide wp-exclude-emoji">
			<h1 class="wp-heading-inline" style="margin-bottom:8px;"><?php esc_html_e( 'SinxMail – Cloud Automations', 'sinxmail' ); ?></h1>
			<hr class="wp-header-end" />

			<?php
			$this->render_studio_hero(
				$ent,
				__( 'SinxMail Cloud Automation Workflows', 'sinxmail' ),
				__( 'Manage remote email automation sequences, AI copywriting, and domain authentication inside your connected SinxMail Cloud workspace.', 'sinxmail' ),
				0
			);
			if ( class_exists( 'SinxMail_Guide' ) ) {
				SinxMail_Guide::render_quick_help_box( 'automations' );
			}
			?>

			<div class="sinxmail-auto-grid">
				<?php foreach ( $cards as $card ) : ?>
					<div class="sinxmail-card">
						<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
							<strong style="display:flex;align-items:center;gap:6px;">
								<span class="dashicons <?php echo esc_attr( $card['icon'] ); ?>" style="color:#0891b2;"></span>
								<?php echo esc_html( $card['title'] ); ?>
							</strong>
							<span class="sinxmail-badge badge-pro"><?php echo esc_html( $card['badge'] ); ?></span>
						</div>
						<p style="color:#475569;min-height:42px;"><?php echo esc_html( $card['desc'] ); ?></p>
						<a href="<?php echo esc_url( $card['url'] ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary">
							<?php esc_html_e( 'Open in SinxMail Cloud →', 'sinxmail' ); ?>
						</a>
					</div>
				<?php endforeach; ?>
			</div>

			<div class="sinxmail-card" style="margin-top:18px;border-left:4px solid #0284c7;background:#f8fafc;">
				<h3 style="margin-top:0;display:flex;align-items:center;gap:8px;">
					<span class="dashicons dashicons-hammer" style="color:#0284c7;"></span>
					<?php esc_html_e( 'Need Custom Integrations, CRM Sync, or Bespoke Features?', 'sinxmail' ); ?>
				</h3>
				<p style="color:#475569;margin-bottom:10px;">
					<?php esc_html_e( 'Our engineering team can build custom WordPress hooks, specialized ERP/billing bridges, custom automation logic, or agency white-label workflows tailored to your business. Let us know what you need!', 'sinxmail' ); ?>
				</p>
				<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
					<a href="mailto:info@sinxstudio.com?subject=Custom%20SinxMail%20WordPress%20Development%20Request" class="button button-primary">
						<?php esc_html_e( 'Request Custom Development (info@sinxstudio.com)', 'sinxmail' ); ?>
					</a>
					<a href="<?php echo esc_url( $api_url . '/' . $locale . '/contact' ); ?>" target="_blank" rel="noopener noreferrer" class="button button-secondary">
						<?php esc_html_e( 'Contact SinxMail Team →', 'sinxmail' ); ?>
					</a>
				</div>
			</div>
		</div>
		<?php
	}

	public function ajax_send_campaign() {
		check_ajax_referer( 'sinxmail_campaigns_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'sinxmail' ) ), 403 );
		}

		$title     = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$subject   = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$preheader = isset( $_POST['preheader'] ) ? sanitize_text_field( wp_unslash( $_POST['preheader'] ) ) : '';
		$content   = isset( $_POST['htmlContent'] ) ? wp_kses_post( wp_unslash( $_POST['htmlContent'] ) ) : '';
		$schedule  = isset( $_POST['scheduledAt'] ) ? sanitize_text_field( wp_unslash( $_POST['scheduledAt'] ) ) : '';
		$tpl_id    = isset( $_POST['templateId'] ) ? sanitize_text_field( wp_unslash( $_POST['templateId'] ) ) : '';
		$is_test   = ! empty( $_POST['isTestEmail'] );
		$test_to   = isset( $_POST['testTo'] ) ? sanitize_email( wp_unslash( $_POST['testTo'] ) ) : '';

		$raw_lists = isset( $_POST['listIds'] ) && is_array( $_POST['listIds'] ) ? map_deep( wp_unslash( $_POST['listIds'] ), 'absint' ) : array();
		$list_ids  = array_values( array_filter( array_map( 'absint', $raw_lists ) ) );

		if ( '' === trim( $subject ) || '' === trim( wp_strip_all_tags( $content ) . ( false !== strpos( $content, '<img' ) ? 'img' : '' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Subject and newsletter content are required.', 'sinxmail' ) ), 400 );
		}

		$extra = array(
			'preheader'     => $preheader,
			'targetListIds' => $list_ids,
			'scheduledAt'   => $schedule,
			'templateId'    => $tpl_id,
			'isTestEmail'   => $is_test,
			'testTo'        => $test_to,
		);
		$use_site_brand = isset( $_POST['useSiteBrand'] ) ? sanitize_text_field( wp_unslash( $_POST['useSiteBrand'] ) ) : '';
		if ( '1' === $use_site_brand ) {
			$brand_dna = $this->extract_site_brand_dna();
			if ( isset( $_POST['brandOverrides'] ) && is_array( $_POST['brandOverrides'] ) ) {
				$ov = map_deep( wp_unslash( $_POST['brandOverrides'] ), 'sanitize_text_field' );
				foreach ( array( 'primaryColor', 'accentColor', 'bgColor', 'surfaceColor', 'textColor' ) as $ck ) {
					if ( ! empty( $ov[ $ck ] ) && preg_match( '/^#[0-9a-fA-F]{3,6}$/', (string) $ov[ $ck ] ) ) {
						$brand_dna[ $ck ] = sanitize_text_field( (string) $ov[ $ck ] );
					}
				}
				if ( ! empty( $ov['buttonRadius'] ) || ( isset( $ov['buttonRadius'] ) && '0' === (string) $ov['buttonRadius'] ) ) {
					$brand_dna['buttonRadius'] = min( 99, max( 0, absint( $ov['buttonRadius'] ) ) );
				}
				if ( ! empty( $ov['containerWidth'] ) ) {
					$brand_dna['containerWidth'] = min( 760, max( 480, absint( $ov['containerWidth'] ) ) );
				}
				if ( ! empty( $ov['headerStyle'] ) && in_array( $ov['headerStyle'], array( 'solid', 'clean', 'minimal' ), true ) ) {
					$brand_dna['headerStyle'] = sanitize_key( (string) $ov['headerStyle'] );
				}
				if ( ! empty( $ov['fontFamily'] ) ) {
					$brand_dna['fontFamily'] = sanitize_text_field( (string) $ov['fontFamily'] );
				}
				if ( ! empty( $ov['presetId'] ) ) {
					$brand_dna['presetId'] = sanitize_key( (string) $ov['presetId'] );
				}
			}
			$extra['brandTheme'] = $brand_dna;
		}

		$raw_custom_css = isset( $_POST['customCss'] ) ? sanitize_textarea_field( wp_unslash( $_POST['customCss'] ) ) : '';
		$custom_css     = '' !== $raw_custom_css ? $this->sanitize_custom_css( $raw_custom_css ) : '';
		if ( '' !== trim( $custom_css ) ) {
			$api_css            = str_replace( '.sinxmail-site-themed', '.dispatchy-site-themed', $custom_css );
			$extra['customCss'] = substr( $api_css, 0, 15000 );
		}

		$res = $this->api->send_campaign_now( $title ?: $subject, $subject, $content, $extra );
		if ( is_wp_error( $res ) ) {
			$err_data = $res->get_error_data();
			$status   = is_array( $err_data ) && ! empty( $err_data['status'] ) ? absint( $err_data['status'] ) : 400;
			wp_send_json_error( array( 'message' => $res->get_error_message() ), $status );
		}

		wp_send_json_success( $res );
	}

	public function ajax_get_templates() {
		check_ajax_referer( 'sinxmail_campaigns_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'sinxmail' ) ), 403 );
		}
		$res = $this->api->get_templates();
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 400 );
		}
		wp_send_json_success( $res );
	}

	public function ajax_ai_copywriter() {
		check_ajax_referer( 'sinxmail_campaigns_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'sinxmail' ) ), 403 );
		}
		$topic = isset( $_POST['topic'] ) ? sanitize_textarea_field( wp_unslash( $_POST['topic'] ) ) : '';
		$tone  = isset( $_POST['tone'] ) ? sanitize_key( wp_unslash( $_POST['tone'] ) ) : 'professional';
		$lang  = substr( strtolower( (string) get_locale() ), 0, 2 ) ?: 'hu';

		$res = $this->api->generate_ai_copy( $topic, $tone, $lang );
		if ( is_wp_error( $res ) ) {
			$err_data = $res->get_error_data();
			$status   = is_array( $err_data ) && ! empty( $err_data['status'] ) ? absint( $err_data['status'] ) : 400;
			wp_send_json_error( array( 'message' => $res->get_error_message() ), $status );
		}
		wp_send_json_success( $res );
	}

	public function ajax_get_campaign_logs() {
		check_ajax_referer( 'sinxmail_campaigns_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'sinxmail' ) ), 403 );
		}
		$campaign_id = isset( $_POST['campaignId'] ) ? absint( $_POST['campaignId'] ) : 0;
		$res         = $this->api->get_campaign_logs( $campaign_id );
		if ( is_wp_error( $res ) ) {
			$err_data = $res->get_error_data();
			$status   = is_array( $err_data ) && ! empty( $err_data['status'] ) ? absint( $err_data['status'] ) : 400;
			wp_send_json_error( array( 'message' => $res->get_error_message() ), $status );
		}
		wp_send_json_success( $res );
	}

	public function ajax_woo_product_cards() {
		check_ajax_referer( 'sinxmail_campaigns_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'sinxmail' ) ), 403 );
		}
		if ( ! function_exists( 'wc_get_products' ) ) {
			wp_send_json_error( array( 'message' => __( 'WooCommerce is not active.', 'sinxmail' ) ), 400 );
		}

		$products = wc_get_products( array( 'limit' => 24, 'status' => 'publish' ) );
		$currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'HUF';
		$items    = array();

		foreach ( $products as $p ) {
			$img_id  = $p->get_image_id();
			$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'medium' ) : '';
			$items[] = array(
				'id'       => $p->get_id(),
				'name'     => $p->get_name(),
				'price'    => wp_strip_all_tags( wc_price( $p->get_price() ) ) ?: ( (string) $p->get_price() . ' ' . $currency ),
				'imageUrl' => $img_url ? esc_url_raw( $img_url ) : '',
				'url'      => esc_url_raw( $p->get_permalink() ),
			);
		}
		wp_send_json_success( array( 'products' => $items ) );
	}

	public function ajax_wp_posts_cards() {
		check_ajax_referer( 'sinxmail_campaigns_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'sinxmail' ) ), 403 );
		}

		$filter_type = isset( $_POST['postType'] ) ? sanitize_key( wp_unslash( $_POST['postType'] ) ) : 'all';
		$search_term = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';

		$allowed_types = array( 'post', 'page' );
		if ( post_type_exists( 'tribe_events' ) ) {
			$allowed_types[] = 'tribe_events';
		}
		if ( 'all' !== $filter_type && in_array( $filter_type, $allowed_types, true ) ) {
			$post_types = array( $filter_type );
		} else {
			$post_types = $allowed_types;
		}

		$query_args = array(
			'post_type'      => $post_types,
			'post_status'    => 'publish',
			'posts_per_page' => 15,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		if ( '' !== $search_term ) {
			$query_args['s'] = $search_term;
		}

		$posts = get_posts( $query_args );

		$items = array();
		foreach ( $posts as $p ) {
			$img        = get_the_post_thumbnail_url( $p->ID, 'medium' );
			$excerpt    = wp_trim_words( wp_strip_all_tags( $p->post_excerpt ? $p->post_excerpt : $p->post_content ), 22 );
			$type_label = 'Post';
			if ( 'tribe_events' === $p->post_type ) {
				$type_label = 'Event';
			} elseif ( 'page' === $p->post_type ) {
				$type_label = 'Page';
			}
			$items[] = array(
				'id'       => $p->ID,
				'type'     => $type_label,
				'title'    => get_the_title( $p ),
				'excerpt'  => $excerpt,
				'imageUrl' => $img ? esc_url_raw( $img ) : '',
				'url'      => esc_url_raw( get_permalink( $p ) ),
			);
		}

		wp_send_json_success( array( 'posts' => $items ) );
	}

	public function ajax_save_wp_template() {
		check_ajax_referer( 'sinxmail_campaigns_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'sinxmail' ) ), 403 );
		}

		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		$html = isset( $_POST['html'] ) ? wp_kses_post( wp_unslash( $_POST['html'] ) ) : '';
		$raw_tpl_css = isset( $_POST['customCss'] ) ? sanitize_textarea_field( wp_unslash( $_POST['customCss'] ) ) : '';
		$css         = '' !== $raw_tpl_css ? $this->sanitize_custom_css( $raw_tpl_css ) : '';

		if ( '' === trim( $name ) || '' === trim( wp_strip_all_tags( $html ) . ( false !== strpos( $html, '<img' ) ? 'img' : '' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Template name and body are required.', 'sinxmail' ) ), 400 );
		}

		$tpls = get_option( 'sinxmail_custom_templates', array() );
		if ( ! is_array( $tpls ) ) {
			$tpls = array();
		}
		$tpls[] = array(
			'id'        => 'wt_' . wp_generate_uuid4(),
			'name'      => substr( $name, 0, 80 ),
			'html'      => $html,
			'customCss' => substr( $css, 0, 15000 ),
			'savedAt'   => current_time( 'mysql' ),
		);
		if ( count( $tpls ) > 20 ) {
			$tpls = array_slice( $tpls, -20 );
		}
		update_option( 'sinxmail_custom_templates', $tpls, false );

		wp_send_json_success( array( 'message' => __( 'Saved to My WordPress Templates! Refresh or open Templates drawer to reuse.', 'sinxmail' ) ) );
	}

	public function ajax_delete_wp_template() {
		check_ajax_referer( 'sinxmail_campaigns_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'sinxmail' ) ), 403 );
		}
		$id   = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
		$tpls = get_option( 'sinxmail_custom_templates', array() );
		if ( is_array( $tpls ) ) {
			$tpls = array_values(
				array_filter(
					$tpls,
					function ( $t ) use ( $id ) {
						return isset( $t['id'] ) && $t['id'] !== $id;
					}
				)
			);
			update_option( 'sinxmail_custom_templates', $tpls, false );
		}
		wp_send_json_success( array( 'deleted' => true ) );
	}

	/**
	 * Sanitize custom CSS without stripping valid CSS combinators like '>'.
	 *
	 * @param mixed $raw_css Unslashed CSS string.
	 * @return string
	 */
	private function sanitize_custom_css( $raw_css ) {
		$css = sanitize_textarea_field( (string) $raw_css );
		$css = preg_replace( '#</?(?:style|script)[^>]*>#i', '', $css );
		$css = str_ireplace( array( '</style', '<style', '</script', '<script', 'javascript:' ), '', (string) $css );
		return trim( $css );
	}
}

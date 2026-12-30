<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Optional wp_mail() bridge routing WordPress system emails through SinxMail AWS SES.
 */
class SinxMail_Mailer {

	/** @var SinxMail_API */
	private $api;

	public function __construct( SinxMail_API $api ) {
		$this->api = $api;
		add_filter( 'pre_wp_mail', array( $this, 'intercept_wp_mail' ), 10, 2 );
	}

	/**
	 * Route wp_mail() calls through SinxMail when explicitly enabled.
	 * Falls back to native WordPress wp_mail() if SinxMail returns an error or attachments exist.
	 *
	 * @param null|bool            $return Short-circuit return value.
	 * @param array<string, mixed> $atts   wp_mail() arguments.
	 * @return null|bool
	 */
	public function intercept_wp_mail( $return, $atts ) {
		if ( null !== $return ) {
			return $return;
		}

		$settings = sinxmail_get_settings();
		if ( empty( $settings['enable_wp_mail'] ) || empty( $settings['api_key'] ) ) {
			return null;
		}

		// Do not intercept emails with file attachments; let native PHPMailer handle them.
		if ( ! empty( $atts['attachments'] ) ) {
			return null;
		}

		$to = isset( $atts['to'] ) ? $atts['to'] : '';
		if ( is_array( $to ) ) {
			if ( count( $to ) !== 1 ) {
				return null;
			}
			$to = reset( $to );
		}

		$recipient = sanitize_email( (string) $to );
		if ( ! is_email( $recipient ) ) {
			return null;
		}

		$subject = isset( $atts['subject'] ) ? (string) $atts['subject'] : '';
		$message = isset( $atts['message'] ) ? (string) $atts['message'] : '';
		if ( '' === trim( $subject ) || '' === trim( $message ) ) {
			return null;
		}

		$html = ( false !== strpos( $message, '<' ) && false !== strpos( $message, '>' ) )
			? $message
			: '<div style="font-family:Arial,sans-serif;font-size:15px;line-height:1.6;color:#111827;">' . nl2br( esc_html( $message ) ) . '</div>';

		$res = $this->api->send_transactional( $recipient, $subject, $html );
		if ( is_wp_error( $res ) ) {
			// Graceful fallback to native WordPress mailer.
			return null;
		}

		return true;
	}
}

<?php
/**
 * Environment requirements checker.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates PHP, WordPress, and optional LearnDash availability.
 */
final class Requirements {

	private const MIN_PHP = '7.4.0';
	private const MIN_WP  = '6.0.0';

	/**
	 * Whether the environment meets minimum requirements.
	 *
	 */
	public static function passes(): bool {
		if ( version_compare( PHP_VERSION, self::MIN_PHP, '<' ) ) {
			return false;
		}

		global $wp_version;

		if ( isset( $wp_version ) && version_compare( $wp_version, self::MIN_WP, '<' ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Whether LearnDash LMS is active.
	 */
	public static function is_learndash_active(): bool {
		return defined( 'LEARNDASH_VERSION' ) || class_exists( 'SFWD_LMS' );
	}

	/**
	 * Renders admin notice when requirements fail.
	 */
	public static function render_admin_notice(): void {
		$messages = array();

		if ( version_compare( PHP_VERSION, self::MIN_PHP, '<' ) ) {
			$messages[] = sprintf(
				/* translators: %s: minimum PHP version */
				esc_html__( 'Tucursillo Academic System requires PHP %s or higher.', Constants::TEXT_DOMAIN ),
				esc_html( self::MIN_PHP )
			);
		}

		if ( ! self::is_learndash_active() ) {
			$messages[] = esc_html__(
				'Tucursillo Academic System requires LearnDash LMS to be installed and active.',
				Constants::TEXT_DOMAIN
			);
		}

		foreach ( $messages as $message ) {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html( $message )
			);
		}
	}

	/**
	 * Renders a warning when LearnDash is not active (plugin runs in degraded mode).
	 */
	public static function render_learndash_notice(): void {
		if ( self::is_learndash_active() ) {
			return;
		}

		printf(
			'<div class="notice notice-warning"><p>%s</p></div>',
			esc_html__(
				'LearnDash LMS is not active. Lesson publishing and course integration are disabled until LearnDash is installed.',
				Constants::TEXT_DOMAIN
			)
		);
	}
}

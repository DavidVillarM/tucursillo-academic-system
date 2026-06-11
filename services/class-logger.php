<?php
/**
 * Centralized error logging.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Logs critical plugin errors via error_log when WP_DEBUG_LOG is enabled.
 */
final class Logger {

	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * @param array<string, mixed> $context Additional context.
	 */
	public function error( string $message, array $context = array() ): void {
		if ( ! ( defined( 'WP_DEBUG' ) && WP_DEBUG ) ) {
			return;
		}

		$payload = array(
			'plugin'  => 'tucursillo-academic-system',
			'message' => $message,
			'context' => $context,
		);

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( '[TAS] ' . wp_json_encode( $payload ) );
	}
}

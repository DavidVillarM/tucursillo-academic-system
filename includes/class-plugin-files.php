<?php
/**
 * Verifies plugin file manifest (detects incomplete FTP uploads).
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists every file required for a healthy install.
 */
final class Plugin_Files {

	/**
	 * @return list<string> Paths relative to plugin root.
	 */
	public static function required_files(): array {
		return array(
			'tucursillo-academic-system.php',
			'includes/polyfills.php',
			'includes/constants.php',
			'includes/class-autoloader.php',
			'includes/class-plugin.php',
			'includes/class-requirements.php',
			'includes/class-capabilities.php',
			'includes/class-page-installer.php',
			'admin/class-admin.php',
			'admin/class-admin-menu.php',
			'admin/class-admin-assets.php',
			'admin/views/dashboard.php',
			'api/class-lesson-ajax-handler.php',
			'api/class-settings-ajax-handler.php',
			'api/class-rest-bootstrap.php',
			'api/class-rest-controller.php',
			'services/class-lesson-publisher.php',
			'services/class-logger.php',
			'services/ai/class-content-improvement-service.php',
			'services/ai/class-prompt-registry.php',
			'services/learndash/class-learndash-service.php',
			'services/learndash/class-course-section-manager.php',
			'services/media/class-video-link-validator.php',
			'services/media/class-video-embed-builder.php',
			'frontend/class-frontend-portal.php',
			'frontend/class-frontend-assets.php',
			'templates/portal/upload-panel.php',
			'templates/class-template-engine.php',
			'assets/js/admin.js',
			'assets/css/portal.css',
		);
	}

	/**
	 * @return list<string> Missing relative paths.
	 */
	public static function missing_files(): array {
		$missing = array();

		foreach ( self::required_files() as $relative ) {
			if ( ! is_readable( \TAS_PLUGIN_DIR . $relative ) ) {
				$missing[] = $relative;
			}
		}

		return $missing;
	}

	public static function is_complete(): bool {
		return empty( self::missing_files() );
	}
}

<?php
/**
 * Plugin Name:       Tucursillo Academic System
 * Plugin URI:        https://tucursillo.com
 * Description:       Automates academic lesson creation, uploads, and AI-assisted educational content for LearnDash LMS.
 * Version:           0.2.6
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Tucursillo
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tucursillo-academic-system
 * Domain Path:       /languages
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TAS_VERSION', '0.2.6' );
define( 'TAS_PLUGIN_FILE', __FILE__ );
define( 'TAS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TAS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'TAS_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once TAS_PLUGIN_DIR . 'includes/polyfills.php';
require_once TAS_PLUGIN_DIR . 'includes/constants.php';
require_once TAS_PLUGIN_DIR . 'includes/class-autoloader.php';

Tucursillo\AcademicSystem\Includes\Autoloader::register();

/**
 * Verifies critical plugin files exist (incomplete uploads cause fatal errors).
 */
function tas_plugin_files_complete(): bool {
	if ( ! class_exists( 'Tucursillo\AcademicSystem\Includes\Plugin_Files' ) ) {
		$manifest = \TAS_PLUGIN_DIR . 'includes/class-plugin-files.php';
		if ( is_readable( $manifest ) ) {
			require_once $manifest;
		}
	}

	if ( class_exists( 'Tucursillo\AcademicSystem\Includes\Plugin_Files' ) ) {
		return Tucursillo\AcademicSystem\Includes\Plugin_Files::is_complete();
	}

	return is_readable( \TAS_PLUGIN_DIR . 'includes/class-plugin.php' );
}

/**
 * Logs fatal errors that originate inside this plugin.
 */
function tas_register_fatal_logger(): void {
	register_shutdown_function(
		static function (): void {
			$error = error_get_last();
			if ( ! is_array( $error ) ) {
				return;
			}

			$fatal_types = array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR );
			if ( ! in_array( $error['type'], $fatal_types, true ) ) {
				return;
			}

			$file = (string) ( $error['file'] ?? '' );
			if ( false === strpos( $file, 'tucursillo-academic-system' ) ) {
				return;
			}

			error_log(
				'[Tucursillo Academic FATAL] ' . ( $error['message'] ?? '' ) . ' in ' . $file . ':' . ( $error['line'] ?? 0 )
			);
		}
	);
}

tas_register_fatal_logger();

register_activation_hook( __FILE__, array( 'Tucursillo\AcademicSystem\Includes\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Tucursillo\AcademicSystem\Includes\Deactivator', 'deactivate' ) );

/**
 * Returns the main plugin instance.
 *
 * @return Tucursillo\AcademicSystem\Includes\Plugin
 */
function tas_plugin(): Tucursillo\AcademicSystem\Includes\Plugin {
	return Tucursillo\AcademicSystem\Includes\Plugin::instance();
}

/**
 * Includes a plugin template using the global TAS_PLUGIN_DIR (safe from any namespace).
 *
 * @param string $relative_path Path relative to plugin root, e.g. templates/portal/upload-panel.php.
 */
function tas_include_template( string $relative_path ): void {
	$path = \TAS_PLUGIN_DIR . ltrim( $relative_path, '/' );

	if ( ! is_readable( $path ) ) {
		return;
	}

	// phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingVariable
	include $path;
}

add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! tas_plugin_files_complete() ) {
			add_action(
				'admin_notices',
				static function (): void {
					$missing = array();
					if ( class_exists( 'Tucursillo\AcademicSystem\Includes\Plugin_Files' ) ) {
						$missing = Tucursillo\AcademicSystem\Includes\Plugin_Files::missing_files();
					}
					echo '<div class="notice notice-error"><p><strong>Tucursillo Academic:</strong> ';
					echo esc_html__( 'Instalación incompleta. Volvé a subir TODA la carpeta del plugin.', 'tucursillo-academic-system' );
					if ( ! empty( $missing ) ) {
						echo '</p><p><code>' . esc_html( implode( ', ', array_slice( $missing, 0, 8 ) ) ) . '</code>';
						if ( count( $missing ) > 8 ) {
							echo ' …';
						}
					}
					echo '</p></div>';
				}
			);
			return;
		}

		if ( ! class_exists( 'Tucursillo\AcademicSystem\Includes\Plugin' ) ) {
			return;
		}

		try {
			tas_plugin()->init();
		} catch ( \Throwable $exception ) {
			if ( is_admin() ) {
				add_action(
					'admin_notices',
					static function () use ( $exception ): void {
						printf(
							'<div class="notice notice-error"><p><strong>Tucursillo Academic:</strong> %s</p></div>',
							esc_html( $exception->getMessage() )
						);
					}
				);
			}
		}
	},
	10
);

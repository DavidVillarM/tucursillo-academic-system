<?php
/**
 * Plugin activation routines.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs on plugin activation: capabilities, options, version stamp.
 */
final class Activator {

	/**
	 * Activation entry point.
	 */
	public static function activate(): void {
		if ( ! Requirements::passes() ) {
			deactivate_plugins( \TAS_PLUGIN_BASENAME );
			wp_die(
				esc_html__( 'Tucursillo Academic System requires PHP 7.4+ and WordPress 6.0+.', Constants::TEXT_DOMAIN ),
				esc_html__( 'Plugin Activation Error', Constants::TEXT_DOMAIN ),
				array( 'back_link' => true )
			);
		}

		Capabilities::register();
		Page_Installer::install();

		update_option( 'tas_institution_name', get_option( 'tas_institution_name', 'Tucursillo' ) );
		update_option( 'tas_version', \TAS_VERSION );
		update_option( 'tas_installed_at', time() );

		flush_rewrite_rules();
	}
}

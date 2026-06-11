<?php
/**
 * Uninstall handler — removes plugin options only (never deletes LearnDash content).
 *
 * @package TucursilloAcademicSystem
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'tas_version' );
delete_option( 'tas_installed_at' );
delete_option( 'tas_openai_api_key' );

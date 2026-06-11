<?php
/**
 * Custom capabilities (assign via WordPress role tools).
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defines plugin capabilities. Only administrators receive them on activation;
 * assign upload_academic_materials to other roles using WordPress.
 */
final class Capabilities {

	/**
	 * Registers capability keys on the administrator role (idempotent).
	 */
	public static function register(): void {
		$admin = get_role( 'administrator' );

		if ( $admin ) {
			$admin->add_cap( Constants::CAP_MANAGE );
			$admin->add_cap( Constants::CAP_UPLOAD );
		}
	}

	/**
	 * Whether the current user can manage the academic system.
	 */
	public static function current_user_can_manage(): bool {
		return current_user_can( Constants::CAP_MANAGE );
	}

	/**
	 * Whether the current user can upload academic materials.
	 */
	public static function current_user_can_upload(): bool {
		return current_user_can( Constants::CAP_UPLOAD );
	}
}

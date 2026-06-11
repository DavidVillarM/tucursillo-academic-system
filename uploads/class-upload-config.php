<?php
/**
 * Upload configuration helpers.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Uploads;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exposes filterable upload limits and allowed types.
 */
final class Upload_Config {

	/**
	 * Returns max upload size in bytes.
	 */
	public static function max_bytes(): int {
		return (int) apply_filters( 'tas_max_upload_bytes', 104857600 );
	}
}

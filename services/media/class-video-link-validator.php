<?php
/**
 * Validates external video URLs (Vimeo, Google Drive).
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\Media;

use Tucursillo\AcademicSystem\Includes\Constants;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ensures video links come from allowed providers.
 */
final class Video_Link_Validator {

	public const PROVIDER_VIMEO = 'vimeo';
	public const PROVIDER_DRIVE = 'drive';

	/**
	 * @return array{provider: string, url: string}|WP_Error
	 */
	public function validate( string $url ) {
		$url = esc_url_raw( trim( $url ) );

		if ( '' === $url ) {
			return new WP_Error(
				'tas_empty_video_url',
				__( 'Ingresá un enlace de video.', Constants::TEXT_DOMAIN )
			);
		}

		if ( ! wp_http_validate_url( $url ) ) {
			return new WP_Error(
				'tas_invalid_video_url',
				__( 'El enlace de video no es válido.', Constants::TEXT_DOMAIN )
			);
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );
		$host = is_string( $host ) ? strtolower( $host ) : '';

		if ( str_contains( $host, 'vimeo.com' ) ) {
			return array(
				'provider' => self::PROVIDER_VIMEO,
				'url'      => $url,
			);
		}

		if ( str_contains( $host, 'drive.google.com' ) || str_contains( $host, 'docs.google.com' ) ) {
			return array(
				'provider' => self::PROVIDER_DRIVE,
				'url'      => $url,
			);
		}

		return new WP_Error(
			'tas_unsupported_video_provider',
			__( 'Solo se permiten enlaces de Vimeo o Google Drive.', Constants::TEXT_DOMAIN )
		);
	}
}

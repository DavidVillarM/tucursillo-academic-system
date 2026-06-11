<?php
/**
 * Upload validation (MIME, size, extension).
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Uploads;

use Tucursillo\AcademicSystem\Includes\Constants;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates uploads before they reach the Media Library.
 */
final class Upload_Validator {

	/**
	 * Default max upload size in bytes (100 MB). Filterable.
	 */
	private const DEFAULT_MAX_BYTES = 104857600;

	/**
	 * @param array<string, mixed> $file               $_FILES-style array.
	 * @param bool                 $require_uploaded   Require PHP uploaded file flag (HTTP only).
	 * @return true|WP_Error
	 */
	public function validate( array $file, bool $require_uploaded = true ) {
		if ( empty( $file['tmp_name'] ) || ! is_readable( (string) $file['tmp_name'] ) ) {
			return new WP_Error(
				'tas_invalid_upload',
				__( 'Invalid upload.', Constants::TEXT_DOMAIN )
			);
		}

		if ( $require_uploaded && ! is_uploaded_file( (string) $file['tmp_name'] ) ) {
			return new WP_Error(
				'tas_invalid_upload',
				__( 'Invalid upload.', Constants::TEXT_DOMAIN )
			);
		}

		$max_bytes = (int) apply_filters( 'tas_max_upload_bytes', self::DEFAULT_MAX_BYTES );
		$size      = isset( $file['size'] ) ? (int) $file['size'] : 0;

		if ( $size > $max_bytes ) {
			return new WP_Error(
				'tas_file_too_large',
				__( 'File exceeds the maximum allowed size.', Constants::TEXT_DOMAIN )
			);
		}

		$filename  = isset( $file['name'] ) ? sanitize_file_name( (string) $file['name'] ) : '';
		$extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );

		if ( ! in_array( $extension, Constants::ALLOWED_EXTENSIONS, true ) ) {
			return new WP_Error(
				'tas_invalid_extension',
				__( 'File type is not allowed.', Constants::TEXT_DOMAIN )
			);
		}

		$mime = $this->detect_mime( $file['tmp_name'], $filename );

		if ( ! $this->is_allowed_mime( $mime, $extension ) ) {
			return new WP_Error(
				'tas_invalid_mime',
				__( 'MIME type is not allowed.', Constants::TEXT_DOMAIN )
			);
		}

		return true;
	}

	/**
	 * @param string $tmp_path Temporary file path.
	 * @param string $filename Original filename.
	 */
	private function detect_mime( string $tmp_path, string $filename ): string {
		$filetype = wp_check_filetype( $filename );
		$mime     = $filetype['type'] ?? '';

		if ( '' === $mime && function_exists( 'mime_content_type' ) ) {
			$detected = mime_content_type( $tmp_path );
			$mime     = is_string( $detected ) ? $detected : '';
		}

		return $mime;
	}

	/**
	 * @param string $mime      Detected MIME.
	 * @param string $extension File extension.
	 */
	private function is_allowed_mime( string $mime, string $extension ): bool {
		$map = array(
			'mp4'  => array( 'video/mp4' ),
			'mov'  => array( 'video/quicktime', 'video/mp4' ),
			'pdf'  => array( 'application/pdf' ),
			'docx' => array( 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' ),
			'pptx' => array( 'application/vnd.openxmlformats-officedocument.presentationml.presentation' ),
			'zip'  => array( 'application/zip', 'application/x-zip-compressed' ),
			'jpg'  => array( 'image/jpeg' ),
			'jpeg' => array( 'image/jpeg' ),
			'png'  => array( 'image/png' ),
		);

		if ( ! isset( $map[ $extension ] ) ) {
			return false;
		}

		if ( '' === $mime || 'application/octet-stream' === $mime ) {
			return true;
		}

		return in_array( $mime, $map[ $extension ], true );
	}
}

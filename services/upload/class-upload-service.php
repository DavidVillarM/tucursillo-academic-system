<?php
/**
 * Upload service — Media Library integration.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\Upload;

use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\Logger;
use Tucursillo\AcademicSystem\Uploads\Upload_Validator;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles secure uploads through the WordPress Media Library.
 */
final class Upload_Service {

	private Upload_Validator $validator;

	public function __construct() {
		$this->validator = new Upload_Validator();
	}

	/**
	 * Validates an uploaded file array from $_FILES / REST.
	 *
	 * @param array<string, mixed> $file             File array.
	 * @param bool                 $require_uploaded Require HTTP upload flag.
	 * @return true|WP_Error
	 */
	public function validate_file( array $file, bool $require_uploaded = true ) {
		return $this->validator->validate( $file, $require_uploaded );
	}

	/**
	 * Stores file in Media Library and persists metadata.
	 *
	 * @param array<string, mixed> $file    File array.
	 * @param int                  $user_id Uploader user ID.
	 * @param array<string, mixed> $meta    Extra metadata (course_id, lesson_id, etc.).
	 * @return int|WP_Error Attachment ID or error.
	 */
	public function store_in_media_library( array $file, int $user_id, array $meta = array() ) {
		$validation = $this->validate_file( $file, false );

		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$upload = wp_handle_upload( $file, array( 'test_form' => false ) );

		if ( isset( $upload['error'] ) ) {
			Logger::instance()->error( 'Upload failed', array( 'error' => $upload['error'] ) );
			return new WP_Error( 'tas_upload_failed', $upload['error'] );
		}

		$attachment = array(
			'post_mime_type' => $upload['type'],
			'post_title'     => sanitize_file_name( wp_basename( $upload['file'] ) ),
			'post_content'   => '',
			'post_status'    => 'inherit',
			'post_author'    => $user_id,
		);

		$attachment_id = wp_insert_attachment( $attachment, $upload['file'] );

		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		$attach_data = wp_generate_attachment_metadata( $attachment_id, $upload['file'] );
		wp_update_attachment_metadata( $attachment_id, $attach_data );

		update_post_meta( $attachment_id, Constants::META_TEACHER_ID, $user_id );

		if ( isset( $meta['course_id'] ) ) {
			update_post_meta( $attachment_id, Constants::META_COURSE_ID, absint( $meta['course_id'] ) );
		}

		if ( isset( $meta['lesson_id'] ) ) {
			update_post_meta( $attachment_id, Constants::META_LESSON_ID, absint( $meta['lesson_id'] ) );
		}

		update_post_meta( $attachment_id, Constants::META_FILE_TYPE, sanitize_text_field( (string) $upload['type'] ) );
		update_post_meta( $attachment_id, Constants::META_FILE_SIZE, isset( $file['size'] ) ? absint( $file['size'] ) : 0 );
		update_post_meta( $attachment_id, Constants::META_UPLOAD_STATUS, Constants::JOB_STATUS_COMPLETED );

		return $attachment_id;
	}

	/**
	 * Stores a staged temp file (not from $_FILES) into the Media Library.
	 *
	 * Uses wp_upload_bits to avoid wp_handle_upload restrictions on temp paths.
	 *
	 * @param array<string, mixed> $file    File array (name, type, tmp_name, size).
	 * @param int                  $user_id Uploader user ID.
	 * @param array<string, mixed> $meta    Extra metadata.
	 * @return int|WP_Error Attachment ID or error.
	 */
	public function store_staged_file_in_media_library( array $file, int $user_id, array $meta = array() ) {
		$validation = $this->validate_file( $file, false );

		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$filename = sanitize_file_name( (string) ( $file['name'] ?? 'upload.bin' ) );
		$tmp_path = (string) ( $file['tmp_name'] ?? '' );

		if ( '' === $tmp_path || ! is_readable( $tmp_path ) ) {
			return new WP_Error(
				'tas_invalid_upload',
				__( 'Archivo temporal no disponible.', Constants::TEXT_DOMAIN )
			);
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$contents = file_get_contents( $tmp_path );

		if ( false === $contents ) {
			return new WP_Error(
				'tas_read_failed',
				__( 'No se pudo leer el archivo temporal.', Constants::TEXT_DOMAIN )
			);
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$filetype = wp_check_filetype( $filename );
		$mime     = $filetype['type'] ?: (string) ( $file['type'] ?? 'application/octet-stream' );

		$upload = wp_upload_bits( $filename, null, $contents );

		if ( ! empty( $upload['error'] ) ) {
			Logger::instance()->error( 'wp_upload_bits failed', array( 'error' => $upload['error'] ) );
			return new WP_Error( 'tas_upload_failed', $upload['error'] );
		}

		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => $mime,
				'post_title'     => pathinfo( $filename, PATHINFO_FILENAME ),
				'post_content'   => '',
				'post_status'    => 'inherit',
				'post_author'    => $user_id,
			),
			$upload['file']
		);

		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		$attach_data = wp_generate_attachment_metadata( (int) $attachment_id, $upload['file'] );
		wp_update_attachment_metadata( (int) $attachment_id, $attach_data );

		update_post_meta( (int) $attachment_id, Constants::META_TEACHER_ID, $user_id );

		if ( isset( $meta['course_id'] ) ) {
			update_post_meta( (int) $attachment_id, Constants::META_COURSE_ID, absint( $meta['course_id'] ) );
		}

		update_post_meta( (int) $attachment_id, Constants::META_FILE_TYPE, sanitize_text_field( $mime ) );
		update_post_meta( (int) $attachment_id, Constants::META_FILE_SIZE, absint( $file['size'] ?? strlen( $contents ) ) );
		update_post_meta( (int) $attachment_id, Constants::META_UPLOAD_STATUS, Constants::JOB_STATUS_COMPLETED );

		return (int) $attachment_id;
	}
}

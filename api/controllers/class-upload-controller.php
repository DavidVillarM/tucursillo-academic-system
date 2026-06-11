<?php
/**
 * Upload REST controller.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Api\Controllers;

use Tucursillo\AcademicSystem\Api\Rest_Controller;
use Tucursillo\AcademicSystem\Background_Jobs\Job_Queue;
use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\Upload\Upload_Service;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Accepts upload requests and queues background processing (never synchronous for heavy files).
 */
final class Upload_Controller extends Rest_Controller {

	private Upload_Service $upload_service;

	private Job_Queue $job_queue;

	public function __construct() {
		$this->upload_service = new Upload_Service();
		$this->job_queue      = new Job_Queue();
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/uploads',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create_upload' ),
				'permission_callback' => array( $this, 'check_upload_permission' ),
				'args'                => $this->get_create_args(),
			)
		);
	}

	/**
	 * Request argument schema.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function get_create_args(): array {
		return array(
			'course_id'    => array(
				'required'          => true,
				'type'              => 'integer',
				'sanitize_callback' => 'absint',
			),
			'lesson_title' => array(
				'required'          => true,
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
			),
		);
	}

	/**
	 * Queues an upload job after validating the incoming file.
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public function create_upload( WP_REST_Request $request ): WP_REST_Response {
		$files = $request->get_file_params();

		if ( empty( $files['file'] ) || ! is_array( $files['file'] ) ) {
			return $this->error(
				__( 'No file was uploaded.', Constants::TEXT_DOMAIN ),
				400
			);
		}

		$validation = $this->upload_service->validate_file( $files['file'] );

		if ( is_wp_error( $validation ) ) {
			return $this->error( $validation->get_error_message(), 400 );
		}

		$temp_path = $this->stage_uploaded_file( $files['file'] );

		if ( is_wp_error( $temp_path ) ) {
			return $this->error( $temp_path->get_error_message(), 500 );
		}

		$job_id = $this->job_queue->enqueue(
			'tas_process_upload',
			array(
				'course_id'    => (int) $request->get_param( 'course_id' ),
				'lesson_title' => (string) $request->get_param( 'lesson_title' ),
				'temp_path'    => $temp_path,
				'file_name'    => sanitize_file_name( (string) $files['file']['name'] ),
				'file_type'    => sanitize_text_field( (string) ( $files['file']['type'] ?? '' ) ),
				'file_size'    => absint( $files['file']['size'] ?? 0 ),
				'user_id'      => get_current_user_id(),
			)
		);

		if ( function_exists( 'spawn_cron' ) ) {
			spawn_cron();
		}

		return $this->success(
			array(
				'job_id'  => $job_id,
				'status'  => Constants::JOB_STATUS_PENDING,
				'message' => __( 'Upload queued for background processing.', Constants::TEXT_DOMAIN ),
			),
			202
		);
	}

	/**
	 * Copies upload to a persistent temp path for background processing.
	 *
	 * @param array<string, mixed> $file File array.
	 * @return string|\WP_Error
	 */
	private function stage_uploaded_file( array $file ) {
		$temp_path = wp_tempnam( (string) ( $file['name'] ?? 'upload' ) );

		if ( ! $temp_path ) {
			return new WP_Error(
				'tas_temp_failed',
				__( 'Could not stage upload for processing.', Constants::TEXT_DOMAIN )
			);
		}

		if ( ! copy( (string) $file['tmp_name'], $temp_path ) ) {
			return new WP_Error(
				'tas_copy_failed',
				__( 'Could not copy upload for processing.', Constants::TEXT_DOMAIN )
			);
		}

		return $temp_path;
	}
}

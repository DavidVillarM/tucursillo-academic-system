<?php
/**
 * Processes queued uploads in the background.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Background_Jobs\Handlers;

use Tucursillo\AcademicSystem\Background_Jobs\Job_Queue;
use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\LearnDash\LearnDash_Service;
use Tucursillo\AcademicSystem\Services\Logger;
use Tucursillo\AcademicSystem\Services\Upload\Upload_Service;
use Tucursillo\AcademicSystem\Templates\Template_Engine;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Upload → Media Library → Template → LearnDash lesson (async).
 */
final class Process_Upload_Job_Handler {

	/**
	 * @param string $job_id Job identifier.
	 */
	public function handle( string $job_id ): void {
		$queue = new Job_Queue();
		$job   = $queue->get_job( $job_id );

		if ( null === $job || ! isset( $job['payload'] ) || ! is_array( $job['payload'] ) ) {
			return;
		}

		$job['status'] = Constants::JOB_STATUS_PROCESSING;
		$queue->update_job( $job_id, $job );

		$payload   = $job['payload'];
		$temp_path = isset( $payload['temp_path'] ) ? (string) $payload['temp_path'] : '';

		if ( '' === $temp_path || ! is_readable( $temp_path ) ) {
			$this->fail( $queue, $job_id, $job, 'Missing staged file in job payload.' );
			return;
		}

		$file = array(
			'name'     => (string) ( $payload['file_name'] ?? basename( $temp_path ) ),
			'type'     => (string) ( $payload['file_type'] ?? '' ),
			'size'     => (int) ( $payload['file_size'] ?? filesize( $temp_path ) ),
			'tmp_name' => $temp_path,
		);

		$upload_service = new Upload_Service();
		$attachment_id  = $upload_service->store_in_media_library(
			$file,
			(int) ( $payload['user_id'] ?? 0 ),
			array(
				'course_id' => (int) ( $payload['course_id'] ?? 0 ),
			)
		);

		if ( is_wp_error( $attachment_id ) ) {
			$this->fail( $queue, $job_id, $job, $attachment_id->get_error_message() );
			return;
		}

		$engine  = new Template_Engine();
		$is_video = isset( $file['type'] ) && is_string( $file['type'] ) && str_starts_with( $file['type'], 'video/' );
		$content = $engine->render(
			$is_video ? Template_Engine::TYPE_VIDEO : Template_Engine::TYPE_NO_VIDEO,
			array(
				'nombre de la leccion' => (string) ( $payload['lesson_title'] ?? '' ),
				'materiales'           => '',
			)
		);

		$learndash = new LearnDash_Service();
		$lesson_id = $learndash->create_lesson(
			array(
				'title'     => (string) ( $payload['lesson_title'] ?? '' ),
				'content'   => $content,
				'course_id' => (int) ( $payload['course_id'] ?? 0 ),
				'author_id' => (int) ( $payload['user_id'] ?? 0 ),
			)
		);

		if ( is_wp_error( $lesson_id ) ) {
			$this->fail( $queue, $job_id, $job, $lesson_id->get_error_message() );
			return;
		}

		$learndash->attach_material_to_lesson( (int) $lesson_id, (int) $attachment_id );

		$job['status']  = Constants::JOB_STATUS_COMPLETED;
		$job['result']  = array(
			'attachment_id' => (int) $attachment_id,
			'lesson_id'     => (int) $lesson_id,
		);
		$queue->update_job( $job_id, $job );

		if ( is_readable( $temp_path ) ) {
			wp_delete_file( $temp_path );
		}

		/**
		 * Schedule downstream AI jobs (Phase 2) without blocking this handler.
		 */
		if ( $is_video ) {
			$queue->enqueue(
				'tas_transcribe_media',
				array(
					'attachment_id' => (int) $attachment_id,
					'lesson_id'     => (int) $lesson_id,
				)
			);
		}
	}

	/**
	 * @param array<string, mixed> $job Job data.
	 */
	private function fail( Job_Queue $queue, string $job_id, array $job, string $message ): void {
		Logger::instance()->error( $message, array( 'job_id' => $job_id ) );
		$job['status'] = Constants::JOB_STATUS_FAILED;
		$job['error']  = $message;
		$queue->update_job( $job_id, $job );
	}
}

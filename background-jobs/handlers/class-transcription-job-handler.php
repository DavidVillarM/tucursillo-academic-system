<?php
/**
 * Transcription background job handler.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Background_Jobs\Handlers;

use Tucursillo\AcademicSystem\Background_Jobs\Job_Queue;
use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\AI\AI_Service;
use Tucursillo\AcademicSystem\Services\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs Whisper transcription asynchronously (Phase 2 stub).
 */
final class Transcription_Job_Handler {

	/**
	 * @param string $job_id Job identifier.
	 */
	public function handle( string $job_id ): void {
		$queue = new Job_Queue();
		$job   = $queue->get_job( $job_id );

		if ( null === $job || ! isset( $job['payload']['attachment_id'] ) ) {
			return;
		}

		$attachment_id = (int) $job['payload']['attachment_id'];
		$file_path     = get_attached_file( $attachment_id );

		if ( ! is_string( $file_path ) || '' === $file_path ) {
			Logger::instance()->error( 'Transcription: file not found', array( 'attachment_id' => $attachment_id ) );
			return;
		}

		$ai = new AI_Service();
		$transcription = $ai->transcribe_media( $file_path );

		if ( is_wp_error( $transcription ) ) {
			Logger::instance()->error( $transcription->get_error_message(), array( 'job_id' => $job_id ) );
			return;
		}

		$lesson_id = (int) ( $job['payload']['lesson_id'] ?? 0 );

		if ( $lesson_id > 0 ) {
			update_post_meta( $lesson_id, Constants::META_TRANSCRIPTION, sanitize_textarea_field( $transcription ) );
		}

		$queue->enqueue(
			'tas_generate_ai_summary',
			array(
				'lesson_id'     => $lesson_id,
				'transcription' => $transcription,
			)
		);
	}
}

<?php
/**
 * AI summary background job handler.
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
 * Generates AI summary metadata for human review (never auto-publishes).
 */
final class AI_Summary_Job_Handler {

	/**
	 * @param string $job_id Job identifier.
	 */
	public function handle( string $job_id ): void {
		$queue = new Job_Queue();
		$job   = $queue->get_job( $job_id );

		if ( null === $job || ! isset( $job['payload'] ) || ! is_array( $job['payload'] ) ) {
			return;
		}

		$lesson_id     = (int) ( $job['payload']['lesson_id'] ?? 0 );
		$transcription = (string) ( $job['payload']['transcription'] ?? '' );

		if ( $lesson_id <= 0 || '' === $transcription ) {
			return;
		}

		$ai      = new AI_Service();
		$summary = $ai->generate_lesson_summary(
			$transcription,
			array(
				'lesson_title' => get_the_title( $lesson_id ),
			)
		);

		if ( is_wp_error( $summary ) ) {
			Logger::instance()->error( $summary->get_error_message(), array( 'lesson_id' => $lesson_id ) );
			return;
		}

		update_post_meta( $lesson_id, Constants::META_AI_SUMMARY, wp_json_encode( $summary ) );
		update_post_meta( $lesson_id, Constants::META_UPLOAD_STATUS, Constants::JOB_STATUS_PENDING );
	}
}

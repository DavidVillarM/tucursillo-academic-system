<?php
/**
 * Background job queue (WP-Cron; Action Scheduler compatible).
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Background_Jobs;

use Tucursillo\AcademicSystem\Background_Jobs\Handlers\AI_Summary_Job_Handler;
use Tucursillo\AcademicSystem\Background_Jobs\Handlers\Process_Upload_Job_Handler;
use Tucursillo\AcademicSystem\Background_Jobs\Handlers\Transcription_Job_Handler;
use Tucursillo\AcademicSystem\Includes\Constants;
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Queues heavy work (uploads, AI, transcription) for async processing.
 */
final class Job_Queue {

	/**
	 * @param array<string, mixed> $payload Job data.
	 * @return string Job ID.
	 */
	public function enqueue( string $hook, array $payload ): string {
		$job_id = 'tas_' . wp_unique_id();

		$stored = array(
			'id'      => $job_id,
			'hook'    => $hook,
			'payload' => $payload,
			'status'  => Constants::JOB_STATUS_PENDING,
			'created' => time(),
		);

		set_transient( $this->transient_key( $job_id ), $stored, DAY_IN_SECONDS );

		wp_schedule_single_event( time() + 1, $hook, array( $job_id ) );

		return $job_id;
	}

	/**
	 * Registers cron/action handlers.
	 */
	public function register_hooks(): void {
		add_action( 'tas_process_upload', array( $this, 'handle_process_upload' ), 10, 1 );
		add_action( 'tas_transcribe_media', array( $this, 'handle_transcribe_media' ), 10, 1 );
		add_action( 'tas_generate_ai_summary', array( $this, 'handle_generate_ai_summary' ), 10, 1 );
	}

	/**
	 * @param string $job_id Job identifier.
	 */
	public function handle_process_upload( string $job_id ): void {
		( new Process_Upload_Job_Handler() )->handle( $job_id );
	}

	/**
	 * @param string $job_id Job identifier.
	 */
	public function handle_transcribe_media( string $job_id ): void {
		( new Transcription_Job_Handler() )->handle( $job_id );
	}

	/**
	 * @param string $job_id Job identifier.
	 */
	public function handle_generate_ai_summary( string $job_id ): void {
		( new AI_Summary_Job_Handler() )->handle( $job_id );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function get_job( string $job_id ): ?array {
		$job = get_transient( $this->transient_key( $job_id ) );

		return is_array( $job ) ? $job : null;
	}

	/**
	 * @param array<string, mixed> $data Updated job data.
	 */
	public function update_job( string $job_id, array $data ): void {
		set_transient( $this->transient_key( $job_id ), $data, DAY_IN_SECONDS );
	}

	private function transient_key( string $job_id ): string {
		return 'tas_job_' . $job_id;
	}
}

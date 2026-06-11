<?php
/**
 * AI provider contract.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\AI;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstraction for AI providers (OpenAI, future providers).
 */
interface AI_Provider_Interface {

	/**
	 * Generates a lesson summary from transcription text.
	 *
	 * @param string $transcription Raw transcription.
	 * @param array<string, mixed> $context Optional context (title, subject, etc.).
	 * @return array<string, mixed>|WP_Error Summary payload.
	 */
	public function generate_summary( string $transcription, array $context = array() );

	/**
	 * Transcribes audio/video via Whisper or equivalent.
	 *
	 * @param string $file_path Absolute path to media file.
	 * @return string|WP_Error Transcription text.
	 */
	public function transcribe( string $file_path );
}

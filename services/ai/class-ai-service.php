<?php
/**
 * AI orchestration service.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\AI;

use Tucursillo\AcademicSystem\Services\AI\Providers\OpenAI_Provider;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Coordinates AI tasks. AI assists only — never decides academic structure.
 */
final class AI_Service {

	private AI_Provider_Interface $provider;

	private Prompt_Registry $prompts;

	public function __construct( ?AI_Provider_Interface $provider = null ) {
		$this->provider = $provider ?? new OpenAI_Provider();
		$this->prompts  = new Prompt_Registry();
	}

	/**
	 * @param array<string, mixed> $context Context for summary generation.
	 * @return array<string, mixed>|WP_Error
	 */
	public function generate_lesson_summary( string $transcription, array $context = array() ) {
		$placeholders = array(
			'lesson_title'  => (string) ( $context['lesson_title'] ?? '' ),
			'subject'       => (string) ( $context['subject'] ?? '' ),
			'transcription' => $transcription,
		);

		$prompt = $this->prompts->lesson_summary( $placeholders );

		return $this->provider->generate_summary( $prompt, $context );
	}

	/**
	 * @return string|WP_Error
	 */
	public function transcribe_media( string $file_path ) {
		return $this->provider->transcribe( $file_path );
	}
}

<?php
/**
 * OpenAI provider stub (Whisper + GPT).
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\AI\Providers;

use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\AI\AI_Provider_Interface;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * OpenAI integration placeholder. API key must be stored in wp_options, never exposed to client.
 */
final class OpenAI_Provider implements AI_Provider_Interface {

	/**
	 * {@inheritDoc}
	 */
	public function generate_summary( string $transcription, array $context = array() ) {
		$api_key = $this->get_api_key();

		if ( '' === $api_key ) {
			return new WP_Error(
				'tas_openai_missing_key',
				__( 'OpenAI API key is not configured.', Constants::TEXT_DOMAIN )
			);
		}

		/**
		 * Filter hook for external OpenAI summary implementation (Phase 2).
		 *
		 * @param array|null $result    Default null (not implemented).
		 * @param string     $transcription Prompt or transcription text.
		 * @param array      $context   Context array.
		 */
		$result = apply_filters( 'tas_openai_generate_summary', null, $transcription, $context );

		if ( null === $result ) {
			return new WP_Error(
				'tas_openai_not_implemented',
				__( 'OpenAI summary generation is not yet implemented.', Constants::TEXT_DOMAIN )
			);
		}

		return is_array( $result ) ? $result : array( 'summary' => (string) $result );
	}

	/**
	 * {@inheritDoc}
	 */
	public function transcribe( string $file_path ) {
		$api_key = $this->get_api_key();

		if ( '' === $api_key ) {
			return new WP_Error(
				'tas_openai_missing_key',
				__( 'OpenAI API key is not configured.', Constants::TEXT_DOMAIN )
			);
		}

		/** @var string|null $result */
		$result = apply_filters( 'tas_openai_transcribe', null, $file_path );

		if ( null === $result ) {
			return new WP_Error(
				'tas_whisper_not_implemented',
				__( 'Whisper transcription is not yet implemented.', Constants::TEXT_DOMAIN )
			);
		}

		return $result;
	}

	/**
	 * Retrieves API key from encrypted option (never localize to frontend).
	 */
	private function get_api_key(): string {
		$key = get_option( 'tas_openai_api_key', '' );

		return is_string( $key ) ? $key : '';
	}
}

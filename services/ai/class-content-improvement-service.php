<?php
/**
 * AI-assisted lesson description improvement.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\AI;

use Tucursillo\AcademicSystem\Includes\Constants;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Improves or completes lesson descriptions via OpenAI (filterable).
 */
final class Content_Improvement_Service {

	public const MODE_IMPROVE  = 'improve';
	public const MODE_COMPLETE = 'complete';

	/**
	 * @param string               $content Current description text.
	 * @param string               $mode    improve|complete.
	 * @param array<string, mixed> $context lesson_title, course_title, etc.
	 * @return string|WP_Error
	 */
	public function process( string $content, string $mode, array $context = array() ) {
		$content = trim( $content );

		if ( '' === $content ) {
			return new WP_Error(
				'tas_empty_content',
				__( 'Escribí o generá primero una descripción para mejorar.', Constants::TEXT_DOMAIN )
			);
		}

		$prompts = new Prompt_Registry();
		$placeholders = array(
			'content'       => $content,
			'lesson_title'  => (string) ( $context['lesson_title'] ?? '' ),
			'course_title'  => (string) ( $context['course_title'] ?? '' ),
			'institution'   => (string) get_option( 'tas_institution_name', 'Tucursillo' ),
		);

		$prompt = self::MODE_COMPLETE === $mode
			? $prompts->complete_description( $placeholders )
			: $prompts->improve_description( $placeholders );

		/**
		 * Filter AI improvement result (integrate custom providers).
		 *
		 * @param string|null $result   Return string to short-circuit.
		 * @param string      $content  Original content.
		 * @param string      $mode     improve|complete.
		 * @param array       $context  Context array.
		 * @param string      $prompt   Full prompt sent to AI.
		 */
		$filtered = apply_filters( 'tas_ai_improve_content', null, $content, $mode, $context, $prompt );

		if ( is_string( $filtered ) && '' !== trim( $filtered ) ) {
			return trim( $filtered );
		}

		return $this->request_openai( $prompt );
	}

	/**
	 * @return string|WP_Error
	 */
	private function request_openai( string $prompt ) {
		$api_key = self::get_api_key();

		if ( '' === $api_key ) {
			return new WP_Error(
				'tas_openai_missing_key',
				__( 'La API de OpenAI no está configurada. Contactá al administrador del sitio.', Constants::TEXT_DOMAIN )
			);
		}

		$model = (string) apply_filters( 'tas_openai_chat_model', 'gpt-4o-mini' );

		$response = wp_remote_post(
			'https://api.openai.com/v1/chat/completions',
			array(
				'timeout' => 60,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'model'       => $model,
						'messages'    => array(
							array(
								'role'    => 'system',
								'content' => 'Sos un asistente académico de Tucursillo. Respondé en español rioplatense claro y profesional. No inventes datos que no estén en el texto.',
							),
							array(
								'role'    => 'user',
								'content' => $prompt,
							),
						),
						'temperature' => 0.6,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 ) {
			$message = is_array( $body ) && isset( $body['error']['message'] )
				? (string) $body['error']['message']
				: __( 'Error al comunicarse con OpenAI.', Constants::TEXT_DOMAIN );

			return new WP_Error( 'tas_openai_error', $message );
		}

		$text = $body['choices'][0]['message']['content'] ?? '';

		if ( ! is_string( $text ) || '' === trim( $text ) ) {
			return new WP_Error(
				'tas_openai_empty',
				__( 'OpenAI no devolvió contenido.', Constants::TEXT_DOMAIN )
			);
		}

		return trim( $text );
	}

	/**
	 * Resolves OpenAI API key from wp-config constant or option.
	 */
	public static function get_api_key(): string {
		if ( defined( 'TAS_OPENAI_API_KEY' ) ) {
			$constant_key = constant( 'TAS_OPENAI_API_KEY' );
			if ( is_string( $constant_key ) && '' !== trim( $constant_key ) ) {
				return trim( $constant_key );
			}
		}

		$key = get_option( 'tas_openai_api_key', '' );

		return is_string( $key ) ? trim( $key ) : '';
	}

	/**
	 * Whether an API key is available (option or wp-config constant).
	 */
	public static function is_configured(): bool {
		return '' !== self::get_api_key();
	}

	/**
	 * Human-readable source of the active key.
	 */
	public static function get_key_source_label(): string {
		if ( defined( 'TAS_OPENAI_API_KEY' ) ) {
			$constant_key = constant( 'TAS_OPENAI_API_KEY' );
			if ( is_string( $constant_key ) && '' !== trim( $constant_key ) ) {
				return 'wp-config';
			}
		}

		if ( '' !== get_option( 'tas_openai_api_key', '' ) ) {
			return 'database';
		}

		return 'none';
	}

	/**
	 * Masks a key for display (sk-abc...xyz).
	 */
	public static function mask_api_key( string $key ): string {
		$key = trim( $key );

		if ( strlen( $key ) <= 8 ) {
			return '••••••••';
		}

		return substr( $key, 0, 7 ) . '…' . substr( $key, -4 );
	}

	/**
	 * Verifies connectivity with OpenAI (minimal request).
	 *
	 * @return true|WP_Error
	 */
	public static function test_connection() {
		$api_key = self::get_api_key();

		if ( '' === $api_key ) {
			return new WP_Error(
				'tas_openai_missing_key',
				__( 'No hay API key configurada.', Constants::TEXT_DOMAIN )
			);
		}

		$model = (string) apply_filters( 'tas_openai_chat_model', 'gpt-4o-mini' );

		$response = wp_remote_post(
			'https://api.openai.com/v1/chat/completions',
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $api_key,
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'model'       => $model,
						'messages'    => array(
							array(
								'role'    => 'user',
								'content' => 'Responde solo: OK',
							),
						),
						'max_tokens'  => 5,
						'temperature' => 0,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( $code >= 200 && $code < 300 ) {
			return true;
		}

		$message = is_array( $body ) && isset( $body['error']['message'] )
			? (string) $body['error']['message']
			: sprintf(
				/* translators: %d: HTTP status code */
				__( 'OpenAI respondió con error HTTP %d.', Constants::TEXT_DOMAIN ),
				$code
			);

		return new WP_Error( 'tas_openai_test_failed', $message );
	}
}

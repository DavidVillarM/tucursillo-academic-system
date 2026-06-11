<?php
/**
 * Centralized AI prompts — never hardcode in controllers.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\AI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stores and returns prompt templates for AI operations.
 */
final class Prompt_Registry {

	/**
	 * Prompt for academic lesson summary generation.
	 *
	 * @param array<string, string> $placeholders Key-value replacements.
	 */
	public function lesson_summary( array $placeholders = array() ): string {
		$template = 'You are an academic assistant. Based on the transcription below, '
			. 'write a concise lesson description, academic summary, and 5 keywords. '
			. 'Do NOT decide course structure. Lesson title: {{lesson_title}}. '
			. 'Subject: {{subject}}. Transcription: {{transcription}}';

		return $this->replace( $template, $placeholders );
	}

	/**
	 * Mejora la redacción de una descripción existente.
	 *
	 * @param array<string, string> $placeholders content, lesson_title, etc.
	 */
	public function improve_description( array $placeholders = array() ): string {
		$template = 'Mejorá la redacción de esta descripción de lección para estudiantes universitarios. '
			. 'Mantené emojis y estructura si ya existen. No cambies el significado académico. '
			. 'Institución: {{institution}}. Curso: {{course_title}}. Lección: {{lesson_title}}. '
			. 'Texto actual:\n{{content}}';

		return $this->replace( $template, $placeholders );
	}

	/**
	 * Completa y enriquece una descripción parcial.
	 *
	 * @param array<string, string> $placeholders content, lesson_title, etc.
	 */
	public function complete_description( array $placeholders = array() ): string {
		$template = 'Completá y enriquecé esta descripción de lección para estudiantes. '
			. 'Usá tono académico claro en español rioplatense. No inventes temas fuera del texto base. '
			. 'Institución: {{institution}}. Curso: {{course_title}}. Lección: {{lesson_title}}. '
			. 'Texto base:\n{{content}}';

		return $this->replace( $template, $placeholders );
	}

	/**
	 * @param array<string, string> $placeholders Key-value replacements.
	 */
	public function classify_content( array $placeholders = array() ): string {
		$template = 'Classify the academic content. Return subject, topic, difficulty (beginner|intermediate|advanced), '
			. 'and keywords. Content: {{content}}';

		return $this->replace( $template, $placeholders );
	}

	/**
	 * @param array<string, string> $placeholders Replacements without braces in keys.
	 */
	private function replace( string $template, array $placeholders ): string {
		foreach ( $placeholders as $key => $value ) {
			$template = str_replace( '{{' . $key . '}}', $value, $template );
		}

		/**
		 * Filters a prompt before sending to an AI provider.
		 *
		 * @param string $template     Resolved template.
		 * @param array  $placeholders Original placeholders.
		 */
		return (string) apply_filters( 'tas_ai_prompt', $template, $placeholders );
	}
}

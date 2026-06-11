<?php
/**
 * Template engine for lesson content generation.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Templates;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders lesson HTML from PHP templates and placeholder data.
 */
final class Template_Engine {

	public const TYPE_VIDEO    = 'video';
	public const TYPE_NO_VIDEO = 'no_video';

	/**
	 * @param array<string, string> $placeholders Template variables.
	 */
	public function render( string $type, array $placeholders = array() ): string {
		$file = $this->resolve_template_file( $type );

		if ( ! is_readable( $file ) ) {
			return '';
		}

		ob_start();
		// Placeholders available as $placeholders in template scope.
		include $file;
		$content = (string) ob_get_clean();

		return $this->replace_placeholders( $content, $placeholders );
	}

	/**
	 * @param array<string, string> $placeholders Key-value map.
	 */
	private function replace_placeholders( string $content, array $placeholders ): string {
		$raw_keys = array( 'materiales', 'video_embed' );

		foreach ( $placeholders as $key => $value ) {
			$token   = '[' . strtoupper( $key ) . ']';
			$is_raw  = in_array( $key, $raw_keys, true );
			$content = str_replace( $token, $is_raw ? $value : esc_html( $value ), $content );
		}

		return $content;
	}

	private function resolve_template_file( string $type ): string {
		$map = array(
			self::TYPE_VIDEO    => 'lesson-with-video.php',
			self::TYPE_NO_VIDEO => 'lesson-without-video.php',
		);

		$filename = $map[ $type ] ?? $map[ self::TYPE_NO_VIDEO ];

		return \TAS_PLUGIN_DIR . 'templates/' . $filename;
	}
}

<?php
/**
 * Orchestrates lesson preview generation and synchronous publishing.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services;

use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\LearnDash\Course_Section_Manager;
use Tucursillo\AcademicSystem\Services\LearnDash\LearnDash_Service;
use Tucursillo\AcademicSystem\Services\Media\Video_Embed_Builder;
use Tucursillo\AcademicSystem\Services\Media\Video_Link_Validator;
use Tucursillo\AcademicSystem\Services\Upload\Upload_Service;
use Tucursillo\AcademicSystem\Templates\Template_Engine;
use WP_Error;
use WP_User;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Preview → edit → publish flow (no WP-Cron required for lesson creation).
 */
final class Lesson_Publisher {

	private const PREVIEW_TTL = HOUR_IN_SECONDS;

	/**
	 * Builds preview content and stores staged upload for publishing.
	 *
	 * @param array<string, mixed>|null $file  $_FILES file array or null.
	 * @param array<string, mixed>      $input course_id, lesson_title, section_name, video_url, etc.
	 * @return array<string, mixed>|WP_Error
	 */
	public function create_preview( ?array $file, array $input ) {
		$user_id      = get_current_user_id();
		$lesson_title = sanitize_text_field( (string) ( $input['lesson_title'] ?? '' ) );
		$course_id    = absint( $input['course_id'] ?? 0 );
		$section_name = sanitize_text_field( (string) ( $input['section_name'] ?? '' ) );
		$video_url    = esc_url_raw( trim( (string) ( $input['video_url'] ?? '' ) ) );

		if ( '' === $lesson_title || $course_id <= 0 ) {
			return new WP_Error(
				'tas_invalid_input',
				__( 'El título y el curso son obligatorios.', Constants::TEXT_DOMAIN )
			);
		}

		$has_file = is_array( $file ) && ! empty( $file['tmp_name'] ) && UPLOAD_ERR_OK === (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE );
		$has_video_url = '' !== $video_url;

		if ( ! $has_file && ! $has_video_url ) {
			return new WP_Error(
				'tas_missing_material',
				__( 'Subí un archivo o pegá un enlace de video (Vimeo o Google Drive).', Constants::TEXT_DOMAIN )
			);
		}

		$video_provider = '';
		$video_embed    = '';

		if ( $has_video_url ) {
			$validator = new Video_Link_Validator();
			$validated = $validator->validate( $video_url );

			if ( is_wp_error( $validated ) ) {
				return $validated;
			}

			$video_provider = (string) $validated['provider'];
			$video_url      = (string) $validated['url'];
			$embedder       = new Video_Embed_Builder();
			$video_embed    = $embedder->build_embed_html( $video_url, $video_provider );
		}

		$temp_path  = '';
		$file_name  = '';
		$file_type  = '';
		$file_size  = 0;

		if ( $has_file ) {
			$upload_service = new Upload_Service();
			$validation     = $upload_service->validate_file( $file, true );

			if ( is_wp_error( $validation ) ) {
				return $validation;
			}

			$staged = $this->stage_file( $file );

			if ( is_wp_error( $staged ) ) {
				return $staged;
			}

			$temp_path = $staged;
			$file_name = sanitize_file_name( (string) ( $file['name'] ?? '' ) );
			$file_type = sanitize_text_field( (string) ( $file['type'] ?? '' ) );
			$file_size = absint( $file['size'] ?? 0 );
		}

		$is_video = $has_video_url || ( $has_file && $this->is_video_file( array( 'type' => $file_type ) ) );

		$content = $this->build_lesson_content(
			$lesson_title,
			$section_name,
			$is_video,
			$user_id,
			'',
			$video_embed
		);

		$preview_id = 'tas_preview_' . wp_unique_id();

		set_transient(
			$preview_id,
			array(
				'user_id'        => $user_id,
				'course_id'      => $course_id,
				'lesson_title'   => $lesson_title,
				'section_name'   => $section_name,
				'temp_path'      => $temp_path,
				'file_name'      => $file_name,
				'file_type'      => $file_type,
				'file_size'      => $file_size,
				'has_file'       => $has_file,
				'is_video'       => $is_video,
				'video_url'      => $video_url,
				'video_provider' => $video_provider,
				'content'        => $content,
			),
			self::PREVIEW_TTL
		);

		return array(
			'preview_id' => $preview_id,
			'content'    => $content,
			'is_video'   => $is_video,
		);
	}

	/**
	 * Publishes lesson immediately with edited description.
	 *
	 * @param string $preview_id Preview transient key.
	 * @param string $content    Edited lesson body (HTML allowed via wp_kses_post).
	 * @return array<string, mixed>|WP_Error
	 */
	public function publish( string $preview_id, string $content ) {
		$data = get_transient( $preview_id );

		if ( ! is_array( $data ) || (int) ( $data['user_id'] ?? 0 ) !== get_current_user_id() ) {
			return new WP_Error(
				'tas_preview_expired',
				__( 'La vista previa expiró. Volvé a subir el archivo.', Constants::TEXT_DOMAIN )
			);
		}

		$has_file  = ! empty( $data['has_file'] );
		$temp_path = (string) ( $data['temp_path'] ?? '' );

		if ( $has_file && ( '' === $temp_path || ! is_readable( $temp_path ) ) ) {
			return new WP_Error(
				'tas_file_missing',
				__( 'No se encontró el archivo temporal.', Constants::TEXT_DOMAIN )
			);
		}

		$attachment_id  = 0;
		$materials_html = '';

		if ( $has_file ) {
			$file = array(
				'name'     => (string) ( $data['file_name'] ?? basename( $temp_path ) ),
				'type'     => (string) ( $data['file_type'] ?? '' ),
				'size'     => (int) ( $data['file_size'] ?? 0 ),
				'tmp_name' => $temp_path,
			);

			$upload_service = new Upload_Service();
			$attachment_id  = $upload_service->store_staged_file_in_media_library(
				$file,
				(int) $data['user_id'],
				array( 'course_id' => (int) $data['course_id'] )
			);

			if ( is_wp_error( $attachment_id ) ) {
				return $attachment_id;
			}

			$materials_html = $this->build_materials_html( (int) $attachment_id, (string) $data['file_name'] );
		}

		$video_embed = '';
		$video_url   = (string) ( $data['video_url'] ?? '' );

		if ( '' !== $video_url ) {
			$provider = (string) ( $data['video_provider'] ?? '' );
			$embedder = new Video_Embed_Builder();
			$video_embed = $embedder->build_embed_html( $video_url, $provider );
		}

		$final_content = $this->sanitize_lesson_content( $content );

		if ( '' === trim( wp_strip_all_tags( $final_content ) ) ) {
			$final_content = $this->build_lesson_content(
				(string) $data['lesson_title'],
				(string) ( $data['section_name'] ?? '' ),
				(bool) ( $data['is_video'] ?? false ),
				(int) $data['user_id'],
				$materials_html,
				$video_embed
			);
		} else {
			if ( '' !== $video_embed && ! str_contains( $final_content, 'tas-video-embed' ) ) {
				$final_content = $video_embed . "\n\n" . $final_content;
			}

			if ( '' !== $materials_html && ! str_contains( $final_content, (string) $data['file_name'] ) ) {
				$final_content .= "\n\n" . $materials_html;
			}
		}

		$learndash = new LearnDash_Service();
		$lesson_id = $learndash->create_lesson(
			array(
				'title'       => (string) $data['lesson_title'],
				'content'     => $final_content,
				'course_id'   => (int) $data['course_id'],
				'author_id'   => (int) $data['user_id'],
				'post_status' => 'publish',
			)
		);

		if ( is_wp_error( $lesson_id ) ) {
			return $lesson_id;
		}

		$course_id = (int) $data['course_id'];
		$learndash->link_lesson_to_course( (int) $lesson_id, $course_id );

		if ( class_exists( Course_Section_Manager::class ) ) {
			$section_manager = new Course_Section_Manager();
			$section_manager->add_lesson_to_course(
				$course_id,
				(int) $lesson_id,
				(string) ( $data['section_name'] ?? '' )
			);
		}

		if ( $attachment_id > 0 ) {
			$learndash->attach_material_to_lesson( (int) $lesson_id, (int) $attachment_id );
		}

		if ( '' !== $video_url ) {
			update_post_meta( (int) $lesson_id, Constants::META_VIDEO_URL, $video_url );
		}

		update_post_meta( (int) $lesson_id, Constants::META_GENERATED_CONTENT, $final_content );

		delete_transient( $preview_id );

		if ( $has_file && is_readable( $temp_path ) ) {
			wp_delete_file( $temp_path );
		}

		$edit_link = get_edit_post_link( (int) $lesson_id, 'raw' );

		return array(
			'lesson_id' => (int) $lesson_id,
			'edit_link' => is_string( $edit_link ) ? $edit_link : '',
			'view_link' => get_permalink( (int) $lesson_id ),
			'message'   => __( 'Lección publicada correctamente.', Constants::TEXT_DOMAIN ),
		);
	}

	/**
	 * @param array<string, mixed> $file File array.
	 */
	private function is_video_file( array $file ): bool {
		$type = (string) ( $file['type'] ?? '' );
		return str_starts_with( $type, 'video/' );
	}

	/**
	 * @param array<string, mixed> $file File array.
	 * @return string|WP_Error
	 */
	private function stage_file( array $file ) {
		$temp_path = wp_tempnam( (string) ( $file['name'] ?? 'upload' ) );

		if ( ! $temp_path || ! copy( (string) $file['tmp_name'], $temp_path ) ) {
			return new WP_Error(
				'tas_copy_failed',
				__( 'No se pudo preparar el archivo.', Constants::TEXT_DOMAIN )
			);
		}

		return $temp_path;
	}

	private function build_lesson_content(
		string $lesson_title,
		string $section_name,
		bool $is_video,
		int $user_id,
		string $materials_html,
		string $video_embed = ''
	): string {
		$user = get_user_by( 'id', $user_id );
		$name = $user instanceof WP_User ? $user->display_name : '';

		$placeholders = array(
			'nombre de la leccion' => $lesson_title,
			'nombre leccion'       => $lesson_title,
			'nombre del docente'   => $name,
			'nombre docente'       => $name,
			'institucion'          => (string) get_option( 'tas_institution_name', 'Tucursillo' ),
			'nombre de la seccion' => $section_name !== '' ? $section_name : __( 'General', Constants::TEXT_DOMAIN ),
			'materia'              => $section_name,
			'materiales'           => $materials_html,
			'video_embed'          => $video_embed,
			'nombre video'         => $lesson_title,
		);

		$engine = new Template_Engine();

		return $engine->render(
			$is_video ? Template_Engine::TYPE_VIDEO : Template_Engine::TYPE_NO_VIDEO,
			$placeholders
		);
	}

	private function build_materials_html( int $attachment_id, string $file_name ): string {
		$url = wp_get_attachment_url( $attachment_id );

		if ( ! is_string( $url ) ) {
			return esc_html( $file_name );
		}

		return sprintf(
			'<p><a href="%s" target="_blank" rel="noopener">%s</a></p>',
			esc_url( $url ),
			esc_html( $file_name )
		);
	}

	/**
	 * Allows safe embed markup (Vimeo/Drive) in lesson descriptions.
	 */
	private function sanitize_lesson_content( string $content ): string {
		$allowed = wp_kses_allowed_html( 'post' );

		$allowed['iframe'] = array(
			'src'             => true,
			'allow'           => true,
			'allowfullscreen' => true,
			'loading'         => true,
			'title'           => true,
			'width'           => true,
			'height'          => true,
			'frameborder'     => true,
		);

		if ( ! isset( $allowed['div'] ) || ! is_array( $allowed['div'] ) ) {
			$allowed['div'] = array();
		}

		$allowed['div']['class'] = true;

		return wp_kses( $content, $allowed );
	}
}

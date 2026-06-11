<?php
/**
 * AJAX handlers for lesson preview and publish (reliable file uploads).
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Api;

use Tucursillo\AcademicSystem\Includes\Capabilities;
use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\AI\Content_Improvement_Service;
use Tucursillo\AcademicSystem\Services\Lesson_Publisher;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uses admin-ajax.php — works with multipart file uploads on all hosts.
 */
final class Lesson_Ajax_Handler {

	public const NONCE_ACTION = 'tas_lesson_ajax';

	/**
	 * Registers AJAX actions (logged-in users only).
	 */
	public function register_hooks(): void {
		add_action( 'wp_ajax_tas_lesson_preview', array( $this, 'preview' ) );
		add_action( 'wp_ajax_tas_lesson_publish', array( $this, 'publish' ) );
		add_action( 'wp_ajax_tas_lesson_improve_content', array( $this, 'improve_content' ) );
	}

	/**
	 * Improves or completes lesson description with AI.
	 */
	public function improve_content(): void {
		$this->verify_request();

		$content = isset( $_POST['content'] ) ? wp_unslash( (string) $_POST['content'] ) : '';
		$mode    = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( (string) $_POST['mode'] ) ) : Content_Improvement_Service::MODE_IMPROVE;
		$title   = isset( $_POST['lesson_title'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['lesson_title'] ) ) : '';

		if ( ! in_array( $mode, array( Content_Improvement_Service::MODE_IMPROVE, Content_Improvement_Service::MODE_COMPLETE ), true ) ) {
			$mode = Content_Improvement_Service::MODE_IMPROVE;
		}

		$course_id = isset( $_POST['course_id'] ) ? absint( wp_unslash( (string) $_POST['course_id'] ) ) : 0;
		$course    = $course_id > 0 ? get_the_title( $course_id ) : '';

		$service = new Content_Improvement_Service();
		$result  = $service->process(
			$content,
			$mode,
			array(
				'lesson_title' => $title,
				'course_title' => is_string( $course ) ? $course : '',
			)
		);

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'content' => $result,
				'mode'    => $mode,
			)
		);
	}

	/**
	 * Generates lesson preview from uploaded file.
	 */
	public function preview(): void {
		$this->verify_request();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in verify_request.
		$has_file = ! empty( $_FILES['file'] ) && is_array( $_FILES['file'] )
			&& UPLOAD_ERR_OK === (int) ( $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE );

		$video_url = isset( $_POST['video_url'] ) ? esc_url_raw( wp_unslash( (string) $_POST['video_url'] ) ) : '';

		if ( ! $has_file && '' === trim( $video_url ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Subí un archivo o pegá un enlace de video.', Constants::TEXT_DOMAIN ) ),
				400
			);
		}

		if ( $has_file ) {
			$upload_error = (int) ( $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE );

			if ( UPLOAD_ERR_OK !== $upload_error ) {
				wp_send_json_error(
					array(
						'message' => sprintf(
							/* translators: %d: PHP upload error code */
							__( 'Error al subir el archivo (código %d). Verificá el tamaño máximo permitido en el hosting.', Constants::TEXT_DOMAIN ),
							$upload_error
						),
					),
					400
				);
			}
		}

		$course_id = isset( $_POST['course_id'] ) ? absint( wp_unslash( (string) $_POST['course_id'] ) ) : 0;
		$title     = isset( $_POST['lesson_title'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['lesson_title'] ) ) : '';

		if ( $course_id <= 0 || '' === $title ) {
			wp_send_json_error(
				array(
					'message' => __( 'Seleccioná un curso e ingresá el título de la lección.', Constants::TEXT_DOMAIN ),
				),
				400
			);
		}

		$section = isset( $_POST['section_name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['section_name'] ) ) : '';

		$publisher = new Lesson_Publisher();
		$result    = $publisher->create_preview(
			$has_file ? $_FILES['file'] : null, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			array(
				'course_id'    => $course_id,
				'lesson_title' => $title,
				'section_name' => $section,
				'video_url'    => $video_url,
			)
		);

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Publishes lesson with edited content.
	 */
	public function publish(): void {
		$this->verify_request();

		$preview_id = isset( $_POST['preview_id'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['preview_id'] ) ) : '';
		$content    = isset( $_POST['content'] ) ? wp_kses_post( wp_unslash( (string) $_POST['content'] ) ) : '';

		if ( '' === $preview_id ) {
			wp_send_json_error(
				array( 'message' => __( 'Vista previa no válida. Generá la vista previa nuevamente.', Constants::TEXT_DOMAIN ) ),
				400
			);
		}

		$publisher = new Lesson_Publisher();
		$result    = $publisher->publish( $preview_id, $content );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Verifies nonce and capability.
	 */
	private function verify_request(): void {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error(
				array( 'message' => __( 'Debés iniciar sesión.', Constants::TEXT_DOMAIN ) ),
				401
			);
		}

		if ( ! Capabilities::current_user_can_upload() ) {
			wp_send_json_error(
				array( 'message' => __( 'No tenés permiso para esta acción.', Constants::TEXT_DOMAIN ) ),
				403
			);
		}

		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Sesión expirada. Recargá la página e intentá de nuevo.', Constants::TEXT_DOMAIN ) ),
				403
			);
		}
	}
}

<?php
/**
 * Lesson preview & publish REST controller.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Api\Controllers;

use Tucursillo\AcademicSystem\Api\Rest_Controller;
use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\Lesson_Publisher;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Two-step flow: preview description, then publish synchronously.
 */
final class Lesson_Controller extends Rest_Controller {

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/lessons/preview',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'preview_lesson' ),
				'permission_callback' => array( $this, 'check_upload_permission' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/lessons/publish',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'publish_lesson' ),
				'permission_callback' => array( $this, 'check_upload_permission' ),
				'args'                => array(
					'preview_id' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'content'    => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'wp_kses_post',
					),
				),
			)
		);
	}

	/**
	 * @param WP_REST_Request $request Request.
	 */
	public function preview_lesson( WP_REST_Request $request ): WP_REST_Response {
		$files = $request->get_file_params();

		if ( empty( $files['file'] ) || ! is_array( $files['file'] ) ) {
			return $this->error( __( 'No se recibió ningún archivo.', Constants::TEXT_DOMAIN ), 400 );
		}

		$course_id = $this->get_int_param( $request, 'course_id' );
		$title     = $this->get_string_param( $request, 'lesson_title' );

		if ( $course_id <= 0 || '' === $title ) {
			return $this->error(
				__( 'Seleccioná un curso e ingresá el título de la lección.', Constants::TEXT_DOMAIN ),
				400
			);
		}

		$publisher = new Lesson_Publisher();
		$result    = $publisher->create_preview(
			$files['file'],
			array(
				'course_id'    => $course_id,
				'lesson_title' => $title,
				'section_name' => $this->get_string_param( $request, 'section_name' ),
			)
		);

		if ( is_wp_error( $result ) ) {
			return $this->error( $result->get_error_message(), 400 );
		}

		return $this->success( $result );
	}

	/**
	 * @param WP_REST_Request $request Request.
	 */
	public function publish_lesson( WP_REST_Request $request ): WP_REST_Response {
		$publisher = new Lesson_Publisher();
		$result    = $publisher->publish(
			(string) $request->get_param( 'preview_id' ),
			(string) $request->get_param( 'content' )
		);

		if ( is_wp_error( $result ) ) {
			return $this->error( $result->get_error_message(), 400 );
		}

		return $this->success( $result );
	}

	/**
	 * Reads a request param from REST body or multipart $_POST.
	 *
	 * @param WP_REST_Request $request Request.
	 * @param string          $key     Parameter name.
	 */
	private function get_string_param( WP_REST_Request $request, string $key ): string {
		$value = $request->get_param( $key );

		if ( null !== $value && '' !== (string) $value ) {
			return sanitize_text_field( (string) $value );
		}

		if ( isset( $_POST[ $key ] ) ) {
			return sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) );
		}

		return '';
	}

	/**
	 * @param WP_REST_Request $request Request.
	 * @param string          $key     Parameter name.
	 */
	private function get_int_param( WP_REST_Request $request, string $key ): int {
		$value = $this->get_string_param( $request, $key );

		return absint( $value );
	}
}

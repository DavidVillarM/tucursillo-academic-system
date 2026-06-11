<?php
/**
 * LearnDash integration service.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\LearnDash;

use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Includes\Requirements;
use Tucursillo\AcademicSystem\Services\Logger;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates and links LearnDash content via WordPress post APIs.
 * Never modifies existing manual content — only creates new posts.
 */
final class LearnDash_Service implements LearnDash_Service_Interface {

	/**
	 * {@inheritDoc}
	 */
	public function create_lesson( array $args ) {
		if ( ! Requirements::is_learndash_active() ) {
			return new WP_Error(
				'tas_learndash_inactive',
				__( 'LearnDash is not active.', Constants::TEXT_DOMAIN )
			);
		}

		$title       = sanitize_text_field( (string) ( $args['title'] ?? '' ) );
		$content     = wp_kses_post( (string) ( $args['content'] ?? '' ) );
		$course_id   = absint( $args['course_id'] ?? 0 );
		$author_id   = absint( $args['author_id'] ?? get_current_user_id() );
		$post_status = sanitize_key( (string) ( $args['post_status'] ?? 'publish' ) );

		if ( ! in_array( $post_status, array( 'publish', 'draft', 'pending' ), true ) ) {
			$post_status = 'publish';
		}

		/**
		 * Filters the post status used when creating a LearnDash lesson.
		 *
		 * @param string $post_status Default publish.
		 */
		$post_status = (string) apply_filters( 'tas_lesson_post_status', $post_status );

		if ( '' === $title || 0 === $course_id ) {
			return new WP_Error(
				'tas_invalid_lesson',
				__( 'Lesson title and course ID are required.', Constants::TEXT_DOMAIN )
			);
		}

		$lesson_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => $post_status,
				'post_type'    => 'sfwd-lessons',
				'post_author'  => $author_id,
			),
			true
		);

		if ( is_wp_error( $lesson_id ) ) {
			Logger::instance()->error( 'Lesson creation failed', array( 'error' => $lesson_id->get_error_message() ) );
			return $lesson_id;
		}

		update_post_meta( (int) $lesson_id, Constants::META_COURSE_ID, $course_id );
		update_post_meta( (int) $lesson_id, Constants::META_TEACHER_ID, $author_id );
		update_post_meta( (int) $lesson_id, Constants::META_UPLOAD_STATUS, Constants::JOB_STATUS_COMPLETED );

		/**
		 * Fires after a lesson is created. Use LearnDash APIs in listeners when available.
		 *
		 * @param int   $lesson_id  New lesson ID.
		 * @param int   $course_id  Parent course ID.
		 * @param array $args       Original arguments.
		 */
		do_action( 'tas_lesson_created', (int) $lesson_id, $course_id, $args );

		return (int) $lesson_id;
	}

	/**
	 * Links a lesson to a LearnDash course using compatible APIs/meta.
	 *
	 * @param int $lesson_id Lesson post ID.
	 * @param int $course_id Course post ID.
	 */
	public function link_lesson_to_course( int $lesson_id, int $course_id ): bool {
		if ( $lesson_id <= 0 || $course_id <= 0 ) {
			return false;
		}

		update_post_meta( $lesson_id, 'course_id', $course_id );

		if ( function_exists( 'learndash_update_setting' ) ) {
			learndash_update_setting( $lesson_id, 'course', $course_id );
		}

		if ( function_exists( 'learndash_set_lesson_course' ) ) {
			learndash_set_lesson_course( $lesson_id, $course_id );
		}

		/**
		 * Fires after attempting to link a lesson to a course.
		 *
		 * @param int $lesson_id Lesson ID.
		 * @param int $course_id Course ID.
		 */
		do_action( 'tas_lesson_linked_to_course', $lesson_id, $course_id );

		return true;
	}

	/**
	 * {@inheritDoc}
	 */
	public function create_topic( array $args ) {
		if ( ! Requirements::is_learndash_active() ) {
			return new WP_Error(
				'tas_learndash_inactive',
				__( 'LearnDash is not active.', Constants::TEXT_DOMAIN )
			);
		}

		$title     = sanitize_text_field( (string) ( $args['title'] ?? '' ) );
		$content   = wp_kses_post( (string) ( $args['content'] ?? '' ) );
		$lesson_id = absint( $args['lesson_id'] ?? 0 );

		if ( '' === $title || 0 === $lesson_id ) {
			return new WP_Error(
				'tas_invalid_topic',
				__( 'Topic title and lesson ID are required.', Constants::TEXT_DOMAIN )
			);
		}

		$topic_id = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_content' => $content,
				'post_status'  => 'draft',
				'post_type'    => 'sfwd-topic',
				'post_author'  => absint( $args['author_id'] ?? get_current_user_id() ),
			),
			true
		);

		if ( is_wp_error( $topic_id ) ) {
			return $topic_id;
		}

		update_post_meta( (int) $topic_id, Constants::META_LESSON_ID, $lesson_id );

		do_action( 'tas_topic_created', (int) $topic_id, $lesson_id, $args );

		return (int) $topic_id;
	}

	/**
	 * {@inheritDoc}
	 */
	public function attach_material_to_lesson( int $lesson_id, int $attachment_id ) {
		if ( $lesson_id <= 0 || $attachment_id <= 0 ) {
			return new WP_Error(
				'tas_invalid_attachment',
				__( 'Invalid lesson or attachment ID.', Constants::TEXT_DOMAIN )
			);
		}

		update_post_meta( $attachment_id, Constants::META_LESSON_ID, $lesson_id );

		return true;
	}
}

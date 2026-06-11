<?php
/**
 * LearnDash service contract.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\LearnDash;

use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defines LearnDash publishing operations (isolated from controllers).
 */
interface LearnDash_Service_Interface {

	/**
	 * Creates a lesson post linked to a course.
	 *
	 * @param array<string, mixed> $args Lesson arguments (title, content, course_id, etc.).
	 * @return int|WP_Error Post ID or error.
	 */
	public function create_lesson( array $args );

	/**
	 * Creates a topic under a lesson.
	 *
	 * @param array<string, mixed> $args Topic arguments.
	 * @return int|WP_Error Post ID or error.
	 */
	public function create_topic( array $args );

	/**
	 * Associates an attachment with a lesson without modifying unrelated content.
	 *
	 * @param int $lesson_id     Lesson post ID.
	 * @param int $attachment_id Media attachment ID.
	 * @return bool|WP_Error
	 */
	public function attach_material_to_lesson( int $lesson_id, int $attachment_id );

	/**
	 * Links a lesson to a LearnDash course.
	 *
	 * @param int $lesson_id Lesson post ID.
	 * @param int $course_id Course post ID.
	 */
	public function link_lesson_to_course( int $lesson_id, int $course_id ): bool;
}

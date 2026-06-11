<?php
/**
 * LearnDash course listing for the upload portal.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\LearnDash;

use Tucursillo\AcademicSystem\Includes\Requirements;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns published LearnDash courses (id + title).
 */
final class Course_Catalog {

	/**
	 * @return array<int, array{id: int, title: string}>
	 */
	public static function get_published_courses(): array {
		if ( ! Requirements::is_learndash_active() ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'      => 'sfwd-courses',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);

		$courses = array();

		foreach ( $posts as $post ) {
			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			$courses[] = array(
				'id'    => (int) $post->ID,
				'title' => $post->post_title,
			);
		}

		/**
		 * Filters the course list shown in the upload portal.
		 *
		 * @param array<int, array{id: int, title: string}> $courses Course rows.
		 */
		return (array) apply_filters( 'tas_upload_course_list', $courses );
	}
}

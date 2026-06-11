<?php
/**
 * Assigns lessons to LearnDash course sections via Course Steps API.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Services\LearnDash;

use Tucursillo\AcademicSystem\Includes\Requirements;
use Tucursillo\AcademicSystem\Services\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds lessons to the course builder tree, optionally under a section heading.
 */
final class Course_Section_Manager {

	/**
	 * Registers a lesson in the course steps hierarchy.
	 *
	 * @param int    $course_id    LearnDash course ID.
	 * @param int    $lesson_id    Lesson post ID.
	 * @param string $section_name Section heading title (empty = top-level lesson).
	 */
	public function add_lesson_to_course( int $course_id, int $lesson_id, string $section_name = '' ): bool {
		if ( ! Requirements::is_learndash_active() || $course_id <= 0 || $lesson_id <= 0 ) {
			return false;
		}

		if ( ! class_exists( 'LDLMS_Course_Steps' ) ) {
			Logger::instance()->error( 'LDLMS_Course_Steps not available for section assignment' );
			return false;
		}

		try {
			$course_steps = new \LDLMS_Course_Steps( $course_id );
			$course_steps->load_steps();

			$h_steps = $course_steps->get_steps( 'h' );
			if ( ! is_array( $h_steps ) ) {
				$h_steps = array();
			}

			$this->remove_lesson_from_tree( $h_steps, $lesson_id );

			$section_name = sanitize_text_field( trim( $section_name ) );

			if ( '' !== $section_name ) {
				$section_id = $this->ensure_section_heading( $course_id, $course_steps, $section_name, $h_steps );
				$this->insert_lesson_under_section( $h_steps, $section_id, $lesson_id );
			} else {
				$h_steps[ (string) $lesson_id ] = is_array( $h_steps[ (string) $lesson_id ] ?? null )
					? $h_steps[ (string) $lesson_id ]
					: array();
			}

			if ( method_exists( $course_steps, 'set_steps_keeping_sections' ) ) {
				$course_steps->set_steps_keeping_sections( $h_steps );
			} else {
				$course_steps->set_steps( $h_steps, true );
			}

			if ( function_exists( 'learndash_course_set_steps_dirty' ) ) {
				learndash_course_set_steps_dirty( $course_id );
			}

			/**
			 * Fires after a lesson is placed in the course builder tree.
			 *
			 * @param int    $course_id    Course ID.
			 * @param int    $lesson_id    Lesson ID.
			 * @param string $section_name Section title (may be empty).
			 */
			do_action( 'tas_lesson_added_to_course_steps', $course_id, $lesson_id, $section_name );

			return true;
		} catch ( \Throwable $exception ) {
			Logger::instance()->error(
				'LearnDash section assignment failed',
				array(
					'message'   => $exception->getMessage(),
					'course_id' => $course_id,
					'lesson_id' => $lesson_id,
				)
			);
			return false;
		}
	}

	/**
	 * Finds or creates a section heading and returns its builder ID.
	 *
	 * @param array<string, mixed> $h_steps Current hierarchy (by reference for reorder).
	 */
	private function ensure_section_heading(
		int $course_id,
		\LDLMS_Course_Steps $course_steps,
		string $section_name,
		array &$h_steps
	): string {
		$sections = function_exists( 'learndash_course_get_sections' )
			? learndash_course_get_sections( $course_id )
			: array();

		if ( ! is_array( $sections ) ) {
			$sections = array();
		}

		$normalized = $this->normalize_title( $section_name );

		foreach ( $sections as $section ) {
			if ( ! is_array( $section ) ) {
				continue;
			}

			$title = (string) ( $section['post_title'] ?? '' );
			$id    = (string) ( $section['ID'] ?? '' );

			if ( '' !== $id && $this->normalize_title( $title ) === $normalized ) {
				return $id;
			}
		}

		$section_id = 'section-heading-' . substr( md5( $course_id . '|' . $normalized ), 0, 10 );

		$sections[] = array(
			'order'      => count( $sections ),
			'post_title' => $section_name,
			'type'       => 'section-heading',
			'ID'         => $section_id,
		);

		$course_steps->set_section_headings( $sections );

		if ( ! isset( $h_steps[ $section_id ] ) || ! is_array( $h_steps[ $section_id ] ) ) {
			$h_steps[ $section_id ] = array();
		}

		return $section_id;
	}

	/**
	 * @param array<string, mixed> $h_steps Hierarchy tree.
	 */
	private function insert_lesson_under_section( array &$h_steps, string $section_id, int $lesson_id ): void {
		if ( ! isset( $h_steps[ $section_id ] ) || ! is_array( $h_steps[ $section_id ] ) ) {
			$h_steps[ $section_id ] = array();
		}

		if ( ! isset( $h_steps[ $section_id ]['sfwd-lessons'] ) || ! is_array( $h_steps[ $section_id ]['sfwd-lessons'] ) ) {
			$h_steps[ $section_id ]['sfwd-lessons'] = array();
		}

		$h_steps[ $section_id ]['sfwd-lessons'][ (string) $lesson_id ] = array();
	}

	/**
	 * @param array<string, mixed> $tree Steps tree.
	 */
	private function remove_lesson_from_tree( array &$tree, int $lesson_id ): void {
		$key = (string) $lesson_id;

		if ( isset( $tree[ $key ] ) ) {
			unset( $tree[ $key ] );
		}

		foreach ( $tree as &$node ) {
			if ( ! is_array( $node ) ) {
				continue;
			}

			if ( isset( $node['sfwd-lessons'] ) && is_array( $node['sfwd-lessons'] ) ) {
				unset( $node['sfwd-lessons'][ $key ] );
			}

			foreach ( $node as &$child ) {
				if ( is_array( $child ) ) {
					$this->remove_lesson_from_tree( $child, $lesson_id );
				}
			}
		}
	}

	private function normalize_title( string $title ): string {
		return strtolower( trim( preg_replace( '/\s+/', ' ', $title ) ?? '' ) );
	}
}

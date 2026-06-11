<?php
/**
 * Creates the public upload page.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Includes;

use Tucursillo\AcademicSystem\Frontend\Frontend_Portal;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Installs the frontend upload page on activation.
 */
final class Page_Installer {

	/**
	 * Runs installation tasks.
	 */
	public static function install(): void {
		self::ensure_upload_page();
	}

	/**
	 * Creates the public upload page with shortcode if missing.
	 */
	public static function ensure_upload_page(): void {
		$page_id = (int) get_option( Constants::OPTION_UPLOAD_PAGE_ID, 0 );

		$existing = get_page_by_path( Constants::UPLOAD_PAGE_SLUG );

		if ( $existing instanceof \WP_Post ) {
			update_option( Constants::OPTION_UPLOAD_PAGE_ID, $existing->ID );
			self::ensure_page_has_shortcode( $existing );
			return;
		}

		if ( $page_id > 0 && get_post_status( $page_id ) ) {
			$post = get_post( $page_id );
			if ( $post instanceof \WP_Post ) {
				self::ensure_page_has_shortcode( $post );
			}
			return;
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => __( 'Subir materiales', Constants::TEXT_DOMAIN ),
				'post_name'    => Constants::UPLOAD_PAGE_SLUG,
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '[' . Frontend_Portal::SHORTCODE . ']',
			),
			true
		);

		if ( ! is_wp_error( $page_id ) ) {
			update_option( Constants::OPTION_UPLOAD_PAGE_ID, (int) $page_id );
		}
	}

	/**
	 * Ensures the upload page contains the shortcode (fixes empty Elementor/manual pages).
	 *
	 * @param \WP_Post $page Upload page post.
	 */
	private static function ensure_page_has_shortcode( \WP_Post $page ): void {
		$shortcode = '[' . Frontend_Portal::SHORTCODE . ']';

		if ( has_shortcode( (string) $page->post_content, Frontend_Portal::SHORTCODE ) ) {
			return;
		}

		wp_update_post(
			array(
				'ID'           => $page->ID,
				'post_content' => $shortcode,
			)
		);
	}
}

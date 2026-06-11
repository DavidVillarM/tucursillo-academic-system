<?php
/**
 * Frontend upload portal for teachers (no wp-admin required).
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Frontend;

use Tucursillo\AcademicSystem\Includes\Capabilities;
use Tucursillo\AcademicSystem\Includes\Constants;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode and access control for the public upload page.
 */
final class Frontend_Portal {

	public const SHORTCODE = 'tucursillo_academic_upload';

	private bool $panel_output = false;

	/**
	 * Registers hooks.
	 */
	public function register_hooks(): void {
		add_shortcode( self::SHORTCODE, array( $this, 'render_shortcode' ) );
		add_action( 'template_redirect', array( $this, 'guard_upload_page' ) );
		add_filter( 'the_content', array( $this, 'inject_upload_panel_content' ), 999 );
		add_filter( 'body_class', array( $this, 'add_body_class' ) );
		add_action( 'wp_footer', array( $this, 'render_footer_fallback' ), 5 );
	}

	/**
	 * Fallback when themes/builders skip the_content (e.g. empty Elementor canvas).
	 */
	public function render_footer_fallback(): void {
		if ( $this->panel_output || ! $this->is_upload_page() ) {
			return;
		}

		echo '<div class="tas-portal tas-portal--fallback">';
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in template.
		echo $this->render_shortcode( array() );
		echo '</div>';
	}

	/**
	 * Injects the upload panel only when the theme/builder leaves the page empty.
	 *
	 * Does not run when the shortcode already rendered (avoids duplicate forms).
	 *
	 * @param string $content Post content.
	 */
	public function inject_upload_panel_content( string $content ): string {
		if ( ! is_singular( 'page' ) || ! $this->is_upload_page() ) {
			return $content;
		}

		if ( $this->panel_already_rendered( $content ) ) {
			return $content;
		}

		global $post;

		if ( $post instanceof \WP_Post && has_shortcode( (string) $post->post_content, self::SHORTCODE ) ) {
			return $content;
		}

		if ( '' === trim( wp_strip_all_tags( $content ) ) ) {
			return $this->render_shortcode( array() );
		}

		return $content;
	}

	/**
	 * Whether the upload panel markup is already present in content.
	 *
	 * @param string $content Filtered post content.
	 */
	private function panel_already_rendered( string $content ): bool {
		if ( $this->panel_output ) {
			return true;
		}

		return str_contains( $content, 'id="tas-upload-form"' )
			|| str_contains( $content, 'tas-portal--public' );
	}

	/**
	 * @param array<int, string> $classes Body classes.
	 * @return array<int, string>
	 */
	public function add_body_class( array $classes ): array {
		if ( $this->is_upload_page() ) {
			$classes[] = 'tas-upload-page';
		}

		return $classes;
	}

	/**
	 * Redirects guests and unauthorized users away from the upload page.
	 */
	public function guard_upload_page(): void {
		if ( ! is_page() || ! $this->is_upload_page() ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( get_permalink() ) );
			exit;
		}

		if ( ! Capabilities::current_user_can_upload() ) {
			wp_die(
				esc_html__( 'No tenés permiso para acceder a esta página.', Constants::TEXT_DOMAIN ),
				esc_html__( 'Acceso denegado', Constants::TEXT_DOMAIN ),
				array( 'response' => 403 )
			);
		}
	}

	/**
	 * Renders the upload panel shortcode.
	 *
	 * @param array<string, string> $atts Shortcode attributes.
	 */
	public function render_shortcode( array $atts = array() ): string {
		unset( $atts );

		$this->panel_output = true;

		if ( ! is_user_logged_in() ) {
			return '<p>' . esc_html__( 'Debés iniciar sesión para subir materiales.', Constants::TEXT_DOMAIN ) . '</p>';
		}

		if ( ! Capabilities::current_user_can_upload() ) {
			return '<p>' . esc_html__( 'Tu usuario no tiene permiso para subir materiales.', Constants::TEXT_DOMAIN ) . '</p>';
		}

		ob_start();
		$is_frontend = true;
		tas_include_template( 'templates/portal/upload-panel.php' );
		return (string) ob_get_clean();
	}

	/**
	 * Whether current request is the dedicated upload page.
	 */
	public function is_upload_page(): bool {
		if ( is_page( Constants::UPLOAD_PAGE_SLUG ) ) {
			return true;
		}

		$page_id = (int) get_option( Constants::OPTION_UPLOAD_PAGE_ID, 0 );

		if ( $page_id > 0 && is_page( $page_id ) ) {
			return true;
		}

		global $post;

		if ( ! $post instanceof \WP_Post || 'page' !== $post->post_type ) {
			return false;
		}

		return Constants::UPLOAD_PAGE_SLUG === $post->post_name
			|| has_shortcode( (string) $post->post_content, self::SHORTCODE );
	}

	/**
	 * Returns the public upload page URL.
	 */
	public static function get_upload_page_url(): string {
		$page_id = (int) get_option( Constants::OPTION_UPLOAD_PAGE_ID, 0 );

		if ( $page_id > 0 ) {
			$url = get_permalink( $page_id );
			if ( is_string( $url ) ) {
				return $url;
			}
		}

		return home_url( '/' . Constants::UPLOAD_PAGE_SLUG . '/' );
	}
}

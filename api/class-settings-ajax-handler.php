<?php
/**
 * AJAX handlers for plugin settings (OpenAI test).
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Api;

use Tucursillo\AcademicSystem\Includes\Capabilities;
use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\AI\Content_Improvement_Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings-related admin-ajax endpoints.
 */
final class Settings_Ajax_Handler {

	public const NONCE_ACTION = 'tas_settings_ajax';

	/**
	 * Registers AJAX actions.
	 */
	public function register_hooks(): void {
		add_action( 'wp_ajax_tas_test_openai', array( $this, 'test_openai' ) );
	}

	/**
	 * Tests OpenAI API connectivity.
	 */
	public function test_openai(): void {
		if ( ! Capabilities::current_user_can_manage() ) {
			wp_send_json_error(
				array( 'message' => __( 'No tenés permiso para esta acción.', Constants::TEXT_DOMAIN ) ),
				403
			);
		}

		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'Sesión expirada. Recargá la página.', Constants::TEXT_DOMAIN ) ),
				403
			);
		}

		$result = Content_Improvement_Service::test_connection();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Conexión con OpenAI correcta.', Constants::TEXT_DOMAIN ),
			)
		);
	}
}

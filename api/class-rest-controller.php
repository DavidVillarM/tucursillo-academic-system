<?php
/**
 * Abstract REST controller base.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Api;

use Tucursillo\AcademicSystem\Includes\Capabilities;
use Tucursillo\AcademicSystem\Includes\Constants;
use WP_REST_Request;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared REST utilities: namespace, permission checks.
 *
 * Does not extend WP_REST_Controller — that class is not loaded until rest_api_init.
 */
abstract class Rest_Controller {

	/**
	 * REST namespace for this plugin.
	 *
	 * @var string
	 */
	protected string $namespace = Constants::REST_NAMESPACE;

	/**
	 * Registers REST routes. Implemented by each controller.
	 */
	abstract public function register_routes(): void;

	/**
	 * Verifies REST nonce and upload capability.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 */
	public function check_upload_permission( WP_REST_Request $request ): bool {
		if ( ! Capabilities::current_user_can_upload() ) {
			return false;
		}

		$nonce = $request->get_header( 'X-WP-Nonce' );

		return is_string( $nonce ) && wp_verify_nonce( $nonce, 'wp_rest' );
	}

	/**
	 * Verifies manage capability.
	 *
	 * @param WP_REST_Request $request Incoming request.
	 */
	public function check_manage_permission( WP_REST_Request $request ): bool {
		if ( ! Capabilities::current_user_can_manage() ) {
			return false;
		}

		$nonce = $request->get_header( 'X-WP-Nonce' );

		return is_string( $nonce ) && wp_verify_nonce( $nonce, 'wp_rest' );
	}

	/**
	 * @param mixed $data Response data.
	 */
	protected function success( $data, int $status = 200 ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => true,
				'data'    => $data,
			),
			$status
		);
	}

	/**
	 * @param string $message Error message.
	 */
	protected function error( string $message, int $status = 400 ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => false,
				'message' => $message,
			),
			$status
		);
	}
}

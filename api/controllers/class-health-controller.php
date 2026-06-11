<?php
/**
 * Health check REST controller.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Api\Controllers;

use Tucursillo\AcademicSystem\Api\Rest_Controller;
use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Includes\Requirements;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Exposes a lightweight health endpoint for admin diagnostics.
 */
final class Health_Controller extends Rest_Controller {

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace,
			'/health',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_health' ),
				'permission_callback' => array( $this, 'check_upload_permission' ),
			)
		);
	}

	/**
	 * Returns plugin and dependency status.
	 *
	 * @param WP_REST_Request $request Request object.
	 */
	public function get_health( WP_REST_Request $request ): WP_REST_Response {
		return $this->success(
			array(
				'version'    => \TAS_VERSION,
				'learndash'  => Requirements::is_learndash_active(),
				'php'        => PHP_VERSION,
				'textdomain' => Constants::TEXT_DOMAIN,
			)
		);
	}
}

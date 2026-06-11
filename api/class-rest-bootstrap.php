<?php
/**
 * REST API bootstrap.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Api;

use Tucursillo\AcademicSystem\Api\Controllers\Health_Controller;
use Tucursillo\AcademicSystem\Api\Controllers\Lesson_Controller;
use Tucursillo\AcademicSystem\Api\Controllers\Upload_Controller;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers all REST controllers on rest_api_init.
 */
final class Rest_Bootstrap {

	/**
	 * Registers hooks.
	 */
	public function register_hooks(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers routes for each controller (lazy-loaded on rest_api_init).
	 */
	public function register_routes(): void {
		$controllers = array(
			new Health_Controller(),
			new Lesson_Controller(),
			new Upload_Controller(),
		);

		foreach ( $controllers as $controller ) {
			$controller->register_routes();
		}
	}
}

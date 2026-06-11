<?php
/**
 * Main plugin bootstrap.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Includes;

use Tucursillo\AcademicSystem\Admin\Admin;
use Tucursillo\AcademicSystem\Api\Lesson_Ajax_Handler;
use Tucursillo\AcademicSystem\Api\Settings_Ajax_Handler;
use Tucursillo\AcademicSystem\Api\Rest_Bootstrap;
use Tucursillo\AcademicSystem\Background_Jobs\Job_Queue;
use Tucursillo\AcademicSystem\Frontend\Frontend_Assets;
use Tucursillo\AcademicSystem\Frontend\Frontend_Portal;
use Tucursillo\AcademicSystem\Services\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Singleton orchestrator: wires admin, REST API, background jobs, and i18n.
 */
final class Plugin {

	private static ?self $instance = null;

	private ?Admin $admin = null;

	private ?Rest_Bootstrap $rest = null;

	private ?Job_Queue $job_queue = null;

	private ?Frontend_Portal $frontend = null;

	/**
	 * Returns the singleton instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Initializes hooks after requirements pass.
	 */
	public function init(): void {
		if ( ! Requirements::passes() ) {
			add_action( 'admin_notices', array( Requirements::class, 'render_admin_notice' ) );
			return;
		}

		add_action( 'admin_notices', array( Requirements::class, 'render_learndash_notice' ) );

		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'init', array( Capabilities::class, 'register' ), 5 );
		add_action( 'init', array( Page_Installer::class, 'install' ), 20 );

		if ( is_admin() && class_exists( Admin::class ) ) {
			$this->admin = new Admin();
			$this->admin->register_hooks();
		}

		if ( class_exists( Rest_Bootstrap::class ) ) {
			$this->rest = new Rest_Bootstrap();
			$this->rest->register_hooks();
		}

		if ( class_exists( Lesson_Ajax_Handler::class ) ) {
			$ajax = new Lesson_Ajax_Handler();
			$ajax->register_hooks();
		}

		if ( class_exists( Settings_Ajax_Handler::class ) ) {
			$settings_ajax = new Settings_Ajax_Handler();
			$settings_ajax->register_hooks();
		}

		if ( class_exists( Frontend_Portal::class ) ) {
			$this->frontend = new Frontend_Portal();
			$this->frontend->register_hooks();

			if ( class_exists( Frontend_Assets::class ) ) {
				$frontend_assets = new Frontend_Assets( $this->frontend );
				$frontend_assets->register_hooks();
			}
		}

		if ( class_exists( Job_Queue::class ) ) {
			$this->job_queue = new Job_Queue();
			$this->job_queue->register_hooks();
		}

		/**
		 * Fires when the plugin has finished loading core components.
		 *
		 * @param Plugin $plugin Main plugin instance.
		 */
		do_action( 'tas_plugin_loaded', $this );
	}

	/**
	 * Loads plugin translations.
	 */
	public function load_textdomain(): void {
		load_plugin_textdomain(
			Constants::TEXT_DOMAIN,
			false,
			dirname( \TAS_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * @return Admin|null
	 */
	public function admin(): ?Admin {
		return $this->admin;
	}

	/**
	 * @return Rest_Bootstrap|null
	 */
	public function rest(): ?Rest_Bootstrap {
		return $this->rest;
	}

	/**
	 * @return Job_Queue|null
	 */
	public function job_queue(): ?Job_Queue {
		return $this->job_queue;
	}

	/**
	 * @return Logger
	 */
	public function logger(): Logger {
		return Logger::instance();
	}
}

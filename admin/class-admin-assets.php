<?php
/**
 * Admin scripts and styles.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Admin;

use Tucursillo\AcademicSystem\Api\Lesson_Ajax_Handler;
use Tucursillo\AcademicSystem\Api\Settings_Ajax_Handler;
use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\AI\Content_Improvement_Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueues admin assets only on plugin screens (no global loading).
 */
final class Admin_Assets {

	/**
	 * Registers enqueue hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueues CSS/JS when viewing plugin admin pages.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( ! $this->is_plugin_screen( $hook_suffix ) ) {
			return;
		}

		wp_enqueue_style(
			'tas-admin',
			\TAS_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			\TAS_VERSION
		);

		wp_enqueue_style(
			'tas-portal-layout',
			\TAS_PLUGIN_URL . 'assets/css/portal.css',
			array( 'tas-admin' ),
			\TAS_VERSION
		);

		$alpine_path = \TAS_PLUGIN_DIR . 'assets/js/vendor/alpine.min.js';

		if ( is_readable( $alpine_path ) ) {
			wp_enqueue_script(
				'alpinejs',
				\TAS_PLUGIN_URL . 'assets/js/vendor/alpine.min.js',
				array(),
				'3.14.8',
				true
			);
		}

		$deps = is_readable( $alpine_path ) ? array( 'alpinejs' ) : array();

		wp_enqueue_script(
			'tas-admin',
			\TAS_PLUGIN_URL . 'assets/js/admin.js',
			$deps,
			\TAS_VERSION,
			true
		);

		if ( $this->is_settings_screen( $hook_suffix ) ) {
			wp_enqueue_script(
				'tas-settings',
				\TAS_PLUGIN_URL . 'assets/js/settings.js',
				array(),
				\TAS_VERSION,
				true
			);

			wp_localize_script(
				'tas-settings',
				'tasSettings',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( Settings_Ajax_Handler::NONCE_ACTION ),
					'i18n'    => array(
						'testing' => __( 'Probando…', Constants::TEXT_DOMAIN ),
						'error'   => __( 'Error de conexión.', Constants::TEXT_DOMAIN ),
					),
				)
			);
		}

		wp_localize_script(
			'tas-admin',
			'tasAdmin',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'ajaxNonce' => wp_create_nonce( Lesson_Ajax_Handler::NONCE_ACTION ),
				'restUrl'   => esc_url_raw( rest_url( Constants::REST_NAMESPACE ) ),
				'restNonce'    => wp_create_nonce( 'wp_rest' ),
				'aiConfigured' => class_exists( Content_Improvement_Service::class )
					&& Content_Improvement_Service::is_configured(),
				'i18n'         => array(
					'uploadQueued' => __( 'Vista previa generada.', Constants::TEXT_DOMAIN ),
					'uploadError'  => __( 'Ocurrió un error. Intentá de nuevo.', Constants::TEXT_DOMAIN ),
					'queuing'      => __( 'Generando vista previa…', Constants::TEXT_DOMAIN ),
					'nextSteps'    => '',
					'publish'      => __( 'Publicar lección', Constants::TEXT_DOMAIN ),
					'publishing'   => __( 'Publicando…', Constants::TEXT_DOMAIN ),
					'published'    => __( 'Lección publicada correctamente.', Constants::TEXT_DOMAIN ),
					'previewTitle' => __( 'Descripción de la lección', Constants::TEXT_DOMAIN ),
					'back'         => __( 'Volver', Constants::TEXT_DOMAIN ),
					'aiEmpty'      => __( 'Escribí o generá primero una descripción.', Constants::TEXT_DOMAIN ),
					'aiError'      => __( 'No se pudo procesar con IA. Intentá de nuevo.', Constants::TEXT_DOMAIN ),
					'aiProcessing' => __( 'Procesando con IA…', Constants::TEXT_DOMAIN ),
					'aiNotConfigured' => __( 'La API de OpenAI no está configurada.', Constants::TEXT_DOMAIN ),
					'missingMaterial' => __( 'Subí un archivo o pegá un enlace de video (Vimeo o Google Drive).', Constants::TEXT_DOMAIN ),
				),
			)
		);
	}

	/**
	 * @param string $hook_suffix Admin hook suffix.
	 */
	private function is_plugin_screen( string $hook_suffix ): bool {
		return str_contains( $hook_suffix, Admin_Menu::MENU_SLUG );
	}

	private function is_settings_screen( string $hook_suffix ): bool {
		return str_contains( $hook_suffix, Admin_Menu::MENU_SLUG . '-settings' );
	}
}

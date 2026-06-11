<?php
/**
 * Enqueue assets on the frontend upload portal.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Frontend;

use Tucursillo\AcademicSystem\Api\Lesson_Ajax_Handler;
use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\AI\Content_Improvement_Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads CSS/JS only on the teacher upload page.
 */
final class Frontend_Assets {

	private Frontend_Portal $portal;

	public function __construct( Frontend_Portal $portal ) {
		$this->portal = $portal;
	}

	/**
	 * Registers hooks.
	 */
	public function register_hooks(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueues portal assets.
	 */
	public function enqueue(): void {
		if ( ! $this->portal->is_upload_page() ) {
			return;
		}

		wp_enqueue_style(
			'tas-portal',
			\TAS_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			\TAS_VERSION
		);

		wp_enqueue_style(
			'tas-portal-layout',
			\TAS_PLUGIN_URL . 'assets/css/portal.css',
			array( 'tas-portal' ),
			\TAS_VERSION
		);

		wp_enqueue_script(
			'tas-portal',
			\TAS_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			\TAS_VERSION,
			true
		);

		wp_localize_script(
			'tas-portal',
			'tasAdmin',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'ajaxNonce' => wp_create_nonce( Lesson_Ajax_Handler::NONCE_ACTION ),
				'restUrl'   => esc_url_raw( rest_url( Constants::REST_NAMESPACE ) ),
				'restNonce'     => wp_create_nonce( 'wp_rest' ),
				'aiConfigured'  => class_exists( Content_Improvement_Service::class )
					&& Content_Improvement_Service::is_configured(),
				'i18n'          => array(
					'uploadQueued'   => __( 'Vista previa generada.', Constants::TEXT_DOMAIN ),
					'uploadError'    => __( 'Ocurrió un error. Intentá de nuevo.', Constants::TEXT_DOMAIN ),
					'queuing'        => __( 'Generando vista previa…', Constants::TEXT_DOMAIN ),
					'nextSteps'      => '',
					'publish'        => __( 'Publicar lección', Constants::TEXT_DOMAIN ),
					'publishing'     => __( 'Publicando…', Constants::TEXT_DOMAIN ),
					'published'      => __( 'Lección publicada correctamente.', Constants::TEXT_DOMAIN ),
					'previewTitle'   => __( 'Descripción de la lección (podés editarla)', Constants::TEXT_DOMAIN ),
					'back'           => __( 'Volver', Constants::TEXT_DOMAIN ),
					'aiEmpty'        => __( 'Escribí o generá primero una descripción.', Constants::TEXT_DOMAIN ),
					'aiError'        => __( 'No se pudo procesar con IA. Intentá de nuevo.', Constants::TEXT_DOMAIN ),
					'aiProcessing'   => __( 'Procesando con IA…', Constants::TEXT_DOMAIN ),
					'aiNotConfigured'=> __( 'La API de OpenAI no está configurada. Contactá al administrador del sitio.', Constants::TEXT_DOMAIN ),
					'missingMaterial'=> __( 'Subí un archivo o pegá un enlace de video (Vimeo o Google Drive).', Constants::TEXT_DOMAIN ),
				),
			)
		);
	}
}

<?php
/**
 * Admin menu registration.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Admin;

use Tucursillo\AcademicSystem\Api\Settings_Ajax_Handler;
use Tucursillo\AcademicSystem\Frontend\Frontend_Portal;
use Tucursillo\AcademicSystem\Includes\Capabilities;
use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\AI\Content_Improvement_Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Tucursillo Academic admin menu and subpages.
 */
final class Admin_Menu {

	public const MENU_SLUG = 'tucursillo-academic';

	/**
	 * Registers WordPress admin menu hooks.
	 */
	public function register_hooks(): void {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Registers plugin options for the settings screen.
	 */
	public function register_settings(): void {
		register_setting(
			'tas_settings',
			'tas_openai_api_key',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_openai_api_key' ),
				'default'           => '',
			)
		);

		register_setting(
			'tas_settings',
			'tas_institution_name',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => 'Tucursillo',
			)
		);
	}

	/**
	 * Sanitizes API key; keeps existing value if field left blank on save.
	 *
	 * @param mixed $value Submitted value.
	 */
	public function sanitize_openai_api_key( $value ): string {
		if ( defined( 'TAS_OPENAI_API_KEY' ) ) {
			return (string) get_option( 'tas_openai_api_key', '' );
		}

		$value = is_string( $value ) ? trim( sanitize_text_field( $value ) ) : '';

		if ( '' === $value ) {
			$existing = get_option( 'tas_openai_api_key', '' );
			return is_string( $existing ) ? $existing : '';
		}

		return $value;
	}

	/**
	 * Adds top-level and dashboard submenu.
	 */
	public function register_menus(): void {
		add_menu_page(
			__( 'Tucursillo Academic', Constants::TEXT_DOMAIN ),
			__( 'Tucursillo Academic', Constants::TEXT_DOMAIN ),
			Constants::CAP_UPLOAD,
			self::MENU_SLUG,
			array( $this, 'render_dashboard' ),
			'dashicons-welcome-learn-more',
			30
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'Dashboard', Constants::TEXT_DOMAIN ),
			__( 'Dashboard', Constants::TEXT_DOMAIN ),
			Constants::CAP_UPLOAD,
			self::MENU_SLUG,
			array( $this, 'render_dashboard' )
		);

		if ( Capabilities::current_user_can_manage() ) {
			add_submenu_page(
				self::MENU_SLUG,
				__( 'Settings', Constants::TEXT_DOMAIN ),
				__( 'Settings', Constants::TEXT_DOMAIN ),
				Constants::CAP_MANAGE,
				self::MENU_SLUG . '-settings',
				array( $this, 'render_settings' )
			);
		}
	}

	/**
	 * Renders the main upload dashboard.
	 */
	public function render_dashboard(): void {
		if ( ! Capabilities::current_user_can_upload() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', Constants::TEXT_DOMAIN ) );
		}

		tas_include_template( 'admin/views/dashboard.php' );
	}

	/**
	 * Renders plugin settings (placeholder for Phase 1).
	 */
	public function render_settings(): void {
		if ( ! Capabilities::current_user_can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', Constants::TEXT_DOMAIN ) );
		}

		$ai_available    = class_exists( Content_Improvement_Service::class );
		$api_key         = $ai_available ? Content_Improvement_Service::get_api_key() : '';
		$stored_option   = (string) get_option( 'tas_openai_api_key', '' );
		$from_wp_config  = $ai_available && Content_Improvement_Service::get_key_source_label() === 'wp-config';
		$is_configured   = $ai_available && Content_Improvement_Service::is_configured();
		$institution     = (string) get_option( 'tas_institution_name', 'Tucursillo' );
		?>
		<div class="wrap tas-settings">
			<h1><?php esc_html_e( 'Tucursillo Academic — Configuración', Constants::TEXT_DOMAIN ); ?></h1>

			<div class="tas-settings__status <?php echo $is_configured ? 'is-ok' : 'is-warn'; ?>">
				<?php if ( $is_configured ) : ?>
					<strong><?php esc_html_e( 'OpenAI: configurado', Constants::TEXT_DOMAIN ); ?></strong>
					<?php if ( $from_wp_config ) : ?>
						<span><?php esc_html_e( '(clave en wp-config.php)', Constants::TEXT_DOMAIN ); ?></span>
					<?php else : ?>
						<code><?php echo esc_html( $ai_available ? Content_Improvement_Service::mask_api_key( $api_key ) : '' ); ?></code>
					<?php endif; ?>
				<?php else : ?>
					<strong><?php esc_html_e( 'OpenAI: sin configurar', Constants::TEXT_DOMAIN ); ?></strong>
					<span><?php esc_html_e( 'Los botones de IA en /subir-material/ no funcionarán hasta guardar una API key.', Constants::TEXT_DOMAIN ); ?></span>
				<?php endif; ?>
			</div>

			<div class="tas-settings__help notice notice-info inline">
				<p><strong><?php esc_html_e( 'Cómo obtener la API key', Constants::TEXT_DOMAIN ); ?></strong></p>
				<ol>
					<li>
						<?php
						echo wp_kses(
							sprintf(
								/* translators: %s: link to OpenAI API keys page */
								__( 'Entrá a %s e iniciá sesión.', Constants::TEXT_DOMAIN ),
								'<a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener">platform.openai.com/api-keys</a>'
							),
							array(
								'a' => array(
									'href'   => true,
									'target' => true,
									'rel'    => true,
								),
							)
						);
						?>
					</li>
					<li><?php esc_html_e( 'Creá una clave nueva (Create new secret key).', Constants::TEXT_DOMAIN ); ?></li>
					<li><?php esc_html_e( 'Copiá la clave (empieza con sk-…) y pegala abajo.', Constants::TEXT_DOMAIN ); ?></li>
					<li><?php esc_html_e( 'Guardá los cambios y usá «Probar conexión».', Constants::TEXT_DOMAIN ); ?></li>
				</ol>
			</div>

			<p>
				<strong><?php esc_html_e( 'Portal de carga:', Constants::TEXT_DOMAIN ); ?></strong>
				<a href="<?php echo esc_url( Frontend_Portal::get_upload_page_url() ); ?>" target="_blank" rel="noopener">
					<?php echo esc_html( Frontend_Portal::get_upload_page_url() ); ?>
				</a>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'tas_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="tas_openai_api_key"><?php esc_html_e( 'OpenAI API Key', Constants::TEXT_DOMAIN ); ?></label>
						</th>
						<td>
							<?php if ( $from_wp_config ) : ?>
								<p class="description">
									<?php esc_html_e( 'La clave está definida en wp-config.php (TAS_OPENAI_API_KEY). El campo de abajo no se usa.', Constants::TEXT_DOMAIN ); ?>
								</p>
								<input type="text" class="regular-text" disabled value="<?php echo esc_attr( $ai_available ? Content_Improvement_Service::mask_api_key( $api_key ) : '' ); ?>" />
							<?php else : ?>
								<input
									type="password"
									id="tas_openai_api_key"
									name="tas_openai_api_key"
									value=""
									class="regular-text"
									placeholder="<?php echo esc_attr( $stored_option && $ai_available ? Content_Improvement_Service::mask_api_key( $stored_option ) : 'sk-...' ); ?>"
									autocomplete="off"
								/>
								<p class="description">
									<?php esc_html_e( 'Dejá el campo vacío al guardar para mantener la clave actual. Pegá una clave nueva solo si querés reemplazarla.', Constants::TEXT_DOMAIN ); ?>
								</p>
								<p>
									<button type="button" class="button" id="tas-test-openai">
										<?php esc_html_e( 'Probar conexión con OpenAI', Constants::TEXT_DOMAIN ); ?>
									</button>
									<span id="tas-test-openai-result" class="tas-settings__test-result" aria-live="polite"></span>
								</p>
							<?php endif; ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="tas_institution_name"><?php esc_html_e( 'Nombre de la institución', Constants::TEXT_DOMAIN ); ?></label>
						</th>
						<td>
							<input
								type="text"
								id="tas_institution_name"
								name="tas_institution_name"
								value="<?php echo esc_attr( $institution ); ?>"
								class="regular-text"
							/>
						</td>
					</tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}

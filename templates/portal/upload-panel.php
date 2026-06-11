<?php
/**
 * Upload panel — shared admin & frontend.
 *
 * @package TucursilloAcademicSystem
 * @var bool $is_frontend True when rendered on the public portal.
 */

declare(strict_types=1);

use Tucursillo\AcademicSystem\Frontend\Frontend_Portal;
use Tucursillo\AcademicSystem\Includes\Constants;
use Tucursillo\AcademicSystem\Services\LearnDash\Course_Catalog;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_frontend = isset( $is_frontend ) && $is_frontend;
$wrapper     = $is_frontend ? 'tas-portal tas-portal--public' : 'wrap tas-admin tas-portal';
$courses     = Course_Catalog::get_published_courses();
$user        = wp_get_current_user();
?>
<div class="<?php echo esc_attr( $wrapper ); ?>">
	<?php if ( $is_frontend ) : ?>
		<header class="tas-portal__hero">
			<p class="tas-portal__eyebrow"><?php esc_html_e( 'Panel docente', Constants::TEXT_DOMAIN ); ?></p>
			<h1 class="tas-portal__title"><?php esc_html_e( 'Subir materiales académicos', Constants::TEXT_DOMAIN ); ?></h1>
			<p class="tas-portal__subtitle">
				<?php
				printf(
					/* translators: %s: user display name */
					esc_html__( 'Hola %s. Elegí el curso, subí el archivo, revisá la descripción y publicá la lección.', Constants::TEXT_DOMAIN ),
					esc_html( $user->display_name )
				);
				?>
			</p>
		</header>
	<?php else : ?>
		<h1><?php esc_html_e( 'Tucursillo Academic', Constants::TEXT_DOMAIN ); ?></h1>
		<p class="tas-admin__intro">
			<?php esc_html_e( 'Portal público de carga:', Constants::TEXT_DOMAIN ); ?>
			<a href="<?php echo esc_url( Frontend_Portal::get_upload_page_url() ); ?>" target="_blank" rel="noopener">
				<?php echo esc_html( Frontend_Portal::get_upload_page_url() ); ?>
			</a>
		</p>
	<?php endif; ?>

	<div class="tas-portal__shell">
		<ol class="tas-steps-indicator" aria-label="<?php esc_attr_e( 'Pasos', Constants::TEXT_DOMAIN ); ?>">
			<li class="tas-steps-indicator__item is-active" data-step="1">
				<span class="tas-steps-indicator__num">1</span>
				<span class="tas-steps-indicator__label"><?php esc_html_e( 'Datos y archivo', Constants::TEXT_DOMAIN ); ?></span>
			</li>
			<li class="tas-steps-indicator__item" data-step="2">
				<span class="tas-steps-indicator__num">2</span>
				<span class="tas-steps-indicator__label"><?php esc_html_e( 'Revisar y publicar', Constants::TEXT_DOMAIN ); ?></span>
			</li>
		</ol>

		<div id="tas-global-notice" class="tas-notice tas-notice--error" hidden role="alert"></div>

		<div id="tas-step-upload" class="tas-card">
			<h2 class="tas-card__title"><?php esc_html_e( 'Datos de la lección', Constants::TEXT_DOMAIN ); ?></h2>

			<form id="tas-upload-form" class="tas-upload-form" enctype="multipart/form-data">
				<div class="tas-form-grid">
					<div class="tas-field tas-field--full">
						<label for="tas-course-id"><?php esc_html_e( 'Curso', Constants::TEXT_DOMAIN ); ?></label>
						<select id="tas-course-id" name="course_id" required>
							<option value=""><?php esc_html_e( '— Seleccioná un curso —', Constants::TEXT_DOMAIN ); ?></option>
							<?php foreach ( $courses as $course ) : ?>
								<option value="<?php echo esc_attr( (string) $course['id'] ); ?>">
									<?php echo esc_html( $course['title'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<?php if ( empty( $courses ) ) : ?>
							<span class="tas-field__hint tas-field__hint--warn">
								<?php esc_html_e( 'No hay cursos publicados en LearnDash o el plugin no está activo.', Constants::TEXT_DOMAIN ); ?>
							</span>
						<?php endif; ?>
					</div>

					<div class="tas-field">
						<label for="tas-lesson-title"><?php esc_html_e( 'Título de la lección', Constants::TEXT_DOMAIN ); ?></label>
						<input type="text" id="tas-lesson-title" name="lesson_title" required placeholder="<?php esc_attr_e( 'Ej: Clase 3 — Fenoles', Constants::TEXT_DOMAIN ); ?>" />
					</div>

					<div class="tas-field">
						<label for="tas-section-name"><?php esc_html_e( 'Sección (opcional)', Constants::TEXT_DOMAIN ); ?></label>
						<input type="text" id="tas-section-name" name="section_name" placeholder="<?php esc_attr_e( 'Ej: Unidad 2', Constants::TEXT_DOMAIN ); ?>" />
					</div>

					<div class="tas-field tas-field--full">
						<label for="tas-video-url"><?php esc_html_e( 'Enlace del video (opcional)', Constants::TEXT_DOMAIN ); ?></label>
						<input
							type="url"
							id="tas-video-url"
							name="video_url"
							placeholder="<?php esc_attr_e( 'https://vimeo.com/… o https://drive.google.com/…', Constants::TEXT_DOMAIN ); ?>"
						/>
						<span class="tas-field__hint">
							<?php esc_html_e( 'Vimeo o Google Drive. Podés usar solo el enlace, solo el archivo, o ambos.', Constants::TEXT_DOMAIN ); ?>
						</span>
					</div>

					<div class="tas-field tas-field--full">
						<label for="tas-file"><?php esc_html_e( 'Archivo de apoyo (opcional)', Constants::TEXT_DOMAIN ); ?></label>
						<div class="tas-file-drop">
							<input
								type="file"
								id="tas-file"
								name="file"
								class="tas-file-drop__input"
								accept=".mp4,.mov,.pdf,.docx,.pptx,.zip,.jpg,.jpeg,.png"
							/>
							<label for="tas-file" class="tas-file-drop__label">
								<span class="tas-file-drop__icon" aria-hidden="true">📎</span>
								<span class="tas-file-drop__text" id="tas-file-label"><?php esc_html_e( 'Seleccioná o arrastrá un archivo', Constants::TEXT_DOMAIN ); ?></span>
								<span class="tas-file-drop__hint"><?php esc_html_e( 'MP4, PDF, PPTX, DOCX, ZIP, JPG, PNG', Constants::TEXT_DOMAIN ); ?></span>
							</label>
						</div>
					</div>
				</div>

				<div class="tas-upload-form__actions">
					<button type="submit" id="tas-submit" class="tas-btn tas-btn--primary">
						<span id="tas-submit-label"><?php esc_html_e( 'Generar vista previa', Constants::TEXT_DOMAIN ); ?></span>
						<span id="tas-submit-loading" hidden><?php esc_html_e( 'Generando…', Constants::TEXT_DOMAIN ); ?></span>
					</button>
				</div>
			</form>
		</div>

		<div id="tas-step-preview" class="tas-card" hidden>
			<h2 class="tas-card__title"><?php esc_html_e( 'Revisá la descripción', Constants::TEXT_DOMAIN ); ?></h2>
			<p class="tas-card__desc"><?php esc_html_e( 'Podés editar el texto antes de publicar. La lección quedará visible de inmediato.', Constants::TEXT_DOMAIN ); ?></p>

			<label for="tas-lesson-content" class="tas-label-block"><?php esc_html_e( 'Descripción de la lección', Constants::TEXT_DOMAIN ); ?></label>
			<div class="tas-content-editor">
				<div class="tas-content-editor__toolbar" role="toolbar" aria-label="<?php esc_attr_e( 'Asistente de redacción', Constants::TEXT_DOMAIN ); ?>">
					<button type="button" id="tas-ai-improve" class="tas-btn tas-btn--ai tas-btn--sm">
						<?php esc_html_e( 'Mejorar redacción', Constants::TEXT_DOMAIN ); ?>
					</button>
					<button type="button" id="tas-ai-complete" class="tas-btn tas-btn--ai tas-btn--sm">
						<?php esc_html_e( 'Completar con IA', Constants::TEXT_DOMAIN ); ?>
					</button>
					<span id="tas-ai-loading" class="tas-content-editor__loading" hidden><?php esc_html_e( 'Procesando con IA…', Constants::TEXT_DOMAIN ); ?></span>
					<?php if ( current_user_can( Constants::CAP_MANAGE ) ) : ?>
						<span id="tas-ai-config-hint" class="tas-content-editor__hint" hidden>
							<?php
							printf(
								/* translators: %s: settings page path */
								esc_html__( 'Configurá la API en Tucursillo Academic → Settings o definí TAS_OPENAI_API_KEY en wp-config.php.', Constants::TEXT_DOMAIN )
							);
							?>
						</span>
					<?php endif; ?>
				</div>
				<textarea id="tas-lesson-content" class="tas-lesson-content" rows="14" placeholder="<?php esc_attr_e( 'Editá la descripción de la lección…', Constants::TEXT_DOMAIN ); ?>"></textarea>
			</div>
			<div id="tas-notice-ai-error" class="tas-notice tas-notice--error tas-notice--inline" hidden role="alert"></div>

			<div class="tas-upload-form__actions tas-upload-form__actions--split">
				<button type="button" id="tas-back" class="tas-btn tas-btn--ghost"><?php esc_html_e( 'Volver', Constants::TEXT_DOMAIN ); ?></button>
				<button type="button" id="tas-publish" class="tas-btn tas-btn--primary">
					<span id="tas-publish-label"><?php esc_html_e( 'Publicar lección', Constants::TEXT_DOMAIN ); ?></span>
					<span id="tas-publish-loading" hidden><?php esc_html_e( 'Publicando…', Constants::TEXT_DOMAIN ); ?></span>
				</button>
			</div>

			<div id="tas-notice-success" class="tas-notice tas-notice--success" hidden></div>
			<div id="tas-notice-publish-error" class="tas-notice tas-notice--error" hidden></div>
		</div>

		<?php if ( ! $is_frontend ) : ?>
		<div class="tas-card tas-card--muted">
			<h2 class="tas-card__title"><?php esc_html_e( 'Estado del sistema', Constants::TEXT_DOMAIN ); ?></h2>
			<p id="tas-health-checking"><?php esc_html_e( 'Comprobando API…', Constants::TEXT_DOMAIN ); ?></p>
			<p id="tas-health-status" hidden></p>
		</div>
		<?php endif; ?>
	</div>
</div>

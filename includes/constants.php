<?php
/**
 * Plugin-wide constants.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Holds shared constant values for the plugin.
 */
final class Constants {

	public const TEXT_DOMAIN = 'tucursillo-academic-system';

	public const CAP_MANAGE   = 'manage_tucursillo_academic';
	public const CAP_UPLOAD   = 'upload_academic_materials';

	public const REST_NAMESPACE = 'tucursillo-academic/v1';

	public const UPLOAD_PAGE_SLUG      = 'subir-material';
	public const OPTION_UPLOAD_PAGE_ID = 'tas_upload_page_id';

	/** Post meta keys (LearnDash posts and attachments). */
	public const META_TEACHER_ID        = '_tas_teacher_id';
	public const META_AI_SUMMARY        = '_tas_ai_summary';
	public const META_UPLOAD_STATUS     = '_tas_upload_status';
	public const META_GENERATED_CONTENT = '_tas_generated_content';
	public const META_TRANSCRIPTION     = '_tas_transcription';
	public const META_COURSE_ID         = '_tas_course_id';
	public const META_LESSON_ID         = '_tas_lesson_id';
	public const META_VIDEO_URL         = '_tas_video_url';

	/** Upload attachment meta. */
	public const META_FILE_TYPE   = '_tas_file_type';
	public const META_FILE_SIZE   = '_tas_file_size';
	public const META_DURATION    = '_tas_duration';
	public const META_AI_TAGS     = '_tas_ai_tags';

	/** Background job statuses. */
	public const JOB_STATUS_PENDING    = 'pending';
	public const JOB_STATUS_PROCESSING = 'processing';
	public const JOB_STATUS_COMPLETED  = 'completed';
	public const JOB_STATUS_FAILED     = 'failed';

	/** Allowed MIME extensions (validated in Upload_Validator). */
	public const ALLOWED_EXTENSIONS = array(
		'mp4',
		'mov',
		'pdf',
		'docx',
		'pptx',
		'zip',
		'jpg',
		'jpeg',
		'png',
	);
}

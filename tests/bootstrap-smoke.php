<?php
/**
 * Local smoke test (run: php tests/bootstrap-smoke.php).
 */

define( 'ABSPATH', '/tmp/' );

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) { // phpcs:ignore
}

function plugin_dir_path( $file ) {
	return dirname( $file ) . '/';
}

$root = dirname( __DIR__ ) . '/';

define( 'TAS_VERSION', '0.1.0' );
define( 'TAS_PLUGIN_DIR', $root );
define( 'TAS_PLUGIN_BASENAME', 'tucursillo-academic-system/tucursillo-academic-system.php' );

require $root . 'includes/constants.php';
require $root . 'includes/class-autoloader.php';

Tucursillo\AcademicSystem\Includes\Autoloader::register();

$checks = array(
	'Tucursillo\AcademicSystem\Includes\Plugin',
	'Tucursillo\AcademicSystem\Includes\Activator',
	'Tucursillo\AcademicSystem\Api\Rest_Bootstrap',
	'Tucursillo\AcademicSystem\Api\Rest_Controller',
	'Tucursillo\AcademicSystem\Api\Controllers\Health_Controller',
	'Tucursillo\AcademicSystem\Api\Controllers\Upload_Controller',
	'Tucursillo\AcademicSystem\Background_Jobs\Job_Queue',
	'Tucursillo\AcademicSystem\Background_Jobs\Handlers\Process_Upload_Job_Handler',
	'Tucursillo\AcademicSystem\Services\LearnDash\LearnDash_Service',
	'Tucursillo\AcademicSystem\Services\AI\Providers\OpenAI_Provider',
);

foreach ( $checks as $class ) {
	if ( ! class_exists( $class ) ) {
		fwrite( STDERR, "MISSING: {$class}\n" );
		exit( 1 );
	}
}

new Tucursillo\AcademicSystem\Api\Rest_Bootstrap();
new Tucursillo\AcademicSystem\Background_Jobs\Job_Queue();

echo "OK\n";

<?php
/**
 * Standalone health check — visit while logged in as admin:
 * /wp-content/plugins/tucursillo-academic-system/health-check.php
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

header( 'Content-Type: text/plain; charset=utf-8' );

$wp_load = null;
$dir     = __DIR__;

for ( $i = 0; $i < 6; $i++ ) {
	$candidate = $dir . '/wp-load.php';
	if ( is_readable( $candidate ) ) {
		$wp_load = $candidate;
		break;
	}
	$parent = dirname( $dir );
	if ( $parent === $dir ) {
		break;
	}
	$dir = $parent;
}

if ( null === $wp_load ) {
	echo "ERROR: wp-load.php not found\n";
	exit( 1 );
}

require $wp_load;

if ( ! current_user_can( 'manage_options' ) ) {
	echo "ERROR: Login as administrator first.\n";
	exit( 1 );
}

echo "PHP: " . PHP_VERSION . "\n";
echo "Plugin version: " . ( defined( 'TAS_VERSION' ) ? TAS_VERSION : 'unknown' ) . "\n\n";

if ( ! function_exists( 'tas_plugin_files_complete' ) ) {
	echo "ERROR: Plugin bootstrap not loaded. Is the plugin active?\n";
	exit( 1 );
}

if ( ! tas_plugin_files_complete() ) {
	echo "MISSING FILES:\n";
	if ( class_exists( 'Tucursillo\AcademicSystem\Includes\Plugin_Files' ) ) {
		foreach ( Tucursillo\AcademicSystem\Includes\Plugin_Files::missing_files() as $file ) {
			echo " - {$file}\n";
		}
	}
	exit( 1 );
}

echo "All required files: OK\n";

$classes = array(
	'Tucursillo\AcademicSystem\Includes\Plugin',
	'Tucursillo\AcademicSystem\Api\Lesson_Ajax_Handler',
	'Tucursillo\AcademicSystem\Api\Settings_Ajax_Handler',
	'Tucursillo\AcademicSystem\Services\AI\Content_Improvement_Service',
	'Tucursillo\AcademicSystem\Services\LearnDash\Course_Section_Manager',
);

foreach ( $classes as $class ) {
	echo ( class_exists( $class ) ? 'OK' : 'MISSING' ) . " class: {$class}\n";
}

echo "\nOpenAI configured: ";
if ( class_exists( 'Tucursillo\AcademicSystem\Services\AI\Content_Improvement_Service' ) ) {
	echo Tucursillo\AcademicSystem\Services\AI\Content_Improvement_Service::is_configured() ? 'yes' : 'no';
} else {
	echo 'n/a';
}
echo "\n\nDONE.\n";

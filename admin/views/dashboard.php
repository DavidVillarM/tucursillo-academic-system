<?php
/**
 * Admin dashboard — links to public portal and embeds upload panel.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$is_frontend = false;
tas_include_template( 'templates/portal/upload-panel.php' );

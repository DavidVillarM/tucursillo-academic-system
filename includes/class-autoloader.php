<?php
/**
 * PSR-4-style autoloader for plugin classes.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Includes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Maps namespaced classes to class-{name}.php files under TAS_PLUGIN_DIR.
 */
final class Autoloader {

	private const NAMESPACE_PREFIX = 'Tucursillo\\AcademicSystem\\';

	/**
	 * Registers the autoloader.
	 */
	public static function register(): void {
		spl_autoload_register( array( self::class, 'load' ) );
	}

	/**
	 * Loads a class file if it exists.
	 *
	 * @param string $class Fully qualified class name.
	 */
	public static function load( string $class ): void {
		if ( ! str_starts_with( $class, self::NAMESPACE_PREFIX ) ) {
			return;
		}

		$relative = substr( $class, strlen( self::NAMESPACE_PREFIX ) );
		$parts    = explode( '\\', $relative );
		$short    = array_pop( $parts );

		$subdir = '';
		if ( ! empty( $parts ) ) {
			$segments = array_map(
				static function ( string $part ): string {
					return strtolower( str_replace( '_', '-', $part ) );
				},
				$parts
			);
			$subdir = implode( '/', $segments ) . '/';
		}

		$base = strtolower( str_replace( '_', '-', $short ) );

		if ( str_starts_with( $short, 'Interface_' ) ) {
			$file = 'interface-' . substr( $base, strlen( 'interface-' ) ) . '.php';
		} elseif ( str_ends_with( $short, '_Interface' ) ) {
			$file = 'interface-' . substr( $base, 0, -strlen( '-interface' ) ) . '.php';
		} else {
			$file = 'class-' . $base . '.php';
		}

		$path = \TAS_PLUGIN_DIR . $subdir . $file;

		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
}

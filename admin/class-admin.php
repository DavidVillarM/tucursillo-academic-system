<?php
/**
 * Admin area bootstrap.
 *
 * @package TucursilloAcademicSystem
 */

declare(strict_types=1);

namespace Tucursillo\AcademicSystem\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers admin menus, assets, and screens.
 */
final class Admin {

	private Admin_Menu $menu;

	private Admin_Assets $assets;

	public function __construct() {
		$this->menu   = new Admin_Menu();
		$this->assets = new Admin_Assets();
	}

	/**
	 * Hooks admin components.
	 */
	public function register_hooks(): void {
		$this->menu->register_hooks();
		$this->assets->register_hooks();
	}
}

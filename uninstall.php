<?php
/**
 * Deleting the plugin removes the Menu editor role and the menu capabilities it added to roles.
 * Menus and restaurant details stay in the database.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;
require_once __DIR__ . '/includes/class-armenus-roles.php';
ARMenus_Roles::uninstall();

<?php
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once plugin_dir_path(__FILE__) . 'includes/class-database.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-roles.php';

NSOL_SEO_Roles::remove_roles();
NSOL_SEO_Database::uninstall();

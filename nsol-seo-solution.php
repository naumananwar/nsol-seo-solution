<?php
/**
 * Plugin Name: NSOL SEO Solution
 * Plugin URI:  https://nsol.io/nsol-seo-solution
 * Description: Advanced WordPress SEO plugin with competitor analysis, AI-powered suggestions, keyword research, and automated audits.
 * Version:     1.0.0
 * Author:      NSOL
 * Author URI:  https://nsol.io
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: nsol-seo
 * Domain Path: /languages
 * Requires PHP: 7.4
 * Requires WP:  5.6
 */

defined('ABSPATH') || exit;

define('NSOL_SEO_VERSION', '1.0.0');
define('NSOL_SEO_FILE', __FILE__);
define('NSOL_SEO_DIR', plugin_dir_path(__FILE__));
define('NSOL_SEO_URL', plugin_dir_url(__FILE__));
define('NSOL_SEO_BASENAME', plugin_basename(__FILE__));

define('NSOL_SEO_TABLE_SCORES', 'nsol_seo_scores');
define('NSOL_SEO_TABLE_COMPETITORS', 'nsol_seo_competitors');
define('NSOL_SEO_TABLE_SUGGESTIONS', 'nsol_seo_suggestions');
define('NSOL_SEO_TABLE_KEYWORDS', 'nsol_seo_keywords');
define('NSOL_SEO_TABLE_KEYWORD_RANKINGS', 'nsol_seo_keyword_rankings');
define('NSOL_SEO_TABLE_ALERTS', 'nsol_seo_alerts');
define('NSOL_SEO_TABLE_REPORTS', 'nsol_seo_reports');
define('NSOL_SEO_TABLE_CACHE', 'nsol_seo_cache');
define('NSOL_SEO_TABLE_BACKLINK_CHECKS', 'nsol_seo_backlink_checks');
define('NSOL_SEO_TABLE_PAGE_SPEED', 'nsol_seo_page_speed');
define('NSOL_SEO_TABLE_AUDIT_LOG', 'nsol_seo_audit_log');

define('NSOL_SEO_MIN_PHP', '7.4');
define('NSOL_SEO_MIN_WP', '5.6');

if (version_compare(PHP_VERSION, NSOL_SEO_MIN_PHP, '<')) {
    add_action('admin_notices', function () {
        echo '<div class="notice notice-error"><p>' .
            sprintf(esc_html__('NSOL SEO Solution requires PHP %s or higher.', 'nsol-seo'), NSOL_SEO_MIN_PHP) .
            '</p></div>';
    });
    return;
}

require_once NSOL_SEO_DIR . 'includes/class-helpers.php';
require_once NSOL_SEO_DIR . 'includes/class-database.php';
require_once NSOL_SEO_DIR . 'includes/class-roles.php';
require_once NSOL_SEO_DIR . 'includes/class-cache.php';
require_once NSOL_SEO_DIR . 'includes/class-ai-integration.php';
require_once NSOL_SEO_DIR . 'includes/class-competitor-analyzer.php';
require_once NSOL_SEO_DIR . 'includes/class-seo-auditor.php';
require_once NSOL_SEO_DIR . 'includes/class-keyword-research.php';
require_once NSOL_SEO_DIR . 'includes/class-auto-fixer.php';
require_once NSOL_SEO_DIR . 'includes/class-email-alerts.php';
require_once NSOL_SEO_DIR . 'includes/class-report-export.php';
require_once NSOL_SEO_DIR . 'includes/class-meta-boxes.php';
require_once NSOL_SEO_DIR . 'includes/class-ajax-handler.php';
require_once NSOL_SEO_DIR . 'includes/class-admin.php';

register_activation_hook(__FILE__, ['NSOL_SEO_Database', 'activate']);
register_deactivation_hook(__FILE__, ['NSOL_SEO_Database', 'deactivate']);

add_action('plugins_loaded', function () {
    load_plugin_textdomain('nsol-seo', false, dirname(NSOL_SEO_BASENAME) . '/languages');

    NSOL_SEO_Roles::add_roles();
    new NSOL_SEO_Meta_Boxes();
    new NSOL_SEO_Admin();
    new NSOL_SEO_Ajax_Handler();
    new NSOL_SEO_Email_Alerts();
    new NSOL_SEO_Auto_Fixer();
});

add_action('init', function () {
    if (!wp_next_scheduled('nsol_seo_daily_audit')) {
        wp_schedule_event(time(), 'daily', 'nsol_seo_daily_audit');
    }
    if (!wp_next_scheduled('nsol_seo_weekly_report')) {
        wp_schedule_event(time(), 'weekly', 'nsol_seo_weekly_report');
    }
    if (!wp_next_scheduled('nsol_seo_cleanup_cache')) {
        wp_schedule_event(time(), 'daily', 'nsol_seo_cleanup_cache');
    }
});

add_action('nsol_seo_daily_audit', function () {
    $auditor = new NSOL_SEO_Auditor();
    $auditor->run_audit();
});

add_action('nsol_seo_weekly_report', function () {
    $alerts = new NSOL_SEO_Email_Alerts();
    $alerts->send_weekly_report();
});

add_action('nsol_seo_cleanup_cache', function () {
    NSOL_SEO_Cache::cleanup();
});

add_filter('plugin_action_links_' . NSOL_SEO_BASENAME, function ($links) {
    $settings = '<a href="' . admin_url('admin.php?page=nsol-seo-settings') . '">' .
        esc_html__('Settings', 'nsol-seo') . '</a>';
    $dashboard = '<a href="' . admin_url('admin.php?page=nsol-seo') . '">' .
        esc_html__('Dashboard', 'nsol-seo') . '</a>';
    array_unshift($links, $dashboard, $settings);
    return $links;
});

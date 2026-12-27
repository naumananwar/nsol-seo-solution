<?php
/**
 * Plugin Name: NSOL SEO Solution
 * Plugin URI:  https://nsol.io/nsol-seo-solution
 * Description: Titles, descriptions, product data and sitemap rules for WordPress and WooCommerce shops, with audits, keyword research and competitor analysis.
 * Version:     1.1.0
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

define('NSOL_SEO_VERSION', '1.1.0');
define('NSOL_SEO_FILE', __FILE__);
define('NSOL_SEO_DIR', plugin_dir_path(__FILE__));
define('NSOL_SEO_URL', plugin_dir_url(__FILE__));
define('NSOL_SEO_BASENAME', plugin_basename(__FILE__));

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
require_once NSOL_SEO_DIR . 'includes/class-shop-settings.php';
require_once NSOL_SEO_DIR . 'includes/class-page.php';
require_once NSOL_SEO_DIR . 'includes/class-head.php';
require_once NSOL_SEO_DIR . 'includes/class-schema.php';
require_once NSOL_SEO_DIR . 'includes/class-sitemap.php';
require_once NSOL_SEO_DIR . 'includes/class-term-fields.php';
require_once NSOL_SEO_DIR . 'includes/class-meta-boxes.php';
require_once NSOL_SEO_DIR . 'includes/class-ajax-handler.php';
require_once NSOL_SEO_DIR . 'includes/class-admin.php';

register_activation_hook(__FILE__, ['NSOL_SEO_Database', 'activate']);
register_deactivation_hook(__FILE__, ['NSOL_SEO_Database', 'deactivate']);

add_action('plugins_loaded', function () {
    load_plugin_textdomain('nsol-seo', false, dirname(NSOL_SEO_BASENAME) . '/languages');

    new NSOL_SEO_Head();
    new NSOL_SEO_Schema();
    new NSOL_SEO_Sitemap();
    new NSOL_SEO_Term_Fields();
    new NSOL_SEO_Meta_Boxes();
    new NSOL_SEO_Admin();
    new NSOL_SEO_Ajax_Handler();
    new NSOL_SEO_Email_Alerts();
});

add_action('init', function () {
    if (get_option('nsol_seo_version') !== NSOL_SEO_VERSION) NSOL_SEO_Database::upgrade();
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

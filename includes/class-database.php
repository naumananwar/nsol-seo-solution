<?php
defined('ABSPATH') || exit;

// Kept here because uninstall.php loads this file without the main plugin file.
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

class NSOL_SEO_Database
{
    private static $tables = [];

    public static function get_table($name)
    {
        global $wpdb;
        return $wpdb->prefix . $name;
    }

    public static function activate()
    {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();

        $tables = [
            NSOL_SEO_TABLE_SCORES => "CREATE TABLE IF NOT EXISTS {table} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                page_url TEXT NOT NULL,
                seo_score DECIMAL(5,2) DEFAULT 0.00,
                readability_score DECIMAL(5,2) DEFAULT 0.00,
                performance_score DECIMAL(5,2) DEFAULT 0.00,
                mobile_score DECIMAL(5,2) DEFAULT 0.00,
                meta_status TEXT,
                headings_status TEXT,
                images_status TEXT,
                links_status TEXT,
                backlink_score DECIMAL(5,2) DEFAULT 0.00,
                keyword_score DECIMAL(5,2) DEFAULT 0.00,
                technical_score DECIMAL(5,2) DEFAULT 0.00,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_page_url (page_url(191)),
                INDEX idx_created (created_at)
            ) $charset;",

            NSOL_SEO_TABLE_COMPETITORS => "CREATE TABLE IF NOT EXISTS {table} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                competitor_url TEXT NOT NULL,
                domain VARCHAR(255),
                title TEXT,
                meta_description TEXT,
                og_title TEXT,
                og_description TEXT,
                og_image TEXT,
                h1_tags TEXT,
                h2_tags TEXT,
                word_count INT DEFAULT 0,
                images_count INT DEFAULT 0,
                images_without_alt INT DEFAULT 0,
                has_schema TINYINT(1) DEFAULT 0,
                has_sitemap TINYINT(1) DEFAULT 0,
                has_robots TINYINT(1) DEFAULT 0,
                page_speed_score DECIMAL(5,2) DEFAULT NULL,
                server_response_time DECIMAL(5,2) DEFAULT NULL,
                backlinks_count INT DEFAULT 0,
                domain_authority INT DEFAULT 0,
                referring_domains INT DEFAULT 0,
                keyword_count INT DEFAULT 0,
                content_type VARCHAR(50),
                language VARCHAR(20),
                ssl_valid TINYINT(1) DEFAULT 1,
                mobile_friendly TINYINT(1) DEFAULT 1,
                analytics_detected TINYINT(1) DEFAULT 0,
                cms_detected VARCHAR(50),
                raw_html LONGTEXT,
                analyzed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_domain (domain),
                INDEX idx_analyzed (analyzed_at)
            ) $charset;",

            NSOL_SEO_TABLE_SUGGESTIONS => "CREATE TABLE IF NOT EXISTS {table} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                type VARCHAR(50) NOT NULL,
                priority VARCHAR(20) DEFAULT 'medium',
                title TEXT NOT NULL,
                description TEXT,
                current_value TEXT,
                suggested_value TEXT,
                fix_instructions TEXT,
                ai_generated TINYINT(1) DEFAULT 0,
                auto_fixable TINYINT(1) DEFAULT 0,
                status VARCHAR(20) DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                fixed_at DATETIME DEFAULT NULL,
                INDEX idx_type (type),
                INDEX idx_priority (priority),
                INDEX idx_status (status)
            ) $charset;",

            NSOL_SEO_TABLE_KEYWORDS => "CREATE TABLE IF NOT EXISTS {table} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                keyword VARCHAR(255) NOT NULL,
                search_volume INT DEFAULT 0,
                difficulty INT DEFAULT 0,
                cpc DECIMAL(10,2) DEFAULT 0.00,
                trend VARCHAR(20) DEFAULT 'stable',
                source VARCHAR(50) DEFAULT 'manual',
                category VARCHAR(100),
                suggested_by_ai TINYINT(1) DEFAULT 0,
                semantic_keywords TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_keyword (keyword),
                INDEX idx_source (source),
                INDEX idx_category (category)
            ) $charset;",

            NSOL_SEO_TABLE_KEYWORD_RANKINGS => "CREATE TABLE IF NOT EXISTS {table} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                keyword_id BIGINT UNSIGNED NOT NULL,
                position INT DEFAULT 0,
                previous_position INT DEFAULT 0,
                url TEXT,
                search_type VARCHAR(20) DEFAULT 'web',
                device VARCHAR(10) DEFAULT 'all',
                tracked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_keyword (keyword_id),
                INDEX idx_tracked (tracked_at)
            ) $charset;",

            NSOL_SEO_TABLE_ALERTS => "CREATE TABLE IF NOT EXISTS {table} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                type VARCHAR(50) NOT NULL,
                severity VARCHAR(20) DEFAULT 'medium',
                title TEXT NOT NULL,
                message TEXT,
                page_url TEXT,
                dismissed TINYINT(1) DEFAULT 0,
                auto_fixed TINYINT(1) DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_type (type),
                INDEX idx_severity (severity),
                INDEX idx_dismissed (dismissed)
            ) $charset;",

            NSOL_SEO_TABLE_REPORTS => "CREATE TABLE IF NOT EXISTS {table} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                type VARCHAR(20) NOT NULL,
                format VARCHAR(10) DEFAULT 'pdf',
                title TEXT,
                summary TEXT,
                data LONGTEXT,
                file_path TEXT,
                emailed TINYINT(1) DEFAULT 0,
                generated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_type (type),
                INDEX idx_format (format)
            ) $charset;",

            NSOL_SEO_TABLE_CACHE => "CREATE TABLE IF NOT EXISTS {table} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                cache_key VARCHAR(255) NOT NULL UNIQUE,
                data LONGTEXT,
                expires_at DATETIME DEFAULT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_cache_key (cache_key),
                INDEX idx_expires (expires_at)
            ) $charset;",

            NSOL_SEO_TABLE_BACKLINK_CHECKS => "CREATE TABLE IF NOT EXISTS {table} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                url TEXT NOT NULL,
                backlinks_count INT DEFAULT 0,
                referring_domains INT DEFAULT 0,
                domain_authority INT DEFAULT 0,
                checked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_checked (checked_at)
            ) $charset;",

            NSOL_SEO_TABLE_PAGE_SPEED => "CREATE TABLE IF NOT EXISTS {table} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                url TEXT NOT NULL,
                fcp DECIMAL(10,3) DEFAULT NULL,
                lcp DECIMAL(10,3) DEFAULT NULL,
                tbt DECIMAL(10,3) DEFAULT NULL,
                cls DECIMAL(10,3) DEFAULT NULL,
                si DECIMAL(10,3) DEFAULT NULL,
                overall_score DECIMAL(5,2) DEFAULT NULL,
                mobile_score DECIMAL(5,2) DEFAULT NULL,
                desktop_score DECIMAL(5,2) DEFAULT NULL,
                checked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_url (url(191))
            ) $charset;",

            NSOL_SEO_TABLE_AUDIT_LOG => "CREATE TABLE IF NOT EXISTS {table} (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                action VARCHAR(50) NOT NULL,
                details TEXT,
                user_id BIGINT UNSIGNED DEFAULT 0,
                ip_address VARCHAR(45),
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_action (action),
                INDEX idx_user (user_id),
                INDEX idx_created (created_at)
            ) $charset;",
        ];

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        foreach ($tables as $name => $sql) {
            $table_name = self::get_table($name);
            $sql = str_replace('{table}', $table_name, $sql);
            dbDelta($sql);
        }

        self::upgrade();
    }

    /** Runs once after each update: user roles, and old "Auto-Fix" buttons that no longer exist. */
    public static function upgrade()
    {
        global $wpdb;
        NSOL_SEO_Roles::add_roles();
        $table = self::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->esc_like($table))) === $table) {
            $wpdb->query("UPDATE $table SET auto_fixable = 0 WHERE type <> 'robots'");
        }
        update_option('nsol_seo_version', NSOL_SEO_VERSION);
        update_option('nsol_seo_db_version', NSOL_SEO_VERSION);
    }

    public static function deactivate()
    {
        wp_clear_scheduled_hook('nsol_seo_daily_audit');
        wp_clear_scheduled_hook('nsol_seo_weekly_report');
        wp_clear_scheduled_hook('nsol_seo_cleanup_cache');
    }

    public static function uninstall()
    {
        global $wpdb;
        $table_names = [
            NSOL_SEO_TABLE_SCORES,
            NSOL_SEO_TABLE_COMPETITORS,
            NSOL_SEO_TABLE_SUGGESTIONS,
            NSOL_SEO_TABLE_KEYWORDS,
            NSOL_SEO_TABLE_KEYWORD_RANKINGS,
            NSOL_SEO_TABLE_ALERTS,
            NSOL_SEO_TABLE_REPORTS,
            NSOL_SEO_TABLE_CACHE,
            NSOL_SEO_TABLE_BACKLINK_CHECKS,
            NSOL_SEO_TABLE_PAGE_SPEED,
            NSOL_SEO_TABLE_AUDIT_LOG,
        ];
        foreach ($table_names as $name) {
            $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}{$name}");
        }
        delete_option('nsol_seo_version');
        delete_option('nsol_seo_db_version');
        delete_option('nsol_seo_settings');
        delete_option('nsol_seo_shop');
    }

    public static function log_audit($action, $details = '')
    {
        global $wpdb;
        $table = self::get_table(NSOL_SEO_TABLE_AUDIT_LOG);
        $wpdb->insert($table, [
            'action'     => sanitize_text_field($action),
            'details'    => sanitize_textarea_field($details),
            'user_id'    => get_current_user_id(),
            'ip_address' => isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field($_SERVER['REMOTE_ADDR']) : '',
            'created_at' => current_time('mysql'),
        ]);
    }
}

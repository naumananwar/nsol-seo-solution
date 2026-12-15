<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Helpers
{
    public static function get_score_class($score)
    {
        if ($score >= 80) return 'score-excellent';
        if ($score >= 60) return 'score-good';
        if ($score >= 40) return 'score-fair';
        return 'score-poor';
    }

    public static function get_score_color($score)
    {
        if ($score >= 80) return '#00B894';
        if ($score >= 60) return '#6C5CE7';
        if ($score >= 40) return '#FDCB6E';
        return '#E17055';
    }

    public static function sanitize_url_list($urls)
    {
        $urls = explode("\n", $urls);
        $urls = array_map('trim', $urls);
        $urls = array_filter($urls);
        $urls = array_map('esc_url_raw', $urls);
        return array_values($urls);
    }

    public static function get_priority_label($priority)
    {
        $labels = [
            'critical' => __('Critical', 'nsol-seo'),
            'high'     => __('High', 'nsol-seo'),
            'medium'   => __('Medium', 'nsol-seo'),
            'low'      => __('Low', 'nsol-seo'),
        ];
        return isset($labels[$priority]) ? $labels[$priority] : ucfirst($priority);
    }

    public static function get_type_label($type)
    {
        $labels = [
            'meta'         => __('Meta Tags', 'nsol-seo'),
            'headings'     => __('Headings', 'nsol-seo'),
            'images'       => __('Images', 'nsol-seo'),
            'links'        => __('Links', 'nsol-seo'),
            'readability'  => __('Readability', 'nsol-seo'),
            'performance'  => __('Performance', 'nsol-seo'),
            'mobile'       => __('Mobile', 'nsol-seo'),
            'schema'       => __('Schema', 'nsol-seo'),
            'sitemap'      => __('Sitemap', 'nsol-seo'),
            'robots'       => __('Robots.txt', 'nsol-seo'),
            'permalinks'   => __('Permalinks', 'nsol-seo'),
            'content'      => __('Content', 'nsol-seo'),
            'homepage'     => __('Homepage', 'nsol-seo'),
            'backlinks'    => __('Backlinks', 'nsol-seo'),
            'security'     => __('Security', 'nsol-seo'),
            'keywords'     => __('Keywords', 'nsol-seo'),
        ];
        return isset($labels[$type]) ? $labels[$type] : ucfirst($type);
    }

    public static function get_icon_for_type($type)
    {
        $icons = [
            'meta'        => 'tag',
            'headings'    => 'type',
            'images'      => 'image',
            'links'       => 'link',
            'readability' => 'book-open',
            'performance' => 'zap',
            'mobile'      => 'smartphone',
            'schema'      => 'database',
            'sitemap'     => 'sitemap',
            'robots'      => 'shield',
            'permalinks'  => 'link-2',
            'content'     => 'file-text',
            'homepage'    => 'home',
            'backlinks'   => 'external-link',
            'security'    => 'lock',
            'keywords'    => 'search',
        ];
        return isset($icons[$type]) ? $icons[$type] : 'alert-circle';
    }

    public static function truncate($text, $length = 60)
    {
        if (mb_strlen($text) <= $length) return $text;
        return mb_substr($text, 0, $length) . '...';
    }

    public static function get_domain_from_url($url)
    {
        $parsed = parse_url($url);
        return isset($parsed['host']) ? $parsed['host'] : $url;
    }

    public static function get_weekday_from_date($date)
    {
        return date_i18n('l', strtotime($date));
    }

    public static function format_timestamp($timestamp)
    {
        return human_time_diff(strtotime($timestamp), current_time('timestamp')) . ' ' . __('ago', 'nsol-seo');
    }

    public static function is_assoc_array(array $arr)
    {
        if (empty($arr)) return false;
        return array_keys($arr) !== range(0, count($arr) - 1);
    }

    public static function generate_chart_colors($count)
    {
        $base = ['#6C5CE7', '#00B894', '#FDCB6E', '#E17055', '#74B9FF', '#FD79A8', '#00CEC9', '#A29BFE'];
        $colors = [];
        for ($i = 0; $i < $count; $i++) {
            $colors[] = $base[$i % count($base)];
        }
        return $colors;
    }

    public static function get_user_roles()
    {
        return [
            'administrator' => __('Administrator', 'nsol-seo'),
            'editor'        => __('Editor', 'nsol-seo'),
            'seo_viewer'    => __('SEO Viewer', 'nsol-seo'),
        ];
    }

    public static function get_audit_progress()
    {
        global $wpdb;
        $table = $wpdb->prefix . NSOL_SEO_TABLE_SUGGESTIONS;
        $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table");
        $fixed = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE status = 'fixed'");
        return [
            'total' => $total,
            'fixed' => $fixed,
            'pending' => $total - $fixed,
            'percent' => $total > 0 ? round(($fixed / $total) * 100) : 0,
        ];
    }

    public static function get_placeholder_svg($width = 400, $height = 200, $text = '')
    {
        $text = $text ?: __('Chart Placeholder', 'nsol-seo');
        return '<svg width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '" xmlns="http://www.w3.org/2000/svg">' .
            '<rect width="100%" height="100%" fill="#F8F9FD"/>' .
            '<text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="#636E72" font-size="16">' .
            esc_html($text) . '</text></svg>';
    }
}

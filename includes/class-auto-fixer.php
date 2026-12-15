<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Auto_Fixer
{
    private $ai;

    public function __construct()
    {
        $this->ai = new NSOL_SEO_AI_Integration();
    }

    public function fix($suggestion_id)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        $suggestion = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d AND auto_fixable = 1", $suggestion_id), ARRAY_A);

        if (!$suggestion) {
            return new WP_Error('not_found', __('Suggestion not found or not auto-fixable.', 'nsol-seo'));
        }

        $method = 'fix_' . $suggestion['type'];
        if (method_exists($this, $method)) {
            $result = $this->$method($suggestion);
            if ($result && !is_wp_error($result)) {
                $auditor = new NSOL_SEO_Auditor();
                $auditor->fix_suggestion($suggestion_id);
                NSOL_SEO_Database::log_audit('auto_fix', "Auto-fixed suggestion ID {$suggestion_id}: {$suggestion['title']}");
                return true;
            }
            return $result;
        }

        return new WP_Error('no_method', __('No auto-fix method available for this type.', 'nsol-seo'));
    }

    public function fix_meta($suggestion)
    {
        if (!$this->ai->is_available()) {
            return new WP_Error('ai_required', __('AI integration required for auto-fixing meta tags.', 'nsol-seo'));
        }

        $title = strpos($suggestion['title'], 'title') !== false || strpos($suggestion['title'], 'Title') !== false;

        if ($title) {
            $site_name = get_bloginfo('name');
            $description = get_bloginfo('description');
            $generated = $this->ai->generate_title("Site: {$site_name}. Description: {$description}");
            if ($generated) {
                update_option('blogname', $generated);
                return true;
            }
        } else {
            $site_name = get_bloginfo('name');
            $generated = $this->ai->generate_meta_description("Website: {$site_name}. " . get_bloginfo('description'));
            if ($generated) {
                $this->save_meta_description($generated);
                return true;
            }
        }

        return new WP_Error('generation_failed', __('AI failed to generate content.', 'nsol-seo'));
    }

    public function fix_permalinks($suggestion)
    {
        global $wp_rewrite;
        $wp_rewrite->set_permalink_structure('/%postname%/');
        $wp_rewrite->flush_rules();
        return true;
    }

    public function fix_robots($suggestion)
    {
        $sitemap_url = home_url('/sitemap.xml');
        $robots_content = "User-agent: *\nAllow: /\n\nSitemap: {$sitemap_url}\n";

        $upload_dir = wp_upload_dir();
        $robots_file = ABSPATH . 'robots.txt';

        if (is_writable(ABSPATH)) {
            file_put_contents($robots_file, $robots_content);
            return true;
        }

        return new WP_Error('not_writable', __('Cannot write robots.txt. File system not writable.', 'nsol-seo'));
    }

    public function fix_security($suggestion)
    {
        if (!function_exists('got_url_rewrite')) {
            require_once ABSPATH . 'wp-admin/includes/misc.php';
        }
        return new WP_Error('manual', __('SSL requires manual configuration. Install an SSL certificate and use Really Simple SSL plugin.', 'nsol-seo'));
    }

    public function fix_favicon($suggestion)
    {
        return new WP_Error('manual', __('Add a favicon via Appearance > Customize > Site Identity.', 'nsol-seo'));
    }

    public function fix_language($suggestion)
    {
        return new WP_Error('manual', __('Add language_attributes() to your header.php <html> tag.', 'nsol-seo'));
    }

    public function fix_sitemap($suggestion)
    {
        return new WP_Error('manual', __('Install an SEO plugin like Yoast or Rank Math to generate an XML sitemap automatically.', 'nsol-seo'));
    }

    public function fix_performance($suggestion)
    {
        $title = $suggestion['title'];
        if (strpos($title, 'plugins') !== false || strpos($title, 'Plugins') !== false) {
            // Just log it - manual audit recommended
            return new WP_Error('manual', __('Deactivate unnecessary plugins from the Plugins screen.', 'nsol-seo'));
        }
        return new WP_Error('manual', __('Install a caching plugin and optimize images for better performance.', 'nsol-seo'));
    }

    public function fix_images($suggestion)
    {
        if (!$this->ai->is_available()) {
            return new WP_Error('ai_required', __('AI integration required for auto-generating alt text.', 'nsol-seo'));
        }
        return new WP_Error('manual', __('Edit each image in the media library to add alt text manually, or use AI.', 'nsol-seo'));
    }

    private function save_meta_description($description)
    {
        $settings = get_option('nsol_seo_settings', []);
        $settings['meta_description'] = $description;
        update_option('nsol_seo_settings', $settings);

        global $wpdb;
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE meta_key = '_yoast_wpseo_metadesc' OR meta_key = 'rank_math_description'",
                $description
            )
        );

        return true;
    }
}

<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Ajax_Handler
{
    public function __construct()
    {
        add_action('wp_ajax_nsol_seo_analyze_competitor', [$this, 'analyze_competitor']);
        add_action('wp_ajax_nsol_seo_delete_competitor', [$this, 'delete_competitor']);
        add_action('wp_ajax_nsol_seo_run_audit', [$this, 'run_audit']);
        add_action('wp_ajax_nsol_seo_dismiss_suggestion', [$this, 'dismiss_suggestion']);
        add_action('wp_ajax_nsol_seo_fix_suggestion', [$this, 'fix_suggestion']);
        add_action('wp_ajax_nsol_seo_auto_fix_suggestion', [$this, 'auto_fix_suggestion']);
        add_action('wp_ajax_nsol_seo_clear_suggestions', [$this, 'clear_suggestions']);
        add_action('wp_ajax_nsol_seo_get_dashboard_data', [$this, 'get_dashboard_data']);
        add_action('wp_ajax_nsol_seo_add_keyword', [$this, 'add_keyword']);
        add_action('wp_ajax_nsol_seo_delete_keyword', [$this, 'delete_keyword']);
        add_action('wp_ajax_nsol_seo_ai_suggest_keywords', [$this, 'ai_suggest_keywords']);
        add_action('wp_ajax_nsol_seo_ai_generate_meta', [$this, 'ai_generate_meta']);
        add_action('wp_ajax_nsol_seo_ai_generate_outline', [$this, 'ai_generate_outline']);
        add_action('wp_ajax_nsol_seo_ai_competitor_insights', [$this, 'ai_competitor_insights']);
        add_action('wp_ajax_nsol_seo_export_csv', [$this, 'export_csv']);
        add_action('wp_ajax_nsol_seo_export_pdf', [$this, 'export_pdf']);
        add_action('wp_ajax_nsol_seo_dismiss_alert', [$this, 'dismiss_alert']);
        add_action('wp_ajax_nsol_seo_save_settings', [$this, 'save_settings']);
        add_action('wp_ajax_nsol_seo_compare_competitors', [$this, 'compare_competitors']);
        add_action('wp_ajax_nsol_seo_get_score_history', [$this, 'get_score_history']);
        add_action('wp_ajax_nsol_seo_check_ssl', [$this, 'check_ssl']);
    }

    private function verify()
    {
        if (!wp_verify_nonce($_POST['nonce'], 'nsol_seo_nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'nsol-seo')]);
        }
        if (!NSOL_SEO_Roles::can_view()) {
            wp_send_json_error(['message' => __('Unauthorized.', 'nsol-seo')]);
        }
    }

    private function verify_edit()
    {
        if (!wp_verify_nonce($_POST['nonce'], 'nsol_seo_nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'nsol-seo')]);
        }
        if (!NSOL_SEO_Roles::can_edit()) {
            wp_send_json_error(['message' => __('Unauthorized.', 'nsol-seo')]);
        }
    }

    public function analyze_competitor()
    {
        $this->verify();
        $url = isset($_POST['url']) ? sanitize_text_field($_POST['url']) : '';
        if (empty($url)) {
            wp_send_json_error(['message' => __('Please enter a URL.', 'nsol-seo')]);
        }
        $analyzer = new NSOL_SEO_Competitor_Analyzer();
        $result = $analyzer->analyze($url);
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()]);
        }
        NSOL_SEO_Database::log_audit('analyze_competitor', "Analyzed: {$url}");
        wp_send_json_success(['message' => __('Competitor analyzed successfully!', 'nsol-seo'), 'data' => $result]);
    }

    public function delete_competitor()
    {
        $this->verify_edit();
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) wp_send_json_error(['message' => __('Invalid ID.', 'nsol-seo')]);
        $analyzer = new NSOL_SEO_Competitor_Analyzer();
        $analyzer->delete_competitor($id);
        wp_send_json_success(['message' => __('Competitor deleted.', 'nsol-seo')]);
    }

    public function run_audit()
    {
        $this->verify_edit();
        $auditor = new NSOL_SEO_Auditor();
        $auditor->clear_suggestions();
        $auditor->run_audit();
        $suggestions = $auditor->get_all_suggestions();
        $scores = $auditor->get_scores();
        $stats = $auditor->get_stat_counts();
        wp_send_json_success([
            'message'     => sprintf(__('Audit complete! %d suggestions found.', 'nsol-seo'), count($suggestions)),
            'suggestions' => $suggestions,
            'scores'      => $scores,
            'stats'       => $stats,
            'count'       => count($suggestions),
        ]);
    }

    public function dismiss_suggestion()
    {
        $this->verify_edit();
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) wp_send_json_error(['message' => __('Invalid ID.', 'nsol-seo')]);
        $auditor = new NSOL_SEO_Auditor();
        $auditor->dismiss_suggestion($id);
        wp_send_json_success(['message' => __('Suggestion dismissed.', 'nsol-seo')]);
    }

    public function fix_suggestion()
    {
        $this->verify_edit();
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) wp_send_json_error(['message' => __('Invalid ID.', 'nsol-seo')]);
        $auditor = new NSOL_SEO_Auditor();
        $auditor->fix_suggestion($id);
        wp_send_json_success(['message' => __('Marked as fixed.', 'nsol-seo')]);
    }

    public function auto_fix_suggestion()
    {
        $this->verify_edit();
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) wp_send_json_error(['message' => __('Invalid ID.', 'nsol-seo')]);
        $fixer = new NSOL_SEO_Auto_Fixer();
        $result = $fixer->fix($id);
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()]);
        }
        wp_send_json_success(['message' => __('Auto-fix applied successfully!', 'nsol-seo')]);
    }

    public function clear_suggestions()
    {
        $this->verify_edit();
        $auditor = new NSOL_SEO_Auditor();
        $auditor->clear_suggestions();
        wp_send_json_success(['message' => __('All pending suggestions cleared.', 'nsol-seo')]);
    }

    public function get_dashboard_data()
    {
        $this->verify();
        $auditor = new NSOL_SEO_Auditor();

        if (isset($_POST['refresh']) && $_POST['refresh'] === '1' && NSOL_SEO_Roles::can_edit()) {
            $auditor->clear_suggestions();
            $auditor->run_audit();
        }

        $scores = $auditor->get_scores();
        $suggestions = $auditor->get_all_suggestions();
        $stats = $auditor->get_stat_counts();

        $alerts = new NSOL_SEO_Email_Alerts();
        $alert_count = $alerts->get_alert_count();

        $analyzer = new NSOL_SEO_Competitor_Analyzer();
        $competitor_count = $analyzer->get_total_competitors();

        $kw = new NSOL_SEO_Keyword_Research();
        $keyword_stats = $kw->get_keyword_stats();

        $progress = NSOL_SEO_Helpers::get_audit_progress();

        wp_send_json_success([
            'scores'           => $scores,
            'suggestions'      => $suggestions,
            'stats'            => $stats,
            'alerts'           => $alert_count,
            'competitors'      => $competitor_count,
            'keywords'         => $keyword_stats,
            'progress'         => $progress,
        ]);
    }

    public function add_keyword()
    {
        $this->verify_edit();
        $keyword = isset($_POST['keyword']) ? sanitize_text_field($_POST['keyword']) : '';
        if (empty($keyword)) wp_send_json_error(['message' => __('Enter a keyword.', 'nsol-seo')]);
        $volume = isset($_POST['volume']) ? intval($_POST['volume']) : 0;
        $difficulty = isset($_POST['difficulty']) ? intval($_POST['difficulty']) : 0;
        $cpc = isset($_POST['cpc']) ? floatval($_POST['cpc']) : 0;
        $category = isset($_POST['category']) ? sanitize_text_field($_POST['category']) : '';
        $kw = new NSOL_SEO_Keyword_Research();
        $id = $kw->add_keyword($keyword, $volume, $difficulty, $cpc, $category);
        wp_send_json_success(['message' => __('Keyword added!', 'nsol-seo'), 'id' => $id]);
    }

    public function delete_keyword()
    {
        $this->verify_edit();
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) wp_send_json_error(['message' => __('Invalid ID.', 'nsol-seo')]);
        $kw = new NSOL_SEO_Keyword_Research();
        $kw->delete_keyword($id);
        wp_send_json_success(['message' => __('Keyword deleted.', 'nsol-seo')]);
    }

    public function ai_suggest_keywords()
    {
        $this->verify_edit();
        $niche = isset($_POST['niche']) ? sanitize_text_field($_POST['niche']) : '';
        if (empty($niche)) wp_send_json_error(['message' => __('Enter a niche or topic.', 'nsol-seo')]);
        $kw = new NSOL_SEO_Keyword_Research();
        $keywords = $kw->ai_suggest_keywords($niche);
        wp_send_json_success([
            'message'  => sprintf(__('AI suggested %d keywords.', 'nsol-seo'), count($keywords)),
            'keywords' => $keywords,
        ]);
    }

    public function ai_generate_meta()
    {
        $this->verify_edit();
        $content = isset($_POST['content']) ? sanitize_textarea_field($_POST['content']) : '';
        $keywords = isset($_POST['keywords']) ? sanitize_text_field($_POST['keywords']) : '';
        $type = isset($_POST['meta_type']) ? sanitize_text_field($_POST['meta_type']) : 'description';
        if (empty($content)) wp_send_json_error(['message' => __('Enter content to analyze.', 'nsol-seo')]);
        $ai = new NSOL_SEO_AI_Integration();
        if (!$ai->is_available()) wp_send_json_error(['message' => __('AI not configured. Add your OpenAI API key in Settings.', 'nsol-seo')]);
        $result = $type === 'title' ? $ai->generate_title($content, $keywords) : $ai->generate_meta_description($content, $keywords);
        wp_send_json_success(['result' => $result]);
    }

    public function ai_generate_outline()
    {
        $this->verify_edit();
        $topic = isset($_POST['topic']) ? sanitize_text_field($_POST['topic']) : '';
        $keywords = isset($_POST['keywords']) ? sanitize_text_field($_POST['keywords']) : '';
        if (empty($topic)) wp_send_json_error(['message' => __('Enter a topic.', 'nsol-seo')]);
        $ai = new NSOL_SEO_AI_Integration();
        if (!$ai->is_available()) wp_send_json_error(['message' => __('AI not configured.', 'nsol-seo')]);
        $result = $ai->generate_blog_outline($topic, $keywords);
        wp_send_json_success(['result' => $result]);
    }

    public function ai_competitor_insights()
    {
        $this->verify();
        $comp_id = isset($_POST['competitor_id']) ? intval($_POST['competitor_id']) : 0;
        if (!$comp_id) wp_send_json_error(['message' => __('Select a competitor.', 'nsol-seo')]);
        $analyzer = new NSOL_SEO_Competitor_Analyzer();
        $competitor = $analyzer->get_competitor($comp_id);
        if (!$competitor) wp_send_json_error(['message' => __('Competitor not found.', 'nsol-seo')]);
        $site_data = $analyzer->get_site_data();
        $ai = new NSOL_SEO_AI_Integration();
        if (!$ai->is_available()) wp_send_json_error(['message' => __('AI not configured.', 'nsol-seo')]);
        $insights = $ai->analyze_competitor_strategy($site_data, $competitor);
        wp_send_json_success(['insights' => $insights]);
    }

    public function export_csv()
    {
        if (!NSOL_SEO_Roles::can_export()) {
            wp_send_json_error(['message' => __('Unauthorized.', 'nsol-seo')]);
        }
        $type = isset($_POST['export_type']) ? sanitize_text_field($_POST['export_type']) : 'audit';
        $export = new NSOL_SEO_Report_Export();
        $export->export_csv($type);
    }

    public function export_pdf()
    {
        if (!NSOL_SEO_Roles::can_export()) {
            wp_send_json_error(['message' => __('Unauthorized.', 'nsol-seo')]);
        }
        $type = isset($_POST['export_type']) ? sanitize_text_field($_POST['export_type']) : 'audit';
        $export = new NSOL_SEO_Report_Export();
        $filepath = $export->export_pdf($type);
        $url = str_replace(ABSPATH, home_url('/'), $filepath);
        wp_send_json_success(['url' => $url, 'message' => __('Report generated!', 'nsol-seo')]);
    }

    public function dismiss_alert()
    {
        $this->verify_edit();
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) wp_send_json_error(['message' => __('Invalid ID.', 'nsol-seo')]);
        $alerts = new NSOL_SEO_Email_Alerts();
        $alerts->dismiss_alert($id);
        wp_send_json_success(['message' => __('Alert dismissed.', 'nsol-seo')]);
    }

    public function save_settings()
    {
        if (!NSOL_SEO_Roles::can_manage_settings()) {
            wp_send_json_error(['message' => __('Unauthorized.', 'nsol-seo')]);
        }
        if (!wp_verify_nonce($_POST['nonce'], 'nsol_seo_nonce')) {
            wp_send_json_error(['message' => __('Security check failed.', 'nsol-seo')]);
        }

        $settings = get_option('nsol_seo_settings', []);
        $fields = [
            'openai_api_key', 'ai_model', 'ai_max_tokens', 'ai_temperature',
            'report_emails', 'alert_emails', 'enable_auto_fix',
            'enable_weekly_report', 'enable_broken_link_alerts',
        ];
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $settings[$field] = sanitize_text_field($_POST[$field]);
            }
        }

        // A box that is not ticked is not sent, so a missing one means "off".
        foreach (['enable_auto_fix', 'enable_weekly_report', 'enable_broken_link_alerts'] as $box) {
            if (!isset($_POST[$box])) $settings[$box] = '';
        }

        update_option('nsol_seo_settings', $settings);
        NSOL_SEO_Database::log_audit('save_settings', 'Settings updated');
        wp_send_json_success(['message' => __('Settings saved!', 'nsol-seo')]);
    }

    public function compare_competitors()
    {
        $this->verify();
        $ids = isset($_POST['ids']) ? array_map('intval', (array) $_POST['ids']) : [];
        if (empty($ids)) wp_send_json_error(['message' => __('Select competitors to compare.', 'nsol-seo')]);
        $analyzer = new NSOL_SEO_Competitor_Analyzer();
        $comparison = $analyzer->compare_multiple($ids);
        wp_send_json_success($comparison);
    }

    public function get_score_history()
    {
        $this->verify();
        $days = isset($_POST['days']) ? intval($_POST['days']) : 30;
        $auditor = new NSOL_SEO_Auditor();
        $history = $auditor->get_score_history($days);
        wp_send_json_success(['history' => $history]);
    }

    public function check_ssl()
    {
        $this->verify();
        $url = isset($_POST['url']) ? esc_url_raw($_POST['url']) : home_url();
        $is_ssl = strpos($url, 'https://') === 0;
        $r = wp_remote_get($url, ['timeout' => 10]);
        $ssl_valid = !is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200;
        wp_send_json_success([
            'ssl_enabled' => $is_ssl,
            'ssl_valid'   => $ssl_valid,
        ]);
    }
}

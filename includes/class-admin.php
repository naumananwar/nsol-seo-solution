<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Admin
{
    private $hook_suffixes = [];

    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('admin_post_nsol_seo_save_shop', [$this, 'save_shop']);
        add_action('admin_footer_text', [$this, 'footer_text']);
    }

    public function add_admin_menu()
    {
        $icon = 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#fff">' .
            '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 17.93c-3.95-.49-7-3.85-7-7.93 0-.62.08-1.21.21-1.79L9 15v1c0 1.1.9 2 2 2v1.93zm6.9-2.54c-.26-.81-1-1.39-1.9-1.39h-1v-3c0-.55-.45-1-1-1H8v-2h2c.55 0 1-.45 1-1V7h2c1.1 0 2-.9 2-2v-.41c2.93 1.19 5 4.06 5 7.41 0 2.08-.8 3.97-2.1 5.39z"/>' .
            '</svg>'
        );

        $this->hook_suffixes['dashboard'] = add_menu_page(
            __('NSOL SEO', 'nsol-seo'),
            __('NSOL SEO', 'nsol-seo'),
            'nsol_seo_view',
            'nsol-seo',
            [$this, 'render_dashboard'],
            $icon,
            30
        );

        $this->hook_suffixes['dashboard'] = add_submenu_page(
            'nsol-seo', __('SEO Dashboard', 'nsol-seo'), __('Dashboard', 'nsol-seo'),
            'nsol_seo_view', 'nsol-seo', [$this, 'render_dashboard']
        );

        $this->hook_suffixes['shop'] = add_submenu_page(
            'nsol-seo', __('Shop SEO', 'nsol-seo'), __('Shop SEO', 'nsol-seo'),
            'nsol_seo_manage_settings', 'nsol-seo-shop', [$this, 'render_shop']
        );

        $this->hook_suffixes['competitors'] = add_submenu_page(
            'nsol-seo', __('Competitor Analysis', 'nsol-seo'), __('Competitor Analysis', 'nsol-seo'),
            'nsol_seo_view', 'nsol-seo-competitors', [$this, 'render_competitors']
        );

        $this->hook_suffixes['audit'] = add_submenu_page(
            'nsol-seo', __('SEO Audit & Suggestions', 'nsol-seo'), __('SEO Audit', 'nsol-seo'),
            'nsol_seo_view', 'nsol-seo-audit', [$this, 'render_audit']
        );

        $this->hook_suffixes['keywords'] = add_submenu_page(
            'nsol-seo', __('Keyword Research', 'nsol-seo'), __('Keywords', 'nsol-seo'),
            'nsol_seo_view', 'nsol-seo-keywords', [$this, 'render_keywords']
        );

        $this->hook_suffixes['recommendations'] = add_submenu_page(
            'nsol-seo', __('AI Recommendations', 'nsol-seo'), __('Recommendations', 'nsol-seo'),
            'nsol_seo_view', 'nsol-seo-recommendations', [$this, 'render_recommendations']
        );

        $this->hook_suffixes['reports'] = add_submenu_page(
            'nsol-seo', __('Reports & Export', 'nsol-seo'), __('Reports', 'nsol-seo'),
            'nsol_seo_export', 'nsol-seo-reports', [$this, 'render_reports']
        );

        $this->hook_suffixes['settings'] = add_submenu_page(
            'nsol-seo', __('Settings', 'nsol-seo'), __('Settings', 'nsol-seo'),
            'nsol_seo_manage_settings', 'nsol-seo-settings', [$this, 'render_settings']
        );
    }

    public function enqueue_assets($hook)
    {
        $is_nsol_page = false;
        foreach ($this->hook_suffixes as $suffix) {
            if ($hook === $suffix) {
                $is_nsol_page = true;
                break;
            }
        }
        if (strpos($hook, 'nsol-seo') === false && !$is_nsol_page) return;

        wp_enqueue_style('nsol-seo-admin', NSOL_SEO_URL . 'assets/css/admin.css', [], NSOL_SEO_VERSION);
        wp_enqueue_script('nsol-seo-admin', NSOL_SEO_URL . 'assets/js/admin.js', ['jquery'], NSOL_SEO_VERSION, true);

        wp_localize_script('nsol-seo-admin', 'nsolSeo', [
            'ajaxUrl'     => admin_url('admin-ajax.php'),
            'nonce'       => wp_create_nonce('nsol_seo_nonce'),
            'homeUrl'     => home_url(),
            'siteName'    => get_bloginfo('name'),
            'version'     => NSOL_SEO_VERSION,
            'aiAvailable' => (new NSOL_SEO_AI_Integration())->is_available(),
            'canEdit'     => NSOL_SEO_Roles::can_edit(),
            'canExport'   => NSOL_SEO_Roles::can_export(),
            'canSettings' => NSOL_SEO_Roles::can_manage_settings(),
            'strings'     => [
                'confirmDelete'  => __('Are you sure?', 'nsol-seo'),
                'confirmClear'   => __('Clear all pending suggestions?', 'nsol-seo'),
                'analyzing'      => __('Analyzing...', 'nsol-seo'),
                'auditing'       => __('Running audit...', 'nsol-seo'),
                'generating'     => __('Generating...', 'nsol-seo'),
                'exporting'      => __('Exporting...', 'nsol-seo'),
                'saving'         => __('Saving...', 'nsol-seo'),
                'error'          => __('Something went wrong.', 'nsol-seo'),
                'success'        => __('Done!', 'nsol-seo'),
                'noData'         => __('No data available.', 'nsol-seo'),
            ],
        ]);

        wp_enqueue_script('chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js', [], '4.4.0', true);
    }

    public function footer_text($text)
    {
        $screen = get_current_screen();
        foreach ($this->hook_suffixes as $suffix) {
            if ($screen && $screen->id === $suffix) {
                return sprintf(
                    __('NSOL SEO Solution v%s | Powered by NSOL', 'nsol-seo'),
                    NSOL_SEO_VERSION
                );
            }
        }
        return $text;
    }

    public function render_dashboard()
    {
        $auditor = new NSOL_SEO_Auditor();
        $scores = $auditor->get_scores();
        $suggestions = $auditor->get_all_suggestions('pending');
        $suggestion_count = count($suggestions);
        $stats = $auditor->get_stat_counts();
        $alerts = new NSOL_SEO_Email_Alerts();
        $alert_count = $alerts->get_alert_count();
        $analyzer = new NSOL_SEO_Competitor_Analyzer();
        $competitor_count = $analyzer->get_total_competitors();
        $kw = new NSOL_SEO_Keyword_Research();
        $keyword_stats = $kw->get_keyword_stats();
        $progress = NSOL_SEO_Helpers::get_audit_progress();
        $score_history = $auditor->get_score_history(14);

        include NSOL_SEO_DIR . 'templates/dashboard.php';
    }

    public function render_competitors()
    {
        $analyzer = new NSOL_SEO_Competitor_Analyzer();
        $competitors = $analyzer->get_competitors();
        $site_data = $analyzer->get_site_data();
        include NSOL_SEO_DIR . 'templates/competitor-analysis.php';
    }

    public function render_audit()
    {
        $auditor = new NSOL_SEO_Auditor();
        $suggestions = $auditor->get_all_suggestions();
        $stats = $auditor->get_stat_counts();
        $scores = $auditor->get_scores();
        include NSOL_SEO_DIR . 'templates/seo-audit.php';
    }

    public function render_keywords()
    {
        $kw = new NSOL_SEO_Keyword_Research();
        $keywords = $kw->get_keywords();
        $stats = $kw->get_keyword_stats();
        include NSOL_SEO_DIR . 'templates/keyword-research.php';
    }

    public function render_recommendations()
    {
        include NSOL_SEO_DIR . 'templates/recommendations.php';
    }

    public function render_reports()
    {
        $export = new NSOL_SEO_Report_Export();
        $reports = $export->get_saved_reports();
        include NSOL_SEO_DIR . 'templates/reports.php';
    }

    public function render_shop()
    {
        include NSOL_SEO_DIR . 'templates/shop-seo.php';
    }

    public function save_shop()
    {
        if (!NSOL_SEO_Roles::can_manage_settings()) wp_die(esc_html__('Unauthorized.', 'nsol-seo'), '', ['response' => 403]);
        check_admin_referer('nsol_seo_save_shop');
        $in = isset($_POST['shop']) && is_array($_POST['shop']) ? wp_unslash($_POST['shop']) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        update_option(NSOL_SEO_Shop_Settings::OPTION, NSOL_SEO_Shop_Settings::sanitize($in));
        NSOL_SEO_Database::log_audit('save_settings', 'Shop SEO settings updated');
        wp_safe_redirect(admin_url('admin.php?page=nsol-seo-shop&saved=1'));
        exit;
    }

    public function render_settings()
    {
        $settings = get_option('nsol_seo_settings', []);
        include NSOL_SEO_DIR . 'templates/settings.php';
    }
}

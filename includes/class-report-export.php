<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Report_Export
{
    public function export_csv($type = 'audit')
    {
        $filename = 'nsol-seo-' . $type . '-' . date('Y-m-d') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $output = fopen('php://output', 'w');
        fputs($output, "\xEF\xBB\xBF");

        switch ($type) {
            case 'competitors':
                $this->export_competitors_csv($output);
                break;
            case 'keywords':
                $this->export_keywords_csv($output);
                break;
            case 'audit':
            default:
                $this->export_audit_csv($output);
                break;
        }

        fclose($output);
        exit;
    }

    public function export_pdf($type = 'audit')
    {
        $filename = 'nsol-seo-' . $type . '-' . date('Y-m-d');

        $html = $this->get_pdf_html($type);

        require_once ABSPATH . 'wp-admin/includes/file.php';

        $upload_dir = wp_upload_dir();
        $dir = $upload_dir['basedir'] . '/nsol-seo-reports/';
        wp_mkdir_p($dir);

        $filepath = $dir . $filename . '.html';
        file_put_contents($filepath, $html);

        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_REPORTS);
        $wpdb->insert($table, [
            'type'       => $type,
            'format'     => 'pdf',
            'title'      => sprintf(__('SEO Report - %s', 'nsol-seo'), $type),
            'file_path'  => $filepath,
            'generated_at' => current_time('mysql'),
        ]);

        NSOL_SEO_Database::log_audit('export_report', "Exported {$type} report as HTML (printable)");

        return $filepath;
    }

    public function get_saved_reports($limit = 20)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_REPORTS);
        return $wpdb->get_results("SELECT * FROM $table ORDER BY generated_at DESC LIMIT " . intval($limit), ARRAY_A);
    }

    public function delete_report($id)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_REPORTS);
        $report = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A);
        if ($report && !empty($report['file_path']) && file_exists($report['file_path'])) {
            unlink($report['file_path']);
        }
        return $wpdb->delete($table, ['id' => intval($id)]);
    }

    private function export_audit_csv($output)
    {
        fputcsv($output, [
            __('Type', 'nsol-seo'),
            __('Priority', 'nsol-seo'),
            __('Title', 'nsol-seo'),
            __('Description', 'nsol-seo'),
            __('Current Value', 'nsol-seo'),
            __('Suggested Value', 'nsol-seo'),
            __('Status', 'nsol-seo'),
            __('Date', 'nsol-seo'),
        ]);

        $auditor = new NSOL_SEO_Auditor();
        $suggestions = $auditor->get_all_suggestions();

        foreach ($suggestions as $s) {
            fputcsv($output, [
                $s['type'],
                $s['priority'],
                $s['title'],
                $s['description'],
                $s['current_value'],
                $s['suggested_value'],
                $s['status'],
                $s['created_at'],
            ]);
        }
    }

    private function export_competitors_csv($output)
    {
        fputcsv($output, [
            __('URL', 'nsol-seo'),
            __('Domain', 'nsol-seo'),
            __('Title', 'nsol-seo'),
            __('Meta Description', 'nsol-seo'),
            __('Word Count', 'nsol-seo'),
            __('Images', 'nsol-seo'),
            __('Schema', 'nsol-seo'),
            __('Sitemap', 'nsol-seo'),
            __('Response Time', 'nsol-seo'),
            __('Analyzed', 'nsol-seo'),
        ]);

        $analyzer = new NSOL_SEO_Competitor_Analyzer();
        $competitors = $analyzer->get_competitors();

        foreach ($competitors as $c) {
            fputcsv($output, [
                $c['competitor_url'],
                $c['domain'],
                $c['title'],
                $c['meta_description'],
                $c['word_count'],
                $c['images_count'],
                $c['has_schema'] ? 'Yes' : 'No',
                $c['has_sitemap'] ? 'Yes' : 'No',
                $c['server_response_time'] ? $c['server_response_time'] . 'ms' : 'N/A',
                $c['analyzed_at'],
            ]);
        }
    }

    private function export_keywords_csv($output)
    {
        fputcsv($output, [
            __('Keyword', 'nsol-seo'),
            __('Search Volume', 'nsol-seo'),
            __('Difficulty', 'nsol-seo'),
            __('CPC', 'nsol-seo'),
            __('Category', 'nsol-seo'),
            __('Source', 'nsol-seo'),
            __('Date Added', 'nsol-seo'),
        ]);

        $kw = new NSOL_SEO_Keyword_Research();
        $keywords = $kw->get_keywords();

        foreach ($keywords as $k) {
            fputcsv($output, [
                $k['keyword'],
                $k['search_volume'],
                $k['difficulty'],
                $k['cpc'],
                $k['category'],
                $k['source'],
                $k['created_at'],
            ]);
        }
    }

    private function get_pdf_html($type)
    {
        $site_name = get_bloginfo('name');
        $site_url = home_url();

        $auditor = new NSOL_SEO_Auditor();
        $scores = $auditor->get_scores();
        $suggestions = $auditor->get_all_suggestions();
        $stats = $auditor->get_stat_counts();

        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title><?php echo esc_html($site_name); ?> - SEO Report</title>
            <style>
                @page { margin: 20mm; }
                body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #2D3436; line-height: 1.6; font-size: 12px; }
                h1 { color: #6C5CE7; font-size: 24px; border-bottom: 2px solid #6C5CE7; padding-bottom: 8px; }
                h2 { color: #6C5CE7; font-size: 18px; margin-top: 24px; }
                h3 { font-size: 14px; margin: 16px 0 8px; }
                table { width: 100%; border-collapse: collapse; margin: 12px 0; }
                th, td { padding: 8px 12px; text-align: left; border-bottom: 1px solid #E8ECF1; }
                th { background: #6C5CE7; color: #fff; font-weight: 600; }
                .score-box { display: inline-block; padding: 16px 24px; margin: 8px; background: #F8F9FD; border-radius: 8px; text-align: center; min-width: 100px; }
                .score-value { font-size: 28px; font-weight: 700; color: #6C5CE7; }
                .score-label { font-size: 11px; color: #636E72; text-transform: uppercase; }
                .critical { background: #FDE8E4; padding: 2px 8px; border-radius: 4px; color: #E17055; font-weight: 600; }
                .high { background: #FDE8E4; padding: 2px 8px; border-radius: 4px; color: #C0392B; font-weight: 600; }
                .medium { background: #FEF3D5; padding: 2px 8px; border-radius: 4px; color: #B7950B; font-weight: 600; }
                .low { background: #E8F4FD; padding: 2px 8px; border-radius: 4px; color: #2980B9; font-weight: 600; }
                .footer { margin-top: 32px; padding-top: 16px; border-top: 1px solid #E8ECF1; font-size: 10px; color: #636E72; text-align: center; }
                @media print { .no-print { display: none; } }
            </style>
        </head>
        <body>
            <h1><?php echo esc_html($site_name); ?></h1>
            <p style="color:#636E72;"><?php echo esc_url($site_url); ?> | <?php echo esc_html(date_i18n(get_option('date_format'))); ?></p>

            <h2><?php esc_html_e('SEO Scores Overview', 'nsol-seo'); ?></h2>
            <div>
                <div class="score-box"><div class="score-value"><?php echo intval($scores['seo_score']); ?></div><div class="score-label"><?php esc_html_e('Overall', 'nsol-seo'); ?></div></div>
                <div class="score-box"><div class="score-value"><?php echo intval($scores['readability_score']); ?></div><div class="score-label"><?php esc_html_e('Readability', 'nsol-seo'); ?></div></div>
                <div class="score-box"><div class="score-value"><?php echo intval($scores['performance_score']); ?></div><div class="score-label"><?php esc_html_e('Performance', 'nsol-seo'); ?></div></div>
                <div class="score-box"><div class="score-value"><?php echo intval($scores['mobile_score']); ?></div><div class="score-label"><?php esc_html_e('Mobile', 'nsol-seo'); ?></div></div>
                <div class="score-box"><div class="score-value"><?php echo intval($scores['technical_score']); ?></div><div class="score-label"><?php esc_html_e('Technical', 'nsol-seo'); ?></div></div>
                <div class="score-box"><div class="score-value"><?php echo intval($scores['keyword_score']); ?></div><div class="score-label"><?php esc_html_e('Keywords', 'nsol-seo'); ?></div></div>
            </div>

            <h2><?php esc_html_e('Issues Summary', 'nsol-seo'); ?></h2>
            <table>
                <tr><th><?php esc_html_e('Priority', 'nsol-seo'); ?></th><th><?php esc_html_e('Count', 'nsol-seo'); ?></th></tr>
                <tr><td><span class="critical"><?php esc_html_e('Critical', 'nsol-seo'); ?></span></td><td><?php echo intval($stats['critical']); ?></td></tr>
                <tr><td><span class="high"><?php esc_html_e('High', 'nsol-seo'); ?></span></td><td><?php echo intval($stats['high']); ?></td></tr>
                <tr><td><span class="medium"><?php esc_html_e('Medium', 'nsol-seo'); ?></span></td><td><?php echo intval($stats['medium']); ?></td></tr>
                <tr><td><span class="low"><?php esc_html_e('Low', 'nsol-seo'); ?></span></td><td><?php echo intval($stats['low']); ?></td></tr>
            </table>

            <h2><?php esc_html_e('All Suggestions', 'nsol-seo'); ?></h2>
            <table>
                <tr>
                    <th><?php esc_html_e('Priority', 'nsol-seo'); ?></th>
                    <th><?php esc_html_e('Type', 'nsol-seo'); ?></th>
                    <th><?php esc_html_e('Title', 'nsol-seo'); ?></th>
                    <th><?php esc_html_e('Status', 'nsol-seo'); ?></th>
                </tr>
                <?php foreach ($suggestions as $s): ?>
                <tr>
                    <td><span class="<?php echo esc_attr($s['priority']); ?>"><?php echo esc_html(ucfirst($s['priority'])); ?></span></td>
                    <td><?php echo esc_html($s['type']); ?></td>
                    <td><?php echo esc_html($s['title']); ?></td>
                    <td><?php echo esc_html($s['status']); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>

            <div class="footer">
                <p><?php esc_html_e('Generated by NSOL SEO Solution', 'nsol-seo'); ?></p>
            </div>

            <p class="no-print" style="text-align:center;margin-top:24px;">
                <button onclick="window.print()" style="padding:10px 24px;background:#6C5CE7;color:#fff;border:none;border-radius:6px;font-size:14px;cursor:pointer;">
                    &#128424; <?php esc_html_e('Print / Save as PDF', 'nsol-seo'); ?>
                </button>
            </p>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
}

<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Email_Alerts
{
    public function __construct()
    {
        add_action('nsol_seo_check_broken_links', [$this, 'check_broken_links_alert']);
        add_action('nsol_seo_check_indexing', [$this, 'check_indexing_alert']);
    }

    public function send_weekly_report()
    {
        $settings = get_option('nsol_seo_settings', []);
        $recipients = isset($settings['report_emails']) ? $settings['report_emails'] : get_option('admin_email');
        $recipients = array_map('trim', explode(',', $recipients));

        $auditor = new NSOL_SEO_Auditor();
        $scores = $auditor->get_scores();
        $suggestions = $auditor->get_all_suggestions('pending');
        $stats = $auditor->get_stat_counts();

        $subject = sprintf(__('Weekly SEO Report - %s', 'nsol-seo'), get_bloginfo('name'));

        $body = $this->get_report_html($scores, $suggestions, $stats);

        foreach ($recipients as $email) {
            $email = sanitize_email(trim($email));
            if (is_email($email)) {
                wp_mail($email, $subject, $body, [
                    'Content-Type: text/html; charset=UTF-8',
                ]);
            }
        }
    }

    public function send_alert($type, $title, $message, $severity = 'medium')
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_ALERTS);

        $wpdb->insert($table, [
            'type'     => sanitize_text_field($type),
            'severity' => sanitize_text_field($severity),
            'title'    => sanitize_text_field($title),
            'message'  => sanitize_textarea_field($message),
        ]);

        $settings = get_option('nsol_seo_settings', []);
        if (isset($settings['alert_emails']) && !empty($settings['alert_emails'])) {
            $recipients = array_map('trim', explode(',', $settings['alert_emails']));
            $subject = sprintf(__('[NSOL SEO] %s: %s', 'nsol-seo'), ucfirst($severity), $title);
            foreach ($recipients as $email) {
                $email = sanitize_email(trim($email));
                if (is_email($email)) {
                    wp_mail($email, $subject, $message, [
                        'Content-Type: text/html; charset=UTF-8',
                    ]);
                }
            }
        }
    }

    public function get_alerts($dismissed = false)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_ALERTS);
        $where = $dismissed ? '' : 'WHERE dismissed = 0';
        return $wpdb->get_results("SELECT * FROM $table $where ORDER BY created_at DESC LIMIT 50", ARRAY_A);
    }

    public function dismiss_alert($id)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_ALERTS);
        return $wpdb->update($table, ['dismissed' => 1], ['id' => intval($id)]);
    }

    public function get_alert_count()
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_ALERTS);
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE dismissed = 0");
    }

    public function check_broken_links_alert()
    {
        global $wpdb;
        $posts = $wpdb->get_results("SELECT post_content FROM {$wpdb->posts} WHERE post_type IN ('page','post') AND post_status = 'publish' LIMIT 10");

        $broken = 0;
        foreach ($posts as $p) {
            preg_match_all('/<a[^>]+href=["\'](https?:\/\/[^"\']+)["\']/i', $p->post_content, $m);
            foreach (array_slice(array_unique($m[1]), 0, 5) as $url) {
                $r = wp_remote_head($url, ['timeout' => 5]);
                if (is_wp_error($r) || wp_remote_retrieve_response_code($r) >= 400) {
                    $broken++;
                }
            }
        }

        if ($broken > 0) {
            $this->send_alert('broken_links', 'warning',
                sprintf(__('%d broken links detected', 'nsol-seo'), $broken),
                sprintf(__('Found %d broken links on your site. Review and fix them to maintain good SEO.', 'nsol-seo'), $broken)
            );
        }
    }

    public function check_indexing_alert()
    {
        $r = wp_remote_get(home_url(), ['timeout' => 10]);
        if (is_wp_error($r)) {
            $this->send_alert('indexing', 'critical',
                __('Site not accessible for indexing', 'nsol-seo'),
                __('Your homepage is not responding. Search engines may be unable to index your site.', 'nsol-seo')
            );
            return;
        }

        $code = wp_remote_retrieve_response_code($r);
        if ($code !== 200) {
            $this->send_alert('indexing', 'high',
                __('Homepage returns non-200 status code', 'nsol-seo'),
                sprintf(__('Homepage returned HTTP %d. This could be due to maintenance, errors, or redirects.', 'nsol-seo'), $code)
            );
        }

        if (function_exists('wp_robots') && !get_option('blog_public')) {
            $this->send_alert('indexing', 'critical',
                __('Site is discouraging search engines', 'nsol-seo'),
                __('Your WordPress settings are set to discourage search engines from indexing your site. Go to Settings > Reading and uncheck the box.', 'nsol-seo')
            );
        }
    }

    private function get_report_html($scores, $suggestions, $stats)
    {
        $site_name = get_bloginfo('name');
        $site_url = home_url();

        ob_start();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #2D3436; line-height: 1.6; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #6C5CE7; color: #fff; padding: 30px; border-radius: 12px 12px 0 0; text-align: center; }
                .header h1 { margin: 0; font-size: 24px; }
                .header p { margin: 8px 0 0; opacity: 0.9; }
                .section { background: #fff; border: 1px solid #E8ECF1; padding: 24px; margin: 16px 0; border-radius: 8px; }
                .section h2 { margin: 0 0 16px; font-size: 18px; color: #6C5CE7; }
                .score-grid { display: flex; gap: 12px; flex-wrap: wrap; }
                .score-item { flex: 1; min-width: 80px; text-align: center; padding: 12px; background: #F8F9FD; border-radius: 8px; }
                .score-value { font-size: 24px; font-weight: 700; }
                .score-label { font-size: 12px; color: #636E72; margin-top: 4px; }
                .priority-item { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #F0F1F7; }
                .badge { display: inline-block; padding: 2px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
                .badge-critical { background: #FDE8E4; color: #E17055; }
                .badge-high { background: #FDE8E4; color: #C0392B; }
                .badge-medium { background: #FEF3D5; color: #B7950B; }
                .badge-low { background: #E8F4FD; color: #2980B9; }
                .footer { text-align: center; padding: 20px; color: #636E72; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1><?php echo esc_html($site_name); ?></h1>
                    <p><?php esc_html_e('Weekly SEO Report', 'nsol-seo'); ?></p>
                    <p style="font-size:12px;"><?php echo esc_url($site_url); ?></p>
                </div>

                <div class="section">
                    <h2><?php esc_html_e('SEO Scores', 'nsol-seo'); ?></h2>
                    <div class="score-grid">
                        <div class="score-item">
                            <div class="score-value"><?php echo intval($scores['seo_score']); ?></div>
                            <div class="score-label"><?php esc_html_e('Overall', 'nsol-seo'); ?></div>
                        </div>
                        <div class="score-item">
                            <div class="score-value"><?php echo intval($scores['readability_score']); ?></div>
                            <div class="score-label"><?php esc_html_e('Readability', 'nsol-seo'); ?></div>
                        </div>
                        <div class="score-item">
                            <div class="score-value"><?php echo intval($scores['performance_score']); ?></div>
                            <div class="score-label"><?php esc_html_e('Performance', 'nsol-seo'); ?></div>
                        </div>
                        <div class="score-item">
                            <div class="score-value"><?php echo intval($scores['mobile_score']); ?></div>
                            <div class="score-label"><?php esc_html_e('Mobile', 'nsol-seo'); ?></div>
                        </div>
                    </div>
                </div>

                <div class="section">
                    <h2><?php esc_html_e('Issues Summary', 'nsol-seo'); ?></h2>
                    <?php foreach (['critical', 'high', 'medium', 'low'] as $level): ?>
                        <?php if (isset($stats[$level]) && $stats[$level] > 0): ?>
                            <div class="priority-item">
                                <span class="badge badge-<?php echo $level; ?>">
                                    <?php echo esc_html(ucfirst($level)); ?>
                                </span>
                                <span><?php echo intval($stats[$level]); ?> <?php esc_html_e('issues', 'nsol-seo'); ?></span>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if (array_sum($stats) === 0): ?>
                        <p><?php esc_html_e('No issues found. Great job!', 'nsol-seo'); ?></p>
                    <?php endif; ?>
                </div>

                <?php if (!empty($suggestions)): ?>
                <div class="section">
                    <h2><?php esc_html_e('Top Suggestions', 'nsol-seo'); ?></h2>
                    <?php foreach (array_slice($suggestions, 0, 5) as $s): ?>
                        <div class="priority-item">
                            <span class="badge badge-<?php echo esc_attr($s['priority']); ?>">
                                <?php echo esc_html(ucfirst($s['priority'])); ?>
                            </span>
                            <span><?php echo esc_html($s['title']); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="footer">
                    <p><?php esc_html_e('Generated by NSOL SEO Solution', 'nsol-seo'); ?></p>
                    <p>
                        <a href="<?php echo admin_url('admin.php?page=nsol-seo'); ?>">
                            <?php esc_html_e('View Full Dashboard', 'nsol-seo'); ?>
                        </a>
                    </p>
                </div>
            </div>
        </body>
        </html>
        <?php
        return ob_get_clean();
    }
}

<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Auditor
{
    private $ai;

    public function __construct()
    {
        $this->ai = new NSOL_SEO_AI_Integration();
    }

    public function run_audit()
    {
        NSOL_SEO_Database::log_audit('run_audit', 'Full SEO audit started');
        $this->clear_suggestions();

        $this->audit_homepage();
        $this->audit_title_tag();
        $this->audit_meta_description();
        $this->audit_og_tags();
        $this->audit_headings();
        $this->audit_images();
        $this->audit_links();
        $this->audit_readability();
        $this->audit_performance();
        $this->audit_mobile();
        $this->audit_schema();
        $this->audit_sitemap();
        $this->audit_robots();
        $this->audit_permalinks();
        $this->audit_content_length();
        $this->audit_canonical();
        $this->audit_language();
        $this->audit_ssl();
        $this->audit_favicon();
        $this->audit_author_meta();
        $this->audit_social_links();
        $this->audit_broken_links();
        $this->audit_content_gaps();
        $this->audit_keyword_density();
        $this->audit_comment_spam();
        $this->audit_plugin_overload();
        $this->audit_database();

        $this->calculate_scores();
        NSOL_SEO_Database::log_audit('run_audit', 'Full SEO audit completed');
    }

    public function get_all_suggestions($status = '')
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        $where = $status ? $wpdb->prepare("WHERE status = %s", $status) : '';
        return $wpdb->get_results(
            "SELECT * FROM $table $where ORDER BY FIELD(priority,'critical','high','medium','low') ASC, id DESC",
            ARRAY_A
        );
    }

    public function get_suggestions_by_type($type)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE type = %s AND status = 'pending' ORDER BY FIELD(priority,'critical','high','medium','low') ASC",
            $type
        ), ARRAY_A);
    }

    public function get_suggestion_count($status = 'pending')
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE status = %s", $status
        ));
    }

    public function get_scores()
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SCORES);
        $row = $wpdb->get_row("SELECT * FROM $table ORDER BY id DESC LIMIT 1", ARRAY_A);
        return $row ?: [
            'seo_score'          => 0,
            'readability_score'  => 0,
            'performance_score'  => 0,
            'mobile_score'       => 0,
            'backlink_score'     => 0,
            'keyword_score'      => 0,
            'technical_score'    => 0,
        ];
    }

    public function dismiss_suggestion($id)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        return $wpdb->update($table, ['status' => 'dismissed'], ['id' => intval($id)]);
    }

    public function fix_suggestion($id)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        return $wpdb->update($table, ['status' => 'fixed', 'fixed_at' => current_time('mysql')], ['id' => intval($id)]);
    }

    public function clear_suggestions()
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        return $wpdb->query("DELETE FROM $table WHERE status = 'pending'");
    }

    public function add_suggestion($type, $priority, $title, $description, $current_value = '', $suggested_value = '', $fix_instructions = '', $auto_fixable = false)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);

        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE title = %s AND status = 'pending'",
            $title
        ));

        if ($exists) return;

        $ai_generated = 0;

        if ($this->ai->is_available() && empty($suggested_value)) {
            $ai_suggestion = $this->ai->suggest_content_improvements($title, $current_value);
            if (!empty($ai_suggestion)) {
                $suggested_value = $ai_suggestion;
                $ai_generated = 1;
            }
        }

        $wpdb->insert($table, [
            'type'            => sanitize_text_field($type),
            'priority'        => sanitize_text_field($priority),
            'title'           => sanitize_text_field($title),
            'description'     => sanitize_textarea_field($description),
            'current_value'   => sanitize_text_field($current_value),
            'suggested_value' => sanitize_textarea_field($suggested_value),
            'fix_instructions' => sanitize_textarea_field($fix_instructions),
            'ai_generated'    => $ai_generated,
            'auto_fixable'    => $auto_fixable && in_array($type, NSOL_SEO_Auto_Fixer::FIXABLE, true) ? 1 : 0,
        ]);
    }

    public function get_stat_counts()
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        $results = $wpdb->get_results(
            "SELECT priority, COUNT(*) as count FROM $table WHERE status = 'pending' GROUP BY priority",
            OBJECT_K
        );
        return [
            'critical' => isset($results['critical']) ? (int) $results['critical']->count : 0,
            'high'     => isset($results['high']) ? (int) $results['high']->count : 0,
            'medium'   => isset($results['medium']) ? (int) $results['medium']->count : 0,
            'low'      => isset($results['low']) ? (int) $results['low']->count : 0,
        ];
    }

    public function get_score_history($days = 30)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SCORES);
        $since = date('Y-m-d', current_time('timestamp') - ($days * DAY_IN_SECONDS));
        return $wpdb->get_results(
            $wpdb->prepare(
                "SELECT DATE(created_at) as date, AVG(seo_score) as score FROM $table WHERE created_at >= %s GROUP BY DATE(created_at) ORDER BY date ASC",
                $since
            ),
            ARRAY_A
        );
    }

    private function calculate_scores()
    {
        global $wpdb;
        $suggestions_table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        $scores_table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SCORES);

        $pending = (int) $wpdb->get_var("SELECT COUNT(*) FROM $suggestions_table WHERE status = 'pending'");
        $critical = (int) $wpdb->get_var("SELECT COUNT(*) FROM $suggestions_table WHERE status = 'pending' AND priority = 'critical'");
        $high = (int) $wpdb->get_var("SELECT COUNT(*) FROM $suggestions_table WHERE status = 'pending' AND priority = 'high'");

        $meta_issues = (int) $wpdb->get_var("SELECT COUNT(*) FROM $suggestions_table WHERE type = 'meta' AND status = 'pending'");
        $heading_issues = (int) $wpdb->get_var("SELECT COUNT(*) FROM $suggestions_table WHERE type = 'headings' AND status = 'pending'");
        $image_issues = (int) $wpdb->get_var("SELECT COUNT(*) FROM $suggestions_table WHERE type = 'images' AND status = 'pending'");
        $perf_issues = (int) $wpdb->get_var("SELECT COUNT(*) FROM $suggestions_table WHERE type = 'performance' AND status = 'pending'");
        $mobile_issues = (int) $wpdb->get_var("SELECT COUNT(*) FROM $suggestions_table WHERE type = 'mobile' AND status = 'pending'");
        $schema_issues = (int) $wpdb->get_var("SELECT COUNT(*) FROM $suggestions_table WHERE type = 'schema' AND status = 'pending'");

        $seo_issues = $meta_issues + $heading_issues + $image_issues + $schema_issues;
        $seo_score = max(0, 100 - ($seo_issues * 5) - ($critical * 15) - ($high * 8));
        $seo_score = min(100, $seo_score);

        $readability_score = max(0, 100 - ($this->get_type_count('readability') * 10));
        $performance_score = max(0, 100 - ($perf_issues * 12));
        $mobile_score = max(0, 100 - ($mobile_issues * 15));

        $backlink_score = 50;
        $keyword_score = max(0, 100 - ($this->get_type_count('keywords') * 10));
        $technical_score = max(0, 100 - (($this->get_type_count('sitemap') + $this->get_type_count('robots') + $this->get_type_count('permalinks')) * 15));

        $wpdb->insert($scores_table, [
            'page_url'           => home_url(),
            'seo_score'          => $seo_score,
            'readability_score'  => $readability_score,
            'performance_score'  => $performance_score,
            'mobile_score'       => $mobile_score,
            'backlink_score'     => $backlink_score,
            'keyword_score'      => $keyword_score,
            'technical_score'    => $technical_score,
        ]);
    }

    private function get_type_count($type)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table WHERE type = %s AND status = 'pending'", $type
        ));
    }

    public function get_site_speed_score()
    {
        $scores_table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_PAGE_SPEED);
        global $wpdb;
        $row = $wpdb->get_row("SELECT * FROM $scores_table ORDER BY checked_at DESC LIMIT 1", ARRAY_A);
        return $row;
    }

    private function audit_homepage()
    {
        $home = home_url();
        $r = wp_remote_get($home, ['timeout' => 15]);
        if (is_wp_error($r)) {
            $this->add_suggestion('homepage', 'critical',
                __('Homepage is not accessible', 'nsol-seo'),
                __('Your homepage returned an error. Search engines cannot index it.', 'nsol-seo'),
                $r->get_error_message(),
                __('Fix server or hosting issue causing homepage errors.', 'nsol-seo'),
                __('Check your server error logs, disable problematic plugins, or contact your hosting provider.', 'nsol-seo')
            );
            return;
        }
        $code = wp_remote_retrieve_response_code($r);
        if ($code !== 200) {
            $this->add_suggestion('homepage', 'critical',
                __('Homepage returns non-200 status', 'nsol-seo'),
                sprintf(__('Homepage returns HTTP %d instead of 200.', 'nsol-seo'), $code),
                'HTTP ' . $code,
                'HTTP 200',
                __('Fix redirects or server configuration to return 200.', 'nsol-seo')
            );
        }
    }

    private function audit_title_tag()
    {
        $home = home_url();
        $r = wp_remote_get($home, ['timeout' => 15]);
        if (is_wp_error($r)) return;
        $html = wp_remote_retrieve_body($r);

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();

        $title_nodes = $dom->getElementsByTagName('title');
        if ($title_nodes->length === 0 || empty(trim($title_nodes->item(0)->textContent))) {
            $this->add_suggestion('meta', 'critical',
                __('Missing <title> tag', 'nsol-seo'),
                __('Every page needs a unique, descriptive title tag for SEO.', 'nsol-seo'),
                __('No title tag found', 'nsol-seo'),
                __('Add a unique title tag (50-60 characters) containing primary keywords.', 'nsol-seo'),
                __('Go to Settings > General and set a Site Title, or write page titles in the NSOL SEO box of each page.', 'nsol-seo'),
                true
            );
            return;
        }
        $title = trim($title_nodes->item(0)->textContent);
        $len = mb_strlen($title);
        if ($len > 65) {
            $this->add_suggestion('meta', 'high',
                __('Title tag is too long', 'nsol-seo'),
                sprintf(__('Current title is %d characters. Keep titles under 60 characters.', 'nsol-seo'), $len),
                $title,
                wp_trim_words($title, 8),
                __('Shorten your title to 50-60 characters, keeping primary keywords near the start.', 'nsol-seo'),
                false
            );
        } elseif ($len < 20) {
            $this->add_suggestion('meta', 'medium',
                __('Title tag is too short', 'nsol-seo'),
                sprintf(__('Current title is %d characters. Use 30-60 characters for best results.', 'nsol-seo'), $len),
                $title,
                $title . ' - ' . get_bloginfo('description'),
                __('Expand your title to include your primary keyword and brand name.', 'nsol-seo'),
                false
            );
        }
    }

    private function audit_meta_description()
    {
        $home = home_url();
        $r = wp_remote_get($home, ['timeout' => 15]);
        if (is_wp_error($r)) return;
        $html = wp_remote_retrieve_body($r);

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query("//meta[@name='description']/@content");

        if (!$nodes || $nodes->length === 0 || empty(trim($nodes->item(0)->nodeValue))) {
            $this->add_suggestion('meta', 'critical',
                __('Missing meta description', 'nsol-seo'),
                __('Meta descriptions appear in search results and impact click-through rates.', 'nsol-seo'),
                __('No meta description', 'nsol-seo'),
                $this->ai->is_available() ? __('Use AI to generate description', 'nsol-seo') : __('Add a compelling meta description (120-160 characters)', 'nsol-seo'),
                __('Write one in NSOL SEO > Shop SEO > Home page text.', 'nsol-seo'),
                true
            );
            return;
        }
        $desc = trim($nodes->item(0)->nodeValue);
        $len = mb_strlen($desc);
        if ($len > 165) {
            $this->add_suggestion('meta', 'high',
                __('Meta description is too long', 'nsol-seo'),
                sprintf(__('Currently %d characters. Keep it under 160.', 'nsol-seo'), $len),
                $desc,
                mb_substr($desc, 0, 155) . '...',
                __('Trim your meta description to between 120-160 characters.', 'nsol-seo'),
                true
            );
        } elseif ($len < 110) {
            $this->add_suggestion('meta', 'medium',
                __('Meta description could be improved', 'nsol-seo'),
                sprintf(__('Currently %d characters. Aim for 120-160.', 'nsol-seo'), $len),
                $desc,
                __('Expand your meta description with compelling copy and keywords.', 'nsol-seo'),
                __('Write a description that includes primary keywords and a clear call-to-action.', 'nsol-seo'),
                false
            );
        }
    }

    private function audit_og_tags()
    {
        $home = home_url();
        $r = wp_remote_get($home, ['timeout' => 15]);
        if (is_wp_error($r)) return;
        $html = wp_remote_retrieve_body($r);

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);
        $og_tags = ['og:title', 'og:description', 'og:image', 'og:type', 'og:url'];
        $missing = [];
        foreach ($og_tags as $tag) {
            $nodes = $xpath->query("//meta[@property='{$tag}']");
            if (!$nodes || $nodes->length === 0) {
                $missing[] = $tag;
            }
        }
        if (!empty($missing)) {
            $this->add_suggestion('meta', 'medium',
                __('Missing Open Graph tags', 'nsol-seo'),
                sprintf(__('Missing: %s. OG tags control social media previews.', 'nsol-seo'), implode(', ', $missing)),
                __('Missing ' . count($missing) . ' OG tags', 'nsol-seo'),
                __('Add all essential OG tags for better social sharing.', 'nsol-seo'),
                __('NSOL SEO adds these. Add a logo in NSOL SEO > Shop SEO if the picture is missing, and check that your theme calls wp_head().', 'nsol-seo'),
                false
            );
        }
    }

    private function audit_headings()
    {
        global $wpdb;
        $pages = $wpdb->get_results("SELECT ID, post_content, post_title FROM {$wpdb->posts} WHERE post_type IN ('page','post') AND post_status = 'publish' LIMIT 20");

        $no_h1 = 0;
        $multi_h1 = 0;
        $total = count($pages);

        if ($total === 0) {
            $this->add_suggestion('headings', 'high',
                __('No published content to audit', 'nsol-seo'),
                __('Create pages and posts before running a heading audit.', 'nsol-seo'),
                '0 pages',
                __('Publish at least one page or post.', 'nsol-seo'),
                __('Start creating content from Posts > Add New or Pages > Add New.', 'nsol-seo')
            );
            return;
        }

        foreach ($pages as $p) {
            $h1 = preg_match_all('/<h1[^>]*>/i', $p->post_content, $m);
            if ($h1 === 0) {
                $no_h1++;
            } elseif ($h1 > 1) {
                $multi_h1++;
            }
        }

        if ($no_h1 > 0) {
            $this->add_suggestion('headings', 'high',
                sprintf(__('%d pages missing H1 tag', 'nsol-seo'), $no_h1),
                __('Each page should have exactly one H1 tag for proper hierarchy.', 'nsol-seo'),
                sprintf(__('%d of %d pages without H1', 'nsol-seo'), $no_h1, $total),
                __('Add one H1 tag per page containing the primary keyword.', 'nsol-seo'),
                __('Use the page title as your H1 heading.', 'nsol-seo'),
                false
            );
        }
        if ($multi_h1 > 0) {
            $this->add_suggestion('headings', 'high',
                sprintf(__('%d pages have multiple H1 tags', 'nsol-seo'), $multi_h1),
                __('Multiple H1s confuse search engines about your content hierarchy.', 'nsol-seo'),
                sprintf(__('%d pages with multiple H1', 'nsol-seo'), $multi_h1),
                __('Use only one H1 per page. Convert extra H1s to H2 or H3.', 'nsol-seo'),
                __('Edit your templates to ensure only one H1 is output per page.', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_images()
    {
        global $wpdb;
        $posts = $wpdb->get_results("SELECT post_content FROM {$wpdb->posts} WHERE post_type IN ('page','post') AND post_status = 'publish' AND post_content != '' LIMIT 30");

        $total_imgs = 0;
        $no_alt = 0;

        foreach ($posts as $p) {
            preg_match_all('/<img[^>]+>/i', $p->post_content, $m);
            foreach ($m[0] as $img) {
                $total_imgs++;
                if (!preg_match('/alt\s*=\s*["\']/i', $img)) {
                    $no_alt++;
                }
            }
        }

        if ($total_imgs === 0) {
            $this->add_suggestion('images', 'low',
                __('No images found in content', 'nsol-seo'),
                __('Adding images improves engagement and SEO.', 'nsol-seo'),
                '0 images',
                __('Add relevant images to your posts and pages.', 'nsol-seo'),
                __('Use the WordPress media library to add images to your content.', 'nsol-seo')
            );
            return;
        }

        $pct = round(($no_alt / $total_imgs) * 100);
        if ($pct > 20) {
            $this->add_suggestion('images', 'high',
                sprintf(__('%d%% of images lack alt text', 'nsol-seo'), $pct),
                __('Alt text improves accessibility and helps search engines understand images.', 'nsol-seo'),
                sprintf(__('%d of %d images missing alt text', 'nsol-seo'), $no_alt, $total_imgs),
                __('Add descriptive alt text to all images.', 'nsol-seo'),
                __('Edit each image in the media library and add alt text. Use AI to auto-generate if available.', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_links()
    {
        global $wpdb;
        $posts = $wpdb->get_results("SELECT post_content FROM {$wpdb->posts} WHERE post_type IN ('page','post') AND post_status = 'publish' AND post_content != '' LIMIT 20");

        $internal = 0;
        $external = 0;
        $no_links = 0;
        $total = count($posts);
        $site_url = home_url();

        foreach ($posts as $p) {
            preg_match_all('/<a[^>]+href=["\']([^"\']+)["\']/i', $p->post_content, $m);
            if (empty($m[1])) {
                $no_links++;
                continue;
            }
            foreach ($m[1] as $link) {
                if (strpos($link, $site_url) !== false || strpos($link, '/') === 0 && strpos($link, '//') !== 0) {
                    $internal++;
                } elseif (strpos($link, 'http') === 0 || strpos($link, '//') === 0) {
                    $external++;
                }
            }
        }

        if ($no_links > 0) {
            $this->add_suggestion('links', 'medium',
                sprintf(__('%d pages have zero links', 'nsol-seo'), $no_links),
                __('Internal linking distributes page authority and improves navigation.', 'nsol-seo'),
                sprintf(__('%d pages without links', 'nsol-seo'), $no_links),
                __('Add internal links to connect your content.', 'nsol-seo'),
                __('Link to related posts or pages naturally within your content.', 'nsol-seo'),
                false
            );
        }
        if ($internal < 3 && $total > 0) {
            $this->add_suggestion('links', 'high',
                __('Very few internal links detected', 'nsol-seo'),
                __('Internal links are crucial for SEO and user experience.', 'nsol-seo'),
                sprintf(__('%d internal links across %d pages', 'nsol-seo'), $internal, $total),
                __('Build a strong internal linking structure.', 'nsol-seo'),
                __('Add 3-5 internal links per page, linking to relevant content.', 'nsol-seo'),
                false
            );
        }
        if ($external === 0 && $total > 0) {
            $this->add_suggestion('links', 'low',
                __('No external links found', 'nsol-seo'),
                __('Linking to authoritative sources can improve credibility and SEO.', 'nsol-seo'),
                '0 external links',
                __('Link to relevant authoritative sources (with target="_blank" rel="noopener").', 'nsol-seo'),
                __('Add outbound links to reputable sources when citing data or references.', 'nsol-seo'),
                false
            );
        }
    }

    private function audit_readability()
    {
        global $wpdb;
        $posts = $wpdb->get_results("SELECT post_content FROM {$wpdb->posts} WHERE post_type IN ('page','post') AND post_status = 'publish' AND post_content != '' LIMIT 10");

        $short = 0;
        $long_paras = 0;

        foreach ($posts as $p) {
            $text = strip_tags($p->post_content);
            $wc = str_word_count($text);
            if ($wc < 300) {
                $short++;
            }

            $paras = preg_split('/\n\s*\n/', $p->post_content);
            foreach ($paras as $para) {
                if (str_word_count(strip_tags($para)) > 150) {
                    $long_paras++;
                }
            }
        }

        if ($short > 0) {
            $this->add_suggestion('readability', 'medium',
                sprintf(__('%d pages have under 300 words', 'nsol-seo'), $short),
                __('Search engines favor comprehensive, in-depth content.', 'nsol-seo'),
                sprintf(__('%d pages under 300 words', 'nsol-seo'), $short),
                __('Expand content to at least 500-1000 words per page.', 'nsol-seo'),
                __('Add more paragraphs, examples, and detailed explanations to short pages.', 'nsol-seo'),
                false
            );
        }
        if ($long_paras > 0) {
            $this->add_suggestion('readability', 'medium',
                __('Long paragraphs hurt readability', 'nsol-seo'),
                __('Break long paragraphs into shorter ones (2-4 sentences each).', 'nsol-seo'),
                sprintf(__('%d long paragraphs found', 'nsol-seo'), $long_paras),
                __('Keep paragraphs under 150 words for better readability.', 'nsol-seo'),
                __('Use short paragraphs with subheadings to break up text.', 'nsol-seo'),
                false
            );
        }
    }

    private function audit_performance()
    {
        $plugins = get_option('active_plugins');
        $count = count($plugins);
        if ($count > 40) {
            $this->add_suggestion('performance', 'high',
                __('Too many active plugins', 'nsol-seo'),
                __('Each plugin can add bloat and slow down your site.', 'nsol-seo'),
                sprintf(__('%d active plugins', 'nsol-seo'), $count),
                __('Deactivate unused plugins. Aim for under 25.', 'nsol-seo'),
                __('Go to Plugins and deactivate anything not essential.', 'nsol-seo'),
                true
            );
        }

        $scores_table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_PAGE_SPEED);
        global $wpdb;
        $speed = $wpdb->get_row("SELECT * FROM $scores_table ORDER BY checked_at DESC LIMIT 1", ARRAY_A);
        if ($speed && isset($speed['overall_score']) && $speed['overall_score'] < 50) {
            $this->add_suggestion('performance', 'high',
                __('Site speed score is low', 'nsol-seo'),
                sprintf(__('Current score: %d/100. Slow sites rank lower.', 'nsol-seo'), $speed['overall_score']),
                sprintf(__('Score: %d', 'nsol-seo'), $speed['overall_score']),
                __('Optimize images, enable caching, and use a CDN to improve speed.', 'nsol-seo'),
                __('Turn off plugins you do not use, make large images smaller, and ask your host about caching.', 'nsol-seo'),
                false
            );
        }

        if (!get_option('permalink_structure') || strpos(get_option('permalink_structure'), '%postname%') === false) {
            $this->add_suggestion('permalinks', 'critical',
                __('Permalinks are not SEO-friendly', 'nsol-seo'),
                __('Post name permalinks (/%postname%/) are strongly recommended for SEO.', 'nsol-seo'),
                get_option('permalink_structure') ?: 'Plain',
                'Set to /%postname%/',
                __('Go to Settings > Permalinks and select "Post name".', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_mobile()
    {
        $this->add_suggestion('mobile', 'low',
            __('Run a mobile-friendliness test', 'nsol-seo'),
            __('Google uses mobile-first indexing. Your site must work perfectly on phones.', 'nsol-seo'),
            __('Manual check recommended', 'nsol-seo'),
            __('Use Google\'s Mobile-Friendly Test tool.', 'nsol-seo'),
            __('Visit https://search.google.com/test/mobile-friendly and test your site.', 'nsol-seo'),
            false
        );
    }

    private function audit_schema()
    {
        $r = wp_remote_get(home_url(), ['timeout' => 10]);
        if (is_wp_error($r)) return;
        $html = wp_remote_retrieve_body($r);

        if (!preg_match('/application\/ld\+json|itemscope|schema\.org/i', $html)) {
            $this->add_suggestion('schema', 'high',
                __('No Schema.org structured data detected', 'nsol-seo'),
                __('Schema markup helps search engines understand your content and enables rich snippets.', 'nsol-seo'),
                __('No schema found', 'nsol-seo'),
                __('Add Organization, Website, and Article schema markup.', 'nsol-seo'),
                __('NSOL SEO adds these on the home page. Fill in NSOL SEO > Shop SEO, and check that your theme calls wp_head().', 'nsol-seo'),
                false
            );
        }
    }

    private function audit_sitemap()
    {
        $found = false;
        $paths = ['/wp-sitemap.xml', '/sitemap.xml', '/sitemap_index.xml'];
        foreach ($paths as $p) {
            $r = wp_remote_head(home_url($p), ['timeout' => 8]);
            if (!is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            $this->add_suggestion('sitemap', 'critical',
                __('No XML sitemap detected', 'nsol-seo'),
                __('XML sitemaps help search engines discover and index your content.', 'nsol-seo'),
                __('No sitemap found', 'nsol-seo'),
                __('Use the sitemap WordPress makes at /wp-sitemap.xml.', 'nsol-seo'),
                __('Allow search engines in Settings > Reading, then save Settings > Permalinks once.', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_robots()
    {
        $r = wp_remote_get(home_url('/robots.txt'), ['timeout' => 10]);
        if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) {
            $this->add_suggestion('robots', 'high',
                __('robots.txt not accessible or missing', 'nsol-seo'),
                __('A robots.txt file guides search engine crawlers.', 'nsol-seo'),
                __('Not accessible', 'nsol-seo'),
                __('Create a robots.txt file with proper directives.', 'nsol-seo'),
                __('Create a robots.txt file in your site root with sitemap reference and crawl directives.', 'nsol-seo'),
                true
            );
        } else {
            $body = wp_remote_retrieve_body($r);
            if (strpos($body, 'Sitemap:') === false) {
                $this->add_suggestion('robots', 'medium',
                    __('robots.txt missing Sitemap directive', 'nsol-seo'),
                    __('Adding your sitemap URL to robots.txt helps crawlers find it faster.', 'nsol-seo'),
                    __('No Sitemap directive', 'nsol-seo'),
                    __('Add Sitemap: https://yoursite.com/wp-sitemap.xml to robots.txt.', 'nsol-seo'),
                    __('Edit robots.txt and add "Sitemap: ' . home_url('/wp-sitemap.xml') . '"', 'nsol-seo'),
                    true
                );
            }
        }
    }

    private function audit_permalinks()
    {
        $structure = get_option('permalink_structure');
        if (empty($structure)) {
            $this->add_suggestion('permalinks', 'critical',
                __('Plain permalinks are enabled', 'nsol-seo'),
                __('Plain permalinks (?p=123) are terrible for SEO and user experience.', 'nsol-seo'),
                __('Plain', 'nsol-seo'),
                __('Set to /%postname%/', 'nsol-seo'),
                __('Go to Settings > Permalinks and select "Post name".', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_content_length()
    {
        global $wpdb;
        $count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish'");

        if ($count < 5) {
            $this->add_suggestion('content', 'high',
                __('Not enough published content', 'nsol-seo'),
                __('Sites with more high-quality content rank better.', 'nsol-seo'),
                sprintf(__('%d published posts', 'nsol-seo'), $count),
                __('Publish at least 15-20 high-quality, SEO-optimized posts.', 'nsol-seo'),
                __('Create a content calendar and publish consistently.', 'nsol-seo'),
                false
            );
            return;
        }

        $words = $wpdb->get_results("SELECT LENGTH(post_content) as len FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' LIMIT 20");
        $total_words = 0;
        $count = count($words);
        foreach ($words as $w) {
            $total_words += str_word_count(strip_tags($w->len ?: ''));
        }
        $avg = $count > 0 ? $total_words / $count : 0;

        if ($avg < 500) {
            $this->add_suggestion('content', 'medium',
                __('Average content length is low', 'nsol-seo'),
                sprintf(__('Average: ~%d words. Longer content (1000+ words) tends to rank better.', 'nsol-seo'), round($avg)),
                sprintf(__('~%d words avg', 'nsol-seo'), round($avg)),
                __('Aim for 1000-2500 words per post for better rankings.', 'nsol-seo'),
                __('Expand existing short posts with more details, examples, and sections.', 'nsol-seo'),
                false
            );
        }
    }

    private function audit_canonical()
    {
        $home = home_url();
        $r = wp_remote_get($home, ['timeout' => 10]);
        if (is_wp_error($r)) return;
        $html = wp_remote_retrieve_body($r);
        if (!preg_match('/<link\s+rel=["\']canonical["\']/i', $html)) {
            $this->add_suggestion('meta', 'medium',
                __('No canonical URL tag detected', 'nsol-seo'),
                __('Canonical tags prevent duplicate content issues.', 'nsol-seo'),
                __('No canonical tag', 'nsol-seo'),
                __('Add rel="canonical" link tag to each page.', 'nsol-seo'),
                __('NSOL SEO adds these. Check that your theme calls wp_head().', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_language()
    {
        $r = wp_remote_get(home_url(), ['timeout' => 10]);
        if (is_wp_error($r)) return;
        $html = wp_remote_retrieve_body($r);
        if (!preg_match('/<html[^>]+lang=["\']/i', $html)) {
            $this->add_suggestion('meta', 'low',
                __('HTML lang attribute not detected', 'nsol-seo'),
                __('The lang attribute helps search engines understand your content language.', 'nsol-seo'),
                __('Missing lang attribute', 'nsol-seo'),
                __('Add lang="en" (or your language) to the <html> tag.', 'nsol-seo'),
                __('Edit header.php to add language_attributes() in the <html> tag.', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_ssl()
    {
        if (!is_ssl()) {
            $this->add_suggestion('security', 'critical',
                __('Site is not using HTTPS', 'nsol-seo'),
                __('HTTPS is a confirmed ranking factor. Without it, users and search engines distrust your site.', 'nsol-seo'),
                __('HTTP (no SSL)', 'nsol-seo'),
                __('Install an SSL certificate and force HTTPS.', 'nsol-seo'),
                __('Contact your hosting provider for a free SSL certificate (Let\'s Encrypt). Then ask them to send all visitors to https.', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_favicon()
    {
        $r = wp_remote_get(home_url('/favicon.ico'), ['timeout' => 8]);
        if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) {
            $this->add_suggestion('meta', 'low',
                __('No favicon detected', 'nsol-seo'),
                __('Favicons appear in browser tabs and search results, improving brand recognition.', 'nsol-seo'),
                __('No favicon', 'nsol-seo'),
                __('Upload a favicon via Appearance > Customize > Site Identity.', 'nsol-seo'),
                __('Go to Appearance > Customize > Site Identity and upload a favicon.', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_author_meta()
    {
        global $wpdb;
        $has_author = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = '_byline' OR meta_key = 'author'");
        if (!$has_author) {
            $posts = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_author > 0");
            if ($posts > 0) {
                $this->add_suggestion('meta', 'low',
                    __('Consider adding author schema markup', 'nsol-seo'),
                    __('Author markup can enable author rich snippets in search results.', 'nsol-seo'),
                    __('No author schema', 'nsol-seo'),
                    __('Add author meta tags or schema markup to author pages.', 'nsol-seo'),
                    __('Fill in the author profile under Users > Profile.', 'nsol-seo'),
                    false
                );
            }
        }
    }

    private function audit_social_links()
    {
        $r = wp_remote_get(home_url(), ['timeout' => 10]);
        if (is_wp_error($r)) return;
        $html = wp_remote_retrieve_body($r);
        $social_patterns = ['facebook\.com/', 'twitter\.com/', 'linkedin\.com/', 'instagram\.com/', 'youtube\.com/'];
        $found = 0;
        foreach ($social_patterns as $p) {
            if (preg_match('#' . $p . '#i', $html)) $found++;
        }
        if ($found < 2) {
            $this->add_suggestion('links', 'low',
                __('Few social media profiles detected', 'nsol-seo'),
                __('Social signals and profiles can strengthen your online presence and brand credibility.', 'nsol-seo'),
                sprintf(__('%d social profiles found', 'nsol-seo'), $found),
                __('Add links to your social media profiles (Facebook, Twitter, LinkedIn, Instagram).', 'nsol-seo'),
                __('Add social media links to your footer, header, or contact page.', 'nsol-seo'),
                false
            );
        }
    }

    private function audit_broken_links()
    {
        global $wpdb;
        $posts = $wpdb->get_results("SELECT post_content FROM {$wpdb->posts} WHERE post_type IN ('page','post') AND post_status = 'publish' LIMIT 10");

        $broken = 0;
        $checked = 0;
        foreach ($posts as $p) {
            preg_match_all('/<a[^>]+href=["\'](https?:\/\/[^"\']+)["\']/i', $p->post_content, $m);
            $urls = array_unique($m[1]);
            foreach (array_slice($urls, 0, 5) as $url) {
                $checked++;
                $r = wp_remote_head($url, ['timeout' => 5]);
                if (is_wp_error($r) || wp_remote_retrieve_response_code($r) >= 400) {
                    $broken++;
                }
            }
        }

        if ($broken > 0) {
            $this->add_suggestion('links', 'high',
                sprintf(__('%d broken links detected', 'nsol-seo'), $broken),
                __('Broken links hurt user experience and SEO. Fix them promptly.', 'nsol-seo'),
                sprintf(__('%d broken out of %d checked', 'nsol-seo'), $broken, $checked),
                __('Update or remove broken links from your content.', 'nsol-seo'),
                __('Use a broken link checker plugin to scan your entire site.', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_content_gaps()
    {
        global $wpdb;
        $categories = wp_count_terms('category', ['hide_empty' => true]);
        $tags = wp_count_terms('post_tag', ['hide_empty' => true]);

        if ($categories === 0) {
            $this->add_suggestion('content', 'medium',
                __('No categories with posts', 'nsol-seo'),
                __('Categories help organize content and improve site structure for SEO.', 'nsol-seo'),
                '0 categories',
                __('Create categories and assign posts to them.', 'nsol-seo'),
                __('Go to Posts > Categories and create 3-5 relevant categories.', 'nsol-seo'),
                false
            );
        }
        if ($tags === 0) {
            $this->add_suggestion('content', 'low',
                __('No tags used on posts', 'nsol-seo'),
                __('Tags help with internal linking and content discovery.', 'nsol-seo'),
                '0 tags',
                __('Add relevant tags to your posts.', 'nsol-seo'),
                __('Add 3-5 relevant tags per post. Avoid tag spam.', 'nsol-seo'),
                false
            );
        }
    }

    private function audit_keyword_density()
    {
        global $wpdb;
        $posts = $wpdb->get_results("SELECT post_title, post_content FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_content != '' LIMIT 5");

        foreach ($posts as $p) {
            $title_words = str_word_count(strtolower($p->post_title));
            $content_lower = strtolower(strip_tags($p->post_content));
            $content_words = str_word_count($content_lower);
            if ($content_words < 50) continue;

            $title_keywords = explode(' ', $p->post_title);
            foreach ($title_keywords as $kw) {
                $kw = strtolower(trim($kw));
                if (strlen($kw) < 3) continue;
                $count = substr_count($content_lower, $kw);
                $density = $content_words > 0 ? ($count / $content_words) * 100 : 0;
                if ($density > 3) {
                    $this->add_suggestion('keywords', 'medium',
                        sprintf(__('Keyword "%s" may be overused', 'nsol-seo'), $kw),
                        __('Keyword stuffing can hurt rankings. Use natural language.', 'nsol-seo'),
                        sprintf(__('Density: %.1f%% (%d occurrences)', 'nsol-seo'), $density, $count),
                        __('Reduce usage or use semantic variations.', 'nsol-seo'),
                        __('Replace some instances with synonyms or pronouns.', 'nsol-seo'),
                        false
                    );
                    break;
                }
            }
        }
    }

    private function audit_comment_spam()
    {
        global $wpdb;
        $spam = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->comments} WHERE comment_approved = 'spam'");
        if ($spam > 50) {
            $this->add_suggestion('performance', 'low',
                __('Comment spam database is large', 'nsol-seo'),
                sprintf(__('%d spam comments in database. Clean up to improve performance.', 'nsol-seo'), $spam),
                sprintf(__('%d spam comments', 'nsol-seo'), $spam),
                __('Delete spam comments regularly.', 'nsol-seo'),
                __('Go to Comments > Spam and empty spam. Install Akismet for automatic filtering.', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_plugin_overload()
    {
        $plugins = get_option('active_plugins');
        $count = count($plugins);
        if ($count > 50) {
            $this->add_suggestion('performance', 'high',
                __('Extremely high plugin count', 'nsol-seo'),
                sprintf(__('%d active plugins. This severely impacts performance and security.', 'nsol-seo'), $count),
                sprintf(__('%d active plugins', 'nsol-seo'), $count),
                __('Reduce to under 25 essential plugins.', 'nsol-seo'),
                __('Audit your plugins and deactivate/delete anything unnecessary.', 'nsol-seo'),
                true
            );
        }
    }

    private function audit_database()
    {
        global $wpdb;
        $revisions = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'");
        if ($revisions > 500) {
            $this->add_suggestion('performance', 'medium',
                __('Database has many post revisions', 'nsol-seo'),
                sprintf(__('%d post revisions. Large databases slow down your site.', 'nsol-seo'), $revisions),
                sprintf(__('%d revisions', 'nsol-seo'), $revisions),
                __('Limit post revisions or clean them up.', 'nsol-seo'),
                __('Add "define(\'WP_POST_REVISIONS\', 5);" to wp-config.php or use a cleanup plugin.', 'nsol-seo'),
                true
            );
        }
    }
}

<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Competitor_Analyzer
{
    private $cache_ttl = 6;

    public function analyze($url)
    {
        $url = esc_url_raw($url);
        if (!wp_http_validate_url($url)) {
            return new WP_Error('invalid_url', __('Invalid URL provided.', 'nsol-seo'));
        }

        $cache_key = 'comp_' . md5($url);
        $cached = NSOL_SEO_Cache::get($cache_key);
        if ($cached) {
            return $cached;
        }

        $response = wp_remote_get($url, [
            'timeout'    => 30,
            'user_agent' => 'Mozilla/5.0 (compatible; NSOL SEO Analyzer/1.0; +https://nsol.io)',
            'redirection' => 5,
            'headers'    => ['Accept' => 'text/html,application/xhtml+xml'],
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $html = wp_remote_retrieve_body($response);
        $code = wp_remote_retrieve_response_code($response);

        if ($code !== 200) {
            return new WP_Error('http_error', sprintf(__('HTTP %d returned.', 'nsol-seo'), $code));
        }

        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $dom->loadHTML(mb_convert_encoding($html, 'HTML-ENTITIES', 'UTF-8'));
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        $domain = parse_url($url, PHP_URL_HOST);

        $data = [
            'competitor_url'      => $url,
            'domain'              => $domain,
            'title'               => $this->get_title($dom),
            'meta_description'    => $this->get_meta($xpath, 'description'),
            'og_title'            => $this->get_meta($xpath, 'og:title'),
            'og_description'      => $this->get_meta($xpath, 'og:description'),
            'og_image'            => $this->get_meta($xpath, 'og:image'),
            'h1_tags'             => implode(' | ', $this->get_headings($xpath, 'h1')),
            'h2_tags'             => implode(' | ', $this->get_headings($xpath, 'h2')),
            'word_count'          => $this->count_words($dom),
            'images_count'        => $this->count_images($dom),
            'images_without_alt'  => $this->count_images_without_alt($xpath),
            'has_schema'          => $this->has_schema($html) ? 1 : 0,
            'has_sitemap'         => $this->check_sitemap($url) ? 1 : 0,
            'has_robots'          => $this->check_robots($url) ? 1 : 0,
            'page_speed_score'    => null,
            'server_response_time' => $this->measure_response_time($url),
            'backlinks_count'     => 0,
            'domain_authority'    => 0,
            'referring_domains'   => 0,
            'keyword_count'       => $this->estimate_keyword_count($html),
            'content_type'        => $this->detect_content_type($dom),
            'language'            => $this->detect_language($xpath),
            'ssl_valid'           => $this->check_ssl($url) ? 1 : 0,
            'mobile_friendly'     => $this->check_mobile_friendly($xpath) ? 1 : 0,
            'analytics_detected'  => $this->detect_analytics($html) ? 1 : 0,
            'cms_detected'        => $this->detect_cms($html),
            'raw_html'            => '',
        ];

        NSOL_SEO_Cache::set($cache_key, $data, $this->cache_ttl);
        $this->save_competitor($data);

        return $data;
    }

    public function compare($competitor_id)
    {
        $competitor = $this->get_competitor($competitor_id);
        if (!$competitor) {
            return new WP_Error('not_found', __('Competitor not found.', 'nsol-seo'));
        }

        $site_data = $this->get_site_data();
        $comp_data = $competitor;

        $ai = new NSOL_SEO_AI_Integration();
        $ai_insights = '';
        if ($ai->is_available()) {
            $ai_insights = $ai->analyze_competitor_strategy($site_data, $comp_data);
        }

        return [
            'site'        => $site_data,
            'competitor'  => $comp_data,
            'differences' => $this->compute_differences($site_data, $comp_data),
            'ai_insights' => $ai_insights,
        ];
    }

    public function compare_multiple($competitor_ids)
    {
        $results = [];
        foreach ($competitor_ids as $id) {
            $comp = $this->get_competitor($id);
            if ($comp) {
                $results[] = $comp;
            }
        }
        return [
            'site'        => $this->get_site_data(),
            'competitors' => $results,
            'averages'    => $this->compute_averages($results),
        ];
    }

    public function get_site_data()
    {
        $auditor = new NSOL_SEO_Auditor();
        $scores = $auditor->get_scores();

        $site_url = home_url();
        $response = wp_remote_get($site_url, ['timeout' => 15]);
        $html = is_wp_error($response) ? '' : wp_remote_retrieve_body($response);

        return [
            'url'                 => $site_url,
            'domain'              => parse_url($site_url, PHP_URL_HOST),
            'seo_score'           => $scores['seo_score'] ?? 0,
            'page_speed_score'    => $scores['performance_score'] ?? 0,
            'mobile_score'        => $scores['mobile_score'] ?? 0,
            'readability_score'   => $scores['readability_score'] ?? 0,
            'has_schema'          => $html ? ($this->has_schema($html) ? 1 : 0) : 0,
            'has_sitemap'         => $this->check_sitemap($site_url) ? 1 : 0,
            'has_robots'          => $this->check_robots($site_url) ? 1 : 0,
            'backlinks_count'     => 0,
            'domain_authority'    => 0,
            'word_count'          => $html ? $this->count_words_from_html($html) : 0,
            'images_count'        => $html ? $this->count_images_from_html($html) : 0,
            'content_type'        => 'website',
        ];
    }

    public function get_competitors()
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_COMPETITORS);
        return $wpdb->get_results("SELECT * FROM $table ORDER BY analyzed_at DESC", ARRAY_A);
    }

    public function get_competitor($id)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_COMPETITORS);
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A);
    }

    public function delete_competitor($id)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_COMPETITORS);
        $result = $wpdb->delete($table, ['id' => intval($id)]);
        if ($result) {
            NSOL_SEO_Database::log_audit('delete_competitor', "Deleted competitor ID: {$id}");
        }
        return $result;
    }

    public function get_total_competitors()
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_COMPETITORS);
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM $table");
    }

    private function save_competitor($data)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_COMPETITORS);

        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE competitor_url = %s",
            $data['competitor_url']
        ));

        $sanitized = [
            'competitor_url'      => esc_url_raw($data['competitor_url']),
            'domain'              => sanitize_text_field($data['domain']),
            'title'               => sanitize_text_field($data['title']),
            'meta_description'    => sanitize_textarea_field($data['meta_description']),
            'og_title'            => sanitize_text_field($data['og_title']),
            'og_description'      => sanitize_textarea_field($data['og_description']),
            'og_image'            => esc_url_raw($data['og_image']),
            'h1_tags'             => sanitize_text_field($data['h1_tags']),
            'h2_tags'             => sanitize_text_field($data['h2_tags']),
            'word_count'          => intval($data['word_count']),
            'images_count'        => intval($data['images_count']),
            'images_without_alt'  => intval($data['images_without_alt']),
            'has_schema'          => intval($data['has_schema']),
            'has_sitemap'         => intval($data['has_sitemap']),
            'has_robots'          => intval($data['has_robots']),
            'page_speed_score'    => $data['page_speed_score'] !== null ? floatval($data['page_speed_score']) : null,
            'server_response_time' => $data['server_response_time'] !== null ? floatval($data['server_response_time']) : null,
            'backlinks_count'     => intval($data['backlinks_count']),
            'domain_authority'    => intval($data['domain_authority']),
            'referring_domains'   => intval($data['referring_domains']),
            'keyword_count'       => intval($data['keyword_count']),
            'content_type'        => sanitize_text_field($data['content_type']),
            'language'            => sanitize_text_field($data['language']),
            'ssl_valid'           => intval($data['ssl_valid']),
            'mobile_friendly'     => intval($data['mobile_friendly']),
            'analytics_detected'  => intval($data['analytics_detected']),
            'cms_detected'        => sanitize_text_field($data['cms_detected']),
        ];

        if ($existing) {
            $wpdb->update($table, $sanitized, ['id' => $existing]);
        } else {
            $wpdb->insert($table, $sanitized);
        }
    }

    private function get_title($dom)
    {
        $nodes = $dom->getElementsByTagName('title');
        return $nodes->length > 0 ? trim($nodes->item(0)->textContent) : '';
    }

    private function get_meta($xpath, $name)
    {
        $queries = [
            "//meta[@name='" . esc_attr($name) . "']/@content",
            "//meta[@property='" . esc_attr($name) . "']/@content",
        ];
        foreach ($queries as $query) {
            $nodes = $xpath->query($query);
            if ($nodes && $nodes->length > 0) {
                return trim($nodes->item(0)->nodeValue);
            }
        }
        return '';
    }

    private function get_headings($xpath, $tag)
    {
        $nodes = $xpath->query("//{$tag}");
        $headings = [];
        if ($nodes) {
            foreach ($nodes as $node) {
                $headings[] = trim($node->textContent);
            }
        }
        return $headings;
    }

    private function count_words($dom)
    {
        $text = strip_tags($dom->textContent);
        $text = preg_replace('/\s+/', ' ', $text);
        return str_word_count(trim($text));
    }

    private function count_images($dom)
    {
        return $dom->getElementsByTagName('img')->length;
    }

    private function count_images_without_alt($xpath)
    {
        $imgs = $xpath->query("//img[not(@alt) or @alt='']");
        return $imgs ? $imgs->length : 0;
    }

    private function has_schema($html)
    {
        return (bool) preg_match('/application\/ld\+json|itemscope|itemprop|schema\.org/i', $html);
    }

    private function check_sitemap($url)
    {
        $parsed = parse_url($url);
        $base = $parsed['scheme'] . '://' . $parsed['host'];
        $paths = ['/wp-sitemap.xml', '/sitemap.xml', '/sitemap_index.xml', '/sitemap/', '/sitemap-index.xml'];
        foreach ($paths as $path) {
            $r = wp_remote_head($base . $path, ['timeout' => 8]);
            if (!is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200) {
                return true;
            }
        }
        return false;
    }

    private function check_robots($url)
    {
        $parsed = parse_url($url);
        $base = $parsed['scheme'] . '://' . $parsed['host'];
        $r = wp_remote_get($base . '/robots.txt', ['timeout' => 8]);
        return !is_wp_error($r) && wp_remote_retrieve_response_code($r) === 200;
    }

    private function measure_response_time($url)
    {
        $start = microtime(true);
        $r = wp_remote_get($url, ['timeout' => 10, 'blocking' => true]);
        if (is_wp_error($r)) return null;
        return round((microtime(true) - $start) * 1000, 2);
    }

    private function estimate_keyword_count($html)
    {
        preg_match_all('/<meta\s+name=["\']keywords["\']/i', $html, $meta_keywords);
        $count = count($meta_keywords[0]) > 0 ? 1 : 0;

        $word_count = str_word_count(strip_tags($html));
        $density_estimate = $word_count > 100 ? min(round($word_count / 50), 30) : 0;

        return $count + $density_estimate;
    }

    private function detect_content_type($dom)
    {
        $xpath = new DOMXPath($dom);
        $articles = $xpath->query('//article');
        if ($articles && $articles->length > 0) return 'blog/article';

        $products = $xpath->query("//*[@itemtype='http://schema.org/Product']");
        if ($products && $products->length > 0) return 'product';

        return 'website';
    }

    private function detect_language($xpath)
    {
        $html = $xpath->query('//html');
        if ($html && $html->length > 0) {
            $lang = $html->item(0)->getAttribute('lang');
            if ($lang) return $lang;
        }
        return 'en';
    }

    private function check_ssl($url)
    {
        return strpos($url, 'https://') === 0;
    }

    private function check_mobile_friendly($xpath)
    {
        $meta = $xpath->query("//meta[@name='viewport']");
        return $meta && $meta->length > 0;
    }

    private function detect_analytics($html)
    {
        $patterns = [
            '/gtag\s*\(/i',
            '/ga\s*\(/i',
            '/GoogleAnalyticsObject/i',
            '/fbq\s*\(/i',
            '/analytics\.js/i',
            '/piwik\.php/i',
            '/clarity\.ms/i',
            '/hotjar\.com/i',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html)) return true;
        }
        return false;
    }

    private function detect_cms($html)
    {
        $cms_patterns = [
            '/wp-content/i'                    => 'WordPress',
            '/wp-includes/i'                   => 'WordPress',
            '/joomla/i'                        => 'Joomla',
            '/drupal/i'                        => 'Drupal',
            '/shopify/i'                       => 'Shopify',
            '/squarespace/i'                   => 'Squarespace',
            '/wix/i'                           => 'Wix',
            '/bitrix/i'                        => '1C-Bitrix',
            '/magazine/i'                      => 'MAGZ',
            '/typo3/i'                         => 'TYPO3',
        ];
        foreach ($cms_patterns as $pattern => $name) {
            if (preg_match($pattern, $html)) return $name;
        }
        return __('Unknown', 'nsol-seo');
    }

    private function compute_differences($site, $comp)
    {
        $diff = [];
        $fields = [
            'seo_score'        => __('SEO Score', 'nsol-seo'),
            'page_speed_score' => __('Page Speed', 'nsol-seo'),
            'mobile_score'     => __('Mobile Score', 'nsol-seo'),
            'word_count'       => __('Word Count', 'nsol-seo'),
            'images_count'     => __('Images', 'nsol-seo'),
            'backlinks_count'  => __('Backlinks', 'nsol-seo'),
            'domain_authority' => __('Domain Authority', 'nsol-seo'),
        ];
        foreach ($fields as $key => $label) {
            $site_val = isset($site[$key]) ? floatval($site[$key]) : 0;
            $comp_val = isset($comp[$key]) ? floatval($comp[$key]) : 0;
            $diff[$key] = [
                'label'    => $label,
                'site'     => $site_val,
                'competitor' => $comp_val,
                'diff'     => round($site_val - $comp_val, 2),
                'ahead'    => $site_val > $comp_val,
            ];
        }
        return $diff;
    }

    private function compute_averages($competitors)
    {
        if (empty($competitors)) return [];
        $avg = [];
        $fields = ['word_count', 'images_count', 'backlinks_count', 'domain_authority'];
        foreach ($fields as $f) {
            $values = array_filter(array_column($competitors, $f), 'is_numeric');
            $avg[$f] = count($values) > 0 ? round(array_sum($values) / count($values), 2) : 0;
        }
        $avg['total_competitors'] = count($competitors);
        return $avg;
    }

    private function count_words_from_html($html)
    {
        $text = strip_tags($html);
        $text = preg_replace('/\s+/', ' ', $text);
        return str_word_count(trim($text));
    }

    private function count_images_from_html($html)
    {
        preg_match_all('/<img[^>]+>/i', $html, $matches);
        return count($matches[0]);
    }
}

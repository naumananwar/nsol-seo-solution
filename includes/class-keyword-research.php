<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Keyword_Research
{
    private $ai;

    public function __construct()
    {
        $this->ai = new NSOL_SEO_AI_Integration();
    }

    public function add_keyword($keyword, $volume = 0, $difficulty = 0, $cpc = 0, $category = '')
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_KEYWORDS);

        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table WHERE keyword = %s", $keyword
        ));

        $semantic = '';

        if ($this->ai->is_available()) {
            $semantic = $this->ai->generate_keyword_clusters($keyword, 5);
        }

        $data = [
            'keyword'          => sanitize_text_field($keyword),
            'search_volume'    => intval($volume),
            'difficulty'       => intval($difficulty),
            'cpc'              => floatval($cpc),
            'category'         => sanitize_text_field($category),
            'semantic_keywords' => sanitize_textarea_field($semantic),
            'source'           => 'manual',
        ];

        if ($existing) {
            $wpdb->update($table, $data, ['id' => $existing]);
            return $existing;
        }

        $wpdb->insert($table, $data);
        return $wpdb->insert_id;
    }

    public function get_keywords($category = '', $source = '')
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_KEYWORDS);
        $where = [];
        $args = [];
        if ($category) {
            $where[] = 'category = %s';
            $args[] = $category;
        }
        if ($source) {
            $where[] = 'source = %s';
            $args[] = $source;
        }
        $sql = "SELECT * FROM $table";
        if (!empty($where)) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY search_volume DESC, id DESC';
        if (!empty($args)) {
            return $wpdb->get_results($wpdb->prepare($sql, $args), ARRAY_A);
        }
        return $wpdb->get_results($sql, ARRAY_A);
    }

    public function get_keyword($id)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_KEYWORDS);
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A);
    }

    public function delete_keyword($id)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_KEYWORDS);
        $wpdb->delete($table, ['id' => intval($id)]);
        $rank_table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_KEYWORD_RANKINGS);
        $wpdb->delete($rank_table, ['keyword_id' => intval($id)]);
    }

    public function track_ranking($keyword_id, $position, $url = '')
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_KEYWORD_RANKINGS);

        $last = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE keyword_id = %d ORDER BY tracked_at DESC LIMIT 1",
            $keyword_id
        ), ARRAY_A);

        $wpdb->insert($table, [
            'keyword_id'       => intval($keyword_id),
            'position'         => intval($position),
            'previous_position' => $last ? intval($last['position']) : 0,
            'url'              => esc_url_raw($url),
            'tracked_at'       => current_time('mysql'),
        ]);
    }

    public function get_rankings($keyword_id = 0, $days = 30)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_KEYWORD_RANKINGS);
        $since = date('Y-m-d', current_time('timestamp') - ($days * DAY_IN_SECONDS));

        if ($keyword_id) {
            return $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM $table WHERE keyword_id = %d AND tracked_at >= %s ORDER BY tracked_at ASC",
                $keyword_id,
                $since
            ), ARRAY_A);
        }

        return $wpdb->get_results($wpdb->prepare(
            "SELECT kr.*, k.keyword FROM $table kr JOIN " .
            NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_KEYWORDS) . " k ON kr.keyword_id = k.id " .
            "WHERE kr.tracked_at >= %s ORDER BY kr.tracked_at DESC LIMIT 100",
            $since
        ), ARRAY_A);
    }

    public function get_keyword_stats()
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_KEYWORDS);
        return [
            'total'      => (int) $wpdb->get_var("SELECT COUNT(*) FROM $table"),
            'ai_created' => (int) $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE suggested_by_ai = 1"),
            'categories' => $wpdb->get_col("SELECT DISTINCT category FROM $table WHERE category != '' ORDER BY category"),
        ];
    }

    public function ai_suggest_keywords($niche)
    {
        if (!$this->ai->is_available()) {
            return [];
        }

        $result = $this->ai->generate_keyword_clusters($niche, 10);
        if (empty($result)) return [];

        $lines = explode("\n", $result);
        $keywords = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if (preg_match('/^[-*\d.]+/', $line)) {
                $line = preg_replace('/^[-*\d.]+/', '', $line);
            }
            $line = trim($line);
            if (strlen($line) > 2 && strlen($line) < 100) {
                $keywords[] = $line;
                $this->add_keyword($line, 0, 0, 0, $niche);
            }
        }

        return $keywords;
    }

    public function get_content_recommendations($keyword_id)
    {
        $keyword_data = $this->get_keyword($keyword_id);
        if (!$keyword_data) return '';

        if ($this->ai->is_available()) {
            return $this->ai->generate_blog_outline(
                $keyword_data['keyword'],
                $keyword_data['semantic_keywords']
            );
        }

        return '';
    }
}

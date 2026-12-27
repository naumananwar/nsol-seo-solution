<?php
defined('ABSPATH') || exit;

/**
 * Works out the title, description, address, heading and Google rules of the page being shown.
 * Everything that prints a tag asks this class, so there is one answer per page.
 */
class NSOL_SEO_Page
{
    /** @return array{type:string,id:int,term:?WP_Term} */
    public static function current()
    {
        $page = ['type' => 'other', 'id' => 0, 'term' => null];
        $shop_id = function_exists('wc_get_page_id') ? (int) wc_get_page_id('shop') : 0;

        if (is_404()) {
            $page['type'] = '404';
        } elseif (is_search()) {
            $page['type'] = 'search';
        } elseif (is_front_page()) {
            $page['type'] = 'home';
            $page['id'] = get_option('show_on_front') === 'page' ? (int) get_option('page_on_front') : 0;
        } elseif (is_home()) {
            $page['type'] = 'single';
            $page['id'] = (int) get_option('page_for_posts');
        } elseif ($shop_id > 0 && function_exists('is_shop') && is_shop()) {
            $page['type'] = 'shop';
            $page['id'] = $shop_id;
        } elseif (is_singular()) {
            $page['id'] = (int) get_queried_object_id();
            $page['type'] = get_post_type($page['id']) === 'product' && function_exists('wc_get_product') ? 'product' : 'single';
        } elseif ((is_category() || is_tag() || is_tax()) && get_queried_object() instanceof WP_Term) {
            $page['type'] = 'term';
            $page['term'] = get_queried_object();
        }
        return $page;
    }

    /** Text the shop owner wrote for this page. */
    public static function own(array $page, $field)
    {
        if ($page['term']) return trim((string) get_term_meta($page['term']->term_id, '_nsol_seo_' . $field, true));
        if ($page['id']) return trim((string) get_post_meta($page['id'], '_nsol_seo_' . $field, true));
        return '';
    }

    /** Plain text title, or '' to leave WordPress' own. */
    public static function title(array $page)
    {
        $title = self::own($page, 'title');
        if ($title === '' && $page['type'] === 'home') $title = NSOL_SEO_Shop_Settings::get('home_title');
        if ($title === '') $title = self::auto_title($page);
        $number = self::page_number();
        /* translators: %d: page number of a long list */
        if ($title !== '' && $number > 1) $title .= ' - ' . sprintf(__('Page %d', 'nsol-seo'), $number);
        return NSOL_SEO_Shop_Settings::plain($title);
    }

    public static function auto_title(array $page)
    {
        $patterns = ['product' => 'title_product', 'term' => 'title_term', 'shop' => 'title_page', 'single' => 'title_page'];
        if (!isset($patterns[$page['type']])) return '';
        $values = self::values($page);
        return NSOL_SEO_Shop_Settings::fill(NSOL_SEO_Shop_Settings::get($patterns[$page['type']]), $values)
            ?: NSOL_SEO_Shop_Settings::fill('{name} | {shop}', $values);
    }

    public static function description(array $page)
    {
        if ($page['type'] === '404') return '';
        $text = self::own($page, 'description');
        if ($text === '' && $page['type'] === 'home') $text = NSOL_SEO_Shop_Settings::get('home_desc');
        if ($text === '') $text = self::auto_description($page);
        return NSOL_SEO_Shop_Settings::plain($text);
    }

    public static function auto_description(array $page)
    {
        $values  = self::values($page);
        $summary = $values['summary'];

        if ($page['type'] === 'product') {
            $text = NSOL_SEO_Shop_Settings::fill(NSOL_SEO_Shop_Settings::get('desc_product'), $values);
        } elseif (in_array($page['type'], ['term', 'shop'], true)) {
            // A description somebody wrote for the category beats a pattern.
            $text = $summary !== '' ? $summary : NSOL_SEO_Shop_Settings::fill(NSOL_SEO_Shop_Settings::get('desc_term'), $values);
        } else {
            $text = $summary;
        }
        if (mb_strlen($text) < 70 && $summary !== '' && $text !== $summary) $text = trim($text . ' ' . $summary);
        if ($text === '') {
            $text = $values['name'] !== '' && $values['name'] !== NSOL_SEO_Shop_Settings::shop_name()
                ? NSOL_SEO_Shop_Settings::fill('{name} at {shop}.', $values)
                : NSOL_SEO_Shop_Settings::fill('{shop}.', $values);
        }
        return NSOL_SEO_Shop_Settings::clip($text);
    }

    /** Values for the {words} in a pattern. */
    private static function values(array $page)
    {
        $values = ['name' => '', 'summary' => '', 'price' => ''];
        if ($page['term']) {
            $values['name'] = $page['term']->name;
            $values['summary'] = $page['term']->description;
        } elseif ($page['id']) {
            $post = get_post($page['id']);
            if ($post) {
                $values['name'] = $page['type'] === 'home' ? NSOL_SEO_Shop_Settings::shop_name() : $post->post_title;
                // Never show text of a password-protected page.
                if ($post->post_password === '') {
                    $values['summary'] = $post->post_excerpt !== '' ? $post->post_excerpt : excerpt_remove_blocks(strip_shortcodes($post->post_content));
                }
            }
            if ($page['type'] === 'product' && ($product = wc_get_product($page['id']))) $values['price'] = self::price($product);
        } elseif ($page['type'] === 'home') {
            $values['name'] = NSOL_SEO_Shop_Settings::shop_name();
            $names = self::home_topics();
            if ($names) {
                /* translators: 1: list of categories, 2: shop name */
                $values['summary'] = sprintf(__('%1$s at %2$s.', 'nsol-seo'), implode(', ', $names), $values['name']);
            }
        } elseif ($page['type'] === 'search') {
            /* translators: %s: words somebody searched for */
            $values['name'] = sprintf(__('Search results for %s', 'nsol-seo'), get_search_query(false));
        } else {
            $values['name'] = get_the_archive_title();
        }
        $values = array_map(['NSOL_SEO_Shop_Settings', 'plain'], $values);
        // Page builders leave [codes] in the text, also ones WordPress does not know.
        $values['summary'] = trim(preg_replace('/\s*\[\/?[a-z][\w-]*(?:\s[^\]]*)?\/?\]/i', '', $values['summary']));
        return $values;
    }

    private static function home_topics()
    {
        $taxonomy = taxonomy_exists('product_cat') ? 'product_cat' : 'category';
        $terms = get_terms([
            'taxonomy' => $taxonomy, 'parent' => 0, 'number' => 4, 'orderby' => 'count', 'order' => 'DESC', 'fields' => 'names',
            'exclude' => [(int) get_option($taxonomy === 'category' ? 'default_category' : 'default_product_cat')],
        ]);
        return is_wp_error($terms) ? [] : $terms;
    }

    private static function price($product)
    {
        if ($product->get_price() === '') return '';
        if ($product->is_type('variable')) {
            $low  = NSOL_SEO_Shop_Settings::money($product->get_variation_price('min', true));
            $high = NSOL_SEO_Shop_Settings::money($product->get_variation_price('max', true));
            return $low === $high ? $low : $low . ' - ' . $high;
        }
        return NSOL_SEO_Shop_Settings::money(wc_get_price_to_display($product));
    }

    /** Heading for shop, category and tag pages, or '' to keep the normal name. */
    public static function heading(array $page)
    {
        return in_array($page['type'], ['shop', 'term'], true) || ($page['type'] === 'home' && function_exists('is_shop') && is_shop())
            ? self::own($page, 'heading') : '';
    }

    public static function url(array $page)
    {
        if ($page['type'] === '404') return '';
        $own = self::own($page, 'canonical');
        if ($own !== '') return $own;

        if ($page['type'] === 'home') {
            $url = home_url('/');
        } elseif ($page['type'] === 'search') {
            $url = get_search_link();
        } elseif ($page['term']) {
            $url = get_term_link($page['term']);
        } elseif ($page['id'] && is_singular()) {
            return (string) wp_get_canonical_url($page['id']); // Knows about <!--nextpage--> and comment pages.
        } elseif ($page['id']) {
            $url = get_permalink($page['id']);
        } elseif (is_author()) {
            $url = get_author_posts_url(get_queried_object_id());
        } elseif (is_day()) {
            $url = get_day_link(get_query_var('year'), get_query_var('monthnum'), get_query_var('day'));
        } elseif (is_month()) {
            $url = get_month_link(get_query_var('year'), get_query_var('monthnum'));
        } elseif (is_year()) {
            $url = get_year_link(get_query_var('year'));
        } elseif (is_post_type_archive()) {
            $type = get_query_var('post_type');
            $url = get_post_type_archive_link(is_array($type) ? reset($type) : $type);
        } else {
            $url = home_url('/');
        }
        if (is_wp_error($url) || !$url) return '';

        $number = self::page_number();
        if ($number > 1) {
            global $wp_rewrite;
            $url = $wp_rewrite->using_permalinks() && strpos($url, '?') === false
                ? user_trailingslashit(trailingslashit($url) . $wp_rewrite->pagination_base . '/' . $number, 'paged')
                : add_query_arg('paged', $number, $url);
        }
        $filters = self::filters();
        return $filters ? add_query_arg(array_map('rawurlencode', $filters), $url) : $url;
    }

    private static function page_number()
    {
        return is_singular() ? max(1, (int) get_query_var('page')) : max(1, (int) get_query_var('paged'));
    }

    /** Sort and filter words in the address of a product list. */
    public static function filters()
    {
        $is_list = (function_exists('is_shop') && is_shop()) || is_tax() || is_category() || is_tag() || is_post_type_archive('product') || is_front_page();
        if (!$is_list) return [];
        $known = array_filter(array_map('trim', explode(',', NSOL_SEO_Shop_Settings::get('filter_params'))));
        $found = [];
        foreach ($_GET as $key => $value) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            $key = (string) $key;
            if (!is_scalar($value) || (string) $value === '') continue;
            if (in_array($key, $known, true) || preg_match('/^(filter|query_type)_[\w-]+$/', $key)) {
                $found[$key] = sanitize_text_field(wp_unslash($value));
            }
        }
        ksort($found);
        return $found;
    }

    public static function hidden(array $page)
    {
        if (self::own($page, 'noindex') === '1') return true;
        if ($page['type'] === 'search') return (bool) NSOL_SEO_Shop_Settings::get('hide_search');
        if ($page['id'] && in_array($page['id'], self::private_pages(), true)) return true;
        if ($page['term'] && NSOL_SEO_Shop_Settings::get('hide_empty') && self::term_is_empty($page['term'])) return true;
        return NSOL_SEO_Shop_Settings::get('hide_filtered') && self::filters();
    }

    private static function term_is_empty(WP_Term $term)
    {
        if ((int) $term->count > 0) return false;
        // A parent whose products all sit in its sub-categories is not empty.
        global $wp_query;
        return (int) $wp_query->found_posts === 0 && !is_paged() && !self::filters();
    }

    /** Cart, checkout and account pages, when they should stay out of Google. */
    public static function private_pages()
    {
        if (!NSOL_SEO_Shop_Settings::get('hide_account') || !function_exists('wc_get_page_id')) return [];
        $ids = array_map('intval', array_map('wc_get_page_id', ['cart', 'checkout', 'myaccount']));
        return array_values(array_filter($ids, function ($id) { return $id > 0; }));
    }
}

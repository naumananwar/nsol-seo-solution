<?php
defined('ABSPATH') || exit;

/** Keeps pages hidden from Google out of the sitemap WordPress makes. */
class NSOL_SEO_Sitemap
{
    public function __construct()
    {
        add_filter('wp_sitemaps_posts_query_args', [$this, 'posts'], 20);
        add_filter('wp_sitemaps_taxonomies_query_args', [$this, 'terms'], 20);
        add_filter('wp_sitemaps_add_provider', [$this, 'provider'], 20, 2);
    }

    public function posts($args)
    {
        $hidden = get_posts([
            'post_type' => $args['post_type'] ?? 'any', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => -1,
            'no_found_rows' => true, 'meta_key' => '_nsol_seo_noindex', 'meta_value' => '1',
        ]);
        $skip = array_merge((array) ($args['post__not_in'] ?? []), $hidden, NSOL_SEO_Page::private_pages());
        if ($skip) $args['post__not_in'] = array_values(array_unique($skip));
        return $args;
    }

    public function terms($args)
    {
        $args['hide_empty'] = (bool) NSOL_SEO_Shop_Settings::get('hide_empty');
        global $wpdb;
        // Asked directly: WooCommerce changes get_terms() for its own categories and drops the condition.
        $hidden = $wpdb->get_col("SELECT term_id FROM {$wpdb->termmeta} WHERE meta_key = '_nsol_seo_noindex' AND meta_value = '1'");
        if ($hidden) {
            $args['exclude'] = array_merge(wp_parse_id_list($args['exclude'] ?? []), $hidden);
        }
        return $args;
    }

    public function provider($provider, $name)
    {
        return $name === 'users' && NSOL_SEO_Shop_Settings::get('sitemap_authors') ? false : $provider;
    }
}

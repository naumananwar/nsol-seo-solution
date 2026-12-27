<?php
defined('ABSPATH') || exit;

/**
 * One-click fixes. Only repairs what this plugin made itself; everything else is advice,
 * because changing the site name, saved descriptions or web addresses can do real harm.
 */
class NSOL_SEO_Auto_Fixer
{
    /** Kinds of suggestion that get an Auto-Fix button. */
    const FIXABLE = ['robots'];

    public function fix($suggestion_id)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_SUGGESTIONS);
        $suggestion = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $suggestion_id), ARRAY_A);
        if (!$suggestion) return new WP_Error('not_found', __('Suggestion not found.', 'nsol-seo'));

        if ($suggestion['type'] !== 'robots') return new WP_Error('manual', $this->advice($suggestion['type']));

        $result = $this->fix_robots();
        if (is_wp_error($result)) return $result;

        (new NSOL_SEO_Auditor())->fix_suggestion($suggestion_id);
        NSOL_SEO_Database::log_audit('auto_fix', "Auto-fixed suggestion ID {$suggestion_id}: {$suggestion['title']}");
        return true;
    }

    /**
     * WordPress answers /robots.txt itself, with the right sitemap address, unless a file is in the way.
     * Version 1.0.0 wrote such a file. Only that exact file is removed; any other is left alone.
     */
    public function fix_robots()
    {
        $file = ABSPATH . 'robots.txt';
        if (!file_exists($file)) {
            return get_option('blog_public')
                ? new WP_Error('manual', __('WordPress already makes robots.txt for you. If it does not open, save Settings > Permalinks once.', 'nsol-seo'))
                : new WP_Error('manual', __('Your site is hidden from search engines. Change this in Settings > Reading.', 'nsol-seo'));
        }
        $old = "User-agent: *\nAllow: /\n\nSitemap: " . home_url('/sitemap.xml') . "\n";
        if (file_get_contents($file) !== $old) {
            /* translators: %s: sitemap web address */
            return new WP_Error('manual', sprintf(__('Your site has its own robots.txt file. Add this line to it: Sitemap: %s', 'nsol-seo'), home_url('/wp-sitemap.xml')));
        }
        wp_delete_file($file);
        return file_exists($file) ? new WP_Error('not_writable', __('The old robots.txt file could not be removed.', 'nsol-seo')) : true;
    }

    private function advice($type)
    {
        $advice = [
            'meta'        => __('Write your title and description in NSOL SEO > Shop SEO, or in the NSOL SEO box of the page.', 'nsol-seo'),
            'permalinks'  => __('Choose "Post name" in Settings > Permalinks. This changes the address of every page, so do it only on a new site or with redirects.', 'nsol-seo'),
            'security'    => __('Ask your hosting company to turn on a free SSL certificate and to send visitors to https.', 'nsol-seo'),
            'favicon'     => __('Add a site icon in Settings > General.', 'nsol-seo'),
            'language'    => __('Add language_attributes() to the html tag in your theme.', 'nsol-seo'),
            'sitemap'     => __('WordPress makes a sitemap at /wp-sitemap.xml. Check that search engines are allowed in Settings > Reading, then save Settings > Permalinks once.', 'nsol-seo'),
            'performance' => __('Turn off plugins you do not use and make large images smaller.', 'nsol-seo'),
            'images'      => __('Add alternative text to each image in the Media Library.', 'nsol-seo'),
            'headings'    => __('Open the page and keep one main heading.', 'nsol-seo'),
        ];
        return $advice[$type] ?? __('This has to be fixed by hand.', 'nsol-seo');
    }
}

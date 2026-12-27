<?php
defined('ABSPATH') || exit;

/**
 * Prints one title, description, canonical, robots and link-preview set per page.
 *
 * The head is collected first. Tags of the same kind that a theme or other plugin
 * printed are taken out, so there are never two, also while old theme code is still there.
 */
class NSOL_SEO_Head
{
    private $level = 0;

    public function __construct()
    {
        add_filter('pre_get_document_title', [$this, 'title'], 999);
        add_filter('wp_robots', [$this, 'robots'], 999);
        add_filter('woocommerce_page_title', [$this, 'heading'], 99);
        add_filter('get_the_archive_title', [$this, 'heading'], 99);
        add_action('wp_head', [$this, 'start'], -PHP_INT_MAX);
        add_action('wp_head', [$this, 'finish'], PHP_INT_MAX);
    }

    public function title($title)
    {
        if (is_feed() || is_admin()) return $title;
        $own = NSOL_SEO_Page::title(NSOL_SEO_Page::current());
        return $own !== '' ? esc_html($own) : $title; // WordPress prints this value as it is.
    }

    public function heading($heading)
    {
        if (is_admin() || is_feed() || !did_action('wp') || !(is_archive() || is_front_page())) return $heading;
        $own = NSOL_SEO_Page::heading(NSOL_SEO_Page::current());
        return $own !== '' ? esc_html($own) : $heading;
    }

    public function robots($robots)
    {
        if (!get_option('blog_public')) return $robots; // The whole site is hidden already.
        if (NSOL_SEO_Page::hidden(NSOL_SEO_Page::current())) {
            unset($robots['index'], $robots['nofollow'], $robots['none']);
            $robots = ['noindex' => true, 'follow' => true] + $robots;
        }
        return $robots;
    }

    public function start()
    {
        ob_start();
        $this->level = ob_get_level();
    }

    public function finish()
    {
        if (!$this->level || ob_get_level() !== $this->level) {
            // Somebody else left a buffer open or closed ours: do not touch it, only add our tags.
            echo $this->tags(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            return;
        }
        $this->level = 0;
        echo self::merge((string) ob_get_clean(), $this->tags()); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /** Take out tags we print ourselves, then put ours first. */
    public static function merge($head, $ours)
    {
        $kinds = [];
        preg_match_all('/<(?:meta|link)\b[^>]*>/i', $ours, $tags);
        foreach ($tags[0] as $tag) $kinds[self::kind($tag)] = true;

        // Scripts, styles and comments can hold text that looks like a tag: leave those alone.
        $parts = preg_split('#(<(script|style|noscript|template|svg)\b.*?</\2\s*>|<!--.*?-->)#is', $head, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_OFFSET_CAPTURE);
        if ($parts === false) return $ours . $head;

        $robots = [];
        $result = '';
        $end = 0;
        foreach ($parts as $part) {
            list($text, $offset) = $part;
            if ($offset < $end || $text === '') continue; // The captured tag name repeats part of the block.
            $end = $offset + strlen($text);
            if (preg_match('#^<(script|style|noscript|template|svg|!--)#i', $text)) {
                $result .= $text;
                continue;
            }
            $result .= preg_replace_callback('/[ \t]*<(?:meta|link)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>\R?/i', function ($m) use ($kinds, &$robots) {
                $kind = self::kind($m[0]);
                if ($kind === 'robots') {
                    $robots[] = $m[0];
                    return '';
                }
                return $kind !== '' && isset($kinds[$kind]) ? '' : $m[0];
            }, $text);
        }
        return self::one_title($result, $ours . self::one_robots($robots));
    }

    /** Which tag this is: "description", "robots", "canonical", "og:title"... or '' for any other. */
    private static function kind($tag)
    {
        if (preg_match('/\srel\s*=\s*["\']?canonical\b/i', $tag)) return 'canonical';
        if (preg_match('/\s(?:name|property)\s*=\s*["\']?\s*(description|robots|og:[\w:]+|twitter:[\w:]+|product:[\w:]+)/i', $tag, $m)) {
            return strtolower($m[1]);
        }
        return '';
    }

    /** The first robots tag is WordPress' own. A "noindex" in any other one is respected. */
    private static function one_robots(array $tags)
    {
        if (!$tags) return '';
        $first = $tags[0];
        foreach (array_slice($tags, 1) as $tag) {
            if (stripos($tag, 'noindex') !== false && stripos($first, 'noindex') === false) $first = $tag;
        }
        return trim($first) . "\n";
    }

    private static function one_title($head, $ours)
    {
        if (preg_match_all('#<title\b[^>]*>.*?</title>\s*#is', preg_replace('#<svg\b.*?</svg>#is', '', $head), $m) > 1) {
            $keep = '<title>' . wp_get_document_title() . '</title>';
            $head = preg_replace('#(<svg\b.*?</svg>)|<title\b[^>]*>.*?</title>\s*#is', '$1', $head);
            $ours = $keep . "\n" . $ours;
        }
        return $ours . $head;
    }

    public function tags()
    {
        $page = NSOL_SEO_Page::current();
        if ($page['type'] === '404') return '';
        $title = NSOL_SEO_Page::own($page, 'og_title') ?: (NSOL_SEO_Page::title($page) ?: NSOL_SEO_Shop_Settings::plain(wp_get_document_title()));
        $desc  = NSOL_SEO_Page::description($page);
        $share = NSOL_SEO_Page::own($page, 'og_description') ?: $desc;
        $url   = NSOL_SEO_Page::url($page);
        $image = $this->image($page);

        $out = "<!-- NSOL SEO -->\n";
        if ($desc !== '') $out .= self::meta('name', 'description', $desc);
        if ($url !== '') $out .= '<link rel="canonical" href="' . esc_url($url) . '" />' . "\n";
        $out .= self::meta('property', 'og:locale', get_locale());
        $out .= self::meta('property', 'og:site_name', NSOL_SEO_Shop_Settings::shop_name());
        $out .= self::meta('property', 'og:type', $this->type($page));
        $out .= self::meta('property', 'og:title', $title);
        if ($share !== '') $out .= self::meta('property', 'og:description', $share);
        if ($url !== '') $out .= self::meta('property', 'og:url', esc_url_raw($url));
        if ($image) {
            $out .= self::meta('property', 'og:image', esc_url_raw($image[0]));
            if (!empty($image[1]) && !empty($image[2])) {
                $out .= self::meta('property', 'og:image:width', (int) $image[1]) . self::meta('property', 'og:image:height', (int) $image[2]);
            }
        }
        if ($page['type'] === 'product' && ($product = wc_get_product($page['id'])) && $product->get_price() !== '') {
            $out .= self::meta('property', 'product:price:amount', wc_format_decimal(wc_get_price_to_display($product), wc_get_price_decimals()));
            $out .= self::meta('property', 'product:price:currency', get_woocommerce_currency());
            $out .= self::meta('property', 'product:availability', $product->is_in_stock() ? 'in stock' : 'out of stock');
        }
        $out .= self::meta('name', 'twitter:card', $image ? 'summary_large_image' : 'summary');
        $out .= self::meta('name', 'twitter:title', $title);
        if ($share !== '') $out .= self::meta('name', 'twitter:description', $share);
        if ($image) $out .= self::meta('name', 'twitter:image', esc_url_raw($image[0]));
        return $out . "<!-- / NSOL SEO -->\n";
    }

    private static function meta($attribute, $name, $value)
    {
        return '<meta ' . $attribute . '="' . esc_attr($name) . '" content="' . esc_attr($value) . '" />' . "\n";
    }

    private function type(array $page)
    {
        if ($page['type'] === 'product') return 'product';
        return $page['type'] === 'single' && is_singular('post') ? 'article' : 'website';
    }

    private function image(array $page)
    {
        $own = NSOL_SEO_Page::own($page, 'og_image');
        if ($own !== '') return [$own];
        $id = $page['term'] ? (int) get_term_meta($page['term']->term_id, 'thumbnail_id', true) : ($page['id'] ? (int) get_post_thumbnail_id($page['id']) : 0);
        $image = $id ? wp_get_attachment_image_src($id, 'full') : false;
        if ($image) return $image;
        $logo = NSOL_SEO_Shop_Settings::logo();
        return $logo !== '' ? [$logo] : [];
    }
}

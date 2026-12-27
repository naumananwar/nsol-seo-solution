<?php
defined('ABSPATH') || exit;

/**
 * Shop facts, automatic text patterns and "keep out of Google" rules.
 * Nothing about a particular shop is written in code: every fact is a setting and starts empty.
 */
class NSOL_SEO_Shop_Settings
{
    const OPTION = 'nsol_seo_shop';

    public static function defaults()
    {
        return [
            'shop_name'       => '',
            'brand'           => '',
            'phone'           => '',
            'email'           => '',
            'logo'            => '',
            'social'          => '',
            'country'         => '',
            'delivery_fee'    => '',
            'free_over'       => '',
            'delivery_min'    => '',
            'delivery_max'    => '',
            'return_days'     => '',
            'refund_type'     => 'refund',
            'customer_pays'   => 1,
            'condition'       => 'new',
            'home_title'      => '',
            'home_desc'       => '',
            'title_product'   => '{name} | {shop}',
            'desc_product'    => '{name} for {price}. Delivery in {delivery_days} working days, {return_days}-day returns.',
            'title_term'      => '{name} | {shop}',
            'desc_term'       => '{name} at {shop}. Delivery in {delivery_days} working days, {return_days}-day returns.',
            'title_page'      => '{name} | {shop}',
            'hide_account'    => 1,
            'hide_search'     => 1,
            'hide_filtered'   => 1,
            'hide_empty'      => 1,
            'sitemap_authors' => 1,
            'filter_params'   => 'orderby, min_price, max_price, rating_filter, stock_status, stock, on_sale, featured',
        ];
    }

    public static function checkboxes()
    {
        return ['customer_pays', 'hide_account', 'hide_search', 'hide_filtered', 'hide_empty', 'sitemap_authors'];
    }

    public static function all()
    {
        $saved = get_option(self::OPTION, []);
        return array_merge(self::defaults(), is_array($saved) ? $saved : []);
    }

    public static function get($key)
    {
        $all = self::all();
        return $all[$key] ?? '';
    }

    public static function shop_name()
    {
        return self::get('shop_name') !== '' ? self::get('shop_name') : self::plain(get_bloginfo('name'));
    }

    public static function country()
    {
        if (self::get('country') !== '') return self::get('country');
        return function_exists('WC') && WC()->countries ? WC()->countries->get_base_country() : '';
    }

    public static function logo()
    {
        if (self::get('logo') !== '') return self::get('logo');
        $id = (int) get_theme_mod('custom_logo');
        $url = $id ? wp_get_attachment_image_url($id, 'full') : '';
        return $url ?: (string) get_site_icon_url(512);
    }

    public static function delivery_days()
    {
        $min = self::get('delivery_min');
        $max = self::get('delivery_max');
        if ($max === '') return '';
        return $min === '' || $min === $max ? (string) $max : $min . '-' . $max;
    }

    /** Clean a submitted form. Expects unslashed input. */
    public static function sanitize(array $in)
    {
        $out = [];
        foreach (self::defaults() as $key => $default) {
            $value = isset($in[$key]) && is_scalar($in[$key]) ? (string) $in[$key] : '';
            if (in_array($key, self::checkboxes(), true)) {
                $out[$key] = $value !== '' && $value !== '0' ? 1 : 0;
            } elseif (in_array($key, ['delivery_fee', 'free_over'], true)) {
                $number = str_replace([',', ' '], '', $value);
                $out[$key] = is_numeric($number) && $number >= 0 ? (string) (float) $number : '';
            } elseif (in_array($key, ['delivery_min', 'delivery_max', 'return_days'], true)) {
                $out[$key] = preg_match('/^\s*\d{1,3}\s*$/', $value) ? (string) (int) $value : '';
            } elseif ($key === 'logo') {
                $out[$key] = esc_url_raw(trim($value));
            } elseif ($key === 'email') {
                $out[$key] = sanitize_email($value);
            } elseif ($key === 'social') {
                $out[$key] = implode("\n", array_filter(array_map('esc_url_raw', array_map('trim', explode("\n", $value)))));
            } elseif ($key === 'country') {
                $code = strtoupper(trim($value));
                $out[$key] = preg_match('/^[A-Z]{2}$/', $code) ? $code : '';
            } elseif ($key === 'refund_type') {
                $out[$key] = in_array($value, ['refund', 'exchange', 'credit'], true) ? $value : $default;
            } elseif ($key === 'condition') {
                $out[$key] = in_array($value, ['new', 'used', 'refurbished'], true) ? $value : $default;
            } elseif ($key === 'home_desc' || strpos($key, 'desc_') === 0) {
                $out[$key] = trim(preg_replace('/\s+/', ' ', sanitize_textarea_field($value)));
            } else {
                $out[$key] = sanitize_text_field($value);
            }
            // An emptied pattern goes back to the standard one.
            if ($out[$key] === '' && preg_match('/^(title|desc)_|^filter_params$/', $key)) $out[$key] = $default;
        }
        if ($out['delivery_min'] !== '' && $out['delivery_max'] !== '' && (int) $out['delivery_min'] > (int) $out['delivery_max']) {
            list($out['delivery_min'], $out['delivery_max']) = [$out['delivery_max'], $out['delivery_min']];
        }
        return $out;
    }

    /**
     * Fill a pattern. A sentence that needs a fact nobody has filled in is left out.
     */
    public static function fill($pattern, array $values = [])
    {
        $values += [
            'shop'          => self::shop_name(),
            'tagline'       => self::plain(get_bloginfo('description')),
            'delivery_days' => self::delivery_days(),
            'delivery_fee'  => self::money(self::get('delivery_fee')),
            'free_over'     => self::money(self::get('free_over')),
            'return_days'   => (int) self::get('return_days') > 0 ? self::get('return_days') : '',
        ];
        if (isset($values['name'])) $values += ['category' => $values['name']];

        $done = [];
        foreach (preg_split('/(?<=[.!?])\s+/u', trim($pattern)) as $sentence) {
            $missing = false;
            $text = preg_replace_callback('/\{([a-z_]+)\}/', function ($m) use ($values, &$missing) {
                $value = isset($values[$m[1]]) ? trim((string) $values[$m[1]]) : '';
                if ($value === '') $missing = true;
                return $value;
            }, $sentence);
            if (!$missing && $text !== '') $done[] = $text;
        }
        return implode(' ', $done);
    }

    public static function money($amount)
    {
        if ($amount === '' || $amount === null) return '';
        return function_exists('wc_price') ? self::plain(wc_price($amount)) : (string) $amount;
    }

    /** HTML to one line of plain text. */
    public static function plain($html)
    {
        $text = html_entity_decode(wp_strip_all_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', wp_check_invalid_utf8($text)));
    }

    public static function clip($text, $max = 160)
    {
        if (mb_strlen($text) <= $max) return $text;
        $cut = mb_substr($text, 0, $max - 1);
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space > $max / 2) $cut = mb_substr($cut, 0, $space);
        return rtrim($cut, " \t,;:.-") . '…';
    }
}

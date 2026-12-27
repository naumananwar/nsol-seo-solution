<?php
defined('ABSPATH') || exit;

/**
 * Data for search engines: extra product facts on top of WooCommerce's own, and shop and website details on the home page.
 */
class NSOL_SEO_Schema
{
    public function __construct()
    {
        add_filter('woocommerce_structured_data_product', [$this, 'product'], 99, 2);
        // The home page gets one website block from us, not a second one from WooCommerce.
        add_filter('woocommerce_structured_data_type_for_page', function ($types) {
            return array_diff((array) $types, ['website']);
        });
        add_action('wp_head', [$this, 'home'], 20);
    }

    public function product($data, $product)
    {
        if (!is_array($data) || !$product instanceof WC_Product) return $data;

        $brand = $this->brand($product);
        if (empty($data['brand']) && $brand !== '') $data['brand'] = ['@type' => 'Brand', 'name' => $brand];

        $images = $this->images($product);
        if ($images) $data['image'] = $images;

        if (empty($data['description'])) {
            $data['description'] = NSOL_SEO_Page::description(['type' => 'product', 'id' => $product->get_id(), 'term' => null]);
        }
        if (empty($data['offers']) || !is_array($data['offers'])) return $data;

        $single = isset($data['offers']['@type']);
        $offers = $single ? [$data['offers']] : $data['offers'];
        foreach ($offers as $i => $offer) {
            if (is_array($offer)) $offers[$i] = $this->offer($offer, $product);
        }
        $data['offers'] = $single ? $offers[0] : $offers;
        return $data;
    }

    private function offer(array $offer, WC_Product $product)
    {
        $conditions = ['new' => 'NewCondition', 'used' => 'UsedCondition', 'refurbished' => 'RefurbishedCondition'];
        $offer['itemCondition'] = 'https://schema.org/' . $conditions[NSOL_SEO_Shop_Settings::get('condition')];

        $from = $product->is_on_sale() ? $product->get_date_on_sale_from() : null;
        $from = $from ?: $product->get_date_created();
        if ($from) $offer['validFrom'] = $from->date('c');

        if (!$product->is_virtual()) {
            $shipping = $this->shipping((float) ($offer['price'] ?? $offer['lowPrice'] ?? 0));
            if ($shipping) $offer['shippingDetails'] = $shipping;
        }
        $returns = self::returns();
        if ($returns) $offer['hasMerchantReturnPolicy'] = $returns;
        return $offer;
    }

    private function brand(WC_Product $product)
    {
        if (taxonomy_exists('product_brand')) {
            $names = wp_get_post_terms($product->get_id(), 'product_brand', ['fields' => 'names']);
            if (!is_wp_error($names) && $names) return NSOL_SEO_Shop_Settings::plain($names[0]);
        }
        $own = NSOL_SEO_Shop_Settings::plain($product->get_attribute('brand'));
        return $own !== '' ? $own : NSOL_SEO_Shop_Settings::get('brand');
    }

    private function images(WC_Product $product)
    {
        $ids = array_merge([$product->get_image_id()], $product->get_gallery_image_ids());
        return array_values(array_unique(array_filter(array_map('wp_get_attachment_url', array_filter(array_map('intval', $ids))))));
    }

    /** Delivery cost and time. Left out until the delivery charge and country are filled in. */
    private function shipping($price)
    {
        $s = NSOL_SEO_Shop_Settings::all();
        $country = NSOL_SEO_Shop_Settings::country();
        if ($s['delivery_fee'] === '' || $country === '') return [];

        $free = $s['free_over'] !== '' && $price > (float) $s['free_over'];
        $out = [
            '@type'               => 'OfferShippingDetails',
            'shippingRate'        => [
                '@type'    => 'MonetaryAmount',
                'value'    => $free ? '0' : wc_format_decimal($s['delivery_fee'], wc_get_price_decimals()),
                'currency' => get_woocommerce_currency(),
            ],
            'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => $country],
        ];
        if ($s['delivery_max'] !== '') {
            // The setting is the whole time from order to door, so no separate packing time is added.
            $out['deliveryTime'] = [
                '@type'        => 'ShippingDeliveryTime',
                'handlingTime' => $this->days(0, 0),
                'transitTime'  => $this->days($s['delivery_min'] === '' ? 0 : $s['delivery_min'], $s['delivery_max']),
            ];
        }
        return $out;
    }

    private function days($min, $max)
    {
        return ['@type' => 'QuantitativeValue', 'minValue' => (int) $min, 'maxValue' => (int) $max, 'unitCode' => 'DAY'];
    }

    public static function returns()
    {
        $s = NSOL_SEO_Shop_Settings::all();
        $country = NSOL_SEO_Shop_Settings::country();
        if ($s['return_days'] === '' || $country === '') return [];

        $out = ['@type' => 'MerchantReturnPolicy', 'applicableCountry' => $country, 'returnPolicyCountry' => $country];
        if ((int) $s['return_days'] === 0) {
            return $out + ['returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted'];
        }
        $refunds = ['refund' => 'FullRefund', 'exchange' => 'ExchangeRefund', 'credit' => 'StoreCreditRefund'];
        return $out + [
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays'   => (int) $s['return_days'],
            'returnMethod'         => 'https://schema.org/ReturnByMail',
            'returnFees'           => 'https://schema.org/' . ($s['customer_pays'] ? 'ReturnFeesCustomerResponsibility' : 'FreeReturn'),
            'refundType'           => 'https://schema.org/' . $refunds[$s['refund_type']],
        ];
    }

    public function home()
    {
        if (!is_front_page() || is_paged()) return;
        $s    = NSOL_SEO_Shop_Settings::all();
        $home = home_url('/');
        $name = NSOL_SEO_Shop_Settings::shop_name();
        $logo = NSOL_SEO_Shop_Settings::logo();

        $shop = ['@type' => class_exists('WooCommerce') ? 'OnlineStore' : 'Organization', '@id' => $home . '#organization', 'name' => $name, 'url' => $home];
        if ($logo !== '') $shop['logo'] = $shop['image'] = $logo;
        if ($s['phone'] !== '') $shop['telephone'] = $s['phone'];
        if ($s['email'] !== '') $shop['email'] = $s['email'];
        if ($s['social'] !== '') $shop['sameAs'] = explode("\n", $s['social']);
        if (NSOL_SEO_Shop_Settings::country() !== '') {
            $shop['address'] = ['@type' => 'PostalAddress', 'addressCountry' => NSOL_SEO_Shop_Settings::country()];
        }
        $site = [
            '@type' => 'WebSite', '@id' => $home . '#website', 'name' => $name, 'url' => $home,
            'inLanguage' => get_bloginfo('language'), 'publisher' => ['@id' => $home . '#organization'],
        ];
        $data = ['@context' => 'https://schema.org', '@graph' => [$shop, $site]];
        echo '<script type="application/ld+json">' . wp_json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "</script>\n";
    }
}

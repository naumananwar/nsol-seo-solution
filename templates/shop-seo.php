<?php
defined('ABSPATH') || exit;
$s = NSOL_SEO_Shop_Settings::all();
$text = function ($key, $label, $help = '', $placeholder = '', $type = 'text') use ($s) {
    $id = 'nsol-shop-' . $key; ?>
    <div class="nsol-form-group">
      <label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
      <?php if ($type === 'textarea'): ?>
        <textarea class="nsol-input" rows="3" id="<?php echo esc_attr($id); ?>" name="shop[<?php echo esc_attr($key); ?>]" placeholder="<?php echo esc_attr($placeholder); ?>"><?php echo esc_textarea($s[$key]); ?></textarea>
      <?php else: ?>
        <input class="nsol-input" type="<?php echo esc_attr($type); ?>" id="<?php echo esc_attr($id); ?>" name="shop[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($s[$key]); ?>" placeholder="<?php echo esc_attr($placeholder); ?>"<?php echo $type === 'number' ? ' min="0" step="any"' : ''; ?>>
      <?php endif; ?>
      <?php if ($help !== ''): ?><p class="nsol-help"><?php echo esc_html($help); ?></p><?php endif; ?>
    </div>
<?php };
$tick = function ($key, $label) use ($s) { ?>
    <label style="display:flex;align-items:center;gap:8px;margin-top:10px"><input type="checkbox" name="shop[<?php echo esc_attr($key); ?>]" value="1" <?php checked($s[$key]); ?>> <span><?php echo esc_html($label); ?></span></label>
<?php };
$pick = function ($key, $label, $options) use ($s) { $id = 'nsol-shop-' . $key; ?>
    <div class="nsol-form-group"><label for="<?php echo esc_attr($id); ?>"><?php echo esc_html($label); ?></label>
      <select class="nsol-select" id="<?php echo esc_attr($id); ?>" name="shop[<?php echo esc_attr($key); ?>]">
        <?php foreach ($options as $value => $name): ?><option value="<?php echo esc_attr($value); ?>" <?php selected($s[$key], $value); ?>><?php echo esc_html($name); ?></option><?php endforeach; ?>
      </select></div>
<?php };
$currency  = function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : '';
$countries = function_exists('WC') && WC()->countries ? WC()->countries->get_countries() : [];
?>
<div class="wrap nsol-wrap">
  <div class="nsol-header"><div class="nsol-header-left">
    <h1><?php esc_html_e('Shop SEO', 'nsol-seo'); ?></h1>
    <p class="nsol-subtitle"><?php esc_html_e('Facts about your shop, the text Google shows, and the pages Google may list. Anything you leave empty is simply not shown.', 'nsol-seo'); ?></p>
  </div></div>
  <?php if (isset($_GET['saved'])): // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
    <div class="notice notice-success"><p><?php esc_html_e('Saved.', 'nsol-seo'); ?></p></div>
  <?php endif; ?>
  <form class="nsol-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
    <input type="hidden" name="action" value="nsol_seo_save_shop">
    <?php wp_nonce_field('nsol_seo_save_shop'); ?>
    <div class="nsol-section">
      <div class="nsol-settings-section">
        <h3><?php esc_html_e('Your shop', 'nsol-seo'); ?></h3>
        <?php
        $text('shop_name', __('Shop name', 'nsol-seo'), __('Empty: the site title is used.', 'nsol-seo'), get_bloginfo('name'));
        $text('brand', __('Brand on products', 'nsol-seo'), __('Used when a product has no brand of its own.', 'nsol-seo'));
        $text('phone', __('Phone or WhatsApp', 'nsol-seo'), __('With country code, starting with +.', 'nsol-seo'));
        $text('email', __('Email shoppers can write to', 'nsol-seo'), '', '', 'email');
        $text('logo', __('Logo web address', 'nsol-seo'), __('Empty: the logo from your theme is used.', 'nsol-seo'), NSOL_SEO_Shop_Settings::logo(), 'url');
        $text('social', __('Social pages', 'nsol-seo'), __('One web address on each line.', 'nsol-seo'), '', 'textarea');
        ?>
      </div>
      <?php if (class_exists('WooCommerce')): ?>
      <div class="nsol-settings-section">
        <h3><?php esc_html_e('Delivery', 'nsol-seo'); ?></h3>
        <p><?php esc_html_e('Shown to Google with every product price. These boxes do not change what shoppers pay.', 'nsol-seo'); ?></p>
        <?php
        $pick('country', __('Country you deliver in', 'nsol-seo'), ['' => __('Same as WooCommerce', 'nsol-seo')] + array_map('html_entity_decode', $countries));
        /* translators: %s: currency code */
        $text('delivery_fee', sprintf(__('Delivery charge (%s)', 'nsol-seo'), $currency), '', '', 'number');
        /* translators: %s: currency code */
        $text('free_over', sprintf(__('Free above (%s)', 'nsol-seo'), $currency), __('Empty: delivery is never free.', 'nsol-seo'), '', 'number');
        $text('delivery_min', __('Fastest delivery, working days', 'nsol-seo'), '', '', 'number');
        $text('delivery_max', __('Slowest delivery, working days', 'nsol-seo'), '', '', 'number');
        ?>
      </div>
      <div class="nsol-settings-section">
        <h3><?php esc_html_e('Returns', 'nsol-seo'); ?></h3>
        <p><?php esc_html_e('Must match the returns page on your shop.', 'nsol-seo'); ?></p>
        <?php
        $text('return_days', __('Days to return', 'nsol-seo'), __('0 means no returns.', 'nsol-seo'), '', 'number');
        $pick('refund_type', __('Customer gets', 'nsol-seo'), ['refund' => __('Refund', 'nsol-seo'), 'exchange' => __('Exchange', 'nsol-seo'), 'credit' => __('Shop credit', 'nsol-seo')]);
        $tick('customer_pays', __('Customer pays the return courier', 'nsol-seo'));
        $pick('condition', __('Products are', 'nsol-seo'), ['new' => __('New', 'nsol-seo'), 'used' => __('Used', 'nsol-seo'), 'refurbished' => __('Refurbished', 'nsol-seo')]);
        ?>
      </div>
      <?php endif; ?>
      <div class="nsol-settings-section">
        <h3><?php esc_html_e('Home page text', 'nsol-seo'); ?></h3>
        <?php
        $text('home_title', __('Title', 'nsol-seo'), __('Empty: the site title and tagline are used.', 'nsol-seo'));
        $text('home_desc', __('Description', 'nsol-seo'), __('Best at 120 to 160 characters.', 'nsol-seo'), '', 'textarea');
        ?>
      </div>
      <div class="nsol-settings-section">
        <h3><?php esc_html_e('Automatic text', 'nsol-seo'); ?></h3>
        <p><?php esc_html_e('Used only where you have not written your own. Words in { } are filled in for you: {name} {price} {summary} {shop} {tagline} {delivery_days} {delivery_fee} {free_over} {return_days}. A sentence with a missing fact is left out.', 'nsol-seo'); ?></p>
        <?php
        $text('title_product', __('Product title', 'nsol-seo'));
        $text('desc_product', __('Product description', 'nsol-seo'), '', '', 'textarea');
        $text('title_term', __('Category and tag title', 'nsol-seo'));
        $text('desc_term', __('Category and tag description', 'nsol-seo'), __('Used when the category has no description of its own.', 'nsol-seo'), '', 'textarea');
        $text('title_page', __('Page and post title', 'nsol-seo'));
        ?>
      </div>
      <div class="nsol-settings-section">
        <h3><?php esc_html_e('Keep out of Google', 'nsol-seo'); ?></h3>
        <?php
        $tick('hide_account', __('Cart, checkout and account', 'nsol-seo'));
        $tick('hide_search', __('Search results', 'nsol-seo'));
        $tick('hide_filtered', __('Filtered and sorted lists', 'nsol-seo'));
        $tick('hide_empty', __('Empty categories and tags', 'nsol-seo'));
        $tick('sitemap_authors', __('Leave author pages out of the sitemap', 'nsol-seo'));
        ?>
        <div style="margin-top:16px"><?php $text('filter_params', __('Filter words in web addresses', 'nsol-seo'), __('For filters your theme adds. WooCommerce filters by colour, size and so on are always included.', 'nsol-seo')); ?></div>
      </div>
      <button type="submit" class="nsol-btn nsol-btn-primary"><?php esc_html_e('Save settings', 'nsol-seo'); ?></button>
    </div>
  </form>
</div>

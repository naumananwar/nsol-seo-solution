<?php
defined('ABSPATH') || exit;

/** The NSOL SEO box on categories, tags and other groups. */
class NSOL_SEO_Term_Fields
{
    public function __construct()
    {
        add_action('admin_init', function () {
            foreach (get_taxonomies(['public' => true]) as $taxonomy) {
                add_action($taxonomy . '_edit_form_fields', [$this, 'render'], 20);
            }
        });
        add_action('edited_term', [$this, 'save'], 10, 1);
    }

    public function render($term)
    {
        $page = ['type' => 'term', 'id' => 0, 'term' => $term];
        $auto_title = NSOL_SEO_Page::auto_title($page);
        $auto_desc  = NSOL_SEO_Page::auto_description($page);
        $link = get_term_link($term);
        wp_nonce_field('nsol_seo_term_' . $term->term_id, 'nsol_seo_term_nonce');
        ?>
        <tr><th colspan="2"><h2 style="margin:0"><?php esc_html_e('NSOL SEO', 'nsol-seo'); ?></h2></th></tr>
        <tr class="form-field">
            <th scope="row"><label for="nsol_seo_title"><?php esc_html_e('SEO title', 'nsol-seo'); ?></label></th>
            <td><input type="text" id="nsol_seo_title" name="nsol_seo_title" value="<?php echo esc_attr(NSOL_SEO_Page::own($page, 'title')); ?>" placeholder="<?php echo esc_attr($auto_title); ?>">
                <p class="description"><?php esc_html_e('Best at 50 to 60 characters. Leave empty for automatic text.', 'nsol-seo'); ?></p></td>
        </tr>
        <tr class="form-field">
            <th scope="row"><label for="nsol_seo_description"><?php esc_html_e('SEO description', 'nsol-seo'); ?></label></th>
            <td><textarea id="nsol_seo_description" name="nsol_seo_description" rows="3" placeholder="<?php echo esc_attr($auto_desc); ?>"><?php echo esc_textarea(NSOL_SEO_Page::own($page, 'description')); ?></textarea>
                <p class="description"><?php esc_html_e('Best at 120 to 160 characters. Leave empty for automatic text.', 'nsol-seo'); ?></p></td>
        </tr>
        <tr class="form-field">
            <th scope="row"><label for="nsol_seo_heading"><?php esc_html_e('Heading on the page', 'nsol-seo'); ?></label></th>
            <td><input type="text" id="nsol_seo_heading" name="nsol_seo_heading" value="<?php echo esc_attr(NSOL_SEO_Page::own($page, 'heading')); ?>" placeholder="<?php echo esc_attr($term->name); ?>">
                <p class="description"><?php esc_html_e('Shoppers see this at the top. Leave empty to use the normal name.', 'nsol-seo'); ?></p></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('Google', 'nsol-seo'); ?></th>
            <td><label><input type="checkbox" name="nsol_seo_noindex" value="1" <?php checked(NSOL_SEO_Page::own($page, 'noindex'), '1'); ?>> <?php esc_html_e('Hide this page from Google', 'nsol-seo'); ?></label></td>
        </tr>
        <tr>
            <th scope="row"><?php esc_html_e('How it can look on Google', 'nsol-seo'); ?></th>
            <td><div style="max-width:600px;padding:16px;background:#fff;border:1px solid #dcdcde;border-radius:8px">
                <div style="color:#50575e;font-size:12px"><?php echo esc_html(is_wp_error($link) ? '' : urldecode($link)); ?></div>
                <div data-nsol-preview="nsol_seo_title" style="color:#1a3fa8;font-size:19px;line-height:1.4"></div>
                <div data-nsol-preview="nsol_seo_description" style="color:#50575e"></div>
            </div>
            <script>
            document.querySelectorAll('[data-nsol-preview]').forEach(function (box) {
                var field = document.getElementById(box.getAttribute('data-nsol-preview'));
                var show = function () { box.textContent = field.value.trim() || field.placeholder; };
                field.addEventListener('input', show); show();
            });
            </script></td>
        </tr>
        <?php
    }

    public function save($term_id)
    {
        $nonce = isset($_POST['nsol_seo_term_nonce']) ? sanitize_text_field(wp_unslash($_POST['nsol_seo_term_nonce'])) : '';
        if (!wp_verify_nonce($nonce, 'nsol_seo_term_' . $term_id) || !current_user_can('edit_term', $term_id)) return;

        $values = [
            'title'       => sanitize_text_field(wp_unslash($_POST['nsol_seo_title'] ?? '')),
            'description' => sanitize_textarea_field(wp_unslash($_POST['nsol_seo_description'] ?? '')),
            'heading'     => sanitize_text_field(wp_unslash($_POST['nsol_seo_heading'] ?? '')),
            'noindex'     => empty($_POST['nsol_seo_noindex']) ? '' : '1',
        ];
        foreach ($values as $key => $value) {
            if ($value === '') delete_term_meta($term_id, '_nsol_seo_' . $key);
            else update_term_meta($term_id, '_nsol_seo_' . $key, wp_slash($value));
        }
    }
}

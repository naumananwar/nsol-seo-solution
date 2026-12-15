<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Meta_Boxes
{
    public function __construct()
    {
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post', [$this, 'save_meta'], 10, 2);
        add_action('wp_head', [$this, 'output_meta_tags'], 1);
        add_filter('pre_get_document_title', [$this, 'filter_title'], 999);
        add_action('admin_enqueue_scripts', [$this, 'enqueue']);
        add_action('wp_ajax_nsol_seo_ai_generate_single_meta', [$this, 'ajax_generate_meta']);
    }

    public function enqueue($hook)
    {
        if (!in_array($hook, ['post.php', 'post-new.php'])) return;
        wp_enqueue_style('nsol-seo-metabox', NSOL_SEO_URL . 'assets/css/admin.css', [], NSOL_SEO_VERSION);
        wp_enqueue_script('nsol-seo-metabox', NSOL_SEO_URL . 'assets/js/metabox.js', ['jquery'], NSOL_SEO_VERSION, true);
        wp_localize_script('nsol-seo-metabox', 'nsolMetabox', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('nsol_seo_nonce'),
            'aiAvailable' => (new NSOL_SEO_AI_Integration())->is_available(),
            'strings' => [
                'generating' => __('Generating...', 'nsol-seo'),
                'error'      => __('Error generating. Check AI settings.', 'nsol-seo'),
            ],
        ]);
    }

    public function add_meta_boxes()
    {
        $post_types = get_post_types(['public' => true], 'names');
        foreach ($post_types as $pt) {
            add_meta_box(
                'nsol_seo_meta_box',
                __('NSOL SEO Settings', 'nsol-seo'),
                [$this, 'render_meta_box'],
                $pt,
                'normal',
                'high'
            );
        }
    }

    public function render_meta_box($post)
    {
        wp_nonce_field('nsol_seo_meta_box', 'nsol_seo_meta_nonce');

        $title       = get_post_meta($post->ID, '_nsol_seo_title', true);
        $description = get_post_meta($post->ID, '_nsol_seo_description', true);
        $og_title    = get_post_meta($post->ID, '_nsol_seo_og_title', true);
        $og_desc     = get_post_meta($post->ID, '_nsol_seo_og_description', true);
        $og_image    = get_post_meta($post->ID, '_nsol_seo_og_image', true);
        $noindex     = get_post_meta($post->ID, '_nsol_seo_noindex', true);
        $canonical   = get_post_meta($post->ID, '_nsol_seo_canonical', true);

        $ai = new NSOL_SEO_AI_Integration();
        $ai_avail = $ai->is_available();

        $generated_title = $ai_avail ? $ai->generate_title($post->post_title) : '';
        $generated_desc  = $ai_avail ? $ai->generate_meta_description(wp_trim_words($post->post_content ?: $post->post_title, 50)) : '';
        ?>
        <style scoped>
            .nsol-mb-wrap { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
            .nsol-mb-wrap .full-width { grid-column: 1 / -1; }
            .nsol-mb-wrap label { display: block; font-weight: 600; font-size: 13px; margin-bottom: 4px; color: #1d2327; }
            .nsol-mb-wrap .desc { font-size: 12px; color: #646970; margin: 3px 0 0; }
            .nsol-mb-wrap input[type="text"],
            .nsol-mb-wrap input[type="url"],
            .nsol-mb-wrap textarea { width: 100%; padding: 8px 10px; border: 1px solid #8c8f94; border-radius: 4px; }
            .nsol-mb-wrap textarea { min-height: 60px; resize: vertical; }
            .nsol-mb-wrap .char-count { font-size: 11px; color: #646970; text-align: right; margin-top: 2px; }
            .nsol-ai-gen-btn { background: #6C5CE7; color: #fff; border: none; padding: 4px 12px; border-radius: 4px; cursor: pointer; font-size: 11px; font-weight: 500; margin-left: 6px; }
            .nsol-ai-gen-btn:hover { background: #5A4BD1; }
            .nsol-ai-gen-btn:disabled { opacity: 0.6; cursor: not-allowed; }
            .nsol-noindex-wrap { display: flex; align-items: center; gap: 8px; }
        </style>
        <div class="nsol-mb-wrap">
            <div class="full-width">
                <label for="nsol_seo_title">
                    <?php esc_html_e('SEO Title', 'nsol-seo'); ?>
                    <span class="desc">(<?php esc_html_e('Recommended: 50-60 characters', 'nsol-seo'); ?>)</span>
                    <?php if ($ai_avail): ?>
                        <button type="button" class="nsol-ai-gen-btn nsol-ai-title" data-field="title">&#129302; <?php esc_html_e('AI Generate', 'nsol-seo'); ?></button>
                    <?php endif; ?>
                </label>
                <input type="text" id="nsol_seo_title" name="nsol_seo_title" value="<?php echo esc_attr($title); ?>" placeholder="<?php echo esc_attr(get_the_title($post->ID)); ?>" maxlength="70" />
                <div class="char-count"><span id="nsol-title-count"><?php echo mb_strlen($title ?: get_the_title($post->ID)); ?></span>/70</div>
            </div>

            <div class="full-width">
                <label for="nsol_seo_description">
                    <?php esc_html_e('Meta Description', 'nsol-seo'); ?>
                    <span class="desc">(<?php esc_html_e('Recommended: 120-160 characters', 'nsol-seo'); ?>)</span>
                    <?php if ($ai_avail): ?>
                        <button type="button" class="nsol-ai-gen-btn nsol-ai-desc" data-field="description">&#129302; <?php esc_html_e('AI Generate', 'nsol-seo'); ?></button>
                    <?php endif; ?>
                </label>
                <textarea id="nsol_seo_description" name="nsol_seo_description" maxlength="320" rows="3"><?php echo esc_textarea($description); ?></textarea>
                <div class="char-count"><span id="nsol-desc-count"><?php echo mb_strlen($description); ?></span>/320</div>
            </div>

            <div>
                <label for="nsol_seo_og_title"><?php esc_html_e('Open Graph Title', 'nsol-seo'); ?></label>
                <input type="text" id="nsol_seo_og_title" name="nsol_seo_og_title" value="<?php echo esc_attr($og_title); ?>" placeholder="<?php echo esc_attr($title ?: get_the_title($post->ID)); ?>" />
            </div>

            <div>
                <label for="nsol_seo_og_description"><?php esc_html_e('Open Graph Description', 'nsol-seo'); ?></label>
                <textarea id="nsol_seo_og_description" name="nsol_seo_og_description" rows="2"><?php echo esc_textarea($og_desc); ?></textarea>
            </div>

            <div>
                <label for="nsol_seo_og_image"><?php esc_html_e('Open Graph Image URL', 'nsol-seo'); ?></label>
                <input type="url" id="nsol_seo_og_image" name="nsol_seo_og_image" value="<?php echo esc_url($og_image); ?>" placeholder="<?php echo esc_url(get_the_post_thumbnail_url($post->ID, 'full') ?: ''); ?>" />
                <p class="desc"><?php esc_html_e('Recommended: 1200x630px. Leave empty to use featured image.', 'nsol-seo'); ?></p>
            </div>

            <div>
                <label for="nsol_seo_canonical"><?php esc_html_e('Canonical URL', 'nsol-seo'); ?></label>
                <input type="url" id="nsol_seo_canonical" name="nsol_seo_canonical" value="<?php echo esc_url($canonical); ?>" placeholder="<?php echo esc_url(get_permalink($post->ID)); ?>" />
                <p class="desc"><?php esc_html_e('Leave empty to use the default post permalink.', 'nsol-seo'); ?></p>
            </div>

            <div class="full-width nsol-noindex-wrap">
                <label>
                    <input type="checkbox" name="nsol_seo_noindex" value="1" <?php checked($noindex, '1'); ?> />
                    <?php esc_html_e('Hide from search engines (noindex)', 'nsol-seo'); ?>
                </label>
                <span class="desc"><?php esc_html_e('Check this to prevent this page from appearing in search results.', 'nsol-seo'); ?></span>
            </div>
        </div>
        <?php
    }

    public function save_meta($post_id, $post)
    {
        if (!isset($_POST['nsol_seo_meta_nonce']) || !wp_verify_nonce($_POST['nsol_seo_meta_nonce'], 'nsol_seo_meta_box')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        $fields = [
            'nsol_seo_title'       => 'sanitize_text_field',
            'nsol_seo_description' => 'sanitize_textarea_field',
            'nsol_seo_og_title'    => 'sanitize_text_field',
            'nsol_seo_og_description' => 'sanitize_textarea_field',
            'nsol_seo_og_image'    => 'esc_url_raw',
            'nsol_seo_canonical'   => 'esc_url_raw',
        ];

        foreach ($fields as $field => $sanitize) {
            $value = isset($_POST[$field]) ? $sanitize($_POST[$field]) : '';
            update_post_meta($post_id, '_' . $field, $value);
        }

        $noindex = isset($_POST['nsol_seo_noindex']) ? '1' : '0';
        update_post_meta($post_id, '_nsol_seo_noindex', $noindex);
    }

    public function filter_title($title)
    {
        if (!is_singular()) return $title;

        $post = get_queried_object();
        if (!$post || !isset($post->ID)) return $title;

        $seo_title = get_post_meta($post->ID, '_nsol_seo_title', true);
        return $seo_title ?: $title;
    }

    public function output_meta_tags()
    {
        if (is_singular()) {
            $post = get_queried_object();
            if (!$post || !isset($post->ID)) return;

            $id = $post->ID;

            $description = get_post_meta($id, '_nsol_seo_description', true);
            $og_title    = get_post_meta($id, '_nsol_seo_og_title', true);
            $og_desc     = get_post_meta($id, '_nsol_seo_og_description', true);
            $og_image    = get_post_meta($id, '_nsol_seo_og_image', true);
            $noindex     = get_post_meta($id, '_nsol_seo_noindex', true);
            $canonical   = get_post_meta($id, '_nsol_seo_canonical', true);

            $seo_title   = get_post_meta($id, '_nsol_seo_title', true) ?: get_the_title($id);

            if ($description) {
                echo "\n" . '<!-- NSOL SEO -->' . "\n";
                echo '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";
                echo '<meta property="og:title" content="' . esc_attr($og_title ?: $seo_title) . '" />' . "\n";
                echo '<meta property="og:description" content="' . esc_attr($og_desc ?: $description) . '" />' . "\n";

                if ($og_image) {
                    echo '<meta property="og:image" content="' . esc_url($og_image) . '" />' . "\n";
                } elseif (has_post_thumbnail($id)) {
                    $img = wp_get_attachment_image_src(get_post_thumbnail_id($id), 'full');
                    if ($img) {
                        echo '<meta property="og:image" content="' . esc_url($img[0]) . '" />' . "\n";
                        echo '<meta property="og:image:width" content="' . intval($img[1]) . '" />' . "\n";
                        echo '<meta property="og:image:height" content="' . intval($img[2]) . '" />' . "\n";
                    }
                }

                echo '<meta property="og:type" content="article" />' . "\n";
                echo '<meta property="og:url" content="' . esc_url(get_permalink($id)) . '" />' . "\n";
                echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
                echo '<meta name="twitter:title" content="' . esc_attr($og_title ?: $seo_title) . '" />' . "\n";
                echo '<meta name="twitter:description" content="' . esc_attr($og_desc ?: $description) . '" />' . "\n";
            }

            if ($noindex === '1') {
                echo '<meta name="robots" content="noindex, nofollow" />' . "\n";
            }

            if ($canonical) {
                echo '<link rel="canonical" href="' . esc_url($canonical) . '" />' . "\n";
            }

            if ($description || $noindex || $canonical) {
                echo '<!-- / NSOL SEO -->' . "\n";
            }
        } elseif (is_home() || is_front_page()) {
            $description = get_bloginfo('description');
            if ($description) {
                echo "\n" . '<!-- NSOL SEO -->' . "\n";
                echo '<meta name="description" content="' . esc_attr($description) . '" />' . "\n";
                echo '<!-- / NSOL SEO -->' . "\n";
            }
        }
    }

    public function ajax_generate_meta()
    {
        if (!wp_verify_nonce($_POST['nonce'], 'nsol_seo_nonce') || !current_user_can('edit_posts')) {
            wp_send_json_error(['message' => __('Unauthorized.', 'nsol-seo')]);
        }

        $content  = isset($_POST['content']) ? sanitize_textarea_field($_POST['content']) : '';
        $keywords = isset($_POST['keywords']) ? sanitize_text_field($_POST['keywords']) : '';
        $type     = isset($_POST['meta_type']) ? sanitize_text_field($_POST['meta_type']) : 'description';

        if (empty($content)) {
            wp_send_json_error(['message' => __('No content provided.', 'nsol-seo')]);
        }

        $ai = new NSOL_SEO_AI_Integration();
        if (!$ai->is_available()) {
            wp_send_json_error(['message' => __('AI not configured.', 'nsol-seo')]);
        }

        $result = $type === 'title'
            ? $ai->generate_title($content, $keywords)
            : $ai->generate_meta_description($content, $keywords);

        if (empty($result)) {
            wp_send_json_error(['message' => __('AI generation failed.', 'nsol-seo')]);
        }

        wp_send_json_success(['result' => $result]);
    }
}

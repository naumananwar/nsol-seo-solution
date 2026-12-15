<div class="wrap nsol-wrap">
  <div class="nsol-header">
    <div class="nsol-header-left">
      <h1>
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#6C5CE7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
        <?php esc_html_e('Competitor Analysis', 'nsol-seo'); ?>
      </h1>
      <p class="nsol-subtitle"><?php esc_html_e('Analyze competitors and compare their SEO structure against your site.', 'nsol-seo'); ?></p>
    </div>
    <div class="nsol-header-actions">
      <a href="<?php echo admin_url('admin.php?page=nsol-seo'); ?>" class="nsol-btn nsol-btn-outline">&larr; <?php esc_html_e('Dashboard', 'nsol-seo'); ?></a>
    </div>
  </div>

  <div class="nsol-section">
    <h2><?php esc_html_e('Analyze a Competitor', 'nsol-seo'); ?></h2>
    <p class="nsol-section-desc"><?php esc_html_e('Enter a competitor URL to crawl and analyze their SEO metadata, headings, schema, content, and more.', 'nsol-seo'); ?></p>
    <form id="nsol-competitor-form" class="nsol-competitor-form">
      <input type="url" id="nsol-competitor-url" class="nsol-input" placeholder="<?php esc_attr_e('https://competitor.com', 'nsol-seo'); ?>" required />
      <?php if (NSOL_SEO_Roles::can_edit()): ?>
        <button type="submit" class="nsol-btn nsol-btn-primary"><span>&#128269;</span> <?php esc_html_e('Analyze', 'nsol-seo'); ?></button>
      <?php endif; ?>
    </form>
  </div>

  <?php if (!empty($competitors)): ?>
    <div class="nsol-section">
      <div class="nsol-card-header">
        <div>
          <h2><?php esc_html_e('Competitors', 'nsol-seo'); ?></h2>
          <p class="nsol-section-desc"><?php echo sprintf(__('You have analyzed %d competitor(s). Compare data side-by-side.', 'nsol-seo'), count($competitors)); ?></p>
        </div>
        <?php if (count($competitors) >= 2 && NSOL_SEO_Roles::can_view()): ?>
          <div>
            <form id="nsol-compare-form" style="display:inline;">
              <button type="submit" class="nsol-btn nsol-btn-primary nsol-btn-sm">&#128200; <?php esc_html_e('Compare Selected', 'nsol-seo'); ?></button>
          </div>
        <?php endif; ?>
      </div>

      <div id="nsol-comparison-result" style="display:none;" class="nsol-mb-4"></div>

      <div class="nsol-competitor-grid">
        <?php foreach ($competitors as $comp): ?>
          <div class="nsol-competitor-card">
            <?php if (count($competitors) >= 2): ?>
              <label style="display:flex;align-items:center;gap:6px;margin-bottom:8px;font-size:12px;">
                <input type="checkbox" name="comp_ids[]" value="<?php echo intval($comp['id']); ?>" form="nsol-compare-form">
                <?php esc_html_e('Select to compare', 'nsol-seo'); ?>
              </label>
            <?php endif; ?>
            <div class="nsol-competitor-url">
              <a href="<?php echo esc_url($comp['competitor_url']); ?>" target="_blank" rel="noopener">
                <?php echo esc_html($comp['domain'] ?: parse_url($comp['competitor_url'], PHP_URL_HOST)); ?>
              </a>
              <span style="font-size:11px;color:var(--nsol-text-light);font-weight:400;display:block;"><?php echo esc_url($comp['competitor_url']); ?></span>
            </div>
            <div class="nsol-competitor-detail"><span class="nsol-label"><?php esc_html_e('Title', 'nsol-seo'); ?></span><span class="nsol-value"><?php echo esc_html(NSOL_SEO_Helpers::truncate($comp['title'] ?: 'N/A', 45)); ?></span></div>
            <div class="nsol-competitor-detail"><span class="nsol-label"><?php esc_html_e('Meta Description', 'nsol-seo'); ?></span><span class="nsol-value"><?php echo esc_html(NSOL_SEO_Helpers::truncate($comp['meta_description'] ?: 'N/A', 45)); ?></span></div>
            <div class="nsol-competitor-detail"><span class="nsol-label"><?php esc_html_e('Word Count', 'nsol-seo'); ?></span><span class="nsol-value"><?php echo intval($comp['word_count']); ?></span></div>
            <div class="nsol-competitor-detail"><span class="nsol-label"><?php esc_html_e('Images', 'nsol-seo'); ?></span><span class="nsol-value"><?php echo intval($comp['images_count']); ?> (<?php echo intval($comp['images_without_alt']); ?> no alt)</span></div>
            <div class="nsol-competitor-detail"><span class="nsol-label"><?php esc_html_e('Schema Markup', 'nsol-seo'); ?></span><span class="nsol-value"><?php echo $comp['has_schema'] ? __('Yes', 'nsol-seo') : __('No', 'nsol-seo'); ?></span></div>
            <div class="nsol-competitor-detail"><span class="nsol-label"><?php esc_html_e('XML Sitemap', 'nsol-seo'); ?></span><span class="nsol-value"><?php echo $comp['has_sitemap'] ? __('Yes', 'nsol-seo') : __('No', 'nsol-seo'); ?></span></div>
            <div class="nsol-competitor-detail"><span class="nsol-label"><?php esc_html_e('SSL / HTTPS', 'nsol-seo'); ?></span><span class="nsol-value"><?php echo $comp['ssl_valid'] ? __('Valid', 'nsol-seo') : __('No', 'nsol-seo'); ?></span></div>
            <div class="nsol-competitor-detail"><span class="nsol-label"><?php esc_html_e('Mobile Friendly', 'nsol-seo'); ?></span><span class="nsol-value"><?php echo $comp['mobile_friendly'] ? __('Yes', 'nsol-seo') : __('No', 'nsol-seo'); ?></span></div>
            <div class="nsol-competitor-detail"><span class="nsol-label"><?php esc_html_e('Response Time', 'nsol-seo'); ?></span><span class="nsol-value"><?php echo $comp['server_response_time'] ? $comp['server_response_time'] . 'ms' : 'N/A'; ?></span></div>
            <div class="nsol-competitor-detail"><span class="nsol-label"><?php esc_html_e('CMS Detected', 'nsol-seo'); ?></span><span class="nsol-value"><?php echo esc_html($comp['cms_detected'] ?: 'N/A'); ?></span></div>
            <div class="nsol-competitor-detail"><span class="nsol-label"><?php esc_html_e('Analyzed', 'nsol-seo'); ?></span><span class="nsol-value"><?php echo esc_html(NSOL_SEO_Helpers::format_timestamp($comp['analyzed_at'])); ?></span></div>
            <?php if (NSOL_SEO_Roles::can_delete()): ?>
              <div style="margin-top:14px;text-align:right;">
                <button class="nsol-btn nsol-btn-danger nsol-btn-sm nsol-delete-competitor" data-id="<?php echo intval($comp['id']); ?>">&#128465; <?php esc_html_e('Delete', 'nsol-seo'); ?></button>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if (count($competitors) >= 2): ?></form><?php endif; ?>
    </div>
  <?php else: ?>
    <div class="nsol-empty">
      <div class="nsol-empty-icon">&#128200;</div>
      <h3><?php esc_html_e('No competitors analyzed yet', 'nsol-seo'); ?></h3>
      <p><?php esc_html_e('Enter a URL above to start analyzing competitors.', 'nsol-seo'); ?></p>
    </div>
  <?php endif; ?>
</div>

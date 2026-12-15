<div class="wrap nsol-wrap">
  <div class="nsol-header">
    <div class="nsol-header-left">
      <h1>
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#6C5CE7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
        <?php esc_html_e('Keyword Research', 'nsol-seo'); ?>
      </h1>
      <p class="nsol-subtitle"><?php esc_html_e('Track keywords, discover opportunities, and optimize content for search.', 'nsol-seo'); ?></p>
    </div>
    <div class="nsol-header-actions">
      <a href="<?php echo admin_url('admin.php?page=nsol-seo'); ?>" class="nsol-btn nsol-btn-outline">&larr; <?php esc_html_e('Dashboard', 'nsol-seo'); ?></a>
    </div>
  </div>

  <div class="nsol-row">
    <div class="nsol-col">
      <div class="nsol-section">
        <h2><?php esc_html_e('Add a Keyword', 'nsol-seo'); ?></h2>
        <p class="nsol-section-desc"><?php esc_html_e('Track a keyword manually or use AI to discover keyword opportunities.', 'nsol-seo'); ?></p>
        <form id="nsol-keyword-form" class="nsol-form">
          <div class="nsol-form-group">
            <label><?php esc_html_e('Keyword', 'nsol-seo'); ?></label>
            <input type="text" id="nsol-keyword" class="nsol-input" placeholder="<?php esc_attr_e('e.g., seo tools', 'nsol-seo'); ?>" required />
          </div>
          <div class="nsol-row">
            <div class="nsol-col"><div class="nsol-form-group"><label><?php esc_html_e('Search Volume', 'nsol-seo'); ?></label><input type="number" id="nsol-keyword-volume" class="nsol-input" placeholder="0" /></div></div>
            <div class="nsol-col"><div class="nsol-form-group"><label><?php esc_html_e('Difficulty (0-100)', 'nsol-seo'); ?></label><input type="number" id="nsol-keyword-difficulty" class="nsol-input" placeholder="0" min="0" max="100" /></div></div>
            <div class="nsol-col"><div class="nsol-form-group"><label><?php esc_html_e('CPC ($)', 'nsol-seo'); ?></label><input type="number" step="0.01" id="nsol-keyword-cpc" class="nsol-input" placeholder="0.00" /></div></div>
          </div>
          <div class="nsol-form-group">
            <label><?php esc_html_e('Category', 'nsol-seo'); ?></label>
            <input type="text" id="nsol-keyword-category" class="nsol-input" placeholder="<?php esc_attr_e('e.g., Marketing, SEO, Content', 'nsol-seo'); ?>" />
          </div>
          <?php if (NSOL_SEO_Roles::can_edit()): ?>
            <button type="submit" class="nsol-btn nsol-btn-primary"><?php esc_html_e('Add Keyword', 'nsol-seo'); ?></button>
          <?php endif; ?>
        </form>
      </div>
    </div>
    <div class="nsol-col">
      <div class="nsol-section">
        <h2><?php esc_html_e('AI Keyword Discovery', 'nsol-seo'); ?></h2>
        <p class="nsol-section-desc"><?php esc_html_e('Let AI suggest trending keywords for your niche.', 'nsol-seo'); ?></p>
        <form id="nsol-ai-keyword-form">
          <div class="nsol-form-group">
            <label><?php esc_html_e('Your Niche / Topic', 'nsol-seo'); ?></label>
            <input type="text" id="nsol-ai-niche" class="nsol-input" placeholder="<?php esc_attr_e('e.g., digital marketing', 'nsol-seo'); ?>" required />
          </div>
          <?php if (NSOL_SEO_Roles::can_edit()): ?>
            <button type="submit" class="nsol-btn nsol-btn-ai">&#129302; <?php esc_html_e('Suggest Keywords', 'nsol-seo'); ?></button>
          <?php endif; ?>
        </form>
      </div>
    </div>
  </div>

  <?php if (!empty($keywords)): ?>
    <div class="nsol-section">
      <div class="nsol-card-header">
        <div>
          <h2><?php esc_html_e('Tracked Keywords', 'nsol-seo'); ?></h2>
          <p class="nsol-section-desc"><?php echo sprintf(__('%d keywords tracked across %d categories', 'nsol-seo'), count($keywords), count($stats['categories'])); ?></p>
        </div>
        <div class="nsol-header-actions">
          <a href="<?php echo admin_url('admin.php?page=nsol-seo-reports'); ?>" class="nsol-btn nsol-btn-outline nsol-btn-sm">&#128196; <?php esc_html_e('Export', 'nsol-seo'); ?></a>
        </div>
      </div>
      <div class="nsol-table-wrap">
        <table class="nsol-table">
          <thead>
            <tr>
              <th><?php esc_html_e('Keyword', 'nsol-seo'); ?></th>
              <th><?php esc_html_e('Volume', 'nsol-seo'); ?></th>
              <th><?php esc_html_e('Difficulty', 'nsol-seo'); ?></th>
              <th><?php esc_html_e('CPC', 'nsol-seo'); ?></th>
              <th><?php esc_html_e('Category', 'nsol-seo'); ?></th>
              <th><?php esc_html_e('AI Suggested', 'nsol-seo'); ?></th>
              <th><?php esc_html_e('Date', 'nsol-seo'); ?></th>
              <th><?php esc_html_e('Actions', 'nsol-seo'); ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($keywords as $kw): ?>
              <tr>
                <td><strong><?php echo esc_html($kw['keyword']); ?></strong></td>
                <td><?php echo $kw['search_volume'] ? number_format($kw['search_volume']) : '—'; ?></td>
                <td><?php echo $kw['difficulty'] ? $kw['difficulty'] . '%' : '—'; ?></td>
                <td><?php echo $kw['cpc'] ? '$' . number_format($kw['cpc'], 2) : '—'; ?></td>
                <td><?php echo esc_html($kw['category'] ?: '—'); ?></td>
                <td><?php echo $kw['suggested_by_ai'] ? '<span class="nsol-ai-badge">AI</span>' : '—'; ?></td>
                <td><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($kw['created_at']))); ?></td>
                <td>
                  <?php if (NSOL_SEO_Roles::can_delete()): ?>
                    <button class="nsol-btn nsol-btn-danger nsol-btn-xs nsol-delete-keyword" data-id="<?php echo intval($kw['id']); ?>">&#128465;</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php else: ?>
    <div class="nsol-empty">
      <div class="nsol-empty-icon">&#128269;</div>
      <h3><?php esc_html_e('No keywords yet', 'nsol-seo'); ?></h3>
      <p><?php esc_html_e('Add keywords manually or use AI to discover opportunities for your niche.', 'nsol-seo'); ?></p>
    </div>
  <?php endif; ?>
</div>

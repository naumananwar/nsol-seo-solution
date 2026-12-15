<div class="wrap nsol-wrap">
  <div class="nsol-header">
    <div class="nsol-header-left">
      <h1>
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#6C5CE7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11"/></svg>
        <?php esc_html_e('SEO Audit & Suggestions', 'nsol-seo'); ?>
      </h1>
      <p class="nsol-subtitle"><?php esc_html_e('Comprehensive on-page, technical, and off-page SEO analysis with prioritized fixes.', 'nsol-seo'); ?></p>
    </div>
    <div class="nsol-header-actions">
      <?php if (NSOL_SEO_Roles::can_edit()): ?>
        <button id="nsol-run-audit" class="nsol-btn nsol-btn-primary"><span>&#9889;</span> <?php esc_html_e('Re-run Audit', 'nsol-seo'); ?></button>
        <?php if (!empty($suggestions)): ?><button id="nsol-clear-suggestions" class="nsol-btn nsol-btn-danger">&#128465; <?php esc_html_e('Clear Pending', 'nsol-seo'); ?></button><?php endif; ?>
      <?php endif; ?>
      <a href="<?php echo admin_url('admin.php?page=nsol-seo'); ?>" class="nsol-btn nsol-btn-outline">&larr; <?php esc_html_e('Dashboard', 'nsol-seo'); ?></a>
    </div>
  </div>

  <?php
    $critical = $stats['critical'] ?? 0;
    $high = $stats['high'] ?? 0;
    $medium = $stats['medium'] ?? 0;
    $low = $stats['low'] ?? 0;
    $pending = $critical + $high + $medium + $low;
    $fixed = 0; $dismissed = 0;
    foreach ($suggestions as $s) {
      if ($s['status'] === 'fixed') $fixed++;
      if ($s['status'] === 'dismissed') $dismissed++;
    }
  ?>

  <div class="nsol-grid nsol-grid-4">
    <div class="nsol-card nsol-stat nsol-stat-overall">
      <div class="nsol-stat-icon">&#9733;</div>
      <div class="nsol-stat-label"><?php esc_html_e('SEO Score', 'nsol-seo'); ?></div>
      <div class="nsol-stat-value"><?php echo intval($scores['seo_score']); ?></div>
    </div>
    <div class="nsol-card nsol-stat nsol-stat-critical">
      <div class="nsol-stat-icon">&#128308;</div>
      <div class="nsol-stat-label"><?php esc_html_e('Critical', 'nsol-seo'); ?></div>
      <div class="nsol-stat-value"><?php echo $critical; ?></div>
    </div>
    <div class="nsol-card nsol-stat">
      <div class="nsol-stat-icon" style="background:rgba(225,112,85,.08);color:#E17055;">&#128992;</div>
      <div class="nsol-stat-label"><?php esc_html_e('High', 'nsol-seo'); ?></div>
      <div class="nsol-stat-value" style="color:#E17055;"><?php echo $high; ?></div>
    </div>
    <div class="nsol-card nsol-stat nsol-stat-ok">
      <div class="nsol-stat-icon">&#9989;</div>
      <div class="nsol-stat-label"><?php esc_html_e('Fixed / Resolved', 'nsol-seo'); ?></div>
      <div class="nsol-stat-value"><?php echo $fixed; ?></div>
    </div>
  </div>

  <div class="nsol-section">
    <div class="nsol-tabs">
      <button class="nsol-tab active" data-filter="all"><?php esc_html_e('All', 'nsol-seo'); ?> (<?php echo count($suggestions); ?>)</button>
      <button class="nsol-tab" data-filter="pending"><?php esc_html_e('Pending', 'nsol-seo'); ?> (<?php echo $pending; ?>)</button>
      <button class="nsol-tab" data-filter="fixed"><?php esc_html_e('Fixed', 'nsol-seo'); ?> (<?php echo $fixed; ?>)</button>
      <button class="nsol-tab" data-filter="dismissed"><?php esc_html_e('Dismissed', 'nsol-seo'); ?> (<?php echo $dismissed; ?>)</button>
    </div>

    <?php if (empty($suggestions)): ?>
      <div class="nsol-empty">
        <div class="nsol-empty-icon">&#10004;&#65039;</div>
        <h3><?php esc_html_e('No suggestions yet', 'nsol-seo'); ?></h3>
        <p><?php esc_html_e('Run a full SEO audit to discover opportunities.', 'nsol-seo'); ?></p>
        <?php if (NSOL_SEO_Roles::can_edit()): ?>
          <button class="nsol-btn nsol-btn-primary nsol-run-audit-btn"><span>&#9889;</span> <?php esc_html_e('Run Full SEO Audit', 'nsol-seo'); ?></button>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="nsol-suggestion-list">
        <?php foreach ($suggestions as $s): ?>
          <div class="nsol-suggestion-item nsol-priority-<?php echo esc_attr($s['priority']); ?>" data-priority="<?php echo esc_attr($s['priority']); ?>" data-status="<?php echo esc_attr($s['status']); ?>">
            <div class="nsol-suggestion-icon">&#128161;</div>
            <div class="nsol-suggestion-content">
              <div class="nsol-suggestion-title">
                <?php echo esc_html($s['title']); ?>
                <?php if ($s['ai_generated']): ?><span class="nsol-ai-badge">AI</span><?php endif; ?>
              </div>
              <div class="nsol-suggestion-desc"><?php echo esc_html($s['description']); ?></div>
              <div class="nsol-suggestion-meta">
                <span class="nsol-type-badge type-<?php echo esc_attr($s['type']); ?>"><?php echo esc_html(NSOL_SEO_Helpers::get_type_label($s['type'])); ?></span>
                <span class="nsol-priority-badge priority-<?php echo esc_attr($s['priority']); ?>"><?php echo esc_html(ucfirst($s['priority'])); ?></span>
                <?php if ($s['status'] === 'fixed'): ?><span style="color:var(--nsol-success);font-weight:600;">&#10003; <?php esc_html_e('Fixed', 'nsol-seo'); ?></span>
                <?php elseif ($s['status'] === 'dismissed'): ?><span style="color:var(--nsol-text-light);">&#10005; <?php esc_html_e('Dismissed', 'nsol-seo'); ?></span><?php endif; ?>
                <?php if (!empty($s['current_value'])): ?><span><strong><?php esc_html_e('Current:', 'nsol-seo'); ?></strong> <?php echo esc_html(NSOL_SEO_Helpers::truncate($s['current_value'], 50)); ?></span><?php endif; ?>
                <?php if (!empty($s['suggested_value']) && $s['status'] === 'pending'): ?><span><strong><?php esc_html_e('Suggestion:', 'nsol-seo'); ?></strong> <?php echo esc_html(NSOL_SEO_Helpers::truncate($s['suggested_value'], 60)); ?></span><?php endif; ?>
              </div>
              <?php if (!empty($s['fix_instructions']) && $s['status'] === 'pending'): ?>
                <div style="margin-top:8px;padding:10px;background:var(--nsol-card);border-radius:6px;font-size:12px;border:1px solid var(--nsol-border-light);">
                  <strong style="color:var(--nsol-primary);"><?php esc_html_e('How to fix:', 'nsol-seo'); ?></strong> <?php echo esc_html($s['fix_instructions']); ?>
                </div>
              <?php endif; ?>
            </div>
            <?php if ($s['status'] === 'pending' && NSOL_SEO_Roles::can_apply_fixes()): ?>
              <div class="nsol-suggestion-actions">
                <?php if ($s['auto_fixable']): ?>
                  <button class="nsol-btn nsol-btn-warning nsol-btn-sm nsol-auto-fix-btn" data-id="<?php echo intval($s['id']); ?>">&#9889; <?php esc_html_e('Auto-Fix', 'nsol-seo'); ?></button>
                <?php endif; ?>
                <button class="nsol-btn nsol-btn-success nsol-btn-sm nsol-fix-btn" data-id="<?php echo intval($s['id']); ?>">&#10003; <?php esc_html_e('Fixed', 'nsol-seo'); ?></button>
                <button class="nsol-btn nsol-btn-outline nsol-btn-sm nsol-dismiss-btn" data-id="<?php echo intval($s['id']); ?>">&#10005; <?php esc_html_e('Dismiss', 'nsol-seo'); ?></button>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

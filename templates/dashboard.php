<div class="wrap nsol-wrap">
  <div class="nsol-header">
    <div class="nsol-header-left">
      <h1>
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#6C5CE7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
        <?php esc_html_e('SEO Dashboard', 'nsol-seo'); ?>
      </h1>
      <p class="nsol-subtitle"><?php esc_html_e('Monitor your SEO health, track improvements, and outperform competitors.', 'nsol-seo'); ?></p>
    </div>
    <div class="nsol-header-actions">
      <?php if (NSOL_SEO_Roles::can_edit()): ?>
        <button id="nsol-run-audit" class="nsol-btn nsol-btn-primary"><span>&#9889;</span> <?php esc_html_e('Run Full SEO Audit', 'nsol-seo'); ?></button>
      <?php endif; ?>
      <a href="<?php echo admin_url('admin.php?page=nsol-seo-competitors'); ?>" class="nsol-btn nsol-btn-outline"><span>&#128269;</span> <?php esc_html_e('Analyze Competitor', 'nsol-seo'); ?></a>
      <a href="<?php echo admin_url('admin.php?page=nsol-seo-reports'); ?>" class="nsol-btn nsol-btn-outline"><span>&#128196;</span> <?php esc_html_e('Reports', 'nsol-seo'); ?></a>
    </div>
  </div>

  <div id="nsol-alert-container"></div>

  <?php if ($alert_count > 0): ?>
    <div class="nsol-alert nsol-alert-warning">
      <span>&#9888;</span>
      <?php echo sprintf(__('%d active alert(s). <a href="%s">View Alerts</a>', 'nsol-seo'), $alert_count, admin_url('admin.php?page=nsol-seo-audit')); ?>
    </div>
  <?php endif; ?>

  <?php if (!$scores['seo_score'] && $suggestion_count === 0): ?>
    <div class="nsol-alert nsol-alert-info">
      <span>&#9432;</span>
      <?php esc_html_e('Run your first SEO audit to get a complete analysis of your site.', 'nsol-seo'); ?>
      <?php if (NSOL_SEO_Roles::can_edit()): ?>
        <button class="nsol-btn nsol-btn-primary nsol-btn-sm nsol-run-audit-btn" style="margin-left:8px;"><?php esc_html_e('Run Audit Now', 'nsol-seo'); ?></button>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="nsol-grid nsol-grid-4">
    <div class="nsol-card nsol-stat nsol-stat-overall">
      <div class="nsol-stat-icon">&#9733;</div>
      <div class="nsol-stat-label"><?php esc_html_e('Overall SEO Score', 'nsol-seo'); ?></div>
      <div class="nsol-stat-value"><?php echo intval($scores['seo_score']); ?></div>
      <div class="nsol-stat-sub"><?php echo $scores['seo_score'] >= 80 ? __('Excellent', 'nsol-seo') : ($scores['seo_score'] >= 60 ? __('Good', 'nsol-seo') : ($scores['seo_score'] >= 40 ? __('Fair', 'nsol-seo') : __('Needs Work', 'nsol-seo'))); ?></div>
    </div>
    <div class="nsol-card nsol-stat nsol-stat-critical">
      <div class="nsol-stat-icon">&#9888;</div>
      <div class="nsol-stat-label"><?php esc_html_e('Critical Issues', 'nsol-seo'); ?></div>
      <div class="nsol-stat-value"><?php echo intval($stats['critical']); ?></div>
      <div class="nsol-stat-sub"><?php esc_html_e('Require immediate attention', 'nsol-seo'); ?></div>
    </div>
    <div class="nsol-card nsol-stat nsol-stat-warning">
      <div class="nsol-stat-icon">&#9888;</div>
      <div class="nsol-stat-label"><?php esc_html_e('Warnings', 'nsol-seo'); ?></div>
      <div class="nsol-stat-value"><?php echo intval($stats['high'] + $stats['medium']); ?></div>
      <div class="nsol-stat-sub"><?php esc_html_e('High & Medium priority', 'nsol-seo'); ?></div>
    </div>
    <div class="nsol-card nsol-stat nsol-stat-comp">
      <div class="nsol-stat-icon">&#128200;</div>
      <div class="nsol-stat-label"><?php esc_html_e('Competitors Tracked', 'nsol-seo'); ?></div>
      <div class="nsol-stat-value"><?php echo intval($competitor_count); ?></div>
      <div class="nsol-stat-sub"><a href="<?php echo admin_url('admin.php?page=nsol-seo-competitors'); ?>"><?php esc_html_e('Manage competitors', 'nsol-seo'); ?></a></div>
    </div>
  </div>

  <div class="nsol-score-overview">
    <div class="nsol-card nsol-score-ring">
      <canvas id="nsol-score-chart" width="180" height="180"></canvas>
      <div id="nsol-scores-data" style="display:none;" data-scores='<?php echo json_encode($scores); ?>'></div>
      <h3><?php esc_html_e('SEO Health', 'nsol-seo'); ?></h3>
      <p><?php esc_html_e('Based on meta, readability, performance, mobile, technical & keywords.', 'nsol-seo'); ?></p>
    </div>
    <div class="nsol-score-details">
      <?php $score_items = [
        ['label' => __('SEO', 'nsol-seo'), 'key' => 'seo_score'],
        ['label' => __('Readability', 'nsol-seo'), 'key' => 'readability_score'],
        ['label' => __('Performance', 'nsol-seo'), 'key' => 'performance_score'],
        ['label' => __('Mobile', 'nsol-seo'), 'key' => 'mobile_score'],
        ['label' => __('Technical', 'nsol-seo'), 'key' => 'technical_score'],
        ['label' => __('Keywords', 'nsol-seo'), 'key' => 'keyword_score'],
      ]; ?>
      <?php foreach ($score_items as $item): $val = isset($scores[$item['key']]) ? intval($scores[$item['key']]) : 0; ?>
        <div class="nsol-score-item">
          <div class="nsol-score-value <?php echo NSOL_SEO_Helpers::get_score_class($val); ?>"><?php echo $val; ?></div>
          <div class="nsol-score-label"><?php echo esc_html($item['label']); ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="nsol-row">
    <div class="nsol-col">
      <div class="nsol-card">
        <div class="nsol-card-header">
          <div>
            <h3 class="nsol-card-title"><?php esc_html_e('Issues Breakdown', 'nsol-seo'); ?></h3>
            <p class="nsol-card-desc"><?php esc_html_e('By priority level', 'nsol-seo'); ?></p>
          </div>
        </div>
        <?php $total_issues = array_sum($stats); if ($total_issues > 0): ?>
          <div class="nsol-priority-bar">
            <?php foreach (['critical', 'high', 'medium', 'low'] as $l): $pct = ($stats[$l] / $total_issues) * 100; ?>
              <?php if ($stats[$l] > 0): ?><div class="nsol-bar-<?php echo $l; ?>" style="width:<?php echo $pct; ?>%"></div><?php endif; ?>
            <?php endforeach; ?>
          </div>
          <div class="nsol-legend">
            <span><span class="nsol-dot" style="background:var(--nsol-danger);"></span> <?php echo sprintf(__('Critical (%d)', 'nsol-seo'), $stats['critical']); ?></span>
            <span><span class="nsol-dot" style="background:#E17055;"></span> <?php echo sprintf(__('High (%d)', 'nsol-seo'), $stats['high']); ?></span>
            <span><span class="nsol-dot" style="background:var(--nsol-warning);"></span> <?php echo sprintf(__('Medium (%d)', 'nsol-seo'), $stats['medium']); ?></span>
            <span><span class="nsol-dot" style="background:var(--nsol-info);"></span> <?php echo sprintf(__('Low (%d)', 'nsol-seo'), $stats['low']); ?></span>
          </div>
        <?php else: ?>
          <p class="nsol-text-muted"><?php esc_html_e('No issues detected. Run an audit to check.', 'nsol-seo'); ?></p>
        <?php endif; ?>
      </div>
    </div>
    <div class="nsol-col">
      <div class="nsol-card">
        <div class="nsol-card-header">
          <div>
            <h3 class="nsol-card-title"><?php esc_html_e('Progress', 'nsol-seo'); ?></h3>
            <p class="nsol-card-desc"><?php esc_html_e('Issues fixed vs pending', 'nsol-seo'); ?></p>
          </div>
        </div>
        <?php if ($progress['total'] > 0): ?>
          <div class="nsol-progress">
            <div class="nsol-progress-bar"><div class="nsol-progress-fill" style="width:<?php echo $progress['percent']; ?>%"></div></div>
            <span class="nsol-progress-text"><?php echo $progress['percent']; ?>%</span>
          </div>
          <p class="nsol-text-muted nsol-text-sm nsol-mt-2"><?php echo sprintf(__('%d of %d issues fixed', 'nsol-seo'), $progress['fixed'], $progress['total']); ?></p>
        <?php else: ?>
          <p class="nsol-text-muted"><?php esc_html_e('No data yet. Run an audit.', 'nsol-seo'); ?></p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="nsol-section">
    <div class="nsol-card-header">
      <div>
        <h2><?php esc_html_e('Top SEO Suggestions', 'nsol-seo'); ?></h2>
        <p class="nsol-section-desc"><?php esc_html_e('Actionable recommendations to improve your rankings.', 'nsol-seo'); ?></p>
      </div>
      <?php if ($suggestion_count > 0 && NSOL_SEO_Roles::can_edit()): ?>
        <button id="nsol-clear-suggestions" class="nsol-btn nsol-btn-danger nsol-btn-sm"><?php esc_html_e('Clear All', 'nsol-seo'); ?></button>
      <?php endif; ?>
    </div>
    <?php if ($suggestion_count === 0): ?>
      <div class="nsol-empty">
        <div class="nsol-empty-icon">&#10004;&#65039;</div>
        <h3><?php esc_html_e('No issues found!', 'nsol-seo'); ?></h3>
        <p><?php esc_html_e('Your site looks great. Run a full audit for a comprehensive analysis.', 'nsol-seo'); ?></p>
        <?php if (NSOL_SEO_Roles::can_edit()): ?>
          <button class="nsol-btn nsol-btn-primary nsol-run-audit-btn"><span>&#9889;</span> <?php esc_html_e('Run Full SEO Audit', 'nsol-seo'); ?></button>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="nsol-tabs">
        <button class="nsol-tab active" data-filter="all"><?php esc_html_e('All', 'nsol-seo'); ?> (<?php echo $suggestion_count; ?>)</button>
        <?php foreach (['critical', 'high', 'medium', 'low'] as $l): if ($stats[$l] > 0): ?>
          <button class="nsol-tab" data-filter="<?php echo $l; ?>"><?php echo esc_html(ucfirst($l)); ?> (<?php echo $stats[$l]; ?>)</button>
        <?php endif; endforeach; ?>
      </div>
      <div class="nsol-suggestion-list">
        <?php foreach (array_slice($suggestions, 0, 15) as $s): ?>
          <div class="nsol-suggestion-item nsol-priority-<?php echo esc_attr($s['priority']); ?>" data-priority="<?php echo esc_attr($s['priority']); ?>" data-status="<?php echo esc_attr($s['status']); ?>">
            <div class="nsol-suggestion-icon">&#128161;</div>
            <div class="nsol-suggestion-content">
              <div class="nsol-suggestion-title"><?php echo esc_html($s['title']); ?></div>
              <div class="nsol-suggestion-desc"><?php echo esc_html($s['description']); ?></div>
              <div class="nsol-suggestion-meta">
                <span class="nsol-type-badge type-<?php echo esc_attr($s['type']); ?>"><?php echo esc_html(NSOL_SEO_Helpers::get_type_label($s['type'])); ?></span>
                <span class="nsol-priority-badge priority-<?php echo esc_attr($s['priority']); ?>"><?php echo esc_html(ucfirst($s['priority'])); ?></span>
                <?php if (!empty($s['current_value'])): ?><span><strong><?php esc_html_e('Current:', 'nsol-seo'); ?></strong> <?php echo esc_html(NSOL_SEO_Helpers::truncate($s['current_value'], 50)); ?></span><?php endif; ?>
              </div>
            </div>
            <div class="nsol-suggestion-actions">
              <?php if (NSOL_SEO_Roles::can_apply_fixes()): ?>
                <?php if ($s['auto_fixable']): ?>
                  <button class="nsol-btn nsol-btn-warning nsol-btn-sm nsol-auto-fix-btn" data-id="<?php echo intval($s['id']); ?>">&#9889; <?php esc_html_e('Auto-Fix', 'nsol-seo'); ?></button>
                <?php endif; ?>
                <button class="nsol-btn nsol-btn-success nsol-btn-sm nsol-fix-btn" data-id="<?php echo intval($s['id']); ?>">&#10003; <?php esc_html_e('Fixed', 'nsol-seo'); ?></button>
                <button class="nsol-btn nsol-btn-outline nsol-btn-sm nsol-dismiss-btn" data-id="<?php echo intval($s['id']); ?>">&#10005; <?php esc_html_e('Dismiss', 'nsol-seo'); ?></button>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if ($suggestion_count > 15): ?>
        <div class="nsol-text-center nsol-mt-4"><a href="<?php echo admin_url('admin.php?page=nsol-seo-audit'); ?>" class="nsol-btn nsol-btn-outline"><?php echo sprintf(__('View all %d suggestions', 'nsol-seo'), $suggestion_count); ?> &rarr;</a></div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

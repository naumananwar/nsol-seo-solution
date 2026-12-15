<div class="wrap nsol-wrap">
  <div class="nsol-header">
    <div class="nsol-header-left">
      <h1>
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#6C5CE7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
        <?php esc_html_e('Reports & Export', 'nsol-seo'); ?>
      </h1>
      <p class="nsol-subtitle"><?php esc_html_e('Export comprehensive SEO reports in PDF or CSV format.', 'nsol-seo'); ?></p>
    </div>
    <div class="nsol-header-actions">
      <a href="<?php echo admin_url('admin.php?page=nsol-seo'); ?>" class="nsol-btn nsol-btn-outline">&larr; <?php esc_html_e('Dashboard', 'nsol-seo'); ?></a>
    </div>
  </div>

  <div class="nsol-row">
    <div class="nsol-col">
      <div class="nsol-section">
        <h2><?php esc_html_e('Export Audit Report', 'nsol-seo'); ?></h2>
        <p class="nsol-section-desc"><?php esc_html_e('Export all SEO suggestions and scores as a printable report.', 'nsol-seo'); ?></p>
        <div class="nsol-flex nsol-gap-3">
          <?php if (NSOL_SEO_Roles::can_export()): ?>
            <a href="<?php echo admin_url('admin-ajax.php?action=nsol_seo_export_csv&export_type=audit&nonce=' . wp_create_nonce('nsol_seo_nonce')); ?>" class="nsol-btn nsol-btn-outline">&#128196; <?php esc_html_e('Export CSV', 'nsol-seo'); ?></a>
            <button class="nsol-btn nsol-btn-primary nsol-export-pdf" data-type="audit">&#128196; <?php esc_html_e('Export PDF', 'nsol-seo'); ?></button>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="nsol-col">
      <div class="nsol-section">
        <h2><?php esc_html_e('Export Competitors', 'nsol-seo'); ?></h2>
        <p class="nsol-section-desc"><?php esc_html_e('Export competitor analysis data to CSV.', 'nsol-seo'); ?></p>
        <?php if (NSOL_SEO_Roles::can_export()): ?>
          <a href="<?php echo admin_url('admin-ajax.php?action=nsol_seo_export_csv&export_type=competitors&nonce=' . wp_create_nonce('nsol_seo_nonce')); ?>" class="nsol-btn nsol-btn-outline">&#128196; <?php esc_html_e('Export Competitors CSV', 'nsol-seo'); ?></a>
        <?php endif; ?>
      </div>
    </div>
    <div class="nsol-col">
      <div class="nsol-section">
        <h2><?php esc_html_e('Export Keywords', 'nsol-seo'); ?></h2>
        <p class="nsol-section-desc"><?php esc_html_e('Export keyword research data to CSV.', 'nsol-seo'); ?></p>
        <?php if (NSOL_SEO_Roles::can_export()): ?>
          <a href="<?php echo admin_url('admin-ajax.php?action=nsol_seo_export_csv&export_type=keywords&nonce=' . wp_create_nonce('nsol_seo_nonce')); ?>" class="nsol-btn nsol-btn-outline">&#128196; <?php esc_html_e('Export Keywords CSV', 'nsol-seo'); ?></a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($reports): ?>
    <div class="nsol-section">
      <h2><?php esc_html_e('Saved Reports', 'nsol-seo'); ?></h2>
      <p class="nsol-section-desc"><?php echo sprintf(__('%d previously generated reports.', 'nsol-seo'), count($reports)); ?></p>
      <div class="nsol-table-wrap">
        <table class="nsol-table">
          <thead><tr><th><?php esc_html_e('Title', 'nsol-seo'); ?></th><th><?php esc_html_e('Type', 'nsol-seo'); ?></th><th><?php esc_html_e('Format', 'nsol-seo'); ?></th><th><?php esc_html_e('Generated', 'nsol-seo'); ?></th><th><?php esc_html_e('Actions', 'nsol-seo'); ?></th></tr></thead>
          <tbody>
            <?php foreach ($reports as $r): ?>
              <tr>
                <td><?php echo esc_html($r['title']); ?></td>
                <td><span class="nsol-type-badge type-<?php echo esc_attr($r['type']); ?>"><?php echo esc_html(ucfirst($r['type'])); ?></span></td>
                <td><?php echo strtoupper(esc_html($r['format'])); ?></td>
                <td><?php echo esc_html(NSOL_SEO_Helpers::format_timestamp($r['generated_at'])); ?></td>
                <td>
                  <?php if (!empty($r['file_path']) && file_exists($r['file_path'])): ?>
                    <a href="<?php echo str_replace(ABSPATH, home_url('/'), $r['file_path']); ?>" class="nsol-btn nsol-btn-outline nsol-btn-xs" target="_blank">&#128065; <?php esc_html_e('View', 'nsol-seo'); ?></a>
                  <?php endif; ?>
                  <?php if (NSOL_SEO_Roles::can_delete()): ?>
                    <button class="nsol-btn nsol-btn-danger nsol-btn-xs nsol-delete-report" data-id="<?php echo intval($r['id']); ?>">&#128465;</button>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

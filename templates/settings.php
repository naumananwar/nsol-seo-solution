<div class="wrap nsol-wrap">
  <div class="nsol-header">
    <div class="nsol-header-left">
      <h1>
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#6C5CE7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-4 0v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06A1.65 1.65 0 004.68 15a1.65 1.65 0 00-1.51-1H3a2 2 0 010-4h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06A1.65 1.65 0 009 4.68a1.65 1.65 0 001-1.51V3a2 2 0 014 0v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06A1.65 1.65 0 0019.4 9a1.65 1.65 0 001.51 1H21a2 2 0 010 4h-.09a1.65 1.65 0 00-1.51 1z"/></svg>
        <?php esc_html_e('Settings', 'nsol-seo'); ?>
      </h1>
      <p class="nsol-subtitle"><?php esc_html_e('Configure API keys, email notifications, and automation settings.', 'nsol-seo'); ?></p>
    </div>
    <div class="nsol-header-actions">
      <a href="<?php echo admin_url('admin.php?page=nsol-seo'); ?>" class="nsol-btn nsol-btn-outline">&larr; <?php esc_html_e('Dashboard', 'nsol-seo'); ?></a>
    </div>
  </div>

  <form id="nsol-settings-form" class="nsol-form" method="post">
    <div class="nsol-section">
      <div class="nsol-settings-section">
        <h3><?php esc_html_e('AI Integration', 'nsol-seo'); ?></h3>
        <p><?php esc_html_e('Connect your OpenAI API key for AI-powered SEO suggestions, meta generation, and competitor analysis.', 'nsol-seo'); ?></p>
        <div class="nsol-form-group">
          <label for="openai_api_key"><?php esc_html_e('OpenAI API Key', 'nsol-seo'); ?></label>
          <input type="password" name="openai_api_key" id="openai_api_key" class="nsol-input" value="<?php echo esc_attr($settings['openai_api_key'] ?? ''); ?>" placeholder="sk-..." />
          <p class="nsol-help"><?php echo sprintf(__('Get your API key from <a href="%s" target="_blank" rel="noopener">platform.openai.com</a>', 'nsol-seo'), 'https://platform.openai.com/api-keys'); ?></p>
        </div>
        <div class="nsol-row">
          <div class="nsol-col">
            <div class="nsol-form-group">
              <label for="ai_model"><?php esc_html_e('AI Model', 'nsol-seo'); ?></label>
              <select name="ai_model" id="ai_model" class="nsol-select">
                <option value="gpt-4o-mini" <?php selected($settings['ai_model'] ?? '', 'gpt-4o-mini'); ?>>GPT-4o Mini</option>
                <option value="gpt-4o" <?php selected($settings['ai_model'] ?? '', 'gpt-4o'); ?>>GPT-4o</option>
                <option value="gpt-4" <?php selected($settings['ai_model'] ?? '', 'gpt-4'); ?>>GPT-4</option>
                <option value="gpt-3.5-turbo" <?php selected($settings['ai_model'] ?? '', 'gpt-3.5-turbo'); ?>>GPT-3.5 Turbo</option>
              </select>
            </div>
          </div>
          <div class="nsol-col">
            <div class="nsol-form-group">
              <label for="ai_max_tokens"><?php esc_html_e('Max Tokens', 'nsol-seo'); ?></label>
              <input type="number" name="ai_max_tokens" id="ai_max_tokens" class="nsol-input" value="<?php echo esc_attr($settings['ai_max_tokens'] ?? 500); ?>" min="100" max="4000" />
            </div>
          </div>
          <div class="nsol-col">
            <div class="nsol-form-group">
              <label for="ai_temperature"><?php esc_html_e('Temperature (0-2)', 'nsol-seo'); ?></label>
              <input type="number" name="ai_temperature" id="ai_temperature" class="nsol-input" value="<?php echo esc_attr($settings['ai_temperature'] ?? 0.7); ?>" min="0" max="2" step="0.1" />
            </div>
          </div>
        </div>
      </div>

      <div class="nsol-settings-section">
        <h3><?php esc_html_e('Email Reports & Alerts', 'nsol-seo'); ?></h3>
        <p><?php esc_html_e('Configure automated email reports and real-time alerts.', 'nsol-seo'); ?></p>
        <div class="nsol-form-group">
          <label for="report_emails"><?php esc_html_e('Weekly Report Recipients', 'nsol-seo'); ?></label>
          <input type="text" name="report_emails" id="report_emails" class="nsol-input" value="<?php echo esc_attr($settings['report_emails'] ?? get_option('admin_email')); ?>" placeholder="admin@example.com" />
          <p class="nsol-help"><?php esc_html_e('Comma-separated email addresses.', 'nsol-seo'); ?></p>
        </div>
        <div class="nsol-form-group">
          <label for="alert_emails"><?php esc_html_e('Alert Recipients', 'nsol-seo'); ?></label>
          <input type="text" name="alert_emails" id="alert_emails" class="nsol-input" value="<?php echo esc_attr($settings['alert_emails'] ?? get_option('admin_email')); ?>" placeholder="admin@example.com" />
          <p class="nsol-help"><?php esc_html_e('Comma-separated email addresses for real-time alerts (broken links, indexing issues, etc.).', 'nsol-seo'); ?></p>
        </div>
        <label style="display:flex;align-items:center;gap:8px;margin-top:8px;">
          <input type="checkbox" name="enable_weekly_report" value="1" <?php checked(!empty($settings['enable_weekly_report'])); ?> />
          <span><?php esc_html_e('Enable weekly SEO report emails', 'nsol-seo'); ?></span>
        </label>
        <label style="display:flex;align-items:center;gap:8px;margin-top:8px;">
          <input type="checkbox" name="enable_broken_link_alerts" value="1" <?php checked(!empty($settings['enable_broken_link_alerts'])); ?> />
          <span><?php esc_html_e('Enable broken link alerts', 'nsol-seo'); ?></span>
        </label>
      </div>

      <div class="nsol-settings-section">
        <h3><?php esc_html_e('Auto-Fix', 'nsol-seo'); ?></h3>
        <p><?php esc_html_e('Allow the plugin to automatically fix simple SEO issues.', 'nsol-seo'); ?></p>
        <label style="display:flex;align-items:center;gap:8px;">
          <input type="checkbox" name="enable_auto_fix" value="1" <?php checked(!empty($settings['enable_auto_fix'])); ?> />
          <span><?php esc_html_e('Enable auto-fix for simple issues (permalinks, robots.txt, meta tags with AI)', 'nsol-seo'); ?></span>
        </label>
      </div>

      <div class="nsol-settings-section">
        <h3><?php esc_html_e('Plugin Info', 'nsol-seo'); ?></h3>
        <p class="nsol-text-muted"><?php echo sprintf(__('NSOL SEO Solution v%s | Database tables: 11 | Audit checks: 30+ | Developed by NSOL', 'nsol-seo'), NSOL_SEO_VERSION); ?></p>
      </div>

      <?php if (NSOL_SEO_Roles::can_manage_settings()): ?>
        <div style="margin-top:20px;">
          <button type="submit" class="nsol-btn nsol-btn-primary"><?php esc_html_e('Save Settings', 'nsol-seo'); ?></button>
        </div>
      <?php endif; ?>
    </div>
  </form>
</div>

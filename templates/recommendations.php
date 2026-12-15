<div class="wrap nsol-wrap">
  <div class="nsol-header">
    <div class="nsol-header-left">
      <h1>
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#6C5CE7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
        <?php esc_html_e('AI Recommendations', 'nsol-seo'); ?>
      </h1>
      <p class="nsol-subtitle"><?php esc_html_e('Leverage AI to generate SEO-optimized content, meta tags, and outlines.', 'nsol-seo'); ?></p>
    </div>
    <div class="nsol-header-actions">
      <a href="<?php echo admin_url('admin.php?page=nsol-seo'); ?>" class="nsol-btn nsol-btn-outline">&larr; <?php esc_html_e('Dashboard', 'nsol-seo'); ?></a>
    </div>
  </div>

  <?php $ai = new NSOL_SEO_AI_Integration(); $ai_avail = $ai->is_available(); ?>
  <?php if (!$ai_avail): ?>
    <div class="nsol-alert nsol-alert-info">
      <span>&#9432;</span>
      <?php echo sprintf(__('AI features require an OpenAI API key. <a href="%s">Configure in Settings</a>', 'nsol-seo'), admin_url('admin.php?page=nsol-seo-settings')); ?>
    </div>
  <?php endif; ?>

  <div class="nsol-row">
    <div class="nsol-col">
      <div class="nsol-section">
        <h2><?php esc_html_e('Generate Meta Tags', 'nsol-seo'); ?></h2>
        <p class="nsol-section-desc"><?php esc_html_e('AI-powered meta descriptions and title tags.', 'nsol-seo'); ?></p>
        <form id="nsol-ai-meta-form">
          <div class="nsol-form-group">
            <label><?php esc_html_e('Type', 'nsol-seo'); ?></label>
            <select id="nsol-ai-meta-type" class="nsol-select">
              <option value="description"><?php esc_html_e('Meta Description', 'nsol-seo'); ?></option>
              <option value="title"><?php esc_html_e('Title Tag', 'nsol-seo'); ?></option>
            </select>
          </div>
          <div class="nsol-form-group">
            <label><?php esc_html_e('Content / Context', 'nsol-seo'); ?></label>
            <textarea id="nsol-ai-content" class="nsol-textarea" placeholder="<?php esc_attr_e('Describe your page content, products, or services...', 'nsol-seo'); ?>" required></textarea>
          </div>
          <div class="nsol-form-group">
            <label><?php esc_html_e('Target Keywords (optional)', 'nsol-seo'); ?></label>
            <input type="text" id="nsol-ai-keywords" class="nsol-input" placeholder="<?php esc_attr_e('keyword1, keyword2, keyword3', 'nsol-seo'); ?>" />
          </div>
          <button type="submit" class="nsol-btn nsol-btn-ai" <?php echo $ai_avail ? '' : 'disabled'; ?>>&#129302; <?php esc_html_e('Generate', 'nsol-seo'); ?></button>
        </form>
        <textarea id="nsol-ai-result" class="nsol-textarea nsol-mt-4" style="display:none;" placeholder="<?php esc_attr_e('AI output will appear here...', 'nsol-seo'); ?>" rows="4"></textarea>
      </div>
    </div>
    <div class="nsol-col">
      <div class="nsol-section">
        <h2><?php esc_html_e('Blog Outline Generator', 'nsol-seo'); ?></h2>
        <p class="nsol-section-desc"><?php esc_html_e('Create SEO-optimized blog outlines with AI.', 'nsol-seo'); ?></p>
        <form id="nsol-ai-outline-form">
          <div class="nsol-form-group">
            <label><?php esc_html_e('Blog Topic', 'nsol-seo'); ?></label>
            <input type="text" id="nsol-outline-topic" class="nsol-input" placeholder="<?php esc_attr_e('e.g., Benefits of Local SEO', 'nsol-seo'); ?>" required />
          </div>
          <div class="nsol-form-group">
            <label><?php esc_html_e('Target Keywords (optional)', 'nsol-seo'); ?></label>
            <input type="text" id="nsol-outline-keywords" class="nsol-input" placeholder="<?php esc_attr_e('keyword1, keyword2', 'nsol-seo'); ?>" />
          </div>
          <button type="submit" class="nsol-btn nsol-btn-ai" <?php echo $ai_avail ? '' : 'disabled'; ?>>&#129302; <?php esc_html_e('Generate Outline', 'nsol-seo'); ?></button>
        </form>
        <textarea id="nsol-outline-result" class="nsol-textarea nsol-mt-4" style="display:none;" placeholder="<?php esc_attr_e('AI-generated outline will appear here...', 'nsol-seo'); ?>" rows="8"></textarea>
      </div>
    </div>
  </div>

  <div class="nsol-section">
    <div class="nsol-card-header">
      <div>
        <h2><?php esc_html_e('Competitor AI Insights', 'nsol-seo'); ?></h2>
        <p class="nsol-section-desc"><?php esc_html_e('Get AI-powered strategic analysis of your competitors.', 'nsol-seo'); ?></p>
      </div>
    </div>
    <?php
      $analyzer = new NSOL_SEO_Competitor_Analyzer();
      $competitors = $analyzer->get_competitors();
    ?>
    <?php if ($competitors && $ai_avail): ?>
      <form id="nsol-ai-insights-form" class="nsol-form">
        <div class="nsol-form-group">
          <label><?php esc_html_e('Select a competitor', 'nsol-seo'); ?></label>
          <select id="nsol-insight-competitor" class="nsol-select">
            <?php foreach ($competitors as $c): ?>
              <option value="<?php echo intval($c['id']); ?>"><?php echo esc_html($c['domain']); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="nsol-btn nsol-btn-ai">&#129302; <?php esc_html_e('Get AI Insights', 'nsol-seo'); ?></button>
      </form>
      <div id="nsol-insights-result" class="nsol-mt-4" style="display:none;padding:16px;background:var(--nsol-bg);border-radius:8px;line-height:1.7;font-size:14px;"></div>
    <?php else: ?>
      <p class="nsol-text-muted"><?php esc_html_e('Analyze competitors first and configure your OpenAI API key to use this feature.', 'nsol-seo'); ?></p>
    <?php endif; ?>
  </div>
</div>
<script>
jQuery(function($){
  $('#nsol-ai-insights-form').on('submit', function(e){
    e.preventDefault(); var b=$(this).find('.nsol-btn');
    b.prop('disabled',true).text('<?php esc_js(__('Analyzing...', 'nsol-seo')); ?>');
    $.post(nsolSeo.ajaxUrl, {action:'nsol_seo_ai_competitor_insights', nonce:nsolSeo.nonce, competitor_id:$('#nsol-insight-competitor').val()})
      .done(function(r){ if(r.success){ $('#nsol-insights-result').html(r.data.insights).show() }else{ alert(r.data.message) } })
      .fail(function(){ alert('<?php esc_js(__('Error', 'nsol-seo')); ?>') })
      .always(function(){ b.prop('disabled',false).text('&#129302; Get AI Insights') });
  });
});
</script>

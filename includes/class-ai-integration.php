<?php
defined('ABSPATH') || exit;

class NSOL_SEO_AI_Integration
{
    private $api_key;
    private $model;
    private $max_tokens;
    private $temperature;

    public function __construct()
    {
        $settings = get_option('nsol_seo_settings', []);
        $this->api_key     = isset($settings['openai_api_key']) ? $settings['openai_api_key'] : '';
        $this->model       = isset($settings['ai_model']) ? $settings['ai_model'] : 'gpt-4o-mini';
        $this->max_tokens  = isset($settings['ai_max_tokens']) ? (int) $settings['ai_max_tokens'] : 500;
        $this->temperature = isset($settings['ai_temperature']) ? (float) $settings['ai_temperature'] : 0.7;
    }

    public function is_available()
    {
        return !empty($this->api_key);
    }

    public function generate_meta_description($content, $keywords = '', $max_length = 160)
    {
        $prompt = "Generate an SEO meta description for the following content. " .
            "Keep it under {$max_length} characters, compelling, and include target keywords if relevant.\n\n" .
            "Keywords: {$keywords}\n\nContent:\n{$content}";
        return $this->call_api($prompt);
    }

    public function generate_title($content, $keywords = '', $max_length = 60)
    {
        $prompt = "Generate an SEO-optimized page title for the following content. " .
            "Keep it under {$max_length} characters, include primary keywords near the beginning.\n\n" .
            "Keywords: {$keywords}\n\nContent:\n{$content}";
        return $this->call_api($prompt);
    }

    public function generate_alt_text($image_context, $keywords = '')
    {
        $prompt = "Generate descriptive, SEO-friendly alt text for an image. " .
            "Keep it concise (under 125 characters) and include relevant keywords naturally.\n\n" .
            "Image context: {$image_context}\n\nKeywords: {$keywords}";
        return $this->call_api($prompt);
    }

    public function generate_blog_outline($topic, $keywords = '', $tone = 'professional')
    {
        $prompt = "Create a detailed blog post outline for the topic below. " .
            "Include H2 and H3 headings, key points to cover, and naturally incorporate target keywords. " .
            "Tone: {$tone}\n\nTopic: {$topic}\n\nKeywords: {$keywords}";
        return $this->call_api($prompt, 1000);
    }

    public function generate_keyword_clusters($seed_keyword, $count = 10)
    {
        $prompt = "Generate {$count} semantically related keyword clusters for '{$seed_keyword}'. " .
            "Group them by search intent (informational, navigational, transactional). " .
            "For each keyword, suggest why it matters for SEO.";
        return $this->call_api($prompt, 1500);
    }

    public function analyze_competitor_strategy($our_data, $competitor_data)
    {
        $prompt = "Compare our website SEO data with a competitor's and provide strategic insights:\n\n" .
            "Our Site:\n" . wp_json_encode($our_data, JSON_PRETTY_PRINT) . "\n\n" .
            "Competitor:\n" . wp_json_encode($competitor_data, JSON_PRETTY_PRINT) . "\n\n" .
            "Analyze: 1) What is the competitor doing better? 2) What gaps exist in our strategy? " .
            "3) Top 3 actionable recommendations to outperform them. " .
            "Use plain language suitable for a non-technical business owner.";
        return $this->call_api($prompt, 1000);
    }

    public function suggest_content_improvements($content, $keywords = '')
    {
        $prompt = "Analyze the following content for SEO improvements:\n\n" .
            "Content:\n{$content}\n\nKeywords: {$keywords}\n\n" .
            "Suggest: 1) Readability improvements 2) Missing semantic keywords " .
            "3) Content structure optimization 4) Internal linking opportunities " .
            "5) Recommended word count";
        return $this->call_api($prompt, 1000);
    }

    public function generate_faq_schema($topic, $count = 5)
    {
        $prompt = "Generate {$count} frequently asked questions and answers about '{$topic}' " .
            "suitable for FAQ schema markup (JSON-LD). Make each answer concise and informative.";
        return $this->call_api($prompt, 1000);
    }

    public function explain_technical_seo($issue, $audience = 'beginner')
    {
        $prompt = "Explain the following technical SEO issue in plain, {$audience}-friendly language:\n\n" .
            "Issue: {$issue}\n\n" .
            "Include: 1) What this means 2) Why it matters for SEO 3) Step-by-step how to fix it.";
        return $this->call_api($prompt, 800);
    }

    private function call_api($prompt, $max_tokens = null)
    {
        if (!$this->is_available()) {
            return '';
        }

        $max_tokens = $max_tokens ?: $this->max_tokens;

        $body = wp_json_encode([
            'model'       => $this->model,
            'messages'    => [
                ['role' => 'system', 'content' => 'You are an expert SEO consultant. Provide concise, actionable advice.'],
                ['role' => 'user', 'content' => $prompt],
            ],
            'max_tokens'  => $max_tokens,
            'temperature' => $this->temperature,
        ]);

        $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
            'headers' => [
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $this->api_key,
            ],
            'body'    => $body,
            'timeout' => 60,
        ]);

        if (is_wp_error($response)) {
            $this->log_error('API request failed: ' . $response->get_error_message());
            return '';
        }

        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if ($code !== 200) {
            $error = isset($data['error']['message']) ? $data['error']['message'] : 'Unknown error';
            $this->log_error("API returned {$code}: {$error}");
            return '';
        }

        if (isset($data['choices'][0]['message']['content'])) {
            return trim($data['choices'][0]['message']['content']);
        }

        return '';
    }

    private function log_error($message)
    {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('NSOL SEO AI: ' . $message);
        }
    }
}

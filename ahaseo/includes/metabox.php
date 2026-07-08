<?php
class AHA_SEO_Metabox {
    private static $instance = null;

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post', [$this, 'save_meta'], 10, 2);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('wp_ajax_ahaseo_analyze', [$this, 'ajax_analyze_content']);
    }

    public function add_meta_boxes() {
        $post_types = get_option('ahaseo_post_types', ['post', 'page']);
        foreach ($post_types as $post_type) {
            add_meta_box(
                'ahaseo_metabox',
                __('AHASEO', 'ahaseo'),
                [$this, 'render_metabox'],
                $post_type,
                'normal',
                'high'
            );
        }
    }

    public function enqueue_assets($hook) {
        if (!in_array($hook, ['post.php', 'post-new.php'])) return;

        wp_enqueue_style('ahaseo-metabox', AHASEO_PLUGIN_URL . 'admin/css/metabox.css', [], AHASEO_VERSION);
        wp_enqueue_script('ahaseo-metabox', AHASEO_PLUGIN_URL . 'admin/js/metabox.js', ['jquery'], AHASEO_VERSION, true);
        wp_localize_script('ahaseo-metabox', 'ahaSEO', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ahaseo_nonce')
        ]);
    }

    public function render_metabox($post) {
        wp_nonce_field('ahaseo_metabox_nonce', 'ahaseo_nonce');

        $title = get_post_meta($post->ID, '_ahaseo_title', true);
        $description = get_post_meta($post->ID, '_ahaseo_description', true);
        $keywords = get_post_meta($post->ID, '_ahaseo_keywords', true);
        $focus_keywords = get_post_meta($post->ID, '_ahaseo_focus_keywords', true);
        $noindex = get_post_meta($post->ID, '_ahaseo_noindex', true);
        $nofollow = get_post_meta($post->ID, '_ahaseo_nofollow', true);
        $canonical = get_post_meta($post->ID, '_ahaseo_canonical', true);
        $schema_type = get_post_meta($post->ID, '_ahaseo_schema_type', true) ?: 'Article';
        $og_title = get_post_meta($post->ID, '_ahaseo_og_title', true);
        $og_description = get_post_meta($post->ID, '_ahaseo_og_description', true);
        $og_image = get_post_meta($post->ID, '_ahaseo_og_image', true);

        $score = $this->calculate_seo_score($post);
        $score_color = $score >= 80 ? 'green' : ($score >= 50 ? 'orange' : 'red');

        ?>
        <div class="ahaseo-metabox">
            <!-- SEO Score Circle -->
            <div class="ahaseo-score-wrapper">
                <div class="ahaseo-score-circle ahaseo-score-<?php echo esc_attr($score_color); ?>">
                    <span class="ahaseo-score-number"><?php echo intval($score); ?></span>
                    <span class="ahaseo-score-label">/100</span>
                </div>
                <div class="ahaseo-score-text">
                    <h3><?php _e('SEO Score', 'ahaseo'); ?></h3>
                    <p><?php echo $score >= 80 ? __('Excellent! Your content is well optimized.', 'ahaseo') : ($score >= 50 ? __('Good, but there's room for improvement.', 'ahaseo') : __('Needs improvement. Check the recommendations below.', 'ahaseo')); ?></p>
                </div>
            </div>

            <!-- Tabs -->
            <div class="ahaseo-tabs">
                <button type="button" class="ahaseo-tab active" data-tab="general"><?php _e('General', 'ahaseo'); ?></button>
                <button type="button" class="ahaseo-tab" data-tab="advanced"><?php _e('Advanced', 'ahaseo'); ?></button>
                <button type="button" class="ahaseo-tab" data-tab="social"><?php _e('Social', 'ahaseo'); ?></button>
                <button type="button" class="ahaseo-tab" data-tab="schema"><?php _e('Schema', 'ahaseo'); ?></button>
                <button type="button" class="ahaseo-tab" data-tab="analysis"><?php _e('Analysis', 'ahaseo'); ?></button>
            </div>

            <!-- General Tab -->
            <div class="ahaseo-tab-content active" data-tab="general">
                <div class="ahaseo-field">
                    <label for="ahaseo_title"><?php _e('SEO Title', 'ahaseo'); ?></label>
                    <input type="text" id="ahaseo_title" name="ahaseo_title" value="<?php echo esc_attr($title); ?>" class="widefat" placeholder="<?php echo esc_attr($post->post_title); ?>">
                    <div class="ahaseo-char-count">
                        <span id="title-char-count"><?php echo strlen($title); ?></span>/60 <?php _e('chars', 'ahaseo'); ?>
                    </div>
                    <p class="description"><?php _e('Recommended: 50-60 characters', 'ahaseo'); ?></p>
                </div>

                <div class="ahaseo-field">
                    <label for="ahaseo_description"><?php _e('Meta Description', 'ahaseo'); ?></label>
                    <textarea id="ahaseo_description" name="ahaseo_description" class="widefat" rows="3" placeholder="<?php _e('Enter a compelling description...', 'ahaseo'); ?>"><?php echo esc_textarea($description); ?></textarea>
                    <div class="ahaseo-char-count">
                        <span id="desc-char-count"><?php echo strlen($description); ?></span>/160 <?php _e('chars', 'ahaseo'); ?>
                    </div>
                    <p class="description"><?php _e('Recommended: 150-160 characters', 'ahaseo'); ?></p>
                </div>

                <div class="ahaseo-field">
                    <label for="ahaseo_focus_keywords"><?php _e('Focus Keywords', 'ahaseo'); ?></label>
                    <input type="text" id="ahaseo_focus_keywords" name="ahaseo_focus_keywords" value="<?php echo esc_attr($focus_keywords); ?>" class="widefat" placeholder="keyword1, keyword2, keyword3">
                    <p class="description"><?php _e('Enter up to 5 focus keywords separated by commas', 'ahaseo'); ?></p>
                </div>

                <div class="ahaseo-field">
                    <label for="ahaseo_keywords"><?php _e('Meta Keywords', 'ahaseo'); ?></label>
                    <input type="text" id="ahaseo_keywords" name="ahaseo_keywords" value="<?php echo esc_attr($keywords); ?>" class="widefat">
                    <p class="description"><?php _e('Optional. Separate with commas.', 'ahaseo'); ?></p>
                </div>
            </div>

            <!-- Advanced Tab -->
            <div class="ahaseo-tab-content" data-tab="advanced">
                <div class="ahaseo-field">
                    <label>
                        <input type="checkbox" name="ahaseo_noindex" value="1" <?php checked($noindex, '1'); ?>>
                        <?php _e('No Index this page', 'ahaseo'); ?>
                    </label>
                    <p class="description"><?php _e('Prevent search engines from indexing this page.', 'ahaseo'); ?></p>
                </div>

                <div class="ahaseo-field">
                    <label>
                        <input type="checkbox" name="ahaseo_nofollow" value="1" <?php checked($nofollow, '1'); ?>>
                        <?php _e('No Follow links on this page', 'ahaseo'); ?>
                    </label>
                    <p class="description"><?php _e('Tell search engines not to follow links on this page.', 'ahaseo'); ?></p>
                </div>

                <div class="ahaseo-field">
                    <label for="ahaseo_canonical"><?php _e('Canonical URL', 'ahaseo'); ?></label>
                    <input type="url" id="ahaseo_canonical" name="ahaseo_canonical" value="<?php echo esc_url($canonical); ?>" class="widefat" placeholder="<?php echo esc_url(get_permalink($post->ID)); ?>">
                    <p class="description"><?php _e('Leave empty to use the default permalink.', 'ahaseo'); ?></p>
                </div>
            </div>

            <!-- Social Tab -->
            <div class="ahaseo-tab-content" data-tab="social">
                <h4><?php _e('Open Graph (Facebook)', 'ahaseo'); ?></h4>
                <div class="ahaseo-field">
                    <label for="ahaseo_og_title"><?php _e('OG Title', 'ahaseo'); ?></label>
                    <input type="text" id="ahaseo_og_title" name="ahaseo_og_title" value="<?php echo esc_attr($og_title); ?>" class="widefat">
                </div>
                <div class="ahaseo-field">
                    <label for="ahaseo_og_description"><?php _e('OG Description', 'ahaseo'); ?></label>
                    <textarea id="ahaseo_og_description" name="ahaseo_og_description" class="widefat" rows="2"><?php echo esc_textarea($og_description); ?></textarea>
                </div>
                <div class="ahaseo-field">
                    <label for="ahaseo_og_image"><?php _e('OG Image URL', 'ahaseo'); ?></label>
                    <input type="url" id="ahaseo_og_image" name="ahaseo_og_image" value="<?php echo esc_url($og_image); ?>" class="widefat">
                    <p class="description"><?php _e('Recommended: 1200x630px', 'ahaseo'); ?></p>
                </div>
            </div>

            <!-- Schema Tab -->
            <div class="ahaseo-tab-content" data-tab="schema">
                <div class="ahaseo-field">
                    <label for="ahaseo_schema_type"><?php _e('Schema Type', 'ahaseo'); ?></label>
                    <select id="ahaseo_schema_type" name="ahaseo_schema_type" class="widefat">
                        <option value="Article" <?php selected($schema_type, 'Article'); ?>>Article</option>
                        <option value="NewsArticle" <?php selected($schema_type, 'NewsArticle'); ?>>News Article</option>
                        <option value="BlogPosting" <?php selected($schema_type, 'BlogPosting'); ?>>Blog Posting</option>
                        <option value="WebPage" <?php selected($schema_type, 'WebPage'); ?>>Web Page</option>
                        <option value="Product" <?php selected($schema_type, 'Product'); ?>>Product</option>
                        <option value="Service" <?php selected($schema_type, 'Service'); ?>>Service</option>
                        <option value="FAQPage" <?php selected($schema_type, 'FAQPage'); ?>>FAQ Page</option>
                        <option value="HowTo" <?php selected($schema_type, 'HowTo'); ?>>How To</option>
                        <option value="Review" <?php selected($schema_type, 'Review'); ?>>Review</option>
                        <option value="Recipe" <?php selected($schema_type, 'Recipe'); ?>>Recipe</option>
                        <option value="Event" <?php selected($schema_type, 'Event'); ?>>Event</option>
                        <option value="Course" <?php selected($schema_type, 'Course'); ?>>Course</option>
                        <option value="JobPosting" <?php selected($schema_type, 'JobPosting'); ?>>Job Posting</option>
                        <option value="LocalBusiness" <?php selected($schema_type, 'LocalBusiness'); ?>>Local Business</option>
                        <option value="Organization" <?php selected($schema_type, 'Organization'); ?>>Organization</option>
                        <option value="Person" <?php selected($schema_type, 'Person'); ?>>Person</option>
                    </select>
                </div>
            </div>

            <!-- Analysis Tab -->
            <div class="ahaseo-tab-content" data-tab="analysis">
                <div id="ahaseo-analysis-results">
                    <?php $this->render_analysis_results($post); ?>
                </div>
                <button type="button" id="ahaseo-analyze-btn" class="button button-primary">
                    <?php _e('Re-analyze Content', 'ahaseo'); ?>
                </button>
            </div>
        </div>
        <?php
    }

    public function save_meta($post_id, $post) {
        if (!isset($_POST['ahaseo_nonce']) || !wp_verify_nonce($_POST['ahaseo_nonce'], 'ahaseo_metabox_nonce')) return;
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
        if (!current_user_can('edit_post', $post_id)) return;

        $fields = [
            '_ahaseo_title' => 'sanitize_text_field',
            '_ahaseo_description' => 'sanitize_textarea_field',
            '_ahaseo_keywords' => 'sanitize_text_field',
            '_ahaseo_focus_keywords' => 'sanitize_text_field',
            '_ahaseo_canonical' => 'esc_url_raw',
            '_ahaseo_og_title' => 'sanitize_text_field',
            '_ahaseo_og_description' => 'sanitize_textarea_field',
            '_ahaseo_og_image' => 'esc_url_raw',
            '_ahaseo_schema_type' => 'sanitize_text_field',
        ];

        foreach ($fields as $meta_key => $sanitize_callback) {
            $input_name = str_replace('_ahaseo_', 'ahaseo_', $meta_key);
            if (isset($_POST[$input_name])) {
                update_post_meta($post_id, $meta_key, call_user_func($sanitize_callback, $_POST[$input_name]));
            }
        }

        // Checkboxes
        update_post_meta($post_id, '_ahaseo_noindex', isset($_POST['ahaseo_noindex']) ? '1' : '');
        update_post_meta($post_id, '_ahaseo_nofollow', isset($_POST['ahaseo_nofollow']) ? '1' : '');
    }

    // ===== SEO SCORE CALCULATION =====
    public function calculate_seo_score($post) {
        $score = 0;
        $checks = 0;

        $title = get_post_meta($post->ID, '_ahaseo_title', true) ?: $post->post_title;
        $description = get_post_meta($post->ID, '_ahaseo_description', true);
        $focus_keywords = get_post_meta($post->ID, '_ahaseo_focus_keywords', true);
        $content = $post->post_content;

        // Title length (10 points)
        $title_len = strlen($title);
        if ($title_len >= 50 && $title_len <= 60) { $score += 10; }
        elseif ($title_len >= 40 && $title_len <= 70) { $score += 7; }
        elseif ($title_len > 0) { $score += 3; }
        $checks++;

        // Description length (10 points)
        $desc_len = strlen($description);
        if ($desc_len >= 150 && $desc_len <= 160) { $score += 10; }
        elseif ($desc_len >= 120 && $desc_len <= 170) { $score += 7; }
        elseif ($desc_len > 0) { $score += 3; }
        $checks++;

        // Focus keywords set (10 points)
        if (!empty($focus_keywords)) { $score += 10; }
        $checks++;

        // Keyword in title (10 points)
        if (!empty($focus_keywords)) {
            $keywords = array_map('trim', explode(',', $focus_keywords));
            foreach ($keywords as $kw) {
                if (stripos($title, $kw) !== false) { $score += 10; break; }
            }
        }
        $checks++;

        // Keyword in first paragraph (10 points)
        if (!empty($focus_keywords) && !empty($content)) {
            $first_p = substr(strip_tags($content), 0, 300);
            $keywords = array_map('trim', explode(',', $focus_keywords));
            foreach ($keywords as $kw) {
                if (stripos($first_p, $kw) !== false) { $score += 10; break; }
            }
        }
        $checks++;

        // Keyword density (10 points)
        if (!empty($focus_keywords) && !empty($content)) {
            $plain_text = strtolower(strip_tags($content));
            $word_count = str_word_count($plain_text);
            if ($word_count > 0) {
                $keywords = array_map('trim', explode(',', $focus_keywords));
                $total_kw_count = 0;
                foreach ($keywords as $kw) {
                    $total_kw_count += substr_count($plain_text, strtolower($kw));
                }
                $density = ($total_kw_count / $word_count) * 100;
                if ($density >= 1 && $density <= 3) { $score += 10; }
                elseif ($density > 0 && $density < 5) { $score += 5; }
            }
        }
        $checks++;

        // Content length (10 points)
        $word_count = str_word_count(strip_tags($content));
        if ($word_count >= 1000) { $score += 10; }
        elseif ($word_count >= 600) { $score += 7; }
        elseif ($word_count >= 300) { $score += 4; }
        elseif ($word_count > 0) { $score += 1; }
        $checks++;

        // Internal links (10 points)
        $internal_links = substr_count($content, home_url());
        if ($internal_links >= 3) { $score += 10; }
        elseif ($internal_links >= 1) { $score += 5; }
        $checks++;

        // External links (5 points)
        preg_match_all('/<a[^>]+href=["'](https?:\/\/[^"']+)["']/', $content, $matches);
        $external_count = 0;
        if (!empty($matches[1])) {
            foreach ($matches[1] as $url) {
                if (strpos($url, home_url()) === false) $external_count++;
            }
        }
        if ($external_count >= 1) { $score += 5; }
        $checks++;

        // Images with alt text (10 points)
        preg_match_all('/<img[^>]*>/', $content, $img_matches);
        $total_images = count($img_matches[0]);
        $images_with_alt = 0;
        foreach ($img_matches[0] as $img) {
            if (preg_match('/alt=["'][^"']+["']/', $img)) $images_with_alt++;
        }
        if ($total_images > 0) {
            $ratio = $images_with_alt / $total_images;
            if ($ratio >= 0.8) { $score += 10; }
            elseif ($ratio >= 0.5) { $score += 5; }
        } else {
            $score += 5; // No images needed, but bonus if present
        }
        $checks++;

        // URL slug optimization (5 points)
        $slug = $post->post_name;
        if (strlen($slug) <= 60 && !preg_match('/[0-9]{4}\/[0-9]{2}\/[0-9]{2}/', get_permalink($post->ID))) {
            $score += 5;
        }
        $checks++;

        // Headings structure (10 points)
        $h1_count = substr_count(strtolower($content), '<h1');
        $h2_count = substr_count(strtolower($content), '<h2');
        if ($h1_count === 1 && $h2_count >= 2) { $score += 10; }
        elseif ($h1_count === 1) { $score += 5; }
        $checks++;

        // Normalize to 100
        $max_possible = $checks * 10;
        if ($max_possible > 0) {
            $score = round(($score / $max_possible) * 100);
        }

        return min(100, max(0, $score));
    }

    public function render_analysis_results($post) {
        $score = $this->calculate_seo_score($post);
        $content = $post->post_content;
        $title = get_post_meta($post->ID, '_ahaseo_title', true) ?: $post->post_title;
        $description = get_post_meta($post->ID, '_ahaseo_description', true);
        $focus_keywords = get_post_meta($post->ID, '_ahaseo_focus_keywords', true);

        $checks = [
            ['label' => __('Title length is optimal (50-60 chars)', 'ahaseo'), 'pass' => strlen($title) >= 50 && strlen($title) <= 60],
            ['label' => __('Meta description is optimal (150-160 chars)', 'ahaseo'), 'pass' => strlen($description) >= 150 && strlen($description) <= 160],
            ['label' => __('Focus keywords are set', 'ahaseo'), 'pass' => !empty($focus_keywords)],
            ['label' => __('Keyword appears in title', 'ahaseo'), 'pass' => $this->check_keyword_in_text($title, $focus_keywords)],
            ['label' => __('Keyword appears in first paragraph', 'ahaseo'), 'pass' => $this->check_keyword_in_text(substr(strip_tags($content), 0, 300), $focus_keywords)],
            ['label' => __('Keyword density is optimal (1-3%)', 'ahaseo'), 'pass' => $this->check_keyword_density($content, $focus_keywords)],
            ['label' => __('Content has 1000+ words', 'ahaseo'), 'pass' => str_word_count(strip_tags($content)) >= 1000],
            ['label' => __('Internal links present', 'ahaseo'), 'pass' => substr_count($content, home_url()) >= 1],
            ['label' => __('External links present', 'ahaseo'), 'pass' => $this->has_external_links($content)],
            ['label' => __('Images have alt text', 'ahaseo'), 'pass' => $this->check_image_alt($content)],
            ['label' => __('Proper heading structure (H1 + H2s)', 'ahaseo'), 'pass' => substr_count(strtolower($content), '<h1') === 1 && substr_count(strtolower($content), '<h2') >= 2],
            ['label' => __('URL slug is SEO-friendly', 'ahaseo'), 'pass' => strlen($post->post_name) <= 60],
        ];

        echo '<ul class="ahaseo-checklist">';
        foreach ($checks as $check) {
            $icon = $check['pass'] ? '✅' : '❌';
            $class = $check['pass'] ? 'pass' : 'fail';
            echo '<li class="' . esc_attr($class) . '">' . $icon . ' ' . esc_html($check['label']) . '</li>';
        }
        echo '</ul>';
    }

    private function check_keyword_in_text($text, $keywords) {
        if (empty($keywords) || empty($text)) return false;
        $keywords = array_map('trim', explode(',', $keywords));
        foreach ($keywords as $kw) {
            if (stripos($text, $kw) !== false) return true;
        }
        return false;
    }

    private function check_keyword_density($content, $keywords) {
        if (empty($keywords) || empty($content)) return false;
        $plain = strtolower(strip_tags($content));
        $word_count = str_word_count($plain);
        if ($word_count == 0) return false;
        $keywords = array_map('trim', explode(',', $keywords));
        $total = 0;
        foreach ($keywords as $kw) {
            $total += substr_count($plain, strtolower($kw));
        }
        $density = ($total / $word_count) * 100;
        return $density >= 1 && $density <= 3;
    }

    private function has_external_links($content) {
        preg_match_all('/<a[^>]+href=["'](https?:\/\/[^"']+)["']/', $content, $matches);
        if (empty($matches[1])) return false;
        foreach ($matches[1] as $url) {
            if (strpos($url, home_url()) === false) return true;
        }
        return false;
    }

    private function check_image_alt($content) {
        preg_match_all('/<img[^>]*>/', $content, $matches);
        if (empty($matches[0])) return true; // No images = pass
        $with_alt = 0;
        foreach ($matches[0] as $img) {
            if (preg_match('/alt=["'][^"']+["']/', $img)) $with_alt++;
        }
        return $with_alt >= count($matches[0]) * 0.5;
    }

    public function ajax_analyze_content() {
        check_ajax_referer('ahaseo_nonce', 'nonce');

        $post_id = intval($_POST['post_id']);
        $post = get_post($post_id);

        if (!$post) {
            wp_send_json_error('Post not found');
        }

        ob_start();
        $this->render_analysis_results($post);
        $html = ob_get_clean();

        wp_send_json_success([
            'score' => $this->calculate_seo_score($post),
            'html' => $html
        ]);
    }
}

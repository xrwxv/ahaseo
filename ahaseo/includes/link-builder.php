<?php
class AHA_SEO_Link_Builder {
    private static $instance = null;

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_filter('the_content', [$this, 'suggest_internal_links']);
    }

    public function suggest_internal_links($content) {
        if (!is_single()) return $content;

        $focus_keywords = get_post_meta(get_the_ID(), '_ahaseo_focus_keywords', true);
        if (empty($focus_keywords)) return $content;

        $keywords = array_map('trim', explode(',', $focus_keywords));
        $suggestions = [];

        foreach ($keywords as $keyword) {
            if (strlen($keyword) < 3) continue;

            $query = new WP_Query([
                's' => $keyword,
                'post_type' => 'post',
                'post_status' => 'publish',
                'posts_per_page' => 3,
                'post__not_in' => [get_the_ID()]
            ]);

            while ($query->have_posts()) {
                $query->the_post();
                $suggestions[] = [
                    'title' => get_the_title(),
                    'url' => get_permalink(),
                    'keyword' => $keyword
                ];
            }
            wp_reset_postdata();
        }

        if (!empty($suggestions)) {
            $content .= '<div class="ahaseo-internal-links">';
            $content .= '<h3>' . __('Related Articles', 'ahaseo') . '</h3>';
            $content .= '<ul>';
            foreach (array_slice($suggestions, 0, 5) as $link) {
                $content .= '<li><a href="' . esc_url($link['url']) . '">' . esc_html($link['title']) . '</a></li>';
            }
            $content .= '</ul></div>';
        }

        return $content;
    }
}

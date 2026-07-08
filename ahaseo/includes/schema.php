<?php
class AHA_SEO_Schema {
    private static $instance = null;

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_filter('ahaseo_schema_article', [$this, 'enhance_article_schema'], 10, 2);
    }

    public function enhance_article_schema($schema, $post_id) {
        $schema_type = get_post_meta($post_id, '_ahaseo_schema_type', true) ?: 'Article';
        $schema['@type'] = $schema_type;

        // FAQ Schema detection
        if (strpos(get_post_field('post_content', $post_id), '<h2>') !== false) {
            $faq_items = $this->detect_faq_content($post_id);
            if (!empty($faq_items)) {
                $schema['mainEntity'] = $faq_items;
            }
        }

        return $schema;
    }

    private function detect_faq_content($post_id) {
        $content = get_post_field('post_content', $post_id);
        $items = [];

        // Simple FAQ detection: H2 followed by paragraph
        preg_match_all('/<h2[^>]*>(.*?)<\/h2>\s*<p>(.*?)<\/p>/is', $content, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            $items[] = [
                '@type' => 'Question',
                'name' => wp_strip_all_tags($match[1]),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => wp_strip_all_tags($match[2])
                ]
            ];
        }

        return $items;
    }
}

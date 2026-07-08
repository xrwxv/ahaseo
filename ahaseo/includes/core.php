<?php
class AHA_SEO_Core {
    private static $instance = null;

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_head', [$this, 'output_meta_tags'], 1);
        add_action('wp_head', [$this, 'output_schema_markup'], 2);
        add_action('wp_head', [$this, 'output_social_meta'], 3);
        add_action('wp_head', [$this, 'output_canonical'], 4);
        add_action('wp_head', [$this, 'output_robots_meta'], 5);
        add_filter('document_title_parts', [$this, 'optimize_title']);
        add_filter('pre_get_document_title', [$this, 'custom_document_title']);
        add_action('template_redirect', [$this, 'handle_redirects']);
        add_action('wp', [$this, 'track_404_errors']);
        add_action('save_post', [$this, 'auto_generate_meta'], 10, 3);
        add_filter('wpseo_frontend_presenters', '__return_empty_array'); // Disable Yoast if present
    }

    // ===== META TAGS =====
    public function output_meta_tags() {
        $meta = $this->get_seo_meta();

        // Title & Description
        if (!empty($meta['description'])) {
            echo '<meta name="description" content="' . esc_attr($meta['description']) . '">' . "
";
        }

        // Keywords
        if (!empty($meta['keywords'])) {
            echo '<meta name="keywords" content="' . esc_attr($meta['keywords']) . '">' . "
";
        }

        // Author
        if (is_single()) {
            echo '<meta name="author" content="' . esc_attr(get_the_author()) . '">' . "
";
        }

        // Viewport (mobile-friendly)
        echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">' . "
";

        // Charset
        echo '<meta charset="' . esc_attr(get_bloginfo('charset')) . '">' . "
";
    }

    // ===== SOCIAL META (Open Graph & Twitter) =====
    public function output_social_meta() {
        $meta = $this->get_seo_meta();
        $image = $this->get_social_image();
        $url = $this->get_canonical_url();

        // Open Graph
        echo '<meta property="og:type" content="' . (is_single() ? 'article' : 'website') . '">' . "
";
        echo '<meta property="og:title" content="' . esc_attr($meta['title']) . '">' . "
";
        echo '<meta property="og:description" content="' . esc_attr($meta['description']) . '">' . "
";
        echo '<meta property="og:url" content="' . esc_url($url) . '">' . "
";
        echo '<meta property="og:site_name" content="' . esc_attr(get_bloginfo('name')) . '">' . "
";
        echo '<meta property="og:locale" content="' . esc_attr(get_locale()) . '">' . "
";

        if ($image) {
            echo '<meta property="og:image" content="' . esc_url($image) . '">' . "
";
            echo '<meta property="og:image:width" content="1200">' . "
";
            echo '<meta property="og:image:height" content="630">' . "
";
        }

        if (is_single()) {
            echo '<meta property="article:published_time" content="' . get_the_date('c') . '">' . "
";
            echo '<meta property="article:modified_time" content="' . get_the_modified_date('c') . '">' . "
";
            echo '<meta property="article:author" content="' . esc_url(get_author_posts_url(get_the_author_meta('ID'))) . '">' . "
";

            $tags = get_the_tags();
            if ($tags) {
                foreach ($tags as $tag) {
                    echo '<meta property="article:tag" content="' . esc_attr($tag->name) . '">' . "
";
                }
            }
        }

        // Twitter Card
        $twitter_card = get_option('ahaseo_twitter_card', 'summary_large_image');
        echo '<meta name="twitter:card" content="' . esc_attr($twitter_card) . '">' . "
";
        echo '<meta name="twitter:title" content="' . esc_attr($meta['title']) . '">' . "
";
        echo '<meta name="twitter:description" content="' . esc_attr($meta['description']) . '">' . "
";

        $twitter_site = get_option('ahaseo_twitter_handle', '');
        if ($twitter_site) {
            echo '<meta name="twitter:site" content="@' . esc_attr(ltrim($twitter_site, '@')) . '">' . "
";
        }

        if ($image) {
            echo '<meta name="twitter:image" content="' . esc_url($image) . '">' . "
";
        }
    }

    // ===== SCHEMA MARKUP =====
    public function output_schema_markup() {
        $schemas = [];

        // Website Schema
        $schemas[] = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => get_bloginfo('name'),
            'url' => home_url('/'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => home_url('/?s={search_term_string}'),
                'query-input' => 'required name=search_term_string'
            ]
        ];

        if (is_single() || is_page()) {
            $post = get_post();
            $meta = $this->get_seo_meta();

            $article_schema = [
                '@context' => 'https://schema.org',
                '@type' => is_page() ? 'WebPage' : 'Article',
                'headline' => $meta['title'],
                'description' => $meta['description'],
                'url' => $this->get_canonical_url(),
                'datePublished' => get_the_date('c', $post->ID),
                'dateModified' => get_the_modified_date('c', $post->ID),
                'author' => [
                    '@type' => 'Person',
                    'name' => get_the_author_meta('display_name', $post->post_author),
                    'url' => get_author_posts_url($post->post_author)
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => get_bloginfo('name'),
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => get_option('ahaseo_logo_url', get_site_icon_url())
                    ]
                ]
            ];

            // Featured image
            if (has_post_thumbnail($post->ID)) {
                $thumb = wp_get_attachment_image_src(get_post_thumbnail_id($post->ID), 'full');
                if ($thumb) {
                    $article_schema['image'] = [
                        '@type' => 'ImageObject',
                        'url' => $thumb[0],
                        'width' => $thumb[1],
                        'height' => $thumb[2]
                    ];
                }
            }

            $schemas[] = $article_schema;

            // BreadcrumbList Schema
            $schemas[] = $this->get_breadcrumb_schema();
        }

        // Local Business Schema (if enabled)
        $local_schema = AHA_SEO_Local_SEO::get_schema();
        if ($local_schema) {
            $schemas[] = $local_schema;
        }

        foreach ($schemas as $schema) {
            echo '<script type="application/ld+json">' . wp_json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "
";
        }
    }

    // ===== CANONICAL URL =====
    public function output_canonical() {
        $url = $this->get_canonical_url();
        if ($url) {
            echo '<link rel="canonical" href="' . esc_url($url) . '">' . "
";
        }
    }

    // ===== ROBOTS META =====
    public function output_robots_meta() {
        $robots = [];

        // Default
        $robots['index'] = 'index';
        $robots['follow'] = 'follow';

        // Post-level override
        if (is_singular()) {
            $post_id = get_the_ID();
            $noindex = get_post_meta($post_id, '_ahaseo_noindex', true);
            $nofollow = get_post_meta($post_id, '_ahaseo_nofollow', true);

            if ($noindex === '1') $robots['index'] = 'noindex';
            if ($nofollow === '1') $robots['follow'] = 'nofollow';
        }

        // Archive pages
        if (is_archive() || is_search() || is_404()) {
            $archive_noindex = get_option('ahaseo_noindex_archives', false);
            if ($archive_noindex) {
                $robots['index'] = 'noindex';
            }
        }

        // Pagination
        if (is_paged()) {
            $paged_noindex = get_option('ahaseo_noindex_paged', false);
            if ($paged_noindex) {
                $robots['index'] = 'noindex';
            }
        }

        // Max image preview
        $robots['max-image-preview'] = 'large';

        $robots_str = implode(', ', array_map(function($k, $v) { return $v; }, array_keys($robots), $robots));
        echo '<meta name="robots" content="' . esc_attr($robots_str) . '">' . "
";
    }

    // ===== TITLE OPTIMIZATION =====
    public function optimize_title($title_parts) {
        if (is_singular()) {
            $post_id = get_the_ID();
            $custom_title = get_post_meta($post_id, '_ahaseo_title', true);
            if ($custom_title) {
                $title_parts['title'] = $custom_title;
            }
        }
        return $title_parts;
    }

    public function custom_document_title($title) {
        if (is_singular()) {
            $post_id = get_queried_object_id();
            $custom_title = get_post_meta($post_id, '_ahaseo_title', true);
            if ($custom_title) {
                return $custom_title;
            }
        }
        return $title;
    }

    // ===== REDIRECTS =====
    public function handle_redirects() {
        if (is_404()) return;

        global $wp;
        $current_url = home_url(add_query_arg([]));
        $path = parse_url($current_url, PHP_URL_PATH);

        $redirects = get_option('ahaseo_redirects', []);
        foreach ($redirects as $redirect) {
            if ($redirect['from'] === $path || $redirect['from'] === $current_url) {
                $code = intval($redirect['type']);
                if (!in_array($code, [301, 302, 307, 410, 451])) $code = 301;

                if ($code === 410) {
                    status_header(410);
                    nocache_headers();
                    exit;
                }

                wp_redirect(esc_url_raw($redirect['to']), $code);
                exit;
            }
        }
    }

    // ===== 404 MONITOR =====
    public function track_404_errors() {
        if (!is_404()) return;

        $url = home_url(add_query_arg([]));
        $referrer = isset($_SERVER['HTTP_REFERER']) ? sanitize_text_field($_SERVER['HTTP_REFERER']) : '';
        $user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? sanitize_text_field($_SERVER['HTTP_USER_AGENT']) : '';

        $errors = get_option('ahaseo_404_errors', []);
        $errors[] = [
            'url' => $url,
            'referrer' => $referrer,
            'user_agent' => $user_agent,
            'date' => current_time('mysql'),
            'count' => 1
        ];

        // Keep only last 500
        $errors = array_slice($errors, -500);
        update_option('ahaseo_404_errors', $errors);
    }

    // ===== AUTO GENERATE META =====
    public function auto_generate_meta($post_id, $post, $update) {
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) return;
        if ($post->post_status !== 'publish') return;
        if (!in_array($post->post_type, get_option('ahaseo_post_types', ['post', 'page']))) return;

        $auto_generate = get_option('ahaseo_auto_generate', true);
        if (!$auto_generate) return;

        // Auto generate title if empty
        $existing_title = get_post_meta($post_id, '_ahaseo_title', true);
        if (empty($existing_title)) {
            $title = $this->generate_seo_title($post);
            update_post_meta($post_id, '_ahaseo_title', $title);
        }

        // Auto generate description if empty
        $existing_desc = get_post_meta($post_id, '_ahaseo_description', true);
        if (empty($existing_desc)) {
            $desc = $this->generate_seo_description($post);
            update_post_meta($post_id, '_ahaseo_description', $desc);
        }
    }

    // ===== HELPER METHODS =====
    public function get_seo_meta() {
        $meta = [
            'title' => $this->get_page_title(),
            'description' => '',
            'keywords' => ''
        ];

        if (is_singular()) {
            $post_id = get_the_ID();
            $meta['title'] = get_post_meta($post_id, '_ahaseo_title', true) ?: $meta['title'];
            $meta['description'] = get_post_meta($post_id, '_ahaseo_description', true) ?: '';
            $meta['keywords'] = get_post_meta($post_id, '_ahaseo_keywords', true) ?: '';

            // Fallback to excerpt
            if (empty($meta['description'])) {
                $meta['description'] = get_the_excerpt($post_id);
            }
        } elseif (is_category() || is_tag() || is_tax()) {
            $term = get_queried_object();
            $meta['title'] = get_term_meta($term->term_id, '_ahaseo_title', true) ?: single_term_title('', false) . ' - ' . get_bloginfo('name');
            $meta['description'] = get_term_meta($term->term_id, '_ahaseo_description', true) ?: term_description($term->term_id);
        } elseif (is_search()) {
            $meta['title'] = sprintf(__('Search Results for "%s"', 'ahaseo'), get_search_query()) . ' - ' . get_bloginfo('name');
        } elseif (is_404()) {
            $meta['title'] = __('Page Not Found', 'ahaseo') . ' - ' . get_bloginfo('name');
        }

        // Truncate description
        if (!empty($meta['description'])) {
            $meta['description'] = wp_trim_words($meta['description'], 30, '');
            if (strlen($meta['description']) > 160) {
                $meta['description'] = substr($meta['description'], 0, 157) . '...';
            }
        }

        return $meta;
    }

    private function get_page_title() {
        $title = wp_get_document_title();
        return $title ?: get_bloginfo('name');
    }

    private function get_canonical_url() {
        if (is_singular()) {
            return get_permalink();
        } elseif (is_category() || is_tag() || is_tax()) {
            return get_term_link(get_queried_object());
        } elseif (is_search()) {
            return get_search_link();
        } elseif (is_home() || is_front_page()) {
            return home_url('/');
        }
        return home_url(add_query_arg([]));
    }

    private function get_social_image() {
        if (is_singular() && has_post_thumbnail()) {
            $thumb = wp_get_attachment_image_src(get_post_thumbnail_id(), 'full');
            if ($thumb) return $thumb[0];
        }
        return get_option('ahaseo_default_image', '');
    }

    private function get_breadcrumb_schema() {
        $items = [];
        $position = 1;

        // Home
        $items[] = [
            '@type' => 'ListItem',
            'position' => $position++,
            'name' => __('Home', 'ahaseo'),
            'item' => home_url('/')
        ];

        if (is_single()) {
            $categories = get_the_category();
            if ($categories) {
                $items[] = [
                    '@type' => 'ListItem',
                    'position' => $position++,
                    'name' => $categories[0]->name,
                    'item' => get_category_link($categories[0]->term_id)
                ];
            }
            $items[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => get_the_title()
            ];
        } elseif (is_page()) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => get_the_title()
            ];
        } elseif (is_category() || is_tag()) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => single_term_title('', false)
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items
        ];
    }

    private function generate_seo_title($post) {
        $title = $post->post_title;
        $sep = get_option('ahaseo_title_separator', '-');
        $site_name = get_bloginfo('name');
        return $title . ' ' . $sep . ' ' . $site_name;
    }

    private function generate_seo_description($post) {
        if (!empty($post->post_excerpt)) {
            return wp_trim_words($post->post_excerpt, 30, '');
        }
        return wp_trim_words(strip_shortcodes(strip_tags($post->post_content)), 30, '');
    }
}

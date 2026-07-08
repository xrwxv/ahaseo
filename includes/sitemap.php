<?php
class AHA_SEO_Sitemap {
    private static $instance = null;

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', [$this, 'add_rewrite_rules']);
        add_action('template_redirect', [$this, 'generate_sitemap']);
        add_filter('query_vars', [$this, 'add_query_vars']);
    }

    public function add_rewrite_rules() {
        add_rewrite_rule('sitemap\.xml$', 'index.php?aha_sitemap=1', 'top');
        add_rewrite_rule('sitemap-([a-zA-Z0-9_-]+)\.xml$', 'index.php?aha_sitemap=1&aha_sitemap_type=$matches[1]', 'top');
    }

    public function add_query_vars($vars) {
        $vars[] = 'aha_sitemap';
        $vars[] = 'aha_sitemap_type';
        return $vars;
    }

    public function generate_sitemap() {
        if (!get_query_var('aha_sitemap')) return;

        header('Content-Type: application/xml; charset=UTF-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "
";

        $sitemap_type = get_query_var('aha_sitemap_type');

        if ($sitemap_type) {
            $this->output_specific_sitemap($sitemap_type);
        } else {
            $this->output_sitemap_index();
        }

        exit;
    }

    private function output_sitemap_index() {
        $post_types = get_option('ahaseo_sitemap_post_types', ['post', 'page']);
        $taxonomies = get_option('ahaseo_sitemap_taxonomies', ['category', 'post_tag']);

        echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "
";

        foreach ($post_types as $pt) {
            $post_type_obj = get_post_type_object($pt);
            if (!$post_type_obj) continue;

            $count = wp_count_posts($pt)->publish;
            if ($count > 0) {
                echo '<sitemap>' . "
";
                echo '<loc>' . esc_url(home_url('/sitemap-' . $pt . '.xml')) . '</loc>' . "
";
                echo '<lastmod>' . current_time('c') . '</lastmod>' . "
";
                echo '</sitemap>' . "
";
            }
        }

        foreach ($taxonomies as $tax) {
            $tax_obj = get_taxonomy($tax);
            if (!$tax_obj) continue;

            $count = wp_count_terms(['taxonomy' => $tax, 'hide_empty' => false]);
            if ($count > 0) {
                echo '<sitemap>' . "
";
                echo '<loc>' . esc_url(home_url('/sitemap-' . $tax . '.xml')) . '</loc>' . "
";
                echo '<lastmod>' . current_time('c') . '</lastmod>' . "
";
                echo '</sitemap>' . "
";
            }
        }

        echo '</sitemapindex>';
    }

    private function output_specific_sitemap($type) {
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "
";

        $post_types = get_option('ahaseo_sitemap_post_types', ['post', 'page']);
        $taxonomies = get_option('ahaseo_sitemap_taxonomies', ['category', 'post_tag']);
        $include_images = get_option('ahaseo_sitemap_include_images', true);

        if (in_array($type, $post_types)) {
            $posts = get_posts([
                'post_type' => $type,
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'orderby' => 'modified',
                'order' => 'DESC'
            ]);

            foreach ($posts as $post) {
                echo '<url>' . "
";
                echo '<loc>' . esc_url(get_permalink($post->ID)) . '</loc>' . "
";
                echo '<lastmod>' . get_post_modified_time('c', true, $post) . '</lastmod>' . "
";
                echo '<changefreq>' . ($type === 'page' ? 'monthly' : 'weekly') . '</changefreq>' . "
";
                echo '<priority>' . ($type === 'page' ? '0.8' : '0.6') . '</priority>' . "
";

                if ($include_images && has_post_thumbnail($post->ID)) {
                    $thumb = wp_get_attachment_image_src(get_post_thumbnail_id($post->ID), 'full');
                    if ($thumb) {
                        echo '<image:image>' . "
";
                        echo '<image:loc>' . esc_url($thumb[0]) . '</image:loc>' . "
";
                        echo '<image:title>' . esc_xml(get_the_title($post->ID)) . '</image:title>' . "
";
                        echo '</image:image>' . "
";
                    }
                }

                echo '</url>' . "
";
            }
        } elseif (in_array($type, $taxonomies)) {
            $terms = get_terms(['taxonomy' => $type, 'hide_empty' => true]);

            foreach ($terms as $term) {
                echo '<url>' . "
";
                echo '<loc>' . esc_url(get_term_link($term)) . '</loc>' . "
";
                echo '<changefreq>weekly</changefreq>' . "
";
                echo '<priority>0.4</priority>' . "
";
                echo '</url>' . "
";
            }
        }

        echo '</urlset>';
    }
}

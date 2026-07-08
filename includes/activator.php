<?php
class AHA_SEO_Activator {
    public static function activate() {
        // Default settings
        $defaults = [
            'ahaseo_post_types' => ['post', 'page'],
            'ahaseo_auto_generate' => true,
            'ahaseo_title_separator' => '-',
            'ahaseo_noindex_archives' => false,
            'ahaseo_noindex_paged' => false,
            'ahaseo_twitter_card' => 'summary_large_image',
            'ahaseo_twitter_handle' => '',
            'ahaseo_logo_url' => '',
            'ahaseo_default_image' => '',
            'ahaseo_redirects' => [],
            'ahaseo_404_errors' => [],
            'ahaseo_sitemap_post_types' => ['post', 'page'],
            'ahaseo_sitemap_taxonomies' => ['category', 'post_tag'],
            'ahaseo_sitemap_include_images' => true,
            'ahaseo_local_enabled' => false,
            'ahaseo_local_business_name' => '',
            'ahaseo_local_business_type' => 'LocalBusiness',
            'ahaseo_local_address' => '',
            'ahaseo_local_phone' => '',
            'ahaseo_local_email' => '',
            'ahaseo_local_latitude' => '',
            'ahaseo_local_longitude' => '',
            'ahaseo_local_opening_hours' => '',
            'ahaseo_local_price_range' => '',
            'ahaseo_analytics_enabled' => false,
            'ahaseo_gsc_api_key' => '',
            'ahaseo_ga_tracking_id' => '',
            'ahaseo_gsc_api_key' => '',
            'ahaseo_gsc_site_url' => '',
            'ahaseo_gsc_cached_data' => [],
        ];

        foreach ($defaults as $key => $value) {
            if (get_option($key) === false) {
                add_option($key, $value);
            }
        }

        // Create sitemap rewrite rule
        flush_rewrite_rules();

        // Log activation
        do_action('ahaseo_activated');
    }
}

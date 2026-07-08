<?php
class AHA_SEO_Analytics {
    private static $instance = null;

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_head', [$this, 'output_ga_code'], 999);
    }

    public function output_ga_code() {
        if (!get_option('ahaseo_analytics_enabled')) return;

        $tracking_id = get_option('ahaseo_ga_tracking_id');
        if (empty($tracking_id)) return;

        // GA4
        if (strpos($tracking_id, 'G-') === 0) {
            ?>
            <!-- Google tag (gtag.js) -->
            <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr($tracking_id); ?>"></script>
            <script>
              window.dataLayer = window.dataLayer || [];
              function gtag(){dataLayer.push(arguments);}
              gtag('js', new Date());
              gtag('config', '<?php echo esc_js($tracking_id); ?>');
            </script>
            <?php
        }
        // Universal Analytics (legacy)
        elseif (strpos($tracking_id, 'UA-') === 0) {
            ?>
            <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr($tracking_id); ?>"></script>
            <script>
              window.dataLayer = window.dataLayer || [];
              function gtag(){dataLayer.push(arguments);}
              gtag('js', new Date());
              gtag('config', '<?php echo esc_js($tracking_id); ?>');
            </script>
            <?php
        }
    }
}

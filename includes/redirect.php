<?php
class AHA_SEO_Redirect {
    private static $instance = null;

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Redirect logic is handled in Core class
        // This class exists for extensibility
        add_action('template_redirect', [$this, 'process_regex_redirects'], 5);
    }

    public function process_regex_redirects() {
        // Advanced regex-based redirects can be added here
        do_action('ahaseo_process_redirects');
    }
}

<?php
class AHA_SEO_Deactivator {
    public static function deactivate() {
        flush_rewrite_rules();
        do_action('ahaseo_deactivated');
    }
}

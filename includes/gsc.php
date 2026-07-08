<?php
/**
 * AHASEO - Google Search Console Integration (Simple Mode)
 * 
 * Cara kerja: User hanya perlu paste API Key dari Google Cloud Console.
 * Tidak perlu OAuth flow, consent screen, atau redirect URI setup.
 * 
 * Step:
 * 1. Buat Service Account di Google Cloud Console
 * 2. Enable Search Console API
 * 3. Add Service Account email sebagai "Owner" di GSC property
 * 4. Download JSON key → paste ke plugin
 * 5. Done!
 */
class AHA_SEO_GSC {
    private static $instance = null;
    private $api_base = 'https://www.googleapis.com/webmasters/v3/';

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_ajax_aha_gsc_fetch_data', [$this, 'ajax_fetch_data']);
        add_action('wp_ajax_aha_gsc_test_connection', [$this, 'ajax_test_connection']);
    }

    // ===== API KEY AUTH (No OAuth needed) =====
    private function get_api_key() {
        return get_option('ahaseo_gsc_api_key', '');
    }

    private function get_service_account_email() {
        return get_option('ahaseo_gsc_service_email', '');
    }

    private function has_credentials() {
        return !empty($this->get_api_key()) && !empty(get_option('ahaseo_gsc_site_url'));
    }

    // ===== API CALLS =====
    private function api_request($endpoint, $method = 'GET', $body = null) {
        $api_key = $this->get_api_key();
        if (empty($api_key)) {
            return new WP_Error('no_key', __('API Key belum diatur. Silakan masukkan API Key di pengaturan.', 'ahaseo'));
        }

        $url = $this->api_base . $endpoint . '?key=' . urlencode($api_key);

        $args = [
            'headers' => [
                'Content-Type' => 'application/json'
            ],
            'timeout' => 30
        ];

        if ($body && $method === 'POST') {
            $args['body'] = wp_json_encode($body);
            $args['method'] = 'POST';
        }

        $response = ($method === 'POST') ? wp_remote_post($url, $args) : wp_remote_get($url, $args);

        if (is_wp_error($response)) return $response;

        $code = wp_remote_retrieve_response_code($response);
        $body_data = json_decode(wp_remote_retrieve_body($response), true);

        if ($code !== 200) {
            $error_msg = isset($body_data['error']['message']) ? $body_data['error']['message'] : 'HTTP ' . $code;
            return new WP_Error('api_error', $error_msg);
        }

        return $body_data;
    }

    // ===== DATA FETCHING =====
    public function get_sites() {
        return $this->api_request('sites');
    }

    public function get_search_analytics($site_url, $start_date, $end_date, $dimensions = ['query'], $row_limit = 1000) {
        $encoded_site = urlencode($site_url);
        $endpoint = 'sites/' . $encoded_site . '/searchAnalytics/query';

        $body = [
            'startDate' => $start_date,
            'endDate' => $end_date,
            'dimensions' => $dimensions,
            'rowLimit' => $row_limit,
            'startRow' => 0
        ];

        return $this->api_request($endpoint, 'POST', $body);
    }

    public function get_overview($site_url, $days = 28) {
        $end = date('Y-m-d');
        $start = date('Y-m-d', strtotime("-$days days"));
        $data = $this->get_search_analytics($site_url, $start, $end, [], 1);

        if (is_wp_error($data)) return $data;

        if (isset($data['rows']) && !empty($data['rows'])) {
            $row = $data['rows'][0];
            return [
                'clicks' => $row['clicks'] ?? 0,
                'impressions' => $row['impressions'] ?? 0,
                'ctr' => isset($row['impressions']) && $row['impressions'] > 0 
                    ? round(($row['clicks'] / $row['impressions']) * 100, 2) : 0,
                'position' => isset($row['position']) ? round($row['position'], 1) : 0
            ];
        }

        return ['clicks' => 0, 'impressions' => 0, 'ctr' => 0, 'position' => 0];
    }

    public function get_queries($site_url, $days = 28, $limit = 50) {
        $end = date('Y-m-d');
        $start = date('Y-m-d', strtotime("-$days days"));
        $data = $this->get_search_analytics($site_url, $start, $end, ['query'], $limit);
        return is_wp_error($data) ? $data : ($data['rows'] ?? []);
    }

    public function get_pages($site_url, $days = 28, $limit = 50) {
        $end = date('Y-m-d');
        $start = date('Y-m-d', strtotime("-$days days"));
        $data = $this->get_search_analytics($site_url, $start, $end, ['page'], $limit);
        return is_wp_error($data) ? $data : ($data['rows'] ?? []);
    }

    public function get_dates($site_url, $days = 28) {
        $end = date('Y-m-d');
        $start = date('Y-m-d', strtotime("-$days days"));
        $data = $this->get_search_analytics($site_url, $start, $end, ['date'], $days);
        return is_wp_error($data) ? $data : ($data['rows'] ?? []);
    }

    // ===== AJAX HANDLERS =====
    public function ajax_fetch_data() {
        check_ajax_referer('aha_gsc_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Unauthorized', 'ahaseo'));
        }

        $site_url = get_option('ahaseo_gsc_site_url');
        if (empty($site_url)) {
            wp_send_json_error(__('Pilih property GSC terlebih dahulu.', 'ahaseo'));
        }

        $type = sanitize_text_field($_POST['data_type'] ?? 'overview');
        $days = intval($_POST['days'] ?? 28);

        switch ($type) {
            case 'overview':
                $data = $this->get_overview($site_url, $days);
                break;
            case 'queries':
                $data = $this->get_queries($site_url, $days, 50);
                break;
            case 'pages':
                $data = $this->get_pages($site_url, $days, 50);
                break;
            case 'dates':
                $data = $this->get_dates($site_url, $days);
                break;
            default:
                wp_send_json_error(__('Tipe data tidak valid.', 'ahaseo'));
        }

        if (is_wp_error($data)) {
            wp_send_json_error($data->get_error_message());
        }

        // Cache
        $cache = get_option('ahaseo_gsc_cached_data', []);
        $cache[$type] = ['data' => $data, 'timestamp' => time()];
        update_option('ahaseo_gsc_cached_data', $cache);

        wp_send_json_success($data);
    }

    public function ajax_test_connection() {
        check_ajax_referer('aha_gsc_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Unauthorized', 'ahaseo'));
        }

        $sites = $this->get_sites();
        if (is_wp_error($sites)) {
            wp_send_json_error($sites->get_error_message());
        }

        $site_list = [];
        if (isset($sites['siteEntry'])) {
            foreach ($sites['siteEntry'] as $site) {
                $site_list[] = [
                    'url' => $site['siteUrl'],
                    'permission' => $site['permissionLevel'] ?? 'unknown'
                ];
            }
        }

        wp_send_json_success($site_list);
    }

    public function is_connected() {
        return $this->has_credentials();
    }
}
